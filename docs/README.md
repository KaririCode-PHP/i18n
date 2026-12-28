# KaririCode\I18n — Documentation Index

## Architecture

```
MessageTranslator (Translator)
├── LocaleContext          immutable: default · current · supported
├── MessageResolver        catalog registry → fallback chain → FallbackMode
│   ├── ChainLoader        Xliff · Json · Php · GetText (ArrayLoader on request)
│   ├── CatalogCache       InMemory · Null · CacheBridge (PSR-16)
│   └── events             TranslationMissing · FallbackTriggered · CatalogLoaded
└── ChainFormatter         IcuFormatter (ext-intl)
                           | CldrMessageFormatter → IcuMessageRenderer → CldrPluralEngine
                           + SimpleFormatter
DetectorChain              Url(10) → Header(30) → Cookie(40) → Default(90)
LocaleMiddleware           PSR-15 edge over the detector chain
I18nServiceProvider        wires the graph from I18nConfiguration
```

## Source layout

```
src/
├── Attribute/     ( 2)
├── Configuration/ ( 1)
├── Contract/      (10)
├── Core/          ( 7)
│   ├── Cache/     ( 2)
│   ├── Detector/  ( 5)
│   ├── Formatter/ ( 5)
│   ├── Loader/    ( 6)
│   └── Plural/    ( 1)
├── Enum/          ( 3)
├── Event/         ( 4)
├── Exception/     (23)
├── Integration/   ( 4)
│   └── Console/   ( 1)
├── Provider/      ( 2)
└── ValueObject/   ( 5)
```

## Specifications

| Document | Subject |
|---|---|
| [SPEC-I18N-001](spec/SPEC-I18N-001-coverage-auditor.md) | Translation Coverage Auditor |
| [SPEC-I18N-002](spec/SPEC-I18N-002-loader-formats.md) | Translation File Loader Formats |
| [SPEC-I18N-003](spec/SPEC-I18N-003-detection-chain.md) | Locale Detection Chain |

## Architecture Decision Records

| ADR | Decision |
|---|---|
| [ADR-I18N-001](adr/ADR-I18N-001-locale-value-object.md) | Locale as RFC 5646 Value Object |
| [ADR-I18N-002](adr/ADR-I18N-002-flat-catalog.md) | Immutable Flat-Indexed Message Catalog |
| [ADR-I18N-003](adr/ADR-I18N-003-cache-strategy.md) | Two-Level Catalog Cache Strategy |
| [ADR-I18N-004](adr/ADR-I18N-004-plural-engine.md) | Pure PHP CLDR Plural Engine with ext-intl Opt-In |
| [ADR-I18N-005](adr/ADR-I18N-005-arfa-conformance.md) | ARFA 1.3 Conformance Level and Error Code Allocation |
| [ADR-I18N-006](adr/ADR-I18N-006-fallback-event-policy.md) | FallbackMode Event Dispatch Policy |
| [ADR-I18N-007](adr/ADR-I18N-007-toolchain-through-kcode.md) | Quality Gates through KaririCode Devkit, with the Root Configs |
| [ADR-I18N-008](adr/ADR-I18N-008-exceptions-on-the-family-bases.md) | Exceptions on the kariricode/exception Bases, Codes in I18nCode |
| [ADR-I18N-009](adr/ADR-I18N-009-specification-4.8.1-failures-and-a-translate-lane.md) | Specification 4.11.0: One Rule per Named Constructor, Typed Failure Data, a Translate Lane |
| [ADR-I18N-010](adr/ADR-I18N-010-one-class-per-failure-and-names-of-the-domain.md) | One Class per Failure, an Interface per Block, Names of the Domain |
| [ADR-I18N-011](adr/ADR-I18N-011-the-http-edge.md) | The HTTP Edge: a PSR-15 Middleware for the Localization Slot |
| [ADR-I18N-012](adr/ADR-I18N-012-coverage-command-and-recipe.md) | `i18n:coverage` for kariricode/console and a Recipe for `kcli add` |

## Quality

| Document | Description |
|---|---|
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 6.3.0 against Specification 4.11.0 |
| [QD-V480-COMPLIANCE](quality/QD-V480-COMPLIANCE.md) | Measured gate results of 5.1.0 against Specification 4.8.1 |
| [QD-V460-COMPLIANCE](quality/QD-V460-COMPLIANCE.md) | Measured record against Specification 4.6.0 |
| [QD-V433](quality/QD-V433-COMPLIANCE.md) | Measured KaririCode Spec V4.3.3 / ARFA 1.3 conformance record |
| [Security](../SECURITY.md) | Threat model, ASVS 5.0 controls, supply chain |
| [Competitive analysis](COMPETITIVE-ANALYSIS.md) | Symfony Translation, Laravel, ICU/CLDR, gettext |

## References

- Unicode CLDR 47 plural rules — https://www.unicode.org/cldr/charts/47/supplemental/language_plural_rules.html
- Unicode TR35 plural operands — https://unicode.org/reports/tr35/tr35-numbers.html#Operands
- ICU MessageFormat — https://unicode-org.github.io/icu/userguide/format_parse/messages/
- RFC 5646 (language tags) and RFC 4647 (matching)
- OASIS XLIFF 1.2 and 2.0
