<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidIcuPatternException ────────────────────────────
// An ICU MessageFormat pattern that breaks a rule (9120).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects an ICU MessageFormat pattern that breaks one rule of the syntax.
 *
 * The message names the rule and the offset, never the pattern; ext-intl's
 * code is `$intlCode` (E-047).
 * Family Configuration; code 9120 (I18nCode::IcuPatternError).
 *
 * Preconditions: a named constructor per rule of the renderer, and
 * rejectedByIntl() for ext-intl.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
 * use KaririCode\I18n\Core\Plural\CldrPluralEngine;
 * use KaririCode\I18n\Exception\InvalidIcuPatternException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $formatter = new CldrMessageFormatter(new CldrPluralEngine());
 *
 * try {
 *     $formatter->format('{n, plural, one {#}}', ['n' => 1], Locale::of('en'));
 * } catch (InvalidIcuPatternException $refused) {
 * }
 *
 * assert(isset($refused) && str_contains($refused->getMessage(), '"other" branch'));
 * ```
 *
 * References: ADR-I18N-009, ADR-I18N-010; ICU MessageFormat
 * (unicode-org.github.io/icu/userguide/format_parse/messages).
 *
 * @api
 */
final class InvalidIcuPatternException extends ConfigurationBase implements FormatterException
{
    /** ICU's U_ARGUMENT_TYPE_MISMATCH: a pattern uses one argument with two types. */
    private const int ARGUMENT_TYPE_MISMATCH = 65804;

    /** Where in the pattern the renderer stopped. */
    public private(set) ?int $offset = null;

    /** The character the renderer expected at $offset. */
    public private(set) ?string $expected = null;

    /** The error code of ext-intl. */
    public private(set) ?int $intlCode = null;

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::IcuPatternError, message: $message, previous: $previous);
    }

    public static function unmatchedClosingBrace(int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: unmatched '}' at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function unterminatedBranch(): self
    {
        return new self('ICU MessageFormat pattern error: unterminated plural/select branch');
    }

    public static function selectOrdinalNeedsIntl(): self
    {
        return new self('ICU MessageFormat pattern error: selectordinal needs ordinal rules from ext-intl (IcuFormatter)');
    }

    public static function pluralOffsetNotANumber(): self
    {
        return new self('ICU MessageFormat pattern error: the plural offset is not a number');
    }

    public static function explicitValueNotANumber(): self
    {
        return new self('ICU MessageFormat pattern error: an explicit value is not "=" followed by a number');
    }

    public static function otherBranchMissing(): self
    {
        return new self('ICU MessageFormat pattern error: plural/select requires an "other" branch');
    }

    public static function unterminatedStyle(): self
    {
        return new self('ICU MessageFormat pattern error: unterminated argument style');
    }

    public static function argumentNameExpected(int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: expected argument name at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function argumentTypeExpected(int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: expected argument type at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function pluralOffsetExpected(int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: expected plural offset at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function selectorExpected(int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: expected selector at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    /**
     * Only the pure PHP renderer has this limit; ext-intl nests deeper.
     */
    public static function nestedTooDeep(int $max, int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: more than {$max} nested plural or select arguments at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function characterExpected(string $character, int $offset): self
    {
        $error = new self("ICU MessageFormat pattern error: expected '{$character}' at offset {$offset}");
        $error->expected = $character;
        $error->offset = $offset;

        return $error;
    }

    public static function rejectedByIntl(int $intlCode): self
    {
        $rule = $intlCode === self::ARGUMENT_TYPE_MISMATCH
            ? ': an argument has two types; inside a plural write # or {name, number}'
            : '';
        $error = new self("ICU MessageFormat pattern error: ext-intl rejected the pattern (code: {$intlCode}){$rule}");
        $error->intlCode = $intlCode;

        return $error;
    }
}
