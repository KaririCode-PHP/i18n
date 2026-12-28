<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Exception\InvalidCatalogMessageException;
use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;
use Psr\SimpleCache\CacheInterface;

// ── Integration: CacheBridge ─────────────────────────────────────────
// Adapts PSR-16 SimpleCache to the CatalogCache contract.
// Suitable for Redis (via kariricode/cache) and APCu in production.
// ADR-I18N-003: Production catalog caching strategy.
// ─────────────────────────────────────────────────────────────────────

/**
 * Shares built catalogs between workers through a PSR-16 cache, so each
 * worker does not parse the same translation files again. A catalog is
 * stored as a plain array (format version, locale tag, domain, messages)
 * under "i18n:{tag}:{domain}" and rebuilt through MessageCatalog on
 * read, which validates every message again. Nothing is unserialized (Spec
 * V4.3.3 §23.4): an entry of another format, locale or domain, or that fails
 * validation, is a miss.
 *
 * Preconditions: the backend stores arrays (PSR-16 requires any
 * serializable value) and accepts ":" in a key, which PSR-16 reserves; a
 * backend that refuses it, such as the SimpleCache of kariricode/cache,
 * stores nothing.
 *
 * Thread-safety: holds only the backend and the default TTL.
 *
 * Side effects: reads and writes the backend; a failing backend is a miss
 * or a skipped write, never an error. invalidateLocale() cannot enumerate
 * PSR-16 keys and leaves entries to expire.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Integration\CacheBridge;
 * use KaririCode\I18n\ValueObject\Locale;
 * use Psr\SimpleCache\CacheInterface;
 *
 * // Any PSR-16 cache serves; this one keeps the entries in an array
 * $psr16 = new class implements CacheInterface {
 *     public array $items = [];
 *     public function get(string $key, mixed $default = null): mixed
 *     {
 *         return $this->items[$key] ?? $default;
 *     }
 *     public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
 *     {
 *         $this->items[$key] = $value;
 *         return true;
 *     }
 *     public function delete(string $key): bool { unset($this->items[$key]); return true; }
 *     public function clear(): bool { $this->items = []; return true; }
 *     public function getMultiple(iterable $keys, mixed $default = null): iterable { return []; }
 *     public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
 *     {
 *         return true;
 *     }
 *     public function deleteMultiple(iterable $keys): bool { return true; }
 *     public function has(string $key): bool { return isset($this->items[$key]); }
 * };
 * $cache = new CacheBridge($psr16, defaultTtl: 86400);
 * $cache->set(new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay']));
 *
 * assert(array_keys($psr16->items) === ['i18n:en:messages']);
 * assert($cache->get(Locale::of('en'), 'messages')?->stats()->fromCache === true);
 * ```
 *
 * References: ADR-I18N-003; Spec V4.3.3 §23.4. ARFA 1.3 P4: any PSR-16
 * backend.
 *
 * @see https://www.php-fig.org/psr/psr-16/
 *
 * @api
 */
final class CacheBridge implements CatalogCache
{
    private const string KEY_PREFIX = 'i18n:';

    /** Version of the stored array; entries of another version are misses. */
    private const int FORMAT = 1;

    public function __construct(
        private readonly CacheInterface $psr16,
        private readonly int $defaultTtl = 3600,
    ) {}

    #[\Override]
    public function get(Locale $locale, string $domain): ?MessageCatalogContract
    {
        try {
            $messages = self::messagesOf(entry: $this->psr16->get($this->cacheKey($locale, $domain)), locale: $locale, domain: $domain);
        } catch (\Throwable) {
            return null; // Never let cache failures break translation
        }

        if ($messages === null) {
            return null;
        }

        try {
            return new MessageCatalog(locale: $locale, domain: $domain, messages: $messages, fromCache: true);
        } catch (InvalidCatalogMessageException) {
            return null;
        }
    }

    #[\Override]
    public function set(MessageCatalogContract $catalog, ?int $ttl = null): void
    {
        try {
            // Positional: PSR-16 implementations may name their parameters differently.
            $this->psr16->set(
                key: $this->cacheKey($catalog->locale(), $catalog->domain()),
                value: $this->entry($catalog),
                ttl: $ttl ?? $this->defaultTtl,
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
    private function entry(MessageCatalogContract $catalog): array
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
