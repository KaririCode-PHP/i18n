<?php

declare(strict_types=1);

namespace KaririCode\I18n\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: ParameterNotUtf8Exception ─────────────────────────────
// A parameter of a message whose text is not UTF-8 (9124).
// ─────────────────────────────────────────────────────────────────────

/**
 * Rejects a parameter that ext-intl cannot put in a message, because its
 * text is not UTF-8: a file or a database gave it in another encoding.
 *
 * The name of the parameter is `$parameter`; its text is never repeated
 * (E-047).
 * Family Validation; code 9124 (I18nCode::ParameterNotUtf8).
 *
 * Preconditions: named() takes the name of the parameter.
 *
 * Thread-safety: immutable once built.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\IcuFormatter;
 * use KaririCode\I18n\Exception\ParameterNotUtf8Exception;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * try {
 *     new IcuFormatter()->format('{n, number} {unit}', ['n' => 2, 'unit' => "caf\xE9"], Locale::of('pt-BR'));
 * } catch (ParameterNotUtf8Exception $refused) {
 * }
 *
 * assert(isset($refused) && $refused->parameter === 'unit');
 * ```
 *
 * References: ADR-I18N-008, ADR-I18N-010; Spec V4.3.3 §8.4 (Validation
 * family).
 *
 * @api
 */
final class ParameterNotUtf8Exception extends ValidationException implements FormatterException
{
    /** The name of the parameter. */
    public private(set) string $parameter = '';

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: I18nCode::ParameterNotUtf8, message: $message, previous: $previous);
    }

    public static function named(string $parameter): self
    {
        $refused = new self('The parameter ' . self::quote($parameter) . ' of a message is not UTF-8 text');
        $refused->parameter = $parameter;

        return $refused;
    }
}
