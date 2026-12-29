<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── ValueObject: CatalogStats ────────────────────────────────────────

/**
 * The operational numbers of one catalog: key count, empty values, load
 * time, size in bytes and whether it came from a cache.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $catalog = new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay', 'back' => '']);
 * $stats = $catalog->stats();
 *
 * assert($stats->emptyRatio() === 0.5);
 * assert(str_starts_with($stats->summary(), '2 keys, 1 empty (50.0%)'));
 * ```
 *
 * References: ADR-I18N-003; Spec V4.3.3 §5.2. ARFA 1.3 P5: catalog
 * telemetry.
 *
 * @see https://opentelemetry.io/docs/concepts/signals/metrics/
 *
 * @api
 */
final readonly class CatalogStats
{
    public function __construct(
        /** Total message keys in this catalog. */
        public int $keyCount,
        /** Number of keys with empty-string values. */
        public int $emptyValueCount,
        /** Wall-clock time to load this catalog, in milliseconds. */
        public float $loadTimeMs,
        /** Byte length of all keys and messages (payload only, excludes PHP overhead). */
        public int $memorySizeBytes,
        /** Whether this catalog was loaded from cache. */
        public bool $fromCache,
    ) {}

    /**
     * Ratio of empty-value keys (0.0–1.0).
     */
    public function emptyRatio(): float
    {
        return $this->keyCount === 0 ? 0.0
            : round($this->emptyValueCount / $this->keyCount, 4);
    }

    /**
     * Human-readable summary for log output.
     */
    public function summary(): string
    {
        return sprintf(
            '%d keys, %d empty (%.1f%%), %.2fms%s',
            $this->keyCount,
            $this->emptyValueCount,
            $this->emptyRatio() * 100.0,
            $this->loadTimeMs,
            $this->fromCache ? ' [cache]' : '',
        );
    }
}
