<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Plural;

use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Plural: ICU parity ───────────────────────────────────────────────
// ext-intl is the oracle: each explicit rule must select the same CLDR
// category as ICU for integers, large values, fractions and negatives.
// ─────────────────────────────────────────────────────────────────────

#[RequiresPhpExtension('intl')]
final class CldrPluralEngineIcuParityTest extends TestCase
{
    private const string PATTERN = '{n, plural, zero{zero} one{one} two{two} few{few} many{many} other{other}}';

    #[Test]
    public function everyRuleMatchesIcu(): void
    {
        $engine = new CldrPluralEngine();
        $samples = array_merge(
            range(0, 230),
            [1000, 1001, 1011, 1021, 10000, 100000, 1000000, 1000001, 2000000, 10000000, 123456789],
            [0.0, 0.1, 0.25, 0.5, 1.0, 1.1, 1.11, 1.21, 1.5, 2.0, 2.2, 2.25, 2.5, 3.0, 3.5, 4.5, 5.0, 5.2,
                5.5, 11.5, 11.25, 21.0, 21.25, 21.5, 101.5, 1.0004, 1.23456, 0.001, 12.12, 22.22],
            [-1, -2, -5, -21, -1.5],
        );

        $mismatches = [];
        foreach ($engine->supportedLocales() as $tag) {
            $locale = Locale::of($tag);
            foreach ($samples as $n) {
                $icu = \MessageFormatter::formatMessage($locale->toPosix(), self::PATTERN, ['n' => $n]);
                $ours = $engine->categorize($n, $locale)->cldrKeyword();
                if ($icu !== $ours) {
                    $mismatches[] = sprintf('%s(%s): ours=%s icu=%s', $tag, var_export($n, true), $ours, var_export($icu, true));
                }
            }
        }

        self::assertCount(43, $engine->supportedLocales());
        self::assertSame([], $mismatches, 'ICU ' . INTL_ICU_VERSION);
    }
}
