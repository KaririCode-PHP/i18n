<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: MalformedLocaleTagException ───────────────────────────
// A locale tag that is not BCP-47 (9100).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a locale tag that is not a BCP-47 language[-script][-region] tag.
 *
 * Tags arrive from requests, so the message never repeats the tag; `$tag`
 * keeps it for the handler (E-047).
 * Family Validation; code 9100 (I18nCode::MalformedLocaleTag).
 *
 * Preconditions: notBcp47() takes the rejected tag.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\MalformedLocaleTagException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     Locale::of('en_US!');
 * } catch (MalformedLocaleTagException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->tag === 'en_US!');
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; RFC 5646 §2.1; Spec V4.3.3 §8.4
 * (Validation family).
 *
 * @api
 */
final class MalformedLocaleTagException extends ValidationException implements InvalidLocaleException
{
    /** The rejected tag, outside the message. */
    public readonly string $tag;

    private function __construct(string $message, string $tag)
    {
        parent::__construct(I18nCode::MalformedLocaleTag, $message);
        $this->tag = $tag;
    }

    public static function notBcp47(string $tag): self
    {
        return new self(
            message: 'Malformed BCP-47 locale tag; expected language[-script][-region], such as "en", "pt-BR" or "zh-Hant-TW"',
            tag: $tag,
        );
    }
}
