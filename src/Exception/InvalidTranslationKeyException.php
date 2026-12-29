<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: InvalidTranslationKeyException ────────────────────────
// Translation keys (9133–9139).
// ─────────────────────────────────────────────────────────────────────

/**
 * A translation key the package refuses: empty, too long or too deep. One
 * `catch` of it takes every class of its block.
 *
 * EmptyTranslationKeyException (9133), TranslationKeyTooLongException
 * (9134) and TranslationKeyTooDeepException (9135) implement it; all are
 * of the Validation family, and none repeats the key.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface; no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\Exception\InvalidTranslationKeyException;
 * use KaririCode\I18n\ValueObject\TranslationKey;
 *
 * try {
 *     TranslationKey::of(str_repeat('k', 300));
 * } catch (InvalidTranslationKeyException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::TranslationKeyTooLong);
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
interface InvalidTranslationKeyException extends I18nException {}
