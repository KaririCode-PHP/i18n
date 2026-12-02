# ADR-I18N-007: Quality Gates through KaririCode Devkit, with the Root Configs

## Status

Accepted; amended 2026-12-02 (KaririCode Devkit 1.3.1) — V4.0.1

## Date

2026-11-28

## Context

The 4.0.1 review ran PHP-CS-Fixer (PER-CS 2.0 with sorted imports),
PHPStan (level max with the strict and PHPUnit rules, on `src` and
`tests`), Psalm (error level 2, on `src`) and PHPUnit from `require-dev`,
and ignored `composer.lock`. It had no mutation testing, no complexity
gate, no secret scan and no CI workflow. Psalm at level 1 reported 13
`Mixed*` issues, which the review left as known deviations.

KaririCode Specification V4.3.3 §29.1 names eight gates: tests, the
conformance suite, PHPStan at level max, Psalm at error level 1, PER Coding
Style, the §13 complexity budgets (cyclomatic ≤ 10, cognitive ≤ 15,
nesting ≤ 3, parameters ≤ 4), mutation testing with MSI ≥ 80, and
security. The ecosystem runs them through KaririCode Devkit: kcode 1.2.x
installs the versions pinned in `devkit.php` into `.kcode/`, with a lock of
its own, and runs the configs a component commits when `devkit.php` sets
`'root_configs' => true`.

### Prior Art

- KaririCode Devkit 1.2.2 (`kcode init`, `kcode test`, `kcode run`).
- kariricode/event-dispatcher ADR-009 and kariricode/template ADR-010: the
  same move, with the shared `tools/complexity.php`, `tools/sbom.php` and
  secret scan.

## Decision

| Item | Before | Now |
|---|---|---|
| Tools | `require-dev`: PHP-CS-Fixer, PHPStan with the strict and PHPUnit rules, Psalm, PHPUnit | `devkit.php`: PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2, phpstan-phpunit 2.1.4 and tomasvotruba/cognitive-complexity 1.2.0, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.5 |
| `require-dev` | the tools | empty: the tests need nothing beyond PHPUnit |
| `composer.lock` | ignored | committed, resolved from Packagist with a clean Composer home; `export-ignore` |
| Style | PER-CS 2.0, sorted imports, single quotes, trailing commas | PER Coding Style 3.0 (`@PER-CS3.0`), the version php-cs-fixer implements of the 3.1 the Spec pins (E-046), on `src`, `tests`, `tools` and `config` |
| PHPStan | level max, strict and PHPUnit rules, `src` and `tests` | the same, plus the cognitive rule |
| Psalm | error level 2 on `src` | error level 1 on `src`, no baseline, no suppression |
| Complexity | none | `kcode complexity` over `src`; four accepted breaches, below |
| Mutation testing | none | `composer mutation` through kcode: MSI ≥ 80 and covered MSI ≥ 80 (the Spec's floor) |
| `composer security` | none | `composer validate --strict`, the audit of the runtime lock and of `.kcode/composer.lock`, the secret scan and its self-test |
| CI | none | the gates on PHP 8.4 with pcov and ext-intl (so the ICU parity suites run), kcode pinned by version and SHA-256; the suites on PHP 8.5 with the lowest versions the constraints allow; dependency review on pull requests |
| `extra` | `arfa` with `spec: V4.0`; `kariricode.error-code-range` | `kariricode`: `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` I18N 9100–9199; `branch-alias` `4.x-dev` |

The first measurement found 16 breaches of §13, two methods over the
cognitive limit and the 13 Psalm issues. The PO parser (two breaches, one
cognitive) was rewritten with the escape fix that precedes this decision;
the commit that records it fixes the rest without changing behaviour,
apart from four parameter breaches:

- `CldrMessageFormatter` hands each pattern to `IcuMessageRenderer`, which
  keeps the pattern, the parameters, the locale and the cursor as state:
  the recursive-descent methods that took six or seven parameters take at
  most three, and the apostrophe and argument readers split in two.
- `UrlDetector` reads the path and the query in methods of their own;
  `CookieDetector` and `HeaderDetector` move their acceptance and
  line-joining rules into helpers.
- Values read from configuration arrays, the context bag and PSR-7
  headers are declared `mixed` where they arrive and narrowed before use;
  listeners from configuration are `list<callable>`, which is what
  `is_callable()` proves.

The four parameter breaches stay, listed with their reasons in
`tools/complexity-baseline.json`: `Translator::transChoice()` and its
implementation (`trans()` plus the count), the constructor of
`MessageCatalogImpl` (two optional measurements for `CatalogStats`) and the
constructor of `MessageResolver` (five collaborators wired by
`I18nServiceProvider`).

Amended 2026-12-02: the complexity check, the secret scan and the SBOM
run from KaririCode Devkit 1.3.1 (`kcode complexity`, `kcode secret:scan`,
`kcode sbom`), which ships them since 1.3.0. The copies in `tools/` are
gone, `tools/complexity-baseline.json` lists the accepted breaches, CI
pins kcode 1.3.1 by version and SHA-256, and the tool versions pinned in
`devkit.php` do not change.

## Consequences

### Positive

- The same gates, commands and versions as the other components; both
  locks are audited, and Psalm runs at level 1 with no known deviation.
- Mutation testing measures the suites for the first time.

### Negative

- `composer install` alone does not bring the tools; contributors install
  kcode once (CONTRIBUTING.md).
- Four accepted breaches: changing the translator's public signature or
  the resolver's wiring for a parameter count would cost every caller more
  than it saves.

## Alternatives Considered

| Alternative | Why not |
|---|---|
| Keep the tools in `require-dev` | their dependencies enter the component's lock and audit surface, and versions drift between components |
| A parameter object for `transChoice()` | every call site would build one for a one- or two-argument call |
| Psalm at level 2 with the 13 known deviations | Spec V4.3.3 §29.1 asks for level 1; the fixes are local |
| Drop the tests from PHPStan | they pass level max with the strict and PHPUnit rules today; keeping them there costs nothing |

## References

- KaririCode Specification V4.3.3 §13, §19, §24, §25, §29, §31, §32; errata E-045, E-046.
- KaririCode Devkit 1.3.1: https://github.com/KaririCode-PHP/devkit/releases/tag/v1.3.1
- kariricode/event-dispatcher ADR-009, kariricode/template ADR-010.
