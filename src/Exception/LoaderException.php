<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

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
    /** The catalog file or resource the loader read. */
    public private(set) ?string $path = null;

    /** The line of the file where parsing stopped. */
    public private(set) ?int $lineNumber = null;

    /** The catalog key whose message has the wrong type. */
    public private(set) ?string $key = null;

    /** The debug type of what the file held instead. */
    public private(set) ?string $type = null;

    /**
     * @deprecated 5.1.0 Private in 6.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function poLineNotQuoted(string $path, int $lineNumber): self
    {
        $failed = new self(I18nCode::CatalogParseError, 'Failed to parse translation file ' . self::quote($path) . ": line {$lineNumber} is not a quoted PO string");
        $failed->path = $path;
        $failed->lineNumber = $lineNumber;

        return $failed;
    }

    public static function jsonUnparseable(string $path, \JsonException $previous): self
    {
        $failed = new self(errorCode: I18nCode::CatalogParseError, message: 'Failed to parse translation file ' . self::quote($path) . ': invalid JSON; the parser\'s message is in the previous exception', previous: $previous);
        $failed->path = $path;

        return $failed;
    }

    public static function xmlUnparseable(string $path, int $lineNumber): self
    {
        $failed = new self(I18nCode::CatalogParseError, 'Failed to parse translation file ' . self::quote($path) . ": the XML is not well formed at line {$lineNumber}");
        $failed->path = $path;
        $failed->lineNumber = $lineNumber;

        return $failed;
    }

    public static function jsonRootNotAnObject(string $path, string $type): self
    {
        $invalid = new self(I18nCode::InvalidCatalogStructure, 'Invalid catalog structure in ' . self::quote($path) . ": JSON root must be an object, got {$type}");
        $invalid->path = $path;
        $invalid->type = $type;

        return $invalid;
    }

    public static function phpCatalogNotAnArray(string $path, string $type): self
    {
        $invalid = new self(I18nCode::InvalidCatalogStructure, 'Invalid catalog structure in ' . self::quote($path) . ": PHP file must return an array, got {$type}");
        $invalid->path = $path;
        $invalid->type = $type;

        return $invalid;
    }

    public static function invalidMessage(string $key, string $type): self
    {
        $invalid = new self(
            I18nCode::InvalidCatalogMessage,
            'Invalid translation message at key ' . self::quote($key) . ": expected string, int, float or null, got {$type}",
        );
        $invalid->key = $key;
        $invalid->type = $type;

        return $invalid;
    }

    public static function noLoaderFound(string $resource): self
    {
        $missing = new self(
            I18nCode::NoLoaderFound,
            'No loader supports ' . self::quote($resource) . '; register a compatible Loader in ChainLoader',
        );
        $missing->path = $resource;

        return $missing;
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use the named constructor of the format, such as poLineNotQuoted() or jsonUnparseable() (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function parseError(string $path, string $detail, ?\Throwable $previous = null): self
    {
        $failed = new self(errorCode: I18nCode::CatalogParseError, message: 'Failed to parse translation file ' . self::quote($path) . ": {$detail}", previous: $previous);
        $failed->path = $path;

        return $failed;
    }

    /**
     * @deprecated 5.1.0 Removed in 6.0.0: use jsonRootNotAnObject() or phpCatalogNotAnArray() (Specification 4.8.1 §8.4; ADR-I18N-009).
     */
    public static function invalidStructure(string $path, string $detail): self
    {
        $invalid = new self(I18nCode::InvalidCatalogStructure, 'Invalid catalog structure in ' . self::quote($path) . ": {$detail}");
        $invalid->path = $path;

        return $invalid;
    }
}
