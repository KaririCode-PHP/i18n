<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class FallbackChainTest extends TestCase
{
    private Locale $defaultLocale;
    private FallbackChain $chain;

    protected function setUp(): void
    {
        $this->defaultLocale = Locale::of('en');
        $this->chain = new FallbackChain($this->defaultLocale);
    }

    public function testRegionLocaleProducesLanguageOnlyThenDefault(): void
    {
        $ptBr = Locale::of('pt-BR');
        $fallbacks = $this->chain->fallbacksFor($ptBr);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['pt', 'en'], $tags);
    }

    public function testLanguageOnlyLocaleProducesDefaultOnly(): void
    {
        $pt = Locale::of('pt');
        $fallbacks = $this->chain->fallbacksFor($pt);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['en'], $tags);
    }

    public function testDefaultLocaleProducesEmptyChain(): void
    {
        self::assertSame([], $this->chain->fallbacksFor($this->defaultLocale));
    }

    public function testCustomChainOverridesDefault(): void
    {
        $this->chain->addCustomChain('zh-Hant-TW', [
            Locale::of('zh-Hant'),
            Locale::of('zh'),
            Locale::of('en'),
        ]);

        $zhTw = Locale::of('zh-Hant-TW');
        $fallbacks = $this->chain->fallbacksFor($zhTw);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['zh-Hant', 'zh', 'en'], $tags);
    }

    public function testScriptLocaleIncludesLanguageOnly(): void
    {
        $zhHant = Locale::of('zh-Hant');
        $fallbacks = $this->chain->fallbacksFor($zhHant);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['zh', 'en'], $tags);
    }

    public function testLanguageOnlyMatchingDefaultProducesEmptyChain(): void
    {
        $en = Locale::of('en');
        self::assertSame([], $this->chain->fallbacksFor($en));
    }

    public function testRegionVariantOfDefaultProducesLanguageOnlyOnly(): void
    {
        $enUS = Locale::of('en-US');
        $fallbacks = $this->chain->fallbacksFor($enUS);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        // en-US → en (which IS the default, so not duplicated)
        self::assertSame(['en'], $tags);
    }

    public function testFluentBuilder(): void
    {
        $result = $this->chain
            ->addCustomChain('nb', [Locale::of('no'), Locale::of('en')])
            ->addCustomChain('nn', [Locale::of('no'), Locale::of('en')]);

        self::assertSame($this->chain, $result);
    }
}
