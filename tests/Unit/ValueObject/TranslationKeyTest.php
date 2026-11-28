<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\ValueObject;

use KaririCode\I18n\Exception\InvalidTranslationKeyException;
use KaririCode\I18n\ValueObject\TranslationKey;
use PHPUnit\Framework\TestCase;

final class TranslationKeyTest extends TestCase
{
    public function testSimpleKey(): void
    {
        $key = TranslationKey::of('hello');

        self::assertSame('hello', $key->raw);
        self::assertSame('messages', $key->domain);
        self::assertSame(['hello'], $key->segments);
        self::assertSame(1, $key->depth());
    }

    public function testDotNotationKey(): void
    {
        $key = TranslationKey::of('errors.validation.required');

        self::assertSame(['errors', 'validation', 'required'], $key->segments);
        self::assertSame(3, $key->depth());
    }

    public function testCustomDomain(): void
    {
        $key = TranslationKey::of('welcome.subject', 'emails');

        self::assertSame('emails', $key->domain);
        self::assertSame('emails:welcome.subject', $key->cacheKey());
    }

    public function testEmptyKeyThrows(): void
    {
        $this->expectException(InvalidTranslationKeyException::class);
        TranslationKey::of('');
    }

    public function testTooLongKeyThrows(): void
    {
        $this->expectException(InvalidTranslationKeyException::class);
        TranslationKey::of(str_repeat('a', 257));
    }

    public function testTooDeepKeyThrows(): void
    {
        $this->expectException(InvalidTranslationKeyException::class);
        TranslationKey::of(implode('.', array_fill(0, 11, 'a')));
    }

    public function testEquality(): void
    {
        $a = TranslationKey::of('hello', 'messages');
        $b = TranslationKey::of('hello', 'messages');
        $c = TranslationKey::of('hello', 'emails');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function testToString(): void
    {
        $key = TranslationKey::of('app.title');

        self::assertSame('app.title', (string) $key);
    }

    public function testConsecutiveDotsAreFilteredOut(): void
    {
        $key = TranslationKey::of('a..b');

        self::assertSame(['a', 'b'], $key->segments);
        self::assertSame(2, $key->depth());
    }
}
