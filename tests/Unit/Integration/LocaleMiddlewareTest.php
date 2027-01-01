<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Integration;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\Core\Detector\CookieDetector;
use KaririCode\I18n\Core\Detector\DetectorChain;
use KaririCode\I18n\Core\Detector\HeaderDetector;
use KaririCode\I18n\Core\Detector\UrlDetector;
use KaririCode\I18n\Core\LocaleNegotiator;
use KaririCode\I18n\Exception\InvalidOptionException;
use KaririCode\I18n\Integration\LocaleMiddleware;
use KaririCode\I18n\ValueObject\Locale;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[CoversClass(LocaleMiddleware::class)]
#[UsesClass(DetectorChain::class)]
#[UsesClass(UrlDetector::class)]
#[UsesClass(HeaderDetector::class)]
#[UsesClass(CookieDetector::class)]
#[UsesClass(LocaleNegotiator::class)]
#[UsesClass(Locale::class)]
final class LocaleMiddlewareTest extends TestCase
{
    /** @var list<ServerRequestInterface> */
    private array $handled = [];

    private function handler(ResponseInterface $response = new Response(200, [], 'olá')): RequestHandlerInterface
    {
        $handled = function (ServerRequestInterface $request): void {
            $this->handled[] = $request;
        };

        return new readonly class ($response, $handled) implements RequestHandlerInterface {
            /** @param \Closure(ServerRequestInterface): void $handled */
            public function __construct(private ResponseInterface $response, private \Closure $handled) {}

            #[\Override]
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                ($this->handled)($request);

                return $this->response;
            }
        };
    }

    /** @param bool|list<string> $vary */
    private static function middleware(bool|array $vary = true): LocaleMiddleware
    {
        $default = Locale::of('en');
        $supported = [Locale::of('pt-BR'), Locale::of('es'), $default];
        $chain = (new DetectorChain())
            ->add(new UrlDetector(['pt-BR', 'es', 'en']))
            ->add(new CookieDetector('locale', $supported))
            ->add(new HeaderDetector(new LocaleNegotiator($default), $supported));

        return new LocaleMiddleware($chain, $default, $vary);
    }

    /** @return iterable<string, array{ServerRequestInterface, string}> */
    public static function requests(): iterable
    {
        yield 'Accept-Language' => [new ServerRequest('GET', '/orders', ['Accept-Language' => 'pt-BR, en;q=0.5']), 'pt-BR'];
        yield 'the path' => [new ServerRequest('GET', '/es/orders', ['Accept-Language' => 'pt-BR']), 'es'];
        yield 'the query' => [new ServerRequest('GET', '/orders?lang=es'), 'es'];
        yield 'a cookie' => [(new ServerRequest('GET', '/orders'))->withCookieParams(['locale' => 'pt-BR']), 'pt-BR'];
        yield 'Accept-Language before a cookie, by the chain\'s priorities' => [(new ServerRequest('GET', '/orders', ['Accept-Language' => 'es']))->withCookieParams(['locale' => 'pt-BR']), 'es'];
        yield 'nothing the detectors know: the default' => [new ServerRequest('GET', '/orders', ['Accept-Language' => 'de']), 'en'];
        yield 'no header at all: the default' => [new ServerRequest('GET', '/orders'), 'en'];
    }

    #[Test]
    #[DataProvider('requests')]
    public function theRequestGetsItsLocaleAndTheResponseItsLanguage(ServerRequestInterface $request, string $tag): void
    {
        $response = self::middleware()->process($request->withQueryParams(self::query($request)), $this->handler());

        $locale = $this->handled[0]->getAttribute(LocaleMiddleware::ATTRIBUTE);
        self::assertInstanceOf(Locale::class, $locale);
        self::assertSame($tag, $locale->tag);
        self::assertSame($tag, $response->getHeaderLine('Content-Language'));
        self::assertSame('Accept-Language', $response->getHeaderLine('Vary'));
    }

    #[Test]
    public function aLanguageTheHandlerSetIsKept(): void
    {
        $response = self::middleware()->process(new ServerRequest('GET', '/orders', ['Accept-Language' => 'pt-BR']), $this->handler(new Response(200, ['Content-Language' => 'en'])));

        self::assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    /** @return iterable<string, array{int}> */
    public static function withoutContent(): iterable
    {
        yield '204' => [204];
        yield '304' => [304];
    }

    #[Test]
    #[DataProvider('withoutContent')]
    public function aResponseWithoutContentGetsNoLanguageButStillVaries(int $status): void
    {
        $response = self::middleware()->process(new ServerRequest('GET', '/orders', ['Accept-Language' => 'pt-BR']), $this->handler(new Response($status, ['Vary' => 'Accept'])));

        self::assertFalse($response->hasHeader('Content-Language'));
        self::assertSame(['Accept', 'Accept-Language'], $response->getHeader('Vary'));
    }

    /** @return iterable<string, array{string}> */
    public static function alreadyVaried(): iterable
    {
        yield 'listed' => ['Accept, accept-language'];
        yield 'any field' => ['*'];
        yield 'listed with spaces' => [' Accept-Language , Accept'];
    }

    #[Test]
    #[DataProvider('alreadyVaried')]
    public function varyIsNotRepeated(string $vary): void
    {
        $response = self::middleware()->process(new ServerRequest('GET', '/orders'), $this->handler(new Response(200, ['Vary' => $vary])));

        self::assertSame([trim($vary)], $response->getHeader('Vary'));
    }

    #[Test]
    public function withoutVaryOnlyTheLanguageIsWritten(): void
    {
        $response = self::middleware(vary: false)->process(new ServerRequest('GET', '/es/orders'), $this->handler());

        self::assertSame('es', $response->getHeaderLine('Content-Language'));
        self::assertFalse($response->hasHeader('Vary'));
    }

    #[Test]
    public function aDetectorWithoutOpinionGivesTheDefault(): void
    {
        $silent = new class implements LocaleDetector {
            #[\Override]
            public function detect(array $context): ?Locale
            {
                return null;
            }

            #[\Override]
            public function priority(): int
            {
                return 50;
            }
        };
        $response = (new LocaleMiddleware($silent, Locale::of('pt-BR')))->process(new ServerRequest('GET', '/'), $this->handler());

        self::assertSame('pt-BR', $response->getHeaderLine('Content-Language'));
        self::assertSame('Accept-Language', $response->getHeaderLine('Vary'), 'Vary is on by default');
    }

    /**
     * nyholm's ServerRequest does not parse the query of its URI into the
     * query parameters, as a server's request factory does.
     *
     * @return array<string, string>
     */
    private static function query(ServerRequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);

        return array_filter($query, static fn(mixed $value, int|string $key): bool => is_string($key) && is_string($value), ARRAY_FILTER_USE_BOTH);
    }

    /** @return iterable<string, array{list<string>, string, list<string>}> the fields, the Vary of the handler, and that of the response */
    public static function fieldsOfTheLanguage(): iterable
    {
        yield 'the cookie too' => [['Accept-Language', 'Cookie'], '', ['Accept-Language, Cookie']];
        yield 'one that is listed' => [['Accept-Language', 'Cookie'], 'accept, COOKIE', ['accept, COOKIE', 'Accept-Language']];
        yield 'all listed' => [['Cookie'], 'cookie', ['cookie']];
        yield 'any field' => [['Cookie'], '*', ['*']];
        yield 'the star itself' => [['*'], '', ['*']];
        yield 'none' => [[], 'Accept', ['Accept']];
    }

    /**
     * @param list<string> $fields
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('fieldsOfTheLanguage')]
    public function varyNamesTheFieldsThatTheApplicationGives(array $fields, string $vary, array $expected): void
    {
        $headers = $vary === '' ? [] : ['Vary' => $vary];
        $response = self::middleware($fields)->process(new ServerRequest('GET', '/orders'), $this->handler(new Response(200, $headers)));

        self::assertSame($expected, $response->getHeader('Vary'));
    }

    /** @return iterable<string, array{list<string>}> */
    public static function namesThatAreNoField(): iterable
    {
        yield 'two in one' => [['Accept-Language, Cookie']];
        yield 'a line break' => [["Cookie\r\nX-Injected: 1"]];
        yield 'a line break at the end' => [["Cookie\n"]];
        yield 'empty' => [['Accept-Language', '']];
    }

    /** @param list<string> $fields */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('namesThatAreNoField')]
    public function aListWithSomethingElseThanFieldNamesIsRefused(array $fields): void
    {
        $this->expectExceptionObject(InvalidOptionException::varyNotFieldNames($fields));

        self::middleware($fields);
    }
}
