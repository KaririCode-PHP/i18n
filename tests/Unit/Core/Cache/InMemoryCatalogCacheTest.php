<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Cache;

use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class InMemoryCatalogCacheTest extends TestCase
{
    private InMemoryCatalogCache $cache;
    private Locale $en;
    private Locale $ptBr;

    protected function setUp(): void
    {
        $this->cache = new InMemoryCatalogCache();
        $this->en    = Locale::of('en');
        $this->ptBr  = Locale::of('pt-BR');
    }

    public function testGetReturnsNullOnMiss(): void
    {
        self::assertNull($this->cache->get($this->en, 'messages'));
    }

    public function testSetAndGet(): void
    {
        $catalog = new MessageCatalogImpl($this->en, 'messages', ['hello' => 'Hello!']);

        $this->cache->set($catalog);
        $retrieved = $this->cache->get($this->en, 'messages');

        self::assertNotNull($retrieved);
        self::assertSame('Hello!', $retrieved->get('hello'));
    }

    public function testInvalidateRemovesSingleEntry(): void
    {
        $catalog = new MessageCatalogImpl($this->en, 'messages', ['hello' => 'Hello!']);
        $this->cache->set($catalog);

        $this->cache->invalidate($this->en, 'messages');

        self::assertNull($this->cache->get($this->en, 'messages'));
    }

    public function testInvalidateLocaleRemovesAllDomains(): void
    {
        $this->cache->set(new MessageCatalogImpl($this->en, 'messages', ['a' => 'A']));
        $this->cache->set(new MessageCatalogImpl($this->en, 'validators', ['b' => 'B']));
        $this->cache->set(new MessageCatalogImpl($this->ptBr, 'messages', ['c' => 'C']));

        $this->cache->invalidateLocale($this->en);

        self::assertNull($this->cache->get($this->en, 'messages'));
        self::assertNull($this->cache->get($this->en, 'validators'));
        self::assertNotNull($this->cache->get($this->ptBr, 'messages'));
    }

    public function testWarmPopulatesMultipleCatalogs(): void
    {
        $catalogs = [
            new MessageCatalogImpl($this->en, 'messages', ['a' => 'A']),
            new MessageCatalogImpl($this->ptBr, 'messages', ['b' => 'B']),
        ];

        $this->cache->warm($catalogs);

        self::assertSame(2, $this->cache->count());
        self::assertNotNull($this->cache->get($this->en, 'messages'));
        self::assertNotNull($this->cache->get($this->ptBr, 'messages'));
    }

    public function testClearRemovesAll(): void
    {
        $this->cache->set(new MessageCatalogImpl($this->en, 'messages', ['a' => 'A']));
        $this->cache->set(new MessageCatalogImpl($this->ptBr, 'messages', ['b' => 'B']));

        $this->cache->clear();

        self::assertSame(0, $this->cache->count());
    }

    public function testCountReflectsStoredEntries(): void
    {
        self::assertSame(0, $this->cache->count());

        $this->cache->set(new MessageCatalogImpl($this->en, 'messages', ['a' => 'A']));
        self::assertSame(1, $this->cache->count());

        $this->cache->set(new MessageCatalogImpl($this->en, 'validators', ['b' => 'B']));
        self::assertSame(2, $this->cache->count());
    }
}
