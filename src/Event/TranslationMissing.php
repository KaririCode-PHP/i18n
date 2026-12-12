<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: TranslationMissing ────────────────────────────────────────
// ARFA 1.3 P5 — Continuous observability.
// Dispatched whenever a key is absent from all catalogs in the fallback chain.
// ─────────────────────────────────────────────────────────────────────

/**
 * Raised when a key is absent from every catalog of the fallback chain,
 * under the fallback modes that report it (ReturnKeyAndDispatchEvent,
 * ThrowException): feed monitoring, translation queues or CI alerts.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; `$occurredAt` is read from the clock when built.
 *
 * Example:
 *
 *     $listener = static function (object $event) use ($logger): void {
 *         if ($event instanceof TranslationMissing) {
 *             $logger->notice('missing translation', ['key' => $event->key]);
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
final readonly class TranslationMissing
{
    public float $occurredAt;

    public function __construct(
        public string $key,
        public Locale $locale,
        public string $domain,
    ) {
        $this->occurredAt = microtime(true);
    }
}
