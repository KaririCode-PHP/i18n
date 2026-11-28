<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── ValueObject: CatalogStats ────────────────────────────────────────

/**
 * Operational statistics for a MessageCatalog instance.
 *
 * Produced by MessageCatalog::stats() — zero external calls.
 * ARFA 1.3 P5 — continuous observability.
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
