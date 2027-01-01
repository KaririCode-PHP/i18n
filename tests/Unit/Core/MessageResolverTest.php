<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\Core\Loader\ChainLoader;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\CatalogLoaded;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\LoaderException;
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
     * No path names the domain, so only the cache can hold its catalog.
     * Another process may store it after the first question, and a shared
     * cache that fails for a moment answers like one without the catalog.
     */
    #[Test]
    public function aCatalogThatOnlyTheCacheHoldsIsFoundWhenItsMissIsOver(): void
    {
        $fr = Locale::of('fr');
        $cache = new InMemoryCatalogCache();
        $resolver = new MessageResolver(new ArrayLoader(), $cache, new FallbackChain(Locale::of('en')), FallbackMode::ReturnKey, missSeconds: 0.05);
        $resolver->addPath('fr', 'messages', 'memory://fr/messages');
        self::assertSame('banner', $resolver->resolve('banner', $fr, 'campaign'));

        $cache->set(new MessageCatalog($fr, 'campaign', ['banner' => 'Soldes']));
        self::assertSame('banner', $resolver->resolve('banner', $fr, 'campaign'), 'the miss is still kept');

        usleep(60_000);
        self::assertSame('Soldes', $resolver->resolve('banner', $fr, 'campaign'));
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

    /** Each of the 200 messages of a page asked a shared cache, over the network, for the same catalog. */
    #[Test]
    public function aPageAsksTheCacheOnceForADomainThatItsLocaleLacks(): void
    {
        $asked = [];
        $resolver = $this->resolver(new ArrayLoader(), $this->emptyCache($asked));
        $resolver->addCatalog(new MessageCatalog(Locale::of('en'), 'help', ['a' => 'A', 'b' => 'B']));

        foreach (['a', 'b', 'a'] as $key) {
            self::assertSame(strtoupper($key), $resolver->resolve($key, Locale::of('pt'), 'help'));
        }

        self::assertNull($resolver->findCatalog(Locale::of('pt'), 'help'));
        self::assertSame(['pt:help'], $asked);
    }

    #[Test]
    public function withoutTimeForAMissTheCacheIsAskedEachTime(): void
    {
        $asked = [];
        $resolver = new MessageResolver(new ArrayLoader(), $this->emptyCache($asked), new FallbackChain(Locale::of('en')), missSeconds: 0.0);

        $resolver->peek('a', Locale::of('fr'), 'admin');
        $resolver->peek('a', Locale::of('fr'), 'admin');

        self::assertSame(['fr:admin', 'fr:admin'], $asked);
    }

    /**
     * A locale may come from a request, so the number of variants in use has
     * no limit; the resolver keeps the last 256 misses.
     */
    #[Group('fail-closed')]
    #[Test]
    public function theNumberOfMissesThatAreKeptHasALimit(): void
    {
        $asked = [];
        $resolver = $this->resolver(new ArrayLoader(), $this->emptyCache($asked));

        for ($domain = 0; $domain <= 256; ++$domain) {
            $resolver->peek('a', Locale::of('fr'), "d{$domain}");
        }

        self::assertCount(257, $asked);
        $resolver->peek('a', Locale::of('fr'), 'd1');
        self::assertCount(257, $asked, 'the last 256 are kept');
        $resolver->peek('a', Locale::of('fr'), 'd0');
        self::assertSame('fr:d0', $asked[257] ?? null, 'the oldest made room');
    }

    /** @return iterable<string, array{string, string, string}> the reader, the locale of the text, and what formats it */
    public static function fallbackTexts(): iterable
    {
        yield 'another language without a region takes that of the reader' => ['ru-RU', 'en', 'en-RU'];
        yield 'another language with a script' => ['ru-RU', 'sr-Latn', 'sr-Latn-RU'];
        yield 'another language with a region keeps it' => ['es-AR', 'pt-PT', 'pt-PT'];
        yield 'another language with a variant keeps it' => ['ru-RU', 'en-oxendict', 'en-oxendict'];
        yield 'a reader without a region' => ['ru', 'en', 'en'];
        yield 'the same language' => ['pt-BR', 'pt', 'pt-BR'];
        yield 'a text without a language' => ['ru-RU', 'und', 'ru-RU'];
    }

    #[DataProvider('fallbackTexts')]
    #[Test]
    public function aFallbackTextComesWithTheLocaleOfItsLanguage(string $reader, string $fallback, string $expected): void
    {
        $resolver = new MessageResolver(new ArrayLoader(), new InMemoryCatalogCache(), new FallbackChain(Locale::of($fallback)));
        $resolver->addCatalog(new MessageCatalog(Locale::of($fallback), 'messages', ['a' => 'text']));

        $message = $resolver->resolveMessage('a', Locale::of($reader), 'messages');

        self::assertSame(['text', $expected], [$message->text, $message->locale->tag]);
        self::assertSame($reader, $resolver->resolveMessage('missing', Locale::of($reader), 'messages')->locale->tag);
    }

    /** As gettext does: what a reader may see is the text, without the context that tells two of them apart. */
    #[Test]
    public function aMissingKeyComesBackWithoutItsContext(): void
    {
        $resolver = $this->resolver(new ArrayLoader(), new InMemoryCatalogCache());

        self::assertSame('Open', $resolver->resolve("menu\u{4}Open", Locale::of('fr'), 'messages'));
        self::assertSame('Open', $resolver->resolve('Open', Locale::of('fr'), 'messages'));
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
