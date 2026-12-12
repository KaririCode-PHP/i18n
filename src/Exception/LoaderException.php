<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: LoaderException ───────────────────────────────────────
// A catalog that cannot be parsed or has no loader (9111–9119).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a catalog the application ships: a file that does not parse, a
 * structure that is not a message map, a message that is not text, or a
 * resource no registered loader supports.
 *
 * Preconditions: built only through its named constructors; paths and
 * keys come from the application's configuration and catalogs.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $catalog = ChainLoader::withDefaults()->load($path, $locale, 'messages');
 *     } catch (LoaderException $e) {
 *         $broken = $e->errorCode === I18nCode::CatalogParseError;
 *     }
 *
 * References: SPEC-I18N-002, ADR-I18N-008; Spec V4.3.3 §8.4
 * (Configuration family). ARFA 1.3 P5: coded failures.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
final class LoaderException extends ConfigurationBase implements I18nException
{
    public static function parseError(string $path, string $detail, ?\Throwable $previous = null): self
    {
        return new self(errorCode: I18nCode::CatalogParseError, message: 'Failed to parse translation file ' . self::quote($path) . ": {$detail}", previous: $previous);
    }

    public static function invalidStructure(string $path, string $detail): self
    {
        return new self(I18nCode::InvalidCatalogStructure, 'Invalid catalog structure in ' . self::quote($path) . ": {$detail}");
    }

    public static function invalidMessage(string $key, string $type): self
    {
        return new self(
            I18nCode::InvalidCatalogMessage,
            'Invalid translation message at key ' . self::quote($key) . ": expected string, int, float or null, got {$type}",
        );
    }

    public static function noLoaderFound(string $resource): self
    {
        return new self(
            I18nCode::NoLoaderFound,
            'No loader supports ' . self::quote($resource) . '; register a compatible Loader in ChainLoader',
        );
    }
}
