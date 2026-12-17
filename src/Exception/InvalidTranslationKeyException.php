<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException;

// ── Exception: InvalidTranslationKeyException ────────────────────────
// A translation key that is empty, too long or too deep (9133–9135).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a translation key that is empty, longer than the limit or
 * nested deeper than the limit. Keys are identifiers from the
 * application's code; the message shows at most their first 128
 * characters.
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
 *         $key = TranslationKey::of($raw);
 *     } catch (InvalidTranslationKeyException $e) {
 *         $tooDeep = $e->errorCode === I18nCode::TranslationKeyTooDeep;
 *     }
 *
 * References: ADR-I18N-002, ADR-I18N-008; Spec V4.3.3 §8.4 (Validation
 * family). ARFA 1.3 P5: coded failures.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
final class InvalidTranslationKeyException extends ValidationException implements I18nException
{
    /** The limit the key went over: characters or segments. */
    public private(set) ?int $max = null;

    /**
     * @deprecated 5.1.0 Private in 6.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function empty(): self
    {
        return new self(I18nCode::EmptyTranslationKey, 'Translation key must not be empty');
    }

    public static function keyTooLong(int $max): self
    {
        $invalid = new self(I18nCode::TranslationKeyTooLong, "Translation key exceeds the maximum length of {$max} characters");
        $invalid->max = $max;

        return $invalid;
    }

    public static function keyTooDeep(int $max): self
    {
        $invalid = new self(I18nCode::TranslationKeyTooDeep, "Translation key exceeds the maximum depth of {$max} segments");
        $invalid->max = $max;

        return $invalid;
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use keyTooLong(), which does not repeat the rejected key (E-047) (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function tooLong(string $key, int $max): self
    {
        $invalid = new self(I18nCode::TranslationKeyTooLong, "Translation key exceeds the maximum length of {$max} characters: " . self::quote($key));
        $invalid->max = $max;

        return $invalid;
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use keyTooDeep(), which does not repeat the rejected key (E-047) (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function tooDeep(string $key, int $max): self
    {
        $invalid = new self(I18nCode::TranslationKeyTooDeep, "Translation key exceeds the maximum depth of {$max} segments: " . self::quote($key));
        $invalid->max = $max;

        return $invalid;
    }
}
