<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Plural;

use KaririCode\I18n\Contract\PluralRule;
use KaririCode\I18n\Enum\PluralCategory;
use KaririCode\I18n\ValueObject\Locale;
use KaririCode\I18n\ValueObject\PluralOperands;

// ── Plural: CldrPluralEngine ─────────────────────────────────────────
// Pure PHP cardinal plural rules for 43 CLDR locales — no ext-intl.
// Rules follow CLDR 47; the parity suite compares them with ext-intl.
// Reference: https://www.unicode.org/cldr/charts/47/supplemental/language_plural_rules.html
// ─────────────────────────────────────────────────────────────────────

/**
 * CLDR cardinal plural rules in pure PHP. Each rule is written in the TR35
 * operands (n, i, v, f, t) of PluralOperands, so it can be compared line by
 * line with the CLDR chart; the parity suite compares every rule with
 * ext-intl. Lookup tries the full tag first ("pt-PT" has its own rule), then
 * the language.
 *
 * Languages without an entry resolve to "other": right for the
 * CJK/Thai/Indonesian family, a known limit otherwise (supportedLocales()
 * lists the covered tags).
 *
 * Preconditions: none.
 *
 * Thread-safety: the rule table is built once in the constructor and only
 * read afterwards.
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
 * $rules = new CldrPluralEngine();
 *
 * assert($rules->categorize(1.5, Locale::of('fr')) === PluralCategory::One);
 * assert($rules->categorize(1.5, Locale::of('en')) === PluralCategory::Other);
 * assert($rules->categorize(3, Locale::of('ar')) === PluralCategory::Few);
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: no ext-intl
 * needed.
 *
 * @see https://www.unicode.org/cldr/charts/47/supplemental/language_plural_rules.html
 *
 * @api
 */
final class CldrPluralEngine implements PluralRule
{
    // ── Dispatch table ───────────────────────────────────────────────────

    /** @var array<string, \Closure(PluralOperands): PluralCategory> */
    private readonly array $rules;

    public function __construct()
    {
        $this->rules = $this->buildRules();
    }

    // ── PluralRule ───────────────────────────────────────────────────────

    #[\Override]
    public function categorize(int|float $n, Locale $locale): PluralCategory
    {
        if (is_float($n) && !is_finite($n)) {
            return PluralCategory::Other;
        }

        $rule = $this->rules[$locale->tag] ?? $this->rules[$locale->language] ?? null;

        return $rule === null ? PluralCategory::Other : $rule(PluralOperands::of($n));
    }

    #[\Override]
    public function appliesTo(Locale $locale): bool
    {
        return isset($this->rules[$locale->tag]) || isset($this->rules[$locale->language]);
    }

    /**
     * Locale keys with an explicit rule (language subtags plus "pt-PT").
     *
     * @return list<string>
     */
    public function supportedLocales(): array
    {
        return array_keys($this->rules);
    }

    // ── Rule table ───────────────────────────────────────────────────────

