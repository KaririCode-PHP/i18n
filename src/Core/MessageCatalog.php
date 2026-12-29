<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Exception\InvalidCatalogMessageException;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\ValueObject\CatalogStats;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: MessageCatalog ─────────────────────────────────────────────
// ARFA 1.3 P1 — Immutable catalog snapshot.
// Readonly at construction; merge() returns a new instance.
// Nested keys (dot-notation) are pre-flattened on load for O(1) lookup.
// ─────────────────────────────────────────────────────────────────────

/**
 * The immutable, flat catalog of one locale and domain. Nested arrays are
 * flattened on construction (['foo' => ['bar' => 'baz']] becomes
 * ['foo.bar' => 'baz']), so get() is one array lookup, and every leaf is
 * checked: a message that is not text raises InvalidCatalogMessageException
 * (9115).
 *
 * Preconditions: leaves are strings, numbers, null or Stringable objects.
 *
 * Thread-safety: immutable; merge() returns a new catalog.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $catalog = new MessageCatalog(Locale::of('pt-BR'), 'messages', ['app' => ['title' => 'Início']]);
 *
 * assert($catalog->get('app.title') === 'Início');
 * assert($catalog->keys() === ['app.title'] && !$catalog->has('app'));
 * ```
 *
 * References: ADR-I18N-002, ADR-I18N-007 (the constructor's parameters);
 * Spec V4.3.3 §5.2. ARFA 1.3 P1: immutable snapshot; P5: stats().
 *
 * @see https://unicode.org/reports/tr35/
 *
 * @api
 */
final readonly class MessageCatalog implements MessageCatalogContract
{
    /**
     * Flat key → message map. PHP stores numeric-string keys ("404") as
     * integers, so keys() casts them back to strings.
     *
     * @var array<array-key, string>
     */
    private array $messages;

    private CatalogStats $cachedStats;

    /**
     * @param array<array-key, mixed> $messages   Nested or flat array (auto-flattened)
     * @param float                   $loadTimeMs Wall-clock time to load this catalog
     * @param bool                    $fromCache  Whether this catalog was loaded from cache
     *
     * @throws InvalidCatalogMessageException when a leaf is not a string, int, float, null or Stringable
     */
    public function __construct(
        private Locale $locale,
        private string $domain,
        array $messages,
        float $loadTimeMs = 0.0,
        bool $fromCache = false,
    ) {
        $flat = [];
        self::flattenInto(messages: $messages, prefix: '', flat: $flat);
        $this->messages = $flat;
        $this->cachedStats = self::buildStats(messages: $flat, loadTimeMs: $loadTimeMs, fromCache: $fromCache);
    }

    // ── MessageCatalog ───────────────────────────────────────────────────

    #[\Override]
    public function get(string $key): ?string
    {
        return $this->messages[$key] ?? null;
    }

    #[\Override]
    public function has(string $key): bool
    {
        return isset($this->messages[$key]);
    }

    #[\Override]
    public function keys(): array
    {
        return array_map(static fn(int|string $key): string => (string) $key, array_keys($this->messages));
    }

    #[\Override]
    public function locale(): Locale
    {
        return $this->locale;
    }

    #[\Override]
    public function domain(): string
    {
        return $this->domain;
    }

    #[\Override]
    public function merge(MessageCatalogContract $other): static
    {
        $overlay = [];
        foreach ($other->keys() as $key) {
            $overlay[$key] = $other->get($key) ?? '';
        }

        // array_replace() keeps numeric keys ("404"); array_merge() would
        // renumber them. The overlay wins on collision (ARFA 1.3 P1: new instance).
        return new self(locale: $this->locale, domain: $this->domain, messages: array_replace($this->messages, $overlay));
    }

    #[\Override]
    public function stats(): CatalogStats
    {
        return $this->cachedStats;
    }

    // ── Internal ─────────────────────────────────────────────────────────

    /**
     * Flatten nested arrays to dot-notation keys, validating each leaf.
     *
     * @param array<array-key, mixed>  $messages
     * @param array<array-key, string> $flat
     */
    private static function flattenInto(array $messages, string $prefix, array &$flat): void
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next; catalog leaves are untyped and each is checked below (E-077). */
        foreach ($messages as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                self::flattenInto(messages: $value, prefix: $fullKey, flat: $flat);

                continue;
            }

            $flat[$fullKey] = match (true) {
                is_string($value) => $value,
                is_int($value), is_float($value) => (string) $value,
                $value === null => '',
                $value instanceof \Stringable => (string) $value,
                default => throw InvalidCatalogMessageException::unsupportedType($fullKey, get_debug_type($value)),
            };
        }
    }

    /**
     * @param array<array-key, string> $messages
     */
    private static function buildStats(array $messages, float $loadTimeMs, bool $fromCache): CatalogStats
    {
        $empty = 0;
        $bytes = 0;

        foreach ($messages as $key => $message) {
            $empty += $message === '' ? 1 : 0;
            $bytes += strlen((string) $key) + strlen($message);
        }

        return new CatalogStats(
            keyCount: count($messages),
            emptyValueCount: $empty,
            loadTimeMs: $loadTimeMs,
            memorySizeBytes: $bytes,
            fromCache: $fromCache,
        );
    }
}
