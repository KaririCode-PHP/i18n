<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Exception\InvalidIcuPatternException;
use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
use KaririCode\I18n\Core\Formatter\IcuFormatter;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Formatter: ICU parity ────────────────────────────────────────────
// The pure-PHP formatter must render exactly what ext-intl renders.
// Values stay below 1000: digit grouping is the documented deviation.
// ─────────────────────────────────────────────────────────────────────

#[RequiresPhpExtension('intl')]
final class CldrMessageFormatterIcuParityTest extends TestCase
{
    /**
     * @param array<array-key, mixed> $parameters
     */
    #[DataProvider('icuCases')]
    #[Test]
    public function outputMatchesIcu(string $locale, string $template, array $parameters): void
    {
        $expected = \MessageFormatter::formatMessage($locale, $template, $parameters);

        self::assertIsString($expected, 'ICU rejected the template: ' . intl_get_error_message());
        self::assertSame($expected, $this->formatter()->format($template, $parameters, Locale::of($locale)));
    }

    #[DataProvider('icuSyntaxErrors')]
    #[Test]
    public function rejectsWhatIcuRejects(string $template): void
    {
        self::assertFalse(\MessageFormatter::formatMessage('en', $template, ['n' => 1, 'g' => 'a']));

        $this->expectException(FormatterException::class);
        $this->formatter()->format($template, ['n' => 1, 'g' => 'a'], Locale::of('en'));
    }

    #[Test]
    public function numbersAreRenderedWithoutLocaleSymbols(): void
    {
        $template = '{n, plural, one {# книга} few {# книги} many {# книг} other {# книги}}';

        self::assertSame('1,5 книги', \MessageFormatter::formatMessage('ru', $template, ['n' => 1.5]));
        self::assertSame('1.5 книги', $this->formatter()->format($template, ['n' => 1.5], Locale::of('ru')));
    }

