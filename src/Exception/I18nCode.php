<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

// ── Exception: I18nCode ──────────────────────────────────────────────
// The error codes of the package: block 9100–9199, prefix I18N.
// ─────────────────────────────────────────────────────────────────────

/**
 * The error codes of kariricode/i18n: block 9100–9199 of the ecosystem
 * registry under the prefix I18N, so a log line that starts with
 * `[I18N_9120]` names this package and one failure.
 *
 * Error code ranges:
 *   9100-9109  Locale tags (InvalidLocaleException: MalformedLocaleTag-,
 *              UnsupportedLocaleException)
 *   9110-9119  Catalog files and loaders (CatalogNotFoundException;
 *              LoaderException: UnparseableCatalog-, InvalidCatalog-
 *              Structure-, LoaderNotFound-, InvalidCatalogMessageException)
 *   9120-9129  Formatters and ICU patterns (FormatterException:
 *              InvalidIcuPattern-, IntlExtensionMissing-,
 *              FormatterNotFoundException)
 *   9130-9139  Translations and keys (TranslationNotFoundException;
 *              InvalidTranslationKeyException: EmptyTranslationKey-,
 *              TranslationKeyTooLong-, TranslationKeyTooDeepException)
 *   9160-9169  Configuration (ConfigurationException: InvalidOption-,
 *              UnknownOptionException)
 *   Each code has its final class; a category in parentheses is the
 *   interface its classes implement, one `catch` for the block.
 *   9140-9159, 9170-9199  reserved; 9102, 9112, 9121, 9131 and 9132 were
 *   retired before the first release and are never reused
 *
 * Preconditions: a code is stable API (registry rule 4): a case is never
 * renumbered and a retired value is never reused.
 *
 * Thread-safety: an enum; immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Exception\I18nCode;
 * use KaririCode\I18n\Exception\MalformedLocaleTagException;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     Locale::of('en US');
 * } catch (MalformedLocaleTagException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->errorCode === I18nCode::MalformedLocaleTag);
 * assert(I18nCode::prefix() === 'I18N' && I18nCode::MalformedLocaleTag->value === 9100);
 * ```
 *
 * References: ADR-I18N-008; Spec V4.3.3 §8.4; the registry of record,
 * CODE-BLOCKS.md of kariricode/exception. ARFA 1.3 P5: stable,
 * machine-readable codes.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
enum I18nCode: int implements ErrorCode
{
    case MalformedLocaleTag = 9100;
    case UnsupportedLocale = 9101;
    case CatalogFileNotFound = 9110;
    case CatalogParseError = 9111;
    case InvalidCatalogStructure = 9113;
    case NoLoaderFound = 9114;
    case InvalidCatalogMessage = 9115;
    case IcuPatternError = 9120;
    case IntlExtensionRequired = 9122;
    case NoFormatterFound = 9123;
    case ParameterNotUtf8 = 9124;
    case TranslationMissing = 9130;
    case EmptyTranslationKey = 9133;
    case TranslationKeyTooLong = 9134;
    case TranslationKeyTooDeep = 9135;
    case InvalidOption = 9160;
    case UnknownOption = 9161;

    #[\Override]
    public static function prefix(): string
    {
        return 'I18N';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(9100, 9199);
    }
}
