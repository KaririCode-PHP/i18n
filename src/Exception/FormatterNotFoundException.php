<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: FormatterNotFoundException ────────────────────────────
// A template no formatter supports (9123).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a message template that no registered formatter supports.
 *
 * The message never repeats the template (E-047); register a formatter for it
 * in ChainFormatter.
 * Family Configuration; code 9123 (I18nCode::NoFormatterFound).
 *
 * Preconditions: forTemplate() takes nothing.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\ChainFormatter;
 * use KaririCode\I18n\Core\Formatter\SimpleFormatter;
 * use KaririCode\I18n\Exception\FormatterNotFoundException;
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $chain = new ChainFormatter()->add(new SimpleFormatter());
 *
 * try {
 *     $chain->format('{n, plural, other {#}}', ['n' => 2], Locale::of('en'));
 * } catch (FormatterNotFoundException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::NoFormatterFound);
 * ```
 *
 * References: ADR-I18N-009, ADR-I18N-010; Spec V4.3.3 §8.4 (Configuration
 * family).
 *
 * @api
 */
final class FormatterNotFoundException extends ConfigurationBase implements FormatterException
{
    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::NoFormatterFound, message: $message, previous: $previous);
    }

    public static function forTemplate(): self
    {
        return new self('No formatter supports the template; register one in ChainFormatter');
    }
}
