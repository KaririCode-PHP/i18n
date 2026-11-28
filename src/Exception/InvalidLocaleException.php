<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

final class InvalidLocaleException extends I18nException
{
    public static function malformedTag(string $tag): self
    {
        return new self(
            "Malformed BCP-47 locale tag: \"{$tag}\"."
            . ' Expected format: language[-script][-region] (e.g. "en", "pt-BR", "zh-Hant-TW").',
            'I18N_9100',
        );
    }

    public static function unsupported(string $tag): self
    {
        return new self(
            "Locale \"{$tag}\" is not in the application's supported locale list.",
            'I18N_9101',
        );
    }

    public static function empty(): self
    {
        return new self('Locale tag must not be empty.', 'I18N_9102');
    }
}
