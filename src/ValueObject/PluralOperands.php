<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── ValueObject: PluralOperands ──────────────────────────────────────
// Unicode TR35 plural operands (n, i, v, f, t) for one numeric value.
// Reference: https://unicode.org/reports/tr35/tr35-numbers.html#Operands
// ─────────────────────────────────────────────────────────────────────

/**
 * The CLDR plural operands of a number: n (absolute value), i (integer
 * digits), v (visible fraction digits), f and t (fraction digits with and
 * without trailing zeros).
 *
 * PHP floats carry no visible digits, so a float is first written the way
 * ICU's default decimal format writes it — at most three fraction digits,
 * trailing zeros dropped: 1.5 has v=1, 2.0 has v=0, 1.23456 reads as
 * "1.235" with v=3. Plural selection then matches ext-intl for the same
 * argument.
 *
 * Preconditions: built through of().
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\ValueObject\PluralOperands;
 *
 * $operands = PluralOperands::of(1.5);
 *
 * assert($operands->i === 1 && $operands->v === 1 && $operands->f === 5);
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5.2. ARFA 1.3 P1: an immutable
 * value.
 *
 * @see https://unicode.org/reports/tr35/tr35-numbers.html#Operands
 *
 * @api
 */
final readonly class PluralOperands
{
    private const int MAX_FRACTION_DIGITS = 3;

    private function __construct(
        public float $n,
        public int $i,
        public int $v,
        public int $f,
        public int $t,
    ) {}

    public static function of(int|float $number): self
    {
        if (is_int($number)) {
            $integer = $number === PHP_INT_MIN ? PHP_INT_MAX : abs($number);

            return new self(n: (float) $integer, i: $integer, v: 0, f: 0, t: 0);
        }

        $rendered = rtrim(rtrim(sprintf('%.' . self::MAX_FRACTION_DIGITS . 'F', abs($number)), '0'), '.');
        $parts = explode(separator: '.', string: $rendered, limit: 2);
        $integerDigits = $parts[0];
        $fractionDigits = $parts[1] ?? '';
        $trimmedFraction = rtrim($fractionDigits, '0');

        return new self(
            n: (float) $rendered,
            i: strlen($integerDigits) > 18 ? PHP_INT_MAX : (int) $integerDigits,
            v: strlen($fractionDigits),
            f: $fractionDigits === '' ? 0 : (int) $fractionDigits,
            t: $trimmedFraction === '' ? 0 : (int) $trimmedFraction,
        );
    }
}
