<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: ArrayLoader ──────────────────────────────────────────────

/**
 * Serves catalogs from arrays held in memory — for tests, catalogs read
 * from a database or an API, and bootstrap messages. The resource is
 * ignored, so supports() accepts any: add it last to a ChainLoader, after
 * the loaders that should take precedence.
 *
 * Preconditions: messages are added before translation starts; a regional
 * locale falls back to its language's messages.
 *
 * Thread-safety: addMessages() mutates the loader; share it read-only once
 * filled.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\ArrayLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $loader = new ArrayLoader();
 * $loader->addMessages(Locale::of('pt'), 'messages', ['app' => ['title' => 'Início']]);
 * $catalog = $loader->load('ignored', Locale::of('pt-BR'), 'messages');
 *
 * assert($catalog->get('app.title') === 'Início');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P4: no storage
 * assumed.
 *
 * @see https://www.php.net/manual/en/language.types.array.php
 *
 * @api
 */
final class ArrayLoader implements Loader
{
    /** @var array<string, array<string, array<array-key, mixed>>> tag → domain → messages */
    private array $messages = [];

    /**
     * Register a message array for a specific locale + domain.
     *
     * @param array<string, mixed> $messages Nested or flat translation array
     */
    public function addMessages(Locale $locale, string $domain, array $messages): void
    {
        $this->messages[$locale->tag][$domain] = $messages;
    }

    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalogContract
    {
        $messages = $this->messages[$locale->tag][$domain]
            ?? $this->messages[$locale->language][$domain]
            ?? [];

        return new MessageCatalog(locale: $locale, domain: $domain, messages: $messages);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        // ArrayLoader is always available; ChainLoader should probe it last
        return true;
    }
}
