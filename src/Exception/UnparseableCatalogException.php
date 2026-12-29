<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: UnparseableCatalogException ───────────────────────────
// A translation file its loader cannot parse (9111).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a translation file whose PO, JSON or XML syntax its loader cannot
 * parse.
 *
 * The message names the file and the line, never its content; the JSON
 * parser's own failure is the previous exception (E-047).
 * Family Configuration; code 9111 (I18nCode::CatalogParseError).
 *
 * Preconditions: each named constructor takes the path of the file.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\GetTextLoader;
 * use KaririCode\I18n\Exception\UnparseableCatalogException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-bad-' . getmypid() . '.po';
 * file_put_contents($path, "msgid Pay\n");
 *
 * try {
 *     new GetTextLoader()->load($path, Locale::of('pt'), 'messages');
 * } catch (UnparseableCatalogException $refused) {
 * }
 * unlink($path);
 *
 * assert(isset($refused) && $refused->lineNumber === 1);
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-009, ADR-I18N-010; GNU gettext PO
 * format; RFC 8259.
 *
 * @api
 */
final class UnparseableCatalogException extends ConfigurationBase implements LoaderException
{
    /** The catalog file or resource the loader read. */
    public private(set) string $path = '';

    /** The line of the file where parsing stopped. */
    public private(set) ?int $lineNumber = null;

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::CatalogParseError, message: $message, previous: $previous);
    }

    public static function poLineNotQuoted(string $path, int $lineNumber): self
    {
        $failed = new self('Failed to parse translation file ' . self::quote($path) . ": line {$lineNumber} is not a quoted PO string");
        $failed->path = $path;
        $failed->lineNumber = $lineNumber;

        return $failed;
    }

    public static function invalidJson(string $path, \JsonException $previous): self
    {
        $failed = new self(message: 'Failed to parse translation file ' . self::quote($path) . ': invalid JSON; the parser\'s message is in the previous exception', previous: $previous);
        $failed->path = $path;

        return $failed;
    }

    public static function malformedXml(string $path, int $lineNumber): self
    {
        $failed = new self('Failed to parse translation file ' . self::quote($path) . ": the XML is not well formed at line {$lineNumber}");
        $failed->path = $path;
        $failed->lineNumber = $lineNumber;

        return $failed;
    }

    public static function documentTypeDeclared(string $path): self
    {
        $failed = new self('Failed to parse translation file ' . self::quote($path) . ': it declares a document type (<!DOCTYPE>); remove the declaration');
        $failed->path = $path;

        return $failed;
    }
}
