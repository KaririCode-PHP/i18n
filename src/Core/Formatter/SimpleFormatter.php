<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: SimpleFormatter ───────────────────────────────────────

/**
 * Substitutes named placeholders in one pass: {name} (any key, including
 * "0" or "user.id") and the Laravel-style :name (identifier keys only, so
 * "10:30" is never touched).
 *
 * Whole tokens only: ":name" never matches inside ":names", and a
 * substituted value is never scanned again, so a value such as "{code}"
 * cannot pull in another parameter. Unknown placeholders stay as written.
 * No plural or select: see CldrMessageFormatter and IcuFormatter.
 *
 * Preconditions: none.
 *
 * Thread-safety: holds no state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\SimpleFormatter;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $formatter = new SimpleFormatter();
 * $template = 'Hello, {name}! Your table is at 19:30, :name.';
 * $text = $formatter->format($template, ['name' => 'Ana'], Locale::of('en'));
 *
 * assert($text === 'Hello, Ana! Your table is at 19:30, Ana.');
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: no dependency.
 *
 * @see https://laravel.com/docs/localization#replacing-parameters-in-translation-strings
 *
 * @api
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
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next; parameters are untyped and stringify() decides (E-077). */
        foreach ($parameters as $key => $value) {
            $values[(string) $key] = $this->stringify($value);
        }

        return (string) preg_replace_callback(
            pattern: self::PLACEHOLDER,
            callback: static function (array $match) use ($values): string {
                // Group 1 is "" when the :name alternative matched; group 2 is then set.
                $key = $match[1] !== '' ? $match[1] : ($match[2] ?? '');

                return $values[$key] ?? $match[0];
            },
            subject: $template,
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
            $value instanceof \DateTimeInterface => $value->format(\DATE_ATOM),
            $value instanceof \Stringable => (string) $value,
            is_array($value) => implode(', ', array_map($this->stringify(...), $value)),
            default => '',
        };
    }
}
