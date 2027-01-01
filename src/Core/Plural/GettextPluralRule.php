<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Plural;

// ── Plural: GettextPluralRule ────────────────────────────────────────
// The C expression of a Plural-Forms header, read without eval().
// ─────────────────────────────────────────────────────────────────────

/**
 * Says which plural form of a gettext entry a count takes, by the rule that
 * the file itself gives in its header:
 *
 *   Plural-Forms: nplurals=2; plural=(n > 1);
 *
 * The expression has the operators of C that gettext allows: ?:, ||, &&, ==,
 * !=, <, >, <=, >=, +, -, *, /, %, ! and parentheses, over whole numbers and
 * n. It is put in postfix order once and worked out for each count on a
 * stack, so nothing in the file is ever run as PHP.
 *
 * Preconditions: of() gives null for a header without a rule, or with one
 * that does not parse or has more than 1,000 characters. gettext defines the
 * rule for whole numbers; a count with a fraction goes through the same
 * comparisons, and a negative one counts without its sign.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Plural\GettextPluralRule;
 *
 * $rule = GettextPluralRule::of('nplurals=3; plural=(n==1 ? 0 : n>=2 && n<=4 ? 1 : 2);');
 *
 * assert($rule !== null);
 * assert(array_map($rule->formFor(...), [1, 3, 5]) === [0, 1, 2]);
 * assert(GettextPluralRule::of('nplurals=INTEGER; plural=EXPRESSION;') === null);
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P4: no ext-gettext.
 *
 * @see https://www.gnu.org/software/gettext/manual/html_node/Plural-forms.html
 *
 * @internal Shared by GetTextLoader and MessageResolver.
 */
