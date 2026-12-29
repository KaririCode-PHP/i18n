<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Loader;

use KaririCode\I18n\Exception\UnparseableCatalogException;
use KaririCode\I18n\Exception\InvalidCatalogStructureException;
use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: JsonLoader ───────────────────────────────────────────────

/**
 * Reads JSON catalogs, flat or nested (nested objects become dot-notation
 * keys): the format shared with JavaScript front ends and stored in object
 * storage for multi-tenant catalogs. A UTF-8 byte-order mark is accepted;
 * the root must be an object.
 *
 *   {"welcome": "Welcome, {name}!", "errors": {"required": "{field} is required."}}
 *
 * Preconditions: the file exists (else CatalogNotFoundException, 9110) and
 * holds a JSON object (else LoaderException, 9111 or 9113).
 *
 * Thread-safety: holds no state.
 *
 * Side effects: reads the file.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\JsonLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-' . getmypid() . '.json';
 * file_put_contents($path, '{"checkout": {"pay": "Pagar"}}');
 *
 * $catalog = new JsonLoader()->load($path, Locale::of('pt-BR'), 'messages');
 * unlink($path);
 *
 * assert($catalog->get('checkout.pay') === 'Pagar');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P4: a portable
 * format.
 *
 * @see https://www.rfc-editor.org/rfc/rfc8259
 *
 * @api
 */
final class JsonLoader implements Loader
{
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalogContract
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
            $data = json_decode(json: $raw, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw UnparseableCatalogException::invalidJson(path: $resource, previous: $e);
        }

        $elapsed = (microtime(true) - $start) * 1000.0;

        // The root must be a JSON object: a list ["a","b"] decodes to a PHP
        // list and would silently produce the keys "0", "1", ...
        if (!is_array($data)) {
            throw InvalidCatalogStructureException::jsonRootNotAnObject(path: $resource, type: get_debug_type($data));
        }

        if ($data !== [] && array_is_list($data)) {
            throw InvalidCatalogStructureException::jsonRootNotAnObject(path: $resource, type: 'a list');
        }

        return new MessageCatalog(locale: $locale, domain: $domain, messages: $data, loadTimeMs: $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return str_ends_with($resource, '.json');
    }
}
