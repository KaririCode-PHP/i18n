# ADR-I18N-001: Locale as RFC 5646 Value Object

## Status

Accepted — V4.0.0

## Date

2026-03-07

## Context

The I18n component needs a canonical representation of a locale.
Prior V3.1 used raw strings throughout — this led to inconsistent normalisation
(`"pt_BR"` vs `"pt-BR"` vs `"ptBR"` coexisting in the codebase).

## Decision

Introduce `Locale` as a PHP 8.4 `readonly` value object that:

1. Accepts both POSIX (`pt_BR`) and BCP-47 (`pt-BR`) input at construction.
2. Normalises to RFC 5646 canonical casing: language=lowercase, Script=TitleCase, REGION=UPPERCASE.
3. Exposes `toPosix()` for PHP intl / database compatibility.
4. Auto-detects RTL via the language subtag.
5. Throws `InvalidLocaleException` on malformed input (fail-fast, P1).

## Consequences

**Positive:**
- Zero ambiguity in catalog keys — one canonical form.
- RTL detection is centralised (not scattered across templates).
- BCP-47 subtag decomposition (language/script/region) available everywhere.

**Negative:**
- All public APIs accept `Locale` not `string` — minor ergonomic friction.
  Mitigated by `Locale::of('pt-BR')` factory that accepts both forms.

## Alternatives Considered

- **Raw strings:** Normalisation logic duplicated everywhere. Rejected.
- **PHP intl `Locale` class:** Only available with ext-intl. Violates ARFA 1.3 Zero External Dependencies. Rejected.

## References

- RFC 5646, Tags for Identifying Languages — https://www.rfc-editor.org/rfc/rfc5646
- KaririCode Specification V4.3.3 §5.2 (value objects). ARFA 1.3 P1.
