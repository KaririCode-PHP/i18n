<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: ConfigurationException ────────────────────────────────
// Error codes I18N_9160–I18N_9169 (configuration errors).
// ─────────────────────────────────────────────────────────────────────

/**
 * Invalid I18n configuration, reported at bootstrap — never while
 * translating.
 */
final class ConfigurationException extends I18nException
{
    public static function invalidOption(string $option, string $expected, mixed $given): self
    {
        return new self(
            "Invalid i18n option \"{$option}\": expected {$expected}, got " . get_debug_type($given) . '.',
            'I18N_9160',
        );
    }

    /**
     * @param list<string> $known
     */
    public static function unknownOption(string $option, array $known): self
    {
        return new self(
            "Unknown i18n option \"{$option}\". Known options: " . implode(', ', $known) . '.',
            'I18N_9161',
        );
    }
}
