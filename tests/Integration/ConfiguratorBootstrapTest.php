<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Integration;

use KaririCode\Configurator\ConfigurationBuilder;
use KaririCode\I18n\Configuration\I18nConfiguration;
use KaririCode\I18n\Exception\InvalidOptionException;
use KaririCode\I18n\Exception\UnsupportedLocaleException;
use KaririCode\I18n\Integration\ConfiguratorBridge;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The bootstrap an application runs with kariricode/configurator: the "i18n"
 * section goes to ConfiguratorBridge::build() and I18nConfiguration::fromConfig().
 * The package declares no ConfigProvider; its defaults live in fromConfig() only.
 */
final class ConfiguratorBootstrapTest extends TestCase
{
    #[Test]
    public function overridingOnlyTheDefaultLocaleNeedsNoSupportedList(): void
    {
        $section = self::section(['default_locale' => 'pt-BR']);
        $configuration = I18nConfiguration::fromConfig($section);

        self::assertSame('pt-BR', $configuration->defaultLocale->tag);
        self::assertSame(['pt-BR'], array_map(static fn($locale): string => $locale->tag, $configuration->supportedLocales));
        ConfiguratorBridge::build($section);
        $this->addToAssertionCount(1);
    }

    #[Test]
    public function anExplicitListWithoutTheDefaultLocaleIsRejectedAtBootstrap(): void
    {
        $this->expectException(UnsupportedLocaleException::class);

        ConfiguratorBridge::build(self::section(['default_locale' => 'pt-BR', 'supported_locales' => ['en']]));
    }

    #[Test]
    public function withoutAnI18nSectionTheBuiltInDefaultsApply(): void
    {
        $configuration = I18nConfiguration::fromConfig(self::section(null));

        self::assertSame('en', $configuration->defaultLocale->tag);
        self::assertSame(['en'], array_map(static fn($locale): string => $locale->tag, $configuration->supportedLocales));
    }

    #[Test]
    public function aWrongTypeIsRefused(): void
    {
        $this->expectException(InvalidOptionException::class);

        ConfiguratorBridge::build(self::section(['default_locale' => 5]));
    }

    /**
     * @param array<string, mixed>|null $i18n
     *
     * @return array<string, mixed>
     */
    private static function section(?array $i18n): array
    {
        $section = ConfigurationBuilder::create()->withOverrides($i18n === null ? [] : ['i18n' => $i18n])->build()->get('i18n', []);
        self::assertIsArray($section);

        /** @var array<string, mixed> $section the i18n section is keyed by option name */
        return $section;
    }
}
