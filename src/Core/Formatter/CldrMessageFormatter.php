<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Contract\PluralRule;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: CldrMessageFormatter ──────────────────────────────────
// Pure PHP ICU MessageFormat subset: plural, select, '#', quoting.
// Used by ChainFormatter when ext-intl is absent (ADR-I18N-004).
// Reference: https://unicode-org.github.io/icu/userguide/format_parse/messages/
// ─────────────────────────────────────────────────────────────────────

/**
 * Renders ICU MessageFormat plural and select patterns without ext-intl. In
 * the languages of CldrPluralEngine, a plural or select that IcuFormatter
 * accepts gives the same text here, with plain digits:
 *
 *   {count, plural, one {# item} other {# items}}
 *   {count, plural, offset:1 =0 {nobody} one {# other} other {# others}}
 *   {gender, select, female {She} other {They}}
 *   L''utilisateur — '' is an apostrophe; '{' … '}' quote syntax chars
 *
 * It follows ICU's MessagePattern grammar with ApostropheMode
 * DOUBLE_OPTIONAL and ICU's semantics, which the parity suite checks
 * against ext-intl: an explicit "=N" beats the CLDR keyword and ignores the
 * offset; "#" is (value − offset), only directly inside a plural branch; a
 * missing argument renders as "{name}"; numeric strings count as numbers,
 * other plural values as 0; plural and select need an "other" branch.
 * Numbers render as plain digits ("1000", "1.5", at most three fraction
 * digits), and a typed argument such as {d, date} as its plain value: the
 * formats of a locale need ICU data. selectordinal needs ordinal rules:
 * supports() declines it and format() rejects it.
 *
 * Preconditions: format() receives templates supports() accepts, with at
 * most 20 plural or select arguments inside one another; a deeper template
 * raises FormatterException (9120). ext-intl has no such limit.
 *
 * Thread-safety: holds only its plural rule; each call parses with its own
 * IcuMessageRenderer.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
 * use KaririCode\I18n\Core\Plural\CldrPluralEngine;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $formatter = new CldrMessageFormatter(new CldrPluralEngine());
 * $pattern = '{n, plural, =0 {no files} one {# file} other {# files}}';
 *
 * assert($formatter->format($pattern, ['n' => 0], Locale::of('en')) === 'no files');
 * assert($formatter->format($pattern, ['n' => 2], Locale::of('en')) === '2 files');
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: no dependency on
 * ext-intl or transport.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
final class CldrMessageFormatter implements Formatter
{
    public function __construct(
        private readonly PluralRule $pluralRule,
    ) {}

    #[\Override]
    public function format(string $template, array $parameters, Locale $locale): string
    {
        return new IcuMessageRenderer(pattern: $template, parameters: $parameters, locale: $locale, pluralRule: $this->pluralRule)->render();
    }

    #[\Override]
    public function supports(string $template): bool
    {
        return preg_match('/\{\s*\w+\s*,\s*(?:plural|select)\s*,/', $template) === 1
            && preg_match('/\{\s*\w+\s*,\s*selectordinal\s*[,}]/', $template) !== 1;
    }
}
