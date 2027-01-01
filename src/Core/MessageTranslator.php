<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\Formatter;
use KaririCode\I18n\Contract\Translator;
use KaririCode\I18n\ValueObject\Locale;
use KaririCode\I18n\ValueObject\ResolvedMessage;

// ── Core: MessageTranslator ──────────────────────────────────────────
// ARFA 1.3 P1 — immutable context binding: withLocale() and
// withDomain() return new translators.
// ─────────────────────────────────────────────────────────────────────

/**
 * The Translator: asks MessageResolver for the template and the formatter
 * for the text, with the plural count passed as the "count" parameter and
 * the plural rule of the language that the template is written in.
 * withLocale() and withDomain() return new translators bound to another
 * locale or domain.
 *
 * Preconditions: the locale given per call, if any, is supported by the
 * locale context.
 *
 * Thread-safety: holds only readonly collaborators; safe to share, and the
 * with*() copies keep request state apart.
 *
 * Side effects: those of the resolver (catalog loading, cache writes,
 * events).
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Cache\NullCatalogCache;
 * use KaririCode\I18n\Core\FallbackChain;
 * use KaririCode\I18n\Core\Formatter\ChainFormatter;
 * use KaririCode\I18n\Core\Loader\ArrayLoader;
 * use KaririCode\I18n\Core\LocaleContext;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Core\MessageResolver;
 * use KaririCode\I18n\Core\MessageTranslator;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $fallbacks = new FallbackChain(Locale::of('en'));
 * $resolver = new MessageResolver(new ArrayLoader(), new NullCatalogCache(), $fallbacks);
 * $messages = ['total' => 'Total: {amount}'];
 * $resolver->addCatalog(new MessageCatalog(Locale::of('pt-BR'), 'messages', $messages));
 * $supported = [Locale::of('en'), Locale::of('pt-BR')];
 * $context = new LocaleContext(Locale::of('en'), $supported, Locale::of('en'));
 * $translator = new MessageTranslator($resolver, ChainFormatter::create(), $context);
 * $portuguese = $translator->withLocale(Locale::of('pt-BR'));
 *
 * assert($portuguese->trans('total', ['amount' => '10,00']) === 'Total: 10,00');
 * ```
 *
 * References: ADR-I18N-006, ADR-I18N-007; Spec V4.3.3 §5. ARFA 1.3 P1:
 * with*() return new instances; P4: no transport types.
 *
 * @see https://unicode-org.github.io/icu/userguide/format_parse/messages/
 *
 * @api
 */
final class MessageTranslator implements Translator
{
    private const string DEFAULT_DOMAIN = 'messages';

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
        return $this->formatted(
            $this->resolver->resolveMessage(key: $key, locale: $this->localeOr($locale), domain: $domain ?? $this->defaultDomain),
            $parameters,
        );
    }

    #[\Override]
    public function transChoice(
        string $key,
        int|float $count,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null,
    ): string {
        return $this->formatted(
            $this->resolver->resolveMessage(key: $key, locale: $this->localeOr($locale), domain: $domain ?? $this->defaultDomain, count: $count),
            ['count' => $count] + $parameters,
        );
    }

    #[\Override]
    public function has(string $key, ?string $domain = null, ?string $locale = null): bool
    {
        // peek() checks the primary catalog only — no fallback, no events (pure predicate).
        return $this->resolver->peek(key: $key, locale: $this->localeOr($locale), domain: $domain ?? $this->defaultDomain);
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
            resolver: $this->resolver,
            formatter: $this->formatter,
            localeContext: $this->localeContext,
            defaultDomain: $domain,
        );
    }

    #[\Override]
    public function withLocale(Locale $locale): static
    {
        return new self(
            resolver: $this->resolver,
            formatter: $this->formatter,
            localeContext: $this->localeContext->withLocale($locale),
            defaultDomain: $this->defaultDomain,
        );
    }

    // ── Internal ─────────────────────────────────────────────────────────

    private function localeOr(?string $tag): Locale
    {
        return $tag !== null ? Locale::of($tag) : $this->localeContext->current;
    }

    /** @param array<array-key, mixed> $parameters */
    private function formatted(ResolvedMessage $message, array $parameters): string
    {
        if ($parameters === [] || !$this->formatter->supports($message->text)) {
            return $message->text;
        }

        return $this->formatter->format(template: $message->text, parameters: $parameters, locale: $message->locale);
    }
}
