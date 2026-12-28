<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: IntlExtensionMissingException ─────────────────────────
// An ICU formatter without ext-intl (9122).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects an IcuFormatter built where ext-intl is not loaded.
 *
 * Install ext-intl, or use SimpleFormatter for {placeholder} patterns.
 * Family Configuration; code 9122 (I18nCode::IntlExtensionRequired).
 *
 * Preconditions: forIcuFormatter() takes nothing.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\Exception\IntlExtensionMissingException;
 *
 * // `new IcuFormatter()` throws it where ext-intl is not loaded
 * $error = IntlExtensionMissingException::forIcuFormatter();
 *
 * assert($error->errorCode === I18nCode::IntlExtensionRequired);
 * ```
 *
 * References: ADR-I18N-010; PHP manual, intl extension.
 *
 * @api
 */
final class IntlExtensionMissingException extends ConfigurationBase implements FormatterException
{
    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::IntlExtensionRequired, message: $message, previous: $previous);
    }

    public static function forIcuFormatter(): self
    {
        return new self(
            'IcuFormatter requires ext-intl; install the intl extension or use SimpleFormatter for {placeholder} patterns',
        );
    }
}
