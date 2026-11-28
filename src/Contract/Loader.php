<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: Loader ─────────────────────────────────────────────────

/**
 * Loads a message catalog from a resource (file, array, network).
 *
 * Loaders are pure factories — they produce a MessageCatalog and
 * have no mutable state.  Chaining is handled by ChainLoader.
 *
 * @see \KaririCode\I18n\Loader\ChainLoader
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
