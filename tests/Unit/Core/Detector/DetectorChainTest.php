<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Detector;

use KaririCode\I18n\Core\LocaleNegotiatorImpl;
use KaririCode\I18n\Core\Detector\CookieDetector;
use KaririCode\I18n\Core\Detector\DefaultDetector;
use KaririCode\I18n\Core\Detector\DetectorChain;
use KaririCode\I18n\Core\Detector\HeaderDetector;
use KaririCode\I18n\Core\Detector\UrlDetector;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DetectorChainTest extends TestCase
{
    private Locale $defaultLocale;
    /** @var list<Locale> */
    private array $supported;
    private DetectorChain $chain;

    protected function setUp(): void
    {
        $this->defaultLocale = Locale::of('en');
        $this->supported     = [Locale::of('en'), Locale::of('pt-BR'), Locale::of('fr')];

        $negotiator = new LocaleNegotiatorImpl($this->defaultLocale);

        $this->chain = (new DetectorChain())
            ->add(new UrlDetector(['en', 'pt-BR', 'fr']))
            ->add(new HeaderDetector($negotiator, $this->supported))
            ->add(new CookieDetector('locale'))
            ->add(new DefaultDetector($this->defaultLocale));
    }

    #[Test]
    public function urlDetectionTakesPriority(): void
    {
        $context = [
            'path'           => '/pt-BR/dashboard',
            'accept_language' => 'fr',
            'cookies'        => ['locale' => 'en'],
        ];

        $locale = $this->chain->detect($context);

        self::assertNotNull($locale);
        self::assertSame('pt-BR', $locale->tag);
    }

    #[Test]
    public function headerDetectionMatchesViaSubtagPruning(): void
    {
        // Client requests pt-BR; app supports only language-level "pt".
        // The negotiator prunes pt-BR → pt; HeaderDetector must accept it.
        $negotiator = new LocaleNegotiatorImpl(Locale::of('en'));
        $chain = (new DetectorChain())
            ->add(new HeaderDetector($negotiator, [Locale::of('en'), Locale::of('pt')]))
            ->add(new DefaultDetector(Locale::of('en')));

        $locale = $chain->detect(['accept_language' => 'pt-BR,pt;q=0.9']);

        self::assertNotNull($locale);
        self::assertSame('pt', $locale->tag);
    }

    #[Test]
    public function headerFallsThroughWhenLanguageUnavailable(): void
    {
        // Client requests only zh; app has no Chinese → header has no opinion,
        // chain continues to the cookie detector.
        $negotiator = new LocaleNegotiatorImpl(Locale::of('en'));
        $chain = (new DetectorChain())
            ->add(new HeaderDetector($negotiator, [Locale::of('en'), Locale::of('pt-BR')]))
            ->add(new CookieDetector('locale'))
            ->add(new DefaultDetector(Locale::of('en')));

        $locale = $chain->detect([
            'accept_language' => 'zh',
            'cookies'         => ['locale' => 'pt-BR'],
        ]);

        self::assertNotNull($locale);
        self::assertSame('pt-BR', $locale->tag);
    }

    #[Test]
    public function headerDetectionWhenNoUrl(): void
    {
        $context = [
            'path'            => '/dashboard',
            'accept_language' => 'fr,en;q=0.9',
        ];

        $locale = $this->chain->detect($context);

        self::assertNotNull($locale);
        self::assertSame('fr', $locale->tag);
    }

    #[Test]
    public function cookieDetectionWhenNoUrlOrHeader(): void
    {
        $context = [
            'path'    => '/dashboard',
            'cookies' => ['locale' => 'pt-BR'],
        ];

        $locale = $this->chain->detect($context);

        self::assertNotNull($locale);
        self::assertSame('pt-BR', $locale->tag);
    }

    #[Test]
    public function defaultFallsToApplicationDefault(): void
    {
        $locale = $this->chain->detect([]);

        self::assertNotNull($locale);
        self::assertSame('en', $locale->tag);
    }

    #[Test]
    public function priorityOrdering(): void
    {
        $chain = new DetectorChain();
        $chain->add(new DefaultDetector(Locale::of('en')));
        $chain->add(new UrlDetector(['pt-BR']));

        // UrlDetector priority=10, DefaultDetector priority=90
        // UrlDetector should still run first
        $locale = $chain->detect(['path' => '/pt-BR/page']);
        self::assertSame('pt-BR', $locale?->tag);
    }

    #[Test]
    public function countsItsFourDetectors(): void
    {
        self::assertSame(4, $this->chain->count());
    }

    #[Test]
    public function headerDetectionAcceptsPsr7HeaderMaps(): void
    {
        $detector = new HeaderDetector(new LocaleNegotiatorImpl(Locale::of('en')), [Locale::of('en'), Locale::of('pt-BR')]);

        $locale = $detector->detect(['headers' => ['ACCEPT-LANGUAGE' => ['fr;q=0.9', 'pt-BR']]]);

        self::assertSame('pt-BR', $locale?->tag);
    }

    #[Test]
    public function cookieOutsideTheSupportedSetHasNoOpinion(): void
    {
        $detector = new CookieDetector('locale', [Locale::of('en'), Locale::of('pt')]);

        self::assertNull($detector->detect(['cookies' => ['locale' => 'xx']]));
        self::assertSame('pt-PT', $detector->detect(['cookies' => ['locale' => 'pt-PT']])?->tag);
    }
}
