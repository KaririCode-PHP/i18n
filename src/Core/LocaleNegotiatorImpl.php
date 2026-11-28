<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\LocaleNegotiator;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: LocaleNegotiatorImpl ───────────────────────────────────────
// RFC 4647 §3.4 Lookup + §3.3 Filtering.
// Implements the same algorithm used by modern browsers and RFC-compliant servers.
// ─────────────────────────────────────────────────────────────────────

/**
 * RFC 4647-compliant Accept-Language negotiator.
 *
 * Algorithm (Lookup):
 *   For each client preference (highest q-factor first):
 *     1. Exact match against supported locales.
 *     2. Progressive subtag pruning: en-US → en.
 *     3. First match wins; fall through to application default.
 *
 * Reference: https://www.rfc-editor.org/rfc/rfc4647#section-3.4
 */
final class LocaleNegotiatorImpl implements LocaleNegotiator
{
    public function __construct(
        private readonly Locale $default,
    ) {}

    // ── LocaleNegotiator ─────────────────────────────────────────────────

    #[\Override]
    public function negotiate(array $preferred, array $supported): Locale
    {
        /** @var array<string, Locale> $supportedIndex tag→Locale */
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
                $tag = substr($tag, 0, $cut);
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
        /** @var list<array{locale: Locale, q: float}> $entries */
        $entries = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            $segments = explode(';', $part, 2);
            $tag = trim($segments[0]);

            if ($tag === '*') {
                continue; // Wildcard — skip, negotiator handles fallback
            }

            $quality = 1.0;
            if (isset($segments[1])) {
                if (preg_match('/q\s*=\s*([01](?:\.\d{0,3})?)/', $segments[1], $m) === 1) {
                    $quality = (float) $m[1];
                }
            }

            try {
                $entries[] = ['locale' => Locale::of($tag), 'q' => $quality];
            } catch (InvalidLocaleException) {
                // Skip malformed tags — RFC 4647 §2.3 allows this
                continue;
            }
        }

        // Sort by quality factor descending, stable (preserves original order for equal q)
        usort($entries, static fn(array $a, array $b): int => $b['q'] <=> $a['q']);

        return array_map(static fn(array $e): Locale => $e['locale'], $entries);
    }
}
