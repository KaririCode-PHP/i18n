<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\LocaleNegotiatorImpl;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LocaleNegotiatorImplTest extends TestCase
{
    private LocaleNegotiatorImpl $negotiator;
    private Locale $default;

    protected function setUp(): void
    {
        $this->default    = Locale::of('en');
        $this->negotiator = new LocaleNegotiatorImpl($this->default);
    }

    // ── negotiate() ──────────────────────────────────────────────────────

    #[Test]
    public function exactMatch(): void
    {
        $supported = [Locale::of('en'), Locale::of('pt-BR')];
        $preferred = [Locale::of('pt-BR')];

        $result = $this->negotiator->negotiate($preferred, $supported);

        self::assertSame('pt-BR', $result->tag);
    }

    #[Test]
    public function subtagPruning(): void
    {
        // Client wants pt-BR, we only support pt
        $supported = [Locale::of('en'), Locale::of('pt')];
        $preferred = [Locale::of('pt-BR')];

        $result = $this->negotiator->negotiate($preferred, $supported);

        self::assertSame('pt', $result->tag);
    }

    #[Test]
    public function fallsBackToDefault(): void
    {
        $supported = [Locale::of('en'), Locale::of('fr')];
        $preferred = [Locale::of('de')];

        $result = $this->negotiator->negotiate($preferred, $supported);

        self::assertSame('en', $result->tag);
    }

    #[Test]
    public function higherQualityPreferredFirst(): void
    {
        // Client: pt-BR;q=0.9, en;q=1.0 → en should win
        $supported = [Locale::of('en'), Locale::of('pt-BR')];
        $preferred = [Locale::of('en'), Locale::of('pt-BR')]; // already sorted

        $result = $this->negotiator->negotiate($preferred, $supported);

        self::assertSame('en', $result->tag);
    }

    // ── parseHeader() ────────────────────────────────────────────────────

    #[Test]
    public function parseFullAcceptLanguageHeader(): void
    {
        $locales = $this->negotiator->parseHeader('pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7');

        self::assertCount(4, $locales);
        self::assertSame('pt-BR', $locales[0]->tag);
        self::assertSame('pt', $locales[1]->tag);
        self::assertSame('en-US', $locales[2]->tag);
        self::assertSame('en', $locales[3]->tag);
    }

    #[Test]
    public function parseHeaderSkipsWildcard(): void
    {
        $locales = $this->negotiator->parseHeader('en,*;q=0.5');

        self::assertCount(1, $locales);
        self::assertSame('en', $locales[0]->tag);
    }

    #[Test]
    public function parseEmptyHeaderReturnsEmpty(): void
    {
        self::assertSame([], $this->negotiator->parseHeader(''));
        self::assertSame([], $this->negotiator->parseHeader('*'));
    }

    #[Test]
    public function parseMalformedTagsSkipped(): void
    {
        $locales = $this->negotiator->parseHeader('en,INVALID_!!,pt-BR');

        $tags = array_map(static fn(Locale $l): string => $l->tag, $locales);

        self::assertContains('en', $tags);
        self::assertContains('pt-BR', $tags);
        self::assertNotContains('INVALID_!!', $tags);
    }
}
