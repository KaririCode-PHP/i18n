<?php

declare(strict_types=1);

namespace KaririCode\I18n\Enum;

// ── Enum: FallbackMode ───────────────────────────────────────────────

/**
 * What the resolver does when a key is missing from every locale of the
 * fallback chain: return the key, return an empty string, throw, or return
 * the key and dispatch TranslationMissing.
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum; immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Enum\FallbackMode;
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 *
 * $provider = I18nServiceProvider::create(['fallback_mode' => FallbackMode::ReturnEmpty]);
 *
 * assert($provider->translator()->trans('checkout.title') === '');
 * ```
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5 (pure enums, E-003). ARFA 1.3
 * P5: the event-dispatching modes.
 *
 * @see https://www.php.net/manual/en/language.enumerations.php
 *
 * @api
 */
enum FallbackMode
{
    /**
     * Return the key itself, visible in the interface, without an event.
     * Example: "app.greeting" → "app.greeting"
     */
    case ReturnKey;

    /**
     * Return the fallback locale's translation.
     * The fallback chain (primary → language-only → default) is ALWAYS
     * traversed by MessageResolver regardless of this mode.
     * If the chain is exhausted without a match, returns the key.
     *
     * Semantically identical to ReturnKey for the missing-key terminal case.
     * Distinct intent: signals that the application relies on the fallback chain
     * and considers a missing-after-fallback to be an exceptional gap.
     */
    case UseFallbackLocale;

    /**
     * Return an empty string (useful for optional labels).
     */
    case ReturnEmpty;

    /**
     * Throw TranslationNotFoundException (strict mode for development).
     */
    case ThrowException;

    /**
     * Return the key and dispatch a TranslationMissing event (the default).
     * Production-safe with observability.
     */
    case ReturnKeyAndDispatchEvent;
}
