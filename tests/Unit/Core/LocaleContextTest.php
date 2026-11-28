<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class LocaleContextTest extends TestCase
{
    private Locale $en;
    private Locale $ptBr;
    private Locale $fr;
    private LocaleContext $context;

    protected function setUp(): void
    {
        $this->en   = Locale::of('en');
        $this->ptBr = Locale::of('pt-BR');
        $this->fr   = Locale::of('fr');

        $this->context = new LocaleContext(
            $this->en,
            [$this->en, $this->ptBr, $this->fr],
            $this->en,
        );
    }

    public function testCurrentReturnsActiveLocale(): void
    {
        self::assertTrue($this->en->equals($this->context->current));
    }

    public function testDefaultReturnsConfiguredDefault(): void
    {
        self::assertTrue($this->en->equals($this->context->default));
    }

    public function testSupportedReturnsAllLocales(): void
    {
        $supported = $this->context->supported;
        $tags = array_map(static fn(Locale $l): string => $l->tag, $supported);

        self::assertCount(3, $supported);
        self::assertContains('en', $tags);
        self::assertContains('pt-BR', $tags);
        self::assertContains('fr', $tags);
    }

    public function testIsSupportedExactMatch(): void
    {
        self::assertTrue($this->context->isSupported(Locale::of('pt-BR')));
    }

    public function testIsSupportedLanguageFallback(): void
    {
        // "en" matches because "en" is in the list
        self::assertTrue($this->context->isSupported(Locale::of('en-US')));
    }

    public function testIsSupportedReturnsFalseForUnknown(): void
    {
        self::assertFalse($this->context->isSupported(Locale::of('de')));
    }

    public function testWithLocaleReturnsNewInstance(): void
    {
        $newContext = $this->context->withLocale($this->ptBr);

        self::assertNotSame($this->context, $newContext);
        self::assertTrue($this->ptBr->equals($newContext->current));
        self::assertTrue($this->en->equals($this->context->current));
    }

    public function testWithLocaleThrowsForUnsupported(): void
    {
        $this->expectException(InvalidLocaleException::class);
        $this->context->withLocale(Locale::of('de'));
    }

    public function testWithLocaleThrowsWhenNeitherRegionNorLanguageSupported(): void
    {
        // pt-PT is not supported, and "pt" (language-only) is also not in the
        // supported set (which has pt-BR, not pt). Degradation is impossible.
        $this->expectException(InvalidLocaleException::class);
        $this->context->withLocale(Locale::of('pt-PT'));
    }

    public function testConstructorThrowsWhenDefaultNotInSupported(): void
    {
        $this->expectException(InvalidLocaleException::class);

        new LocaleContext(
            Locale::of('de'),
            [$this->en, $this->ptBr],
            $this->en,
        );
    }

    public function testSingleFactory(): void
    {
        $single = LocaleContext::single($this->en);

        self::assertTrue($this->en->equals($single->current));
        self::assertTrue($this->en->equals($single->default));
        self::assertCount(1, $single->supported);
    }

    public function testRegionalVariantOfASupportedLanguageIsKept(): void
    {
        $context = new LocaleContext(Locale::of('en'), [Locale::of('en'), Locale::of('pt')], Locale::of('en'));

        self::assertSame('pt-PT', $context->withLocale(Locale::of('pt-PT'))->current->tag);
    }

    public function testConstructorRejectsAnUnsupportedCurrentLocale(): void
    {
        $this->expectException(InvalidLocaleException::class);
        new LocaleContext(Locale::of('en'), [Locale::of('en')], Locale::of('de'));
    }
}
