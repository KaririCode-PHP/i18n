<?php

declare(strict_types=1);

namespace KaririCode\I18n\Enum;

// ── Enum: PluralCategory ─────────────────────────────────────────────
// CLDR plural categories per Unicode TR35.
// See: https://unicode.org/reports/tr35/tr35-numbers.html#Language_Plural_Rules
// ─────────────────────────────────────────────────────────────────────

/**
 * The six CLDR plural categories; most languages use a subset (English: one
 * and other; Arabic: all six; Japanese: other only).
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
 * use KaririCode\I18n\Enum\PluralCategory;
 *
 * assert(PluralCategory::Few->cldrKeyword() === 'few');
 * assert(PluralCategory::Other->isDefault() && !PluralCategory::One->isDefault());
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5 (pure enums, E-003). ARFA 1.3
 * P4: a closed set independent of transport.
 *
 * @see https://unicode.org/reports/tr35/tr35-numbers.html#Language_Plural_Rules
 *
 * @api
 */
enum PluralCategory
{
    /** Exactly zero in a locale that marks zero distinctly (e.g. Arabic). */
    case Zero;

    /** Singular form (e.g. "1 item" in English). */
    case One;

    /** Dual form (e.g. Arabic dual, Slovenian dual). */
    case Two;

    /** "Few" form in languages with three-way distinction (e.g. Russian, Polish). */
    case Few;

    /** "Many" form (e.g. Polish plural for numbers ending in 2–4). */
    case Many;

    /**
     * Default / catch-all form used when no specific category matches.
     * Always present in every locale.
     */
    case Other;

    /**
     * Whether this category is the default fallback.
     */
    public function isDefault(): bool
    {
        return $this === self::Other;
    }

    /**
     * CLDR selector keyword used in ICU plural patterns
     * ("zero", "one", "two", "few", "many", "other").
     */
    public function cldrKeyword(): string
    {
        return match ($this) {
            self::Zero  => 'zero',
            self::One   => 'one',
            self::Two   => 'two',
            self::Few   => 'few',
            self::Many  => 'many',
            self::Other => 'other',
        };
    }
}
