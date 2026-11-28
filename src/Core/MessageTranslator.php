<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Contract\Translator;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: MessageTranslator ──────────────────────────────────────────
// ARFA 1.3 P1+P2+P3 — Immutable context binding, reactive resolution,
// adaptive locale detection.
// ─────────────────────────────────────────────────────────────────────

/**
 * Primary Translator implementation.
 *
 * Orchestrates MessageResolver (catalog lookup + fallback) and
 * Formatter (ICU/simple parameter substitution).
 *
 * Immutable per-request via withLocale() / withDomain() — safe for
 * Swoole coroutines and ReactPHP event loops.
 */
final class MessageTranslator implements Translator
{
    private const DEFAULT_DOMAIN = 'messages';

    public function __construct(
        private readonly MessageResolver $resolver,
        private readonly Formatter $formatter,
        private readonly LocaleContext $localeContext,
        private readonly string $defaultDomain = self::DEFAULT_DOMAIN,
    ) {}

    // ── Translator ───────────────────────────────────────────────────────

    #[\Override]
    public function trans(
        string $key,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null,
    ): string {
        $resolvedLocale = $locale !== null
            ? Locale::of($locale)
            : $this->localeContext->current;

        $resolvedDomain = $domain ?? $this->defaultDomain;

        $template = $this->resolver->resolve($key, $resolvedLocale, $resolvedDomain);

        if ($parameters === [] || !$this->formatter->supports($template)) {
            return $template;
        }

        return $this->formatter->format($template, $parameters, $resolvedLocale);
    }

    #[\Override]
    public function transChoice(
        string $key,
        int|float $count,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null,
    ): string {
        return $this->trans(
            $key,
            array_merge($parameters, ['count' => $count]),
            $domain,
            $locale,
        );
    }

    #[\Override]
    public function has(string $key, ?string $domain = null, ?string $locale = null): bool
    {
        $resolvedLocale = $locale !== null
            ? Locale::of($locale)
            : $this->localeContext->current;

        $resolvedDomain = $domain ?? $this->defaultDomain;

        // peek() checks the primary catalog only — no fallback, no events (pure predicate).
        return $this->resolver->peek($key, $resolvedLocale, $resolvedDomain);
    }

    #[\Override]
    public function locale(): Locale
    {
        return $this->localeContext->current;
    }

    #[\Override]
    public function withDomain(string $domain): static
    {
        return new self(
            $this->resolver,
            $this->formatter,
            $this->localeContext,
            $domain,
        );
    }

    #[\Override]
    public function withLocale(Locale $locale): static
    {
        return new self(
            $this->resolver,
            $this->formatter,
            $this->localeContext->withLocale($locale),
            $this->defaultDomain,
        );
    }
}
