<?php

declare(strict_types=1);

namespace KaririCode\I18n\Formatter;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;

// ── Formatter: ChainFormatter ────────────────────────────────────────

/**
 * Routes format calls to the first Formatter that supports the template.
 *
 * Recommended composition (most specific first):
 *   1. IcuFormatter      — ICU plural/select/number/date patterns
 *   2. SimpleFormatter   — {placeholder} and :name patterns
 *
 * If ext-intl is unavailable, IcuFormatter construction throws,
 * and ChainFormatter should be built without it (GracefulDegradation).
 *
 * @see \KaririCode\I18n\Formatter\FormatterFactory::create()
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
                return $formatter->format($template, $parameters, $locale);
            }
        }

        // No ICU pattern — use SimpleFormatter as universal fallback
        throw FormatterException::unknownFormatter($template);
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
