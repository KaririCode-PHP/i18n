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
 * ```php
 * use KaririCode\I18n\Event\CatalogLoaded;
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 *
 * $path = sys_get_temp_dir() . '/i18n-loaded-' . getmypid() . '.json';
 * file_put_contents($path, '{"pay": "Pay", "back": "Back"}');
 * $loaded = [];
 * $listener = static function (object $event) use (&$loaded): void {
 *     if ($event instanceof CatalogLoaded) {
 *         $loaded[$event->locale->tag] = $event->stats->keyCount;
 *     }
 * };
 * $provider = I18nServiceProvider::create([
 *     'translation_paths' => ['en' => ['messages' => $path]],
 *     'event_listeners' => [$listener],
 * ]);
 * $provider->translator()->trans('pay');
 * unlink($path);
 *
 * assert($loaded === ['en' => 2]);
 * ```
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
