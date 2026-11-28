<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: ArrayLoader ──────────────────────────────────────────────

/**
 * Loads translations from an in-memory PHP array.
 *
 * Primary use cases:
 *   - Unit and integration tests (no filesystem needed)
 *   - Dynamic catalogs loaded from a database or API
 *   - Bootstrap micro-translations before disk loading is ready
 *
 * The $resource parameter is ignored by this loader.
 * All messages are provided directly at construction time.
 *
 * @see \KaririCode\I18n\Loader\PhpLoader for file-backed catalogs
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
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        $messages = $this->messages[$locale->tag][$domain]
            ?? $this->messages[$locale->language][$domain]
            ?? [];

        return new MessageCatalogImpl($locale, $domain, $messages);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        // ArrayLoader is always available; ChainLoader should probe it last
        return true;
    }
}
