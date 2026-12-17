<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Integration;

use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Integration\CacheBridge;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[Test]
    public function roundTripRebuildsTheCatalog(): void
    {
        $catalog = new MessageCatalogImpl(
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
        $this->bridge->set(new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A', '404' => 'Não encontrado']));

        self::assertSame(
            ['format' => 1, 'locale' => 'pt-BR', 'domain' => 'messages', 'messages' => ['a' => 'A', '404' => 'Não encontrado']],
            $this->psr16->get('i18n:pt-BR:messages'),
        );
        self::assertSame('Não encontrado', $this->bridge->get($this->ptBr, 'messages')?->get('404'));
    }

    #[Test]
    public function warmStoresEveryCatalogAsAPlainArray(): void
    {
        $this->bridge->warm([
            new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A']),
            new MessageCatalogImpl($this->ptBr, 'admin', ['b' => 'B']),
        ]);

        self::assertSame('A', $this->bridge->get($this->ptBr, 'messages')?->get('a'));
        self::assertSame('B', $this->bridge->get($this->ptBr, 'admin')?->get('b'));
        self::assertIsArray($this->psr16->get('i18n:pt-BR:admin'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function entriesThatAreMisses(): iterable
    {
        $serialized = serialize(new MessageCatalogImpl(Locale::of('pt-BR'), 'messages', ['a' => 'A']));

        yield 'a serialized object (4.0.x format)' => [$serialized];
        yield 'another format version' => [['format' => 2, 'locale' => 'pt-BR', 'domain' => 'messages', 'messages' => ['a' => 'A']]];
        yield 'another locale' => [['format' => 1, 'locale' => 'en', 'domain' => 'messages', 'messages' => ['a' => 'A']]];
        yield 'another domain' => [['format' => 1, 'locale' => 'pt-BR', 'domain' => 'admin', 'messages' => ['a' => 'A']]];
        yield 'messages missing' => [['format' => 1, 'locale' => 'pt-BR', 'domain' => 'messages']];
        yield 'messages not an array' => [['format' => 1, 'locale' => 'pt-BR', 'domain' => 'messages', 'messages' => 'A']];
        yield 'a message that is not text' => [['format' => 1, 'locale' => 'pt-BR', 'domain' => 'messages', 'messages' => ['a' => new \stdClass()]]];
    }

    #[DataProvider('entriesThatAreMisses')]
    #[Test]
    public function anEntryThatIsNotAValidCatalogIsAMiss(mixed $entry): void
    {
        $this->psr16->set('i18n:pt-BR:messages', $entry);

        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    #[Test]
    public function invalidateRemovesEntry(): void
    {
        $catalog = new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A']);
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
        $bridge->set(new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A']));
        $this->addToAssertionCount(1);
    }

    private function inMemoryPsr16(): CacheInterface
    {
        return new class implements CacheInterface {
            /** @var array<string, mixed> */
            private array $store = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->store[$key] ?? $default;
            }

            public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
            {
                $this->store[$key] = $value;

                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->store[$key]);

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
                        $this->store[$key] = $value;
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
