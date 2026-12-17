<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Core\Formatter\SimpleFormatter;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class SimpleFormatterTest extends TestCase
{
    private SimpleFormatter $formatter;
    private Locale $locale;

    protected function setUp(): void
    {
        $this->formatter = new SimpleFormatter();
        $this->locale    = Locale::of('en');
    }

    public function testCurlyPlaceholder(): void
    {
        $result = $this->formatter->format('Hello, {name}!', ['name' => 'Alice'], $this->locale);

        self::assertSame('Hello, Alice!', $result);
    }

    public function testColonPlaceholder(): void
    {
        $result = $this->formatter->format('Error on :line', ['line' => 42], $this->locale);

        self::assertSame('Error on 42', $result);
    }

    public function testMultipleParameters(): void
    {
        $result = $this->formatter->format(
            '{count} items in {container}',
            ['count' => 5, 'container' => 'cart'],
            $this->locale,
        );

        self::assertSame('5 items in cart', $result);
    }

    public function testBooleanParameters(): void
    {
        $result = $this->formatter->format('{active}', ['active' => true], $this->locale);

        self::assertSame('true', $result);
    }

    public function testNullParameter(): void
    {
        $result = $this->formatter->format('{value}', ['value' => null], $this->locale);

        self::assertSame('', $result);
    }

    public function testUnknownPlaceholderLeftIntact(): void
    {
        $result = $this->formatter->format('Hello, {name}!', [], $this->locale);

        self::assertSame('Hello, {name}!', $result);
    }

    public function testSupportsSimplePattern(): void
    {
        self::assertTrue($this->formatter->supports('Hello, {name}!'));
        self::assertTrue($this->formatter->supports('Error: :code'));
    }

    public function testDoesNotSupportIcuPluralPattern(): void
    {
        self::assertFalse(
            $this->formatter->supports('{count, plural, one {# item} other {# items}}'),
        );
    }

    // ── Single-pass, whole-token substitution ────────────────────────────

    public function testColonPlaceholderDoesNotMatchInsideALongerName(): void
    {
        self::assertSame(
            'Ann and Bob',
            $this->formatter->format(':name and :names', ['name' => 'Ann', 'names' => 'Bob'], $this->locale),
        );
    }

    public function testReplacedValuesAreNeverExpandedAgain(): void
    {
        self::assertSame(
            'Hi {code}, code 123',
            $this->formatter->format('Hi {name}, code {code}', ['name' => '{code}', 'code' => '123'], $this->locale),
        );
    }

    public function testPositionalParametersDoNotTouchClockTimes(): void
    {
        self::assertSame('Starts 10:00, host Ann', $this->formatter->format('Starts 10:00, host {0}', ['Ann'], $this->locale));
    }

    public function testUnknownPlaceholdersAreKept(): void
    {
        self::assertSame(
            '7 :missing {missing}',
            $this->formatter->format('{ user.id } :missing {missing}', ['user.id' => 7], $this->locale),
        );
    }
}
