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
 * An immutable snapshot of the messages of one locale and domain, flat by
 * dot-notation key, with its statistics. merge() returns a new catalog, so
 * one instance can be shared between requests without locks.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $base = new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay']);
 * $tenant = new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay now']);
 * $merged = $base->merge($tenant);
 *
 * assert($merged->get('pay') === 'Pay now' && $base->get('pay') === 'Pay');
 * assert($merged->stats()->keyCount === 1);
 * ```
 *
 * References: ADR-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P1: an immutable
 * snapshot.
 *
 * @see https://unicode.org/reports/tr35/
 *
 * @api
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
