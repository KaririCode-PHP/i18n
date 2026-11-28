<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: LocaleContext ──────────────────────────────────────────────
// ARFA 1.3 P3 — Adaptive context: the active locale is request-scoped,
// never process-global. withLocale() returns a new context (P1).
// ─────────────────────────────────────────────────────────────────────

/**
 * Active locale plus the application's default and supported locales.
 *
 * Immutable: withLocale() returns a new context and the original stays
 * valid, so concurrent requests (Swoole coroutines, ReactPHP handlers)
 * never share mutable locale state.
 *
 * A regional variant is accepted when its language alone is supported
 * ("pt-PT" with "pt" configured) and is kept as requested — pt-PT has
 * its own CLDR plural rule, so degrading it to "pt" would be wrong.
 */
final readonly class LocaleContext
{
    /** @var list<Locale> Supported locales, de-duplicated by tag */
    public array $supported;

    /** @var array<string, Locale> tag → Locale */
    private array $index;

    /**
     * @param list<Locale> $supported
     *
     * @throws InvalidLocaleException when $default is not in $supported or $current is unsupported
     */
    public function __construct(
        public Locale $default,
        array $supported,
        public Locale $current,
    ) {
        $index = [];
        foreach ($supported as $locale) {
            $index[$locale->tag] = $locale;
        }

        $this->index = $index;
        $this->supported = array_values($index);

        if (!isset($index[$default->tag])) {
            throw InvalidLocaleException::unsupported($default->tag);
        }

        if (!$this->isSupported($current)) {
            throw InvalidLocaleException::unsupported($current->tag);
        }
    }

    /**
     * Context with a single locale (default = current = only supported).
     */
    public static function single(Locale $locale): self
    {
        return new self($locale, [$locale], $locale);
    }

    /**
     * Exact tag match, or the locale's language alone ("en" for "en-US")
     * is in the supported set.
     */
    public function isSupported(Locale $locale): bool
    {
        return isset($this->index[$locale->tag]) || isset($this->index[$locale->language]);
    }

    /**
     * New context with $locale active.
     *
     * @throws InvalidLocaleException when neither $locale nor its language is supported
     */
    public function withLocale(Locale $locale): self
    {
        return new self($this->default, $this->supported, $locale);
    }
}
