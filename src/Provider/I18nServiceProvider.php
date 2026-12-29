<?php

declare(strict_types=1);

namespace KaririCode\I18n\Provider;

use KaririCode\I18n\Exception\UnsupportedLocaleException;
use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\Cache\NullCatalogCache;
use KaririCode\I18n\Configuration\I18nConfiguration;
use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\CoverageAnalyzer;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Core\LocaleNegotiator;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Core\Detector\CookieDetector;
use KaririCode\I18n\Core\Detector\DefaultDetector;
use KaririCode\I18n\Core\Detector\DetectorChain;
use KaririCode\I18n\Core\Detector\HeaderDetector;
use KaririCode\I18n\Core\Detector\UrlDetector;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\Core\Formatter\ChainFormatter;
use KaririCode\I18n\Core\Loader\ChainLoader;
use KaririCode\I18n\ValueObject\Locale;

// ── Provider: I18nServiceProvider ────────────────────────────────────
// Wires the full I18n object graph from a validated I18nConfiguration.
// Works with KaririCode\DependencyInjection or any PSR-11 container.
// ─────────────────────────────────────────────────────────────────────

/**
 * The composition root of the package: builds the resolver, the
 * translator, the locale context and the detector chain from one validated
 * configuration, and exposes them to a container.
 *
 * Preconditions: catalog paths exist and use a supported format; an
 * unsupported one fails here (LoaderNotFoundException, 9114).
 *
 * Thread-safety: holds the graph it built; share it read-only.
 *
 * Side effects: registers the catalog paths; no catalog is read until a
 * translation needs it.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 *
 * $provider = I18nServiceProvider::create([
 *     'default_locale' => 'en',
 *     'supported_locales' => ['en', 'pt-BR'],
 * ]);
 * $locale = $provider->detectorChain()->detect(['path' => '/pt-BR/home']);
 *
 * assert($locale?->tag === 'pt-BR');
 * assert($provider->translator()->trans('Hi, {name}', ['name' => 'Ana']) === 'Hi, Ana');
 * ```
 *
 * References: ADR-I18N-005; Spec V4.3.3 §5. ARFA 1.3 P4: no container
 * required.
 *
 * @see https://www.php-fig.org/psr/psr-11/
 *
 * @api
 */
final class I18nServiceProvider
{
    private function __construct(
        private readonly LocaleContext $localeContext,
        private readonly MessageResolver $resolver,
        private readonly MessageTranslator $translator,
        private readonly DetectorChain $detectorChain,
    ) {}

    // ── Factories ────────────────────────────────────────────────────────

    /**
     * @param array<string, mixed> $config options documented in config/i18n.php
     *
     * @throws ConfigurationException on an unknown option or a malformed value
     * @throws InvalidLocaleException on a malformed or unsupported locale
     */
    public static function create(array $config, ?CatalogCache $cache = null): self
    {
        return self::fromConfiguration(I18nConfiguration::fromConfig($config), $cache);
    }

    /**
     * @throws UnsupportedLocaleException when the default locale is not supported
     */
    public static function fromConfiguration(I18nConfiguration $configuration, ?CatalogCache $cache = null): self
    {
        $default = $configuration->defaultLocale;
        $supported = $configuration->supportedLocales;

        $fallback = new FallbackChain($default);
        foreach ($configuration->customFallbacks as $tag => $chain) {
            $fallback->addCustomChain($tag, $chain);
        }

        $resolver = new MessageResolver(
            loader: ChainLoader::withDefaults(),
            cache: $cache ?? new InMemoryCatalogCache(),
            fallbackStrategy: $fallback,
            fallbackMode: $configuration->fallbackMode,
            eventListeners: $configuration->eventListeners,
        );

        foreach ($configuration->translationPaths as $tag => $domains) {
            foreach ($domains as $domain => $path) {
                $resolver->addPath(locale: $tag, domain: $domain, path: $path);
            }
        }

        $localeContext = new LocaleContext(default: $default, supported: $supported, current: $default);
        $translator = new MessageTranslator(
            resolver: $resolver,
            formatter: ChainFormatter::create(),
            localeContext: $localeContext,
            defaultDomain: $configuration->defaultDomain,
        );

        $detectorChain = (new DetectorChain())
            ->add(new UrlDetector(array_map(static fn(Locale $l): string => $l->tag, $supported), $configuration->queryParam))
            ->add(new HeaderDetector(new LocaleNegotiator($default), $supported))
            ->add(new CookieDetector($configuration->cookieName, $supported))
            ->add(new DefaultDetector($default));

        return new self(localeContext: $localeContext, resolver: $resolver, translator: $translator, detectorChain: $detectorChain);
    }

    /**
     * Minimal provider for tests — single locale, no catalog cache.
     */
    public static function forTesting(Locale $locale): self
    {
        return self::fromConfiguration(
            I18nConfiguration::fromConfig(['default_locale' => $locale->tag]),
            new NullCatalogCache(),
        );
    }

    // ── Services ─────────────────────────────────────────────────────────

    public function translator(): MessageTranslator
    {
        return $this->translator;
    }

    public function localeContext(): LocaleContext
    {
        return $this->localeContext;
    }

    public function detectorChain(): DetectorChain
    {
        return $this->detectorChain;
    }

    /**
     * Coverage analyzer over the resolver's catalog registry.
     *
     * Catalogs must be loaded (translation paths or addCatalog()) before
     * analyze(); catalogs never loaded count as empty.
     */
    public function coverageAnalyzer(): CoverageAnalyzer
    {
        $resolver = $this->resolver;

        return new CoverageAnalyzer(
            $this->localeContext->supported,
            static fn(Locale $locale, string $domain): ?MessageCatalog => $resolver->catalog($locale, $domain),
        );
    }
}
