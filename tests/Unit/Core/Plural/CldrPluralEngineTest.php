<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Plural;

use KaririCode\I18n\Enum\PluralCategory;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CldrPluralEngineTest extends TestCase
{
    private CldrPluralEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new CldrPluralEngine();
    }

    // ── English ──────────────────────────────────────────────────────────

    #[Test]
    public function englishOne(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, Locale::of('en')));
    }

    #[Test]
    public function englishOther(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(0, Locale::of('en')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2, Locale::of('en')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(100, Locale::of('en')));
    }

    // ── Portuguese ───────────────────────────────────────────────────────

    #[Test]
    public function portugueseOneForZeroAndOne(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(0, Locale::of('pt')));
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, Locale::of('pt')));
    }

    #[Test]
    public function portugueseOtherForTwo(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2, Locale::of('pt-BR')));
    }

    // ── Russian ──────────────────────────────────────────────────────────

    #[DataProvider('russianPluralProvider')]
    #[Test]
    public function russianPlural(int $n, PluralCategory $expected): void
    {
        self::assertSame($expected, $this->engine->categorize($n, Locale::of('ru')));
    }

    /**
     * @return list<array{int, PluralCategory}>
     */
    public static function russianPluralProvider(): array
    {
        return [
            [1,  PluralCategory::One],
            [21, PluralCategory::One],
            [2,  PluralCategory::Few],
            [3,  PluralCategory::Few],
            [4,  PluralCategory::Few],
            [22, PluralCategory::Few],
            [5,  PluralCategory::Many],
            [11, PluralCategory::Many],
            [12, PluralCategory::Many],
            [0,  PluralCategory::Many],
        ];
    }

    // ── Polish ───────────────────────────────────────────────────────────

    #[Test]
    public function polishOne(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, Locale::of('pl')));
    }

    #[Test]
    public function polishFew(): void
    {
        self::assertSame(PluralCategory::Few, $this->engine->categorize(2, Locale::of('pl')));
        self::assertSame(PluralCategory::Few, $this->engine->categorize(4, Locale::of('pl')));
    }

    #[Test]
    public function polishMany(): void
    {
        self::assertSame(PluralCategory::Many, $this->engine->categorize(5, Locale::of('pl')));
        self::assertSame(PluralCategory::Many, $this->engine->categorize(11, Locale::of('pl')));
    }

    // ── Arabic (6-way) ───────────────────────────────────────────────────

    #[Test]
    public function arabicZero(): void
    {
        self::assertSame(PluralCategory::Zero, $this->engine->categorize(0, Locale::of('ar')));
    }

    #[Test]
    public function arabicOne(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, Locale::of('ar')));
    }

    #[Test]
    public function arabicTwo(): void
    {
        self::assertSame(PluralCategory::Two, $this->engine->categorize(2, Locale::of('ar')));
    }

    #[Test]
    public function arabicFew(): void
    {
        self::assertSame(PluralCategory::Few, $this->engine->categorize(5, Locale::of('ar')));
        self::assertSame(PluralCategory::Few, $this->engine->categorize(10, Locale::of('ar')));
    }

    #[Test]
    public function arabicMany(): void
    {
        self::assertSame(PluralCategory::Many, $this->engine->categorize(11, Locale::of('ar')));
        self::assertSame(PluralCategory::Many, $this->engine->categorize(99, Locale::of('ar')));
    }

    #[Test]
    public function arabicOther(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(100, Locale::of('ar')));
    }

    // ── CJK (no plural) ──────────────────────────────────────────────────

    #[Test]
    public function chineseAlwaysOther(): void
    {
        $zh = Locale::of('zh');
        self::assertSame(PluralCategory::Other, $this->engine->categorize(0, $zh));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(1, $zh));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(100, $zh));
    }

    // ── Spanish (n=1 → one, else other — NOT French rule) ────────────────

    #[Test]
    public function spanishOnlyOneForIntegerOne(): void
    {
        $es = Locale::of('es');
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, $es));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(0, $es));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2, $es));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(21, $es));
    }

    // ── French (n∈{0,1} → one) ───────────────────────────────────────────

    #[Test]
    public function frenchZeroAndOneAreOne(): void
    {
        $fr = Locale::of('fr');
        self::assertSame(PluralCategory::One, $this->engine->categorize(0, $fr));
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, $fr));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2, $fr));
    }

    // ── Turkish (n=1 → one, else other) ──────────────────────────────────

    #[Test]
    public function turkishHasOneOther(): void
    {
        $tr = Locale::of('tr');
        self::assertSame(PluralCategory::One, $this->engine->categorize(1, $tr));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(0, $tr));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2, $tr));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(100, $tr));
    }

    // ── Unknown locale ───────────────────────────────────────────────────

    #[Test]
    public function unknownLocaleDefaultsToOther(): void
    {
        self::assertSame(
            PluralCategory::Other,
            $this->engine->categorize(1, Locale::of('xx')), // synthetic unknown
        );
    }

    // ── Fractional counts (CLDR operand v != 0) ──────────────────────────

    #[Test]
    public function englishFractionIsOther(): void
    {
        // PluralRule contract advertises "1.5 → other in English"
        self::assertSame(PluralCategory::Other, $this->engine->categorize(1.5, Locale::of('en')));
    }

    #[Test]
    public function russianFractionIsOther(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(1.5, Locale::of('ru')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2.5, Locale::of('ru')));
    }

    #[Test]
    public function polishFractionIsOther(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(1.5, Locale::of('pl')));
    }

    #[Test]
    public function czechFractionIsMany(): void
    {
        self::assertSame(PluralCategory::Many, $this->engine->categorize(1.5, Locale::of('cs')));
    }

    #[Test]
    public function romanianFractionIsFew(): void
    {
        self::assertSame(PluralCategory::Few, $this->engine->categorize(1.5, Locale::of('ro')));
    }

    #[Test]
    public function slovenianFractionIsFew(): void
    {
        self::assertSame(PluralCategory::Few, $this->engine->categorize(1.5, Locale::of('sl')));
    }

    #[Test]
    public function wholeFloatTreatedAsInteger(): void
    {
        // 2.0 has no visible fraction → behaves like integer 2
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2.0, Locale::of('en')));
        self::assertSame(PluralCategory::Few, $this->engine->categorize(2.0, Locale::of('ru')));
    }

    // ── appliesTo() ──────────────────────────────────────────────────────

    #[Test]
    public function appliesToKnownLocale(): void
    {
        self::assertTrue($this->engine->appliesTo(Locale::of('ru')));
        self::assertTrue($this->engine->appliesTo(Locale::of('pt-BR'))); // matches 'pt'
    }

    #[Test]
    public function notAppliesToUnknown(): void
    {
        self::assertFalse($this->engine->appliesTo(Locale::of('xx')));
    }

    // ── CLDR 47 regressions (found by the ICU parity suite) ──────────────

    #[Test]
    public function hebrewHasNoManyCategorySinceCldr42(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(20, Locale::of('he')));
        self::assertSame(PluralCategory::Two, $this->engine->categorize(2, Locale::of('he')));
    }

    #[Test]
    public function romanianFewCoversHundredsEndingOneToNineteen(): void
    {
        self::assertSame(PluralCategory::Few, $this->engine->categorize(101, Locale::of('ro')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(120, Locale::of('ro')));
    }

    #[Test]
    public function romanceMillionIsMany(): void
    {
        foreach (['fr', 'es', 'it', 'pt', 'ca'] as $tag) {
            self::assertSame(PluralCategory::Many, $this->engine->categorize(1_000_000, Locale::of($tag)), $tag);
        }

        self::assertSame(PluralCategory::Other, $this->engine->categorize(1_000_001, Locale::of('fr')));
    }

    #[Test]
    public function europeanPortugueseHasItsOwnRule(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(0, Locale::of('pt-BR')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(0, Locale::of('pt-PT')));
    }

    #[Test]
    public function danishFractionsBelowTwoAreOne(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(1.5, Locale::of('da')));
    }

    #[Test]
    public function arabicFractionsAreOther(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(2.5, Locale::of('ar')));
    }

    #[Test]
    public function southSlavicUsesFractionDigits(): void
    {
        self::assertSame(PluralCategory::One, $this->engine->categorize(21, Locale::of('hr')));
        self::assertSame(PluralCategory::One, $this->engine->categorize(1.1, Locale::of('sr')));
        self::assertSame(PluralCategory::Few, $this->engine->categorize(2.2, Locale::of('bs')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(11, Locale::of('hr')));
    }

    #[Test]
    public function nonFiniteValuesAreOther(): void
    {
        self::assertSame(PluralCategory::Other, $this->engine->categorize(INF, Locale::of('fr')));
        self::assertSame(PluralCategory::Other, $this->engine->categorize(NAN, Locale::of('fr')));
    }
}
