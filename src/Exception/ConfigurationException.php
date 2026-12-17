<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: ConfigurationException ────────────────────────────────
// A malformed or unknown i18n option (9160–9169).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects the i18n configuration array: an option whose value has the
 * wrong shape, or an option the package does not know. The message names
 * the option and the type it got, never the value (E-047).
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
 *         $configuration = I18nConfiguration::fromConfig($config['i18n']);
 *     } catch (ConfigurationException $e) {
 *         $unknown = $e->errorCode === I18nCode::UnknownOption;
 *     }
 *
 * References: ADR-I18N-008; Spec V4.3.3 §8.4 (Configuration family).
 * ARFA 1.3 P5: coded failures.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
final class ConfigurationException extends ConfigurationBase implements I18nException
{
    /** The option whose value is wrong. */
    public private(set) ?string $option = null;

    /** The debug type of the value the option was given. */
    public private(set) ?string $givenType = null;

    /** @var list<string> The options the configuration knows, for an unknown one. */
    public private(set) array $known = [];

    /**
     * @deprecated 5.1.0 Private in 6.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function optionNotANonEmptyString(string $option, mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . self::quote($option) . ': expected a non-empty string, got ' . get_debug_type($given));
        $invalid->option = $option;
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function optionNotALocaleList(string $option, mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . self::quote($option) . ': expected a non-empty list of locale tags, got ' . get_debug_type($given));
        $invalid->option = $option;
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function fallbackModeInvalid(mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . '"fallback_mode"' . ': expected a FallbackMode case or case name, got ' . get_debug_type($given));
        $invalid->option = 'fallback_mode';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function translationPathsNotAMap(mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . '"translation_paths"' . ': expected a map of locale → domain → path, got ' . get_debug_type($given));
        $invalid->option = 'translation_paths';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function translationPathNotAString(mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . '"translation_paths"' . ': expected domain → path strings, got ' . get_debug_type($given));
        $invalid->option = 'translation_paths';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function customFallbacksNotAMap(mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . '"custom_fallbacks"' . ': expected a map of locale → list of locales, got ' . get_debug_type($given));
        $invalid->option = 'custom_fallbacks';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function customFallbackNotATag(mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . '"custom_fallbacks"' . ': expected locale tag strings, got ' . get_debug_type($given));
        $invalid->option = 'custom_fallbacks';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function eventListenersNotCallables(mixed $given): self
    {
        $invalid = new self(I18nCode::InvalidOption, 'Invalid i18n option ' . '"event_listeners"' . ': expected a list of callables, got ' . get_debug_type($given));
        $invalid->option = 'event_listeners';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    /**
     * @param list<string> $known
     */
    public static function optionUnknown(array $known): self
    {
        $unknown = new self(I18nCode::UnknownOption, 'Unknown i18n option; known options: ' . implode(', ', $known));
        $unknown->known = $known;

        return $unknown;
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use the named constructor of the option, such as optionNotANonEmptyString() (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function invalidOption(string $option, string $expected, mixed $given): self
    {
        $invalid = new self(
            I18nCode::InvalidOption,
            'Invalid i18n option ' . self::quote($option) . ": expected {$expected}, got " . get_debug_type($given),
        );
        $invalid->option = $option;
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use optionUnknown(), which does not repeat the rejected option (Specification 4.8.1 §8.4, E-047; ADR-I18N-009).
     *
     * @param list<string> $known
     */
    public static function unknownOption(string $option, array $known): self
    {
        $unknown = new self(I18nCode::UnknownOption, 'Unknown i18n option ' . self::quote($option) . '; known options: ' . implode(', ', $known));
        $unknown->known = $known;

        return $unknown;
    }
}
