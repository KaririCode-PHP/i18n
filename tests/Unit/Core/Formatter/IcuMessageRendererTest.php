<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\InvalidIcuPatternException;
use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The parser paths of IcuMessageRenderer that the formatter's semantics
 * tests do not reach: malformed patterns, typed arguments, quoting and
 * the rendering of each kind of value.
 */
final class IcuMessageRendererTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformedPatterns(): iterable
    {
        yield 'unterminated branch' => ['{n, plural, other {# items', 'unterminated plural/select branch'];
        yield 'non-numeric offset' => ['{n, plural, offset:x other {#}}', 'the plural offset is not a number'];
        yield 'non-numeric explicit value' => ['{n, plural, =one {a} other {b}}', 'an explicit value is not "=" followed by a number'];
        yield 'missing comma after the type' => ['{n, plural other {#}}', "expected ','"];
        yield 'missing brace before a branch' => ['{n, plural, one # other {#}}', "expected '{'"];
        yield 'missing argument name' => ['{, plural, other {#}}', 'expected argument name'];
        yield 'unterminated style' => ['{n, plural, other {x}} {d, date, short', 'unterminated argument style'];
    }

    #[DataProvider('malformedPatterns')]
    #[Group('fail-closed')]
    #[Test]
    public function malformedPatternsAreRejectedWithTheReason(string $pattern, string $reason): void
    {
        try {
            $this->format($pattern, ['n' => 1, 'd' => 0]);
            self::fail('Expected FormatterException');
        } catch (FormatterException $e) {
            self::assertSame(I18nCode::IcuPatternError, $e->errorCode);
            self::assertStringContainsString($reason, $e->getMessage());
            // The pattern stays out of the message; it can carry text from the catalog (E-047; ADR-I18N-009).
            self::assertStringNotContainsString($pattern, $e->getMessage());
        }
    }

    #[Test]
    public function aTypedArgumentRendersItsPlainValueAndSkipsItsStyle(): void
    {
        self::assertSame(
            '2 files, 1234.5 and {d}',
            $this->format("{n, plural, other {# files}}, {x, number, ::currency/EUR '{'grouping'}'} and {d, date, {nested} short}", ['n' => 2, 'x' => 1234.5]),
        );
    }

    #[Test]
    public function anArgumentWithAnEmptyStyleRendersItsValue(): void
    {
        self::assertSame('a: 7', $this->format('{n, plural, other {a}}: {v, number}', ['n' => 1, 'v' => 7]));
    }

    #[Test]
    public function doubledApostrophesInsideAQuotedLiteralAreOneApostrophe(): void
    {
        self::assertSame("{it''s}x", $this->format("'{it''''s}'{n, plural, other {x}}", ['n' => 1]));
    }

    #[Test]
    public function anUnterminatedQuoteRunsToTheEnd(): void
    {
        self::assertSame('x {open', $this->format("{n, plural, other {x}} '{open", ['n' => 1]));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function values(): iterable
    {
        yield 'string' => ['text', 'text'];
        yield 'integer' => [42, '42'];
        yield 'float' => [1.5, '1.5'];
        yield 'float with trailing zeros' => [2.0, '2'];
        yield 'negative zero' => [-0.0001, '0'];
        yield 'true' => [true, '1'];
        yield 'false' => [false, '0'];
        yield 'date' => [new \DateTimeImmutable('2026-11-28T10:00:00+00:00'), '2026-11-28T10:00:00+00:00'];
        yield 'stringable' => [new class implements \Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        }, 'stringable'];
        yield 'array' => [['x'], ''];
        yield 'null' => [null, ''];
    }

    #[DataProvider('values')]
    #[Test]
    public function eachKindOfValueRendersAsIcuWould(mixed $value, string $expected): void
    {
        self::assertSame($expected . ' x', $this->format('{v} {n, plural, other {x}}', ['v' => $value, 'n' => 1]));
    }

    #[Test]
    public function aMissingSelectArgumentRendersAsItsPlaceholder(): void
    {
        self::assertSame('{g}', $this->format('{g, select, f {She} other {They}}', []));
    }

    #[Test]
    public function nonNumericPluralValuesCountAsZero(): void
    {
        self::assertSame('none', $this->format('{n, plural, =0 {none} other {#}}', ['n' => 'many']));
    }

    #[Test]
    public function booleanPluralValuesCountAsOneAndZero(): void
    {
        self::assertSame('one|none', $this->format('{a, plural, =1 {one} other {#}}|{b, plural, =0 {none} other {#}}', ['a' => true, 'b' => false]));
    }

    /**
     * "1" is not "=1": like any keyword that the language does not use, it
     * is never chosen.
     */
    #[Test]
    public function aPluralSelectorOfDigitsIsAKeywordThatNeverMatches(): void
    {
        $pattern = '{n, plural, 1 {one} other {many}}';

        self::assertSame(['many', 'many'], [$this->format($pattern, ['n' => 1]), $this->format($pattern, ['n' => 2])]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function patternsNestedTooDeep(): iterable
    {
        yield 'plural' => [self::nested('{n, plural, other {', 21)];
        yield 'select' => [self::nested('{n, select, other {', 21)];
        yield 'a branch that is not chosen' => ['{n, plural, =5 {' . self::nested('{n, plural, other {', 20) . '} other {x}}'];
    }

    /**
     * Each level is read again for the level above it, so the time of a
     * message would grow with its depth.
     */
    #[DataProvider('patternsNestedTooDeep')]
    #[Group('fail-closed')]
    #[Test]
    public function aPatternWithMoreThanTwentyNestedArgumentsIsRefused(string $pattern): void
    {
        $this->expectException(InvalidIcuPatternException::class);
        $this->expectExceptionCode(I18nCode::IcuPatternError->value);
        $this->expectExceptionMessage('more than 20 nested plural or select arguments');

        $this->format($pattern, ['n' => 1]);
    }

    #[Test]
    public function aPatternWithTwentyNestedArgumentsIsRendered(): void
    {
        self::assertSame('x', $this->format(self::nested('{n, plural, other {', 20), ['n' => 1]));
        self::assertSame('x', $this->format(self::nested('{n, select, other {', 20), ['n' => 1]));
    }

    #[Test]
    public function argumentsSideBySideAreNotNested(): void
    {
        self::assertSame(str_repeat('x', 21), $this->format(str_repeat('{n, plural, other {x}}', 21), ['n' => 1]));
    }

    private static function nested(string $argument, int $levels): string
    {
        return str_repeat($argument, $levels) . 'x' . str_repeat('}}', $levels);
    }

    /**
     * @param array<array-key, mixed> $parameters
     */
    private function format(string $pattern, array $parameters): string
    {
        return (new CldrMessageFormatter(new CldrPluralEngine()))->format($pattern, $parameters, Locale::of('en'));
    }
}
