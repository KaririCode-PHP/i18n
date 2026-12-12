<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\CatalogStats;
use KaririCode\I18n\ValueObject\Locale;

// ── Event: CatalogLoaded ─────────────────────────────────────────────

/**
 * Raised by MessageResolver after it reads a catalog through its loader
 * (not on cache hits), with the catalog's statistics, so load time and
 * size can be watched and alerted on.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; `$occurredAt` is read from the clock when built.
 *
 * Example:
 *
 *     $listener = static function (object $event) use ($metrics): void {
 *         if ($event instanceof CatalogLoaded) {
 *             $metrics->histogram('i18n.catalog.load_ms', $event->stats->loadTimeMs);
 *         }
 *     };
 *
 * References: ADR-I18N-003; Spec V4.3.3 §5 (events are final readonly).
 * ARFA 1.3 P5: observability events.
 *
 * @see https://www.php-fig.org/psr/psr-14/
 *
 * @api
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
