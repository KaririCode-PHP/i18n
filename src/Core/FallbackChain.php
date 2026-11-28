<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\FallbackStrategy;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: FallbackChain ──────────────────────────────────────────────

/**
 * Configurable fallback chain strategy.
 *
 * Default chain for "pt-BR":
 *   1. pt         (language-only strip)
 *   2. en         (configured application default)
 *
 * Custom chains can be registered per-locale for languages where
 * the language-only strip is not the natural fallback:
 *   zh-Hant-TW → zh-Hant → zh → en
 *   nb (Norwegian Bokmål) → no → en
 */
final class FallbackChain implements FallbackStrategy
{
    /** @var array<string, list<Locale>> Custom overrides: tag → fallback list */
    private array $custom = [];

    public function __construct(
        private readonly Locale $applicationDefault,
    ) {}

    // ── FallbackStrategy ─────────────────────────────────────────────────

    #[\Override]
    public function fallbacksFor(Locale $locale): array
    {
        // Custom override takes precedence
        if (isset($this->custom[$locale->tag])) {
            return $this->custom[$locale->tag];
        }

        $chain = [];

        // 1. Language-only (if different from $locale)
        if ($locale->region !== null || $locale->script !== null) {
            $chain[] = $locale->languageOnly();
        }

        // 2. Application default — add only if not already in chain and not the primary locale itself
        $defaultAlreadyPresent = false;
        foreach ($chain as $chainedLocale) {
            if ($chainedLocale->equals($this->applicationDefault)) {
                $defaultAlreadyPresent = true;
                break;
            }
        }

        if (!$defaultAlreadyPresent && !$locale->equals($this->applicationDefault)) {
            $chain[] = $this->applicationDefault;
        }

        return $chain;
    }

    // ── Mutation (returns self for fluent builder, mutates in-place) ─────

    /**
     * Register a custom fallback chain for a specific locale tag.
     *
     * @param list<Locale> $fallbacks Ordered fallback locales (first tried first)
     */
    public function addCustomChain(string $localeTag, array $fallbacks): self
    {
        $this->custom[$localeTag] = $fallbacks;

        return $this;
    }
}
