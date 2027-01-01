# ADR-I18N-006: FallbackMode Event Dispatch Policy

## Status

Accepted — V4.0.1

## Date

2026-03-08

## Context

V4.0.0 unconditionally dispatched `TranslationMissing` for all `FallbackMode` cases,
including `ReturnKey` (which implies silent return). This produced noise in production
environments where missing keys are expected (e.g. optional labels).

Symfony Translation only dispatches `TranslationNotFoundEvent` when listeners are
explicitly registered via the profiler. Laravel's translator does not dispatch any
events for missing keys by default.

## Decision

`TranslationMissing` is dispatched **only** for:
- `FallbackMode::ReturnKeyAndDispatchEvent` — explicitly opted in
- `FallbackMode::ThrowException` — exception carries full context anyway;
  dispatch gives listeners a chance to log before the throw

`TranslationMissing` is **not** dispatched for:
- `FallbackMode::ReturnKey` — silent return, no side effects
- `FallbackMode::ReturnEmpty` — silent return
- `FallbackMode::UseFallbackLocale` — terminal case (chain exhausted)

`FallbackTriggered` is always dispatched when a fallback locale provides the
translation — regardless of `FallbackMode`. This is an informational event
(a gap exists), not an error event.

## Alternatives Considered

- **Dispatch `TranslationMissing` for every mode:** rejected — `ReturnKey`
  and `ReturnEmpty` are the explicitly quiet modes; firing anyway made the
  mode choice meaningless.
- **Never dispatch; let callers inspect the returned key:** rejected —
  loses ARFA P5 observability for production builds.
- **Filter in each listener:** rejected — moves one policy into every consumer.

## Consequences

**Positive:**
- `ReturnKey` mode produces zero events — true silent fallback.
- Production systems can use `ReturnKeyAndDispatchEvent` for observability
  without switching to `ThrowException` (which breaks UI rendering).

**Negative:**
- `ReturnKey` mode makes missing translations invisible unless the coverage
  auditor is run separately. Mitigated by CI quality gate (`kcode i18n:audit`).

## References

- ARFA 1.3 P5 — Continuous Observability
- ADR-I18N-005 — conformance level and error codes

## Amendment — 6.4.0 (2027-01-01): the language that formats a fallback text

A text from a fallback locale was formatted with the plural rule of the reader: an English
text said "21 item" to a Russian. `MessageResolver::resolveMessage()` returns the text
together with the locale to format it with (`ResolvedMessage`), and `MessageTranslator`
passes that one to the formatter. `resolve()` still returns the text alone.

- In the language of the reader, the reader's own locale: the region decides number formats
  and the currency.
- In another language, the locale of the catalog. When it names no region, that of the
  reader is added (`en` for `ru-RU` gives `en-RU`), so `{price, number, currency}` keeps the
  currency that it had.
