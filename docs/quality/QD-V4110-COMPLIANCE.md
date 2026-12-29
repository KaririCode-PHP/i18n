# QD-V4110-COMPLIANCE: kariricode/i18n

Quality record of version 6.3.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`3faa1b97c`](https://github.com/KaririCode-PHP/i18n/commit/3faa1b97c165b979c30b753cf331ba26cb314fab),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 124 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 337 methods within the budgets, 4 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 81 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | i18n-translate: 49,012,085 opcache (-7.31%), 36,875,906 jit (-26.24%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 657 tests, 5,627 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 97.35% (1,250 of 1,284), domain 98.20% (872 of 888); branches: 96.21% (1,217 of 1,265), domain 96.33% (919 of 954); counted on a copy of `src/` in which the 63 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 91%, 1,768 mutants, 152 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 37 tests, 4,384 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 88 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 89 run, 8 illustrative | pass |

Complexity accepts 4 legacy breaches (§13.2), listed in `tools/complexity-baseline.json`:

- `Translator::transChoice` (parameters): trans() plus the count: key, count, parameters, domain and locale. A parameter object would make every call site build one for the common one- and two-argument calls (ADR-I18N-007).
- `MessageTranslator::transChoice` (parameters): Implements Translator::transChoice(); its signature is the contract's.
- `MessageCatalog::__construct` (parameters): Locale, domain and messages, plus the two optional measurements its CatalogStats reports (load time, cache hit). Only the first two are promoted, so the exemption for readonly parameter objects does not apply.
- `MessageResolver::__construct` (parameters): Its five promoted readonly collaborators (loader, cache, fallback strategy, fallback mode, listeners), wired by I18nServiceProvider. The class keeps a mutable catalog registry, so it is not a readonly parameter object.

## Reproduction

[CI run 52425831234](https://github.com/KaririCode-PHP/i18n/actions/runs/52425831234) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`0545ac156035cc04a328037c4f3369d8d51e7022`. The reviewer is an AI agent (Claude) that wrote
one of the changes, the correction for a catalog that only the shared cache holds, and the wording of
the corrections it asked for, and none of the others. Another such agent had reviewed the library in
depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | This review read every change since the earlier one, the whole README, SECURITY.md, the decision records and specifications that changed and the 6.3.0 section of the changelog against the code. It had these texts corrected: the two refusals that are new in 6.3.0 are named as exceptions to the compatibility promise in the README, the changelog and ADR-I18N-010, the versions of the console, the configurator and the event dispatcher that go with the new requirement are named, ADR-I18N-009 has its title again, and the changelog no longer names the DevKit twice. |
| G3: a manual review for P0 issues | Accepted, no P0 | The findings of the earlier review are gone, and the tests of each correction fail without it. 15,000 different language tags leave four catalogs in memory and in the shared cache, and some 160,000 results of random applications, with files in all formats, with and without ext-intl, are those of 6.2.2 except where the changelog says otherwise. This review found one regression on the way, a catalog that only the shared cache holds and that a running worker no longer found, and had it corrected with a test. |
| G4: the declared levels have evidence | Accepted | This review checked every row of the ASVS 5.0 map in SECURITY.md, declared at level 2, against the code: they hold as written, the tests they name exist, and the 88 tests of the refusals pass. The conformance tests, which cover the ARFA 1.3 level 1 rules and the declarations in composer.json, pass. |

The decision covers the commits after that revision as well: they add 13 corrections of documents in the reviewer's own words and this record,
and change nothing else.

This review ran on Linux with PHP 8.4.21, with and without ext-intl, and with one version of libxml; the author tried the XLIFF loader with four builds. It did not repeat the static analysis of the whole library, mutation testing or the instruction count. With ext-intl, ICU keeps up to about a kilobyte of process memory for each different language tag that formats a plural, a number or a date; the library cannot prevent this, and SECURITY.md says what a long-running worker can do. Five follow-up points, none new in 6.3.0, are kept in a public issue.
