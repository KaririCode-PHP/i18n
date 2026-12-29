# ADR-I18N-010: One Class per Failure, an Interface per Block, Names of the Domain

## Status

Accepted — V6.0.0 · Completes ADR-I18N-009 (codes and families stay as ADR-I18N-008 set them) · Revised V6.3.0

## Date

2026-12-17 · revised 2026-12-28

## Context

ADR-I18N-009 brought 5.1.0 to KaririCode Specification 4.8.1 with what a
minor release could change, and left three things for 6.0.0:

- **Several codes per class (§8.4, E-073, E-074).** `ConfigurationException`
  carried 9160 and 9161, `FormatterException` 9120, 9122 and 9123,
  `InvalidLocaleException` 9100 and 9101, `InvalidTranslationKeyException`
  9133–9135, and `LoaderException` 9111 and 9113–9115. `ExceptionShapeTest`
  listed them.
- **Public constructors.** Six classes declared the constructor they
  inherited from their kariricode/exception base, deprecated.
- **Deprecated named constructors**: `ConfigurationException::invalidOption()`
  and `unknownOption()`, `FormatterException::icuPatternError()` and
  `unknownFormatter()`, `InvalidTranslationKeyException::tooLong()` and
  `tooDeep()`, `LoaderException::parseError()` and `invalidStructure()`.

The names of three classes described the code, not the domain (§16.0):
`CoverageAnalyzerImpl`, `LocaleNegotiatorImpl` and `MessageCatalogImpl`
carried an `Impl` suffix to tell them from the contracts they implement.

## Decision

1. **One final class per code**, each with a private constructor that fixes
   its `I18nCode` case, named constructors that state one rule each, and the
   typed data of 5.1.0:

   | Code | Class | Named constructors |
   |---|---|---|
   | 9100 | `MalformedLocaleTagException` | `notBcp47($tag)` |
   | 9101 | `UnsupportedLocaleException` | `notConfigured($tag)` |
   | 9111 | `UnparseableCatalogException` | `poLineNotQuoted()`, `invalidJson()`, `malformedXml()` |
   | 9113 | `InvalidCatalogStructureException` | `jsonRootNotAnObject()`, `phpCatalogNotAnArray()` |
   | 9114 | `LoaderNotFoundException` | `forResource($resource)` |
   | 9115 | `InvalidCatalogMessageException` | `unsupportedType($key, $type)` |
   | 9120 | `InvalidIcuPatternException` | one per rule of the renderer, without the `icu` prefix, and `rejectedByIntl()` |
   | 9122 | `IntlExtensionMissingException` | `forIcuFormatter()` |
   | 9123 | `FormatterNotFoundException` | `forTemplate()` |
   | 9133 | `EmptyTranslationKeyException` | `given()` |
   | 9134 | `TranslationKeyTooLongException` | `beyond($max)` |
   | 9135 | `TranslationKeyTooDeepException` | `beyond($max)` |
   | 9160 | `InvalidOptionException` | `notANonEmptyString()`, `notALocaleList()`, `fallbackModeNotACase()` and five more |
   | 9161 | `UnknownOptionException` | `notAmong($known)` |

   `CatalogNotFoundException` (9110) and `TranslationNotFoundException`
   (9130) keep their names; their constructors are private. The rejected
   tag of a locale failure is `$tag` (5.1.0: `$subject`), and the resource
   no loader supports `$resource` (5.1.0: `$path`).
2. **An interface per block.** The old names of the five classes with
   several codes are interfaces that extend `I18nException`, so one `catch`
   still takes the block: `InvalidLocaleException`, `LoaderException`,
   `FormatterException`, `InvalidTranslationKeyException` and
   `ConfigurationException`. They are interfaces because each class
   already extends the kariricode/exception base of its family.
3. **Precise catches.** `LocaleNegotiator` skips a malformed tag of
   `Accept-Language` by catching `MalformedLocaleTagException`, and
   `CacheBridge` drops a cached catalog by catching
   `InvalidCatalogMessageException`, the only failures their calls raise.
4. **Removed**: the deprecated constructors and named constructors.
5. **Names of the domain.** `Core\CoverageAnalyzerImpl`,
   `Core\LocaleNegotiatorImpl` and `Core\MessageCatalogImpl` are
   `Core\CoverageAnalyzer`, `Core\LocaleNegotiator` and
   `Core\MessageCatalog`; a file that names both a class and its contract
   imports the contract as `CoverageAnalyzerContract`,
   `LocaleNegotiatorContract` or `MessageCatalogContract`.

## Consequences

- A `catch` of one of the five old names keeps taking what it took in 5.x;
  `new` on an exception and the removed named constructors fail.
- `ExceptionShapeTest` lists no deviation; `ArfaConformanceTest` checks
  that each of the 16 concrete exceptions belongs to exactly one family.
- 78 public types tagged `@api`, 14 more than in 5.1.0.

### Revision: what 6.3.0 refuses

Within a major version a method does not narrow what it accepts (KaririCode Specification
4.11.0 §32.3). 6.3.0 makes two exceptions, both for security:

1. **`XliffLoader` refuses a file with a document type declaration** (9111). Its entities
   could make a small file take gigabytes of memory while the texts were read. The loader
   refuses every declaration, also one without entities: that is one rule, checked before
   any text is read, and no version of XLIFF that the loader reads needs a declaration.
   A file that has one is saved without it.
2. **Without ext-intl, a message with more than 20 `plural` or `select` arguments inside
   one another is refused** (9120, ADR-I18N-004). A small message could keep a process busy
   for seconds. With ext-intl nothing changes.

Both failures use a class and a code that the loader and the formatter already had. No
other catalog or message that 6.2.2 accepted is refused.

## Alternatives Considered

1. **No interface per block** — rejected: a handler would list up to four
   classes to catch the failures of a loader, and the package's own catch
   sites would lose the name of the block.
2. **Abstract classes per block** — rejected: each class must extend the
   base of its family, and PHP has one parent.
3. **Names that describe the implementation** (`ArrayMessageCatalog`,
   `AcceptLanguageNegotiator`) — rejected: each is the package's only
   implementation of its contract, named for the domain noun as
   kariricode/observability 6.0.0 names `Tracer`.

## References

- KaririCode Specification 4.8.1 §8.4, §16.0, §32.3; errata E-073, E-074, E-089
- ADR-I18N-008, ADR-I18N-009
- kariricode/observability ADR-024
