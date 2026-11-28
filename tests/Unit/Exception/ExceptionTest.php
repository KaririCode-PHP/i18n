<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\Validation;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\I18nException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\Exception\InvalidTranslationKeyException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Exception\TranslationNotFoundException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExceptionTest extends TestCase
{
    /**
     * Every factory, with its code, its family and its whole message.
     *
     * @return iterable<string, array{0: \Closure(): I18nException, 1: I18nCode, 2: class-string, 3: string}>
     */
    public static function factories(): iterable
    {
        yield 'malformedTag' => [static fn(): I18nException => InvalidLocaleException::malformedTag('x_'), I18nCode::MalformedLocaleTag, Validation::class, 'Malformed BCP-47 locale tag; expected language[-script][-region], such as "en", "pt-BR" or "zh-Hant-TW"'];
        yield 'unsupported' => [static fn(): I18nException => InvalidLocaleException::unsupported('fr'), I18nCode::UnsupportedLocale, Validation::class, "The locale is not in the application's supported locale list"];
        yield 'fileNotFound' => [static fn(): I18nException => CatalogNotFoundException::fileNotFound('/app/lang/pt.php'), I18nCode::CatalogFileNotFound, NotFound::class, 'Translation file not found: "/app/lang/pt.php"'];
        yield 'parseError' => [static fn(): I18nException => LoaderException::parseError('pt.json', 'Syntax error'), I18nCode::CatalogParseError, Configuration::class, 'Failed to parse translation file "pt.json": Syntax error'];
        yield 'invalidStructure' => [static fn(): I18nException => LoaderException::invalidStructure('pt.json', 'root must be an object'), I18nCode::InvalidCatalogStructure, Configuration::class, 'Invalid catalog structure in "pt.json": root must be an object'];
        yield 'noLoaderFound' => [static fn(): I18nException => LoaderException::noLoaderFound('pt.yaml'), I18nCode::NoLoaderFound, Configuration::class, 'No loader supports "pt.yaml"; register a compatible Loader in ChainLoader'];
        yield 'invalidMessage' => [static fn(): I18nException => LoaderException::invalidMessage('app.title', 'stdClass'), I18nCode::InvalidCatalogMessage, Configuration::class, 'Invalid translation message at key "app.title": expected string, int, float or null, got stdClass'];
        yield 'icuPatternError' => [static fn(): I18nException => FormatterException::icuPatternError('{n, plural}', 'missing other'), I18nCode::IcuPatternError, Configuration::class, 'ICU MessageFormat pattern error in "{n, plural}": missing other'];
        yield 'extIntlRequired' => [static fn(): I18nException => FormatterException::extIntlRequired(), I18nCode::IntlExtensionRequired, Configuration::class, 'IcuFormatter requires ext-intl; install the intl extension or use SimpleFormatter for {placeholder} patterns'];
        yield 'unknownFormatter' => [static fn(): I18nException => FormatterException::unknownFormatter('{a, date}'), I18nCode::NoFormatterFound, Configuration::class, 'No formatter supports the template "{a, date}"'];
        yield 'keyMissing' => [static fn(): I18nException => TranslationNotFoundException::keyMissing('app.title', Locale::of('pt-BR'), 'messages'), I18nCode::TranslationMissing, NotFound::class, 'Translation key "app.title" not found in domain "messages" for locale "pt-BR"'];
        yield 'emptyKey' => [static fn(): I18nException => InvalidTranslationKeyException::empty(), I18nCode::EmptyTranslationKey, Validation::class, 'Translation key must not be empty'];
        yield 'tooLong' => [static fn(): I18nException => InvalidTranslationKeyException::tooLong('a.b', 2), I18nCode::TranslationKeyTooLong, Validation::class, 'Translation key exceeds the maximum length of 2 characters: "a.b"'];
        yield 'tooDeep' => [static fn(): I18nException => InvalidTranslationKeyException::tooDeep('a.b.c', 2), I18nCode::TranslationKeyTooDeep, Validation::class, 'Translation key exceeds the maximum depth of 2 segments: "a.b.c"'];
        yield 'invalidOption' => [static fn(): I18nException => ConfigurationException::invalidOption('default_locale', 'a locale tag', 42), I18nCode::InvalidOption, Configuration::class, 'Invalid i18n option "default_locale": expected a locale tag, got int'];
        yield 'unknownOption' => [static fn(): I18nException => ConfigurationException::unknownOption('locales', ['default_locale', 'supported_locales']), I18nCode::UnknownOption, Configuration::class, 'Unknown i18n option "locales"; known options: default_locale, supported_locales'];
    }

    /**
     * @param \Closure(): I18nException $factory
     * @param class-string              $family
     */
    #[DataProvider('factories')]
    public function testFactoryProducesCodeFamilyAndMessage(\Closure $factory, I18nCode $code, string $family, string $message): void
    {
        $e = $factory();

        self::assertSame($code, $e->errorCode);
        self::assertSame($code->value, $e->getCode());
        self::assertInstanceOf($family, $e);
        self::assertSame(sprintf('[I18N_%d] %s', $code->value, $message), $e->getMessage());
    }

    /**
     * E-047: a rejected locale tag stays out of the message.
     */
    public function testTheRejectedTagIsTheSubjectNotPartOfTheMessage(): void
    {
        $malformed = InvalidLocaleException::malformedTag('<script>');
        $unsupported = InvalidLocaleException::unsupported('fr-CA');

        self::assertSame('<script>', $malformed->subject);
        self::assertStringNotContainsString('<script>', $malformed->getMessage());
        self::assertSame('fr-CA', $unsupported->subject);
        self::assertStringNotContainsString('fr-CA', $unsupported->getMessage());
    }

    public function testTheCauseOfAParseErrorIsKept(): void
    {
        $cause = new \JsonException('Syntax error');

        self::assertSame($cause, LoaderException::parseError('pt.json', 'Syntax error', $cause)->getPrevious());
        self::assertSame($cause, FormatterException::icuPatternError('{', 'bad', $cause)->getPrevious());
    }

    public function testLongIdentifiersAreTruncatedInTheMessage(): void
    {
        $message = InvalidTranslationKeyException::tooLong(str_repeat('k', 300), 255)->getMessage();

        self::assertStringContainsString(str_repeat('k', 128) . '…', $message);
        self::assertStringNotContainsString(str_repeat('k', 129), $message);
    }

    /**
     * Codes declared before the first release but never thrown must not
     * come back with a different meaning.
     */
    public function testRetiredCodesAreNotReused(): void
    {
        $values = array_map(static fn(I18nCode $case): int => $case->value, I18nCode::cases());

        foreach ([9102, 9112, 9121, 9131, 9132] as $retired) {
            self::assertNotContains($retired, $values, "retired code {$retired} reused");
        }
    }

    public function testCodesSitInTheI18nBlockOfTheRegistry(): void
    {
        $block = I18nCode::block();

        self::assertSame([9100, 9199], [$block->first, $block->last]);
        self::assertSame('I18N', I18nCode::prefix());

        foreach (I18nCode::cases() as $case) {
            self::assertTrue($block->contains($case->value), $case->name);
        }
    }

    public function testEveryExceptionIsFinalAndCarriesTheMarker(): void
    {
        foreach ([InvalidLocaleException::class, CatalogNotFoundException::class, LoaderException::class, FormatterException::class, TranslationNotFoundException::class, InvalidTranslationKeyException::class, ConfigurationException::class] as $class) {
            $reflection = new \ReflectionClass($class);

            self::assertTrue($reflection->isFinal(), $class);
            self::assertTrue($reflection->implementsInterface(I18nException::class), $class);
        }
    }
}
