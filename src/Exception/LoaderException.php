<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

final class LoaderException extends I18nException
{
    public static function fileNotFound(string $path): self
    {
        return new self("Translation file not found: \"{$path}\".", 'I18N_9110');
    }

    public static function parseError(string $path, string $detail, ?\Throwable $prev = null): self
    {
        return new self(
            "Failed to parse translation file \"{$path}\": {$detail}.",
            'I18N_9111',
            $prev,
        );
    }


    public static function invalidStructure(string $path, string $detail): self
    {
        return new self(
            "Invalid catalog structure in \"{$path}\": {$detail}.",
            'I18N_9113',
        );
    }

    public static function invalidMessage(string $key, string $type): self
    {
        return new self(
            "Invalid translation message at key \"{$key}\": expected string, int, float or null, got {$type}.",
            'I18N_9115',
        );
    }

    public static function noLoaderFound(string $resource): self
    {
        return new self(
            "No loader found that supports resource: \"{$resource}\"."
            . ' Register a compatible Loader in ChainLoader.',
            'I18N_9114',
        );
    }
}
