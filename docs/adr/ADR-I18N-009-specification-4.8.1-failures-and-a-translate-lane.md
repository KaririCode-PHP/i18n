# ADR-I18N-009: Specification 4.8.1: One Rule per Named Constructor, Typed Failure Data, a Translate Lane

## Status

Accepted — V5.1.0 · Amends ADR-I18N-008 (codes and families stay as it set them)

## Date

2026-12-17

## Context

KaririCode Specification 4.8.1 gives a failure class its shape (§8.4,
E-073, E-074): one named constructor per rule, none taking a part of its
text from its caller; what a handler needs in typed properties; a private
constructor, or, where a class inherited the public constructor of its
`kariricode/exception` base, one declared `@deprecated <version> Private in
<next major>` in the next minor release (`kariricode/exception` ADR-006);
and a message that never repeats a rejected value (E-047). An inline
override of an analyser names the tool limitation beside it (E-077), and a
component on the request path declares instruction lanes that read what
they produce (§13.4, E-078, E-094).

5.0.0 had four named constructors that took a text:
`ConfigurationException::invalidOption($option, $expected, $given)`,
called for eight rules; `LoaderException::parseError($path, $detail)`,
which copied the message of a `JsonException` and libxml's messages,
which quote the file; `LoaderException::invalidStructure($path, $detail)`;
and `FormatterException::icuPatternError($pattern, $detail)`, called for
twelve rules of the pure-PHP renderer and for ext-intl's message, each
time with the whole pattern, which comes from a catalog. Four repeated a
rejected value: the unknown option, the template no formatter supports,
and the translation key that is too long or too deep. Six classes
inherited the public constructor of their base, and only
`InvalidLocaleException` carried data. Of twelve inline overrides, eight
gave a reason without the tool limitation and four changed nothing.
Translating, which an application does on the requests it serves, had no
lane.

## Decision

1. **One rule per named constructor.** `ConfigurationException` gains
   `optionNotANonEmptyString()`, `optionNotALocaleList()`,
   `fallbackModeInvalid()`, `translationPathsNotAMap()`,
   `translationPathNotAString()`, `customFallbacksNotAMap()`,
   `customFallbackNotATag()` and `eventListenersNotCallables()`.
   `LoaderException` gains `poLineNotQuoted()`, `jsonUnparseable()`,
   `xmlUnparseable()`, `jsonRootNotAnObject()` and
   `phpCatalogNotAnArray()`. `FormatterException` gains one constructor per
   rule of the renderer (`icuUnmatchedClosingBrace()`,
   `icuOtherBranchMissing()`, `icuArgumentNameExpected()`…) and
   `icuPatternRejected()` for ext-intl. The renderer's token reader returns
   null where it finds no token, and each caller throws the rule it
   expected. The four that take a text are deprecated until 6.0.0 and keep
   their 5.0.0 behaviour.
2. **No rejected value in a message (E-047).** A message names the file,
   the option, the key or the offset that locates a fault; it no longer
   repeats an ICU pattern, ext-intl's message (its code stays), libxml's
   messages (the line of the first error stays), a `JsonException`'s
   message (chained as the previous exception), an unknown option, a
   template, or a key over its limits. `optionUnknown()`,
   `templateUnsupported()`, `keyTooLong()` and `keyTooDeep()` replace the
   constructors that did, which are deprecated. A key, domain, locale or
   file that is not found stays quoted: they are identifiers the
   application asked for, and `quote()` neutralises them.
3. **Typed failure data**, `public private(set)`, set after `new self`:
   `ConfigurationException::$option`, `$givenType`, `$known`;
   `FormatterException::$offset`, `$expected`, `$intlCode`;
   `LoaderException::$path`, `$lineNumber`, `$key`, `$type`;
   `InvalidTranslationKeyException::$max`; `CatalogNotFoundException::$path`;
   `TranslationNotFoundException::$key`, `$locale`, `$domain`.
4. **Constructors.** The six classes declare the constructor they
   inherited, with `@deprecated 5.1.0 Private in 6.0.0`.
5. **Inline overrides.** Removing all twelve was tried: without the
   `@var` tags of `PhpLoader`, `JsonLoader` and `LocaleNegotiatorImpl`
   (four) nothing changes, so they go; each of the other eight still hides
   a Psalm error and names the limitation: `MixedAssignment` for any mixed
   value, even one narrowed next, and an include whose path is a runtime
   value.
6. **A translate lane.** `i18n-translate` makes 1,000 translations per pass
   through the README's provider, with its catalog loaded: half with a
   placeholder, half plural. It reads the length of every result, disables
   the cycle collector and fails when the total differs from the expected
   one. Instructions per steady pass on PHP 8.4.28 with ext-intl,
   `tools/quality/devkit-instructions.json`:

   | Mode | 5.1.0 (baseline) | 5.0.0, same lane |
   |---|---|---|
   | opcache | 52,875,123 | 52,854,582 |
   | jit | 49,996,897 | 49,954,924 |

   5.1.0 costs 0.04% (OPcache) and 0.08% (JIT) more. The runs set
   `opcache.file_update_protection=0` through `PHP_INI_SCAN_DIR`: with its
   default of 2 seconds, Devkit 1.9.0 can count about 240,000 more
   instructions in the first lane of a run.
7. **What waits for 6.0.0.** A class for each failure (`ExceptionShapeTest`
   lists the five classes with several codes), the private constructors and
   the removal of the deprecated named constructors.

## Consequences

- A handler reads the option, the file and line, the offset or the limit
  from typed properties; messages are not part of the compatibility promise
  (§32.3).
- An ICU error no longer shows the pattern: the offset, and the key the
  application was translating, locate it.
- A 5.0 caller of `new` on the six classes and of the deprecated named
  constructors keeps working until 6.0.0.
- `composer perf-cachegrind` gates the cost of a translation, where
  Valgrind is installed.

## Alternatives Considered

1. **One named constructor that takes a rule from an enum** — rejected: one
   constructor would state many rules, and §8.4 asks for one rule each.
2. **Keep the pattern in the message, quoted** — rejected: a pattern is
   catalog text, and E-047 keeps rejected values out of messages; `quote()`
   stops a forged line, not a disclosure.
3. **Private constructors in 5.1.0** — rejected: `new` on the six classes
   would break inside 5.x (§32.3).

## References

- KaririCode Specification 4.8.1 §8.4, §13.3, §13.4, §29.2, §32.3; errata E-047, E-073, E-074, E-077, E-078, E-094
- kariricode/exception SPEC-001 §2.3 and §4; its ADR-006
- ADR-I18N-004, ADR-I18N-007, ADR-I18N-008
