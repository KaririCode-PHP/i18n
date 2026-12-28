<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Exception\LoaderNotFoundException;
use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\FallbackStrategy;
use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\CatalogLoaded;
use KaririCode\I18n\Event\FallbackTriggered;
use KaririCode\I18n\Event\TranslationMissing;
use KaririCode\I18n\Exception\TranslationNotFoundException;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: MessageResolver ────────────────────────────────────────────
// Resolution pipeline:
//   1. Check cache → 2. Load catalog → 3. Resolve key → 4. Fallback chain
//   → 5. FallbackMode action → 6. Event dispatch
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns a key into the raw message template for a locale and domain: the
 * loaded catalog, then the cache, then the registered catalog file, then
 * the fallback chain, and finally the policy of the fallback mode. It does
 * not format parameters; the formatter does.
 *
 * A locale without files of its own in a domain reads the catalog of the
 * nearest locale that has them: its language with its script, then its
 * language alone. All the variants of a language share that one catalog, in
 * memory and in the cache.
 *
 * Preconditions: catalog paths are registered at bootstrap (addPath()).
 *
 * Thread-safety: keeps a registry of loaded catalogs; one instance per
 * process or worker, not shared between concurrent writers.
 *
 * Side effects: reads catalog files through the loader, writes the cache,
 * and calls the listeners with CatalogLoaded, FallbackTriggered and
 * TranslationMissing.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
 * use KaririCode\I18n\Core\FallbackChain;
 * use KaririCode\I18n\Core\Loader\ChainLoader;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Core\MessageResolver;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $resolver = new MessageResolver(
 *     ChainLoader::withDefaults(),
 *     new InMemoryCatalogCache(),
 *     new FallbackChain(Locale::of('en')),
 * );
 * $resolver->addCatalog(new MessageCatalog(Locale::of('en'), 'messages', ['app.title' => 'Home']));
 *
 * assert($resolver->resolve('app.title', Locale::of('pt-BR'), 'messages') === 'Home');
 * assert($resolver->resolve('app.missing', Locale::of('pt-BR'), 'messages') === 'app.missing');
 * ```
 *
 * References: ADR-I18N-003, ADR-I18N-006, ADR-I18N-007 (the constructor's
 * parameters); Spec V4.3.3 §5. ARFA 1.3 P5: observability events.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647#section-3.4
 *
 * @api
 */
final class MessageResolver
{
    /** @var array<string, MessageCatalogContract> In-process catalog registry (locale:domain → catalog) */
    private array $loaded = [];

    /** @var array<string, true> Domains that a locale with files lacks, also in the cache (locale:domain) */
    private array $absent = [];

    /** @var array<string, array<string, string>> Two-level translation paths: locale → domain → path */
    private array $translationPaths = [];

    /**
     * @param list<callable> $eventListeners Optional PSR-14-style listeners, called with each event
     */
    public function __construct(
        private readonly Loader $loader,
        private readonly CatalogCache $cache,
        private readonly FallbackStrategy $fallbackStrategy,
        private readonly FallbackMode $fallbackMode = FallbackMode::ReturnKeyAndDispatchEvent,
        private readonly array $eventListeners = [],
    ) {}

    // ── Public API ───────────────────────────────────────────────────────

    /**
     * Check whether $key exists in the primary catalog only.
     *
     * Unlike resolve(), peek() never traverses the fallback chain,
     * never dispatches TranslationMissing, and never applies FallbackMode.
     * Used exclusively by Translator::has() to avoid observer side-effects.
     */
    public function peek(string $key, Locale $locale, string $domain): bool
    {
        $catalog = $this->catalog($locale, $domain);

        return $catalog !== null && $catalog->has($key);
    }

    /**
     * Resolve $key in $locale/$domain to its raw template string.
     *
     * On a miss the key itself (or an empty string) comes back, depending
     * on $fallbackMode — never throws unless FallbackMode::ThrowException.
     */
    public function resolve(string $key, Locale $locale, string $domain): string
    {
        // 1. Primary catalog lookup
        $catalog = $this->catalog($locale, $domain);
        $message = $catalog?->get($key);

        if ($message !== null) {
            return $message;
        }

        // 2. Fallback chain traversal
        foreach ($this->fallbackStrategy->fallbacksFor($locale) as $fallbackLocale) {
            $fallbackCatalog = $this->catalog($fallbackLocale, $domain);
            $fallbackMessage = $fallbackCatalog?->get($key);

            if ($fallbackMessage !== null) {
                $this->dispatch(new FallbackTriggered(key: $key, primaryLocale: $locale, fallbackLocale: $fallbackLocale, domain: $domain));

                return $fallbackMessage;
            }
        }

        // 3. Missing key — apply FallbackMode policy
        return $this->applyFallbackMode(key: $key, locale: $locale, domain: $domain);
    }

    /**
     * Register a translation path for lazy loading.
     *
     * Path pattern: /translations/{locale}/messages.php
     * The resolver loads the catalog on first access. The path also serves
     * the variants of the locale that have none in the domain: "pt" serves
     * "pt-BR" and "pt-PT", "zh-Hant" serves "zh-Hant-TW". A path no loader
     * supports fails here, at bootstrap, instead of being skipped when the
     * catalog is first needed.
     *
     * @throws LoaderNotFoundException I18N_9114 when the loader does not support the path
     */
    public function addPath(string $locale, string $domain, string $path): void
    {
        if (!$this->loader->supports($path)) {
            throw LoaderNotFoundException::forResource($path);
        }

        $this->translationPaths[$locale][$domain] = $path;
    }

    /**
     * Find a loaded catalog without triggering disk load or events.
     *
     * Returns null if the catalog has not been loaded yet; catalog()
     * loads it. Both serve a variant from the same catalog.
     */
    public function findCatalog(Locale $locale, string $domain): ?MessageCatalogContract
    {
        $key = $this->cacheKey($locale, $domain);

        if (isset($this->loaded[$key])) {
            return $this->loaded[$key];
        }

        $source = $this->sourceTag($locale, $domain);
        if ($source !== $locale->tag) {
            return $this->findCatalog(Locale::of($source), $domain);
        }

        // Try persistent cache — populates L1 on hit
        $cached = $this->cache->get($locale, $domain);
        if ($cached !== null) {
            $this->loaded[$key] = $cached;

            return $cached;
        }

        return null;
    }

    /**
     * Pre-load a catalog directly (bypasses loader — used in tests and warm-up).
     */
    public function addCatalog(MessageCatalogContract $catalog): void
    {
        $cacheKey = $this->cacheKey($catalog->locale(), $catalog->domain());
        $this->loaded[$cacheKey] = $catalog;
    }

    // ── Internal ─────────────────────────────────────────────────────────

    /**
     * The catalog of a locale and domain: the loaded one, else the cached
     * one, else the one read from its registered path (which dispatches
     * CatalogLoaded and fills the cache). Null when no path is registered.
     *
     * A variant without a path of its own gets the catalog of the locale
     * whose path serves it (addPath()). The catalog, its entry in the cache
     * and the event name that locale. The cache is asked once for a domain
     * that a locale with paths lacks, not for each message.
     */
    public function catalog(Locale $locale, string $domain): ?MessageCatalogContract
    {
        $key = $this->cacheKey($locale, $domain);

        if (isset($this->loaded[$key])) {
            return $this->loaded[$key];
        }

        $source = $this->sourceTag($locale, $domain);
        if ($source !== $locale->tag) {
            return $this->loaded[$source . ':' . $domain] ?? $this->catalog(Locale::of($source), $domain);
        }

        $path = $this->translationPaths[$locale->tag][$domain] ?? null;

        if ($path === null && isset($this->absent[$key])) {
            return null;
        }

        // Try persistent cache first
        $cached = $this->cache->get($locale, $domain);
        if ($cached !== null) {
            $this->loaded[$key] = $cached;

            return $cached;
        }

        if ($path === null) {
            // Kept only for a locale with files, so the variants in use leave nothing behind.
            if (isset($this->translationPaths[$locale->tag])) {
                $this->absent[$key] = true;
            }

            return null;
        }

        $catalog = $this->loader->load(resource: $path, locale: $locale, domain: $domain);

        $this->loaded[$key] = $catalog;
        $this->cache->set($catalog);
        $this->dispatch(new CatalogLoaded(locale: $locale, domain: $domain, stats: $catalog->stats()));

        return $catalog;
    }

    /**
     * The tag of the locale whose files serve $locale in the domain: itself,
     * or the nearest of its language with its script and its language alone
     * that has a path. $locale itself again when none of them has one.
     */
    private function sourceTag(Locale $locale, string $domain): string
    {
        $withScript = $locale->script === null ? $locale->language : $locale->language . '-' . $locale->script;

        foreach ([$locale->tag, $withScript, $locale->language] as $tag) {
            if (isset($this->translationPaths[$tag][$domain])) {
                return $tag;
            }
        }

        return $locale->tag;
    }

    private function applyFallbackMode(string $key, Locale $locale, string $domain): string
    {
        // Dispatch TranslationMissing only for modes that explicitly opt-in to observability
        $shouldDispatch = match ($this->fallbackMode) {
            FallbackMode::ReturnKeyAndDispatchEvent,
            FallbackMode::ThrowException => true,
            default => false,
        };

        if ($shouldDispatch) {
            $this->dispatch(new TranslationMissing(key: $key, locale: $locale, domain: $domain));
        }

        return match ($this->fallbackMode) {
            FallbackMode::ReturnKey,
            FallbackMode::ReturnKeyAndDispatchEvent,
            FallbackMode::UseFallbackLocale => $key,   // fallback chain already exhausted above
            FallbackMode::ReturnEmpty       => '',
            FallbackMode::ThrowException    => throw TranslationNotFoundException::keyMissing(key: $key, locale: $locale, domain: $domain),
        };
    }

    private function cacheKey(Locale $locale, string $domain): string
    {
        return $locale->tag . ':' . $domain;
    }

    private function dispatch(object $event): void
    {
        foreach ($this->eventListeners as $listener) {
            $listener($event);
        }
    }
}
