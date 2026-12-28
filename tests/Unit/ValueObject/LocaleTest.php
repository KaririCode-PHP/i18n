<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\ValueObject;

use KaririCode\I18n\Enum\TextDirection;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LocaleTest extends TestCase
{
    // ── Construction ─────────────────────────────────────────────────────

    #[Test]
    public function createFromBcp47Tag(): void
    {
        $locale = Locale::of('en-US');

        self::assertSame('en-US', $locale->tag);
        self::assertSame('en', $locale->language);
        self::assertSame('US', $locale->region);
        self::assertNull($locale->script);
    }

    #[Test]
    public function createFromPosixNotation(): void
    {
        $locale = Locale::of('pt_BR');

        self::assertSame('pt-BR', $locale->tag);
        self::assertSame('pt', $locale->language);
        self::assertSame('BR', $locale->region);
    }

    #[Test]
    public function createLanguageOnly(): void
    {
        $locale = Locale::of('fr');

        self::assertSame('fr', $locale->tag);
        self::assertSame('fr', $locale->language);
        self::assertNull($locale->region);
        self::assertNull($locale->script);
    }

    #[Test]
    public function createWithScript(): void
    {
        $locale = Locale::of('zh-Hant-TW');

        self::assertSame('zh-Hant-TW', $locale->tag);
        self::assertSame('zh', $locale->language);
        self::assertSame('Hant', $locale->script);
        self::assertSame('TW', $locale->region);
    }

    #[Test]
    public function canonicalCasing(): void
    {
        $locale = Locale::of('PT-br');

        self::assertSame('pt-BR', $locale->tag);
    }

    #[Group('fail-closed')]
    #[Test]
    public function malformedTagThrows(): void
    {
        $this->expectException(InvalidLocaleException::class);

        Locale::of('not a locale!!!');
    }

    #[Group('fail-closed')]
    #[Test]
    public function emptyTagThrows(): void
    {
        $this->expectException(InvalidLocaleException::class);

        Locale::of('');
    }

    // ── RTL ──────────────────────────────────────────────────────────────

    #[Test]
    public function rtlDetectionForArabic(): void
    {
        self::assertTrue(Locale::of('ar')->isRtl());
        self::assertSame(TextDirection::Rtl, Locale::of('ar')->textDirection());
        self::assertSame('rtl', Locale::of('ar')->textDirection()->htmlAttribute());
    }

    #[Test]
    public function rtlDetectionForHebrew(): void
    {
        self::assertTrue(Locale::of('he')->isRtl());
    }

    #[Test]
    public function ltrForEnglish(): void
    {
        self::assertFalse(Locale::of('en-US')->isRtl());
        self::assertSame('ltr', Locale::of('en')->textDirection()->htmlAttribute());
    }

    // ── Conversion ───────────────────────────────────────────────────────

    #[Test]
    public function toPosix(): void
    {
        self::assertSame('pt_BR', Locale::of('pt-BR')->toPosix());
        self::assertSame('en_US', Locale::of('en-US')->toPosix());
        self::assertSame('fr', Locale::of('fr')->toPosix());
    }

    #[Test]
    public function languageOnly(): void
    {
        $locale = Locale::of('pt-BR')->languageOnly();

        self::assertSame('pt', $locale->tag);
        self::assertNull($locale->region);
    }

    // ── Comparison ───────────────────────────────────────────────────────

    #[Test]
    public function equality(): void
    {
        self::assertTrue(Locale::of('en-US')->equals(Locale::of('en-US')));
        self::assertFalse(Locale::of('en-US')->equals(Locale::of('en-GB')));
    }

    #[Test]
    public function isVariantOf(): void
    {
        self::assertTrue(Locale::of('pt-BR')->isVariantOf(Locale::of('pt')));
        self::assertFalse(Locale::of('pt')->isVariantOf(Locale::of('pt')));
        self::assertFalse(Locale::of('en-US')->isVariantOf(Locale::of('pt')));
    }

    #[Test]
    public function castsToItsTag(): void
    {
        self::assertSame('pt-BR', (string) Locale::of('pt-BR'));
    }

    // ── Accept-Language ──────────────────────────────────────────────────

    #[Test]
    public function fromAcceptEntryStripsQualityFactor(): void
    {
        $locale = Locale::fromAcceptEntry('pt-BR;q=0.9');

        self::assertSame('pt-BR', $locale->tag);
    }

    #[Test]
    public function fromAcceptEntryWithoutQualityFactor(): void
    {
        $locale = Locale::fromAcceptEntry('en-US');

        self::assertSame('en-US', $locale->tag);
    }

    #[Test]
    public function textDirectionFollowsScriptThenLanguage(): void
    {
        foreach (['ar', 'he', 'fa', 'ur', 'ckb', 'ug', 'pa-Arab', 'ff-Adlm'] as $rtl) {
            self::assertTrue(Locale::of($rtl)->isRtl(), $rtl);
        }

        // Hausa and Kurmanji Kurdish are Latin-script; a script subtag overrides the language
        foreach (['en', 'pt-BR', 'ha', 'ku', 'ks-Deva', 'sd-Deva', 'ug-Cyrl'] as $ltr) {
            self::assertFalse(Locale::of($ltr)->isRtl(), $ltr);
        }
    }
}
