<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Exception\MalformedLocaleTagException;
use KaririCode\I18n\Contract\LocaleNegotiator as LocaleNegotiatorContract;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: LocaleNegotiator ───────────────────────────────────────────
// RFC 4647 §3.4 Lookup + §3.3 Filtering.
// Implements the same algorithm used by modern browsers and RFC-compliant servers.
// ─────────────────────────────────────────────────────────────────────

/**
 * RFC 4647 Lookup over Accept-Language: for each client preference, highest
 * q-value first, an exact match against the supported locales, then the
 * same tag with subtags pruned from the right (en-US → en); the first match
 * wins, and the default answers when nothing does. A language with q=0 is
 * not acceptable to the client and is left out.
 *
 * Preconditions: the supported list holds canonical locales.
 *
 * Thread-safety: holds only the default locale; safe to share.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\LocaleNegotiator;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $negotiator = new LocaleNegotiator(Locale::of('en'));
 * $supported = [Locale::of('en'), Locale::of('pt')];
 *
 * $pick = static fn (string $header): string
 *     => $negotiator->negotiate($negotiator->parseHeader($header), $supported)->tag;
 *
 * assert($pick('pt-BR,en;q=0.5') === 'pt');
 * assert($pick('ja') === 'en');
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5. ARFA 1.3 P4: header values as
 * plain strings.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647#section-3.4
 *
 * @api
 */
final class LocaleNegotiator implements LocaleNegotiatorContract
{
    public function __construct(
        private readonly Locale $default,
    ) {}

    // ── LocaleNegotiator ─────────────────────────────────────────────────

    #[\Override]
    public function negotiate(array $preferred, array $supported): Locale
    {
        $supportedIndex = [];
        foreach ($supported as $locale) {
            $supportedIndex[$locale->tag] = $locale;
        }

        foreach ($preferred as $candidate) {
            // Exact match
            if (isset($supportedIndex[$candidate->tag])) {
                return $supportedIndex[$candidate->tag];
            }

            // Progressive subtag pruning (RFC 4647 §3.4 step 4)
            $tag = $candidate->tag;
            while (($cut = strrpos($tag, '-')) !== false) {
                $tag = substr(string: $tag, offset: 0, length: $cut);
                if (isset($supportedIndex[$tag])) {
                    return $supportedIndex[$tag];
                }
            }
        }

        return $this->default;
    }

    #[\Override]
    public function parseHeader(string $headerValue): array
    {
        if (trim($headerValue) === '' || $headerValue === '*') {
            return [];
        }

        // Parse "pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7"
        $parts = explode(',', $headerValue);
        $entries = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            $segments = explode(separator: ';', string: $part, limit: 2);
            $tag = trim($segments[0]);

            if ($tag === '*') {
                continue; // Wildcard — skip, negotiator handles fallback
            }

            $quality = self::weight($segments[1] ?? '');

            if ($quality === 0.0) {
                continue; // RFC 9110 §12.4.2: not acceptable to the client
            }

            try {
                $entries[] = ['locale' => Locale::of($tag), 'q' => $quality];
            } catch (MalformedLocaleTagException) {
                // Skip malformed tags — RFC 4647 §2.3 allows this
                continue;
            }
        }

        // Sort by quality factor descending, stable (preserves original order for equal q)
        usort($entries, static fn(array $a, array $b): int => $b['q'] <=> $a['q']);

        return array_map(static fn(array $e): Locale => $e['locale'], $entries);
    }

    /**
     * The weight among the parameters of an entry, or 1 without a valid one.
     */
    private static function weight(string $parameters): float
    {
        return preg_match(pattern: '/(?:\A|;)\s*q\s*=\s*([01](?:\.\d{0,3})?)/i', subject: $parameters, matches: $match) === 1
            ? (float) $match[1]
            : 1.0;
    }
}
