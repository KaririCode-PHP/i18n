<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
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
        yield 'non-numeric offset' => ['{n, plural, offset:x other {#}}', 'invalid plural offset "x"'];
        yield 'non-numeric explicit value' => ['{n, plural, =one {a} other {b}}', 'invalid explicit value "=one"'];
        yield 'missing comma after the type' => ['{n, plural other {#}}', "expected ','"];
        yield 'missing brace before a branch' => ['{n, plural, one # other {#}}', "expected '{'"];
        yield 'missing argument name' => ['{, plural, other {#}}', 'expected argument name'];
        yield 'unterminated style' => ['{n, plural, other {x}} {d, date, short', 'unterminated argument style'];
    }

    #[DataProvider('malformedPatterns')]
    public function testMalformedPatternsAreRejectedWithTheReason(string $pattern, string $reason): void
    {
        try {
            $this->format($pattern, ['n' => 1, 'd' => 0]);
            self::fail('Expected FormatterException');
        } catch (FormatterException $e) {
            self::assertSame(I18nCode::IcuPatternError, $e->errorCode);
            self::assertStringContainsString($reason, $e->getMessage());
        }
    }

    public function testATypedArgumentRendersItsPlainValueAndSkipsItsStyle(): void
    {
        self::assertSame(
            '2 files, 1234.5 and {d}',
            $this->format("{n, plural, other {# files}}, {x, number, ::currency/EUR '{'grouping'}'} and {d, date, {nested} short}", ['n' => 2, 'x' => 1234.5]),
        );
    }

    public function testAnArgumentWithAnEmptyStyleRendersItsValue(): void
    {
        self::assertSame('a: 7', $this->format('{n, plural, other {a}}: {v, number}', ['n' => 1, 'v' => 7]));
    }

    public function testDoubledApostrophesInsideAQuotedLiteralAreOneApostrophe(): void
    {
        self::assertSame("{it''s}x", $this->format("'{it''''s}'{n, plural, other {x}}", ['n' => 1]));
    }

    public function testAnUnterminatedQuoteRunsToTheEnd(): void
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
    public function testEachKindOfValueRendersAsIcuWould(mixed $value, string $expected): void
    {
        self::assertSame($expected . ' x', $this->format('{v} {n, plural, other {x}}', ['v' => $value, 'n' => 1]));
    }

    public function testAMissingSelectArgumentRendersAsItsPlaceholder(): void
    {
        self::assertSame('{g}', $this->format('{g, select, f {She} other {They}}', []));
    }

    public function testNonNumericPluralValuesCountAsZero(): void
    {
        self::assertSame('none', $this->format('{n, plural, =0 {none} other {#}}', ['n' => 'many']));
    }

    public function testBooleanPluralValuesCountAsOneAndZero(): void
    {
        self::assertSame('one|none', $this->format('{a, plural, =1 {one} other {#}}|{b, plural, =0 {none} other {#}}', ['a' => true, 'b' => false]));
    }

    /**
     * @param array<array-key, mixed> $parameters
     */
    private function format(string $pattern, array $parameters): string
    {
        return (new CldrMessageFormatter(new CldrPluralEngine()))->format($pattern, $parameters, Locale::of('en'));
    }
}
