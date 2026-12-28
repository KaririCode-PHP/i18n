<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Provider;

use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Exception\TranslationNotFoundException;
use KaririCode\I18n\Provider\I18nServiceProvider;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class I18nServiceProviderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/kariricode_i18n_provider_' . uniqid();
        mkdir($this->dir);
        file_put_contents($this->dir . '/en.php', "<?php return ['welcome' => 'Welcome, {name}!', 'bye' => 'Bye'];");
        file_put_contents($this->dir . '/pt.php', "<?php return ['welcome' => 'Bem-vinda, {name}!'];");
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter((array) glob($this->dir . '/*'), is_string(...)));
        rmdir($this->dir);
    }

    #[Group('fail-closed')]
    #[Test]
    public function aCatalogInAnUnsupportedFormatFailsAtBootstrap(): void
    {
        $this->expectException(LoaderException::class);

        I18nServiceProvider::create([
            'default_locale' => 'en',
            'translation_paths' => ['en' => ['messages' => $this->dir . '/en.yaml']],
        ]);
    }

    #[Test]
    public function translatesFromPosixStylePathKeys(): void
    {
        // Regression: "pt_BR" path keys were never found (lookup uses "pt-BR").
        $translator = $this->provider()->translator()->withLocale(Locale::of('pt-BR'));

        self::assertSame('Bem-vinda, Ana!', $translator->trans('welcome', ['name' => 'Ana']));
        self::assertSame('Bye', $translator->trans('bye'), 'falls back to the default locale');
    }

    /**
     * "en" is supported, so its regions are too. A long-running worker keeps
     * one catalog for all of them.
     */
    #[Group('fail-closed')]
    #[Test]
    public function theRegionsOfASupportedLanguageKeepOneCatalog(): void
    {
        $cache = new InMemoryCatalogCache();
        $translator = $this->provider(cache: $cache)->translator();

        foreach (['en-GB', 'en-US', 'en-AU', 'en-CA', 'en-IE', 'en-IN', 'en-NZ', 'en-ZA'] as $tag) {
            self::assertSame('Bye', $translator->withLocale(Locale::of($tag))->trans('bye'));
        }

        self::assertSame(1, $cache->count());
    }

    /**
     * Portugal says "0 itens" and Brazil "0 item" (CLDR 46), also when both
     * read the same file.
     */
    #[Test]
    public function aVariantWithoutFilesOfItsOwnKeepsItsPluralRule(): void
    {
        file_put_contents($this->dir . '/pt.php', "<?php return ['items' => '{n, plural, one {# item} other {# itens}}'];");
        $translator = $this->provider([
            'supported_locales' => ['en', 'pt'],
            'translation_paths' => ['pt' => ['messages' => $this->dir . '/pt.php']],
        ])->translator();

        self::assertSame('0 itens', $translator->withLocale(Locale::of('pt-PT'))->trans('items', ['n' => 0]));
        self::assertSame('0 item', $translator->withLocale(Locale::of('pt-BR'))->trans('items', ['n' => 0]));
        self::assertSame('0 itens', $translator->withLocale(Locale::of('pt-PT'))->trans('items', ['n' => 0]));
    }

    #[Test]
    public function fallbackModeFromConfiguration(): void
    {
        $this->expectException(TranslationNotFoundException::class);
        $this->provider(['fallback_mode' => 'ThrowException'])->translator()->trans('missing');
    }

    #[Test]
    public function cookieOutsideTheSupportedSetIsIgnored(): void
    {
        $chain = $this->provider()->detectorChain();

        self::assertSame('en', $chain->detect(['cookies' => ['locale' => 'xx']])?->tag);
        self::assertSame('pt-BR', $chain->detect(['cookies' => ['locale' => 'pt-BR']])?->tag);
    }

    /**
     * Regression (4.0.1): the analyzer saw only the catalogs a translation
     * had already loaded, so a fresh audit reported every key missing.
     */
    #[Test]
    public function coverageAnalyzerLoadsTheCatalogsItAudits(): void
    {
        $report = $this->provider()->coverageAnalyzer()->analyze(Locale::of('pt-BR'), Locale::of('en'), 'messages');

        self::assertSame(['bye'], $report->missingKeys);
        self::assertSame(2, $report->totalReferenceKeys);
    }

    #[Test]
    public function coverageAnalyzerSeesLoadedCatalogs(): void
    {
        $provider = $this->provider();
        $provider->translator()->trans('welcome');
        $provider->translator()->withLocale(Locale::of('pt-BR'))->trans('welcome');

        $report = $provider->coverageAnalyzer()->analyze(Locale::of('pt-BR'), Locale::of('en'), 'messages');

        self::assertSame(['bye'], $report->missingKeys);
    }

    #[Test]
    public function forTestingNeedsNoFiles(): void
    {
        self::assertSame('any.key', I18nServiceProvider::forTesting(Locale::of('en'))->translator()->trans('any.key'));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function provider(array $overrides = [], ?InMemoryCatalogCache $cache = null): I18nServiceProvider
    {
        return I18nServiceProvider::create($overrides + [
            'default_locale' => 'en',
            'supported_locales' => ['en', 'pt-BR'],
            'translation_paths' => [
                'en' => ['messages' => $this->dir . '/en.php'],
                'pt_BR' => ['messages' => $this->dir . '/pt.php'],
            ],
        ], $cache);
    }
}
