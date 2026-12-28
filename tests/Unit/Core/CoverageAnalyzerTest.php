<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core;

use KaririCode\I18n\Core\CoverageAnalyzer;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CoverageAnalyzerTest extends TestCase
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
        $enCatalog = new MessageCatalog($this->en, 'messages', [
            'a' => 'A',
            'b' => 'B',
            'c' => 'C',
        ]);

        $ptCatalog = new MessageCatalog($this->ptBr, 'messages', [
            'a' => 'A_pt',
        ]);

        $analyzer = new CoverageAnalyzer(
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
        $enCatalog = new MessageCatalog($this->en, 'messages', ['a' => 'A']);
        $ptCatalog = new MessageCatalog($this->ptBr, 'messages', ['a' => 'A_pt', 'extra' => 'X']);

        $analyzer = new CoverageAnalyzer(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $enCatalog : $ptCatalog,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertContains('extra', $report->extraKeys);
    }

    #[Test]
    public function detectsEmptyValueKeys(): void
    {
        $enCatalog = new MessageCatalog($this->en, 'messages', ['a' => 'A', 'b' => 'B']);
        $ptCatalog = new MessageCatalog($this->ptBr, 'messages', ['a' => '', 'b' => 'B_pt']);

        $analyzer = new CoverageAnalyzer(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $enCatalog : $ptCatalog,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertContains('a', $report->emptyKeys);
    }

    #[Test]
    public function fullCoverageReports100Percent(): void
    {
        $catalog = new MessageCatalog($this->en, 'messages', ['a' => 'A', 'b' => 'B']);
        $ptFull  = new MessageCatalog($this->ptBr, 'messages', ['a' => 'A_pt', 'b' => 'B_pt']);

        $analyzer = new CoverageAnalyzer(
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
        $enCatalog = new MessageCatalog($this->en, 'messages', [
            'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D',
        ]);

        $ptCatalog = new MessageCatalog($this->ptBr, 'messages', [
            'a' => 'A_pt', 'b' => 'B_pt', // only 2/4 = 50%
        ]);

        $analyzer = new CoverageAnalyzer(
            [$this->ptBr],
            fn(Locale $locale, string $domain) => $locale->tag === 'en' ? $enCatalog : $ptCatalog,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertSame(50.0, $report->coveragePercent());
        self::assertFalse($report->passes(80.0));
    }

    /**
     * PHP keeps "404" as an integer key of an array; a report holds texts.
     */
    #[Test]
    public function aNumericKeyIsReportedAsText(): void
    {
        $catalogs = [
            'en' => new MessageCatalog($this->en, 'messages', ['404' => 'Not found', '500' => 'Error']),
            'pt-BR' => new MessageCatalog($this->ptBr, 'messages', ['500' => '', '503' => 'Em manutenção']),
        ];
        $analyzer = new CoverageAnalyzer(
            [$this->ptBr],
            static fn(Locale $locale, string $domain): ?MessageCatalog => $catalogs[$locale->tag] ?? null,
        );

        $report = $analyzer->analyze($this->ptBr, $this->en, 'messages');

        self::assertSame([['404'], ['500'], ['503']], [$report->missingKeys, $report->emptyKeys, $report->extraKeys]);
    }

    #[Test]
    public function analyzeAllReportsEverySupportedLocaleButTheReference(): void
    {
        $es = Locale::of('es');
        $catalogs = [
            'en' => new MessageCatalog($this->en, 'messages', ['a' => 'A', 'b' => 'B']),
            'pt-BR' => new MessageCatalog($this->ptBr, 'messages', ['a' => 'A']),
            'es' => new MessageCatalog($es, 'messages', ['a' => 'A', 'b' => 'B']),
        ];

        $analyzer = new CoverageAnalyzer(
            [$this->en, $this->ptBr, $es],
            static fn(Locale $locale, string $domain): ?MessageCatalog => $catalogs[$locale->tag] ?? null,
        );

        $reports = $analyzer->analyzeAll($this->en, 'messages');

        self::assertSame(['pt-BR', 'es'], array_map(static fn($report): string => $report->locale->tag, $reports));
        self::assertSame([['b'], []], array_map(static fn($report): array => $report->missingKeys, $reports));
        self::assertSame([0, 1], array_keys($reports));
    }
}
