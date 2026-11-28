# KaririCode I18n V4.0 — Competitive Gap Analysis

**Date:** 2026-03-08
**Analyst:** Claude Opus 4.6 for Walmir Silva

---

## 1. Market Libraries Studied

| Library | Version | Key Strengths |
|---|---|---|
| Symfony Translation | 7.x | ICU 74 full support, XLIFF 2.0+namespace, PSR-6 cache, Intl MessageFormatter, profiler integration |
| Laravel Translator | 11.x | JSON/PHP loaders, `trans_choice()`, middleware locale detection, Blade `@lang`, per-package translations |
| Laminas-I18n | 2.x | PhpArray/Gettext/Ini loaders, plural-aware translation, text-domain separation |
| PHP-Intl (ext-intl) | ICU 74 | `MessageFormatter`, `NumberFormatter`, `DateFormatter`, `Locale::lookup()`, `ResourceBundle` |
| Aura.Intl | 3.x | Package-oriented catalog, BasicFormatter+IntlFormatter chain, lazy loading |
| nikic/gettext | 0.x | Pure PHP .po/.mo parser with full multi-line, plural form header parsing |

---

## 2. Gaps Identified in KaririCode I18n V4.0 (Pre-Fix)

### 2.1 Critical: Locale Canonicalization (vs. Symfony/PHP-Intl)

Symfony's `LocaleValidator` and PHP-Intl's `Locale::canonicalize()` both produce
RFC 5646 canonical casing (language=lc, Region=UC). KaririCode's `canonicalise()`
had a bug treating 2-letter alpha subtags as extensions (lowercase) instead of
regions (uppercase). **Fixed.**

### 2.2 Critical: CLDR Plural Rules Accuracy (vs. Symfony/ICU)

Symfony delegates pluralization to ICU when ext-intl is present, ensuring 100% CLDR
compliance. KaririCode's pure-PHP engine had three inaccurate rules:

- **Spanish:** Used French rule (0,1→one). ICU/CLDR: only 1→one. **Fixed.**
- **Turkish:** Mapped as "no plural". ICU/CLDR: has one/other. **Fixed.**
- **Czech/Slovak:** Comment claimed "many" category. CLDR: no "many" for integer operands. **Fixed.**

### 2.3 High: Gettext Multi-Line Continuation (vs. nikic/gettext)

nikic/gettext and Symfony's `PoFileLoader` both handle multi-line msgid and msgstr
continuation strings (lines starting with `"`). KaririCode only handled msgstr
continuation. **Fixed.**

### 2.4 High: XLIFF 2.0 Namespace (vs. Symfony)

Symfony's `XliffFileLoader` registers the OASIS XLIFF 2.0 namespace
(`urn:oasis:names:tc:xliff:document:2.0`) via XPath namespace registration.
KaririCode's loader assumed non-namespaced XML. **Fixed.**

### 2.5 Medium: FallbackMode Event Dispatch (vs. Symfony)

Symfony's translator dispatches `TranslationNotFoundEvent` only when listeners
are registered. KaririCode dispatched TranslationMissing for ALL FallbackModes
including `ReturnKey` (which implies silent return). **Fixed.**

---

## 3. KaririCode Advantages Over Market

| Feature | KaririCode | Symfony | Laravel |
|---|---|---|---|
| ext-intl required | No (pure PHP CLDR engine) | No (graceful degradation) | No (basic only) |
| Immutable catalogs | Yes (ARFA 1.3 P1) | No (mutable `MessageCatalogue`) | No (array-based) |
| Swoole/coroutine safe | Yes (immutable + withLocale()) | Partial (stateful translator) | No |
| Coverage auditor | Built-in (`CoverageAnalyzerImpl`) | Requires third-party | No |
| RTL auto-detection | Built-in (`Locale::isRtl()`) | No | No |
| RFC 4647 negotiation | Built-in (`LocaleNegotiatorImpl`) | Via `LocaleSwitcher` | Middleware only |
| Protocol-agnostic detectors | Yes (context bag pattern) | HTTP-only | HTTP-only |
| ARFA 1.3 compliance | Full (P1–P5) | N/A | N/A |

---

## 4. Remaining Gaps (Roadmap for V4.1+)

### 4.1 Missing Features vs. Symfony

- **ICU MessageFormat 2.0** (MF2): Symfony 7.2+ has experimental MF2 support via `IntlFormatterInterface`. KaririCode supports MF1 only.
- **Translation profiler**: Symfony collects stats on translated/missing/fallback keys per request via the Profiler Bundle. KaririCode has event dispatch but no built-in profiler aggregator.
- **Pseudo-localization**: Symfony has `PseudoLocalizationTranslator` for UI testing. Not present in KaririCode.
- **Translation providers**: Symfony integrates with Crowdin, Lokalise, Loco via `ProviderInterface`. KaririCode has no provider API.
- **YAML loader**: Symfony supports YAML natively. KaririCode lists it as a suggest but has no implementation.

### 4.2 Missing Features vs. Laravel

- **Package translations**: Laravel's `{vendor}::{package}::key` namespace. KaririCode uses domains but no vendor namespace.
- **Blade integration**: Template-level `@lang` and `__()` helpers. Not applicable (KaririCode is framework-agnostic).
- **JSON key-as-value fallback**: Laravel returns the key itself (which is the English value) when using JSON files. KaririCode returns the dot-notation key.

### 4.3 Quality Improvements

- **YamlLoader implementation** (roadmap): no YAML loader exists; the `symfony/yaml` suggestion and the unused `LoaderFormat` enum were removed in 4.0.1.
- **Translation provider API** (V4.2): SaaS-ready catalog synchronization.
- **ICU MessageFormat 2.0** (V5.0): Full MF2 spec support.
