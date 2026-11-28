# ADR-I18N-005: ARFA 1.3 Conformance Level and Error Code Allocation

**Status:** Accepted
**Date:** 2026-03-08
**Component:** KaririCode\I18n V4.0  
**Deciders:** Walmir Silva

---

## Context

KaririCode Specification V4.0 / ARFA 1.3 introduces conformance levels (§2.1)
and mandates unique error code ranges per component.

KaririCode\I18n runs on PHP-FPM (request-response) and does not require
a persistent event loop. It does not implement P2 (Reactive Flow Composition)
or P3 (Adaptive Context Awareness) — these require Swoole/FrankenPHP/ReactPHP.

## Decision

### Conformance Level: Level 1 (Structural)

KaririCode\I18n declares **ARFA 1.3 Level 1** (`extra.arfa.level = 1`).

Implemented principles:
- **P1 (Immutable State Transformation):** `Locale`, `TranslationKey`, `CatalogStats`, `CoverageReport`
  are `final readonly class`. `MessageCatalogImpl` is immutable after construction; `merge()` returns
  a new instance. `MessageTranslator::withLocale()`/`withDomain()` return new instances.
- **P4 (Protocol Agnosticism):** `LocaleDetector::detect(array $context)` works with HTTP, CLI,
  queue messages, and gRPC via a generic context bag. No HTTP coupling in Core/.
- **P5 (Continuous Observability):** `TranslationMissing`, `FallbackTriggered`, `CatalogLoaded`,
  `LocaleChanged` events. `CatalogStats` surfaces load time, empty ratio, memory size.
  `CoverageAnalyzer` provides structured gap analysis for CI quality gates.

### Error Code Range: I18N_9100–I18N_9199

| Sub-range | Exception Class | Codes |
|---|---|---|
| 9100–9109 | `InvalidLocaleException` | 9100 (malformed), 9101 (unsupported), 9102 (empty) |
| 9110–9119 | `LoaderException` | 9110, 9111, 9113–9115 (9112 retired with `LoaderFormat`) |
| 9120–9129 | `FormatterException` | 9120–9123 |
| 9130–9132 | `TranslationNotFoundException` | 9130–9132 |
| 9133–9139 | `InvalidTranslationKeyException` | 9133–9135 |
| 9140–9149 | Reserved (fallback/negotiation) | — |
| 9150–9159 | Reserved (coverage analysis) | — |
| 9160–9169 | `ConfigurationException` | 9160 (invalid option), 9161 (unknown option) |
| 9170–9199 | Reserved (future) | — |

## Alternatives Considered

- **Declare Level 2 (Reactive):** rejected — the component has no event-loop
  or fiber runtime; P2/P3 would be claims without code behind them.
- **Manual review instead of executable checks:** rejected — the 4.0.1 review
  showed regressions that only an executable gate catches (a fatal
  `readonly` redeclaration, non-72-character section markers).

## Consequences

**Positive:**
- Zero collision with other KaririCode components (each has unique 100-code block).
- Components can be combined in one process without error code ambiguity.
- Conformance test validates range at CI time (`ArfaConformanceTest::errorCodesInRange`).

**Negative:**
- 100-code budget limits sub-ranges. If a sub-category exceeds 10 codes,
  it must overflow into reserved space (documented change required).

## References

- KaririCode Specification V4.0 — ARFA 1.3, §2.1 Conformance Levels
- KaririCode Specification V4.0 — ARFA 1.3, §12 Exception Hierarchy
