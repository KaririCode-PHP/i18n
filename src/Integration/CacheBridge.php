<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\ValueObject\CatalogStats;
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
 * Catalogs are serialized via PHP's native serialize() — safe because
 * MessageCatalogImpl contains only scalar arrays and value objects.
 *
 * Cache key format: "i18n:{locale_tag}:{domain}" (e.g. "i18n:pt-BR:messages")
 *
 * Requires: psr/simple-cache (already in require section of composer.json).
 * Suggested backend: kariricode/cache (Redis, APCu, Filesystem).
 */
final class CacheBridge implements CatalogCache
{
    private const KEY_PREFIX = 'i18n:';

    public function __construct(
        private readonly CacheInterface $psr16,
        private readonly int $defaultTtl = 3600,
    ) {}

    #[\Override]
    public function get(Locale $locale, string $domain): ?MessageCatalog
    {
        try {
            $serialized = $this->psr16->get($this->cacheKey($locale, $domain));
            if (!is_string($serialized)) {
                return null;
            }

            // Whitelist MessageCatalogImpl AND its nested value objects (Locale,
            // CatalogStats); omitting them yields __PHP_Incomplete_Class for the
            // nested graph, which fatals on the first method call.
            $catalog = unserialize($serialized, [
                'allowed_classes' => [
                    MessageCatalogImpl::class,
                    Locale::class,
                    CatalogStats::class,
                ],
            ]);

            return $catalog instanceof MessageCatalog ? $catalog : null;
        } catch (\Throwable) {
            return null; // Never let cache failures break translation
        }
    }

    #[\Override]
    public function set(MessageCatalog $catalog, ?int $ttl = null): void
    {
        try {
            $this->psr16->set(
                $this->cacheKey($catalog->locale(), $catalog->domain()),
                serialize($catalog),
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
            $values[$this->cacheKey($catalog->locale(), $catalog->domain())] = serialize($catalog);
        }

        try {
            $this->psr16->setMultiple($values, $ttl ?? $this->defaultTtl);
        } catch (\Throwable) {
        }
    }

    private function cacheKey(Locale $locale, string $domain): string
    {
        return self::KEY_PREFIX . $locale->tag . ':' . $domain;
    }
}
