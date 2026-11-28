<?php

declare(strict_types=1);

namespace KaririCode\I18n\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Contract\PluralRule;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: CldrMessageFormatter ──────────────────────────────────
// Pure PHP ICU MessageFormat subset: plural, select, '#', quoting.
// Used by ChainFormatter when ext-intl is absent (ADR-I18N-004).
// Reference: https://unicode-org.github.io/icu/userguide/format_parse/messages/
// ─────────────────────────────────────────────────────────────────────

/**
 * ICU MessageFormat plural/select formatter without ext-intl.
 *
 * Follows ICU's MessagePattern grammar with ApostropheMode
 * DOUBLE_OPTIONAL, so the same catalog renders the same text with or
 * without the intl extension:
 *
 *   {count, plural, one {# item} other {# items}}
 *   {count, plural, offset:1 =0 {nobody} one {# other} other {# others}}
 *   {gender, select, female {She} other {They}}
 *   L''utilisateur — '' is an apostrophe; '{' … '}' quote syntax chars
 *
 * Semantics mirrored from ICU 77 (verified by the parity test suite):
 *   - explicit "=N" beats the CLDR keyword and ignores the offset;
 *   - "#" is (value − offset), only directly inside a plural branch;
 *   - a missing argument renders as "{name}";
 *   - numeric strings count as numbers; non-numeric plural values as 0;
 *   - plural and select require an "other" branch.
 *
 * Deliberate difference: numbers render as plain digits ("1000", "1.5",
 * at most three fraction digits) because locale grouping and decimal
 * symbols ("1,000", "1,5") need ICU data. Category selection is exact.
 * Not supported: selectordinal (ordinal rules) — supports() declines
 * such templates and format() rejects them with a FormatterException.
 */
final class CldrMessageFormatter implements Formatter
{
    public function __construct(
        private readonly PluralRule $pluralRule,
    ) {}

    #[\Override]
    public function format(string $template, array $parameters, Locale $locale): string
    {
        return new IcuMessageRenderer($template, $parameters, $locale, $this->pluralRule)->render();
    }

    #[\Override]
    public function supports(string $template): bool
    {
        return preg_match('/\{\s*\w+\s*,\s*(?:plural|select)\s*,/', $template) === 1
            && preg_match('/\{\s*\w+\s*,\s*selectordinal\s*[,}]/', $template) !== 1;
    }
}