    /**
     * @return array<string, \Closure(PluralOperands): PluralCategory>
     */
    private function buildRules(): array
    {
        $integerOne = $this->integerOne(...);
        $exactOne = $this->exactOne(...);
        $none = static fn(PluralOperands $o): PluralCategory => PluralCategory::Other;

        return [
            // one: i = 1 and v = 0
            'en' => $integerOne, 'de' => $integerOne, 'nl' => $integerOne,
            'sv' => $integerOne, 'fi' => $integerOne, 'et' => $integerOne,
            // one: n = 1
            'nb' => $exactOne, 'nn' => $exactOne, 'no' => $exactOne,
            'el' => $exactOne, 'eu' => $exactOne, 'hu' => $exactOne,
            'tr' => $exactOne, 'bg' => $exactOne,
            // one: n = 1 or t != 0 and i = 0,1
            'da' => $this->danish(...),
            // one: i = 0 or n = 1
            'fa' => $this->zeroOrExactOne(...), 'hi' => $this->zeroOrExactOne(...),
            // Romance with the "million" many category
            'it' => $this->withMillionMany($integerOne),
            'ca' => $this->withMillionMany($integerOne),
            'es' => $this->withMillionMany($exactOne),
            'pt-PT' => $this->withMillionMany($integerOne),
            'pt' => $this->withMillionMany($this->zeroOrOneInteger(...)),
            'fr' => $this->withMillionMany($this->zeroOrOneInteger(...)),
            'ro' => $this->romanian(...),
            // Slavic
            'ru' => $this->eastSlavic(...), 'uk' => $this->eastSlavic(...), 'be' => $this->eastSlavic(...),
            'pl' => $this->polish(...),
            'cs' => $this->czechSlovak(...), 'sk' => $this->czechSlovak(...),
            'sl' => $this->slovenian(...),
            'hr' => $this->southSlavic(...), 'sr' => $this->southSlavic(...), 'bs' => $this->southSlavic(...),
            // Semitic
            'he' => $this->hebrew(...),
            'ar' => $this->arabic(...),
            // No grammatical number
            'zh' => $none, 'ja' => $none, 'ko' => $none, 'vi' => $none,
            'th' => $none, 'id' => $none, 'ms' => $none,
        ];
    }

    // ── Rule families ────────────────────────────────────────────────────

    /** one: i = 1 and v = 0 */
    private function integerOne(PluralOperands $o): PluralCategory
    {
        return $o->i === 1 && $o->v === 0 ? PluralCategory::One : PluralCategory::Other;
    }

    /** one: n = 1 */
    private function exactOne(PluralOperands $o): PluralCategory
    {
        return $o->n === 1.0 ? PluralCategory::One : PluralCategory::Other;
    }

    /** one: i = 0,1 (fr, pt) */
    private function zeroOrOneInteger(PluralOperands $o): PluralCategory
    {
        return $o->i === 0 || $o->i === 1 ? PluralCategory::One : PluralCategory::Other;
    }

    /** one: i = 0 or n = 1 (fa, hi) */
    private function zeroOrExactOne(PluralOperands $o): PluralCategory
    {
        return $o->i === 0 || $o->n === 1.0 ? PluralCategory::One : PluralCategory::Other;
    }

    /** one: n = 1 or t != 0 and i = 0,1 */
    private function danish(PluralOperands $o): PluralCategory
    {
        return $o->n === 1.0 || ($o->t !== 0 && ($o->i === 0 || $o->i === 1))
            ? PluralCategory::One
            : PluralCategory::Other;
    }

    /**
     * Adds many: e = 0 and i != 0 and i % 1000000 = 0 and v = 0.
     *
     * The compact exponent e is always 0 for a plain number.
     *
     * @param \Closure(PluralOperands): PluralCategory $base
     *
     * @return \Closure(PluralOperands): PluralCategory
     */
    private function withMillionMany(\Closure $base): \Closure
    {
        return static fn(PluralOperands $o): PluralCategory
            => $o->v === 0 && $o->i !== 0 && $o->i % 1000000 === 0 ? PluralCategory::Many : $base($o);
    }

    /**
     * one: i = 1 and v = 0
     * few: v != 0 or n = 0 or n != 1 and n % 100 = 1..19
     */
    private function romanian(PluralOperands $o): PluralCategory
    {
        if ($o->i === 1 && $o->v === 0) {
            return PluralCategory::One;
        }

        $mod100 = $o->i % 100;

        return $o->v !== 0 || $o->i === 0 || ($mod100 >= 1 && $mod100 <= 19)
            ? PluralCategory::Few
            : PluralCategory::Other;
    }

