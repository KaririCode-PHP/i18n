<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: FallbackStrategy ───────────────────────────────────────

/**
 * Determines the fallback locale chain for a given locale.
 *
 * Example: pt_BR → pt → en (three-level chain).
 *
 * The fallback strategy is consulted by MessageResolver when a key
 * is absent from the primary catalog.  ARFA 1.3 P3 — context-adaptive.
 */
interface FallbackStrategy
{
    /**
     * Ordered list of fallback locales for $locale.
     *
     * The primary locale is NOT included — only fallbacks.
     * Returns empty array when no fallback is configured.
     *
     * @return list<Locale>
     */
    public function fallbacksFor(Locale $locale): array;
}
