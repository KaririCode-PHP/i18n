<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: Translator ─────────────────────────────────────────────
// ARFA 1.3 P4 — Protocol-agnostic translation core.
// Works identically across HTTP, CLI, GraphQL, gRPC, and queue consumers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Core translation contract.
 *
 * Resolves a dot-notation key to a localized string.
 * Supports ICU MessageFormat 2.0 parameter substitution,
 * domain-scoped catalogs, and explicit locale override.
 *
 * Error code range: I18N_9100–I18N_9199 (see Exception/).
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
