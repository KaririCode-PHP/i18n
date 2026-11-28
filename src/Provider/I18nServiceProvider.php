<?php

declare(strict_types=1);

namespace KaririCode\I18n\Provider;

use KaririCode\I18n\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Cache\NullCatalogCache;
use KaririCode\I18n\Configuration\I18nConfiguration;
use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Core\CoverageAnalyzerImpl;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Core\LocaleNegotiatorImpl;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Detector\CookieDetector;
use KaririCode\I18n\Detector\DefaultDetector;
use KaririCode\I18n\Detector\DetectorChain;
use KaririCode\I18n\Detector\HeaderDetector;
use KaririCode\I18n\Detector\UrlDetector;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\Formatter\ChainFormatter;
use KaririCode\I18n\Loader\ChainLoader;
use KaririCode\I18n\ValueObject\Locale;

// ── Provider: I18nServiceProvider ────────────────────────────────────
// Wires the full I18n object graph from a validated I18nConfiguration.
// Works with KaririCode\DependencyInjection or any PSR-11 container.
// ─────────────────────────────────────────────────────────────────────

/**
 * Composition root for the I18n component.
 *
 * ```php
 * $provider = I18nServiceProvider::create([
 *     'default_locale'    => 'en',
 *     'supported_locales' => ['en', 'pt-BR', 'es'],
 *     'translation_paths' => [
 *         'en'    => ['messages' => __DIR__ . '/lang/en/messages.php'],
 *         'pt-BR' => ['messages' => __DIR__ . '/lang/pt-BR/messages.php'],
 *     ],
 * ]);
 * $translator = $provider->translator();
 * ```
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
     * @throws InvalidLocaleException when the default locale is not supported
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
            ChainLoader::withDefaults(),
            $cache ?? new InMemoryCatalogCache(),
            $fallback,
            $configuration->fallbackMode,
            $configuration->eventListeners,
        );

        foreach ($configuration->translationPaths as $tag => $domains) {
            foreach ($domains as $domain => $path) {
                $resolver->addPath($tag, $domain, $path);
            }
        }

        $localeContext = new LocaleContext($default, $supported, $default);
        $translator = new MessageTranslator(
            $resolver,
            ChainFormatter::create(),
            $localeContext,
            $configuration->defaultDomain,
        );

        $detectorChain = (new DetectorChain())
            ->add(new UrlDetector(array_map(static fn(Locale $l): string => $l->tag, $supported), $configuration->queryParam))
            ->add(new HeaderDetector(new LocaleNegotiatorImpl($default), $supported))
            ->add(new CookieDetector($configuration->cookieName, $supported))
            ->add(new DefaultDetector($default));

        return new self($localeContext, $resolver, $translator, $detectorChain);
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
    public function coverageAnalyzer(): CoverageAnalyzerImpl
    {
        $resolver = $this->resolver;

        return new CoverageAnalyzerImpl(
            $this->localeContext->supported,
            static fn(Locale $locale, string $domain) => $resolver->findCatalog($locale, $domain),
        );
    }
}
