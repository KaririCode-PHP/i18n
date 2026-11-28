<?php

declare(strict_types=1);

namespace KaririCode\I18n\Enum;

// ── Enum: FallbackMode ───────────────────────────────────────────────

/**
 * Controls behavior when a translation key is missing.
 *
 * Configured per Translator instance or globally in I18nConfig.
 */
enum FallbackMode
{
    /**
     * Return the key itself (default — safe, visible in UI).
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
     * Return key, and also dispatch a TranslationMissing event.
     * Production-safe with observability.
     */
    case ReturnKeyAndDispatchEvent;
}
