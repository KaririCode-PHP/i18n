<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: FormatterException ────────────────────────────────────
// A message pattern no formatter can render (9120–9129).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a message pattern: an ICU pattern that does not parse, a pattern
 * that needs ext-intl where it is missing, or a template no registered
 * formatter supports. Patterns come from the application's catalogs.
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
 *         $text = $formatter->format('{n, plural, one {# item}}', ['n' => 2], $locale);
 *     } catch (FormatterException $e) {
 *         $badPattern = $e->errorCode === I18nCode::IcuPatternError;
 *     }
 *
 * References: ADR-I18N-004, ADR-I18N-008; Spec V4.3.3 §8.4
 * (Configuration family). ARFA 1.3 P5: coded failures.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
final class FormatterException extends ConfigurationBase implements I18nException
{
    public static function icuPatternError(string $pattern, string $detail, ?\Throwable $previous = null): self
    {
        return new self(errorCode: I18nCode::IcuPatternError, message: 'ICU MessageFormat pattern error in ' . self::quote($pattern) . ": {$detail}", previous: $previous);
    }

    public static function extIntlRequired(): self
    {
        return new self(
            I18nCode::IntlExtensionRequired,
            'IcuFormatter requires ext-intl; install the intl extension or use SimpleFormatter for {placeholder} patterns',
        );
    }

    public static function unknownFormatter(string $template): self
    {
        return new self(I18nCode::NoFormatterFound, 'No formatter supports the template ' . self::quote($template));
    }
}
