<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\CatalogLoaded;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\Core\Loader\ChainLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MessageResolverTest extends TestCase
{
    /** @var list<object> */
    private array $events = [];

    #[Test]
    public function dispatchesCatalogLoadedOnlyWhenTheLoaderRuns(): void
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

    #[Test]
    public function preloadedCatalogDispatchesNoLoadEvent(): void
    {
        $en = Locale::of('en');
        $resolver = $this->resolver(new ArrayLoader(), new InMemoryCatalogCache());
        $resolver->addCatalog(new MessageCatalogImpl($en, 'messages', ['a' => 'A']));

        self::assertSame('A', $resolver->resolve('a', $en, 'messages'));
        self::assertSame([], $this->events);
    }

    #[Test]
    public function findCatalogNeverLoadsButReadsTheCache(): void
    {
        $en = Locale::of('en');
        $loader = new ArrayLoader();
        $loader->addMessages($en, 'messages', ['a' => 'A']);
        $cache = new InMemoryCatalogCache();
        $resolver = $this->resolver($loader, $cache);
        $resolver->addPath('en', 'messages', 'memory://en');

        $beforeCaching = $resolver->findCatalog($en, 'messages');
        self::assertNull($beforeCaching, 'a registered path is not loaded by findCatalog()');

        $cache->set(new MessageCatalogImpl($en, 'messages', ['a' => 'cached']));

        self::assertSame('cached', $resolver->findCatalog($en, 'messages')?->get('a'));
        self::assertSame('cached', $resolver->resolve('a', $en, 'messages'), 'the cache hit is kept for later lookups');
        self::assertSame([], $this->events, 'no catalog was read through the loader');
    }

    #[Test]
    public function aCacheHitIsServedWithoutTheLoader(): void
    {
        $en = Locale::of('en');
        $cache = new InMemoryCatalogCache();
        $cache->set(new MessageCatalogImpl($en, 'messages', ['a' => 'cached']));
        $resolver = $this->resolver(new ArrayLoader(), $cache);
        $resolver->addPath('en', 'messages', 'memory://en');

        self::assertSame('cached', $resolver->resolve('a', $en, 'messages'));
        self::assertSame([], $this->events);
    }

    /**
     * A catalog path no loader supports fails when it is registered, at
     * bootstrap, not when the catalog is first needed.
     */
    #[Test]
    public function aPathNoLoaderSupportsFailsWhenRegistered(): void
    {
        $resolver = new MessageResolver(ChainLoader::withDefaults(), new InMemoryCatalogCache(), new FallbackChain(Locale::of('en')));

        try {
            $resolver->addPath('en', 'messages', '/app/lang/en.yaml');
            self::fail('Expected LoaderException');
        } catch (LoaderException $e) {
            self::assertSame(I18nCode::NoLoaderFound, $e->errorCode);
        }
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
