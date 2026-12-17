<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MessageCatalogImplTest extends TestCase
{
    private Locale $locale;

    protected function setUp(): void
    {
        $this->locale = Locale::of('en');
    }

    #[Test]
    public function getFlatKey(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'messages', [
            'welcome' => 'Hello!',
        ]);

        self::assertSame('Hello!', $catalog->get('welcome'));
    }

    #[Test]
    public function getNestedKeyFlattenedOnConstruction(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'messages', [
            'errors' => [
                'required' => ':field is required.',
                'email'    => 'Invalid email.',
            ],
        ]);

        self::assertSame(':field is required.', $catalog->get('errors.required'));
        self::assertSame('Invalid email.', $catalog->get('errors.email'));
    }

    #[Test]
    public function getReturnsNullForMissingKey(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'messages', []);

        self::assertNull($catalog->get('non.existent'));
    }

    #[Test]
    public function has(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'messages', [
            'key' => 'value',
        ]);

        self::assertTrue($catalog->has('key'));
        self::assertFalse($catalog->has('other'));
    }

    #[Test]
    public function keys(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'messages', [
            'a' => '1',
            'b' => ['c' => '2'],
        ]);

        $keys = $catalog->keys();
        sort($keys);

        self::assertSame(['a', 'b.c'], $keys);
    }

    #[Test]
    public function mergeOverlaySemantics(): void
    {
        $base = new MessageCatalogImpl($this->locale, 'messages', [
            'a' => 'base-a',
            'b' => 'base-b',
        ]);

        $overlay = new MessageCatalogImpl($this->locale, 'messages', [
            'b' => 'overlay-b',
            'c' => 'overlay-c',
        ]);

        $merged = $base->merge($overlay);

        self::assertSame('base-a', $merged->get('a'));
        self::assertSame('overlay-b', $merged->get('b'));  // overlay wins
        self::assertSame('overlay-c', $merged->get('c'));
    }

    #[Test]
    public function mergeReturnNewInstance(): void
    {
        $base    = new MessageCatalogImpl($this->locale, 'messages', ['a' => '1']);
        $overlay = new MessageCatalogImpl($this->locale, 'messages', ['b' => '2']);

        $merged = $base->merge($overlay);

        self::assertNotSame($base, $merged);
        self::assertNull($base->get('b'));     // base unchanged
        self::assertSame('2', $merged->get('b'));
    }

    #[Test]
    public function stats(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'messages', [
            'a' => 'val',
            'b' => '',
            'c' => 'val2',
        ]);

        $stats = $catalog->stats();

        self::assertSame(3, $stats->keyCount);
        self::assertSame(1, $stats->emptyValueCount);
        self::assertEqualsWithDelta(1 / 3, $stats->emptyRatio(), 0.001);
    }

    #[Test]
    public function localeAndDomain(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'validators', []);

        self::assertSame('en', $catalog->locale()->tag);
        self::assertSame('validators', $catalog->domain());
    }

    // ── Numeric keys and leaf validation ─────────────────────────────────

    #[Test]
    public function numericKeysSurviveFlattening(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'http', [
            '404' => 'Not found',
            'errors' => ['x' => 'y'],
            '500' => 'Server error',
        ]);

        self::assertSame('Not found', $catalog->get('404'));
        self::assertSame(['404', 'errors.x', '500'], $catalog->keys());
    }

    #[Test]
    public function mergeKeepsNumericKeys(): void
    {
        $merged = (new MessageCatalogImpl($this->locale, 'http', ['404' => 'A']))
            ->merge(new MessageCatalogImpl($this->locale, 'http', ['500' => 'B', '404' => 'A2']));

        self::assertSame('A2', $merged->get('404'));
        self::assertSame('B', $merged->get('500'));
    }

    #[Test]
    public function nullLeafIsAnEmptyMessage(): void
    {
        $catalog = new MessageCatalogImpl($this->locale, 'd', ['todo' => null, 'answer' => 42]);

        self::assertSame('', $catalog->get('todo'));
        self::assertSame('42', $catalog->get('answer'));
        self::assertSame(1, $catalog->stats()->emptyValueCount);
    }

    #[Test]
    public function invalidLeafIsRejectedWithItsKey(): void
    {
        try {
            new MessageCatalogImpl($this->locale, 'd', ['feature' => ['enabled' => true]]);
            self::fail('Expected LoaderException');
        } catch (LoaderException $e) {
            self::assertSame(I18nCode::InvalidCatalogMessage, $e->errorCode);
            self::assertStringContainsString('feature.enabled', $e->getMessage());
        }
    }
}
