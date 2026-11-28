<?php

declare(strict_types=1);

namespace KaririCode\I18n\Configuration;

use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Configuration: I18nConfiguration ─────────────────────────────────
// Configuration is parsed and validated once, at startup.
// ─────────────────────────────────────────────────────────────────────

/**
 * The validated i18n configuration: default and supported locales,
 * catalog paths, custom fallback chains, fallback mode and listeners, as
 * config/i18n.php documents them.
 *
 * Every option is checked once, at bootstrap: an unknown key (a typo such as
 * "suported_locales") or a value of the wrong shape fails with a
 * ConfigurationException instead of surfacing later as a TypeError. Locale
 * tags in keys are canonicalised, so "pt_BR" and "pt-br" both address the
 * "pt-BR" catalog.
 *
 * Preconditions: built through fromConfig() from a plain array.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $configuration = I18nConfiguration::fromConfig([
 *         'default_locale' => 'en',
 *         'supported_locales' => ['en', 'pt-BR'],
 *     ]);
 *
 * References: ADR-I18N-005, ADR-I18N-008; Spec V4.3.3 §5.2 (validated
 * construction), §8. ARFA 1.3 P1: an immutable value.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5646
 */
final readonly class I18nConfiguration
{
    private const array KNOWN_OPTIONS = [
        'default_locale', 'supported_locales', 'default_domain', 'fallback_mode',
        'translation_paths', 'custom_fallbacks', 'event_listeners', 'cookie_name', 'query_param',
    ];

    /**
     * @param list<Locale>                          $supportedLocales
     * @param array<string, array<string, string>>  $translationPaths canonical tag → domain → path
     * @param array<string, list<Locale>>           $customFallbacks  canonical tag → fallback chain
     * @param list<callable>                        $eventListeners
     */
    private function __construct(
        public Locale $defaultLocale,
        public array $supportedLocales,
        public string $defaultDomain,
        public FallbackMode $fallbackMode,
        public array $translationPaths,
        public array $customFallbacks,
        public array $eventListeners,
        public string $cookieName,
        public string $queryParam,
    ) {}

    /**
     * @param array<array-key, mixed> $config
     *
     * @throws ConfigurationException on an unknown option or a malformed value
     * @throws InvalidLocaleException on a malformed locale tag
     */
    public static function fromConfig(array $config): self
    {
        foreach (array_keys($config) as $option) {
            if (!in_array($option, self::KNOWN_OPTIONS, true)) {
                throw ConfigurationException::unknownOption((string) $option, self::KNOWN_OPTIONS);
            }
        }

        $defaultLocale = Locale::of(self::string($config, 'default_locale', 'en'));

        return new self(
            $defaultLocale,
            array_map(Locale::of(...), self::stringList($config, 'supported_locales', [$defaultLocale->tag])),
            self::string($config, 'default_domain', 'messages'),
            self::fallbackMode($config['fallback_mode'] ?? FallbackMode::ReturnKeyAndDispatchEvent),
            self::translationPaths($config['translation_paths'] ?? []),
            self::customFallbacks($config['custom_fallbacks'] ?? []),
            self::listeners($config['event_listeners'] ?? []),
            self::string($config, 'cookie_name', 'locale'),
            self::string($config, 'query_param', 'lang'),
        );
    }

    // ── Validation ───────────────────────────────────────────────────────

    /**
     * @param array<array-key, mixed> $config
     */
    private static function string(array $config, string $option, string $default): string
    {
        $value = $config[$option] ?? $default;

        if (!is_string($value) || trim($value) === '') {
            throw ConfigurationException::invalidOption($option, 'a non-empty string', $value);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $config
     * @param list<string>         $default
     *
     * @return list<string>
     */
    private static function stringList(array $config, string $option, array $default): array
    {
        $value = $config[$option] ?? $default;

        if (!is_array($value) || $value === [] || !array_is_list($value)) {
            throw ConfigurationException::invalidOption($option, 'a non-empty list of locale tags', $value);
        }

        $tags = [];
        foreach ($value as $tag) {
            if (!is_string($tag)) {
                throw ConfigurationException::invalidOption($option, 'a non-empty list of locale tags', $tag);
            }
            $tags[] = $tag;
        }

        return $tags;
    }

    private static function fallbackMode(mixed $value): FallbackMode
    {
        if ($value instanceof FallbackMode) {
            return $value;
        }

        foreach (FallbackMode::cases() as $case) {
            if ($case->name === $value) {
                return $case;
            }
        }

        throw ConfigurationException::invalidOption('fallback_mode', 'a FallbackMode case or case name', $value);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function translationPaths(mixed $value): array
    {
        if (!is_array($value)) {
            throw ConfigurationException::invalidOption('translation_paths', 'a map of locale → domain → path', $value);
        }

        $paths = [];
        foreach ($value as $tag => $domains) {
            if (!is_string($tag) || !is_array($domains)) {
                throw ConfigurationException::invalidOption('translation_paths', 'a map of locale → domain → path', $domains);
            }

            /** @var mixed $path configuration values are untyped; checked below. */
            foreach ($domains as $domain => $path) {
                if (!is_string($domain) || !is_string($path) || $path === '') {
                    throw ConfigurationException::invalidOption('translation_paths', 'domain → path strings', $path);
                }

                $paths[Locale::of($tag)->tag][$domain] = $path;
            }
        }

        return $paths;
    }

    /**
     * @return array<string, list<Locale>>
     */
    private static function customFallbacks(mixed $value): array
    {
        if (!is_array($value)) {
            throw ConfigurationException::invalidOption('custom_fallbacks', 'a map of locale → list of locales', $value);
        }

        $chains = [];
        foreach ($value as $tag => $chain) {
            if (!is_string($tag) || !is_array($chain) || !array_is_list($chain)) {
                throw ConfigurationException::invalidOption('custom_fallbacks', 'a map of locale → list of locales', $chain);
            }

            $locales = [];
            /** @var mixed $fallbackTag configuration values are untyped; checked below. */
            foreach ($chain as $fallbackTag) {
                if (!is_string($fallbackTag)) {
                    throw ConfigurationException::invalidOption('custom_fallbacks', 'locale tag strings', $fallbackTag);
                }
                $locales[] = Locale::of($fallbackTag);
            }

            $chains[Locale::of($tag)->tag] = $locales;
        }

        return $chains;
    }

    /**
     * Callables from configuration; their signatures are only checked
     * when an event reaches them.
     *
     * @return list<callable>
     */
    private static function listeners(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw ConfigurationException::invalidOption('event_listeners', 'a list of callables', $value);
        }

        $listeners = [];
        foreach ($value as $listener) {
            if (!is_callable($listener)) {
                throw ConfigurationException::invalidOption('event_listeners', 'a list of callables', $listener);
            }
            $listeners[] = $listener;
        }

        return $listeners;
    }
}
