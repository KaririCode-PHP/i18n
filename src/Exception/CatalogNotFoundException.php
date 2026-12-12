<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\NotFoundException;

// ── Exception: CatalogNotFoundException ──────────────────────────────
// A catalog file that does not exist or cannot be read (9110).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a catalog file that a loader was asked to read but that does
 * not exist or cannot be read.
 *
 * Preconditions: built only through its named constructor; the path
 * comes from the application's configuration.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $catalog = $loader->load($path, $locale, 'messages');
 *     } catch (CatalogNotFoundException) {
 *         $catalog = new MessageCatalogImpl($locale, 'messages', []);
 *     }
 *
 * References: ADR-I18N-008; Spec V4.3.3 §8.4 (NotFound family). ARFA 1.3
 * P5: coded failures.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
final class CatalogNotFoundException extends NotFoundException implements I18nException
{
    public static function fileNotFound(string $path): self
    {
        return new self(I18nCode::CatalogFileNotFound, 'Translation file not found: ' . self::quote($path));
    }
}
