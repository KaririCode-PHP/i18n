<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\ValueObject;

use KaririCode\I18n\ValueObject\PluralOperands;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PluralOperandsTest extends TestCase
{
    /**
     * @param array{float, int, int, int, int} $expected n, i, v, f, t
     */
    #[DataProvider('operands')]
    #[Test]
    public function derivesTheCldrOperands(int|float $number, array $expected): void
    {
        $o = PluralOperands::of($number);

        self::assertSame($expected, [$o->n, $o->i, $o->v, $o->f, $o->t]);
    }

    /**
     * @return iterable<string, array{int|float, array{float, int, int, int, int}}>
     */
    public static function operands(): iterable
    {
        yield 'integer' => [5, [5.0, 5, 0, 0, 0]];
        yield 'negative integer' => [-3, [3.0, 3, 0, 0, 0]];
        yield 'one fraction digit' => [1.5, [1.5, 1, 1, 5, 5]];
        yield 'whole float' => [2.0, [2.0, 2, 0, 0, 0]];
        yield 'two fraction digits' => [1.25, [1.25, 1, 2, 25, 25]];
        yield 'rounded like ICU' => [1.23456, [1.235, 1, 3, 235, 235]];
        yield 'below ICU precision' => [1.0004, [1.0, 1, 0, 0, 0]];
        yield 'PHP_INT_MIN clamps' => [PHP_INT_MIN, [(float) PHP_INT_MAX, PHP_INT_MAX, 0, 0, 0]];
    }
}
