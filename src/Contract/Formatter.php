<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: Formatter ──────────────────────────────────────────────

/**
 * Substitutes parameters into a message template.
 *
 * Implementations range from the simple sprintf-style formatter to
 * a full ICU MessageFormat 2.0 engine.  All are interchangeable
 * because the Translator interacts only through this interface.
 *
 * ARFA 1.3 P4 — zero coupling to HTTP or CLI context.
 *
 * @see \KaririCode\I18n\Formatter\IcuFormatter
 * @see \KaririCode\I18n\Formatter\SimpleFormatter
 */
interface Formatter
{
    /**
     * Apply $parameters to $template and return the formatted string.
     *
     * @param array<array-key, mixed> $parameters Named ({name}) or positional ({0}) arguments
     *
     * @throws \KaririCode\I18n\Exception\FormatterException on pattern syntax error
     */
    public function format(string $template, array $parameters, Locale $locale): string;

    /**
     * Whether this formatter can process the given template syntax.
     *
     * Allows ChainFormatter to route ICU patterns to IcuFormatter
     * and plain {placeholder} patterns to SimpleFormatter.
     */
    public function supports(string $template): bool;
}
