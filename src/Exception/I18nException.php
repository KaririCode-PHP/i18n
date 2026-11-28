<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

// ── Exception: I18nException (base) ──────────────────────────────────
// Error code range: I18N_9100–I18N_9199
// ─────────────────────────────────────────────────────────────────────

/**
 * Root exception for all KaririCode\I18n errors.
 *
 * All specialised exceptions extend this class, allowing callers to
 * catch either the specific subtype or the root type.
 *
 * Error code allocation:
 *   9100–9109  Locale errors (InvalidLocaleException)
 *   9110–9119  Loader errors (LoaderException)
 *   9120–9129  Formatter / ICU errors (FormatterException)
 *   9130–9132  Translation not found (TranslationNotFoundException)
 *   9133–9139  Translation key validation (InvalidTranslationKeyException)
 *   9140–9149  Fallback / negotiation errors
 *   9150–9159  Coverage analysis errors
 *   9160–9169  Configuration errors
 *   9170–9199  Reserved
 */
class I18nException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $errorCode,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
