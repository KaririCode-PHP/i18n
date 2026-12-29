<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: TranslationKeyTooLongException ────────────────────────
// A translation key over its length (9134).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a translation key longer than its limit.
 *
 * The message states the limit and never repeats the key (E-047); the limit
 * is `$max`.
 * Family Validation; code 9134 (I18nCode::TranslationKeyTooLong).
 *
 * Preconditions: beyond() takes the limit in characters.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\TranslationKeyTooLongException;
 * use KaririCode\I18n\ValueObject\TranslationKey;
 *
 * try {
 *     TranslationKey::of(str_repeat('k', 300));
 * } catch (TranslationKeyTooLongException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->max === 256);
 * ```
 *
 * References: ADR-I18N-009, ADR-I18N-010; Spec V4.3.3 §8.4 (Validation
 * family).
 *
 * @api
 */
final class TranslationKeyTooLongException extends ValidationException implements InvalidTranslationKeyException
{
    /** The limit the key went over: characters or segments. */
    public private(set) ?int $max = null;

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::TranslationKeyTooLong, message: $message, previous: $previous);
    }

    public static function beyond(int $max): self
    {
        $invalid = new self("Translation key exceeds the maximum length of {$max} characters");
        $invalid->max = $max;

        return $invalid;
    }
}
