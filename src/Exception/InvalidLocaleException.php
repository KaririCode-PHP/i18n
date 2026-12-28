<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: InvalidLocaleException ────────────────────────────────
// Locale tags (9100–9109).
// ─────────────────────────────────────────────────────────────────────

/**
 * A locale tag the package refuses: one that is not BCP-47, or one the
 * application does not support. One `catch` of it takes every class of
 * its block.
 *
 * MalformedLocaleTagException (9100) and UnsupportedLocaleException
 * (9101) implement it; both are of the Validation family and keep the tag
 * in `$tag`, never in the message.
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
 * use KaririCode\I18n\Exception\InvalidLocaleException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     Locale::of('en_US!');
 * } catch (InvalidLocaleException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::MalformedLocaleTag);
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; RFC 5646; Spec V4.3.3 §8.4.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5646
 *
 * @api
 */
interface InvalidLocaleException extends I18nException {}
