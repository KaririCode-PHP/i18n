<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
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

    #[Test]
    public function regionLocaleProducesLanguageOnlyThenDefault(): void
    {
        $ptBr = Locale::of('pt-BR');
        $fallbacks = $this->chain->fallbacksFor($ptBr);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['pt', 'en'], $tags);
    }

    #[Test]
    public function languageOnlyLocaleProducesDefaultOnly(): void
    {
        $pt = Locale::of('pt');
        $fallbacks = $this->chain->fallbacksFor($pt);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['en'], $tags);
    }

    #[Test]
    public function defaultLocaleProducesEmptyChain(): void
    {
        self::assertSame([], $this->chain->fallbacksFor($this->defaultLocale));
    }

    #[Test]
    public function customChainOverridesDefault(): void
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

    #[Test]
    public function scriptLocaleIncludesLanguageOnly(): void
    {
        $zhHant = Locale::of('zh-Hant');
        $fallbacks = $this->chain->fallbacksFor($zhHant);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        self::assertSame(['zh', 'en'], $tags);
    }

    #[Test]
    public function languageOnlyMatchingDefaultProducesEmptyChain(): void
    {
        $en = Locale::of('en');
        self::assertSame([], $this->chain->fallbacksFor($en));
    }

    #[Test]
    public function regionVariantOfDefaultProducesLanguageOnlyOnly(): void
    {
        $enUS = Locale::of('en-US');
        $fallbacks = $this->chain->fallbacksFor($enUS);

        $tags = array_map(static fn(Locale $l): string => $l->tag, $fallbacks);

        // en-US → en (which IS the default, so not duplicated)
        self::assertSame(['en'], $tags);
    }

    #[Test]
    public function fluentBuilder(): void
    {
        $result = $this->chain
            ->addCustomChain('nb', [Locale::of('no'), Locale::of('en')])
            ->addCustomChain('nn', [Locale::of('no'), Locale::of('en')]);

        self::assertSame($this->chain, $result);
    }
}
