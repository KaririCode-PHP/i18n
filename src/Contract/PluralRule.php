<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\Enum\PluralCategory;
use KaririCode\I18n\ValueObject\Locale;

// ── Contract: PluralRule ─────────────────────────────────────────────

/**
 * The port that maps a number to its CLDR plural category (zero, one, two,
 * few, many, other) for a locale; most languages use a subset.
 *
 * Preconditions: appliesTo() says whether the locale has a rule; without one
 * the category is "other".
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Plural\CldrPluralEngine;
 * use KaririCode\I18n\Enum\PluralCategory;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $rule = new CldrPluralEngine();
 *
 * assert($rule->appliesTo(Locale::of('pt-BR')));
 * assert($rule->categorize(1, Locale::of('en')) === PluralCategory::One);
 * assert($rule->categorize(2, Locale::of('en')) === PluralCategory::Other);
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: numbers and
 * locales only.
 *
 * @see https://unicode.org/reports/tr35/tr35-numbers.html#Language_Plural_Rules
 *
 * @api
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
