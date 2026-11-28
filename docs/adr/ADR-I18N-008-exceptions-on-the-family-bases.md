# ADR-I18N-008: Exceptions on the kariricode/exception Bases, Codes in I18nCode

## Status

Accepted — V4.0.1

## Date

2026-11-28

## Context

The 4.0.1 review left a non-final `I18nException extends \RuntimeException`
as the root of six final classes. Each factory passed its code as a string
(`'I18N_9110'`), kept in a private property and read through
`errorCode(): string`; `getCode()` returned 0. Every failure was a
`\RuntimeException`, none implemented a kariricode/contract family, and
`LoaderException` mixed a missing file with malformed catalogs. Messages
echoed what they rejected, including locale tags that arrive in requests
(Accept-Language, cookies, URLs).

KaririCode Specification V4.3.3 §8.4 asks every exception to implement
exactly one contract family, and errata E-047 keeps rejected values out of
messages. kariricode/exception 2.0 provides that for every component:
abstract bases for the six families, the `ErrorCode` interface for a code
enum, the `[PREFIX_code]` message prefix with control characters escaped,
`quote()` for identifiers (JSON-quoted, cut at 128 characters), and
CODE-BLOCKS.md, the registry of record, which lists 9100–9199 for
kariricode/i18n under the prefix I18N, status claimed.

Four factories were never called: `InvalidLocaleException::empty()`
(9102), `FormatterException::missingParameter()` (9121),
`TranslationNotFoundException::keyMissingAfterFallback()` (9131) and
`catalogNotLoaded()` (9132). 9112 was retired in the review.

### Prior Art

- kariricode/event-dispatcher ADR-010, kariricode/template ADR-011: the
  same move; the template keeps rejected identifiers in `$subject`.

## Decision

- `I18nCode`, an int-backed enum implementing `ErrorCode`, holds the
  sixteen codes that are thrown: prefix I18N, block 9100–9199. 9102, 9112,
  9121, 9131 and 9132 are retired and never reused; their factories are
  removed.
- `I18nException` becomes an interface extending the contract's
  `ExceptionInterface` and declaring `$errorCode`, so `catch
  (I18nException $e)` keeps working and can branch on the code.
- Each final exception extends the base of its family:

  | Class | Base (family) | Codes |
  |---|---|---|
  | `InvalidLocaleException` | ValidationException | 9100, 9101 |
  | `CatalogNotFoundException` (new) | NotFoundException | 9110, was `LoaderException::fileNotFound()` |
  | `LoaderException` | ConfigurationException | 9111, 9113–9115 |
  | `FormatterException` | ConfigurationException | 9120, 9122, 9123 |
  | `TranslationNotFoundException` | NotFoundException | 9130 |
  | `InvalidTranslationKeyException` | ValidationException | 9133–9135 |
  | `ConfigurationException` | ConfigurationException | 9160, 9161 |

  Catalogs and message patterns ship with the application, as templates
  do, so their defects are Configuration failures; tags and keys are
  checked values, so theirs are Validation failures.
- `InvalidLocaleException` keeps the rejected tag in `$subject` and out of
  its message. Other messages name identifiers from code and configuration
  — option names, paths, keys, domains, patterns — through `quote()`, and
  never configuration values (`invalidOption()` reports the type it got).

## Consequences

### Positive

- `getCode()` returns the registered integer; logs carry `[I18N_91xx]`.
- Callers catch by family across components: a missing catalog is a
  `NotFound`, a malformed tag a `Validation`.
- No request-supplied tag reaches a log line through a message.

### Negative

- Breaking for code that read `errorCode()` as a string or caught
  `LoaderException` for a missing file; CHANGELOG lists the moves.
- `Configuration` and `Validation` failures are no longer
  `\RuntimeException`s (they are `\InvalidArgumentException` and
  `\DomainException`).

## Alternatives Considered

| Alternative | Why not |
|---|---|
| Keep string codes | `getCode()` would stay 0 and the registry could not check them |
| One class per family with all codes | callers would lose the catalog / pattern / key distinctions they catch today |
| Keep the rejected tag in the message | E-047; the tag is in `$subject` for whoever needs it |

## References

- KaririCode Specification V4.3.3 §8.4; errata E-047.
- kariricode/exception 2.0 and CODE-BLOCKS.md: https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
- kariricode/event-dispatcher ADR-010, kariricode/template ADR-011.
