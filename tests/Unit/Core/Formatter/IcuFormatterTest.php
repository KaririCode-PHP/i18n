<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
use KaririCode\I18n\Core\Formatter\IcuFormatter;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\InvalidIcuPatternException;
use KaririCode\I18n\Exception\ParameterNotUtf8Exception;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(IcuFormatter::class)]
#[RequiresPhpExtension('intl')]
final class IcuFormatterTest extends TestCase
{
    private const string PLURAL = '{n, plural, one {# day} other {# days}} {when}';

    /** PHP ended in an Error: it cannot turn a date into text. */
    #[Test]
    public function aDateForAPlainArgumentIsWrittenAsWithoutTheExtension(): void
    {
        $parameters = ['n' => 2, 'when' => new \DateTimeImmutable('2027-01-02T03:04:05+00:00')];
        $english = Locale::of('en');

        $text = new IcuFormatter()->format(self::PLURAL, $parameters, $english);

        self::assertSame('2 days 2027-01-02T03:04:05+00:00', $text);
        self::assertSame(new CldrMessageFormatter(new CldrPluralEngine())->format(self::PLURAL, $parameters, $english), $text);
    }

    #[Test]
    public function aDateForADateArgumentTakesItsFormat(): void
    {
        $text = new IcuFormatter()->format('{ when , date,yyyy}/{when, date,MM}', ['when' => new \DateTimeImmutable('2027-01-02T03:04:05+00:00')], Locale::of('en'));

        self::assertSame('2027/01', $text);
    }

    /** @return iterable<string, array{mixed}> */
    public static function textsThatAreNotUtf8(): iterable
    {
        yield 'ISO 8859-1' => ["caf\xE9"];
        yield 'an object that gives one' => [new class implements \Stringable {
            #[\Override]
            public function __toString(): string
            {
                return "caf\xE9";
            }
        }];
    }

    /** It was reported as a pattern that ext-intl rejects. */
    #[Group('fail-closed')]
    #[DataProvider('textsThatAreNotUtf8')]
    #[Test]
    public function aTextThatIsNotUtf8IsReportedWithItsParameter(mixed $text): void
    {
        try {
            new IcuFormatter()->format(self::PLURAL, ['n' => 2, 'who' => 'café', 'when' => $text], Locale::of('en'));
            self::fail('the text is refused');
        } catch (ParameterNotUtf8Exception $refused) {
            self::assertSame(['when', I18nCode::ParameterNotUtf8], [$refused->parameter, $refused->errorCode]);
            self::assertSame('[I18N_9124] The parameter "when" of a message is not UTF-8 text', $refused->getMessage());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function patternsThatIntlRejects(): iterable
    {
        yield 'not UTF-8' => ["{n, number} caf\xE9"];
        yield 'not a pattern' => ['{n, plural, one {#}'];
    }

    #[Group('fail-closed')]
    #[DataProvider('patternsThatIntlRejects')]
    #[Test]
    public function aPatternThatIntlRejectsIsStillThePatternsFault(string $pattern): void
    {
        $this->expectException(InvalidIcuPatternException::class);

        new IcuFormatter()->format($pattern, ['n' => 2, 'who' => 'café'], Locale::of('en'));
    }
}
