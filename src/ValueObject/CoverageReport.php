<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

// ── ValueObject: CoverageReport ──────────────────────────────────────

/**
 * The coverage of one locale against the reference locale for a domain:
 * missing, extra and empty keys, the percentage covered, and whether it
 * passes a threshold — the output of the coverage audit.
 *
 * Preconditions: built by CoverageAnalyzer.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\ValueObject\CoverageReport;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $report = new CoverageReport(
 *     Locale::of('pt-BR'),
 *     Locale::of('en'),
 *     'messages',
 *     missingKeys: ['back'],
 *     extraKeys: [],
 *     emptyKeys: [],
 *     totalReferenceKeys: 20,
 *     generatedAtMs: 0.4,
 * );
 *
 * assert($report->coveragePercent() === 95.0 && $report->passes(95.0) && $report->hasGaps());
 * ```
 *
 * References: SPEC-I18N-001; Spec V4.3.3 §5.2. ARFA 1.3 P5: coverage as
 * data.
 *
 * @see https://unicode.org/reports/tr35/
 *
 * @api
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
     * Percentage of reference keys translated (0–100), rounded to two
     * decimals: 100.0 can hide a gap in a large catalog.
     */
    public function coveragePercent(): float
    {
        return round($this->share(), 2);
    }

    /**
     * Whether coverage meets the given threshold (default 100%). The exact
     * share counts, not coveragePercent(): with a gap, 100 never passes.
     */
    public function passes(float $threshold = 100.0): bool
    {
        // Nine decimals drop the noise of the division (28.999999999999996), never a key.
        return round($this->share(), 9) >= $threshold;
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

    /**
     * The covered share in percent, not rounded; 100 when the reference has
     * no keys.
     */
    private function share(): float
    {
        if ($this->totalReferenceKeys === 0) {
            return 100.0;
        }

        $translated = $this->totalReferenceKeys
            - count($this->missingKeys)
            - count($this->emptyKeys);

        return max(0.0, (float) $translated / (float) $this->totalReferenceKeys * 100.0);
    }
}
