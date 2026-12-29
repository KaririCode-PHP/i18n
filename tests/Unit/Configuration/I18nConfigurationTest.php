<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Configuration;

use KaririCode\I18n\Configuration\I18nConfiguration;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\UnknownOptionException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class I18nConfigurationTest extends TestCase
{
    #[Test]
    public function defaults(): void
    {
        $configuration = I18nConfiguration::fromConfig([]);

        self::assertSame('en', $configuration->defaultLocale->tag);
        self::assertCount(1, $configuration->supportedLocales);
        self::assertSame('messages', $configuration->defaultDomain);
        self::assertSame(FallbackMode::ReturnKeyAndDispatchEvent, $configuration->fallbackMode);
        self::assertSame('locale', $configuration->cookieName);
        self::assertSame('lang', $configuration->queryParam);
    }

    #[Test]
    public function localeKeysAreCanonicalised(): void
    {
        $configuration = I18nConfiguration::fromConfig([
            'supported_locales' => ['en', 'pt_BR'],
            'translation_paths' => ['pt_BR' => ['messages' => '/lang/pt-BR.php']],
            'custom_fallbacks' => ['zh_hant_tw' => ['zh-Hant', 'zh']],
        ]);

        self::assertSame(['pt-BR' => ['messages' => '/lang/pt-BR.php']], $configuration->translationPaths);
        self::assertSame(['zh-Hant-TW'], array_keys($configuration->customFallbacks));
        self::assertSame('pt-BR', $configuration->supportedLocales[1]->tag);
    }

    #[Test]
    public function fallbackModeAcceptsTheCaseName(): void
    {
        self::assertSame(
            FallbackMode::ThrowException,
            I18nConfiguration::fromConfig(['fallback_mode' => 'ThrowException'])->fallbackMode,
        );
    }

    #[Group('fail-closed')]
    #[Test]
    public function unknownOptionIsRejected(): void
    {
        try {
            I18nConfiguration::fromConfig(['suported_locales' => ['en']]);
            self::fail('Expected UnknownOptionException');
        } catch (UnknownOptionException $e) {
            self::assertSame(I18nCode::UnknownOption, $e->errorCode);
            // The rejected option stays out of the message; the known ones are listed (E-047; ADR-I18N-009).
            self::assertStringNotContainsString('suported_locales', $e->getMessage());
            self::assertStringContainsString('supported_locales', $e->getMessage());
            self::assertContains('supported_locales', $e->known);
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('malformedOptions')]
    #[Group('fail-closed')]
    #[Test]
    public function malformedOptionIsRejected(array $config): void
    {
        try {
            I18nConfiguration::fromConfig($config);
            self::fail('Expected ConfigurationException');
        } catch (ConfigurationException $e) {
            self::assertSame(I18nCode::InvalidOption, $e->errorCode);
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function malformedOptions(): iterable
    {
        yield 'supported as string' => [['supported_locales' => 'en']];
        yield 'empty supported' => [['supported_locales' => []]];
        yield 'empty domain' => [['default_domain' => '']];
        yield 'unknown fallback mode' => [['fallback_mode' => 'Nope']];
        yield 'paths not nested' => [['translation_paths' => ['en' => '/lang/en.php']]];
        yield 'listener not callable' => [['event_listeners' => ['not a callable']]];
        yield 'fallbacks not a list' => [['custom_fallbacks' => ['pt-BR' => 'pt']]];
        yield 'supported tag not a string' => [['supported_locales' => ['en', 7]]];
        yield 'paths not a map' => [['translation_paths' => '/lang']];
        yield 'path not a string' => [['translation_paths' => ['en' => ['messages' => 7]]]];
        yield 'empty path' => [['translation_paths' => ['en' => ['messages' => '']]]];
        yield 'numeric domain' => [['translation_paths' => ['en' => [0 => '/lang/en.php']]]];
        yield 'fallbacks not a map' => [['custom_fallbacks' => 'pt']];
        yield 'fallback tag not a string' => [['custom_fallbacks' => ['pt-BR' => [7]]]];
        yield 'fallback chain not a list' => [['custom_fallbacks' => ['pt-BR' => ['first' => 'pt']]]];
        yield 'listeners not a list' => [['event_listeners' => ['a' => 'strlen']]];
        yield 'listeners not an array' => [['event_listeners' => 'strlen']];
    }

    #[Group('fail-closed')]
    #[Test]
    public function malformedLocaleTagIsRejected(): void
    {
        $this->expectException(InvalidLocaleException::class);
        I18nConfiguration::fromConfig(['default_locale' => 'not a locale']);
    }
}
