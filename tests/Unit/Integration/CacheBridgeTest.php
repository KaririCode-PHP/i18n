<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Integration;

use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Integration\CacheBridge;
use KaririCode\I18n\ValueObject\Locale;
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

    public function testGetReturnsNullOnMiss(): void
    {
        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    public function testRoundTripPreservesNestedValueObjects(): void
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
        // Nested CatalogStats must be intact
        self::assertSame(1, $restored->stats()->keyCount);
    }

    public function testInvalidateRemovesEntry(): void
    {
        $catalog = new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A']);
        $this->bridge->set($catalog);

        $this->bridge->invalidate($this->ptBr, 'messages');

        self::assertNull($this->bridge->get($this->ptBr, 'messages'));
    }

    public function testCacheFailureNeverThrows(): void
    {
        // A backend that throws on every operation must not break translation.
        $throwing = new class implements CacheInterface {
            public function get(string $key, mixed $default = null): mixed
            {
                throw new \RuntimeException('backend down');
            }

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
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

            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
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

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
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

            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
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
