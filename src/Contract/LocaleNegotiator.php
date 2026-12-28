<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: LocaleNegotiator ───────────────────────────────────────

/**
 * The port that matches a client's language preferences against the
 * application's supported locales (RFC 4647 Lookup) and parses
 * Accept-Language values.
 *
 * Preconditions: the supported list is not empty.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $negotiator = new \KaririCode\I18n\Core\LocaleNegotiator(Locale::of('en'));
 * $preferences = $negotiator->parseHeader('pt-BR,pt;q=0.9,en;q=0.8');
 * $locale = $negotiator->negotiate($preferences, [Locale::of('en'), Locale::of('pt')]);
 *
 * assert($locale->tag === 'pt');
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5. ARFA 1.3 P4: header values as
 * strings.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647#section-3.4
 *
 * @api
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
     * A language with q=0 is not in the list (RFC 9110 §12.4.2).
     *
     * @return list<Locale>
     */
    public function parseHeader(string $headerValue): array;
}
