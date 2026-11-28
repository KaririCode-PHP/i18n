<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\ValueObject;

use KaririCode\I18n\Enum\TextDirection;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class LocaleTest extends TestCase
{
    // ── Construction ─────────────────────────────────────────────────────

    public function testCreateFromBcp47Tag(): void
    {
        $locale = Locale::of('en-US');

        self::assertSame('en-US', $locale->tag);
        self::assertSame('en', $locale->language);
        self::assertSame('US', $locale->region);
        self::assertNull($locale->script);
    }

    public function testCreateFromPosixNotation(): void
    {
        $locale = Locale::of('pt_BR');

        self::assertSame('pt-BR', $locale->tag);
        self::assertSame('pt', $locale->language);
        self::assertSame('BR', $locale->region);
    }

    public function testCreateLanguageOnly(): void
    {
        $locale = Locale::of('fr');

        self::assertSame('fr', $locale->tag);
        self::assertSame('fr', $locale->language);
        self::assertNull($locale->region);
        self::assertNull($locale->script);
    }

    public function testCreateWithScript(): void
    {
        $locale = Locale::of('zh-Hant-TW');

        self::assertSame('zh-Hant-TW', $locale->tag);
        self::assertSame('zh', $locale->language);
        self::assertSame('Hant', $locale->script);
        self::assertSame('TW', $locale->region);
    }

    public function testCanonicalCasing(): void
    {
        $locale = Locale::of('PT-br');

        self::assertSame('pt-BR', $locale->tag);
    }

    public function testMalformedTagThrows(): void
    {
        $this->expectException(InvalidLocaleException::class);

        Locale::of('not a locale!!!');
    }

    public function testEmptyTagThrows(): void
    {
        $this->expectException(InvalidLocaleException::class);

        Locale::of('');
    }

    // ── RTL ──────────────────────────────────────────────────────────────

    public function testRtlDetectionForArabic(): void
    {
        self::assertTrue(Locale::of('ar')->isRtl());
        self::assertSame(TextDirection::Rtl, Locale::of('ar')->textDirection());
        self::assertSame('rtl', Locale::of('ar')->textDirection()->htmlAttribute());
    }

    public function testRtlDetectionForHebrew(): void
    {
        self::assertTrue(Locale::of('he')->isRtl());
    }

    public function testLtrForEnglish(): void
    {
        self::assertFalse(Locale::of('en-US')->isRtl());
        self::assertSame('ltr', Locale::of('en')->textDirection()->htmlAttribute());
    }

    // ── Conversion ───────────────────────────────────────────────────────

    public function testToPosix(): void
    {
        self::assertSame('pt_BR', Locale::of('pt-BR')->toPosix());
        self::assertSame('en_US', Locale::of('en-US')->toPosix());
        self::assertSame('fr', Locale::of('fr')->toPosix());
    }

    public function testLanguageOnly(): void
    {
        $locale = Locale::of('pt-BR')->languageOnly();

        self::assertSame('pt', $locale->tag);
        self::assertNull($locale->region);
    }

    // ── Comparison ───────────────────────────────────────────────────────

    public function testEquality(): void
    {
        self::assertTrue(Locale::of('en-US')->equals(Locale::of('en-US')));
        self::assertFalse(Locale::of('en-US')->equals(Locale::of('en-GB')));
    }

    public function testIsVariantOf(): void
    {
        self::assertTrue(Locale::of('pt-BR')->isVariantOf(Locale::of('pt')));
        self::assertFalse(Locale::of('pt')->isVariantOf(Locale::of('pt')));
        self::assertFalse(Locale::of('en-US')->isVariantOf(Locale::of('pt')));
    }

    public function testToString(): void
    {
        self::assertSame('pt-BR', (string) Locale::of('pt-BR'));
    }

    // ── Accept-Language ──────────────────────────────────────────────────

    public function testFromAcceptEntryStripsQualityFactor(): void
    {
        $locale = Locale::fromAcceptEntry('pt-BR;q=0.9');

        self::assertSame('pt-BR', $locale->tag);
    }

    public function testFromAcceptEntryWithoutQualityFactor(): void
    {
        $locale = Locale::fromAcceptEntry('en-US');

        self::assertSame('en-US', $locale->tag);
    }

    public function testTextDirectionFollowsScriptThenLanguage(): void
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