    /**
     * ext-intl gives an argument one type in the whole pattern: a number for
     * a plural, a text for the plain "{n}".
     */
    #[Test]
    public function thePlainCountInsideItsPluralIsRefusedByIntlWithTheRule(): void
    {
        $template = '{n, plural, one {You have {n} item} other {You have {n} items}}';

        self::assertSame('You have 2 items', $this->formatter()->format($template, ['n' => 2], Locale::of('en')));

        try {
            (new IcuFormatter())->format($template, ['n' => 2], Locale::of('en'));
            self::fail('Expected InvalidIcuPatternException');
        } catch (InvalidIcuPatternException $e) {
            self::assertSame(65804, $e->intlCode);
            self::assertStringEndsWith('an argument has two types; inside a plural write # or {name, number}', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string, array<array-key, mixed>}>
     */
    public static function icuCases(): iterable
    {
        $guests = '{guests, plural, offset:1 =0 {nobody} =1 {{host} alone} one {{host} and # other} other {{host} and # others}}';
        $books = '{n, plural, one {# книга} few {# книги} many {# книг} other {# книги}}';

        yield 'plural one' => ['en', '{count, plural, one {# item} other {# items}}', ['count' => 1]];
        yield 'plural other' => ['en', '{count, plural, one {# item} other {# items}}', ['count' => 5]];
        yield 'explicit zero' => ['en', '{count, plural, =0 {none} one {# item} other {# items}}', ['count' => 0]];
        yield 'explicit beats keyword' => ['en', '{n, plural, =1 {exact} one {cat} other {#}}', ['n' => 1.0]];
        yield 'select match' => ['en', '{g, select, male {He} female {She} other {They}}', ['g' => 'female']];
        yield 'select other' => ['en', '{g, select, male {He} female {She} other {They}}', ['g' => 'x']];
        yield 'nested plural pound' => ['en', '{a, plural, other {# apples and {b, plural, one {# pear} other {# pears}}}}', ['a' => 3, 'b' => 1]];
        yield 'plural inside select' => ['en', '{g, select, other {{n, plural, one {# msg} other {# msgs}}}}', ['g' => 'x', 'n' => 2]];
        yield 'pound literal in select' => ['en', '{n, plural, other {{g, select, other {# inside select}}}}', ['n' => 4, 'g' => 'x']];
        yield 'offset =0' => ['en', $guests, ['guests' => 0, 'host' => 'Ann']];
        yield 'offset =1' => ['en', $guests, ['guests' => 1, 'host' => 'Ann']];
        yield 'offset one' => ['en', $guests, ['guests' => 2, 'host' => 'Ann']];
        yield 'offset other' => ['en', $guests, ['guests' => 3, 'host' => 'Ann']];
        yield 'offset negative pound' => ['en', '{n, plural, offset:2 other {#}}', ['n' => 1]];
        yield 'doubled apostrophe' => ['fr', "L''utilisateur a {n, plural, one {# fichier} other {# fichiers}}", ['n' => 2]];
        yield 'lone apostrophe' => ['fr', "l'utilisateur a {n, plural, one {# fichier} other {# fichiers}}", ['n' => 1]];
        yield 'quoted braces' => ['en', "Use '{'braces'}' like {n, plural, other {#}}", ['n' => 7]];
        yield 'quoted pound' => ['en', "{n, plural, other {'#' items}}", ['n' => 7]];
        yield 'quoted syntax mix' => ['en', "Use '{'braces'}' and {n, plural, other {'#' here: #}}", ['n' => 7]];
        yield 'pound outside plural' => ['en', "'#' outside {n, plural, other {#}}", ['n' => 7]];
        yield 'quoted brace in branch' => ['en', "{n, plural, other {x '{' y}}", ['n' => 1]];
        yield 'escaped apostrophe' => ['en', "it''s {n, plural, other {#}}", ['n' => 1]];
        yield 'dangling quote' => ['en', "'{literal}' and '' and ' {n, plural, other {#}}", ['n' => 1]];
        yield 'unterminated quote' => ['en', "a '{b} c {n, plural, other {#}}", ['n' => 1]];
        yield 'fraction' => ['en', '{n, plural, one {# item} other {# items}}', ['n' => 1.5]];
        yield 'three fraction digits' => ['en', '{n, plural, one {#} other {#}}', ['n' => 1.23456]];
        yield 'negative' => ['en', '{n, plural, one {#} other {#}}', ['n' => -3]];
        yield 'no whitespace' => ['en', '{n,plural,one{#}other{# many}}', ['n' => 2]];
        yield 'extra whitespace' => ['en', '{ n , plural , one {#} other {#!} }', ['n' => 2]];
        yield 'numeric string' => ['en', '{n, plural, one {# x} other {# xs}}', ['n' => '5']];
        yield 'non-numeric string' => ['en', '{n, plural, one {# x} other {# xs}}', ['n' => 'abc']];
        yield 'missing plural arg' => ['en', '{n, plural, one {# x} other {# xs}}', []];
        yield 'missing simple arg' => ['en', 'Hi {name}, {n, plural, one {# msg} other {# msgs}}', ['n' => 1]];
        yield 'missing select arg' => ['en', '{g, select, a {A} other {O}}', []];
        yield 'positional args' => ['en', '{0} got {1, plural, one {# vote} other {# votes}}', ['Ann', 3]];
        yield 'digits as a selector' => ['en', '{n, plural, 1 {one} other {many}}', ['n' => 1]];
        yield 'duplicate selector' => ['en', '{n, plural, one {x} one {y} other {z}}', ['n' => 1]];
        yield 'number arg' => ['en', '{n, plural, other {{n, number}}}', ['n' => 123]];
        yield 'ru few' => ['ru', $books, ['n' => 22]];
        yield 'ru many' => ['ru', $books, ['n' => 5]];
        yield 'ru one' => ['ru', $books, ['n' => 21]];
        yield 'ar many' => ['ar', '{n, plural, zero {z} one {o} two {t} few {f} many {m} other {x}}', ['n' => 11]];
        yield 'pl many' => ['pl', '{n, plural, one {# plik} few {# pliki} many {# plików} other {# pliku}}', ['n' => 12]];
        yield 'pt-PT zero' => ['pt_PT', '{n, plural, one {# item} other {# itens}}', ['n' => 0]];
        yield 'pt-BR zero' => ['pt_BR', '{n, plural, one {# item} other {# itens}}', ['n' => 0]];
        yield 'he twenty' => ['he', '{n, plural, one {#} two {#} other {# (other)}}', ['n' => 20]];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function icuSyntaxErrors(): iterable
    {
        yield 'select without other' => ['{g, select, a {A} b {B}}'];
        yield 'plural without other' => ['{n, plural, one {#}}'];
        yield 'unterminated branch' => ['{n, plural, one {# x}'];
    }

    private function formatter(): CldrMessageFormatter
    {
        return new CldrMessageFormatter(new CldrPluralEngine());
    }
}
