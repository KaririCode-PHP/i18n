<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\CoverageAnalyzerImpl;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\ValueObject\Locale;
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

    public function testDetectsMissingKeys(): void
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

    public function testDetectsExtraKeys(): void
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

    public function testDetectsEmptyValueKeys(): void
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

    public function testFullCoverageReports100Percent(): void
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

    public function testCoveragePercentCalculation(): void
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
}
