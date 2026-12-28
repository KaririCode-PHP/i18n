<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Formatter;

use KaririCode\I18n\Exception\InvalidIcuPatternException;
use KaririCode\I18n\Contract\PluralRule;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: IcuMessageRenderer ────────────────────────────────────
// One rendering of one ICU pattern for CldrMessageFormatter.
// ─────────────────────────────────────────────────────────────────────

/**
 * One rendering of an ICU MessageFormat pattern: the recursive-descent
 * parser of CldrMessageFormatter with its cursor, so each method takes only
 * what changes between calls.
 *
 * Preconditions: built by CldrMessageFormatter::format(), one per call.
 *
 * Thread-safety: mutable (the cursor); never shared.
 *
 * Side effects: none; a malformed pattern, or one with more than 20 nested
 * plural or select arguments, raises FormatterException (9120).
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\IcuMessageRenderer;
 * use KaririCode\I18n\Core\Plural\CldrPluralEngine;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $renderer = new IcuMessageRenderer(
 *     '{n, plural, one {# order} other {# orders}}',
 *     ['n' => 1],
 *     Locale::of('en'),
 *     new CldrPluralEngine(),
 * );
 *
 * assert($renderer->render() === '1 order');
 * ```
 *
 * References: ADR-I18N-004, ADR-I18N-007 (why it exists); Spec V4.3.3 §13.
 * ARFA 1.3 P1: state confined to one rendering.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
final class IcuMessageRenderer
{
    /**
     * How many plural and select arguments may stand inside one another. A
     * branch is read once for each level above it, so the limit bounds the
     * time of a message.
     */
    private const int MAX_NESTING = 20;

    private int $position = 0;

    private readonly int $length;

    /**
     * @param array<array-key, mixed> $parameters
     */
    public function __construct(
        private readonly string $pattern,
        private readonly array $parameters,
        private readonly Locale $locale,
        private readonly PluralRule $pluralRule,
    ) {
        $this->length = strlen($pattern);
    }

    /**
     * @throws InvalidIcuPatternException I18N_9120 when the pattern is malformed or nests more than 20 plural or select arguments
     */
    public function render(): string
    {
        return $this->message(pound: null, depth: 0, emit: true);
    }

    // ── Parser/renderer ──────────────────────────────────────────────────

    /**
     * Render message text from the cursor.
     *
     * At depth 0 the message runs to the end of the pattern; deeper, it
     * stops before the '}' that closes the enclosing branch. With $emit
     * false the text is only parsed, which is how non-selected branches
     * are skipped with exactly the same lexing rules.
     *
     * @param string|null $pound Rendered "#", or null outside a plural branch
     */
    private function message(?string $pound, int $depth, bool $emit): string
    {
        $output = '';

        while ($this->position < $this->length) {
            $char = $this->pattern[$this->position];

            if ($char === '}') {
                if ($depth === 0) {
                    throw InvalidIcuPatternException::unmatchedClosingBrace($this->position);
                }

                return $emit ? $output : '';
            }

            $output .= $this->piece(char: $char, pound: $pound, depth: $depth, emit: $emit);
        }

        if ($depth > 0) {
            throw InvalidIcuPatternException::unterminatedBranch();
        }

        return $emit ? $output : '';
    }

    /**
     * The text of the piece that starts at the cursor: a quoted literal,
     * an argument, "#" inside a plural branch, or one plain character.
     */
    private function piece(string $char, ?string $pound, int $depth, bool $emit): string
    {
        if ($char === "'") {
            return $this->apostrophe($pound !== null);
        }

        if ($char === '{') {
            return $this->argument($depth, $emit);
        }

        ++$this->position;

        return $char === '#' && $pound !== null ? $pound : $char;
    }

    /**
     * ApostropheMode DOUBLE_OPTIONAL: "''" is one apostrophe; a single
     * apostrophe quotes only before '{', '}' or — inside a plural
     * branch — '#'; any other apostrophe is literal text.
     */
    private function apostrophe(bool $inPluralBranch): string
    {
        $next = $this->pattern[$this->position + 1] ?? '';

        if ($next === "'") {
            $this->position += 2;

            return "'";
        }

        ++$this->position;

        if ($next !== '{' && $next !== '}' && !($inPluralBranch && $next === '#')) {
            return "'";
        }

        return $this->quotedLiteral();
    }

    /**
     * Quoted literal: runs to the next single apostrophe (or the end).
     */
    private function quotedLiteral(): string
    {
        $literal = '';

        while ($this->position < $this->length) {
            if ($this->pattern[$this->position] !== "'") {
                $literal .= $this->pattern[$this->position];
                ++$this->position;

                continue;
            }

            if (($this->pattern[$this->position + 1] ?? '') !== "'") {
                ++$this->position;

                return $literal;
            }

            $literal .= "'";
            $this->position += 2;
        }

        return $literal;
    }

    /**
     * Parse one "{…}" argument at the cursor and render it when $emit.
     */
    private function argument(int $depth, bool $emit): string
    {
        ++$this->position;
        $name = $this->readToken() ?? throw InvalidIcuPatternException::argumentNameExpected($this->position);

        if ($this->consume('}')) {
            return $emit ? $this->renderValue($name) : '';
        }

        $this->expect(',');
        $type = $this->readToken() ?? throw InvalidIcuPatternException::argumentTypeExpected($this->position);

        if ($this->consume('}')) {
            return $emit ? $this->renderValue($name) : '';
        }

        $this->expect(',');

        return match ($type) {
            'plural' => $this->plural(name: $name, depth: $depth, emit: $emit),
            'select' => $this->select(name: $name, depth: $depth, emit: $emit),
            'selectordinal' => throw InvalidIcuPatternException::selectOrdinalNeedsIntl(),
            default => $this->skipStyle() . ($emit ? $this->renderValue($name) : ''),
        };
    }

    private function plural(string $name, int $depth, bool $emit): string
    {
        $offset = $this->pluralOffset();
        [$branches, $other] = $this->branches($depth, true);

        if (!$emit) {
            return '';
        }

        if (!array_key_exists($name, $this->parameters)) {
            return '{' . $name . '}';
        }

        $value = self::toNumber($this->parameters[$name]);
        $start = self::explicitBranch($branches, $value);

        if ($start === null) {
            $keyword = $this->pluralRule->categorize(self::subtract($value, $offset), $this->locale)->cldrKeyword();
            $start = $branches[$keyword] ?? $other;
        }

        return $this->branch(start: $start, pound: self::renderNumber(self::subtract($value, $offset)), depth: $depth);
    }

    /**
     * The "offset:N" of a plural argument, or 0.
     */
    private function pluralOffset(): int|float
    {
        $this->skipWhitespace();

        if (substr(string: $this->pattern, offset: $this->position, length: 7) !== 'offset:') {
            return 0;
        }

        $this->position += 7;
        $token = $this->readToken() ?? throw InvalidIcuPatternException::pluralOffsetExpected($this->position);

        if (!is_numeric($token)) {
            throw InvalidIcuPatternException::pluralOffsetNotANumber();
        }

        return self::toNumber($token);
    }

    /**
     * The offset of the first "=N" branch that matches the value, if any.
     *
     * @param array<array-key, int> $branches
     */
    private static function explicitBranch(array $branches, int|float $value): ?int
    {
        foreach ($branches as $selector => $branchStart) {
            $selector = (string) $selector;

            if (str_starts_with($selector, '=') && (float) substr($selector, 1) === (float) $value) {
                return $branchStart;
            }
        }

        return null;
    }

    private function select(string $name, int $depth, bool $emit): string
    {
        [$branches, $other] = $this->branches($depth, false);

        if (!$emit) {
            return '';
        }

        if (!array_key_exists($name, $this->parameters)) {
            return '{' . $name . '}';
        }

        return $this->branch(start: $branches[self::stringify($this->parameters[$name])] ?? $other, pound: null, depth: $depth);
    }

    /**
     * Render the branch that starts at $start, then put the cursor back
     * after the whole argument.
     */
    private function branch(int $start, ?string $pound, int $depth): string
    {
        $end = $this->position;
        $this->position = $start;
        $text = $this->message(pound: $pound, depth: $depth + 1, emit: true);
        $this->position = $end;

        return $text;
    }

    /**
     * Read "selector {branch}" pairs up to and including the argument's
     * closing '}'. Returns each selector's branch offset and, separately,
     * the offset of the mandatory "other" branch. A selector of digits, such
     * as "1", is an integer key: PHP stores it so.
     *
     * @return array{array<array-key, int>, int}
     */
    private function branches(int $depth, bool $plural): array
    {
        if ($depth >= self::MAX_NESTING) {
            throw InvalidIcuPatternException::nestedTooDeep(max: self::MAX_NESTING, offset: $this->position);
        }

        $branches = [];

        while (!$this->consume('}')) {
            $selector = $this->readToken() ?? throw InvalidIcuPatternException::selectorExpected($this->position);

            if (str_starts_with($selector, '=') && !is_numeric(substr($selector, 1))) {
                throw InvalidIcuPatternException::explicitValueNotANumber();
            }

            $this->expect('{');
            // ICU keeps the first branch of a repeated selector.
            $branches[$selector] ??= $this->position;

            // Skip the branch with the same lexing rules used to render it.
            $this->message(pound: $plural ? '' : null, depth: $depth + 1, emit: false);
            ++$this->position;
        }

        if (!isset($branches['other'])) {
            throw InvalidIcuPatternException::otherBranchMissing();
        }

        return [$branches, $branches['other']];
    }

    /**
     * Skip the style of a typed argument ("{n, number, integer}") up to and
     * including its closing '}'. Quoted text may contain braces.
     */
    private function skipStyle(): string
    {
        $nesting = 0;

        while ($this->position < $this->length) {
            $char = $this->pattern[$this->position];

            if ($char === "'") {
                $this->apostrophe(false);

                continue;
            }

            ++$this->position;

            if ($char === '}' && $nesting === 0) {
                return '';
            }

            $nesting += match ($char) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };
        }

        throw InvalidIcuPatternException::unterminatedStyle();
    }

    // ── Lexing helpers ───────────────────────────────────────────────────

    /** The next token, or null when there is none at the position; the caller names what it expected. */
    private function readToken(): ?string
    {
        $this->skipWhitespace();
        $start = $this->position;

        while ($this->position < $this->length && strpbrk($this->pattern[$this->position], " \t\r\n,{}'") === false) {
            ++$this->position;
        }

        if ($this->position === $start) {
            return null;
        }

        $token = substr(string: $this->pattern, offset: $start, length: $this->position - $start);
        $this->skipWhitespace();

        return $token;
    }

    private function consume(string $char): bool
    {
        $this->skipWhitespace();

        if (($this->pattern[$this->position] ?? '') !== $char) {
            return false;
        }

        ++$this->position;

        return true;
    }

    private function expect(string $char): void
    {
        if (!$this->consume($char)) {
            throw InvalidIcuPatternException::characterExpected(character: $char, offset: $this->position);
        }
    }

    private function skipWhitespace(): void
    {
        $this->position += strspn(string: $this->pattern, characters: " \t\r\n", offset: $this->position);
    }

    // ── Value rendering ──────────────────────────────────────────────────

    private function renderValue(string $name): string
    {
        return array_key_exists($name, $this->parameters)
            ? self::stringify($this->parameters[$name])
            : '{' . $name . '}';
    }

    private static function stringify(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            is_int($value), is_float($value) => self::renderNumber($value),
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
    private static function renderNumber(int|float $number): string
    {
        if (is_int($number) || !is_finite($number)) {
            return (string) $number;
        }

        $rendered = rtrim(rtrim(sprintf('%.3F', $number), '0'), '.');

        return $rendered === '-0' ? '0' : $rendered;
    }

    private static function subtract(int|float $minuend, int|float $subtrahend): int|float
    {
        return is_int($minuend) && is_int($subtrahend)
            ? $minuend - $subtrahend
            : (float) $minuend - (float) $subtrahend;
    }

    private static function toNumber(mixed $value): int|float
    {
        return match (true) {
            is_int($value), is_float($value) => $value,
            is_bool($value) => (int) $value,
            is_string($value) && is_numeric($value) => preg_match('/^\s*[+-]?\d+\s*\z/', $value) === 1
                ? (int) $value
                : (float) $value,
            default => 0,
        };
    }
}
