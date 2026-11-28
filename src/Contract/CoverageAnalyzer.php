<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\CoverageReport;
use KaririCode\I18n\ValueObject\Locale;

// ── Contract: CoverageAnalyzer ───────────────────────────────────────

/**
 * Audits translation coverage across locales and domains.
 *
 * Answers: "Which keys are missing in pt_BR that exist in en?"
 * Used by the kcode i18n:audit CLI command and CI quality gates.
 *
 * ARFA 1.3 P5 — continuous observability.
 */
interface CoverageAnalyzer
{
    /**
     * Compute coverage for $locale against $referenceLocale.
     *
     * The reference locale (typically "en") defines the full key set.
     * Missing keys, extra keys, and empty-string values are all reported.
     */
    public function analyze(
        Locale $locale,
        Locale $referenceLocale,
        string $domain,
    ): CoverageReport;

    /**
     * Compute coverage for all configured locales in one pass.
     *
     * @return list<CoverageReport>
     */
    public function analyzeAll(Locale $referenceLocale, string $domain): array;
}
