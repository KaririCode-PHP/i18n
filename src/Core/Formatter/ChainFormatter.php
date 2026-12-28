<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Formatter;

use KaririCode\I18n\Exception\FormatterNotFoundException;
use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: ChainFormatter ────────────────────────────────────────

/**
 * Hands each template to the first formatter that supports it, so ICU
 * patterns and plain {placeholder} messages share one call site. create()
 * composes IcuFormatter (with ext-intl) or CldrMessageFormatter (without
 * it), then SimpleFormatter.
 *
 * Preconditions: formatters are added most specific first; a template no
 * formatter supports raises FormatterException (9123).
 *
 * Thread-safety: add() mutates the chain; share it read-only once built.
 *
 * Side effects: none beyond its formatters'.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Formatter\ChainFormatter;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $formatter = ChainFormatter::create();
 * $locale = Locale::of('en');
 *
 * $items = '{n, plural, one {# item} other {# items}}';
 *
 * assert($formatter->format($items, ['n' => 3], $locale) === '3 items');
 * assert($formatter->format('Order :id', ['id' => 'A-17'], $locale) === 'Order A-17');
 * ```
 *
 * References: ADR-I18N-004; Spec V4.3.3 §5. ARFA 1.3 P4: no transport in
 * formatting.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
final class ChainFormatter implements Formatter
{
    /** @var list<Formatter> */
    private array $formatters = [];

    public function add(Formatter $formatter): self
    {
        $this->formatters[] = $formatter;

        return $this;
    }

    #[\Override]
    public function format(string $template, array $parameters, Locale $locale): string
    {
        foreach ($this->formatters as $formatter) {
            if ($formatter->supports($template)) {
                return $formatter->format(template: $template, parameters: $parameters, locale: $locale);
            }
        }

        // No ICU pattern — use SimpleFormatter as universal fallback
        throw FormatterNotFoundException::forTemplate();
    }

    #[\Override]
    public function supports(string $template): bool
    {
        foreach ($this->formatters as $formatter) {
            if ($formatter->supports($template)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Factory with automatic ext-intl detection.
     *
     * With ext-intl: IcuFormatter handles the full ICU grammar (plural, select,
     * selectordinal, number, date, time, spellout).
     * Without ext-intl: CldrMessageFormatter handles plural/select in pure PHP
     * (via CldrPluralEngine), so transChoice() plurals work identically either way.
     * SimpleFormatter is always the final fallback for plain {name} / :name.
     */
    public static function create(): self
    {
        $chain = new self();

        if (extension_loaded('intl')) {
            $chain->add(new IcuFormatter());
        } else {
            $chain->add(new CldrMessageFormatter(new CldrPluralEngine()));
        }

        $chain->add(new SimpleFormatter());

        return $chain;
    }
}
