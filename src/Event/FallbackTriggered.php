<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: FallbackTriggered ─────────────────────────────────────────

/**
 * Raised when a key is answered by a fallback locale instead of the one
 * asked for: a gap in the primary catalog, worth queueing for translation.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; `$occurredAt` is read from the clock when built.
 *
 * Example:
 *
 *     $listener = static function (object $event) use (&$gaps): void {
 *         if ($event instanceof FallbackTriggered) {
 *             $gaps[] = "{$event->primaryLocale}:{$event->key}";
 *         }
 *     };
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P5: observability
 * events.
 *
 * @see https://www.php-fig.org/psr/psr-14/
 *
 * @api
 */
final readonly class FallbackTriggered
{
    public float $occurredAt;

    public function __construct(
        public string $key,
        public Locale $primaryLocale,
        public Locale $fallbackLocale,
        public string $domain,
    ) {
        $this->occurredAt = microtime(true);
    }
}
