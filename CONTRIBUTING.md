# Contributing to KaririCode I18n

Part of the KaririCode Framework. Contributions follow **ARFA 1.3 (Level 1)**
and the KaririCode Specification version that `composer.json` declares. A pull request is mergeable only
when `composer check` passes.

## Requirements

- PHP 8.4+ and Composer 2; ext-intl to run the ICU parity suites (they are
  skipped without it)
- [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`), the
  release that [ci.yml](.github/workflows/ci.yml) pins by version and SHA-256;
  pcov or Xdebug for mutation testing

```bash
git clone https://github.com/KaririCode-PHP/i18n.git
cd i18n
composer install     # the runtime, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/ (ADR-I18N-007)
composer check       # cs-check, phpstan, psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan, the fail-closed tests
```

## Quality Gates

| Gate | Command | Must report |
|---|---|---|
| Tests | `composer test` (`kcode test --testsuite=unit` for one suite) | OK, no warnings, notices, risky tests or deprecations |
| Conformance | `composer test-conformance` | OK |
| PHPStan, level max, strict and PHPUnit rules, cognitive complexity ≤ 15, `src` and `tests` | `composer phpstan` | `[OK] No errors` |
| Psalm, error level 1 | `composer psalm` | `No errors found!` |
| PER Coding Style | `composer cs-check` (`composer cs-fix` to apply) | 0 files to fix |
| Complexity (§13) | `composer complexity` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4; `tools/complexity-baseline.json` may only shrink |
| Mutation testing | `composer mutation` | MSI ≥ 80 and covered MSI ≥ 80 |
| Security | `composer security` | valid manifest and lock, no advisories in either lock, no secrets, and the `fail-closed` test group OK (`kcode test --group=fail-closed`) |
| SBOM | `composer sbom` | CycloneDX 1.5 written to `sbom.cdx.json` |

A surviving mutant is either killed with a test or documented as equivalent
in the newest record of [docs/quality](docs/quality).

## Code Standards

1. `declare(strict_types=1)` in every file; one class, interface or enum per
   file.
2. Concrete classes are `final`; value objects, events and configuration
   are `final readonly`; `with*()` methods return new instances.
3. No `toArray()`/`fromArray()`/`jsonSerialize()`, no getters without logic
   on data carriers (public readonly properties instead), no
   Manager/Helper/Util names.
4. Fail fast: malformed configuration, catalogs and patterns raise the
   package's exceptions when they are read, never a `TypeError` later.
5. No HTTP types in `Core/`: detectors read a plain context bag.
6. Plural rules and ICU semantics change only with a parity test against
   ext-intl.

### Documentation

- Each source file opens with a 72-column section marker naming its role.
- No tautological docs ("Gets the…", "Executes the…", "Represents a…") and
  no `{@inheritDoc}`.

### Testing

- Every behaviour change comes with a test; every bug fix with a regression
  test that fails on the previous code.
- Unit tests isolate one class; integration tests cover the translation
  pipeline end to end; the conformance suite checks the ARFA 1.3 and Spec
  rules a tool can check.

## Architecture Decisions

Read `docs/adr/` before structural changes. New decisions get an ADR named
`ADR-I18N-NNN-title.md` with the sections Status, Date, Context (with Prior
Art), Decision, Consequences (Positive, Negative), Alternatives Considered
and References.

## Pull Request Process

1. Branch from `main`.
2. Write the failing test first.
3. Implement, then run `composer check`.
4. Add an entry under `[Unreleased]` in `CHANGELOG.md`.
5. Reference the ADRs and SPEC sections your change touches.
