<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: TranslationKeyTooDeepException ────────────────────────
// A translation key over its depth (9135).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a translation key with more dot-separated segments than its limit.
 *
 * The message states the limit and never repeats the key (E-047); the limit
 * is `$max`.
 * Family Validation; code 9135 (I18nCode::TranslationKeyTooDeep).
 *
 * Preconditions: beyond() takes the limit in segments.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\TranslationKeyTooDeepException;
 * use KaririCode\I18n\ValueObject\TranslationKey;
 *
 * try {
 *     TranslationKey::of('a.b.c.d.e.f.g.h.i.j.k');
 * } catch (TranslationKeyTooDeepException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->max === 10);
 * ```
 *
 * References: ADR-I18N-009, ADR-I18N-010; Spec V4.3.3 §8.4 (Validation
 * family).
 *
 * @api
 */
final class TranslationKeyTooDeepException extends ValidationException implements InvalidTranslationKeyException
{
    /** The limit the key went over: characters or segments. */
    public private(set) ?int $max = null;

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::TranslationKeyTooDeep, message: $message, previous: $previous);
    }

    public static function beyond(int $max): self
    {
        $invalid = new self("Translation key exceeds the maximum depth of {$max} segments");
        $invalid->max = $max;

        return $invalid;
    }
}
