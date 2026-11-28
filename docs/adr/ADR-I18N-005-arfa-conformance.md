# ADR-I18N-005: ARFA 1.3 Conformance Level and Error Code Allocation

## Status

Accepted — V4.0.0 · Error codes superseded by ADR-I18N-008

## Date

2026-03-08 · revised 2026-11-28

## Context

ARFA 1.3 and the KaririCode Specification (V4.3.3 today, §3–§4 and E-009) define
conformance levels and give every component its own block of error codes.

KaririCode\I18n runs on PHP-FPM (request-response) and does not require
a persistent event loop. It does not implement P2 (Reactive Flow Composition)
or P3 (Adaptive Context Awareness) — these require Swoole/FrankenPHP/ReactPHP.

## Decision

### Conformance Level: Level 1 (Structural)

KaririCode\I18n declares **ARFA 1.3 Level 1** (`extra.kariricode.arfa.level = 1`).

Implemented principles:
- **P1 (Immutable State Transformation):** `Locale`, `TranslationKey`, `CatalogStats`, `CoverageReport`
  are `final readonly class`. `MessageCatalogImpl` is immutable after construction; `merge()` returns
  a new instance. `MessageTranslator::withLocale()`/`withDomain()` return new instances.
- **P4 (Protocol Agnosticism):** `LocaleDetector::detect(array $context)` works with HTTP, CLI,
  queue messages, and gRPC via a generic context bag. No HTTP coupling in Core/.
- **P5 (Continuous Observability):** `TranslationMissing`, `FallbackTriggered`, `CatalogLoaded`,
  `LocaleChanged` events. `CatalogStats` surfaces load time, empty ratio, memory size.
  `CoverageAnalyzer` provides structured gap analysis for CI quality gates.

### Error Code Range: I18N 9100–9199

The block, registered in CODE-BLOCKS.md of kariricode/exception under the prefix I18N, is
unchanged. Since 4.0.1 the codes are the cases of `I18nCode` and each exception extends the
kariricode/exception base of its family; ADR-I18N-008 records the classes, the codes and
the five codes retired before the first release (9102, 9112, 9121, 9131, 9132).

| Sub-range | Failures |
|---|---|
| 9100–9109 | Locale tags |
| 9110–9119 | Catalog files and loaders |
| 9120–9129 | Formatters and ICU patterns |
| 9130–9139 | Translations and keys |
| 9160–9169 | Configuration |
| 9140–9159, 9170–9199 | Reserved |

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
- `ArfaConformanceTest::errorCodesAreUniqueAndInsideTheReservedBlock` and
  `CodeBlockRegistryTest` check the block and the registry in CI.

**Negative:**
- 100-code budget limits sub-ranges. If a sub-category exceeds 10 codes,
  it must overflow into reserved space (documented change required).

## References

- KaririCode Specification V4.3.3 §3–§4 (ARFA conformance levels), erratum E-009
- KaririCode Specification V4.3.3 §8.4 (exception families); CODE-BLOCKS.md of kariricode/exception
- ADR-I18N-008 — exceptions on the kariricode/exception bases
