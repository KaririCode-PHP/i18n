<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: LocaleNegotiator ───────────────────────────────────────

/**
 * Negotiates the best matching locale from a priority list.
 *
 * Implements RFC 4647 §3.4 "Lookup" and §3.3 "Filtering".
 * The negotiator compares the client's Accept-Language preferences
 * against the application's supported locales.
 *
 * Reference: https://www.rfc-editor.org/rfc/rfc4647
 */
interface LocaleNegotiator
{
    /**
     * Select the best match from $supported given $preferred.
     *
     * $preferred is an ordered list (highest preference first).
     * Falls back to the default locale when nothing matches.
     *
     * @param list<Locale> $preferred Client preference list (Accept-Language order)
     * @param list<Locale> $supported Application's supported locale set
     */
    public function negotiate(array $preferred, array $supported): Locale;

    /**
     * Parse an HTTP Accept-Language header value into an ordered preference list.
     *
     * "pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7" →
     * [Locale(pt_BR), Locale(pt), Locale(en_US), Locale(en)]
     *
     * @return list<Locale>
     */
    public function parseHeader(string $headerValue): array;
}
