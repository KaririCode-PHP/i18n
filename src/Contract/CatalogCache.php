<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: CatalogCache ───────────────────────────────────────────

/**
 * Caches compiled MessageCatalog instances.
 *
 * Separating catalog caching from PSR-16 allows specialized
 * implementations (opcode cache, shared memory) without coupling
 * to a specific cache backend.
 *
 * ARFA 1.3 P2 — reactive: warm() pre-populates asynchronously.
 *
 * @see \KaririCode\I18n\Cache\NullCatalogCache
 * @see \KaririCode\I18n\Integration\CacheBridge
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
