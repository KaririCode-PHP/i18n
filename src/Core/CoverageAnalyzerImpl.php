<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\CoverageAnalyzer;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\ValueObject\CoverageReport;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: CoverageAnalyzerImpl ───────────────────────────────────────
// ARFA 1.3 P5 — Continuous observability: surfaces translation gaps
// as structured data, suitable for CI quality gates and dashboards.
// ─────────────────────────────────────────────────────────────────────

/**
 * Translation coverage gap analyzer.
 *
 * Computes three metrics against a reference locale (typically "en"):
 *   - Missing keys  (in reference, absent in target)
 *   - Extra keys    (in target, absent in reference — orphans)
 *   - Empty values  (present but blank — common after key addition)
 */
final class CoverageAnalyzerImpl implements CoverageAnalyzer
{
    /** @var list<Locale> */
    private array $supportedLocales;

    /** @var callable(Locale, string): ?MessageCatalog */
    private $catalogLoader;

    /**
     * @param list<Locale>                              $supportedLocales
     * @param callable(Locale, string): ?MessageCatalog $catalogLoader
     */
    public function __construct(
        array $supportedLocales,
        callable $catalogLoader,
    ) {
        $this->supportedLocales = $supportedLocales;
        $this->catalogLoader = $catalogLoader;
    }

    // ── CoverageAnalyzer ─────────────────────────────────────────────────

    #[\Override]
    public function analyze(Locale $locale, Locale $referenceLocale, string $domain): CoverageReport
    {
        $start = microtime(true) * 1000.0;

        $refCatalog = ($this->catalogLoader)($referenceLocale, $domain);
        $tgtCatalog = ($this->catalogLoader)($locale, $domain);

        $refKeys = $refCatalog !== null ? array_flip($refCatalog->keys()) : [];
        $tgtKeys = $tgtCatalog !== null ? array_flip($tgtCatalog->keys()) : [];

        $missingKeys = array_keys(array_diff_key($refKeys, $tgtKeys));
        $extraKeys   = array_keys(array_diff_key($tgtKeys, $refKeys));

        $emptyKeys = [];
        if ($tgtCatalog !== null) {
            foreach ($tgtCatalog->keys() as $key) {
                if (isset($refKeys[$key]) && ($tgtCatalog->get($key) ?? '') === '') {
                    $emptyKeys[] = $key;
                }
            }
        }

        sort($missingKeys);
        sort($extraKeys);
        sort($emptyKeys);

        return new CoverageReport(
            locale: $locale,
            referenceLocale: $referenceLocale,
            domain: $domain,
            missingKeys: $missingKeys,
            extraKeys: $extraKeys,
            emptyKeys: $emptyKeys,
            totalReferenceKeys: count($refKeys),
            generatedAtMs: (microtime(true) * 1000.0) - $start,
        );
    }

    #[\Override]
    public function analyzeAll(Locale $referenceLocale, string $domain): array
    {
        // array_filter() keeps keys; array_values() restores the list<> contract.
        return array_values(array_map(
            fn(Locale $locale): CoverageReport => $this->analyze($locale, $referenceLocale, $domain),
            array_filter(
                $this->supportedLocales,
                static fn(Locale $l): bool => !$l->equals($referenceLocale),
            ),
        ));
    }
}
