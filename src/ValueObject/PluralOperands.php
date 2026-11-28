<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── ValueObject: PluralOperands ──────────────────────────────────────
// Unicode TR35 plural operands (n, i, v, f, t) for one numeric value.
// Reference: https://unicode.org/reports/tr35/tr35-numbers.html#Operands
// ─────────────────────────────────────────────────────────────────────

/**
 * CLDR plural operands of a number, as consumed by plural rules.
 *
 *   n — absolute value
 *   i — integer digits of n
 *   v — number of visible fraction digits (with trailing zeros)
 *   f — visible fraction digits as an integer (with trailing zeros)
 *   t — visible fraction digits as an integer (without trailing zeros)
 *
 * PHP floats carry no "visible" digits, so a float is rendered the way
 * ICU's default decimal format renders it — at most three fraction
 * digits, trailing zeros dropped — before the operands are read. This
 * keeps plural selection identical to ext-intl for the same argument:
 * 1.5 → v=1, 2.0 → v=0, 1.23456 → "1.235" → v=3.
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

            return new self((float) $integer, $integer, 0, 0, 0);
        }

        $rendered = rtrim(rtrim(sprintf('%.' . self::MAX_FRACTION_DIGITS . 'F', abs($number)), '0'), '.');
        $parts = explode('.', $rendered, 2);
        $integerDigits = $parts[0];
        $fractionDigits = $parts[1] ?? '';
        $trimmedFraction = rtrim($fractionDigits, '0');

        return new self(
            (float) $rendered,
            strlen($integerDigits) > 18 ? PHP_INT_MAX : (int) $integerDigits,
            strlen($fractionDigits),
            $fractionDigits === '' ? 0 : (int) $fractionDigits,
            $trimmedFraction === '' ? 0 : (int) $trimmedFraction,
        );
    }
}
