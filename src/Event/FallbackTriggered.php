<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: FallbackTriggered ─────────────────────────────────────────

/**
 * Fired when a key is resolved via a fallback locale (not the primary).
 *
 * Indicates a gap in the primary locale's catalog.
 * Can be used to auto-populate missing translation queues.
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
