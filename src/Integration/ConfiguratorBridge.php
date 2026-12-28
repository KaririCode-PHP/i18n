<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Exception\ConfigurationException;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\Provider\I18nServiceProvider;

// ── Integration: ConfiguratorBridge ──────────────────────────────────
// Builds a MessageTranslator from a KaririCode\Configurator "i18n" section.
// Reads configuration at startup, never at translation time.
// ─────────────────────────────────────────────────────────────────────

/**
 * The entry point for kariricode/configurator users: takes the "i18n"
 * configuration section (options documented in config/i18n.php, validated
 * by I18nConfiguration) and returns the translator I18nServiceProvider
 * wires, so both paths build the same graph.
 *
 * Preconditions: the section is a plain array.
 *
 * Thread-safety: stateless.
 *
 * Side effects: those of I18nServiceProvider::create() (catalog paths are
 * checked against the loaders).
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Integration\ConfiguratorBridge;
 *
 * $translator = ConfiguratorBridge::build([
 *     'default_locale' => 'pt-BR',
 *     'supported_locales' => ['pt-BR'],
 * ]);
 *
 * assert($translator->locale()->tag === 'pt-BR');
 * assert($translator->trans('Olá, {name}', ['name' => 'Ana']) === 'Olá, Ana');
 * ```
 *
 * References: ADR-I18N-005; Spec V4.3.3 §5. ARFA 1.3 P4: a plain array, no
 * hard dependency.
 *
 * @see https://github.com/KaririCode-PHP/configurator
 *
 * @api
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
