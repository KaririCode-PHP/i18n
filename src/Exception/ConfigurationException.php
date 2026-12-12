<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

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
    public static function invalidOption(string $option, string $expected, mixed $given): self
    {
        return new self(
            I18nCode::InvalidOption,
            'Invalid i18n option ' . self::quote($option) . ": expected {$expected}, got " . get_debug_type($given),
        );
    }

    /**
     * @param list<string> $known
     */
    public static function unknownOption(string $option, array $known): self
    {
        return new self(I18nCode::UnknownOption, 'Unknown i18n option ' . self::quote($option) . '; known options: ' . implode(', ', $known));
    }
}
