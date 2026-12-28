# ADR-I18N-012: i18n:coverage for kariricode/console and a recipe for kcli add

## Status

Accepted

## Date

2026-12-18

## Context

`CoverageAnalyzer` compares the catalog of each locale with the reference
one, but an application had to write a script to run it, so a missing
translation reached production unnoticed. `I18nServiceProvider` is a
factory, not a container provider, so a KaririCode application could not
take the translator from its container either. `kcli new` gives the
application a console and a container, and `kcli add` applies the recipe
a package declares.

## Decision

- `CoverageCommand`, `i18n:coverage`, runs `analyzeAll()` for a reference
  locale and a domain, prints the summary of each locale and the missing
  and empty keys of those under `--min`, and exits 1 when any is under it.
- `TranslationServiceProvider` binds the translator, the locale context
  and the coverage analyzer of a configured `I18nServiceProvider` into a
  kariricode/contract container, and the command when kariricode/console
  is installed. The console stays in `require-dev` and `suggest`, so the
  runtime keeps to PHP, PSR and kariricode/contract and exception.
- `extra.kariricode.recipe` writes `config/packages/i18n.php` (English and
  Brazilian Portuguese, `APP_LOCALE` choosing the default), the two
  catalogs under `lang/`, and `APP_LOCALE` for `.env.example`.

## Consequences

- `kcli add i18n` and `php bin/console i18n:coverage --min=100` can stop a
  build on a missing translation.
- The recipe's catalogs are examples to replace; the application adds a
  locale in `config/packages/i18n.php`.

## Alternatives Considered

- **Extracting keys from the source code.** It needs a parser of every
  call that translates; the catalogs already say what the reference locale
  holds.
- **kariricode/console in `require`.** The specification keeps the
  runtime of this package to PHP, PSR and kariricode/contract and
  exception.

## References

- Coverage auditor, README; ADR-I18N-002 (flat catalog).
- kcli add and recipes: kariricode/cli ADR-017.
