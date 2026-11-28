<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: LocaleChanged ─────────────────────────────────────────────

/**
 * Signals that the application switched the active locale.
 *
 * Dispatched by application code (e.g. a locale middleware): the
 * component never mutates the active locale — LocaleContext::withLocale()
 * returns a new context — so it has no point of its own to fire this.
 * Useful for invalidating locale-dependent caches (date and number
 * formats, RTL/LTR layout switches).
 */
final readonly class LocaleChanged
{
    public float $occurredAt;

    public function __construct(
        public Locale $previousLocale,
        public Locale $newLocale,
    ) {
        $this->occurredAt = microtime(true);
    }
}
