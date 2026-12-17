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
use PHPUnit\Framework\Attributes\Test;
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
        yield 'optionNotANonEmptyString' => [static fn(): I18nException => ConfigurationException::optionNotANonEmptyString('default_locale', 42), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "default_locale": expected a non-empty string, got int'];
        yield 'optionNotALocaleList' => [static fn(): I18nException => ConfigurationException::optionNotALocaleList('supported_locales', 'en'), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "supported_locales": expected a non-empty list of locale tags, got string'];
        yield 'fallbackModeInvalid' => [static fn(): I18nException => ConfigurationException::fallbackModeInvalid('loud'), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "fallback_mode": expected a FallbackMode case or case name, got string'];
        yield 'translationPathsNotAMap' => [static fn(): I18nException => ConfigurationException::translationPathsNotAMap('lang/'), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "translation_paths": expected a map of locale → domain → path, got string'];
        yield 'translationPathNotAString' => [static fn(): I18nException => ConfigurationException::translationPathNotAString(7), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "translation_paths": expected domain → path strings, got int'];
        yield 'customFallbacksNotAMap' => [static fn(): I18nException => ConfigurationException::customFallbacksNotAMap(true), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "custom_fallbacks": expected a map of locale → list of locales, got bool'];
        yield 'customFallbackNotATag' => [static fn(): I18nException => ConfigurationException::customFallbackNotATag(1.5), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "custom_fallbacks": expected locale tag strings, got float'];
        yield 'eventListenersNotCallables' => [static fn(): I18nException => ConfigurationException::eventListenersNotCallables('handler'), I18nCode::from(9160), Configuration::class, 'Invalid i18n option "event_listeners": expected a list of callables, got string'];
        yield 'optionUnknown' => [static fn(): I18nException => ConfigurationException::optionUnknown(['default_locale', 'supported_locales']), I18nCode::from(9161), Configuration::class, 'Unknown i18n option; known options: default_locale, supported_locales'];
        yield 'icuUnmatchedClosingBrace' => [static fn(): I18nException => FormatterException::icuUnmatchedClosingBrace(7), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: unmatched \'}\' at offset 7'];
        yield 'icuUnterminatedBranch' => [static fn(): I18nException => FormatterException::icuUnterminatedBranch(), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: unterminated plural/select branch'];
        yield 'icuSelectOrdinalNeedsIntl' => [static fn(): I18nException => FormatterException::icuSelectOrdinalNeedsIntl(), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: selectordinal needs ordinal rules from ext-intl (IcuFormatter)'];
        yield 'icuPluralOffsetNotANumber' => [static fn(): I18nException => FormatterException::icuPluralOffsetNotANumber(), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: the plural offset is not a number'];
        yield 'icuExplicitValueNotANumber' => [static fn(): I18nException => FormatterException::icuExplicitValueNotANumber(), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: an explicit value is not "=" followed by a number'];
        yield 'icuOtherBranchMissing' => [static fn(): I18nException => FormatterException::icuOtherBranchMissing(), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: plural/select requires an "other" branch'];
        yield 'icuUnterminatedStyle' => [static fn(): I18nException => FormatterException::icuUnterminatedStyle(), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: unterminated argument style'];
        yield 'icuArgumentNameExpected' => [static fn(): I18nException => FormatterException::icuArgumentNameExpected(1), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: expected argument name at offset 1'];
        yield 'icuArgumentTypeExpected' => [static fn(): I18nException => FormatterException::icuArgumentTypeExpected(3), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: expected argument type at offset 3'];
        yield 'icuPluralOffsetExpected' => [static fn(): I18nException => FormatterException::icuPluralOffsetExpected(19), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: expected plural offset at offset 19'];
        yield 'icuSelectorExpected' => [static fn(): I18nException => FormatterException::icuSelectorExpected(12), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: expected selector at offset 12'];
        yield 'icuCharacterExpected' => [static fn(): I18nException => FormatterException::icuCharacterExpected(',', 4), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: expected \',\' at offset 4'];
        yield 'icuPatternRejected' => [static fn(): I18nException => FormatterException::icuPatternRejected(65799), I18nCode::from(9120), Configuration::class, 'ICU MessageFormat pattern error: ext-intl rejected the pattern (code: 65799)'];
        yield 'templateUnsupported' => [static fn(): I18nException => FormatterException::templateUnsupported(), I18nCode::from(9123), Configuration::class, 'No formatter supports the template; register one in ChainFormatter'];
        yield 'poLineNotQuoted' => [static fn(): I18nException => LoaderException::poLineNotQuoted('pt.po', 12), I18nCode::from(9111), Configuration::class, 'Failed to parse translation file "pt.po": line 12 is not a quoted PO string'];
        yield 'xmlUnparseable' => [static fn(): I18nException => LoaderException::xmlUnparseable('pt.xlf', 3), I18nCode::from(9111), Configuration::class, 'Failed to parse translation file "pt.xlf": the XML is not well formed at line 3'];
        yield 'jsonRootNotAnObject' => [static fn(): I18nException => LoaderException::jsonRootNotAnObject('pt.json', 'a list'), I18nCode::from(9113), Configuration::class, 'Invalid catalog structure in "pt.json": JSON root must be an object, got a list'];
        yield 'phpCatalogNotAnArray' => [static fn(): I18nException => LoaderException::phpCatalogNotAnArray('pt.php', 'string'), I18nCode::from(9113), Configuration::class, 'Invalid catalog structure in "pt.php": PHP file must return an array, got string'];
        yield 'keyTooLong' => [static fn(): I18nException => InvalidTranslationKeyException::keyTooLong(255), I18nCode::from(9134), Validation::class, 'Translation key exceeds the maximum length of 255 characters'];
        yield 'keyTooDeep' => [static fn(): I18nException => InvalidTranslationKeyException::keyTooDeep(8), I18nCode::from(9135), Validation::class, 'Translation key exceeds the maximum depth of 8 segments'];
    }

    /**
     * @param \Closure(): I18nException $factory
     * @param class-string              $family
     */
    #[DataProvider('factories')]
    #[Test]
    public function factoryProducesCodeFamilyAndMessage(\Closure $factory, I18nCode $code, string $family, string $message): void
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
    #[Test]
    public function theRejectedTagIsTheSubjectNotPartOfTheMessage(): void
    {
        $malformed = InvalidLocaleException::malformedTag('<script>');
        $unsupported = InvalidLocaleException::unsupported('fr-CA');

        self::assertSame('<script>', $malformed->subject);
        self::assertStringNotContainsString('<script>', $malformed->getMessage());
        self::assertSame('fr-CA', $unsupported->subject);
        self::assertStringNotContainsString('fr-CA', $unsupported->getMessage());
    }

    #[Test]
    public function theCauseOfAParseErrorIsKept(): void
    {
        $cause = new \JsonException('Syntax error');

        self::assertSame($cause, LoaderException::parseError('pt.json', 'Syntax error', $cause)->getPrevious());
        self::assertSame($cause, FormatterException::icuPatternError('{', 'bad', $cause)->getPrevious());
    }

    #[Test]
    public function longIdentifiersAreTruncatedInTheMessage(): void
    {
        $message = InvalidTranslationKeyException::tooLong(str_repeat('k', 300), 255)->getMessage();

        self::assertStringContainsString(str_repeat('k', 128) . '…', $message);
        self::assertStringNotContainsString(str_repeat('k', 129), $message);
    }

    /**
     * Codes declared before the first release but never thrown must not
     * come back with a different meaning.
     */
    #[Test]
    public function retiredCodesAreNotReused(): void
    {
        $values = array_map(static fn(I18nCode $case): int => $case->value, I18nCode::cases());

        foreach ([9102, 9112, 9121, 9131, 9132] as $retired) {
            self::assertNotContains($retired, $values, "retired code {$retired} reused");
        }
    }

    #[Test]
    public function codesSitInTheI18nBlockOfTheRegistry(): void
    {
        $block = I18nCode::block();

        self::assertSame([9100, 9199], [$block->first, $block->last]);
        self::assertSame('I18N', I18nCode::prefix());

        foreach (I18nCode::cases() as $case) {
            self::assertTrue($block->contains($case->value), $case->name);
        }
    }

    #[Test]
    public function everyExceptionIsFinalAndCarriesTheMarker(): void
    {
        foreach ([InvalidLocaleException::class, CatalogNotFoundException::class, LoaderException::class, FormatterException::class, TranslationNotFoundException::class, InvalidTranslationKeyException::class, ConfigurationException::class] as $class) {
            $reflection = new \ReflectionClass($class);

            self::assertTrue($reflection->isFinal(), $class);
            self::assertTrue($reflection->implementsInterface(I18nException::class), $class);
        }
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-I18N-009).
     *
     * @return iterable<string, array{0: \Closure(): I18nException, 1: array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'optionNotANonEmptyString' => [static fn(): I18nException => ConfigurationException::optionNotANonEmptyString('default_locale', 42), ['option' => 'default_locale', 'givenType' => 'int']];
        yield 'optionNotALocaleList' => [static fn(): I18nException => ConfigurationException::optionNotALocaleList('supported_locales', 'en'), ['option' => 'supported_locales', 'givenType' => 'string']];
        yield 'fallbackModeInvalid' => [static fn(): I18nException => ConfigurationException::fallbackModeInvalid('loud'), ['option' => 'fallback_mode', 'givenType' => 'string']];
        yield 'translationPathsNotAMap' => [static fn(): I18nException => ConfigurationException::translationPathsNotAMap('lang/'), ['option' => 'translation_paths', 'givenType' => 'string']];
        yield 'translationPathNotAString' => [static fn(): I18nException => ConfigurationException::translationPathNotAString(7), ['option' => 'translation_paths', 'givenType' => 'int']];
        yield 'customFallbacksNotAMap' => [static fn(): I18nException => ConfigurationException::customFallbacksNotAMap(true), ['option' => 'custom_fallbacks', 'givenType' => 'bool']];
        yield 'customFallbackNotATag' => [static fn(): I18nException => ConfigurationException::customFallbackNotATag(1.5), ['option' => 'custom_fallbacks', 'givenType' => 'float']];
        yield 'eventListenersNotCallables' => [static fn(): I18nException => ConfigurationException::eventListenersNotCallables('handler'), ['option' => 'event_listeners', 'givenType' => 'string']];
        yield 'optionUnknown' => [static fn(): I18nException => ConfigurationException::optionUnknown(['default_locale', 'supported_locales']), ['known' => ['default_locale', 'supported_locales']]];
        yield 'icuUnmatchedClosingBrace' => [static fn(): I18nException => FormatterException::icuUnmatchedClosingBrace(7), ['offset' => 7]];
        yield 'icuUnterminatedBranch' => [static fn(): I18nException => FormatterException::icuUnterminatedBranch(), []];
        yield 'icuSelectOrdinalNeedsIntl' => [static fn(): I18nException => FormatterException::icuSelectOrdinalNeedsIntl(), []];
        yield 'icuPluralOffsetNotANumber' => [static fn(): I18nException => FormatterException::icuPluralOffsetNotANumber(), []];
        yield 'icuExplicitValueNotANumber' => [static fn(): I18nException => FormatterException::icuExplicitValueNotANumber(), []];
        yield 'icuOtherBranchMissing' => [static fn(): I18nException => FormatterException::icuOtherBranchMissing(), []];
        yield 'icuUnterminatedStyle' => [static fn(): I18nException => FormatterException::icuUnterminatedStyle(), []];
        yield 'icuArgumentNameExpected' => [static fn(): I18nException => FormatterException::icuArgumentNameExpected(1), ['offset' => 1]];
        yield 'icuArgumentTypeExpected' => [static fn(): I18nException => FormatterException::icuArgumentTypeExpected(3), ['offset' => 3]];
        yield 'icuPluralOffsetExpected' => [static fn(): I18nException => FormatterException::icuPluralOffsetExpected(19), ['offset' => 19]];
        yield 'icuSelectorExpected' => [static fn(): I18nException => FormatterException::icuSelectorExpected(12), ['offset' => 12]];
        yield 'icuCharacterExpected' => [static fn(): I18nException => FormatterException::icuCharacterExpected(',', 4), ['offset' => 4, 'expected' => ',']];
        yield 'icuPatternRejected' => [static fn(): I18nException => FormatterException::icuPatternRejected(65799), ['intlCode' => 65799]];
        yield 'templateUnsupported' => [static fn(): I18nException => FormatterException::templateUnsupported(), []];
        yield 'poLineNotQuoted' => [static fn(): I18nException => LoaderException::poLineNotQuoted('pt.po', 12), ['path' => 'pt.po', 'lineNumber' => 12]];
        yield 'xmlUnparseable' => [static fn(): I18nException => LoaderException::xmlUnparseable('pt.xlf', 3), ['path' => 'pt.xlf', 'lineNumber' => 3]];
        yield 'jsonRootNotAnObject' => [static fn(): I18nException => LoaderException::jsonRootNotAnObject('pt.json', 'a list'), ['path' => 'pt.json', 'type' => 'a list']];
        yield 'phpCatalogNotAnArray' => [static fn(): I18nException => LoaderException::phpCatalogNotAnArray('pt.php', 'string'), ['path' => 'pt.php', 'type' => 'string']];
        yield 'invalidMessage' => [static fn(): I18nException => LoaderException::invalidMessage('app.title', 'stdClass'), ['key' => 'app.title', 'type' => 'stdClass']];
        yield 'noLoaderFound' => [static fn(): I18nException => LoaderException::noLoaderFound('pt.yaml'), ['path' => 'pt.yaml']];
        yield 'keyTooLong' => [static fn(): I18nException => InvalidTranslationKeyException::keyTooLong(255), ['max' => 255]];
        yield 'keyTooDeep' => [static fn(): I18nException => InvalidTranslationKeyException::keyTooDeep(8), ['max' => 8]];
        yield 'fileNotFound' => [static fn(): I18nException => CatalogNotFoundException::fileNotFound('/app/lang/pt.php'), ['path' => '/app/lang/pt.php']];
        yield 'keyMissing' => [static fn(): I18nException => TranslationNotFoundException::keyMissing('app.title', Locale::of('pt-BR'), 'messages'), ['key' => 'app.title', 'locale' => 'pt-BR', 'domain' => 'messages']];
    }

    /**
     * @param \Closure(): I18nException $factory
     * @param array<string, mixed>       $data
     */
    #[DataProvider('failureData')]
    #[Test]
    public function eachFailureCarriesItsData(\Closure $factory, array $data): void
    {
        $failure = $factory();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($failure);

            if ($property->getDeclaringClass()->getName() === $failure::class && null !== $value && [] !== $value && '' !== $value) {
                $carried[$property->getName()] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextOrRepeatARejectedValueAreDeprecated(): void
    {
        $replaced = [
            ConfigurationException::class => ['invalidOption', 'unknownOption'],
            FormatterException::class => ['icuPatternError', 'unknownFormatter'],
            LoaderException::class => ['parseError', 'invalidStructure'],
            InvalidTranslationKeyException::class => ['tooLong', 'tooDeep'],
        ];

        foreach ($replaced as $class => $methods) {
            foreach ($methods as $method) {
                self::assertMatchesRegularExpression('/@deprecated 5\.1\.0 Removed in 6\.0\.0/', (string) new \ReflectionMethod($class, $method)->getDocComment(), "{$class}::{$method}");
            }
        }
    }
}
