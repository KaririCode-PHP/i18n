<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Exception\ErrorCode;

// ── Exception: I18nException ─────────────────────────────────────────
// Marker of every exception the package throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * The marker every exception of kariricode/i18n implements, so one
 * `catch` covers the package; each concrete exception also extends the
 * kariricode/exception base of exactly one kariricode/contract family and
 * carries an I18nCode case in `$errorCode`.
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
 * use KaririCode\I18n\Exception\I18nException;
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 *
 * $translator = I18nServiceProvider::create(['fallback_mode' => 'ThrowException'])->translator();
 *
 * try {
 *     $translator->trans('checkout.total');
 * } catch (I18nException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::TranslationMissing);
 * ```
 *
 * References: ADR-I18N-008; Spec V4.3.3 §8.4. ARFA 1.3 P5: one catch
 * point, coded failures.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
interface I18nException extends ExceptionInterface
{
    /** The I18nCode case of the failure; `getCode()` is its integer. */
    public ErrorCode $errorCode { get; }
}
