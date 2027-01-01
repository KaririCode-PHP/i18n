<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Exception\IntlExtensionMissingException;
use KaririCode\I18n\Exception\InvalidIcuPatternException;
use KaririCode\I18n\Exception\ParameterNotUtf8Exception;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: IcuFormatter ──────────────────────────────────────────
// ICU MessageFormat 1.0 via PHP ext-intl's MessageFormatter.
// Handles: plural, select, selectordinal, date, time, number, spellout.
// Reference: https://unicode-org.github.io/icu/userguide/format_parse/messages/
// ─────────────────────────────────────────────────────────────────────

/**
 * Renders the full ICU MessageFormat syntax through ext-intl's
 * MessageFormatter: plural, select, selectordinal, number, date, time and
 * spellout, with the locale's symbols:
 *
 *   {count, plural, one {# item} other {# items}}
 *   {price, number, currency}
 *   {pos, selectordinal, one {#st} two {#nd} few {#rd} other {#th}}
 *
 * Without ext-intl, ChainFormatter uses CldrMessageFormatter (plural and
 * select) and SimpleFormatter instead.
 *
 * Preconditions: ext-intl is loaded, or construction raises
 * FormatterException (9122). An argument has one type in a pattern: inside a
 * plural of `n`, write `#` or `{n, number}`; a plain `{n}` is refused (9120).
 * A date for a plain `{due}` is written in ISO 8601, as without ext-intl. A
 * text that is not UTF-8 is refused (9124).
 *
 * Thread-safety: holds no state.
 *
 * Side effects: none; a pattern ICU rejects raises FormatterException
 * (9120).
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\IcuFormatter;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $formatter = new IcuFormatter();   // needs ext-intl
 * $text = $formatter->format('{price, number, currency}', ['price' => 9.9], Locale::of('pt-BR'));
 *
 * assert(str_starts_with($text, 'R$') && str_ends_with($text, '9,90'));
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: no transport in
 * formatting.
 *
 * @see https://www.php.net/manual/en/class.messageformatter.php
 *
 * @api
 */
final class IcuFormatter implements Formatter
{
    /**
     * @throws FormatterException when ext-intl is not available
     */
    public function __construct()
    {
        if (!extension_loaded('intl')) {
            throw IntlExtensionMissingException::forIcuFormatter();
        }
    }

    #[\Override]
    public function format(string $template, array $parameters, Locale $locale): string
    {
        // MessageFormatter::formatMessage() is faster than creating an instance
        // for one-shot patterns and avoids object allocation in hot path.
        $result = \MessageFormatter::formatMessage(
            locale: $locale->toPosix(),
            pattern: $template,
            values: self::withPlainDates($template, $parameters),
        );

        if ($result === false) {
            self::refuse(intl_get_error_code(), $parameters);
        }

        return $result;
    }

    #[\Override]
    public function supports(string $template): bool
    {
        // Claim ICU-style patterns: {name, type, style} or {name, plural, ...}
        return (bool) preg_match('/\{\s*\w+\s*,\s*(plural|select|selectordinal|number|date|time|spellout|duration)\s*/u', $template);
    }

    /**
     * The parameters with each date as text that the pattern writes as a
     * plain {name}: ext-intl formats a date for {name, date} only, and PHP
     * cannot turn one into text.
     *
     * @param array<array-key, mixed> $parameters
     *
     * @return array<array-key, mixed>
     */
    private static function withPlainDates(string $template, array $parameters): array
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next; parameters are untyped (E-077). */
        foreach ($parameters as $name => $value) {
            if ($value instanceof \DateTimeInterface && preg_match('/\{\s*' . preg_quote((string) $name, '/') . '\s*,/', $template) !== 1) {
                $parameters[$name] = $value->format(\DATE_ATOM);
            }
        }

        return $parameters;
    }

    /**
     * ext-intl's message repeats parts of the pattern; its code says what failed (E-047).
     *
     * @param array<array-key, mixed> $parameters
     */
    private static function refuse(int $intlCode, array $parameters): never
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next; parameters are untyped (E-077). */
        foreach ($intlCode === \U_INVALID_CHAR_FOUND ? $parameters : [] as $name => $value) {
            if ((is_string($value) || $value instanceof \Stringable) && preg_match('//u', (string) $value) !== 1) {
                throw ParameterNotUtf8Exception::named((string) $name);
            }
        }

        throw InvalidIcuPatternException::rejectedByIntl($intlCode);
    }
}
