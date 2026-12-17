<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class ArrayLoaderTest extends TestCase
{
    public function testLoadsRegisteredMessages(): void
    {
        $locale = Locale::of('en');
        $loader = new ArrayLoader();
        $loader->addMessages($locale, 'messages', ['hello' => 'Hello!']);

        $catalog = $loader->load('', $locale, 'messages');

        self::assertSame('Hello!', $catalog->get('hello'));
    }

    public function testFallsBackToLanguageOnlyTag(): void
    {
        $ptLang   = Locale::of('pt');
        $ptBrLocale = Locale::of('pt-BR');

        $loader = new ArrayLoader();
        $loader->addMessages($ptLang, 'messages', ['hello' => 'Olá!']);

        $catalog = $loader->load('', $ptBrLocale, 'messages');

        self::assertSame('Olá!', $catalog->get('hello'));
    }

    public function testReturnsEmptyCatalogForUnregisteredLocale(): void
    {
        $loader = new ArrayLoader();
        $locale = Locale::of('fr');

        $catalog = $loader->load('', $locale, 'messages');

        self::assertSame([], $catalog->keys());
    }

    public function testSupportsAnyResource(): void
    {
        $loader = new ArrayLoader();

        self::assertTrue($loader->supports(''));
        self::assertTrue($loader->supports('/any/path.php'));
    }
}
