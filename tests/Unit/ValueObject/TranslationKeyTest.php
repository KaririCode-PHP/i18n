<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\ValueObject;

use KaririCode\I18n\Exception\InvalidTranslationKeyException;
use KaririCode\I18n\ValueObject\TranslationKey;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TranslationKeyTest extends TestCase
{
    #[Test]
    public function simpleKey(): void
    {
        $key = TranslationKey::of('hello');

        self::assertSame('hello', $key->raw);
        self::assertSame('messages', $key->domain);
        self::assertSame(['hello'], $key->segments);
        self::assertSame(1, $key->depth());
    }

    #[Test]
    public function dotNotationKey(): void
    {
        $key = TranslationKey::of('errors.validation.required');

        self::assertSame(['errors', 'validation', 'required'], $key->segments);
        self::assertSame(3, $key->depth());
    }

    #[Test]
    public function customDomain(): void
    {
        $key = TranslationKey::of('welcome.subject', 'emails');

        self::assertSame('emails', $key->domain);
        self::assertSame('emails:welcome.subject', $key->cacheKey());
    }

    #[Group('fail-closed')]
    #[Test]
    public function emptyKeyThrows(): void
    {
        $this->expectException(InvalidTranslationKeyException::class);
        TranslationKey::of('');
    }

    #[Group('fail-closed')]
    #[Test]
    public function tooLongKeyThrows(): void
    {
        $this->expectException(InvalidTranslationKeyException::class);
        TranslationKey::of(str_repeat('a', 257));
    }

    #[Group('fail-closed')]
    #[Test]
    public function tooDeepKeyThrows(): void
    {
        $this->expectException(InvalidTranslationKeyException::class);
        TranslationKey::of(implode('.', array_fill(0, 11, 'a')));
    }

    #[Test]
    public function equality(): void
    {
        $a = TranslationKey::of('hello', 'messages');
        $b = TranslationKey::of('hello', 'messages');
        $c = TranslationKey::of('hello', 'emails');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function castsToItsDottedKey(): void
    {
        $key = TranslationKey::of('app.title');

        self::assertSame('app.title', (string) $key);
    }

    #[Test]
    public function consecutiveDotsAreFilteredOut(): void
    {
        $key = TranslationKey::of('a..b');

        self::assertSame(['a', 'b'], $key->segments);
        self::assertSame(2, $key->depth());
    }
}
