<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Integration;

use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Integration\ConfiguratorBridge;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConfiguratorBridgeTest extends TestCase
{
    #[Test]
    public function buildsATranslatorWithTheValidatedConfiguration(): void
    {
        $translator = ConfiguratorBridge::build(['default_locale' => 'pt-BR', 'default_domain' => 'emails']);

        self::assertSame('pt-BR', $translator->locale()->tag);
        self::assertSame('subject', $translator->trans('subject'));
    }

    #[Test]
    public function rejectsUnknownOptionsLikeTheProvider(): void
    {
        $this->expectException(ConfigurationException::class);
        ConfiguratorBridge::build(['fallback_locale' => 'en']);
    }
}
