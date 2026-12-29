# SPEC-I18N-001: Translation Coverage Auditor

**Version:** 1.0  
**Status:** Approved  
**Date:** 2026-03-07  
**Revised:** 2026-11-28 (4.0.1), 2026-12-28 (6.3.0)

---

## 1. Purpose

The coverage auditor surfaces translation gaps as structured data.
It is used by the `i18n:coverage` command (kariricode/console) and CI quality gates.

---

## 2. Input

| Parameter | Type | Description |
|---|---|---|
| `$locale` | `Locale` | Target locale to audit |
| `$referenceLocale` | `Locale` | Reference locale (typically "en") |
| `$domain` | `string` | Catalog domain ("messages", "validators", etc.) |

---

## 3. Output — `CoverageReport`

| Field | Type | Description |
|---|---|---|
| `missingKeys` | `list<string>` | In reference, absent in target |
| `extraKeys` | `list<string>` | In target, absent in reference (orphans) |
| `emptyKeys` | `list<string>` | Present but value is empty string |
| `totalReferenceKeys` | `int` | Total keys in reference catalog |
| `coveragePercent()` | `float` | `(total - missing - empty) / total × 100`, rounded to two decimals |
| `passes(float $threshold)` | `bool` | Whether the share, before that rounding, is ≥ threshold |
| `hasGaps()` | `bool` | `missingKeys !== [] ∥ emptyKeys !== []` |
| `summary()` | `string` | One-line CI-friendly summary |

---

## 4. Coverage Calculation

```
translated = totalReferenceKeys - count(missingKeys) - count(emptyKeys)
percent    = max(0, translated / totalReferenceKeys × 100)
```

`coveragePercent()` rounds the result for display, so a gap in a large catalog can
read 100.00%. `passes()` compares the result itself: with a gap, a threshold of 100
is never met.

When `totalReferenceKeys` is 0 there is nothing to compare and `coveragePercent()`
returns 100. `i18n:coverage` does not accept that result (section 5).

Extra keys (orphans) do **not** reduce coverage — they are informational only.

---

## 5. CI Integration

Recommended `.github/workflows/i18n.yml` gate:

```yaml
- name: I18n coverage audit
  run: |
    php bin/console i18n:coverage --reference=en --domain=messages --min=95
    # Exit code 1 if any locale < 95% coverage
```

For a locale under `--min` the command lists each key that is missing or has an empty
text. It also exits 1 when the reference locale has no keys in the domain, whatever
`--min` says, and when an option is not valid. When there is no supported locale
besides the reference, nothing is compared: the command says so and exits 0.

---

## 6. Domain Multi-Pass

`analyzeAll()` runs analysis for all configured locales in a single pass,
returning `list<CoverageReport>` in the order of the supported locales, the
reference locale excluded. The analyzer that `I18nServiceProvider::coverageAnalyzer()`
builds loads every catalog it compares through `MessageResolver::catalog()`.

---

## 7. ARFA 1.3 Compliance

| Principle | How |
|---|---|
| P1 (Immutable) | `CoverageReport` is `readonly`, never mutated |
| P5 (Observability) | Structured report, not just a log line |
