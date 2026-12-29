<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: LoaderNotFoundException ───────────────────────────────
// A catalog resource no loader supports (9114).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a catalog resource that no registered loader supports.
 *
 * The resource is `$resource`; register a loader for its format in
 * ChainLoader.
 * Family Configuration; code 9114 (I18nCode::NoLoaderFound).
 *
 * Preconditions: forResource() takes the resource asked for.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\ChainLoader;
 * use KaririCode\I18n\Exception\LoaderNotFoundException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     ChainLoader::withDefaults()->load('lang/pt.yaml', Locale::of('pt'), 'messages');
 * } catch (LoaderNotFoundException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->resource === 'lang/pt.yaml');
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4 (Configuration
 * family).
 *
 * @api
 */
final class LoaderNotFoundException extends ConfigurationBase implements LoaderException
{
    /** The resource no loader supports. */
    public private(set) string $resource = '';

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::NoLoaderFound, message: $message, previous: $previous);
    }

    public static function forResource(string $resource): self
    {
        $missing = new self(
            'No loader supports ' . self::quote($resource) . '; register a compatible Loader in ChainLoader',
        );
        $missing->resource = $resource;

        return $missing;
    }
}
