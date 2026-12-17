<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ArrayLoaderTest extends TestCase
{
    #[Test]
    public function loadsRegisteredMessages(): void
    {
        $locale = Locale::of('en');
        $loader = new ArrayLoader();
        $loader->addMessages($locale, 'messages', ['hello' => 'Hello!']);

        $catalog = $loader->load('', $locale, 'messages');

        self::assertSame('Hello!', $catalog->get('hello'));
    }

    #[Test]
    public function fallsBackToLanguageOnlyTag(): void
    {
        $ptLang   = Locale::of('pt');
        $ptBrLocale = Locale::of('pt-BR');

        $loader = new ArrayLoader();
        $loader->addMessages($ptLang, 'messages', ['hello' => 'Olá!']);

        $catalog = $loader->load('', $ptBrLocale, 'messages');

        self::assertSame('Olá!', $catalog->get('hello'));
    }

    #[Test]
    public function returnsEmptyCatalogForUnregisteredLocale(): void
    {
        $loader = new ArrayLoader();
        $locale = Locale::of('fr');

        $catalog = $loader->load('', $locale, 'messages');

        self::assertSame([], $catalog->keys());
    }

    #[Test]
    public function supportsAnyResource(): void
    {
        $loader = new ArrayLoader();

        self::assertTrue($loader->supports(''));
        self::assertTrue($loader->supports('/any/path.php'));
    }
}
