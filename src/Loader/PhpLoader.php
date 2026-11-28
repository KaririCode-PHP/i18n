<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: PhpLoader ────────────────────────────────────────────────

/**
 * Loads translations from PHP array files.
 *
 * File format:
 * ```php
 * <?php
 * return [
 *     'welcome' => 'Welcome, :name!',
 *     'errors'  => ['required' => ':field is required.'],
 * ];
 * ```
 *
 * PHP files are loaded via include, leveraging OPcache for near-zero
 * repeated I/O cost — the preferred format for high-throughput apps.
 *
 * @see \KaririCode\I18n\Loader\JsonLoader for JSON-based catalogs
 */
final class PhpLoader implements Loader
{
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);

        $data = (static function (string $file): mixed {
            /** @psalm-suppress UnresolvableInclude — including a caller-supplied catalog file is this loader's purpose */
            return include $file;
        })($resource);

        $elapsed = (microtime(true) - $start) * 1000.0;

        if (!is_array($data)) {
            throw LoaderException::invalidStructure(
                $resource,
                'PHP file must return an array, got ' . get_debug_type($data),
            );
        }

        /** @var array<string, mixed> $data */
        return new MessageCatalogImpl($locale, $domain, $data, $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return str_ends_with($resource, '.php');
    }
}
