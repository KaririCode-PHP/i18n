<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: UnsupportedLocaleException ────────────────────────────
// A locale outside the supported list (9101).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a locale the application does not list as supported.
 *
 * The message never repeats the tag; `$tag` keeps it for the handler (E-047).
 * Family Validation; code 9101 (I18nCode::UnsupportedLocale).
 *
 * Preconditions: notConfigured() takes the rejected tag.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\LocaleContext;
 * use KaririCode\I18n\Exception\UnsupportedLocaleException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     new LocaleContext(Locale::of('en'), [Locale::of('en')], Locale::of('fr'));
 * } catch (UnsupportedLocaleException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->tag === 'fr');
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4 (Validation
 * family).
 *
 * @api
 */
final class UnsupportedLocaleException extends ValidationException implements InvalidLocaleException
{
    /** The rejected tag, outside the message. */
    public readonly string $tag;

    private function __construct(string $message, string $tag)
    {
        parent::__construct(I18nCode::UnsupportedLocale, $message);
        $this->tag = $tag;
    }

    public static function notConfigured(string $tag): self
    {
        return new self(message: "The locale is not in the application's supported locale list", tag: $tag);
    }
}
