<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

final class FormatterException extends I18nException
{
    public static function icuPatternError(string $pattern, string $detail, ?\Throwable $prev = null): self
    {
        $truncated = strlen($pattern) > 80 ? substr($pattern, 0, 80) . '…' : $pattern;

        return new self(
            "ICU MessageFormat pattern error in \"{$truncated}\": {$detail}.",
            'I18N_9120',
            $prev,
        );
    }

    public static function missingParameter(string $name, string $pattern): self
    {
        return new self(
            "Required ICU parameter \"{$name}\" not provided for pattern \"{$pattern}\".",
            'I18N_9121',
        );
    }

    public static function extIntlRequired(): self
    {
        return new self(
            'IcuFormatter requires ext-intl. Install the PHP intl extension'
            . ' or use SimpleFormatter for {placeholder} patterns.',
            'I18N_9122',
        );
    }

    public static function unknownFormatter(string $template): self
    {
        $truncated = strlen($template) > 60 ? substr($template, 0, 60) . '…' : $template;

        return new self(
            "No formatter supports template: \"{$truncated}\".",
            'I18N_9123',
        );
    }
}
