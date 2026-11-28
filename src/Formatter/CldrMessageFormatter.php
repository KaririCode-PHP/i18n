<?php

declare(strict_types=1);

namespace KaririCode\I18n\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Contract\PluralRule;
use KaririCode\I18n\Exception\FormatterException;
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
        $position = 0;

        return $this->formatMessage($template, $position, $parameters, $locale, null, 0, true);
    }

    #[\Override]
    public function supports(string $template): bool
    {
        return preg_match('/\{\s*\w+\s*,\s*(?:plural|select)\s*,/', $template) === 1
            && preg_match('/\{\s*\w+\s*,\s*selectordinal\s*[,}]/', $template) !== 1;
    }

    // ── Parser/renderer ──────────────────────────────────────────────────

    /**
     * Render message text starting at $position.
     *
     * At depth 0 the message runs to the end of the pattern; deeper, it
     * stops before the '}' that closes the enclosing branch. With $emit
     * false the text is only parsed, which is how non-selected branches
     * are skipped with exactly the same lexing rules.
     *
     * @param array<array-key, mixed> $parameters
     * @param string|null             $pound      Rendered "#", or null outside a plural branch
     */
    private function formatMessage(
        string $pattern,
        int &$position,
        array $parameters,
        Locale $locale,
        ?string $pound,
        int $depth,
        bool $emit,
    ): string {
        $output = '';
        $length = strlen($pattern);

        while ($position < $length) {
            $char = $pattern[$position];

            if ($char === "'") {
                $output .= $this->readApostrophe($pattern, $position, $pound !== null);
            } elseif ($char === '{') {
                $output .= $this->formatArgument($pattern, $position, $parameters, $locale, $depth, $emit);
            } elseif ($char === '}') {
                if ($depth === 0) {
                    throw FormatterException::icuPatternError($pattern, "unmatched '}' at offset {$position}");
                }

                return $emit ? $output : '';
            } elseif ($char === '#' && $pound !== null) {
                $output .= $pound;
                ++$position;
            } else {
                $output .= $char;
                ++$position;
            }
        }

        if ($depth > 0) {
            throw FormatterException::icuPatternError($pattern, 'unterminated plural/select branch');
        }

        return $emit ? $output : '';
    }

    /**
     * ApostropheMode DOUBLE_OPTIONAL: "''" is one apostrophe; a single
     * apostrophe quotes only before '{', '}' or — inside a plural
     * branch — '#'; any other apostrophe is literal text.
     */
    private function readApostrophe(string $pattern, int &$position, bool $inPluralBranch): string
    {
        $next = $pattern[$position + 1] ?? '';

        if ($next === "'") {
            $position += 2;

            return "'";
        }

        if ($next !== '{' && $next !== '}' && !($inPluralBranch && $next === '#')) {
            ++$position;

            return "'";
        }

        // Quoted literal: runs to the next single apostrophe (or the end).
        ++$position;
        $literal = '';
        $length = strlen($pattern);

        while ($position < $length) {
            if ($pattern[$position] === "'") {
                if (($pattern[$position + 1] ?? '') === "'") {
                    $literal .= "'";
                    $position += 2;

                    continue;
                }

                ++$position;

                return $literal;
            }

            $literal .= $pattern[$position];
            ++$position;
        }

        return $literal;
    }

    /**
     * Parse one "{…}" argument at $position and render it when $emit.
     *
     * @param array<array-key, mixed> $parameters
     */
    private function formatArgument(
        string $pattern,
        int &$position,
        array $parameters,
        Locale $locale,
        int $depth,
        bool $emit,
    ): string {
        ++$position;
        $name = $this->readToken($pattern, $position, 'argument name');

        if ($this->consume($pattern, $position, '}')) {
            return $emit ? $this->renderValue($name, $parameters) : '';
        }

        $this->expect($pattern, $position, ',');
        $type = $this->readToken($pattern, $position, 'argument type');

        if ($this->consume($pattern, $position, '}')) {
            return $emit ? $this->renderValue($name, $parameters) : '';
        }

        $this->expect($pattern, $position, ',');

        return match ($type) {
            'plural' => $this->formatPlural($pattern, $position, $name, $parameters, $locale, $depth, $emit),
            'select' => $this->formatSelect($pattern, $position, $name, $parameters, $locale, $depth, $emit),
            'selectordinal' => throw FormatterException::icuPatternError(
                $pattern,
                'selectordinal needs ordinal rules from ext-intl (IcuFormatter)',
            ),
            default => $this->skipStyle($pattern, $position) . ($emit ? $this->renderValue($name, $parameters) : ''),
        };
    }

    /**
     * @param array<array-key, mixed> $parameters
     */
    private function formatPlural(
        string $pattern,
        int &$position,
        string $name,
        array $parameters,
        Locale $locale,
        int $depth,
        bool $emit,
    ): string {
        $this->skipWhitespace($pattern, $position);
        $offset = 0;

        if (substr($pattern, $position, 7) === 'offset:') {
            $position += 7;
            $token = $this->readToken($pattern, $position, 'plural offset');

            if (!is_numeric($token)) {
                throw FormatterException::icuPatternError($pattern, "invalid plural offset \"{$token}\"");
            }

            $offset = $this->toNumber($token);
        }

        [$branches, $other] = $this->readBranches($pattern, $position, $locale, $depth, true);

        if (!$emit) {
            return '';
        }

        if (!array_key_exists($name, $parameters)) {
            return '{' . $name . '}';
        }

        $value = $this->toNumber($parameters[$name]);
        $start = null;

        foreach ($branches as $selector => $branchStart) {
            if (str_starts_with($selector, '=') && (float) substr($selector, 1) === (float) $value) {
                $start = $branchStart;
                break;
            }
        }

        if ($start === null) {
            $keyword = $this->pluralRule->categorize($this->subtract($value, $offset), $locale)->cldrKeyword();
            $start = $branches[$keyword] ?? $other;
        }

        return $this->formatMessage(
            $pattern,
            $start,
            $parameters,
            $locale,
            $this->renderNumber($this->subtract($value, $offset)),
            $depth + 1,
            true,
        );
    }

    /**
     * @param array<array-key, mixed> $parameters
     */
    private function formatSelect(
        string $pattern,
        int &$position,
        string $name,
        array $parameters,
        Locale $locale,
        int $depth,
        bool $emit,
    ): string {
        [$branches, $other] = $this->readBranches($pattern, $position, $locale, $depth, false);

        if (!$emit) {
            return '';
        }

        if (!array_key_exists($name, $parameters)) {
            return '{' . $name . '}';
        }

        $start = $branches[$this->stringify($parameters[$name])] ?? $other;

        return $this->formatMessage($pattern, $start, $parameters, $locale, null, $depth + 1, true);
    }

    /**
     * Read "selector {branch}" pairs up to and including the argument's
     * closing '}'. Returns each selector's branch offset and, separately,
     * the offset of the mandatory "other" branch.
     *
     * @return array{array<string, int>, int}
     */
    private function readBranches(string $pattern, int &$position, Locale $locale, int $depth, bool $plural): array
    {
        $branches = [];

        while (true) {
            if ($this->consume($pattern, $position, '}')) {
                break;
            }

            $selector = $this->readToken($pattern, $position, 'selector');

            if (str_starts_with($selector, '=') && !is_numeric(substr($selector, 1))) {
                throw FormatterException::icuPatternError($pattern, "invalid explicit value \"{$selector}\"");
            }

            $this->expect($pattern, $position, '{');
            // ICU keeps the first branch of a repeated selector.
            $branches[$selector] ??= $position;

            // Skip the branch with the same lexing rules used to render it.
            $this->formatMessage($pattern, $position, [], $locale, $plural ? '' : null, $depth + 1, false);
            ++$position;
        }

        if (!isset($branches['other'])) {
            throw FormatterException::icuPatternError($pattern, 'plural/select requires an "other" branch');
        }

        return [$branches, $branches['other']];
    }

    /**
     * Skip the style of a typed argument ("{n, number, integer}") up to and
     * including its closing '}'. Quoted text may contain braces.
     */
    private function skipStyle(string $pattern, int &$position): string
    {
        $nesting = 0;
        $length = strlen($pattern);

        while ($position < $length) {
            $char = $pattern[$position];

            if ($char === "'") {
                $this->readApostrophe($pattern, $position, false);

                continue;
            }

            ++$position;

            if ($char === '{') {
                ++$nesting;
            } elseif ($char === '}') {
                if ($nesting === 0) {
                    return '';
                }

                --$nesting;
            }
        }

        throw FormatterException::icuPatternError($pattern, 'unterminated argument style');
    }

    // ── Lexing helpers ───────────────────────────────────────────────────

    private function readToken(string $pattern, int &$position, string $what): string
    {
        $this->skipWhitespace($pattern, $position);
        $length = strlen($pattern);
        $start = $position;

        while ($position < $length && strpbrk($pattern[$position], " \t\r\n,{}'") === false) {
            ++$position;
        }

        if ($position === $start) {
            throw FormatterException::icuPatternError($pattern, "expected {$what} at offset {$start}");
        }

        $token = substr($pattern, $start, $position - $start);
        $this->skipWhitespace($pattern, $position);

        return $token;
    }

    private function consume(string $pattern, int &$position, string $char): bool
    {
        $this->skipWhitespace($pattern, $position);

        if (($pattern[$position] ?? '') !== $char) {
            return false;
        }

        ++$position;

        return true;
    }

    private function expect(string $pattern, int &$position, string $char): void
    {
        if (!$this->consume($pattern, $position, $char)) {
            throw FormatterException::icuPatternError($pattern, "expected '{$char}' at offset {$position}");
        }
    }

    private function skipWhitespace(string $pattern, int &$position): void
    {
        $position += strspn($pattern, " \t\r\n", $position);
    }

    // ── Value rendering ──────────────────────────────────────────────────

    /**
     * @param array<array-key, mixed> $parameters
     */
    private function renderValue(string $name, array $parameters): string
    {
        return array_key_exists($name, $parameters)
            ? $this->stringify($parameters[$name])
            : '{' . $name . '}';
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => $this->renderNumber($value),
            is_bool($value) => $value ? '1' : '0',
            $value instanceof \DateTimeInterface => $value->format(\DATE_ATOM),
            $value instanceof \Stringable => (string) $value,
            default => '',
        };
    }

    /**
     * Plain digits, at most three fraction digits — ICU's default decimal
     * format without the locale grouping separator.
     */
    private function renderNumber(int|float $number): string
    {
        if (is_int($number) || !is_finite($number)) {
            return (string) $number;
        }

        $rendered = rtrim(rtrim(sprintf('%.3F', $number), '0'), '.');

        return $rendered === '-0' ? '0' : $rendered;
    }

    private function subtract(int|float $minuend, int|float $subtrahend): int|float
    {
        return is_int($minuend) && is_int($subtrahend)
            ? $minuend - $subtrahend
            : (float) $minuend - (float) $subtrahend;
    }

    private function toNumber(mixed $value): int|float
    {
        return match (true) {
            is_int($value), is_float($value) => $value,
            is_bool($value) => (int) $value,
            is_string($value) && is_numeric($value) => preg_match('/^\s*[+-]?\d+\s*$/', $value) === 1
                ? (int) $value
                : (float) $value,
            default => 0,
        };
    }
}
