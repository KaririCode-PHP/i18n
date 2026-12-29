<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\CoverageReport;
use KaririCode\I18n\ValueObject\Locale;

// ── Contract: CoverageAnalyzer ───────────────────────────────────────

/**
 * The port for auditing translation coverage: which keys of a reference
 * locale are missing, extra or empty in another, for CI gates and
 * dashboards.
 *
 * Preconditions: the catalogs it compares can be loaded.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: loads catalogs through the implementation's loader.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $catalogs = [
 *     'en' => new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay', 'back' => 'Back']),
 *     'pt-BR' => new MessageCatalog(Locale::of('pt-BR'), 'messages', ['pay' => 'Pagar']),
 * ];
 * $analyzer = new \KaririCode\I18n\Core\CoverageAnalyzer(
 *     [Locale::of('en'), Locale::of('pt-BR')],
 *     static fn (Locale $locale, string $domain) => $catalogs[$locale->tag] ?? null,
 * );
 * $report = $analyzer->analyze(Locale::of('pt-BR'), Locale::of('en'), 'messages');
 *
 * assert($report->missingKeys === ['back'] && !$report->passes(95.0));
 * ```
 *
 * References: SPEC-I18N-001; Spec V4.3.3 §5. ARFA 1.3 P5: coverage as data.
 *
 * @see https://unicode.org/reports/tr35/
 *
 * @api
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
