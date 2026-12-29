<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: Translator ─────────────────────────────────────────────
// ARFA 1.3 P4 — Protocol-agnostic translation core.
// Works identically across HTTP, CLI, GraphQL, gRPC, and queue consumers.
// ─────────────────────────────────────────────────────────────────────

/**
 * The translation contract: resolves a dot-notation key to a localized
 * string for a domain and a locale, with parameters and plural selection.
 * withLocale() and withDomain() return new translators.
 *
 * Preconditions: keys are dot-notation strings; the locale, when given, is
 * a tag the application supports.
 *
 * Thread-safety: implementations are immutable per locale and domain.
 *
 * Side effects: loading the catalogs the translation needs; events for
 * missing keys and fallbacks, depending on the fallback mode.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $provider = I18nServiceProvider::forTesting(Locale::of('en'));
 * $translator = $provider->translator();
 * $text = $translator->transChoice('{count, plural, one {# item} other {# items}}', 3);
 *
 * assert($translator->locale()->tag === 'en' && $text === '3 items');
 * assert(!$translator->has('cart.items'));
 * ```
 *
 * References: ADR-I18N-006, ADR-I18N-007 (the transChoice() signature);
 * Spec V4.3.3 §5. ARFA 1.3 P4: the same contract over HTTP, CLI and
 * queues.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
interface Translator
{
    /**
     * Translate a message key with optional parameter substitution.
     *
     * The key uses dot-notation: "domain.section.key".
     * When $domain is null the default domain ("messages") is used.
     * When $locale is null the active locale from LocaleContext is used.
     *
     * @param array<array-key, mixed> $parameters Named or positional ICU arguments
     *
     * @throws \KaririCode\I18n\Exception\TranslationNotFoundException when key absent and no fallback
     * @throws \KaririCode\I18n\Exception\FormatterException           on malformed ICU pattern
     */
    public function trans(
        string $key,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null,
    ): string;

    /**
     * Translate with explicit plural count.
     *
     * Equivalent to trans() with $parameters['count'] = $count,
     * but exposed as a first-class method for readability at call-sites.
     *
     * @param array<array-key, mixed> $parameters Additional ICU arguments
     */
    public function transChoice(
        string $key,
        int|float $count,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null,
    ): string;

    /**
     * Whether this translator has a translation for the given key.
     *
     * Does not trigger fallback; tests the primary catalog only.
     */
    public function has(
        string $key,
        ?string $domain = null,
        ?string $locale = null,
    ): bool;

    /**
     * Active locale used when none is specified in trans().
     */
    public function locale(): Locale;

    /**
     * Return a new translator bound to a specific domain.
     *
     * Follows ARFA 1.3 P1 — mutation returns new instance.
     */
    public function withDomain(string $domain): static;

    /**
     * Return a new translator bound to a specific locale.
     *
     * Follows ARFA 1.3 P1 — mutation returns new instance.
     */
    public function withLocale(Locale $locale): static;
}
