<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\Core\Loader\ChainLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ChainLoaderTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function resources(): iterable
    {
        yield 'XLIFF' => ['messages.pt-BR.xlf', true];
        yield 'XLIFF, long extension' => ['messages.pt-BR.xliff', true];
        yield 'JSON' => ['messages.pt-BR.json', true];
        yield 'PHP' => ['messages.pt-BR.php', true];
        yield 'gettext source' => ['messages.pt-BR.po', true];
        yield 'YAML' => ['messages.pt-BR.yaml', false];
        yield 'gettext binary' => ['messages.pt-BR.mo', false];
    }

    #[DataProvider('resources')]
    #[Test]
    public function theDefaultChainSupportsTheFormatsItHasLoadersFor(string $resource, bool $supported): void
    {
        self::assertSame($supported, ChainLoader::withDefaults()->supports($resource));
    }

    /**
     * Regression (4.0.1): the default chain ended with an empty ArrayLoader
     * that supports everything, so an unsupported file yielded an empty
     * catalog instead of the documented failure.
     */
    #[Test]
    public function anUnsupportedResourceFailsInsteadOfLoadingAnEmptyCatalog(): void
    {
        try {
            ChainLoader::withDefaults()->load('messages.pt-BR.yaml', Locale::of('pt-BR'), 'messages');
            self::fail('Expected LoaderException');
        } catch (LoaderException $e) {
            self::assertSame(I18nCode::NoLoaderFound, $e->errorCode);
        }
    }

    #[Test]
    public function theFirstLoaderThatSupportsTheResourceWins(): void
    {
        $en = Locale::of('en');
        $first = new ArrayLoader();
        $first->addMessages($en, 'messages', ['a' => 'first']);
        $second = new ArrayLoader();
        $second->addMessages($en, 'messages', ['a' => 'second']);

        $catalog = (new ChainLoader())->add($first)->add($second)->load('memory://en', $en, 'messages');

        self::assertSame('first', $catalog->get('a'));
    }

    #[Test]
    public function anEmptyChainSupportsNothing(): void
    {
        self::assertFalse((new ChainLoader())->supports('messages.php'));
    }
}
