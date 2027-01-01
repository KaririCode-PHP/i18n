<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\Exception\InvalidOptionException;
use KaririCode\I18n\ValueObject\Locale;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

// ── Integration: LocaleMiddleware ────────────────────────────────────
// The HTTP edge of locale detection: the request gets its locale, the
// response says which language it is in.
// ─────────────────────────────────────────────────────────────────────

/**
 * Chooses the language of each HTTP request and says in the response which
 * language it is in: PSR-15 middleware for the framework's Localization slot.
 * It hands the detector the parts of the request the detectors read (the header map,
 * the path, the query and the cookies), puts the locale it finds, or the
 * default, on the `locale` attribute, and labels the response the handler
 * returns: `Content-Language` with the locale's tag, unless the handler
 * set one or the response has no content (204, 304), and `Accept-Language`
 * in `Vary`, so a cache keeps apart the languages that this field chose
 * instead of serving the first one to every client (RFC 9110 §12.5.5). When
 * the detector reads a cookie too, `$vary` lists both fields, or the
 * application marks the response private. A failure thrown past it reaches
 * the error boundary unlabelled.
 *
 * Preconditions: the detector answers with supported locales (the
 * detectors negotiate against the supported set); `$vary` is false only
 * when no detector reads a field of the request, and a list of it names HTTP
 * fields, or InvalidOptionException (9160).
 *
 * Thread-safety: immutable; safe to share when the detector is.
 *
 * Side effects: none beyond the detector's and the handler's.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Detector\DetectorChain;
 * use KaririCode\I18n\Core\Detector\HeaderDetector;
 * use KaririCode\I18n\Core\LocaleNegotiator;
 * use KaririCode\I18n\Integration\LocaleMiddleware;
 * use KaririCode\I18n\ValueObject\Locale;
 * use Nyholm\Psr7\Response;
 * use Nyholm\Psr7\ServerRequest;
 * use Psr\Http\Message\ResponseInterface;
 * use Psr\Http\Message\ServerRequestInterface;
 * use Psr\Http\Server\RequestHandlerInterface;
 *
 * $default = Locale::of('en');
 * $chain = new DetectorChain()
 *     ->add(new HeaderDetector(new LocaleNegotiator($default), [Locale::of('pt-BR'), $default]));
 * $handler = new class implements RequestHandlerInterface {
 *     public function handle(ServerRequestInterface $request): ResponseInterface
 *     {
 *         return new Response();
 *     }
 * };
 * $request = new ServerRequest('GET', '/orders', ['Accept-Language' => 'pt-BR, en;q=0.5']);
 * $response = new LocaleMiddleware($chain, $default)->process($request, $handler);
 *
 * assert($response->getHeaderLine('Content-Language') === 'pt-BR');
 * assert($response->getHeaderLine('Vary') === 'Accept-Language');
 * ```
 *
 * References: RFC 9110 §8.5, §12.5.4, §12.5.5, §15.4.5; RFC 4647 §3.4;
 * SPEC-I18N-003; ADR-I18N-011. ARFA 1.3 P4: the HTTP types stay in this
 * edge; the detectors read plain maps.
 *
 * @api
 */
final readonly class LocaleMiddleware implements MiddlewareInterface
{
    /** The request attribute that holds the Locale. */
    public const string ATTRIBUTE = 'locale';

    /** Statuses whose responses carry no content to label (RFC 9110 §15.3.5, §15.4.5). */
    private const array WITHOUT_CONTENT = [204, 304];

    /** A field name of HTTP, or the "*" of Vary (RFC 9110 §5.6.2, §12.5.5). */
    private const string FIELD_NAME = '/\A[A-Za-z0-9!#$%&\'*+.^_`|~-]+\z/';

    /** @var list<string> The fields that the language of a response depends on */
    private array $fields;

    /**
     * @param LocaleDetector     $detector a DetectorChain, usually
     * @param Locale             $default  the locale when the detector has no opinion
     * @param bool|list<string>  $vary     whether the response depends on Accept-Language, or the fields it
     *                                     depends on, such as ['Accept-Language', 'Cookie']
     *
     * @throws InvalidOptionException when a list holds something else than names of HTTP fields
     */
    public function __construct(
        private LocaleDetector $detector,
        private Locale $default,
        bool|array $vary = true,
    ) {
        $fields = is_array($vary) ? $vary : ($vary ? ['Accept-Language'] : []);

        if (!array_all($fields, static fn(string $field): bool => preg_match(self::FIELD_NAME, $field) === 1)) {
            throw InvalidOptionException::varyNotFieldNames($vary);
        }

        $this->fields = $fields;
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $locale = $this->detector->detect(self::context($request)) ?? $this->default;
        $response = $handler->handle($request->withAttribute(self::ATTRIBUTE, $locale));

        if (!$response->hasHeader('Content-Language') && !in_array(needle: $response->getStatusCode(), haystack: self::WITHOUT_CONTENT, strict: true)) {
            $response = $response->withHeader('Content-Language', $locale->tag);
        }

        return $this->varied($response);
    }

    /**
     * The context bag the detectors read (SPEC-I18N-003).
     *
     * @return array<string, mixed>
     */
    private static function context(ServerRequestInterface $request): array
    {
        return [
            'headers' => $request->getHeaders(),
            'path' => $request->getUri()->getPath(),
            'query' => $request->getQueryParams(),
            'cookies' => $request->getCookieParams(),
        ];
    }

    /** The response with the fields in Vary that are not there, unless Vary is "*". */
    private function varied(ResponseInterface $response): ResponseInterface
    {
        $listed = array_map(static fn(string $name): string => strtolower(trim($name)), explode(',', $response->getHeaderLine('Vary')));
        $missing = array_filter($this->fields, static fn(string $field): bool => !in_array(needle: strtolower($field), haystack: $listed, strict: true));

        return $missing === [] || in_array(needle: '*', haystack: $listed, strict: true)
            ? $response
            : $response->withAddedHeader('Vary', implode(', ', $missing));
    }
}
