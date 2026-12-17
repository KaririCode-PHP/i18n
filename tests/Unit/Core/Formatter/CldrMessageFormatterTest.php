<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Enum\PluralCategory;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class CldrMessageFormatterTest extends TestCase
{
    private CldrMessageFormatter $formatter;
    private Locale $en;
    private Locale $ru;

    protected function setUp(): void
    {
        $this->formatter = new CldrMessageFormatter(new CldrPluralEngine());
        $this->en = Locale::of('en');
        $this->ru = Locale::of('ru');
    }

    // ── Plural (English) ─────────────────────────────────────────────────

    public function testPluralOne(): void
    {
        $result = $this->formatter->format(
            '{count, plural, one {# item} other {# items}}',
            ['count' => 1],
            $this->en,
        );
        self::assertSame('1 item', $result);
    }

    public function testPluralOther(): void
    {
        $result = $this->formatter->format(
            '{count, plural, one {# item} other {# items}}',
            ['count' => 5],
            $this->en,
        );
        self::assertSame('5 items', $result);
    }

    public function testExplicitZeroSelector(): void
    {
        $result = $this->formatter->format(
            '{count, plural, =0 {no items} one {# item} other {# items}}',
            ['count' => 0],
            $this->en,
        );
        self::assertSame('no items', $result);
    }

    public function testPluralEmbeddedInText(): void
    {
        $result = $this->formatter->format(
            'You have {count, plural, one {# message} other {# messages}}.',
            ['count' => 3],
            $this->en,
        );
        self::assertSame('You have 3 messages.', $result);
    }

    public function testPluralWithNestedPlaceholder(): void
    {
        $result = $this->formatter->format(
            '{count, plural, one {{name} has # item} other {{name} has # items}}',
            ['count' => 2, 'name' => 'Bob'],
            $this->en,
        );
        self::assertSame('Bob has 2 items', $result);
    }

    // ── Plural (Russian — few/many) ──────────────────────────────────────

    public function testRussianFew(): void
    {
        $result = $this->formatter->format(
            '{n, plural, one {# книга} few {# книги} many {# книг} other {#}}',
            ['n' => 2],
            $this->ru,
        );
        self::assertSame('2 книги', $result);
    }

    public function testRussianMany(): void
    {
        $result = $this->formatter->format(
            '{n, plural, one {# книга} few {# книги} many {# книг} other {#}}',
            ['n' => 5],
            $this->ru,
        );
        self::assertSame('5 книг', $result);
    }

    public function testRussianOneForTwentyOne(): void
    {
        $result = $this->formatter->format(
            '{n, plural, one {# книга} few {# книги} many {# книг} other {#}}',
            ['n' => 21],
            $this->ru,
        );
        self::assertSame('21 книга', $result);
    }

    // ── Select ───────────────────────────────────────────────────────────

    public function testSelectMatch(): void
    {
        $result = $this->formatter->format(
            '{gender, select, male {He} female {She} other {They}}',
            ['gender' => 'female'],
            $this->en,
        );
        self::assertSame('She', $result);
    }

    public function testSelectFallsBackToOther(): void
    {
        $result = $this->formatter->format(
            '{gender, select, male {He} female {She} other {They}}',
            ['gender' => 'nonbinary'],
            $this->en,
        );
        self::assertSame('They', $result);
    }

    // ── Mixed plain + plural ─────────────────────────────────────────────

    public function testMixedPlainAndPlural(): void
    {
        $result = $this->formatter->format(
            'Hello {name}, {count, plural, one {# msg} other {# msgs}}',
            ['name' => 'Alice', 'count' => 1],
            $this->en,
        );
        self::assertSame('Hello Alice, 1 msg', $result);
    }

    // ── supports() ───────────────────────────────────────────────────────

    public function testSupportsPlural(): void
    {
        self::assertTrue($this->formatter->supports('{count, plural, one {x} other {y}}'));
    }

    public function testSupportsSelect(): void
    {
        self::assertTrue($this->formatter->supports('{g, select, male {x} other {y}}'));
    }

    public function testDoesNotSupportSelectordinal(): void
    {
        // selectordinal requires ext-intl (ordinal rules ≠ cardinal)
        self::assertFalse($this->formatter->supports('{pos, selectordinal, one {#st} other {#th}}'));
    }

    public function testDoesNotSupportPlainPlaceholder(): void
    {
        self::assertFalse($this->formatter->supports('Hello, {name}!'));
    }

    public function testDoesNotSupportNumberSkeleton(): void
    {
        self::assertFalse($this->formatter->supports('{price, number, currency}'));
    }

    // ── Consistency with the plural engine ───────────────────────────────

    public function testCategorySelectionMatchesEngine(): void
    {
        $engine = new CldrPluralEngine();

        // Confirm the formatter picks the same category the engine computes.
        self::assertSame(PluralCategory::Few, $engine->categorize(3, $this->ru));

        $result = $this->formatter->format(
            '{n, plural, few {few-branch} other {other-branch}}',
            ['n' => 3],
            $this->ru,
        );
        self::assertSame('few-branch', $result);
    }

    // ── ICU semantics without ext-intl ───────────────────────────────────

    public function testOffsetShiftsTheCountAndKeepsExplicitValues(): void
    {
        $template = '{guests, plural, offset:1 =0 {nobody} =1 {{host} alone} one {{host} and # other} other {{host} and # others}}';

        self::assertSame('Ann alone', $this->formatter->format($template, ['guests' => 1, 'host' => 'Ann'], $this->en));
        self::assertSame('Ann and 1 other', $this->formatter->format($template, ['guests' => 2, 'host' => 'Ann'], $this->en));
        self::assertSame('Ann and 2 others', $this->formatter->format($template, ['guests' => 3, 'host' => 'Ann'], $this->en));
    }

    public function testPoundBelongsToTheInnermostPlural(): void
    {
        $template = '{a, plural, other {# apples and {b, plural, one {# pear} other {# pears}}}}';

        self::assertSame('3 apples and 1 pear', $this->formatter->format($template, ['a' => 3, 'b' => 1], $this->en));
    }

    public function testPoundIsLiteralInsideANestedSelect(): void
    {
        $template = '{n, plural, other {{g, select, other {# inside}}}}';

        self::assertSame('# inside', $this->formatter->format($template, ['n' => 4, 'g' => 'x'], $this->en));
    }

    public function testApostropheQuoting(): void
    {
        $french = "L''utilisateur a {n, plural, one {# fichier} other {# fichiers}}";

        self::assertSame("L'utilisateur a 2 fichiers", $this->formatter->format($french, ['n' => 2], Locale::of('fr')));
        self::assertSame(
            'Use {braces} and # here: 7',
            $this->formatter->format("Use '{'braces'}' and {n, plural, other {'#' here: #}}", ['n' => 7], $this->en),
        );
        self::assertSame("it's 1", $this->formatter->format("it's {n, plural, other {#}}", ['n' => 1], $this->en));
    }

    public function testMissingArgumentsRenderAsPlaceholders(): void
    {
        $template = 'Hi {name}, {n, plural, one {# msg} other {# msgs}}';

        self::assertSame('Hi {name}, 1 msg', $this->formatter->format($template, ['n' => 1], $this->en));
        self::assertSame('{n}', $this->formatter->format('{n, plural, other {#}}', [], $this->en));
    }

    public function testNumericStringsCountAsNumbers(): void
    {
        self::assertSame('5 xs', $this->formatter->format('{n, plural, one {# x} other {# xs}}', ['n' => '5'], $this->en));
    }

    public function testPluralWithoutOtherIsASyntaxError(): void
    {
        $this->expectException(FormatterException::class);
        $this->formatter->format('{n, plural, one {#}}', ['n' => 1], $this->en);
    }

    public function testUnmatchedClosingBraceIsASyntaxError(): void
    {
        $this->expectException(FormatterException::class);
        $this->formatter->format('oops } {n, plural, other {#}}', ['n' => 1], $this->en);
    }

    public function testSelectordinalIsDeclinedAndRejected(): void
    {
        $template = '{n, plural, other {#}} {p, selectordinal, one {#st} other {#th}}';

        self::assertFalse($this->formatter->supports($template));

        $this->expectException(FormatterException::class);
        $this->formatter->format($template, ['n' => 1, 'p' => 1], $this->en);
    }

    public function testNumericStringCountSelectsCategoryLikeIcu(): void
    {
        $template = '{n, plural, one {# книга} few {# книги} many {# книг} other {# книги}}';

        self::assertSame('21 книга', $this->formatter->format($template, ['n' => '21'], Locale::of('ru')));
    }

    public function testDecimalOffsetIsParsedExactly(): void
    {
        self::assertSame('1.5', $this->formatter->format('{n, plural, offset:0.5 other {#}}', ['n' => 2], Locale::of('en')));
    }
}
