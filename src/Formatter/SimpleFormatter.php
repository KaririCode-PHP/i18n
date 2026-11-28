<?php

declare(strict_types=1);

namespace KaririCode\I18n\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: SimpleFormatter ───────────────────────────────────────

/**
 * Named {placeholder} substitution formatter.
 *
 * Handles patterns like:
 *   "Hello, {name}!"               → "Hello, Alice!"
 *   "You have {count} messages."   → "You have 5 messages."
 *   "Error :code on line :line"    → "Error 404 on line 42"  (Laravel-style :name)
 *
 * Supports two placeholder syntaxes to ease migration:
 *   {name}  — preferred KaririCode style (any key, including "0" or "user.id")
 *   :name   — Laravel style, identifier keys only ("10:30" is never touched)
 *
 * Substitution is a single pass over whole tokens: ":name" never matches
 * inside ":names", and a replaced value is never scanned again, so a
 * value such as "{code}" cannot pull in another parameter.
 * Unknown placeholders are left as written.
 *
 * Does NOT support ICU plural/select syntax — see CldrMessageFormatter
 * and IcuFormatter. Zero dependencies — works without ext-intl.
 */
final class SimpleFormatter implements Formatter
{
    private const string PLACEHOLDER = '/\{\s*([^{}\s,]+)\s*\}|:([A-Za-z_][A-Za-z0-9_]*)/';

    #[\Override]
    public function format(string $template, array $parameters, Locale $locale): string
    {
        if ($parameters === []) {
            return $template;
        }

        $values = [];
        /** @var mixed $value parameters are untyped; stringify() decides. */
        foreach ($parameters as $key => $value) {
            $values[(string) $key] = $this->stringify($value);
        }

        return (string) preg_replace_callback(
            self::PLACEHOLDER,
            static function (array $match) use ($values): string {
                // Group 1 is "" when the :name alternative matched; group 2 is then set.
                $key = $match[1] !== '' ? $match[1] : ($match[2] ?? '');

                return $values[$key] ?? $match[0];
            },
            $template,
        );
    }

    #[\Override]
    public function supports(string $template): bool
    {
        // Claims {name} and :name patterns; declines ICU plural/select.
        return preg_match('/\{[^}]+,\s*(plural|select|selectordinal)\s*,/u', $template) !== 1;
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string) $value,
            $value instanceof \Stringable => (string) $value,
            is_array($value) => implode(', ', array_map($this->stringify(...), $value)),
            default => '',
        };
    }
}
