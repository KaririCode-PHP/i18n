<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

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
    /** Where in the pattern the renderer stopped. */
    public private(set) ?int $offset = null;

    /** The character the renderer expected at $offset. */
    public private(set) ?string $expected = null;

    /** The error code of ext-intl. */
    public private(set) ?int $intlCode = null;

    /**
     * @deprecated 5.1.0 Private in 6.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function icuUnmatchedClosingBrace(int $offset): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: unmatched '}' at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function icuUnterminatedBranch(): self
    {
        return new self(I18nCode::IcuPatternError, 'ICU MessageFormat pattern error: unterminated plural/select branch');
    }

    public static function icuSelectOrdinalNeedsIntl(): self
    {
        return new self(I18nCode::IcuPatternError, 'ICU MessageFormat pattern error: selectordinal needs ordinal rules from ext-intl (IcuFormatter)');
    }

    public static function icuPluralOffsetNotANumber(): self
    {
        return new self(I18nCode::IcuPatternError, 'ICU MessageFormat pattern error: the plural offset is not a number');
    }

    public static function icuExplicitValueNotANumber(): self
    {
        return new self(I18nCode::IcuPatternError, 'ICU MessageFormat pattern error: an explicit value is not "=" followed by a number');
    }

    public static function icuOtherBranchMissing(): self
    {
        return new self(I18nCode::IcuPatternError, 'ICU MessageFormat pattern error: plural/select requires an "other" branch');
    }

    public static function icuUnterminatedStyle(): self
    {
        return new self(I18nCode::IcuPatternError, 'ICU MessageFormat pattern error: unterminated argument style');
    }

    public static function icuArgumentNameExpected(int $offset): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: expected argument name at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function icuArgumentTypeExpected(int $offset): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: expected argument type at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function icuPluralOffsetExpected(int $offset): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: expected plural offset at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function icuSelectorExpected(int $offset): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: expected selector at offset {$offset}");
        $error->offset = $offset;

        return $error;
    }

    public static function icuCharacterExpected(string $character, int $offset): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: expected '{$character}' at offset {$offset}");
        $error->expected = $character;
        $error->offset = $offset;

        return $error;
    }

    public static function icuPatternRejected(int $intlCode): self
    {
        $error = new self(I18nCode::IcuPatternError, "ICU MessageFormat pattern error: ext-intl rejected the pattern (code: {$intlCode})");
        $error->intlCode = $intlCode;

        return $error;
    }

    public static function extIntlRequired(): self
    {
        return new self(
            I18nCode::IntlExtensionRequired,
            'IcuFormatter requires ext-intl; install the intl extension or use SimpleFormatter for {placeholder} patterns',
        );
    }

    public static function templateUnsupported(): self
    {
        return new self(I18nCode::NoFormatterFound, 'No formatter supports the template; register one in ChainFormatter');
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use the named constructor of the rule, such as icuOtherBranchMissing(), which does not repeat the pattern (E-047) (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function icuPatternError(string $pattern, string $detail, ?\Throwable $previous = null): self
    {
        return new self(errorCode: I18nCode::IcuPatternError, message: 'ICU MessageFormat pattern error in ' . self::quote($pattern) . ": {$detail}", previous: $previous);
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use templateUnsupported(), which does not repeat the template (E-047) (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function unknownFormatter(string $template): self
    {
        return new self(I18nCode::NoFormatterFound, 'No formatter supports the template ' . self::quote($template));
    }
}
