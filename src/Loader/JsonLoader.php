<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: JsonLoader ───────────────────────────────────────────────

/**
 * Loads translations from JSON files.
 *
 * Supports both flat and nested JSON objects.
 * Nested objects are flattened to dot-notation by MessageCatalogImpl.
 *
 * File format:
 * ```json
 * {
 *   "welcome": "Welcome, {name}!",
 *   "errors": {
 *     "required": "{field} is required."
 *   }
 * }
 * ```
 *
 * JSON is the preferred format for JavaScript/TypeScript
 * shared translation keys and for SaaS multi-tenant catalogs
 * stored in object storage (S3, GCS).
 */
final class JsonLoader implements Loader
{
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);

        $raw = file_get_contents($resource);
        if ($raw === false) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        // Editors on Windows often save JSON with a UTF-8 BOM, which
        // json_decode() rejects as a syntax error.
        if (str_starts_with($raw, "\u{FEFF}")) {
            $raw = substr($raw, 3);
        }

        try {
            $data = json_decode($raw, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw LoaderException::parseError($resource, $e->getMessage(), $e);
        }

        $elapsed = (microtime(true) - $start) * 1000.0;

        // The root must be a JSON object: a list ["a","b"] decodes to a PHP
        // list and would silently produce the keys "0", "1", ...
        if (!is_array($data)) {
            throw LoaderException::invalidStructure($resource, 'JSON root must be an object, got ' . get_debug_type($data));
        }

        if ($data !== [] && array_is_list($data)) {
            throw LoaderException::invalidStructure($resource, 'JSON root must be an object, got a list');
        }

        /** @var array<string, mixed> $data */
        return new MessageCatalogImpl($locale, $domain, $data, $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return str_ends_with($resource, '.json');
    }
}
