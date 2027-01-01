<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidOptionException ────────────────────────────────
// An i18n option whose value has the wrong shape (9160).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects an i18n option whose value has the wrong shape.
 *
 * The message names the option and the type it got, never the value (E-047).
 * Family Configuration; code 9160 (I18nCode::InvalidOption).
 *
 * Preconditions: one named constructor per option rule; each takes the value
 * it rejected, kept only as its type.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Configuration\I18nConfiguration;
 * use KaririCode\I18n\Exception\InvalidOptionException;
 *
 * try {
 *     I18nConfiguration::fromConfig(['default_locale' => 42]);
 * } catch (InvalidOptionException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->option === 'default_locale' && $refused->givenType === 'int');
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-009, ADR-I18N-010; Spec V4.3.3 §8.4
 * (Configuration family).
 *
 * @api
 */
final class InvalidOptionException extends ConfigurationBase implements ConfigurationException
{
    /** The option whose value is wrong. */
    public private(set) ?string $option = null;

    /** The debug type of the value the option was given. */
    public private(set) ?string $givenType = null;

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::InvalidOption, message: $message, previous: $previous);
    }

    public static function notANonEmptyString(string $option, mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . self::quote($option) . ': expected a non-empty string, got ' . get_debug_type($given));
        $invalid->option = $option;
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function notALocaleList(string $option, mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . self::quote($option) . ': expected a non-empty list of locale tags, got ' . get_debug_type($given));
        $invalid->option = $option;
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function fallbackModeNotACase(mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . '"fallback_mode"' . ': expected a FallbackMode case or case name, got ' . get_debug_type($given));
        $invalid->option = 'fallback_mode';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function translationPathsNotAMap(mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . '"translation_paths"' . ': expected a map of locale → domain → path, got ' . get_debug_type($given));
        $invalid->option = 'translation_paths';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function translationPathNotAString(mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . '"translation_paths"' . ': expected domain → path strings, got ' . get_debug_type($given));
        $invalid->option = 'translation_paths';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function customFallbacksNotAMap(mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . '"custom_fallbacks"' . ': expected a map of locale → list of locales, got ' . get_debug_type($given));
        $invalid->option = 'custom_fallbacks';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function customFallbackNotATag(mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . '"custom_fallbacks"' . ': expected locale tag strings, got ' . get_debug_type($given));
        $invalid->option = 'custom_fallbacks';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function eventListenersNotCallables(mixed $given): self
    {
        $invalid = new self('Invalid i18n option ' . '"event_listeners"' . ': expected a list of callables, got ' . get_debug_type($given));
        $invalid->option = 'event_listeners';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }

    public static function varyNotFieldNames(mixed $given): self
    {
        $invalid = new self('Invalid i18n option "vary": expected true, false or a list of HTTP field names, got ' . get_debug_type($given));
        $invalid->option = 'vary';
        $invalid->givenType = get_debug_type($given);

        return $invalid;
    }
}
