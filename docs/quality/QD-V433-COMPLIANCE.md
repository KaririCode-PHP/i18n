# QD-V433-COMPLIANCE: kariricode/i18n 4.0.1

- **Status: PASS** (automated gates)
- **Date:** 2026-11-28
- **Component:** kariricode/i18n 4.0.1; kariricode/contract ^2.11 (2.12.1 locked); kariricode/exception ^2.0.2 (2.0.2 locked); psr/event-dispatcher ^1.0; psr/simple-cache ^3.0
- **Standards:** KaririCode Spec V4.3.3 §29 (gates) and §32 (supply chain); ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

Every automated gate of §29.1 passes, locally and in CI: run
[46108081664](https://github.com/KaririCode-PHP/i18n/actions/runs/46108081664)
passed the gates on PHP 8.4.28 and the suites on PHP 8.5.13 with the lowest
dependencies, at `8aba601`, with ext-intl on both. The status turns FAIL if
a gate fails. PASS covers the automated gates (G1, G4, G5, G6); G3 needs a
second reviewer (§8). No score is assigned (E-006). This record replaces QD-V40 (2026-09-30), which measured
the 4.0.1 review against KaririCode Specification V4.0.

Toolchain amended 2026-12-02: the complexity check, the secret scan and
the SBOM run from KaririCode Devkit 1.3.1 (`kcode complexity`,
`kcode secret:scan` with its self-test, `kcode sbom`), and CI pins kcode
1.3.1 by version and SHA-256. The copies in `tools/` are gone; the tool
versions pinned in `devkit.php` do not change.

## 1. Gates (Spec V4.3.3 §29.1)

Measured locally on 2026-11-28 (§2). CI reported the same tests (468,
4,140 assertions) and the same mutants, with one more time-out (1,508:
1,354 killed, 6 timed out, 148 escaped; MSI 90.19 %).

| Gate | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Tests | `composer test` | all pass, no warning, notice, deprecation or risky test | 468 tests: unit 430, integration 12, conformance 26; the ICU parity suites run (ext-intl present) | pass |
| Conformance | `composer test-conformance` | all pass | 26 tests: `ArfaConformanceTest` (23 rules, §3), `CodeBlockRegistryTest` 3 | pass |
| PHPStan | `composer phpstan` | level max on `src` and `tests`, strict and PHPUnit rules, cognitive complexity ≤ 15 | 0 errors | pass |
| Psalm | `composer psalm` | level 1 on `src`, no baseline, no suppression | 0 errors; 99.7932 % of types inferred | pass |
| Coding standard | `composer cs-check` | PER-CS (E-045, E-046) | 0 of 103 files to fix | pass |
| Complexity | `composer complexity`, `composer phpstan` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4 per method of `src`; cognitive ≤ 15 (§13) | 272 methods; 4 accepted parameter breaches (ADR-I18N-007) | pass |
| Mutation | `composer mutation` | MSI ≥ 80 and covered-code MSI ≥ 80 (§19.4) | 1,508 mutants: 1,355 killed, 5 timed out, 148 escaped; MSI 90.19 %, covered-code MSI 90.19 %; mutation code coverage 100 % (§7) | pass |
| Security | `composer security` | valid manifest and lock, no advisory, no secret | manifest and lock valid; no advisories in the runtime lock or in `.kcode/composer.lock`; secret scan 0 findings (self-test ok) | pass |

Coverage with PCOV, suites `unit` and `integration`: lines 96.78 %
(1051/1086), methods 88.80 % (214/241), classes and enums 65.38 % (34/52).
Most tests declare no `#[CoversClass]`, so PHPUnit and Infection count
every line a test runs.

The suites also pass against the lowest versions the constraints allow, in
CI on PHP 8.5.13: kariricode/contract 2.11.0, kariricode/exception 2.0.2,
psr/event-dispatcher 1.0.0 and psr/simple-cache 3.0.0.

`composer sbom` wrote a CycloneDX 1.5 document with 4 runtime components
(kariricode/contract 2.12.1, kariricode/exception 2.0.2,
psr/event-dispatcher 1.0.0, psr/simple-cache 3.0.0) and 115 development
components marked `excluded` (114 in CI).

## 2. Environment and Metadata

| Item | Value |
|---|---|
| Runtime | PHP 8.4.28 CLI, PCOV, ext-intl with ICU 74.2 |
| Toolchain | KaririCode Devkit 1.2.2 with the root configs (ADR-I18N-007): PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2 and phpstan-phpunit 2.1.4, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.5, tomasvotruba/cognitive-complexity 1.2.0 |
| Lock | `composer.lock` with the runtime only, resolved from Packagist with a clean Composer home; no path repository |
| `extra.kariricode` (gate G4, errata E-044) | `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` I18N 9100–9199 |
| Error codes | `I18nCode`, 16 codes in 9100–9161, prefix I18N; CODE-BLOCKS.md of kariricode/exception lists the block as claimed |

The ICU parity suites compare `CldrPluralEngine` and `CldrMessageFormatter`
with the ICU of the installed ext-intl: 74.2 here; the 4.0.1 review
measured 0 plural mismatches on 11,911 (locale, number) pairs with ICU
77.1.

## 3. Conformance Rules (§29.2)

`tests/Conformance/ArfaConformanceTest.php`; all 23 pass.

| Rule | Reference |
|---|---|
| Every source file is strict and declares exactly one named type | §25, PSR-4 |
| Docblocks meet the five comment criteria (C1 summary; Preconditions, Thread-safety, Side effects, Example, References) | §17 |
| Section markers are 72 columns wide (sources and tests) | §25 |
| Concrete classes are final | §5 |
| Value objects, attributes, events and configuration are final readonly | §5.2 |
| Readonly classes declare no property hooks, nor `readonly` again inside | E-040 |
| Class constants are typed | §25 |
| Inheritance inside the package is at most two levels deep | §18 |
| No type keeps mutable static state | §5 |
| Names and methods avoid the forbidden patterns (Interface suffix, Manager/Helper/Util, toArray/fromArray/jsonSerialize, magic accessors) | §18, E-001 |
| Regular expressions anchor the end with `\z` | §24 |
| Call sites with three or more arguments name them (printf family and the PSR-16 backend exempt) | §30, E-043 |
| Contracts are interfaces | §5, §31 |
| No HTTP message type reaches the core, the contracts or the detectors | ARFA 1.3 P4 |
| Enums are pure unless an external contract needs a backing type (`I18nCode`) | E-003 |
| Error codes are unique and inside the reserved block | §8 |
| Exceptions are built only by their named constructors | §8 |
| Every concrete exception belongs to exactly one contract family | §8.4 |
| `composer.json` declares the ARFA, ASVS and Spec versions; runtime dependencies are PHP, PSR interfaces, kariricode/contract and kariricode/exception | §29.3 G4, E-044, §31 |
| `composer.json` exposes the eight quality gates | §29.1 |
| Supply chain is pinned: lock committed, CI actions by commit SHA | §32 |
| Documentation follows the canonical layout: 8 ADRs with the seven sections, this record, SECURITY.md sections, CHANGELOG headings | §17, §31 |
| Documentation and sources cite Spec V4.3.3 | §17 C5 |

`CodeBlockRegistryTest` checks that `I18nCode` is a valid code table, that
CODE-BLOCKS.md of kariricode/exception gives this package its block and
prefix, and the documented sub-ranges.

## 4. Error Model (§8)

Every exception implements `I18nException`, which declares `$errorCode`,
and extends the kariricode/exception base of exactly one
kariricode/contract family (ADR-I18N-008): Validation
(`InvalidLocaleException`, `InvalidTranslationKeyException`), NotFound
(`CatalogNotFoundException`, `TranslationNotFoundException`) and
Configuration (`LoaderException`, `FormatterException`,
`ConfigurationException`). `getCode()` is the `I18nCode` number; messages
start with `[I18N_<code>]` and quote identifiers from code and
configuration; a rejected locale tag stays in `$subject` (E-047).

## 5. Security Controls (ASVS 5.0, level 2 declared)

| Control | Test |
|---------|------|
| Only supported, well-formed tags leave the detectors | `SignalDetectorsTest` |
| A rejected tag stays out of the message | `ExceptionTest::testTheRejectedTagIsTheSubjectNotPartOfTheMessage` |
| The cache holds plain arrays; invalid entries are misses; nothing is unserialized | `CacheBridgeTest::testTheBackendHoldsAPlainArray`, `::testAnEntryThatIsNotAValidCatalogIsAMiss` |
| A catalog in an unsupported format fails at bootstrap | `I18nServiceProviderTest::testACatalogInAnUnsupportedFormatFailsAtBootstrap` |
| A substituted value is never expanded again | `SimpleFormatterTest::testReplacedValuesAreNeverExpandedAgain` |
| Malformed configuration and patterns fail with their reason | `I18nConfigurationTest`, `IcuMessageRendererTest` |
| No secrets committed | `kcode secret:scan` and its self-test |

SECURITY.md keeps the threat model, the residual risks and the supply-chain
controls.

## 6. Judgment Calls

| Topic | Decision | Reason |
|-------|----------|--------|
| Runtime dependencies | `psr/event-dispatcher`, `psr/simple-cache`, kariricode/contract, kariricode/exception | interfaces and exception bases (§31) |
| Accepted complexity breaches | `Translator::transChoice()` and its implementation, the constructors of `MessageCatalogImpl` and `MessageResolver` (five parameters each) | a parameter object would cost every caller more than the parameter count does (ADR-I18N-007) |
| Catalog and pattern defects | Configuration family | catalogs and patterns ship with the application, as templates do (ADR-I18N-008) |
| Named arguments on interface calls | used, except on the PSR-16 backend | the package's contracts fix their parameter names; PSR implementations may rename them |
| Mutation target | MSI ≥ 80 and covered MSI ≥ 80 | the Spec's floor; first measurement of the package (§7) |
| PER-CS 3.1 | checked with `@PER-CS3.0` | PHP-CS-Fixer 3.95 implements 3.0 (E-046) |

## 7. Mutation Testing

| Measure | 2026-11-28, first run | 2026-11-28 |
|---------|-------|-------|
| Mutants | 1,419 | 1,508 |
| Detected (killed, timed out) | 1,174 | 1,360 |
| Escaped | 245 | 148 |
| MSI | 82.73 % | **90.19 %** (gate: 80 %) |

The first run, on the 4.0.1 review with the toolchain in place, already
passed the gate; tests for the detectors, the ICU parser paths, the loader
chain, configuration errors and reports raised it. The 5 time-outs are
mutants that make a parser loop endless; Infection counts them as
detected. The escaped mutants concentrate in `IcuMessageRenderer` (22),
`GetTextLoader` (17), `LocaleNegotiatorImpl` (14), `MessageResolver` (10)
and `MessageCatalogImpl` (10); most are `??` defaults, `trim()` around
values that carry no whitespace, and match arms whose removal throws
`UnhandledMatchError` on input no test feeds. They are not all equivalent:
§8 keeps them open.

## 8. Open Items

| # | Item | Closes when |
|---|---|---|
| 1 | G3: independent review for P0 findings | a second reviewer signs off |
| 2 | 148 escaped mutants, not all equivalent | each is killed by a test or documented as equivalent |
| 3 | Known limits: `msgctxt` is not part of a gettext key; `selectordinal` and number, date and spellout styles need ext-intl; `CacheBridge::invalidateLocale()` cannot enumerate PSR-16 keys | a later minor (SPEC-I18N-002, ADR-I18N-003, ADR-I18N-004) |
