<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\CatalogLoaded;
use KaririCode\I18n\Loader\ArrayLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class MessageResolverTest extends TestCase
{
    /** @var list<object> */
    private array $events = [];

    public function testDispatchesCatalogLoadedOnlyWhenTheLoaderRuns(): void
    {
        $en = Locale::of('en');
        $loader = new ArrayLoader();
        $loader->addMessages($en, 'messages', ['a' => 'A', 'b' => '']);

        $cache = new InMemoryCatalogCache();
        $resolver = $this->resolver($loader, $cache);
        $resolver->addPath('en', 'messages', 'memory://en/messages');

        self::assertSame('A', $resolver->resolve('a', $en, 'messages'));
        self::assertSame('A', $resolver->resolve('a', $en, 'messages'));

        $loaded = array_values(array_filter($this->events, static fn(object $e): bool => $e instanceof CatalogLoaded));
        self::assertCount(1, $loaded, 'second lookup is served from the in-process registry');
        self::assertSame('messages', $loaded[0]->domain);
        self::assertSame(2, $loaded[0]->stats->keyCount);
        self::assertSame(1, $loaded[0]->stats->emptyValueCount);
    }

    public function testPreloadedCatalogDispatchesNoLoadEvent(): void
    {
        $en = Locale::of('en');
        $resolver = $this->resolver(new ArrayLoader(), new InMemoryCatalogCache());
        $resolver->addCatalog(new MessageCatalogImpl($en, 'messages', ['a' => 'A']));

        self::assertSame('A', $resolver->resolve('a', $en, 'messages'));
        self::assertSame([], $this->events);
    }

    private function resolver(ArrayLoader $loader, InMemoryCatalogCache $cache): MessageResolver
    {
        return new MessageResolver(
            $loader,
            $cache,
            new FallbackChain(Locale::of('en')),
            FallbackMode::ReturnKey,
            [function (object $event): void {
                $this->events[] = $event;
            }],
        );
    }
}
