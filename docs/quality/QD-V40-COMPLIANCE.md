# QD-V40: Code Quality Directive V4.0 Compliance

**Component:** KaririCode\I18n 4.0.1
**Specification:** ARFA 1.3 / Spec V4.0
**Conformance Level:** 1 (Structural) — `composer.json` `extra.arfa.level`
**Measured on:** PHP 8.4.23, ICU 77.1 (CLDR 47), 2026-09-30

---

## 1. Measured results

| Check | Tool | Result |
|---|---|---|
| Unit + integration + conformance tests | PHPUnit 11.5 | **326 tests, 1647 assertions — all pass** |
| Static analysis | PHPStan 2, level max + strict-rules, `src` + `tests` | **0 errors** |
| Static analysis | Psalm 6, `errorLevel=2`, `src` | **0 errors** |
| Static analysis (informational) | Psalm 6, level 1 | 13 `Mixed*` issues (see §5.3) |
| Coding standard | PHP-CS-Fixer, PER-CS 2.0 + ordered imports | **0 files to fix** |
| Syntax | `php -l` on every file | 0 errors |
| Class loading | autoload of every `src` class | 61 classes — 0 failures |
| Plural parity | `CldrPluralEngine` vs ICU `MessageFormatter` | 0 mismatches in 11,911 (locale, number) pairs, 43 locale keys |
| Formatter parity | `CldrMessageFormatter` vs ICU `MessageFormatter` | 44 / 45 identical; the other is the documented number-symbol difference |

The two parity suites carry `#[RequiresPhpExtension('intl')]`; without ext-intl they are skipped,
and the pure-PHP expectations in `CldrPluralEngineTest` / `CldrMessageFormatterTest` still run.

## 2. Spec V4.0 errata (canonical numbering)

| ID | Rule | Status | Evidence |
|---|---|---|---|
| E-001 | No `jsonSerialize()` | Pass | `testNoJsonSerialize` |
| E-002 | No hooks on readonly classes | Pass | `testNoPropertyHooksOnReadonlyClasses` (no property hooks in `src`) |
| E-003 | Pure enums unless an external contract needs a backing type | Pass | `testEnumsArePure` — `FallbackMode`, `PluralCategory`, `TextDirection` |
| E-004 | No `toArray()`/`fromArray()` | Pass | `testNoToArrayOrFromArray` — configuration parsing is `I18nConfiguration::fromConfig()` |
| E-005 | No tautological PHPDoc | Pass (heuristic) | `testDocblocksHaveNoTautologicalOpeners` |
| E-006 | Concrete classes `final` | Pass — 1 documented base | `testConcreteClassesAreFinal` (`I18nException` is extended) |
| E-007 | Hooks without side effects | Pass | no property hooks |
| E-008 | Type taxonomy | Pass | `testDataCarriersAreFinalReadonly` — ValueObject, Event, Configuration |
| E-009 | Conformance level declared | Pass | `testComposerDeclaresConformanceLevelOne` |

## 3. Code-quality rules

| Rule | Status | Evidence |
|---|---|---|
| 72-character section markers | Pass | `testSectionMarkersAreSeventyTwoCharacters` (src + tests) |
| One class-like per file | Pass | `testOneClassLikePerFile` (src + tests) |
| `declare(strict_types=1)` | Pass | `testStrictTypesEverywhere` |
| No Manager/Helper/Util/Interface names | Pass | `testNoInterfaceSuffixOrVagueNames` — `TranslationManager` → `MessageTranslator`, `LocaleManager` → `LocaleContext` |
| No getters without logic on data carriers (§5.3) | Pass | `Locale` and `TranslationKey` expose public readonly properties |
| No magic property accessors | Pass | `testNoMagicPropertyAccessors` |
| Contracts are interfaces; namespace matches path | Pass | `testContractsAreInterfaces`, `testNamespaceMatchesPath` |
| Semantic exception factories, unique codes in range | Pass | `testExceptionsExposeStaticFactories`, `testErrorCodesAreUniqueAndInTheComponentRange` |
| `#[\Override]` on implemented contract methods | Pass | Psalm `MissingOverrideAttribute` clean |

### Error codes (block 9100–9199)

| Range | Class | Codes in use |
|---|---|---|
| 9100–9109 | `InvalidLocaleException` | 9100–9102 |
| 9110–9119 | `LoaderException` | 9110, 9111, 9113, 9114, 9115 (9112 retired) |
| 9120–9129 | `FormatterException` | 9120–9123 |
| 9130–9132 | `TranslationNotFoundException` | 9130–9132 |
| 9133–9139 | `InvalidTranslationKeyException` | 9133–9135 |
| 9160–9169 | `ConfigurationException` | 9160, 9161 |

## 4. ARFA 1.3 principles (Level 1)

| Principle | Status | Where |
|---|---|---|
| P1 Immutable State | Partial by design | VOs, events, attributes, `I18nConfiguration`, `LocaleContext`, `MessageCatalogImpl` are `final readonly`; `with*()` return new instances. Mutable by nature: `MessageResolver` (lazy catalog registry), `InMemoryCatalogCache`, and the builders `FallbackChain::addCustomChain()`, `DetectorChain::add()`, `ChainLoader::add()`, `ChainFormatter::add()`, `ArrayLoader::addMessages()`; every other service holds only readonly dependencies |
| P2 Reactive Flow | Not claimed | Level 1 component |
| P3 Adaptive Context | Pass (not required at Level 1) | request-scoped `LocaleContext`; `DetectorChain` |
| P4 Protocol Agnosticism | Pass | detectors read a plain context bag (plain or PSR-7 header maps) |
| P5 Continuous Observability | Pass | `MessageResolver` dispatches `TranslationMissing`, `FallbackTriggered`, `CatalogLoaded`; `CatalogStats`; `CoverageAnalyzerImpl` |

## 5. Known deviations

1. Contract accessors stay methods (`MessageCatalog::locale()`, `Translator::locale()`): §5.3 targets data carriers, and interfaces declare behaviour.
2. `I18nException::errorCode()` stays a method: exceptions extend `\RuntimeException` and are not data carriers.
3. Psalm level 1 reports `Mixed*` issues at trust boundaries (context bag, config arrays, PSR-16 values); the gate is level 2 plus PHPStan level max, which narrows the same values explicitly.
4. Without ext-intl, `CldrMessageFormatter` renders numbers without locale symbols (`1.5`, not `1,5`) and does not support `selectordinal`.
5. Locales without a plural rule resolve to `other` (correct for zh/ja/ko/th/vi/id/ms; a limitation for the rest).
6. XLIFF 2.x `<ph equiv="…"/>` placeholders are empty elements and are not expanded.

---

*KaririCode Framework — I18n 4.0.1 — ARFA 1.3 Level 1*