    /**
     * one:  v = 0 and i % 10 = 1 and i % 100 != 11
     * few:  v = 0 and i % 10 = 2..4 and i % 100 != 12..14
     * many: v = 0 and (i % 10 = 0 or i % 10 = 5..9 or i % 100 = 11..14)
     */
    private function eastSlavic(PluralOperands $o): PluralCategory
    {
        if ($o->v !== 0) {
            return PluralCategory::Other;
        }

        $mod10 = $o->i % 10;
        $mod100 = $o->i % 100;

        return match (true) {
            $mod10 === 1 && $mod100 !== 11 => PluralCategory::One,
            $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) => PluralCategory::Few,
            default => PluralCategory::Many,
        };
    }

    /**
     * one:  i = 1 and v = 0
     * few:  v = 0 and i % 10 = 2..4 and i % 100 != 12..14
     * many: v = 0 and any other integer
     */
    private function polish(PluralOperands $o): PluralCategory
    {
        if ($o->v !== 0) {
            return PluralCategory::Other;
        }

        $mod10 = $o->i % 10;
        $mod100 = $o->i % 100;

        return match (true) {
            $o->i === 1 => PluralCategory::One,
            $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) => PluralCategory::Few,
            default => PluralCategory::Many,
        };
    }

    /**
     * one:  i = 1 and v = 0
     * few:  i = 2..4 and v = 0
     * many: v != 0
     */
    private function czechSlovak(PluralOperands $o): PluralCategory
    {
        return match (true) {
            $o->v !== 0 => PluralCategory::Many,
            $o->i === 1 => PluralCategory::One,
            $o->i >= 2 && $o->i <= 4 => PluralCategory::Few,
            default => PluralCategory::Other,
        };
    }

    /**
     * one: v = 0 and i % 100 = 1
     * two: v = 0 and i % 100 = 2
     * few: v = 0 and i % 100 = 3..4 or v != 0
     */
    private function slovenian(PluralOperands $o): PluralCategory
    {
        if ($o->v !== 0) {
            return PluralCategory::Few;
        }

        return match ($o->i % 100) {
            1 => PluralCategory::One,
            2 => PluralCategory::Two,
            3, 4 => PluralCategory::Few,
            default => PluralCategory::Other,
        };
    }

    /**
     * one: v = 0 and i % 10 = 1 and i % 100 != 11
     *      or f % 10 = 1 and f % 100 != 11
     * few: v = 0 and i % 10 = 2..4 and i % 100 != 12..14
     *      or f % 10 = 2..4 and f % 100 != 12..14
     */
    private function southSlavic(PluralOperands $o): PluralCategory
    {
        // The i-clauses require v = 0; for integers f = 0 matches neither
        // f-clause, so exactly one operand decides the category.
        $value = $o->v === 0 ? $o->i : $o->f;
        $mod10 = $value % 10;
        $mod100 = $value % 100;

        return match (true) {
            $mod10 === 1 && $mod100 !== 11 => PluralCategory::One,
            $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14) => PluralCategory::Few,
            default => PluralCategory::Other,
        };
    }

    /**
     * one: i = 1 and v = 0 or i = 0 and v != 0
     * two: i = 2 and v = 0
     *
     * CLDR 42 removed the former "many" category.
     */
    private function hebrew(PluralOperands $o): PluralCategory
    {
        return match (true) {
            ($o->i === 1 && $o->v === 0) || ($o->i === 0 && $o->v !== 0) => PluralCategory::One,
            $o->i === 2 && $o->v === 0 => PluralCategory::Two,
            default => PluralCategory::Other,
        };
    }

    /**
     * zero: n = 0; one: n = 1; two: n = 2
     * few:  n % 100 = 3..10; many: n % 100 = 11..99
     *
     * Every condition is on n, so a visible fraction always yields "other".
     */
    private function arabic(PluralOperands $o): PluralCategory
    {
        if ($o->v !== 0) {
            return PluralCategory::Other;
        }

        $mod100 = $o->i % 100;

        return match (true) {
            $o->i === 0 => PluralCategory::Zero,
            $o->i === 1 => PluralCategory::One,
            $o->i === 2 => PluralCategory::Two,
            $mod100 >= 3 && $mod100 <= 10 => PluralCategory::Few,
            $mod100 >= 11 => PluralCategory::Many,
            default => PluralCategory::Other,
        };
    }
}
