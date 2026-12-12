<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: Formatter ──────────────────────────────────────────────

/**
 * The port that substitutes parameters into a message template, from plain
 * {placeholder} substitution to full ICU MessageFormat; the translator only
 * talks to this interface.
 *
 * Preconditions: format() is called only for templates supports() accepts,
 * as ChainFormatter does.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $text = $formatter->supports($template)
 *         ? $formatter->format($template, ['name' => 'Ana'], $locale)
 *         : $template;
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: no HTTP or CLI
 * context.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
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
