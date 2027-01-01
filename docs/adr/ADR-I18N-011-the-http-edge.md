# ADR-I18N-011: The HTTP Edge — a PSR-15 Middleware for the Localization Slot

## Status

Accepted — V6.1.0

## Date

2026-12-18

## Context

The framework's HTTP pipeline has a place for the locale of a request
(`MiddlewareSlot::Localization`, after the tenant whose default it may
take) and no middleware to put there. The detection chain of SPEC-I18N-003
already negotiates the locale from the path, the query, a cookie or
Accept-Language, over a plain context bag; each application wrote the code
that builds the bag from a PSR-7 request and puts the result somewhere the
handler reads it.

The response side was left out. A representation chosen by Accept-Language
names its language in `Content-Language` (RFC 9110 §8.5), and since it
depends on that request field, a cache must know it: without
`Vary: Accept-Language` a shared cache stores the first language it sees
and serves it to every client (RFC 9110 §12.5.5).

## Decision

- `Integration\LocaleMiddleware` (PSR-15, `@api`) takes a `LocaleDetector`,
  usually a `DetectorChain`, the default locale, and `vary` (true).
- It builds the context bag from the request (`headers`, `path`, `query`,
  `cookies`), asks the detector, falls back to the default, and passes the
  request on with the `Locale` in the `locale` attribute.
- On the response the handler returns, it adds `Content-Language` with the
  locale's tag unless the handler set one or the response has no content
  (204, 304: RFC 9110 §15.4.5 keeps representation metadata out of a 304),
  and `Accept-Language` to `Vary` unless it is listed or `Vary` is `*`.
  The 304 keeps the Vary, as §15.4.5 asks.
- `psr/http-message` ^2.0, `psr/http-server-handler` ^1.0 and
  `psr/http-server-middleware` ^1.0 join `require` (interfaces only, which
  the conformance rule of Spec §31 allows); `nyholm/psr7` joins
  `require-dev` for the tests. The core and the detectors still import no
  HTTP type (ArfaConformanceTest).

## Consequences

### Positive

- The Localization slot has a middleware; handlers read the locale from
  one attribute, and caches keep apart the languages that Accept-Language
  chose.

### Negative

- `Vary: Accept-Language` is added whatever detector answered, since the
  middleware cannot tell which one did; an application whose chain reads
  no Accept-Language turns it off.
- `Content-Language` states the negotiated locale; a handler that answers
  in another language sets the field itself.
- A language that a cookie chose is not in `Vary`. The application marks such
  a response `Cache-Control: private` or adds `Cookie`; otherwise a shared
  cache gives the language of one visitor to another.

## Alternatives Considered

| Alternative | Why not |
|---|---|
| A middleware in kariricode/framework | the detectors and their context bag are this package's; the framework only orders the slots |
| `Vary` only when the HeaderDetector answered | the chain does not report which detector answered, and a missing Vary serves the wrong language, while an extra one only splits the cache |
| Store the locale in `ContextStorage` | the request attribute travels with the request through any PSR-15 stack; an application that wants the storage copies it there |

## References

- RFC 9110 §8.5 (Content-Language), §12.5.4 (Accept-Language), §12.5.5
  (Vary), §15.4.5 (304); RFC 4647 §3.4.
- PHP-FIG PSR-7 and PSR-15.
- SPEC-I18N-003 §2, §7; ADR-I18N-005 (ARFA conformance).

## Amendment — 6.4.0 (2027-01-01): `vary` names the fields

`vary` also takes a list of field names, such as `['Accept-Language', 'Cookie']`, and the
middleware adds each one that `Vary` does not list. A chain that reads the cookie made every
application add `Cookie` itself, and one that forgot it let a shared cache serve the language
of one visitor to another. True and false keep their meaning. A list with anything else than
field names is refused when the middleware is built, because a name with a line break would
write a header of its own.
