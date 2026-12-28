<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\LocaleNegotiator;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LocaleNegotiatorTest extends TestCase
{
    private LocaleNegotiator $negotiator;
    private Locale $default;

    protected function setUp(): void
    {
        $this->default    = Locale::of('en');
        $this->negotiator = new LocaleNegotiator($this->default);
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

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function weights(): iterable
    {
        yield 'zero: not acceptable' => ['fr;q=0, pt-BR;q=0.1', ['pt-BR']];
        yield 'zero with decimals' => ['fr;q=0.000', []];
        yield 'zero beside the wildcard' => ['fr;q=0, *', []];
        yield 'a language behind the wildcard' => ['*;q=0.5, fr;q=0.3', ['fr']];
        yield 'an upper-case name' => ['fr;Q=0.1, pt-BR;q=0.9', ['pt-BR', 'fr']];
        yield 'a parameter that only ends in q' => ['fr;xq=0.1, pt-BR;q=0.9', ['fr', 'pt-BR']];
        yield 'after another parameter' => ['fr;level=1;q=0.1, pt-BR;q=0.9', ['pt-BR', 'fr']];
        yield 'with spaces' => ['fr ; q = 0.1, pt-BR;q=0.9', ['pt-BR', 'fr']];
    }

    /**
     * RFC 9110 §12.4.2: parameter names have no case, and the weight 0 means
     * "not acceptable".
     *
     * @param list<string> $expected
     */
    #[DataProvider('weights')]
    #[Test]
    public function theWeightOrdersOrExcludesALanguage(string $header, array $expected): void
    {
        self::assertSame($expected, array_map(static fn(Locale $locale): string => $locale->tag, $this->negotiator->parseHeader($header)));
    }
}
