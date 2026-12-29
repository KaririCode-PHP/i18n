<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Integration;

use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Integration\CacheBridge;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

final class CacheBridgeTest extends TestCase
{
    private CacheInterface $psr16;
    private CacheBridge $bridge;
    private Locale $ptBr;

    protected function setUp(): void
    {
        $this->psr16 = $this->inMemoryPsr16();
        $this->bridge = new CacheBridge($this->psr16);
        $this->ptBr = Locale::of('pt-BR');
    }

    #[Test]
    public function getReturnsNullOnMiss(): void
    {
        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    /**
     * A page asks for each message of a domain that the locale lacks.
     */
    #[Test]
    public function aMissingEntryCostsOneReadOfTheBackend(): void
    {
        $asked = [];
        $backend = self::createStub(CacheInterface::class);
        $backend->method('get')->willReturnCallback(static function (string $key) use (&$asked): null {
            $asked[] = $key;

            return null;
        });

        self::assertNull((new CacheBridge($backend))->get($this->ptBr, 'messages'));
        self::assertSame(['i18n.pt_BR.messages'], $asked);
    }

    #[Test]
    public function roundTripRebuildsTheCatalog(): void
    {
        $catalog = new MessageCatalog(
            $this->ptBr,
            'messages',
            ['app' => ['welcome' => 'Bem-vindo, {name}!']],
            12.5,
        );

        $this->bridge->set($catalog);
        $restored = $this->bridge->get($this->ptBr, 'messages');

        self::assertNotNull($restored);
        // Message payload survives
        self::assertSame('Bem-vindo, {name}!', $restored->get('app.welcome'));
        // Nested Locale value object must be intact (regression: __PHP_Incomplete_Class)
        self::assertSame('pt-BR', $restored->locale()->tag);
        self::assertSame('messages', $restored->domain());
        // Stats are rebuilt and flag the cache hit
        self::assertSame(1, $restored->stats()->keyCount);
        self::assertTrue($restored->stats()->fromCache);
    }

    /**
     * Spec V4.3.3 §23.4: the backend holds a plain array, never a
     * serialized object, so reading it back never calls unserialize().
     */
    #[Test]
    public function theBackendHoldsAPlainArray(): void
    {
        $this->bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A', '404' => 'Não encontrado']));

        $entry = $this->psr16->get('i18n.pt_BR.messages');

        self::assertIsArray($entry);
        self::assertSame($this->psr16->get('i18n.pt_BR'), $entry['generation']);
        unset($entry['generation']);
        self::assertSame(
            ['format' => 2, 'locale' => 'pt-BR', 'domain' => 'messages', 'messages' => ['a' => 'A', '404' => 'Não encontrado']],
            $entry,
        );
        self::assertSame('Não encontrado', $this->bridge->get($this->ptBr, 'messages')?->get('404'));
    }

    #[Test]
    public function warmStoresEveryCatalogAsAPlainArray(): void
    {
        $this->bridge->warm([
            new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']),
            new MessageCatalog($this->ptBr, 'admin', ['b' => 'B']),
        ]);

        self::assertSame('A', $this->bridge->get($this->ptBr, 'messages')?->get('a'));
        self::assertSame('B', $this->bridge->get($this->ptBr, 'admin')?->get('b'));
        self::assertIsArray($this->psr16->get('i18n.pt_BR.admin'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function entriesThatAreMisses(): iterable
    {
        $valid = ['format' => 2, 'generation' => 'g1', 'locale' => 'pt-BR', 'domain' => 'messages', 'messages' => ['a' => 'A']];

        yield 'a serialized object (4.0.x format)' => [serialize(new MessageCatalog(Locale::of('pt-BR'), 'messages', ['a' => 'A']))];
        yield 'another format version' => [['format' => 1] + $valid];
        yield 'another generation' => [['generation' => 'g0'] + $valid];
        yield 'no generation' => [array_diff_key($valid, ['generation' => true])];
        yield 'another locale' => [['locale' => 'en'] + $valid];
        yield 'another domain' => [['domain' => 'admin'] + $valid];
        yield 'messages missing' => [array_diff_key($valid, ['messages' => true])];
        yield 'messages not an array' => [['messages' => 'A'] + $valid];
        yield 'a message that is not text' => [['messages' => ['a' => new \stdClass()]] + $valid];
    }

    #[DataProvider('entriesThatAreMisses')]
    #[Group('fail-closed')]
    #[Test]
    public function anEntryThatIsNotAValidCatalogIsAMiss(mixed $entry): void
    {
        $this->psr16->set('i18n.pt_BR', 'g1');
        $this->psr16->set('i18n.pt_BR.messages', $entry);

        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    #[Group('fail-closed')]
    #[Test]
    public function anEntryWithoutTheMarkerOfItsLocaleIsAMiss(): void
    {
        $this->bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']));
        $this->psr16->delete('i18n.pt_BR');

        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    #[Group('fail-closed')]
    #[Test]
    public function aMarkerThatIsNotTextNeverMatches(): void
    {
        $this->bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']));
        $entry = $this->psr16->get('i18n.pt_BR.messages');
        self::assertIsArray($entry);

        $this->psr16->set('i18n.pt_BR', 7);
        $this->psr16->set('i18n.pt_BR.messages', ['generation' => 7] + $entry);

        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function localesAndDomains(): iterable
    {
        yield 'a region' => ['pt-BR', 'messages'];
        yield 'a domain with characters that PSR-16 reserves' => ['en', 'shop:cart/{total}'];
        yield 'a domain with a hyphen and an accent' => ['en', 'promoção-verão'];
        yield 'an empty domain' => ['en', ''];
        yield 'a long domain' => ['en', str_repeat('d', 300)];
        yield 'a long locale tag' => ['en' . str_repeat('-variant', 20), 'messages'];
    }

    /**
     * PSR-16 lets a backend refuse a key with other characters than
     * A-Z, a-z, 0-9, "_" and ".", or with more than 64.
     */
    #[DataProvider('localesAndDomains')]
    #[Test]
    public function everyLocaleAndDomainHasAKeyThatAStrictBackendAccepts(string $tag, string $domain): void
    {
        $locale = Locale::of($tag);
        $bridge = new CacheBridge($this->inMemoryPsr16('/\A[A-Za-z0-9_.]{1,64}\z/'));

        $bridge->set(new MessageCatalog($locale, $domain, ['a' => 'A']));
        self::assertSame('A', $bridge->get($locale, $domain)?->get('a'));

        $bridge->invalidateLocale($locale);
        self::assertNull($bridge->get($locale, $domain));

        $bridge->warm([new MessageCatalog($locale, $domain, ['a' => 'B'])]);
        self::assertSame('B', $bridge->get($locale, $domain)?->get('a'));

        $bridge->invalidate($locale, $domain);
        self::assertNull($bridge->get($locale, $domain));
    }

    #[Test]
    public function aKeyHasAtMost64Characters(): void
    {
        $fits = str_repeat('d', 64 - strlen('i18n.en.'));
        $this->bridge->set(new MessageCatalog(Locale::of('en'), $fits, ['a' => 'A']));
        $this->bridge->set(new MessageCatalog(Locale::of('en'), $fits . 'd', ['a' => 'B']));

        self::assertTrue($this->psr16->has('i18n.en.' . $fits));
        self::assertFalse($this->psr16->has('i18n.en.' . $fits . 'd'));
        self::assertTrue($this->psr16->has('i18n.' . substr(hash('sha256', 'en.' . $fits . 'd'), 0, 40)));
    }

    /**
     * The second bridge stands for another process with the same backend.
     */
    #[Test]
    public function invalidateLocaleReachesEveryDomainOfTheLocaleInEveryProcess(): void
    {
        $other = new CacheBridge($this->psr16);
        $this->bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']));
        $other->set(new MessageCatalog($this->ptBr, 'admin', ['a' => 'A']));
        $other->set(new MessageCatalog(Locale::of('pt'), 'messages', ['a' => 'A']));

        $this->bridge->invalidateLocale($this->ptBr);

        self::assertNull($other->get($this->ptBr, 'messages'));
        self::assertNull($other->get($this->ptBr, 'admin'));
        self::assertNotNull($other->get(Locale::of('pt'), 'messages'));

        // A new entry does not bring the old entries of the locale back.
        $other->set(new MessageCatalog($this->ptBr, 'admin', ['a' => 'new']));

        self::assertSame('new', $this->bridge->get($this->ptBr, 'admin')?->get('a'));
        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    /**
     * pt-BR has no files of its own here: it reads those of pt, so the
     * deploy that changes them invalidates pt.
     */
    #[Test]
    public function invalidateLocaleReachesTheVariantsThatReadTheFilesOfTheLocale(): void
    {
        $pt = Locale::of('pt');
        $files = new ArrayLoader();
        $files->addMessages($pt, 'messages', ['price' => 'Preço: 10']);
        self::assertSame('Preço: 10', $this->resolver($files)->resolve('price', $this->ptBr, 'messages'));

        $files->addMessages($pt, 'messages', ['price' => 'Preço: 12']);
        $this->bridge->invalidateLocale($pt);

        self::assertSame('Preço: 12', $this->resolver($files)->resolve('price', $pt, 'messages'));
        self::assertSame('Preço: 12', $this->resolver($files)->resolve('price', $this->ptBr, 'messages'));
    }

    #[Test]
    public function aDomainThatIsStoredLaterKeepsTheOthersOfTheLocale(): void
    {
        $this->bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']));
        $this->bridge->set(new MessageCatalog($this->ptBr, 'admin', ['a' => 'B']));
        $this->bridge->warm([new MessageCatalog($this->ptBr, 'mail', ['a' => 'C'])]);

        self::assertSame('A', $this->bridge->get($this->ptBr, 'messages')?->get('a'));
        self::assertSame('B', $this->bridge->get($this->ptBr, 'admin')?->get('a'));
        self::assertSame('C', $this->bridge->get($this->ptBr, 'mail')?->get('a'));
    }

    /**
     * The marker outlives the entries, so it has no TTL.
     */
    #[Test]
    public function entriesHaveTheTtlOfTheCallOrTheDefaultAndTheMarkerHasNone(): void
    {
        $ttls = [];
        $backend = self::createStub(CacheInterface::class);
        $backend->method('set')->willReturnCallback(static function (string $key, mixed $value, int|\DateInterval|null $ttl = null) use (&$ttls): bool {
            $ttls[] = [$key, $ttl];

            return true;
        });
        $bridge = new CacheBridge($backend, defaultTtl: 60);
        $catalog = new MessageCatalog(Locale::of('en'), 'messages', ['a' => 'A']);

        $bridge->set($catalog);
        $bridge->set($catalog, 5);

        self::assertSame([['i18n.en', null], ['i18n.en.messages', 60], ['i18n.en', null], ['i18n.en.messages', 5]], $ttls);
    }

    /**
     * PSR-16 fixes the order of the parameters; a class may name them in its
     * own way.
     */
    #[Test]
    public function aBackendWithParameterNamesOfItsOwnStoresTheEntry(): void
    {
        $bridge = new CacheBridge($this->psr16WithOtherParameterNames());

        $bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']), 60);

        self::assertSame('A', $bridge->get($this->ptBr, 'messages')?->get('a'));
    }

    #[Test]
    public function aBackendThatRefusesTheMarkerStoresNoEntry(): void
    {
        $refusing = $this->inMemoryPsr16('/\Ai18n\.pt_BR\..+\z/');
        $bridge = new CacheBridge($refusing);

        $bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']));

        self::assertFalse($refusing->has('i18n.pt_BR.messages'));
    }

    #[Test]
    public function invalidateRemovesEntry(): void
    {
        $catalog = new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']);
        $this->bridge->set($catalog);

        $this->bridge->invalidate($this->ptBr, 'messages');

        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    #[Test]
    public function cacheFailureNeverThrows(): void
    {
        // A backend that throws on every operation must not break translation.
        $throwing = new class implements CacheInterface {
            public function get(string $key, mixed $default = null): mixed
            {
                throw new \RuntimeException('backend down');
            }

            public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
            {
                throw new \RuntimeException('backend down');
            }

            public function delete(string $key): bool
            {
                throw new \RuntimeException('backend down');
            }

            public function clear(): bool
            {
                return false;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                return [];
            }

            /** @param iterable<mixed, mixed> $values */

            public function setMultiple(iterable $values, int|\DateInterval|null $ttl = null): bool
            {
                throw new \RuntimeException('backend down');
            }

            public function deleteMultiple(iterable $keys): bool
            {
                return false;
            }

            public function has(string $key): bool
            {
                return false;
            }
        };

        $bridge = new CacheBridge($throwing);

        // get() swallows the exception and returns null
        self::assertNull($bridge->get($this->ptBr, 'messages'));
        // set() swallows the exception (no throw)
        $bridge->set(new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']));
        $bridge->warm([new MessageCatalog($this->ptBr, 'messages', ['a' => 'A'])]);
        $bridge->invalidate($this->ptBr, 'messages');
        $bridge->invalidateLocale($this->ptBr);
        $this->addToAssertionCount(1);
    }

    private function psr16WithOtherParameterNames(): CacheInterface
    {
        return new class implements CacheInterface {
            /** @var array<string, mixed> */
            private array $items = [];

            public function get(string $id, mixed $fallback = null): mixed
            {
                return $this->items[$id] ?? $fallback;
            }

            public function set(string $id, mixed $data, int|\DateInterval|null $lifetime = null): bool
            {
                $this->items[$id] = $data;

                return true;
            }

            public function delete(string $id): bool
            {
                unset($this->items[$id]);

                return true;
            }

            public function clear(): bool
            {
                $this->items = [];

                return true;
            }

            public function getMultiple(iterable $ids, mixed $fallback = null): iterable
            {
                return [];
            }

            /** @param iterable<mixed, mixed> $items */
            public function setMultiple(iterable $items, int|\DateInterval|null $lifetime = null): bool
            {
                return false;
            }

            public function deleteMultiple(iterable $ids): bool
            {
                return false;
            }

            public function has(string $id): bool
            {
                return isset($this->items[$id]);
            }
        };
    }

    /**
     * The resolver of a new process: the Portuguese files and the shared cache.
     */
    private function resolver(ArrayLoader $files): MessageResolver
    {
        $resolver = new MessageResolver($files, new CacheBridge($this->psr16), new FallbackChain(Locale::of('en')));
        $resolver->addPath('pt', 'messages', 'memory://pt/messages');

        return $resolver;
    }

    /**
     * @param non-empty-string $acceptedKeys the pattern of the keys the cache accepts; it throws for the others
     */
    private function inMemoryPsr16(string $acceptedKeys = '/./'): CacheInterface
    {
        return new class ($acceptedKeys) implements CacheInterface {
            /** @var array<string, mixed> */
            private array $store = [];

            /** @param non-empty-string $acceptedKeys */
            public function __construct(private readonly string $acceptedKeys) {}

            private function check(string $key): string
            {
                return preg_match($this->acceptedKeys, $key) === 1 ? $key : throw new \InvalidArgumentException('refused key');
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->store[$this->check($key)] ?? $default;
            }

            public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
            {
                $this->store[$this->check($key)] = $value;

                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->store[$this->check($key)]);

                return true;
            }

            public function clear(): bool
            {
                $this->store = [];

                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                $result = [];
                foreach ($keys as $key) {
                    $result[$key] = $this->store[$key] ?? $default;
                }

                return $result;
            }

            /** @param iterable<mixed, mixed> $values */

            public function setMultiple(iterable $values, int|\DateInterval|null $ttl = null): bool
            {
                foreach ($values as $key => $value) {
                    if (is_string($key)) {
                        $this->store[$this->check($key)] = $value;
                    }
                }

                return true;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                foreach ($keys as $key) {
                    unset($this->store[$key]);
                }

                return true;
            }

            public function has(string $key): bool
            {
                return isset($this->store[$key]);
            }
        };
    }
}
