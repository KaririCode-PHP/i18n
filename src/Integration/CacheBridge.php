<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;
use Psr\SimpleCache\CacheInterface;

// ── Integration: CacheBridge ─────────────────────────────────────────
// Adapts PSR-16 SimpleCache to the CatalogCache contract.
// Suitable for Redis (via kariricode/cache) and APCu in production.
// ADR-I18N-003: Production catalog caching strategy.
// ─────────────────────────────────────────────────────────────────────

/**
 * PSR-16 SimpleCache adapter for CatalogCache.
 *
 * A catalog is stored as a plain array (format version, locale tag, domain,
 * messages) and rebuilt through MessageCatalogImpl on read, which validates
 * every message again. Nothing is unserialized by this package (Spec V4.3.3
 * §23.4); an entry that does not match the requested locale and domain, or
 * fails validation, is a miss.
 *
 * Cache key format: "i18n:{locale_tag}:{domain}" (e.g. "i18n:pt-BR:messages")
 *
 * Requires: psr/simple-cache (already in require section of composer.json).
 * Suggested backend: kariricode/cache (Redis, APCu, Filesystem).
 */
final class CacheBridge implements CatalogCache
{
    private const KEY_PREFIX = 'i18n:';

    /** Version of the stored array; entries of another version are misses. */
    private const FORMAT = 1;

    public function __construct(
        private readonly CacheInterface $psr16,
        private readonly int $defaultTtl = 3600,
    ) {}

    #[\Override]
    public function get(Locale $locale, string $domain): ?MessageCatalog
    {
        try {
            $messages = self::messagesOf($this->psr16->get($this->cacheKey($locale, $domain)), $locale, $domain);
        } catch (\Throwable) {
            return null; // Never let cache failures break translation
        }

        if ($messages === null) {
            return null;
        }

        try {
            return new MessageCatalogImpl($locale, $domain, $messages, fromCache: true);
        } catch (LoaderException) {
            return null;
        }
    }

    #[\Override]
    public function set(MessageCatalog $catalog, ?int $ttl = null): void
    {
        try {
            $this->psr16->set(
                $this->cacheKey($catalog->locale(), $catalog->domain()),
                $this->entry($catalog),
                $ttl ?? $this->defaultTtl,
            );
        } catch (\Throwable) {
            // Cache write failures are silent — MessageResolver falls back to disk
        }
    }

    #[\Override]
    public function invalidate(Locale $locale, string $domain): void
    {
        try {
            $this->psr16->delete($this->cacheKey($locale, $domain));
        } catch (\Throwable) {
        }
    }

    #[\Override]
    public function invalidateLocale(Locale $locale): void
    {
        // PSR-16 has no prefix-delete; best-effort via known domains
        // Application should call invalidate() per domain explicitly for full cleanup
    }

    #[\Override]
    public function warm(array $catalogs, ?int $ttl = null): void
    {
        $values = [];
        foreach ($catalogs as $catalog) {
            $values[$this->cacheKey($catalog->locale(), $catalog->domain())] = $this->entry($catalog);
        }

        try {
            $this->psr16->setMultiple($values, $ttl ?? $this->defaultTtl);
        } catch (\Throwable) {
        }
    }

    /**
     * The messages of a stored entry, or null when the entry is not a
     * current-format array for this locale and domain.
     *
     * @return array<array-key, mixed>|null
     */
    private static function messagesOf(mixed $entry, Locale $locale, string $domain): ?array
    {
        if (!is_array($entry)
            || ($entry['format'] ?? null) !== self::FORMAT
            || ($entry['locale'] ?? null) !== $locale->tag
            || ($entry['domain'] ?? null) !== $domain
            || !isset($entry['messages'])
            || !is_array($entry['messages'])
        ) {
            return null;
        }

        return $entry['messages'];
    }

    /**
     * @return array{format: int, locale: string, domain: string, messages: array<string, string>}
     */
    private function entry(MessageCatalog $catalog): array
    {
        $messages = [];
        foreach ($catalog->keys() as $key) {
            $messages[$key] = $catalog->get($key) ?? '';
        }

        return ['format' => self::FORMAT, 'locale' => $catalog->locale()->tag, 'domain' => $catalog->domain(), 'messages' => $messages];
    }

    private function cacheKey(Locale $locale, string $domain): string
    {
        return self::KEY_PREFIX . $locale->tag . ':' . $domain;
    }
}
