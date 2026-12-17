<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\ValueObject;

use KaririCode\I18n\Core\Cache\NullCatalogCache;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Enum\TextDirection;
use KaririCode\I18n\ValueObject\CatalogStats;
use KaririCode\I18n\ValueObject\CoverageReport;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReportsTest extends TestCase
{
    #[Test]
    public function catalogStatsReportTheEmptyRatioAndTheCacheHit(): void
    {
        $stats = new CatalogStats(keyCount: 3, emptyValueCount: 1, loadTimeMs: 1.234, memorySizeBytes: 40, fromCache: true);

        self::assertSame(0.3333, $stats->emptyRatio());
        self::assertSame('3 keys, 1 empty (33.3%), 1.23ms [cache]', $stats->summary());
    }

    #[Test]
    public function anEmptyCatalogHasNoEmptyRatio(): void
    {
        $stats = new CatalogStats(keyCount: 0, emptyValueCount: 0, loadTimeMs: 0.0, memorySizeBytes: 0, fromCache: false);

        self::assertSame(0.0, $stats->emptyRatio());
        self::assertSame('0 keys, 0 empty (0.0%), 0.00ms', $stats->summary());
    }

    #[Test]
    public function coverageCountsMissingAndEmptyKeysAgainstTheReference(): void
    {
        $report = $this->report(missing: ['a'], extra: ['x', 'y'], empty: ['b'], total: 3);

        self::assertSame(33.33, $report->coveragePercent());
        self::assertTrue($report->hasGaps());
        self::assertTrue($report->passes(33.33));
        self::assertFalse($report->passes(33.34));
        self::assertFalse($report->passes());
        self::assertSame('[pt-BR/en] messages: 33.33% coverage — 1 missing, 1 empty, 2 extra', $report->summary());
    }

    #[Test]
    public function extraKeysAloneAreNoGap(): void
    {
        $report = $this->report(missing: [], extra: ['orphan'], empty: [], total: 2);

        self::assertSame(100.0, $report->coveragePercent());
        self::assertFalse($report->hasGaps());
        self::assertTrue($report->passes());
    }

    #[Test]
    public function emptyKeysAloneAreAGap(): void
    {
        self::assertTrue($this->report(missing: [], extra: [], empty: ['b'], total: 2)->hasGaps());
    }

    #[Test]
    public function anEmptyReferenceIsFullyCovered(): void
    {
        self::assertSame(100.0, $this->report(missing: [], extra: ['x'], empty: [], total: 0)->coveragePercent());
    }

    #[Test]
    public function coverageNeverGoesBelowZero(): void
    {
        self::assertSame(0.0, $this->report(missing: ['a', 'b'], extra: [], empty: ['c'], total: 2)->coveragePercent());
    }

    #[Test]
    public function textDirectionRendersForHtmlAndCss(): void
    {
        self::assertSame(['ltr', 'dir-ltr'], [TextDirection::Ltr->htmlAttribute(), TextDirection::Ltr->cssClass()]);
        self::assertSame(['rtl', 'dir-rtl'], [TextDirection::Rtl->htmlAttribute(), TextDirection::Rtl->cssClass()]);
    }

    #[Test]
    public function theNullCacheKeepsNothing(): void
    {
        $cache = new NullCatalogCache();
        $pt = Locale::of('pt-BR');
        $catalog = new MessageCatalogImpl($pt, 'messages', ['a' => 'A']);

        $cache->set($catalog);
        $cache->warm([$catalog]);
        $cache->invalidate($pt, 'messages');
        $cache->invalidateLocale($pt);

        self::assertNull($cache->get($pt, 'messages'));
    }

    /**
     * @param list<string> $missing
     * @param list<string> $extra
     * @param list<string> $empty
     */
    private function report(array $missing, array $extra, array $empty, int $total): CoverageReport
    {
        return new CoverageReport(
            locale: Locale::of('pt-BR'),
            referenceLocale: Locale::of('en'),
            domain: 'messages',
            missingKeys: $missing,
            extraKeys: $extra,
            emptyKeys: $empty,
            totalReferenceKeys: $total,
            generatedAtMs: 0.5,
        );
    }
}
