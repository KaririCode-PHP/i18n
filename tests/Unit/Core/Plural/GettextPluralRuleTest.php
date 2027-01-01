<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Plural;

use KaririCode\I18n\Core\Plural\GettextPluralRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(GettextPluralRule::class)]
final class GettextPluralRuleTest extends TestCase
{
    /**
     * The expressions that the gettext manual gives for its language
     * families, and some that only test the grammar. The forms of 0 to 24
     * and of 99 to 124 come from PHP's own operators.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function expressions(): iterable
    {
        yield 'one form' => ['nplurals=1; plural=0;', '0000000000000000000000000', '00000000000000000000000000'];
        yield 'Germanic' => ['nplurals=2; plural=n != 1;', '1011111111111111111111111', '11111111111111111111111111'];
        yield 'French' => ['nplurals=2; plural=n>1;', '0011111111111111111111111', '11111111111111111111111111'];
        yield 'Latvian' => ['nplurals=3; plural=n%10==1 && n%100!=11 ? 0 : n != 0 ? 1 : 2;', '2011111111111111111110111', '11011111111111111111110111'];
        yield 'Romanian' => ['nplurals=3; plural=n==1 ? 0 : (n==0 || (n%100 > 0 && n%100 < 20)) ? 1 : 2;', '1011111111111111111122222', '22111111111111111111122222'];
        yield 'Russian' => ['nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);', '2011122222222222222220111', '22011122222222222222220111'];
        yield 'Slovenian' => ['nplurals=4; plural=n%100==1 ? 0 : n%100==2 ? 1 : n%100==3 || n%100==4 ? 2 : 3;', '3012233333333333333333333', '33012233333333333333333333'];
        yield 'Arabic' => ['nplurals=6; plural=n==0 ? 0 : n==1 ? 1 : n==2 ? 2 : n%100>=3 && n%100<=10 ? 3 : n%100>=11 ? 4 : 5;', '0123333333344444444444444', '45553333333344444444444444'];
        yield 'a condition inside a condition' => ['nplurals=3; plural=n ? n%2 ? 1 : 2 : 0;', '0121212121212121212121212', '12121212121212121212121212'];
        yield 'operators of one rank, from the left' => ['nplurals=9; plural=n%9 - 1 - 1 + 2*3 - 6/4*2 - 2;', '0123456780123456780123456', '01234567801234567801234567'];
        yield 'not' => ['nplurals=2; plural=!n==1;', '1000000000000000000000000', '00000000000000000000000000'];
        yield 'not, twice, of a comparison' => ['nplurals=2; plural=!!(n >= 3) * 1;', '0001111111111111111111111', '11111111111111111111111111'];
        yield 'a form that the file does not have' => ['nplurals=2; plural=n;', '0100000000000000000000000', '00000000000000000000000000'];
        yield 'a division by zero' => ['nplurals=3; plural=n/0 + n%0 + 2;', '2222222222222222222222222', '22222222222222222222222222'];
    }

    #[DataProvider('expressions')]
    #[Test]
    public function aRuleGivesTheFormThatItsExpressionGives(string $header, string $from0, string $from99): void
    {
        $rule = GettextPluralRule::of('Plural-Forms: ' . $header);
        self::assertNotNull($rule);

        self::assertSame($from0, implode('', array_map($rule->formFor(...), range(0, 24))));
        self::assertSame($from99, implode('', array_map($rule->formFor(...), range(99, 124))));
    }

    #[Test]
    public function aCountThatIsNotAWholeNumberGoesThroughTheSameComparisons(): void
    {
        $rule = GettextPluralRule::of('nplurals=2; plural=n != 1;');
        self::assertNotNull($rule);

        self::assertSame([1, 0, 0, 1, 1], array_map($rule->formFor(...), [1.5, 1.0, -1, -2, \INF]));
    }

    /** @return iterable<string, array{string}> */
    public static function expressionsThatAreNone(): iterable
    {
        foreach (['', 'EXPRESSION', '(n', 'n)', 'n n', 'n ? 1', 'n : 1', '(n ? 1) : 2', 'n ? (1 : 2)', 'system(n)', 'n+', '*n', 'n!', '()', '1 ? 2 : 3 : 4', '(n))((n)', '$n', 'n = 1', '1.5'] as $expression) {
            yield "\"{$expression}\"" => ["nplurals=2; plural={$expression};"];
        }

        yield 'more than 1,000 characters' => ['nplurals=2; plural=' . str_repeat('(', 501) . 'n' . str_repeat(')', 501) . ';'];
        yield 'no form' => ['nplurals=0; plural=0;'];
        yield 'no number of forms' => ['plural=n != 1;'];
    }

    #[DataProvider('expressionsThatAreNone')]
    #[Group('fail-closed')]
    #[Test]
    public function whatIsNoExpressionGivesNoRule(string $header): void
    {
        self::assertNull(GettextPluralRule::of($header));
    }
}
