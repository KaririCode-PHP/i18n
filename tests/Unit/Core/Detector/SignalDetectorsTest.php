<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Detector;

use KaririCode\I18n\Core\LocaleNegotiatorImpl;
use KaririCode\I18n\Core\Detector\CookieDetector;
use KaririCode\I18n\Core\Detector\HeaderDetector;
use KaririCode\I18n\Core\Detector\UrlDetector;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SignalDetectorsTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, ?string}>
     */
    public static function urlContexts(): iterable
    {
        yield 'path prefix' => [['path' => '/pt-BR/dashboard'], 'pt-BR'];
        yield 'path without trailing slash' => [['path' => '/pt-BR'], 'pt-BR'];
        yield 'request_uri when there is no path' => [['request_uri' => '/en/about'], 'en'];
        yield 'POSIX tag in the path' => [['path' => '/pt_BR/x'], null];
        yield 'unsupported path prefix' => [['path' => '/fr/x'], null];
        yield 'a path segment that is not a tag' => [['path' => '/dashboard/pt-BR'], null];
        yield 'a tag followed by a newline' => [['path' => "/pt-BR\n"], null];
        yield 'query map' => [['query' => ['lang' => 'pt-BR']], 'pt-BR'];
        yield 'query parameter in the bag' => [['lang' => 'pt-br'], 'pt-BR'];
        yield 'query map wins over the bag' => [['query' => ['lang' => 'en'], 'lang' => 'pt-BR'], 'en'];
        yield 'null in the query map falls back to the bag' => [['query' => ['lang' => null], 'lang' => 'en'], 'en'];
        yield 'unsupported query value' => [['query' => ['lang' => 'fr']], null];
        yield 'malformed query value' => [['lang' => 'x_'], null];
        yield 'empty query value' => [['lang' => ''], null];
        yield 'non-string query value' => [['lang' => ['pt-BR']], null];
        yield 'path wins over query' => [['path' => '/en/x', 'lang' => 'pt-BR'], 'en'];
        yield 'unsupported path falls back to the query' => [['path' => '/fr/x', 'lang' => 'pt-BR'], 'pt-BR'];
        yield 'nothing to read' => [[], null];
    }

    /**
     * @param array<string, mixed> $context
     */
    #[DataProvider('urlContexts')]
    #[Test]
    public function urlDetectorReadsThePathThenTheQuery(array $context, ?string $expected): void
    {
        $detector = new UrlDetector(['en', 'pt_BR']);

        self::assertSame($expected, $detector->detect($context)?->tag);
        self::assertSame(10, $detector->priority());
    }

    #[Test]
    public function urlDetectorReadsACustomQueryParameter(): void
    {
        $detector = new UrlDetector(['en', 'pt-BR'], queryParam: 'locale');

        self::assertSame('pt-BR', $detector->detect(['query' => ['locale' => 'pt-BR']])?->tag);
        self::assertNull($detector->detect(['query' => ['lang' => 'pt-BR']]));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>, ?string}>
     */
    public static function cookieContexts(): iterable
    {
        yield 'supported cookie' => [['cookies' => ['locale' => 'pt-BR']], ['en', 'pt-BR'], 'pt-BR'];
        yield 'the "cookie" key' => [['cookie' => ['locale' => 'en']], ['en'], 'en'];
        yield 'regional variant of a supported language' => [['cookies' => ['locale' => 'pt-PT']], ['pt'], 'pt-PT'];
        yield 'unsupported cookie' => [['cookies' => ['locale' => 'fr']], ['en'], null];
        yield 'any well-formed tag when nothing is configured' => [['cookies' => ['locale' => 'fr-CA']], [], 'fr-CA'];
        yield 'malformed cookie' => [['cookies' => ['locale' => 'x_']], [], null];
        yield 'empty cookie' => [['cookies' => ['locale' => '']], [], null];
        yield 'non-string cookie' => [['cookies' => ['locale' => 7]], [], null];
        yield 'cookie bag that is not a map' => [['cookies' => 'locale=pt-BR'], [], null];
        yield 'no cookie' => [['cookies' => []], ['en'], null];
    }

    /**
     * @param array<string, mixed> $context
     * @param list<string>         $supported
     */
    #[DataProvider('cookieContexts')]
    #[Test]
    public function cookieDetectorAcceptsOnlyWhatItSupports(array $context, array $supported, ?string $expected): void
    {
        $detector = new CookieDetector('locale', array_map(Locale::of(...), $supported));

        self::assertSame($expected, $detector->detect($context)?->tag);
        self::assertSame(40, $detector->priority());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, ?string}>
     */
    public static function headerContexts(): iterable
    {
        yield 'accept_language key' => [['accept_language' => 'pt-BR,en;q=0.5'], 'pt-BR'];
        yield 'plain header map, any case' => [['headers' => ['ACCEPT-LANGUAGE' => 'en']], 'en'];
        yield 'PSR-7 header lines are joined' => [['headers' => ['Accept-Language' => ['fr', 'pt-BR;q=0.8']]], 'pt-BR'];
        yield 'non-string PSR-7 lines are skipped' => [['headers' => ['Accept-Language' => [7, 'en']]], 'en'];
        yield 'PSR-7 header without string lines' => [['headers' => ['Accept-Language' => [7]]], null];
        yield 'other headers only' => [['headers' => ['Accept' => 'text/html']], null];
        yield 'headers that are not a map' => [['headers' => 'Accept-Language: en'], null];
        yield 'blank header' => [['accept_language' => '   '], null];
        yield 'only languages the application lacks' => [['accept_language' => 'fr,de;q=0.8'], null];
        yield 'nothing to read' => [[], null];
    }

    /**
     * @param array<string, mixed> $context
     */
    #[DataProvider('headerContexts')]
    #[Test]
    public function headerDetectorNegotiatesAcceptLanguage(array $context, ?string $expected): void
    {
        $supported = [Locale::of('en'), Locale::of('pt-BR')];
        $detector = new HeaderDetector(new LocaleNegotiatorImpl(Locale::of('en')), $supported);

        self::assertSame($expected, $detector->detect($context)?->tag);
        self::assertSame(30, $detector->priority());
    }
}
