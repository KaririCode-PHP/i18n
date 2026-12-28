<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: Loader ─────────────────────────────────────────────────

/**
 * The port that builds a MessageCatalog from a resource — a file, an array,
 * a remote object — for one locale and domain. ChainLoader picks a loader by
 * supports().
 *
 * Preconditions: load() is called only for resources supports() accepts.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: reads the resource.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\ArrayLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $loader = new ArrayLoader();
 * $loader->addMessages(Locale::of('pt-BR'), 'messages', ['cart' => 'Carrinho']);
 *
 * assert($loader->supports('memory'));
 * assert($loader->load('memory', Locale::of('pt-BR'), 'messages')->get('cart') === 'Carrinho');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P4: no transport in
 * the contract.
 *
 * @see https://www.php-fig.org/psr/psr-4/
 *
 * @api
 */
interface Loader
{
    /**
     * Load all messages for $locale and $domain from $resource.
     *
     * $resource semantics depend on the loader implementation:
     * - PhpLoader   → absolute file path
     * - JsonLoader  → absolute file path
     * - GetTextLoader → absolute path to a .po file
     * - XliffLoader → absolute file path
     * - ArrayLoader → pre-built array (ignores $resource)
     *
     * @throws \KaririCode\I18n\Exception\LoaderException on read / parse failure
     */
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog;

    /**
     * Whether this loader can handle the given resource.
     *
     * Used by ChainLoader to select the appropriate strategy.
     */
    public function supports(string $resource): bool;
}
