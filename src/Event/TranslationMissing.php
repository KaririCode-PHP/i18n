<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: TranslationMissing ────────────────────────────────────────
// ARFA 1.3 P5 — Continuous observability.
// Dispatched whenever a key is absent from all catalogs in the fallback chain.
// ─────────────────────────────────────────────────────────────────────

/**
 * Fired when a translation key cannot be resolved in any fallback locale.
 *
 * Subscribe to this event to:
 *   - Log missing translations to a monitoring system
 *   - Auto-queue keys for translation in a SaaS platform
 *   - Trigger CI alerts on new missing keys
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
