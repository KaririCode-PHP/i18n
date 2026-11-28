<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── ValueObject: CoverageReport ──────────────────────────────────────

/**
 * Coverage gap analysis between a target locale and the reference locale.
 *
 * Produced by CoverageAnalyzer::analyze().
 * Used by the kcode i18n:audit CLI command and CI quality gates.
 */
final readonly class CoverageReport
{
    /**
     * @param list<string> $missingKeys   Keys in reference but absent in target
     * @param list<string> $extraKeys     Keys in target but absent in reference (orphans)
     * @param list<string> $emptyKeys     Keys present but with empty-string values
     */
    public function __construct(
        public Locale $locale,
        public Locale $referenceLocale,
        public string $domain,
        public array $missingKeys,
        public array $extraKeys,
        public array $emptyKeys,
        public int $totalReferenceKeys,
        public float $generatedAtMs,
    ) {}

    /**
     * Percentage of reference keys translated (0–100).
     */
    public function coveragePercent(): float
    {
        if ($this->totalReferenceKeys === 0) {
            return 100.0;
        }

        $translated = $this->totalReferenceKeys
            - count($this->missingKeys)
            - count($this->emptyKeys);

        return round(max(0.0, (float) $translated / (float) $this->totalReferenceKeys * 100.0), 2);
    }

    /**
     * Whether coverage meets the given threshold (default 100%).
     */
    public function passes(float $threshold = 100.0): bool
    {
        return $this->coveragePercent() >= $threshold;
    }

    /**
     * Whether there are any gaps at all.
     */
    public function hasGaps(): bool
    {
        return $this->missingKeys !== [] || $this->emptyKeys !== [];
    }

    /**
     * One-line CI-friendly summary.
     */
    public function summary(): string
    {
        return sprintf(
            '[%s/%s] %s: %.2f%% coverage — %d missing, %d empty, %d extra',
            (string) $this->locale,
            (string) $this->referenceLocale,
            $this->domain,
            $this->coveragePercent(),
            count($this->missingKeys),
            count($this->emptyKeys),
            count($this->extraKeys),
        );
    }
}
