<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: EmptyTranslationKeyException ──────────────────────────
// An empty translation key (9133).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects an empty translation key.
 *
 * A key names a message of a catalog; an empty one names none.
 * Family Validation; code 9133 (I18nCode::EmptyTranslationKey).
 *
 * Preconditions: given() takes nothing.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\EmptyTranslationKeyException;
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\ValueObject\TranslationKey;
 *
 * try {
 *     TranslationKey::of('');
 * } catch (EmptyTranslationKeyException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::EmptyTranslationKey);
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4 (Validation
 * family).
 *
 * @api
 */
final class EmptyTranslationKeyException extends ValidationException implements InvalidTranslationKeyException
{
    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::EmptyTranslationKey, message: $message, previous: $previous);
    }

    public static function given(): self
    {
        return new self('Translation key must not be empty');
    }
}
