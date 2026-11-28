<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\CatalogStats;
use KaririCode\I18n\ValueObject\Locale;

// ── Contract: MessageCatalog ─────────────────────────────────────────
// ARFA 1.3 P1 — Immutable catalog snapshot.
// Loaded once, shared across requests without locking overhead.
// ─────────────────────────────────────────────────────────────────────

/**
 * Immutable snapshot of translated messages for one locale + domain.
 *
 * Catalogs are never mutated after construction; loaders produce new
 * instances via merge(). This ensures thread-safety in Swoole/FrankenPHP.
 */
interface MessageCatalog
{
    /**
     * Retrieve the raw message template for a dot-notation key.
     *
     * Returns null when the key is absent (never throws).
     * Callers decide whether to fallback, dispatch event, or log.
     */
    public function get(string $key): ?string;

    /**
     * Whether the catalog contains this key.
     */
    public function has(string $key): bool;

    /**
     * All message keys defined in this catalog.
     *
     * @return list<string>
     */
    public function keys(): array;

    /**
     * Locale this catalog covers.
     */
    public function locale(): Locale;

    /**
     * Domain (e.g. "messages", "validators", "emails").
     */
    public function domain(): string;

    /**
     * Merge another catalog's messages into this one.
     *
     * ARFA 1.3 P1 — returns a new catalog; $this unchanged.
     * Later catalog wins on key collision (overlay semantics).
     */
    public function merge(MessageCatalog $other): static;

    /**
     * Operational statistics (key count, null ratio, load time).
     */
    public function stats(): CatalogStats;
}
