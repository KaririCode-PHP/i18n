<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\Enum\PluralCategory;
use KaririCode\I18n\ValueObject\Locale;

// ── Contract: PluralRule ─────────────────────────────────────────────

/**
 * Maps a numeric value to a CLDR plural category.
 *
 * CLDR (Unicode Common Locale Data Repository) defines 6 plural
 * categories: zero, one, two, few, many, other.  Most languages
 * use a subset.  Rules are locale-specific.
 *
 * Reference: https://unicode.org/reports/tr35/tr35-numbers.html#Language_Plural_Rules
 *
 * Pure PHP implementation requires no ext-intl.
 * When ext-intl is available, IntlPluralRule is preferred (ADR-I18N-004).
 */
interface PluralRule
{
    /**
     * Determine the plural category for $n in $locale.
     *
     * $n may be an integer or a decimal (e.g. 1.5 → "other" in English).
     */
    public function categorize(int|float $n, Locale $locale): PluralCategory;

    /**
     * Whether this rule applies to the given locale.
     */
    public function appliesTo(Locale $locale): bool;
}
