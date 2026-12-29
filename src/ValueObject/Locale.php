<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

use KaririCode\I18n\Exception\MalformedLocaleTagException;
use KaririCode\I18n\Enum\TextDirection;

// ── ValueObject: Locale ──────────────────────────────────────────────
// RFC 5646 / BCP-47 locale representation.
// Immutable — any variation returns a new instance (ARFA 1.3 P1).
// ─────────────────────────────────────────────────────────────────────

/**
 * A canonical BCP-47 language tag (RFC 5646): language[-script][-region]
 * [-variant], stored as "en-US" and available as "en_US" (toPosix()). Text
 * direction follows the script subtag, else the language's usual script
 * (Hausa and Kurmanji Kurdish are Latin-script, hence LTR).
 *
 * Preconditions: built through of() or fromAcceptEntry(); a malformed tag
 * raises MalformedLocaleTagException (9100).
 *
 * Thread-safety: immutable; languageOnly() returns a new locale.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $locale = Locale::of('pt_br');
 *
 * assert($locale->tag === 'pt-BR' && $locale->toPosix() === 'pt_BR');
 * assert($locale->language === 'pt' && $locale->region === 'BR' && !$locale->isRtl());
 * ```
 *
 * References: ADR-I18N-001; Spec V4.3.3 §5.2. ARFA 1.3 P1: an immutable
 * value.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5646
 *
 * @api
 */
final readonly class Locale
{
    // ── Text direction data ──────────────────────────────────────────────

    /** Languages whose default script is right-to-left (CLDR layout data). */
    private const array RTL_LANGUAGES = [
        'ar', 'ckb', 'dv', 'fa', 'he', 'ks', 'lrc', 'mzn', 'nqo', 'ps', 'sd', 'syr', 'ug', 'ur', 'yi',
    ];

    /** ISO 15924 scripts written right-to-left (Unicode bidi class R/AL). */
    private const array RTL_SCRIPTS = ['Adlm', 'Arab', 'Hebr', 'Mand', 'Nkoo', 'Rohg', 'Samr', 'Syrc', 'Thaa', 'Yezi'];

    /** ISO 639 language subtag, lowercase (e.g. "pt"). */
    public string $language;

    /** ISO 15924 script subtag, title-case, or null (e.g. "Hant"). */
    public ?string $script;

    /** ISO 3166-1 / UN M.49 region subtag, uppercase, or null (e.g. "BR"). */
    public ?string $region;

    private function __construct(
        /** BCP-47 canonical tag (e.g. "pt-BR"). */
        public string $tag,
    ) {
        [$this->language, $this->script, $this->region] = self::parseTag($tag);
    }

    // ── Factories ────────────────────────────────────────────────────────

    /**
     * Create from a BCP-47 tag or POSIX locale string.
     *
     * Accepts: "en", "en-US", "en_US", "pt-BR", "pt_BR", "zh-Hant-TW".
     *
     * @throws MalformedLocaleTagException on a malformed tag
     */
    public static function of(string $tag): self
    {
        // Normalise POSIX underscore to BCP-47 hyphen
        $normalised = str_replace(search: '_', replace: '-', subject: trim($tag));

        if (preg_match('/^[a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*\z/', $normalised) !== 1) {
            throw MalformedLocaleTagException::notBcp47($tag);
        }

        return new self(self::canonicalise($normalised));
    }

    /**
     * Parse and create from HTTP Accept-Language weight entry ("en-US;q=0.9").
     *
     * The quality factor is stripped — only the locale tag is used.
     *
     * @throws MalformedLocaleTagException on a malformed tag
     */
    public static function fromAcceptEntry(string $entry): self
    {
        $tag = trim(explode(separator: ';', string: $entry, limit: 2)[0]);

        return self::of($tag);
    }

    // ── Accessors ────────────────────────────────────────────────────────

    /**
     * POSIX/PHP intl form with underscore separator (e.g. "pt_BR").
     */
    public function toPosix(): string
    {
        return str_replace(search: '-', replace: '_', subject: $this->tag);
    }

    /**
     * Language-only locale (drops region/script) — used for fallback lookup.
     */
    public function languageOnly(): self
    {
        return new self($this->language);
    }

    /**
     * Text direction: an explicit script subtag decides ("pa-Arab" → RTL,
     * "ks-Deva" → LTR); otherwise the language's default script does.
     */
    public function textDirection(): TextDirection
    {
        $rtl = $this->script !== null
            ? in_array(needle: $this->script, haystack: self::RTL_SCRIPTS, strict: true)
            : in_array(needle: $this->language, haystack: self::RTL_LANGUAGES, strict: true);

        return $rtl ? TextDirection::Rtl : TextDirection::Ltr;
    }

    /**
     * Whether this locale writes right-to-left.
     */
    public function isRtl(): bool
    {
        return $this->textDirection() === TextDirection::Rtl;
    }

    /**
     * Whether this is a root/wildcard locale (used in fallback chains).
     */
    public function isRoot(): bool
    {
        return $this->tag === 'und';
    }

    // ── Comparison ───────────────────────────────────────────────────────

    public function equals(self $other): bool
    {
        return $this->tag === $other->tag;
    }

    /**
     * Whether this locale is a region variant of $other.
     * "pt-BR" matches "pt"; "en-US" matches "en".
     */
    public function isVariantOf(self $other): bool
    {
        return $this->language === $other->language
            && $this->tag !== $other->tag;
    }

    public function __toString(): string
    {
        return $this->tag;
    }

    // ── Internal ─────────────────────────────────────────────────────────

    /**
     * Normalise subtag casing per RFC 5646 §2.1.1:
     * language=lowercase, Script=TitleCase, REGION=UPPERCASE.
     *
     * Subtag length heuristic (RFC 5646 §2.2.9):
     *   4 alpha          → Script  (ISO 15924, TitleCase)
     *   2 alpha          → Region  (ISO 3166-1, UPPERCASE)
     *   3 digit          → Region  (UN M.49, as-is)
     *   3+ alpha (not 4) → Extended language or variant (lowercase)
     */
    private static function canonicalise(string $tag): string
    {
        $parts = explode('-', $tag);
        $result = [strtolower($parts[0])];

        foreach (array_slice($parts, 1) as $part) {
            $len = strlen($part);

            if ($len === 4 && ctype_alpha($part)) {
                // Script subtag → TitleCase
                $result[] = ucfirst(strtolower($part));
            } elseif ($len === 2 && ctype_alpha($part)) {
                // Region subtag (ISO 3166-1 alpha-2) → UPPERCASE
                $result[] = strtoupper($part);
            } elseif ($len === 3 && ctype_digit($part)) {
                // Region subtag (UN M.49 numeric) → as-is
                $result[] = $part;
            } else {
                // Extended language, variant, or private-use → lowercase
                $result[] = strtolower($part);
            }
        }

        return implode('-', $result);
    }

    /**
     * @return array{string, ?string, ?string} [language, script|null, region|null]
     */
    private static function parseTag(string $canonicalTag): array
    {
        $parts = explode('-', $canonicalTag);
        $language = $parts[0];
        $script = null;
        $region = null;

        foreach (array_slice($parts, 1) as $part) {
            $len = strlen($part);

            if ($len === 4 && ctype_alpha($part)) {
                $script = $part;
            } elseif ($len === 2 && ctype_alpha($part)) {
                // ISO 3166-1 alpha-2 region (already uppercased by canonicalise)
                $region = $part;
            } elseif ($len === 3 && ctype_digit($part)) {
                // UN M.49 numeric region
                $region = $part;
            }
        }

        return [$language, $script, $region];
    }
}
