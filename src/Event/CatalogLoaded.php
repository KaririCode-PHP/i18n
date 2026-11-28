<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\CatalogStats;
use KaririCode\I18n\ValueObject\Locale;

// ── Event: CatalogLoaded ─────────────────────────────────────────────

/**
 * Fired after a MessageCatalog is loaded from disk or network.
 *
 * Carries CatalogStats for load time monitoring and alerting
 * when catalogs grow too large or load too slowly (ARFA 1.3 P5).
 */
final readonly class CatalogLoaded
{
    public float $occurredAt;

    public function __construct(
        public Locale $locale,
        public string $domain,
        public CatalogStats $stats,
    ) {
        $this->occurredAt = microtime(true);
    }
}
