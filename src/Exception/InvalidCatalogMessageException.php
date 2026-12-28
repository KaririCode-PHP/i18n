<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidCatalogMessageException ────────────────────────
// A catalog message of a type the catalog cannot hold (9115).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a catalog entry whose message is not a string, a number or null.
 *
 * The message names the key and the type found, never the value.
 * Family Configuration; code 9115 (I18nCode::InvalidCatalogMessage).
 *
 * Preconditions: unsupportedType() takes the key and the type found.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Exception\InvalidCatalogMessageException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     new MessageCatalog(Locale::of('en'), 'messages', ['total' => new stdClass()]);
 * } catch (InvalidCatalogMessageException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->key === 'total' && $refused->type === 'stdClass');
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4 (Configuration
 * family).
 *
 * @api
 */
final class InvalidCatalogMessageException extends ConfigurationBase implements LoaderException
{
    /** The catalog key whose message has the wrong type. */
    public private(set) string $key = '';

    /** The debug type of what the file held instead. */
    public private(set) string $type = '';

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::InvalidCatalogMessage, message: $message, previous: $previous);
    }

    public static function unsupportedType(string $key, string $type): self
    {
        $invalid = new self(
            'Invalid translation message at key ' . self::quote($key) . ": expected string, int, float or null, got {$type}",
        );
        $invalid->key = $key;
        $invalid->type = $type;

        return $invalid;
    }
}
