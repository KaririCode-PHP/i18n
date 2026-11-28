<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\Provider\I18nServiceProvider;

// ── Integration: ConfiguratorBridge ──────────────────────────────────
// Builds a MessageTranslator from a KaririCode\Configurator "i18n" section.
// ARFA 1.3 P3 — reads config at startup, never at translation time.
// ─────────────────────────────────────────────────────────────────────

/**
 * Entry point for KaririCode\Configurator users.
 *
 * Accepts the "i18n" config section (options documented in
 * config/i18n.php and validated by I18nConfiguration) and delegates
 * to I18nServiceProvider, so both paths wire the same graph.
 * Zero hard dependency — a plain array is all it needs.
 */
final class ConfiguratorBridge
{
    /**
     * @param array<string, mixed> $config the "i18n" configuration section
     *
     * @throws ConfigurationException on an unknown option or a malformed value
     * @throws InvalidLocaleException on a malformed or unsupported locale
     */
    public static function build(array $config): MessageTranslator
    {
        return I18nServiceProvider::create($config)->translator();
    }
}
