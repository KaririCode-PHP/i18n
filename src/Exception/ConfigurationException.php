<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: ConfigurationException ────────────────────────────────
// Configuration (9160–9169).
// ─────────────────────────────────────────────────────────────────────

/**
 * An i18n configuration the package refuses: an option whose value has
 * the wrong shape, or an option it does not know. One `catch` of it takes
 * every class of its block.
 *
 * InvalidOptionException (9160) and UnknownOptionException (9161)
 * implement it; both are of the Configuration family and name the option,
 * never its value.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface; no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Configuration\I18nConfiguration;
 * use KaririCode\I18n\Exception\I18nCode;
 *
 * try {
 *     I18nConfiguration::fromConfig(['locale' => 'en']);
 * } catch (\KaririCode\I18n\Exception\ConfigurationException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::UnknownOption);
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4 (Configuration
 * family).
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
interface ConfigurationException extends I18nException {}
