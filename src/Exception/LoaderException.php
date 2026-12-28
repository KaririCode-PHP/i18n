<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: LoaderException ───────────────────────────────────────
// Catalog loading (9111–9119).
// ─────────────────────────────────────────────────────────────────────

/**
 * A translation file a loader cannot turn into a catalog: its syntax, its
 * shape, a message of the wrong type, or no loader for it. One `catch` of
 * it takes every class of its block.
 *
 * UnparseableCatalogException (9111), InvalidCatalogStructureException
 * (9113), LoaderNotFoundException (9114) and
 * InvalidCatalogMessageException (9115) implement it; all are of the
 * Configuration family. A file that does not exist is
 * CatalogNotFoundException (9110, NotFound).
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface; no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\JsonLoader;
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\Exception\LoaderException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-broken-' . getmypid() . '.json';
 * file_put_contents($path, '{');
 *
 * try {
 *     new JsonLoader()->load($path, Locale::of('pt'), 'messages');
 * } catch (LoaderException $refused) {
 * }
 * unlink($path);
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::CatalogParseError);
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
interface LoaderException extends I18nException {}
