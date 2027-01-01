<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── Value Object: ResolvedMessage ────────────────────────────────────
// A template together with the locale that its plural rule comes from.
// ─────────────────────────────────────────────────────────────────────

/**
 * The raw text that MessageResolver found for a key, with the locale to
 * format it with. A text in the language of the reader takes the reader's
 * locale. One that a fallback locale gave in another language takes the
 * locale of its catalog, so its plural rule is that of its own language, with
 * the reader's region when the catalog names none, which keeps the currency.
 *
 * Preconditions: none; the resolver builds it.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Cache\NullCatalogCache;
 * use KaririCode\I18n\Core\FallbackChain;
 * use KaririCode\I18n\Core\Loader\ArrayLoader;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Core\MessageResolver;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $english = Locale::of('en');
 * $resolver = new MessageResolver(new ArrayLoader(), new NullCatalogCache(), new FallbackChain($english));
 * $resolver->addCatalog(new MessageCatalog($english, 'messages', ['pay' => 'Pay']));
 *
 * $message = $resolver->resolveMessage('pay', Locale::of('ru-RU'), 'messages');
 *
 * assert($message->text === 'Pay' && $message->locale->tag === 'en-RU');
 * ```
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P1: immutable.
 *
 * @see https://unicode.org/reports/tr35/#Likely_Subtags
 *
 * @api
 */
final readonly class ResolvedMessage
{
    public function __construct(
        /** The template as the catalog holds it, the key, or "", as the fallback mode says. */
        public string $text,
        /** The locale to format the text with. */
        public Locale $locale,
    ) {}
}
