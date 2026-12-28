<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Cache;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;

// ── Cache: NullCatalogCache ──────────────────────────────────────────

/**
 * A CatalogCache that keeps nothing: every get() misses, so catalogs are
 * read from their source each time. For development, tests and one-off CLI
 * commands.
 *
 * Preconditions: none.
 *
 * Thread-safety: holds no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Cache\NullCatalogCache;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $cache = new NullCatalogCache();
 * $cache->set(new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay']));
 *
 * assert($cache->get(Locale::of('en'), 'messages') === null);
 * ```
 *
 * References: ADR-I18N-003; Spec V4.3.3 §5 (Null Object). ARFA 1.3 P1: no
 * state.
 *
 * @see https://en.wikipedia.org/wiki/Null_object_pattern
 *
 * @api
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
