<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Exception\UnsupportedLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: LocaleContext ──────────────────────────────────────────────
// The active locale is request-scoped, never process-global;
// withLocale() returns a new context (ARFA 1.3 P1).
// ─────────────────────────────────────────────────────────────────────

/**
 * The active locale, with the application's default and supported
 * locales. withLocale() returns a new context and the original stays valid,
 * so concurrent requests (Swoole coroutines, ReactPHP handlers) never share
 * mutable locale state.
 *
 * A regional variant is accepted when its language alone is supported
 * ("pt-PT" with "pt" configured) and is kept as requested: pt-PT has its own
 * CLDR plural rule, so degrading it to "pt" would be wrong.
 *
 * Preconditions: the default and the current locale are supported, or
 * UnsupportedLocaleException (9101) is thrown.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\LocaleContext;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $supported = [Locale::of('en'), Locale::of('pt-BR')];
 * $context = new LocaleContext(Locale::of('en'), $supported, Locale::of('en'));
 * $portuguese = $context->withLocale(Locale::of('pt-BR'));
 *
 * assert($portuguese->current->tag === 'pt-BR' && $context->current->tag === 'en');
 * assert($context->isSupported(Locale::of('en-GB')));
 * ```
 *
 * References: ADR-I18N-001; Spec V4.3.3 §5.2. ARFA 1.3 P1: withLocale()
 * returns a new context.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5646
 *
 * @api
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
     * @throws UnsupportedLocaleException when $default is not in $supported or $current is unsupported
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
            throw UnsupportedLocaleException::notConfigured($default->tag);
        }

        if (!$this->isSupported($current)) {
            throw UnsupportedLocaleException::notConfigured($current->tag);
        }
    }

    /**
     * Context with a single locale (default = current = only supported).
     */
    public static function single(Locale $locale): self
    {
        return new self(default: $locale, supported: [$locale], current: $locale);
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
     * @throws UnsupportedLocaleException when neither $locale nor its language is supported
     */
    public function withLocale(Locale $locale): self
    {
        return new self(default: $this->default, supported: $this->supported, current: $locale);
    }
}