final readonly class GettextPluralRule
{
    private const string HEADER = '/nplurals\s*=\s*([1-9]\d?)\s*;\s*plural\s*=\s*([^;]{1,1000})/';

    /** The longer operators first, so "<=" is not read as "<". */
    private const string TOKEN = '/(\d+|n|&&|\|\||[<>=!]=|[-+*\/%<>!?:()])/';

    /** An operand (x) after any "(" and "!", then any ")", and an operator (o) between two of them. */
    private const string SHAPE = '/\A(?:[(!]*x\)*o)*[(!]*x\)*\z/';

    /** What binds more has the higher number; "?:" is a complete conditional, "?" one that waits for its ":". */
    private const array BINDS = [
        '!' => 7, '*' => 6, '/' => 6, '%' => 6, '+' => 5, '-' => 5, '<' => 4, '>' => 4, '<=' => 4, '>=' => 4,
        '==' => 3, '!=' => 3, '&&' => 2, '||' => 1, '?:' => 0, '?' => -1, '(' => -1,
    ];

    /** @param list<string> $steps numbers, "n" and operators, in postfix order */
    private function __construct(
        private int $forms,
        private array $steps,
    ) {}

    /** The rule of a Plural-Forms header, with or without its name; null when it has none that parses. */
    public static function of(string $header): ?self
    {
        if (preg_match(pattern: self::HEADER, subject: $header, matches: $rule) !== 1) {
            return null;
        }

        $tokens = self::tokens($rule[2]);
        $shape = implode('', array_map(self::shapeOf(...), $tokens));
        $steps = preg_match(self::SHAPE, $shape) === 1 ? self::postfix($tokens) : null;

        return $steps === null ? null : new self((int) $rule[1], $steps);
    }

    /** The number of the form for the count, from 0; the first one when the rule gives a number the file does not have. */
    public function formFor(int|float $count): int
    {
        $n = is_finite((float) $count) ? abs((float) $count) : 0.0;
        $values = [];

        foreach ($this->steps as $step) {
            $values[] = match (true) {
                $step === 'n' => $n,
                ctype_digit($step) => (float) $step,
                $step === '?:' => self::chosen(else: self::last($values), then: self::last($values), condition: self::last($values)),
                default => self::worked(operator: $step, right: self::last($values), left: self::last($values)),
            };
        }

        $form = (int) ($values[0] ?? 0.0);

        return $form < $this->forms ? max(0, $form) : 0;
    }

    /** @return list<string> the tokens of the expression; what is none of them stays as it is, and has no shape */
    private static function tokens(string $expression): array
    {
        $parts = preg_split(pattern: self::TOKEN, subject: $expression, flags: \PREG_SPLIT_DELIM_CAPTURE);

        return array_values(array_filter(array_map(trim(...), $parts === false ? [] : $parts), static fn(string $part): bool => $part !== ''));
    }

    private static function shapeOf(string $token): string
    {
        return match (true) {
            $token === 'n' || ctype_digit($token) => 'x',
            $token === '(' || $token === ')' || $token === '!' => $token,
            isset(self::BINDS[$token]) || $token === ':' => 'o',
            default => '-',
        };
    }

    /**
     * The expression in postfix order, by the shunting yard algorithm, or
     * null when a parenthesis or a part of a conditional has no other half.
     *
     * @param list<string> $tokens
     *
     * @return list<string>|null
     */
    private static function postfix(array $tokens): ?array
    {
        $steps = [];
        $waiting = ['('];

        foreach ([...$tokens, ')'] as $token) {
            if ($token === 'n' || ctype_digit($token)) {
                $steps[] = $token;

                continue;
            }

            foreach (self::released($token, $waiting) as $operator) {
                $steps[] = $operator;
            }

            if (!self::waits($token, $waiting)) {
                return null;
            }
        }

        return $waiting === [] ? $steps : null;
    }

    /**
     * The waiting operators that bind more than the token, taken off the stack; "!x" becomes "x == 0".
     *
     * @param list<string> $waiting
     *
     * @return list<string>
     */
    private static function released(string $token, array &$waiting): array
    {
        $least = match ($token) {
            '(', '!' => \PHP_INT_MAX, // what waits needs the operand that they begin
            ':', ')' => 0,
            '?' => 1,                 // a conditional in "else" ends after the one that begins here
            default => self::BINDS[$token],
        };
        $released = [];

        while ($waiting !== [] && self::BINDS[$waiting[array_key_last($waiting)]] >= $least) {
            $operator = array_pop($waiting);
            array_push($released, ...($operator === '!' ? ['0', '=='] : [$operator]));
        }

        return $released;
    }

    /**
     * Put the token on the stack, or end there what a ":" or a ")" ends; false when that does not wait.
     *
     * @param list<string> $waiting
     */
    private static function waits(string $token, array &$waiting): bool
    {
        if ($token === ')') {
            return array_pop($waiting) === '(';
        }

        if ($token === ':' && array_pop($waiting) !== '?') {
            return false;
        }

        $waiting[] = $token === ':' ? '?:' : $token;

        return true;
    }

    /** @param list<float> $values */
    private static function last(array &$values): float
    {
        return array_pop($values) ?? 0.0;
    }

    private static function chosen(float $else, float $then, float $condition): float
    {
        return $condition === 0.0 ? $else : $then;
    }

    private static function worked(string $operator, float $right, float $left): float
    {
        return match ($operator) {
            '+' => $left + $right,
            '-' => $left - $right,
            '*' => $left * $right,
            '/' => $right === 0.0 ? 0.0 : floor($left / $right),
            '%' => $right === 0.0 ? 0.0 : fmod($left, $right),
            default => self::holds(operator: $operator, left: $left, right: $right) ? 1.0 : 0.0,
        };
    }

    private static function holds(string $operator, float $left, float $right): bool
    {
        return match ($operator) {
            '==' => $left === $right,
            '!=' => $left !== $right,
            '<' => $left < $right,
            '>' => $left > $right,
            '<=' => $left <= $right,
            '>=' => $left >= $right,
            '&&' => $left !== 0.0 && $right !== 0.0,
            default => $left !== 0.0 || $right !== 0.0,
        };
    }
}
