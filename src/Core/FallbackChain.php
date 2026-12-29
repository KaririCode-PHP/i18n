<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\FallbackStrategy;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: FallbackChain ──────────────────────────────────────────────

/**
 * The default fallback strategy: the language without its region and
 * script subtags, then the application default (pt-BR → pt → en), unless a
 * custom chain is registered for the locale (zh-Hant-TW → zh-Hant → zh → en,
 * nb → no → en).
 *
 * Preconditions: register custom chains at bootstrap, before translation
 * starts.
 *
 * Thread-safety: addCustomChain() mutates the instance; share it read-only
 * once bootstrap is done.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\FallbackChain;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $chain = new FallbackChain(Locale::of('en'));
 * $chain->addCustomChain('nb', [Locale::of('no'), Locale::of('en')]);
 * $tags = static fn (string $tag): array
 *     => array_map(strval(...), $chain->fallbacksFor(Locale::of($tag)));
 *
 * assert($tags('nb') === ['no', 'en']);
 * assert($tags('pt-BR') === ['pt', 'en']);
 * ```
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P1: fallbacksFor()
 * returns new lists, never shared state.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647#section-3.4
 *
 * @api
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
