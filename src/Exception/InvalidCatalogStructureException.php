<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidCatalogStructureException ──────────────────────
// A translation file of the wrong shape (9113).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a translation file that parses but does not hold a map of messages.
 *
 * The message names the file and the type it found, never the content.
 * Family Configuration; code 9113 (I18nCode::InvalidCatalogStructure).
 *
 * Preconditions: each named constructor takes the path of the file and the
 * type found.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example: `(new PhpLoader())->load('lang/pt.php', Locale::of('pt'),
 * 'messages')` on a file that returns 'x' throws
 * phpCatalogNotAnArray('lang/pt.php', 'string').
 *
 * References: ADR-I18N-008, ADR-I18N-009, ADR-I18N-010; Spec V4.3.3 §8.4
 * (Configuration family).
 *
 * @api
 */
final class InvalidCatalogStructureException extends ConfigurationBase implements LoaderException
{
    /** The catalog file or resource the loader read. */
    public private(set) string $path = '';

    /** The debug type of what the file held instead. */
    public private(set) string $type = '';

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::InvalidCatalogStructure, message: $message, previous: $previous);
    }

    public static function jsonRootNotAnObject(string $path, string $type): self
    {
        $invalid = new self('Invalid catalog structure in ' . self::quote($path) . ": JSON root must be an object, got {$type}");
        $invalid->path = $path;
        $invalid->type = $type;

        return $invalid;
    }

    public static function phpCatalogNotAnArray(string $path, string $type): self
    {
        $invalid = new self('Invalid catalog structure in ' . self::quote($path) . ": PHP file must return an array, got {$type}");
        $invalid->path = $path;
        $invalid->type = $type;

        return $invalid;
    }
}
