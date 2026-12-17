<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\CoverageAnalyzerImpl;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CoverageAnalyzerImplTest extends TestCase
{
    private Locale $en;
    private Locale $ptBr;

    protected function setUp(): void
    {
        $this->en   = Locale::of('en');
        $this->ptBr = Locale::of('pt-BR');
    }

    #[Test]
    public function detectsMissingKeys(): void
    {
        $enCatalog = new MessageCatalogImpl($this->en, 'messages', [
            'a' => 'A',
            'b' => 'B',
            'c' => 'C',
        ]);

        $ptCatalog = new MessageCatalogImpl($this->ptBr, 'messages', [
            'a' => 'A_pt',
        ]);

        $analyzer = new CoverageAnalyzerImpl(
            [$this->ptBr],
            function (Locale $locale, string $domain) use ($enCatalog, $ptCatalog) {
                return $locale->tag === 'en' ? $enCatalog : $ptCatalog;
            },
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertContains('b', $report->missingKeys);
        self::assertContains('c', $report->missingKeys);
        self::assertSame([], $report->extraKeys);
    }

    #[Test]
    public function detectsExtraKeys(): void
    {
        $enCatalog = new MessageCatalogImpl($this->en, 'messages', ['a' => 'A']);
        $ptCatalog = new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A_pt', 'extra' => 'X']);

        $analyzer = new CoverageAnalyzerImpl(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $enCatalog : $ptCatalog,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertContains('extra', $report->extraKeys);
    }

    #[Test]
    public function detectsEmptyValueKeys(): void
    {
        $enCatalog = new MessageCatalogImpl($this->en, 'messages', ['a' => 'A', 'b' => 'B']);
        $ptCatalog = new MessageCatalogImpl($this->ptBr, 'messages', ['a' => '', 'b' => 'B_pt']);

        $analyzer = new CoverageAnalyzerImpl(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $enCatalog : $ptCatalog,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertContains('a', $report->emptyKeys);
    }

    #[Test]
    public function fullCoverageReports100Percent(): void
    {
        $catalog = new MessageCatalogImpl($this->en, 'messages', ['a' => 'A', 'b' => 'B']);
        $ptFull  = new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A_pt', 'b' => 'B_pt']);

        $analyzer = new CoverageAnalyzerImpl(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $catalog : $ptFull,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertSame(100.0, $report->coveragePercent());
        self::assertTrue($report->passes());
        self::assertFalse($report->hasGaps());
    }

    #[Test]
    public function coveragePercentCalculation(): void
    {
        $enCatalog = new MessageCatalogImpl($this->en, 'messages', [
            'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D',
        ]);

        $ptCatalog = new MessageCatalogImpl($this->ptBr, 'messages', [
            'a' => 'A_pt', 'b' => 'B_pt', // only 2/4 = 50%
        ]);

        $analyzer = new CoverageAnalyzerImpl(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $enCatalog : $ptCatalog,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertSame(50.0, $report->coveragePercent());
        self::assertFalse($report->passes(80.0));
    }

    #[Test]
    public function analyzeAllReportsEverySupportedLocaleButTheReference(): void
    {
        $es = Locale::of('es');
        $catalogs = [
            'en' => new MessageCatalogImpl($this->en, 'messages', ['a' => 'A', 'b' => 'B']),
            'pt-BR' => new MessageCatalogImpl($this->ptBr, 'messages', ['a' => 'A']),
            'es' => new MessageCatalogImpl($es, 'messages', ['a' => 'A', 'b' => 'B']),
        ];

        $analyzer = new CoverageAnalyzerImpl(
            [$this->en, $this->ptBr, $es],
            static fn(Locale $locale, string $domain): ?MessageCatalogImpl => $catalogs[$locale->tag] ?? null,
        );

        $reports = $analyzer->analyzeAll($this->en, 'messages');

        self::assertSame(['pt-BR', 'es'], array_map(static fn($report): string => $report->locale->tag, $reports));
        self::assertSame([['b'], []], array_map(static fn($report): array => $report->missingKeys, $reports));
        self::assertSame([0, 1], array_keys($reports));
    }
}
