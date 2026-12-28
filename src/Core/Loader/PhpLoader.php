<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Loader;

use KaririCode\I18n\Exception\InvalidCatalogStructureException;
use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: PhpLoader ────────────────────────────────────────────────

/**
 * Reads PHP files that return an array, through include, so OPcache keeps
 * them compiled: the cheapest format for high-throughput applications.
 *
 *   <?php return ['welcome' => 'Welcome, :name!', 'errors' => ['required' => ':field is required.']];
 *
 * Preconditions: the file is part of the deployment: it runs as PHP code
 * with the privileges of the process, so never point the loader at files
 * others can write. It must return an array (else LoaderException, 9113).
 *
 * Thread-safety: holds no state.
 *
 * Side effects: includes, and so executes, the file.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\PhpLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-' . getmypid() . '.php';
 * file_put_contents($path, "<?php return ['checkout' => ['pay' => 'Pagar']];");
 *
 * $catalog = new PhpLoader()->load($path, Locale::of('pt-BR'), 'messages');
 * unlink($path);
 *
 * assert($catalog->get('checkout.pay') === 'Pagar');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5, §20.1. ARFA 1.3 P4: catalogs
 * as plain arrays.
 *
 * @see https://www.php.net/manual/en/book.opcache.php
 *
 * @api
 */
final class PhpLoader implements Loader
{
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalogContract
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);

        $data = (static function (string $file): mixed {
            /** @psalm-suppress UnresolvableInclude Psalm cannot resolve an include whose path is a runtime value; including a caller-supplied catalog file is this loader's purpose (E-077) */
            return include $file;
        })($resource);

        $elapsed = (microtime(true) - $start) * 1000.0;

        if (!is_array($data)) {
            throw InvalidCatalogStructureException::phpCatalogNotAnArray(path: $resource, type: get_debug_type($data));
        }

        return new MessageCatalog(locale: $locale, domain: $domain, messages: $data, loadTimeMs: $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return str_ends_with($resource, '.php');
    }
}
