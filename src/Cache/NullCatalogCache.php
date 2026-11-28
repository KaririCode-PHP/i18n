<?php

declare(strict_types=1);

namespace KaririCode\I18n\Cache;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;

// ── Cache: NullCatalogCache ──────────────────────────────────────────

/**
 * No-op cache — every get() returns null.
 *
 * Use cases:
 *   - Development environments (always reads from disk)
 *   - CLI commands where cache warm-up is not desired
 *   - Unit tests that need deterministic behaviour
 *
 * @see \KaririCode\I18n\Cache\InMemoryCatalogCache  for process-scoped caching
 * @see \KaririCode\I18n\Integration\CacheBridge      for PSR-16 production caching
 */
final class NullCatalogCache implements CatalogCache
{
    #[\Override]
    public function get(Locale $locale, string $domain): ?MessageCatalog
    {
        return null;
    }

    #[\Override]
    public function set(MessageCatalog $catalog, ?int $ttl = null): void
    {
        // intentionally empty
    }

    #[\Override]
    public function invalidate(Locale $locale, string $domain): void
    {
        // intentionally empty
    }

    #[\Override]
    public function invalidateLocale(Locale $locale): void
    {
        // intentionally empty
    }

    #[\Override]
    public function warm(array $catalogs, ?int $ttl = null): void
    {
        // intentionally empty
    }
}
