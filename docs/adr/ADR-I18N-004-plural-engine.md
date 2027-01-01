# ADR-I18N-004: Pure PHP CLDR Plural Engine with ext-intl Opt-In

## Status

Accepted — V4.0.0 · Revised V4.0.1, V6.3.0

## Date

2026-03-07 · revised 2026-09-30, 2026-12-28

## Context

PHP's `MessageFormatter` (ext-intl) handles ICU plural rules natively.
However, ext-intl is not universally available (Alpine Docker images, minimal PHP builds).
ARFA 1.3 P4 (Protocol Agnosticism) implies zero hard dependencies on PHP extensions.

## Decision

**`CldrPluralEngine`** implements CLDR 47 cardinal rules for 43 locale keys (42 languages plus
`pt-PT`, the only region-specific rule in CLDR), written over the TR35 operands (n, i, v, f, t)
computed once by `PluralOperands`. Floats are read the way ICU's default decimal format renders
them (at most three fraction digits), so selection matches ext-intl exactly; the parity test suite
compares every rule with ICU 77.1 on 11,911 (locale, number) pairs.
keyed by language subtag — O(1) lookup, zero object allocation per call. Cardinal rules
honour the CLDR `v` operand: fractional counts (e.g. `1.5`) resolve to the language's
fraction category (English → other, Russian/Polish → other, Czech/Slovak → many,
Romanian/Slovenian → few). Because a PHP `int|float` cannot carry trailing-zero fraction
digits, a float equal to its floor (`2.0`) is treated as the integer `2`.

**`CldrMessageFormatter`** is the pure-PHP bridge that connects the engine to the
translation path. It parses the ICU MessageFormat plural/select sub-grammar
(`{count, plural, …}`, `{count, select, …}`, explicit `=N` selectors, the `#` token, and
nested `{name}` placeholders) using a brace-aware recursive parser, selecting the plural
branch via `CldrPluralEngine`. This is what makes `transChoice()` work with or without
ext-intl.

**`IcuFormatter`** (ext-intl) is an optional enhancement for the *full* ICU grammar:

- When ext-intl is present, `ChainFormatter` prepends `IcuFormatter` (plural, select,
  selectordinal, number, date, time, spellout).
- When absent, `ChainFormatter` inserts `CldrMessageFormatter` (plural/select only).
- `SimpleFormatter` is always the final fallback for plain `{name}` / `:name`.
- ICU `plural/select/number/date` patterns are detected by pattern in `supports()`.

**Rule coverage (CldrPluralEngine):**
| Language Family | Examples | Rule |
|---|---|---|
| ONE/OTHER (integer) | en, de, nl, sv, it, es, tr | n=1→one |
| Portuguese | pt, pt-BR | i∈{0,1}→one |
| French | fr, ca | i∈{0,1}→one |
| East Slavic | ru, uk, be | one/few/many (v≠0→other) |
| Polish | pl | one/few/many (v≠0→other) |
| Czech/Slovak | cs, sk | one/few/other (v≠0→many) |
| Slovenian | sl | one/two/few/other (v≠0→few) |
| Romanian | ro | one/few/other (v≠0→few) |
| Hebrew | he | one/two/many/other |
| Arabic | ar | zero/one/two/few/many/other |
| CJK / Thai | zh, ja, ko, vi, th | other (no plural) |

## Consequences

**Positive:**
- Zero ext-intl requirement for cardinal plurals and select.
- `transChoice()` works with or without ext-intl (via `CldrMessageFormatter`). In the languages
  above, a plural or select that ext-intl accepts gives the same text in both, apart from the
  symbols of numbers.
- Adding a new language rule is one function in the dispatch table.
- Fractional counts are categorised per CLDR, matching ICU for the cardinal categories.

**Negative:**
- `selectordinal` (ordinal rules differ from cardinal) and ICU `number/date/spellout`
  skeletons require ext-intl; without it those patterns are not formatted (documented as a
  `suggest` in composer.json, with graceful pass-through in `SimpleFormatter`).
- The pure-PHP formatter recognises ICU `{name}` placeholders inside branches but not the
  Laravel-style `:name` syntax (that remains `SimpleFormatter`'s responsibility).

## Alternatives Considered

- **Hard dependency on ext-intl:** Breaks Alpine/minimal builds. Rejected.
- **Porting full ICU CLDR XML rules to PHP:** 400+ locale files, 50k lines. Overkill. Rejected.

## 4.0.1 Corrections (verified with ICU 77.1)

- Hebrew: CLDR 42 removed `many`; multiples of ten are `other`.
- Romanian: `few` covers `n % 100 = 1..19` with `n ≠ 1` (101 → few).
- fr/es/it/pt/ca/pt-PT: `many` for exact millions (1 000 000 → many).
- Danish `0.5`/`1.5` → one; Arabic fractions → other; South Slavic (hr/sr/bs) `f` rules.
- `CldrMessageFormatter` follows ICU MessagePattern with apostrophe mode DOUBLE_OPTIONAL:
  `''`, quoted `'{'`, `offset:`, `#` scoped to its own plural branch, missing arguments rendered
  as `{name}`, numeric strings as numbers, mandatory `other`. The one deliberate difference is
  number rendering without locale symbols (`1.5`, not `1,5`); `selectordinal` requires ext-intl.
- ext-intl refuses a pattern that uses one argument with two types, such as `{n, plural, …}` and
  a plain `{n}`; `CldrMessageFormatter` accepts it.
- `CldrMessageFormatter` refuses a pattern with more than 20 `plural` or `select` arguments inside
  one another (9120, since 6.3.0). It keeps no tree: it reads a branch once for each level above
  it, so the time grew with the depth, and a message that nests hundreds of them took seconds. A
  tree would need more code and memory for messages that nobody writes. ext-intl has no such limit.

## References

- CLDR language plural rules — https://www.unicode.org/cldr/charts/47/supplemental/language_plural_rules.html
- ICU MessageFormat — https://unicode-org.github.io/icu/userguide/format_parse/messages/
- KaririCode Specification V4.3.3 §5. ARFA 1.3 P4.

## Amendment — 6.4.0 (2027-01-01): dates, text that is not UTF-8, and gettext

- `IcuFormatter` writes a date that a pattern names as a plain `{due}` in ISO 8601, as the
  formatters without ext-intl do. PHP ended in an `Error`, because it cannot turn a date into
  text. `SimpleFormatter`, which wrote nothing, does the same.
- A parameter that is not UTF-8 raises `ParameterNotUtf8Exception` (9124) with its name.
  ext-intl reports it like a broken pattern, which sent people to the wrong place.
- The plural forms of a gettext file are chosen by the expression in its own header
  (`GettextPluralRule`), not by CLDR. A translator writes the forms for that expression, and
  it may split the numbers in another way than CLDR does: an ICU message built from the forms
  would need an exception for each such number. The expression is worked out on a stack, never
  with `eval()`.
