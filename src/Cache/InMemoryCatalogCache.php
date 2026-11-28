<?php

declare(strict_types=1);

namespace KaririCode\I18n\Cache;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;

// ── Cache: InMemoryCatalogCache ──────────────────────────────────────

/**
 * Process-scoped in-memory catalog cache.
 *
 * Stores catalogs in a static array for the duration of the PHP process.
 * Suitable for PHP-FPM (per-request isolation) and CLI commands.
 *
 * For Swoole/FrankenPHP long-running processes, use CacheBridge backed
 * by Redis or APCu to share across coroutines (ADR-I18N-003).
 *
 * @see \KaririCode\I18n\Integration\CacheBridge for PSR-16-backed production cache
 */
final class InMemoryCatalogCache implements CatalogCache
{
    /** @var array<string, MessageCatalog> */
    private array $store = [];

    #[\Override]
    public function get(Locale $locale, string $domain): ?MessageCatalog
    {
        return $this->store[$this->key($locale, $domain)] ?? null;
    }

    #[\Override]
    public function set(MessageCatalog $catalog, ?int $ttl = null): void
    {
        // TTL is ignored for in-memory — entries live for the process lifetime
        $this->store[$this->key($catalog->locale(), $catalog->domain())] = $catalog;
    }

    #[\Override]
    public function invalidate(Locale $locale, string $domain): void
    {
        unset($this->store[$this->key($locale, $domain)]);
    }

    #[\Override]
    public function invalidateLocale(Locale $locale): void
    {
        $prefix = $locale->tag . ':';

        foreach (array_keys($this->store) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->store[$key]);
            }
        }
    }

    #[\Override]
    public function warm(array $catalogs, ?int $ttl = null): void
    {
        foreach ($catalogs as $catalog) {
            $this->set($catalog, $ttl);
        }
    }

    public function count(): int
    {
        return count($this->store);
    }

    public function clear(): void
    {
        $this->store = [];
    }

    private function key(Locale $locale, string $domain): string
    {
        return $locale->tag . ':' . $domain;
    }
}
