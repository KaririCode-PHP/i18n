# SPEC-I18N-003: Locale Detection Chain

**Version:** 1.0
**Status:** Approved
**Date:** 2026-03-08  
**Revised:** 2026-12-18 (6.1.0: §7, the HTTP edge), 2026-12-28 (6.3.0: `request_uri` in §2, weights in §5)

---

## 1. Purpose

Defines the protocol-agnostic locale detection algorithm used to determine
the active locale for a request, CLI invocation, or queue message.

ARFA 1.3 P4 (Protocol Agnosticism): the detection chain operates on a
generic context bag, not on HTTP-specific abstractions.

---

## 2. Context Bag

All detectors receive an `array<string, mixed> $context` bag.

For HTTP requests, `Integration\LocaleMiddleware` (§7) populates `path`,
`query`, `headers` (the PSR-7 map: names as sent, lists of values) and
`cookies`; another bridge may populate:

| Key | Type | Source |
|---|---|---|
| `path` | `string` | Request URI path |
| `request_uri` | `string` | Request target, read when there is no `path`: `/pt-BR/list` or `/pt-BR?page=2` |
| `query` | `array<string, string>` | Query parameters |
| `headers` | `array<string, string>` | HTTP headers (lowercase keys) |
| `accept_language` | `string` | `Accept-Language` header value |
| `cookies` | `array<string, string>` | Cookie jar |

For CLI commands:

| Key | Type | Source |
|---|---|---|
| `argv` | `list<string>` | Command-line arguments |
| `env` | `array<string, string>` | Environment variables |

For queue messages:

| Key | Type | Source |
|---|---|---|
| `locale` | `string` | Message metadata |

---

## 3. Detection Priority

Lower numeric priority = higher precedence.

| Priority | Detector | Signal Source |
|---|---|---|
| 10 | `UrlDetector` | Path prefix `/pt-BR/` or query `?lang=pt-BR` |
| 20 | (Reserved) | Query-only detector (future) |
| 30 | `HeaderDetector` | `Accept-Language` header via RFC 4647 negotiation |
| 40 | `CookieDetector` | `locale` cookie (configurable name) |
| 50 | (Reserved) | Session detector (future) |
| 90 | `DefaultDetector` | Application default locale (always returns non-null) |

---

## 4. Algorithm

```
FOR detector IN chain (sorted by priority ASC):
    locale = detector.detect(context)
    IF locale ≠ null:
        RETURN locale
    END IF
END FOR
RETURN null  // Should never happen if DefaultDetector is registered
```

The chain short-circuits on the first non-null result.

---

## 5. HeaderDetector — RFC 4647 Negotiation

> **4.0.1:** the header name is matched case-insensitively; PSR-7 maps (`name => list<string>`) are accepted and multiple lines are joined with `,` (RFC 9110 §5.3). A match through subtag pruning (`pt-BR` → `pt`) counts as a match.

1. Parse `Accept-Language` header into weighted locale list. The name of the weight
   has no case (`Q=0.5`), and an entry with weight 0 is dropped: it is not
   acceptable to the client (RFC 9110 §12.4.2).
2. Sort by q-factor descending (stable sort preserves order for equal q).
3. For each candidate, attempt exact match against supported locales.
4. If no exact match, progressively prune subtags (`en-US` → `en`).
5. First match wins; if no match, return null (not the default).

The HeaderDetector does **not** return the application default when no match
is found — that is the `DefaultDetector`'s responsibility. This ensures the
chain can detect "no opinion from Accept-Language" versus "user explicitly
wants the default."

---

## 6. ARFA 1.3 Compliance

| Principle | How |
|---|---|
| P4 (Protocol Agnostic) | Context bag abstraction — detectors never import HTTP classes |
| P5 (Observability) | `LocaleChanged` is an application event: the package never switches the active locale, so the code that switches it dispatches the event (ADR-I18N-006) |

---

## 7. The HTTP Edge (6.1.0)

`Integration\LocaleMiddleware` is the PSR-15 middleware of the framework's
Localization slot (ADR-I18N-011). Per request it MUST:

1. build the context bag of §2 from the request: `headers`
   (`getHeaders()`), `path`, `query` and `cookies`;
2. ask its detector, usually a `DetectorChain`, and take the default it is
   given when the detector has no opinion;
3. pass the request on with the `Locale` in the `locale` attribute
   (`LocaleMiddleware::ATTRIBUTE`);
4. on the response the handler returns, add `Content-Language` with the
   locale's tag, unless the handler set one or the status is 204 or 304
   (RFC 9110 §8.5, §15.4.5);
5. add `Accept-Language` to `Vary`, unless `Vary` lists it or is `*`
   (RFC 9110 §12.5.5); an application whose chain reads no Accept-Language
   turns this off with `vary: false`. An application whose chain reads a
   cookie passes the fields, `vary: ['Accept-Language', 'Cookie']` (6.4.0),
   each of which is added unless it is listed, or marks the response private.
   A list that holds anything but field names is refused
   (`InvalidOptionException`, 9160).

A failure thrown past the middleware reaches the error boundary
unlabelled. The HTTP types stay in `Integration`: the core and the
detectors still read plain maps (ArfaConformanceTest).

## Behaviour notes (4.0.1)

> **4.0.1:** a cookie is user input — when the detector is given the supported set, a value outside it (by tag or language) yields no opinion.
