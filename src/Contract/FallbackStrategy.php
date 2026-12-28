<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: FallbackStrategy ───────────────────────────────────────

/**
 * The port that decides which locales MessageResolver tries, in order, when
 * a key is absent from the requested locale's catalog (pt-BR → pt → en).
 *
 * Preconditions: the returned list excludes the requested locale itself.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\FallbackChain;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $strategy = new FallbackChain(Locale::of('en'));
 * $tried = [];
 * foreach ($strategy->fallbacksFor(Locale::of('pt-BR')) as $fallback) {
 *     $tried[] = $fallback->tag;
 * }
 *
 * assert($tried === ['pt', 'en']);
 * ```
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P4: locales only, no
 * transport.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647#section-3.4
 *
 * @api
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
