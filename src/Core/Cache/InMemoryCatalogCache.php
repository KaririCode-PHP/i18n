<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Cache;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;

// ── Cache: InMemoryCatalogCache ──────────────────────────────────────

/**
 * Keeps loaded catalogs in an array owned by the instance, for the life of
 * the object: per request under PHP-FPM, per worker under Swoole,
 * FrankenPHP or RoadRunner.
 *
 * For catalogs shared between workers, use CacheBridge over a PSR-16 backend
 * (ADR-I18N-003).
 *
 * Preconditions: none.
 *
 * Thread-safety: mutable; one instance per process or coroutine context.
 *
 * Side effects: holds every catalog it is given until invalidated or
 * cleared.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $cache = new InMemoryCatalogCache();
 * $cache->set(new MessageCatalog(Locale::of('pt-BR'), 'messages', ['pay' => 'Pagar']));
 *
 * assert($cache->get(Locale::of('pt-BR'), 'messages')?->get('pay') === 'Pagar');
 * $cache->invalidateLocale(Locale::of('pt-BR'));
 * assert($cache->count() === 0);
 * ```
 *
 * References: ADR-I18N-003; Spec V4.3.3 §5. ARFA 1.3 P5: count() exposes
 * the cache size.
 *
 * @see https://www.php-fig.org/psr/psr-16/
 *
 * @api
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
