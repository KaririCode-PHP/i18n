<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\I18n\ValueObject\Locale;

final class TranslationNotFoundException extends I18nException
{
    public static function keyMissing(string $key, Locale $locale, string $domain): self
    {
        return new self(
            "Translation key \"{$key}\" not found in domain \"{$domain}\" for locale \"{$locale}\".",
            'I18N_9130',
        );
    }

    public static function keyMissingAfterFallback(
        string $key,
        Locale $locale,
        string $domain,
        Locale $fallbackLocale,
    ): self {
        return new self(
            "Translation key \"{$key}\" not found in domain \"{$domain}\""
            . " for locale \"{$locale}\" or fallback \"{$fallbackLocale}\".",
            'I18N_9131',
        );
    }

    public static function catalogNotLoaded(Locale $locale, string $domain): self
    {
        return new self(
            "Catalog for locale \"{$locale}\" and domain \"{$domain}\" has not been loaded.",
            'I18N_9132',
        );
    }
}
