<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: FormatterException ────────────────────────────────────
// Formatters and ICU patterns (9120–9129).
// ─────────────────────────────────────────────────────────────────────

/**
 * A message a formatter cannot render: an ICU pattern that breaks a rule,
 * an ICU formatter without ext-intl, or a template no formatter supports.
 * One `catch` of it takes every class of its block.
 *
 * InvalidIcuPatternException (9120), IntlExtensionMissingException (9122)
 * and FormatterNotFoundException (9123) implement it; all are of the
 * Configuration family, and none repeats the pattern.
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
 * use KaririCode\I18n\Core\Formatter\ChainFormatter;
 * use KaririCode\I18n\Exception\FormatterException;
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     ChainFormatter::create()->format('{n, plural, one {#}}', ['n' => 3], Locale::of('en'));
 * } catch (FormatterException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::IcuPatternError);
 * ```
 *
 * References: ADR-I18N-009, ADR-I18N-010; ICU MessageFormat; Spec V4.3.3
 * §8.4.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
interface FormatterException extends I18nException {}
