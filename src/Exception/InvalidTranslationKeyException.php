<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

final class InvalidTranslationKeyException extends I18nException
{
    public static function empty(): self
    {
        return new self('Translation key must not be empty.', 'I18N_9133');
    }

    public static function tooLong(string $key, int $max): self
    {
        return new self(
            "Translation key exceeds maximum length of {$max} characters: \"{$key}\".",
            'I18N_9134',
        );
    }

    public static function tooDeep(string $key, int $max): self
    {
        return new self(
            "Translation key exceeds maximum depth of {$max} segments: \"{$key}\".",
            'I18N_9135',
        );
    }
}
