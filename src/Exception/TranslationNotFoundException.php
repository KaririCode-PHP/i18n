<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\NotFoundException;
use KaririCode\I18n\ValueObject\Locale;

// ── Exception: TranslationNotFoundException ──────────────────────────
// A key absent from every catalog of the fallback chain (9130).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a translation key that no catalog of the fallback chain holds,
 * thrown only under `FallbackMode::ThrowException`.
 *
 * Preconditions: built only through its named constructor; the key and
 * domain come from the application's code.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Enum\FallbackMode;
 * use KaririCode\I18n\Exception\TranslationNotFoundException;
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 *
 * $config = ['fallback_mode' => FallbackMode::ThrowException];
 * $translator = I18nServiceProvider::create($config)->translator();
 *
 * try {
 *     $translator->trans('checkout.title');
 * } catch (TranslationNotFoundException $refused) {
 * }
 *
 * assert(isset($refused) && $refused->key === 'checkout.title' && $refused->locale === 'en');
 * ```
 *
 * References: ADR-I18N-006, ADR-I18N-008; Spec V4.3.3 §8.4 (NotFound
 * family). ARFA 1.3 P5: coded failures.
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/README.md
 *
 * @api
 */
final class TranslationNotFoundException extends NotFoundException implements I18nException
{
    /** The key that has no message. */
    public private(set) string $key = '';

    /** The tag of the locale the key was looked up in. */
    public private(set) string $locale = '';

    /** The domain the key was looked up in. */
    public private(set) string $domain = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: I18nCode::TranslationMissing, message: $message);
    }

    public static function keyMissing(string $key, Locale $locale, string $domain): self
    {
        $missing = new self(
            'Translation key ' . self::quote($key) . ' not found in domain ' . self::quote($domain) . ' for locale ' . self::quote($locale->tag),
        );
        $missing->key = $key;
        $missing->locale = $locale->tag;
        $missing->domain = $domain;

        return $missing;
    }
}
