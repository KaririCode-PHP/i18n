<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: UnknownOptionException ────────────────────────────────
// An i18n option the package does not know (9161).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects an i18n option the package does not know.
 *
 * The message lists the known options and never repeats the unknown one
 * (E-047).
 * Family Configuration; code 9161 (I18nCode::UnknownOption).
 *
 * Preconditions: notAmong() takes the known options.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Configuration\I18nConfiguration;
 * use KaririCode\I18n\Exception\UnknownOptionException;
 *
 * try {
 *     I18nConfiguration::fromConfig(['locale' => 'en']);
 * } catch (UnknownOptionException $refused) {
 * }
 *
 * assert(isset($refused) && in_array('default_locale', $refused->known, true));
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-009, ADR-I18N-010; Spec V4.3.3 §8.4
 * (Configuration family).
 *
 * @api
 */
final class UnknownOptionException extends ConfigurationBase implements ConfigurationException
{
    /** @var list<string> The options the configuration knows, for an unknown one. */
    public private(set) array $known = [];

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::UnknownOption, message: $message, previous: $previous);
    }

    /**
     * @param list<string> $known
     */
    public static function notAmong(array $known): self
    {
        $unknown = new self('Unknown i18n option; known options: ' . implode(', ', $known));
        $unknown->known = $known;

        return $unknown;
    }
}
