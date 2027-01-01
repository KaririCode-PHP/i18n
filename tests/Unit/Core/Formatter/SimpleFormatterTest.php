<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Core\Formatter\SimpleFormatter;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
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

    #[Test]
    public function curlyPlaceholder(): void
    {
        $result = $this->formatter->format('Hello, {name}!', ['name' => 'Alice'], $this->locale);

        self::assertSame('Hello, Alice!', $result);
    }

    #[Test]
    public function colonPlaceholder(): void
    {
        $result = $this->formatter->format('Error on :line', ['line' => 42], $this->locale);

        self::assertSame('Error on 42', $result);
    }

    #[Test]
    public function multipleParameters(): void
    {
        $result = $this->formatter->format(
            '{count} items in {container}',
            ['count' => 5, 'container' => 'cart'],
            $this->locale,
        );

        self::assertSame('5 items in cart', $result);
    }

    #[Test]
    public function booleanParameters(): void
    {
        $result = $this->formatter->format('{active}', ['active' => true], $this->locale);

        self::assertSame('true', $result);
    }

    #[Test]
    public function nullParameter(): void
    {
        $result = $this->formatter->format('{value}', ['value' => null], $this->locale);

        self::assertSame('', $result);
    }

    #[Test]
    public function unknownPlaceholderLeftIntact(): void
    {
        $result = $this->formatter->format('Hello, {name}!', [], $this->locale);

        self::assertSame('Hello, {name}!', $result);
    }

    #[Test]
    public function supportsSimplePattern(): void
    {
        self::assertTrue($this->formatter->supports('Hello, {name}!'));
        self::assertTrue($this->formatter->supports('Error: :code'));
    }

    #[Test]
    public function doesNotSupportIcuPluralPattern(): void
    {
        self::assertFalse(
            $this->formatter->supports('{count, plural, one {# item} other {# items}}'),
        );
    }

    // ── Single-pass, whole-token substitution ────────────────────────────

    #[Test]
    public function colonPlaceholderDoesNotMatchInsideALongerName(): void
    {
        self::assertSame(
            'Ann and Bob',
            $this->formatter->format(':name and :names', ['name' => 'Ann', 'names' => 'Bob'], $this->locale),
        );
    }

    #[Test]
    public function replacedValuesAreNeverExpandedAgain(): void
    {
        self::assertSame(
            'Hi {code}, code 123',
            $this->formatter->format('Hi {name}, code {code}', ['name' => '{code}', 'code' => '123'], $this->locale),
        );
    }

    #[Test]
    public function positionalParametersDoNotTouchClockTimes(): void
    {
        self::assertSame('Starts 10:00, host Ann', $this->formatter->format('Starts 10:00, host {0}', ['Ann'], $this->locale));
    }

    #[Test]
    public function unknownPlaceholdersAreKept(): void
    {
        self::assertSame(
            '7 :missing {missing}',
            $this->formatter->format('{ user.id } :missing {missing}', ['user.id' => 7], $this->locale),
        );
    }

    /** It was written as nothing at all; the plural formatters write ISO 8601. */
    #[Test]
    public function aDateIsWrittenInIso8601(): void
    {
        $text = $this->formatter->format('Due {date}', ['date' => new \DateTimeImmutable('2027-01-02T00:00:00+00:00')], Locale::of('en'));

        self::assertSame('Due 2027-01-02T00:00:00+00:00', $text);
    }
}
