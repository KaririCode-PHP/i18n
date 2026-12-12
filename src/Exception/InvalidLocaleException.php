<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidLocaleException ────────────────────────────────
// A locale tag that is malformed or not supported (9100–9109).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a locale tag that is not a well-formed BCP-47 tag, or that the
 * application does not support. The tag often comes from a request (an
 * Accept-Language header, a cookie, a URL), so it is kept in `$subject`
 * and never echoed into the message (E-047).
 *
 * Preconditions: built only through its named constructors.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $locale = Locale::of($request->cookie('locale'));
 *     } catch (InvalidLocaleException $e) {
 *         $logger->info($e->getMessage(), ['tag' => $e->subject]);
 *     }
 *
 * References: ADR-I18N-001, ADR-I18N-008; Spec V4.3.3 §8.4 (Validation
 * family); RFC 5646. ARFA 1.3 P5: coded failures.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5646
 *
 * @api
 */
final class InvalidLocaleException extends ValidationException implements I18nException
{
    /** The rejected tag, outside the message. */
    public readonly string $subject;

    private function __construct(I18nCode $code, string $message, string $subject)
    {
        parent::__construct($code, $message);
        $this->subject = $subject;
    }

    public static function malformedTag(string $tag): self
    {
        return new self(
            code: I18nCode::MalformedLocaleTag,
            message: 'Malformed BCP-47 locale tag; expected language[-script][-region], such as "en", "pt-BR" or "zh-Hant-TW"',
            subject: $tag,
        );
    }

    public static function unsupported(string $tag): self
    {
        return new self(code: I18nCode::UnsupportedLocale, message: "The locale is not in the application's supported locale list", subject: $tag);
    }
}
