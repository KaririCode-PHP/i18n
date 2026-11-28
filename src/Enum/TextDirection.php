<?php

declare(strict_types=1);

namespace KaririCode\I18n\Enum;

// ── Enum: TextDirection ──────────────────────────────────────────────

/**
 * Unicode bidirectional text direction.
 *
 * Used for HTML dir attribute injection and RTL layout toggles.
 * Reference: https://www.w3.org/International/articles/inline-bidi-markup/
 */
enum TextDirection
{
    /** Left-to-right: Latin, Cyrillic, Greek, CJK, etc. */
    case Ltr;

    /** Right-to-left: Arabic, Hebrew, Persian (Farsi), Urdu, Pashto. */
    case Rtl;

    /**
     * HTML attribute value ("ltr" or "rtl").
     */
    public function htmlAttribute(): string
    {
        return match ($this) {
            self::Ltr => 'ltr',
            self::Rtl => 'rtl',
        };
    }

    /**
     * CSS logical direction class name.
     */
    public function cssClass(): string
    {
        return match ($this) {
            self::Ltr => 'dir-ltr',
            self::Rtl => 'dir-rtl',
        };
    }
}
