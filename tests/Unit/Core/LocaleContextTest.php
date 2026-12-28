<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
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

    #[Test]
    public function currentReturnsActiveLocale(): void
    {
        self::assertTrue($this->en->equals($this->context->current));
    }

    #[Test]
    public function defaultReturnsConfiguredDefault(): void
    {
        self::assertTrue($this->en->equals($this->context->default));
    }

    #[Test]
    public function supportedReturnsAllLocales(): void
    {
        $supported = $this->context->supported;
        $tags = array_map(static fn(Locale $l): string => $l->tag, $supported);

        self::assertCount(3, $supported);
        self::assertContains('en', $tags);
        self::assertContains('pt-BR', $tags);
        self::assertContains('fr', $tags);
    }

    #[Test]
    public function isSupportedExactMatch(): void
    {
        self::assertTrue($this->context->isSupported(Locale::of('pt-BR')));
    }

    #[Test]
    public function isSupportedLanguageFallback(): void
    {
        // "en" matches because "en" is in the list
        self::assertTrue($this->context->isSupported(Locale::of('en-US')));
    }

    #[Test]
    public function isSupportedReturnsFalseForUnknown(): void
    {
        self::assertFalse($this->context->isSupported(Locale::of('de')));
    }

    #[Test]
    public function withLocaleReturnsNewInstance(): void
    {
        $newContext = $this->context->withLocale($this->ptBr);

        self::assertNotSame($this->context, $newContext);
        self::assertTrue($this->ptBr->equals($newContext->current));
        self::assertTrue($this->en->equals($this->context->current));
    }

    #[Group('fail-closed')]
    #[Test]
    public function withLocaleThrowsForUnsupported(): void
    {
        $this->expectException(InvalidLocaleException::class);
        $this->context->withLocale(Locale::of('de'));
    }

    #[Group('fail-closed')]
    #[Test]
    public function withLocaleThrowsWhenNeitherRegionNorLanguageSupported(): void
    {
        // pt-PT is not supported, and "pt" (language-only) is also not in the
        // supported set (which has pt-BR, not pt). Degradation is impossible.
        $this->expectException(InvalidLocaleException::class);
        $this->context->withLocale(Locale::of('pt-PT'));
    }

    #[Group('fail-closed')]
    #[Test]
    public function constructorThrowsWhenDefaultNotInSupported(): void
    {
        $this->expectException(InvalidLocaleException::class);

        new LocaleContext(
            Locale::of('de'),
            [$this->en, $this->ptBr],
            $this->en,
        );
    }

    #[Test]
    public function singleFactory(): void
    {
        $single = LocaleContext::single($this->en);

        self::assertTrue($this->en->equals($single->current));
        self::assertTrue($this->en->equals($single->default));
        self::assertCount(1, $single->supported);
    }

    #[Test]
    public function regionalVariantOfASupportedLanguageIsKept(): void
    {
        $context = new LocaleContext(Locale::of('en'), [Locale::of('en'), Locale::of('pt')], Locale::of('en'));

        self::assertSame('pt-PT', $context->withLocale(Locale::of('pt-PT'))->current->tag);
    }

    #[Group('fail-closed')]
    #[Test]
    public function constructorRejectsAnUnsupportedCurrentLocale(): void
    {
        $this->expectException(InvalidLocaleException::class);
        new LocaleContext(Locale::of('en'), [Locale::of('en')], Locale::of('de'));
    }
}
