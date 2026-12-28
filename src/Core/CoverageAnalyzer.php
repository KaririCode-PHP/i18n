<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core;

use KaririCode\I18n\Contract\CoverageAnalyzer as CoverageAnalyzerContract;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\ValueObject\CoverageReport;
use KaririCode\I18n\ValueObject\Locale;

// ── Core: CoverageAnalyzer ───────────────────────────────────────────
// ARFA 1.3 P5 — Continuous observability: surfaces translation gaps
// as structured data, suitable for CI quality gates and dashboards.
// ─────────────────────────────────────────────────────────────────────

/**
 * Measures translation coverage against a reference locale (usually "en"):
 * keys missing from the target, extra keys the reference no longer has
 * (orphans), and keys present but empty — common right after a key is
 * added.
 *
 * Preconditions: the catalog loader returns the catalog of a locale and
 * domain, or null when there is none (counted as empty).
 *
 * Thread-safety: holds only its configuration; safe to share.
 *
 * Side effects: calls the catalog loader.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\CoverageAnalyzer;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $catalogs = [
 *     'en' => new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay', 'back' => 'Back']),
 *     'pt-BR' => new MessageCatalog(
 *         Locale::of('pt-BR'),
 *         'messages',
 *         ['pay' => 'Pagar', 'back' => ''],
 *     ),
 * ];
 * $analyzer = new CoverageAnalyzer(
 *     [Locale::of('en'), Locale::of('pt-BR')],
 *     static fn (Locale $locale, string $domain) => $catalogs[$locale->tag] ?? null,
 * );
 * [$report] = $analyzer->analyzeAll(Locale::of('en'), 'messages');
 *
 * assert($report->emptyKeys === ['back'] && $report->coveragePercent() === 50.0);
 * ```
 *
 * References: SPEC-I18N-001; Spec V4.3.3 §5. ARFA 1.3 P5: gaps as
 * structured data for CI gates and dashboards.
 *
 * @see https://unicode.org/reports/tr35/
 *
 * @api
 */
final class CoverageAnalyzer implements CoverageAnalyzerContract
{
    /** @var list<Locale> */
    private array $supportedLocales;

    /** @var callable(Locale, string): ?MessageCatalogContract */
    private $catalogLoader;

    /**
     * @param list<Locale>                              $supportedLocales
     * @param callable(Locale, string): ?MessageCatalogContract $catalogLoader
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

        $missingKeys = self::names(array_diff_key($refKeys, $tgtKeys));
        $extraKeys   = self::names(array_diff_key($tgtKeys, $refKeys));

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
            fn(Locale $locale): CoverageReport => $this->analyze(locale: $locale, referenceLocale: $referenceLocale, domain: $domain),
            array_filter(
                $this->supportedLocales,
                static fn(Locale $l): bool => !$l->equals($referenceLocale),
            ),
        ));
    }

    /**
     * The keys as text: PHP holds a key such as "404" as an integer.
     *
     * @param array<array-key, int> $index
     *
     * @return list<string>
     */
    private static function names(array $index): array
    {
        return array_map(static fn(int|string $key): string => (string) $key, array_keys($index));
    }
}
