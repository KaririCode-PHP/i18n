<?php

declare(strict_types=1);

namespace KaririCode\I18n\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: IcuFormatter ──────────────────────────────────────────
// ICU MessageFormat 1.0 via PHP ext-intl's MessageFormatter.
// Handles: plural, select, selectordinal, date, time, number, spellout.
// Reference: https://unicode-org.github.io/icu/userguide/format_parse/messages/
// ─────────────────────────────────────────────────────────────────────

/**
 * Full ICU MessageFormat formatter powered by ext-intl.
 *
 * Supports the complete ICU pattern syntax:
 *   Plural:   "{count, plural, one {# item} other {# items}}"
 *   Select:   "{gender, select, male {He} female {She} other {They}}"
 *   Number:   "{price, number, currency}"
 *   Date:     "{date, date, long}"
 *   Ordinal:  "{pos, selectordinal, one {#st} two {#nd} few {#rd} other {#th}}"
 *
 * Without ext-intl, ChainFormatter uses CldrMessageFormatter (plural and
 * select) and SimpleFormatter instead (ARFA 1.3 P3).
 * Use ChainFormatter to compose both in one call-site.
 *
 * @see \KaririCode\I18n\Formatter\SimpleFormatter for no-dependency fallback
 * @see \KaririCode\I18n\Formatter\ChainFormatter  for auto-routing
 */
final class IcuFormatter implements Formatter
{
    /**
     * @throws FormatterException when ext-intl is not available
     */
    public function __construct()
    {
        if (!extension_loaded('intl')) {
            throw FormatterException::extIntlRequired();
        }
    }

    #[\Override]
    public function format(string $template, array $parameters, Locale $locale): string
    {
        // MessageFormatter::formatMessage() is faster than creating an instance
        // for one-shot patterns and avoids object allocation in hot path.
        $result = \MessageFormatter::formatMessage(
            $locale->toPosix(),
            $template,
            $parameters,
        );

        if ($result === false) {
            // Retrieve the last error from the intl extension
            $code  = intl_get_error_code();
            $detail = intl_get_error_message();

            throw FormatterException::icuPatternError($template, "{$detail} (code: {$code})");
        }

        return $result;
    }

    #[\Override]
    public function supports(string $template): bool
    {
        // Claim ICU-style patterns: {name, type, style} or {name, plural, ...}
        return (bool) preg_match('/\{\s*\w+\s*,\s*(plural|select|selectordinal|number|date|time|spellout|duration)\s*/u', $template);
    }
}
