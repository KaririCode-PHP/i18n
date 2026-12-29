<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: CatalogCache ───────────────────────────────────────────

/**
 * The port for caching built catalogs by locale and domain, so a catalog is
 * parsed once and reused, whatever stores it (process memory, a PSR-16
 * backend, shared memory).
 *
 * Preconditions: implementations treat a failing store as a miss; a cache
 * never breaks translation.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: writes to the implementation's store.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Contract\CatalogCache;
 * use KaririCode\I18n\Contract\MessageCatalog;
 * use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
 * use KaririCode\I18n\Core\MessageCatalog as Catalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * function catalogFor(CatalogCache $cache, Locale $locale): ?MessageCatalog
 * {
 *     return $cache->get($locale, 'messages');
 * }
 *
 * $cache = new InMemoryCatalogCache();
 * $catalog = new Catalog(Locale::of('en'), 'messages', ['cart' => 'Cart']);
 * $cache->set($catalog);
 *
 * assert(catalogFor($cache, Locale::of('en'))?->get('cart') === 'Cart');
 * assert(catalogFor($cache, Locale::of('fr')) === null);
 * ```
 *
 * References: ADR-I18N-003; Spec V4.3.3 §5 (contracts as interfaces). ARFA
 * 1.3 P4: no backend in the contract.
 *
 * @see https://www.php-fig.org/psr/psr-16/
 *
 * @api
 */
interface CatalogCache
{
    /**
     * Retrieve a cached catalog or null on miss.
     */
    public function get(Locale $locale, string $domain): ?MessageCatalog;

    /**
     * Store a catalog with optional TTL in seconds (null = forever).
     */
    public function set(MessageCatalog $catalog, ?int $ttl = null): void;

    /**
     * Invalidate the cached catalog for a locale + domain pair.
     */
    public function invalidate(Locale $locale, string $domain): void;

    /**
     * Invalidate all cached catalogs for a locale across all domains.
     */
    public function invalidateLocale(Locale $locale): void;

    /**
     * Pre-warm the cache by storing multiple catalogs in one pass.
     *
     * @param list<MessageCatalog> $catalogs
     */
    public function warm(array $catalogs, ?int $ttl = null): void;
}
