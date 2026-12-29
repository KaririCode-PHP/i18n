<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Detector;

use KaririCode\I18n\Core\LocaleNegotiator;
use KaririCode\I18n\Core\Detector\CookieDetector;
use KaririCode\I18n\Core\Detector\HeaderDetector;
use KaririCode\I18n\Core\Detector\UrlDetector;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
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
        yield 'request_uri with a query after the tag' => [['request_uri' => '/pt-BR?page=2'], 'pt-BR'];
        yield 'query map' => [['query' => ['lang' => 'pt-BR']], 'pt-BR'];
        yield 'query parameter in the bag' => [['lang' => 'pt-br'], 'pt-BR'];
        yield 'query map wins over the bag' => [['query' => ['lang' => 'en'], 'lang' => 'pt-BR'], 'en'];
        yield 'null in the query map falls back to the bag' => [['query' => ['lang' => null], 'lang' => 'en'], 'en'];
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

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function refusedUrlContexts(): iterable
    {
        yield 'POSIX tag in the path' => [['path' => '/pt_BR/x']];
        yield 'unsupported path prefix' => [['path' => '/fr/x']];
        yield 'a path segment that is not a tag' => [['path' => '/dashboard/pt-BR']];
        yield 'a tag followed by a newline' => [['path' => "/pt-BR\n"]];
        yield 'unsupported query value' => [['query' => ['lang' => 'fr']]];
        yield 'malformed query value' => [['lang' => 'x_']];
        yield 'empty query value' => [['lang' => '']];
        yield 'non-string query value' => [['lang' => ['pt-BR']]];
    }

    /**
     * @param array<string, mixed> $context
     */
    #[DataProvider('refusedUrlContexts')]
    #[Group('fail-closed')]
    #[Test]
    public function urlDetectorHasNoOpinionOnARefusedSignal(array $context): void
    {
        self::assertNull((new UrlDetector(['en', 'pt_BR']))->detect($context));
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
        yield 'any well-formed tag when nothing is configured' => [['cookies' => ['locale' => 'fr-CA']], [], 'fr-CA'];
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
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function refusedCookieContexts(): iterable
    {
        yield 'unsupported cookie' => [['cookies' => ['locale' => 'fr']], ['en']];
        yield 'malformed cookie' => [['cookies' => ['locale' => 'x_']], []];
        yield 'empty cookie' => [['cookies' => ['locale' => '']], []];
        yield 'non-string cookie' => [['cookies' => ['locale' => 7]], []];
        yield 'cookie bag that is not a map' => [['cookies' => 'locale=pt-BR'], []];
    }

    /**
     * @param array<string, mixed> $context
     * @param list<string>         $supported
     */
    #[DataProvider('refusedCookieContexts')]
    #[Group('fail-closed')]
    #[Test]
    public function cookieDetectorHasNoOpinionOnARefusedCookie(array $context, array $supported): void
    {
        self::assertNull((new CookieDetector('locale', array_map(Locale::of(...), $supported)))->detect($context));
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
        yield 'other headers only' => [['headers' => ['Accept' => 'text/html']], null];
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
        $detector = new HeaderDetector(new LocaleNegotiator(Locale::of('en')), $supported);

        self::assertSame($expected, $detector->detect($context)?->tag);
        self::assertSame(30, $detector->priority());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function refusedHeaderContexts(): iterable
    {
        yield 'PSR-7 header without string lines' => [['headers' => ['Accept-Language' => [7]]]];
        yield 'headers that are not a map' => [['headers' => 'Accept-Language: en']];
        yield 'blank header' => [['accept_language' => '   ']];
        yield 'only languages the application lacks' => [['accept_language' => 'fr,de;q=0.8']];
        yield 'only a language with weight zero' => [['accept_language' => 'pt-BR;q=0']];
        yield 'only malformed tags' => [['accept_language' => "../../etc,<script>,en\0x"]];
    }

    /**
     * @param array<string, mixed> $context
     */
    #[DataProvider('refusedHeaderContexts')]
    #[Group('fail-closed')]
    #[Test]
    public function headerDetectorHasNoOpinionOnARefusedHeader(array $context): void
    {
        $detector = new HeaderDetector(new LocaleNegotiator(Locale::of('en')), [Locale::of('en'), Locale::of('pt-BR')]);

        self::assertNull($detector->detect($context));
    }
}
