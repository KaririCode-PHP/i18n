<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\Contract\LocaleNegotiator as LocaleNegotiatorContract;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: HeaderDetector ─────────────────────────────────────────

/**
 * Detects the locale from Accept-Language (context key "accept_language",
 * or "headers" with a plain or PSR-7 header map, any case), negotiated
 * against the supported locales by RFC 4647 Lookup. A match on the language
 * subtag counts, so a client asking for pt-BR is served "pt"; a result that
 * is only the default is "no opinion", so the chain goes on.
 *
 * Preconditions: the supported list holds canonical locales.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Detector\HeaderDetector;
 * use KaririCode\I18n\Core\LocaleNegotiator;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $detector = new HeaderDetector(
 *     new LocaleNegotiator(Locale::of('en')),
 *     [Locale::of('en'), Locale::of('pt')],
 * );
 * $locale = $detector->detect(['headers' => ['Accept-Language' => ['pt-BR,pt;q=0.9']]]);
 *
 * assert($locale?->tag === 'pt');
 * assert($detector->detect(['accept_language' => 'ja']) === null);
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5; RFC 9110 §12.5.4. ARFA 1.3 P4:
 * plain or PSR-7 maps, no HTTP types. Priority 30.
 *
 * @see https://www.rfc-editor.org/rfc/rfc9110#section-12.5.4
 *
 * @api
 */
final class HeaderDetector implements LocaleDetector
{
    /**
     * @param list<Locale> $supportedLocales Application's supported locale set
     */
    public function __construct(
        private readonly LocaleNegotiatorContract $negotiator,
        private readonly array $supportedLocales,
    ) {}

    #[\Override]
    public function detect(array $context): ?Locale
    {
        $header = $context['accept_language'] ?? $this->headerValue($context['headers'] ?? null);

        if (!is_string($header) || trim($header) === '') {
            return null;
        }

        $preferred = $this->negotiator->parseHeader($header);
        if ($preferred === []) {
            return null;
        }

        // negotiator returns the default when no match — treat that as no opinion here
        $negotiated = $this->negotiator->negotiate($preferred, $this->supportedLocales);

        // A genuine match shares its language with one of the client's preferences:
        // subtag pruning preserves language (pt-BR → pt), so compare by language
        // subtag, not exact tag. A pure default fallback has a language the client
        // never requested, which we treat as "no opinion" so the chain continues.
        $preferredLanguages = array_map(static fn(Locale $l): string => $l->language, $preferred);

        return in_array(needle: $negotiated->language, haystack: $preferredLanguages, strict: true) ? $negotiated : null;
    }

    #[\Override]
    public function priority(): int
    {
        return 30;
    }

    /**
     * Accept-Language from a header map, matched case-insensitively.
     *
     * Accepts plain maps (name => string) and PSR-7 maps (name => list of
     * lines); multiple lines are joined with ',' as RFC 9110 §5.3 allows.
     */
    private function headerValue(mixed $headers): ?string
    {
        if (!is_array($headers)) {
            return null;
        }

        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next; header values are untyped and narrowed below (E-077). */
        foreach ($headers as $name => $value) {
            if (!is_string($name) || strcasecmp($name, 'accept-language') !== 0) {
                continue;
            }

            if (is_string($value)) {
                return $value;
            }

            if (is_array($value)) {
                return self::joinLines($value);
            }
        }

        return null;
    }

    /**
     * The string lines of a PSR-7 header, joined with ','; null if none.
     *
     * @param array<array-key, mixed> $lines
     */
    private static function joinLines(array $lines): ?string
    {
        $strings = [];

        /** @var mixed $line Psalm reports MixedAssignment for any mixed value, even one narrowed next; PSR-7 promises strings and anything else is skipped (E-077). */
        foreach ($lines as $line) {
            if (is_string($line)) {
                $strings[] = $line;
            }
        }

        return $strings === [] ? null : implode(',', $strings);
    }
}
