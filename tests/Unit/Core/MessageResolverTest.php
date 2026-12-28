<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\CatalogLoaded;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\Core\Loader\ChainLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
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
        $resolver->addCatalog(new MessageCatalog($en, 'messages', ['a' => 'A']));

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

        $cache->set(new MessageCatalog($en, 'messages', ['a' => 'cached']));

        self::assertSame('cached', $resolver->findCatalog($en, 'messages')?->get('a'));
        self::assertSame('cached', $resolver->resolve('a', $en, 'messages'), 'the cache hit is kept for later lookups');
        self::assertSame([], $this->events, 'no catalog was read through the loader');
    }

    #[Test]
    public function aCacheHitIsServedWithoutTheLoader(): void
    {
        $en = Locale::of('en');
        $cache = new InMemoryCatalogCache();
        $cache->set(new MessageCatalog($en, 'messages', ['a' => 'cached']));
        $resolver = $this->resolver(new ArrayLoader(), $cache);
        $resolver->addPath('en', 'messages', 'memory://en');

        self::assertSame('cached', $resolver->resolve('a', $en, 'messages'));
        self::assertSame([], $this->events);
    }

    /**
     * A request chooses the region of a language, so a region without files
     * of its own must not cost a catalog.
     */
    #[Group('fail-closed')]
    #[Test]
    public function theRegionsOfALanguageShareTheCatalogOfItsFiles(): void
    {
        $loader = new ArrayLoader();
        $loader->addMessages(Locale::of('en'), 'messages', ['a' => 'A']);
        $cache = new InMemoryCatalogCache();
        $resolver = $this->resolver($loader, $cache);
        $resolver->addPath('en', 'messages', 'memory://en/messages');

        foreach (['en-GB', 'en-US', 'en-AU', 'en-CA', 'en-IE', 'en-IN', 'en-NZ', 'en-ZA'] as $tag) {
            self::assertSame('A', $resolver->resolve('a', Locale::of($tag), 'messages'));
        }

        self::assertSame(1, $cache->count());
        self::assertCount(1, $this->events, 'one catalog was read through the loader');
        self::assertInstanceOf(CatalogLoaded::class, $this->events[0]);
        self::assertSame('en', $this->events[0]->locale->tag);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function localesAndTheFilesTheyRead(): iterable
    {
        yield 'files of its own' => ['zh-Hant-HK', 'zh-Hant-HK'];
        yield 'files of its script' => ['zh-Hant-TW', 'zh-Hant'];
        yield 'the script itself' => ['zh-Hant', 'zh-Hant'];
        yield 'a script without files' => ['zh-Hans-SG', 'zh'];
        yield 'no script' => ['zh-SG', 'zh'];
    }

    #[DataProvider('localesAndTheFilesTheyRead')]
    #[Test]
    public function aLocaleReadsTheNearestFilesOfItsLanguage(string $tag, string $source): void
    {
        $loader = new ArrayLoader();
        $resolver = $this->resolver($loader, new InMemoryCatalogCache());

        foreach (['zh', 'zh-Hant', 'zh-Hant-HK'] as $withFiles) {
            $loader->addMessages(Locale::of($withFiles), 'messages', ['a' => $withFiles]);
            $resolver->addPath($withFiles, 'messages', 'memory://' . $withFiles);
        }

        self::assertSame($source, $resolver->resolve('a', Locale::of($tag), 'messages'));
        self::assertSame($source, $resolver->findCatalog(Locale::of($tag), 'messages')?->locale()->tag);
    }

    #[Test]
    public function aCatalogAddedForAVariantComesBeforeTheFilesOfItsLanguage(): void
    {
        $loader = new ArrayLoader();
        $loader->addMessages(Locale::of('en'), 'messages', ['a' => 'color']);
        $resolver = $this->resolver($loader, new InMemoryCatalogCache());
        $resolver->addPath('en', 'messages', 'memory://en/messages');
        $resolver->addCatalog(new MessageCatalog(Locale::of('en-GB'), 'messages', ['a' => 'colour']));

        self::assertSame('colour', $resolver->resolve('a', Locale::of('en-GB'), 'messages'));
        self::assertSame('color', $resolver->resolve('a', Locale::of('en-US'), 'messages'));
    }

    /**
     * French has files, but none for "admin". A page with many messages of
     * that domain must not ask a shared cache for each of them.
     */
    #[Test]
    public function aDomainThatALocaleLacksIsAskedFromTheCacheOnce(): void
    {
        $asked = [];
        $loader = new ArrayLoader();
        $loader->addMessages(Locale::of('en'), 'admin', ['a' => 'A', 'b' => 'B']);
        $loader->addMessages(Locale::of('fr'), 'messages', ['a' => 'A français']);
        $resolver = $this->resolver($loader, $this->emptyCache($asked));
        $resolver->addPath('en', 'admin', 'memory://en/admin');
        $resolver->addPath('fr', 'messages', 'memory://fr/messages');

        self::assertSame(['A', 'B', 'A'], array_map(static fn(string $key): string => $resolver->resolve($key, Locale::of('fr'), 'admin'), ['a', 'b', 'a']));
        self::assertSame(['fr:admin', 'en:admin'], $asked);
    }

    /**
     * A path or a catalog may come after the first question.
     */
    #[Test]
    public function aDomainThatALocaleGetsLaterIsFound(): void
    {
        $loader = new ArrayLoader();
        $loader->addMessages(Locale::of('fr'), 'admin', ['a' => 'from the file']);
        $resolver = $this->resolver($loader, new InMemoryCatalogCache());
        $resolver->addPath('fr', 'messages', 'memory://fr/messages');
        self::assertSame(['a', 'b'], [$resolver->resolve('a', Locale::of('fr'), 'admin'), $resolver->resolve('b', Locale::of('fr'), 'mail')]);

        $resolver->addPath('fr', 'admin', 'memory://fr/admin');
        $resolver->addCatalog(new MessageCatalog(Locale::of('fr'), 'mail', ['b' => 'from the catalog']));

        self::assertSame('from the file', $resolver->resolve('a', Locale::of('fr'), 'admin'));
        self::assertSame('from the catalog', $resolver->resolve('b', Locale::of('fr'), 'mail'));
    }

    /**
     * The number of variants in use has no limit, so the resolver keeps
     * nothing for one without files: not even that it has none.
     */
    #[Group('fail-closed')]
    #[Test]
    public function nothingIsKeptForAVariantWithoutFiles(): void
    {
        $asked = [];
        $resolver = $this->resolver(new ArrayLoader(), $this->emptyCache($asked));
        $resolver->addPath('fr', 'messages', 'memory://fr/messages');

        $resolver->peek('a', Locale::of('fr-CA'), 'admin');
        $resolver->peek('a', Locale::of('fr-CA'), 'admin');

        self::assertSame(['fr-CA:admin', 'fr-CA:admin'], $asked);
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

    /**
     * @param list<string> $asked the catalogs that the resolver asks for
     */
    private function emptyCache(array &$asked): CatalogCache
    {
        $cache = self::createStub(CatalogCache::class);
        $cache->method('get')->willReturnCallback(static function (Locale $locale, string $domain) use (&$asked): null {
            $asked[] = $locale->tag . ':' . $domain;

            return null;
        });

        return $cache;
    }

    private function resolver(ArrayLoader $loader, CatalogCache $cache): MessageResolver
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
