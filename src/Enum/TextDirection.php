<?php

declare(strict_types=1);

namespace KaririCode\I18n\Enum;

// ── Enum: TextDirection ──────────────────────────────────────────────

/**
 * The writing direction of a locale, with the HTML dir value and a CSS
 * class for layout switches.
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum; immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Enum\TextDirection;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $direction = Locale::of('ar')->textDirection();
 *
 * assert($direction === TextDirection::Rtl && $direction->htmlAttribute() === 'rtl');
 * ```
 *
 * References: ADR-I18N-001; Spec V4.3.3 §5 (pure enums, E-003). ARFA 1.3
 * P4: no output format assumed.
 *
 * @see https://www.w3.org/International/articles/inline-bidi-markup/
 *
 * @api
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
