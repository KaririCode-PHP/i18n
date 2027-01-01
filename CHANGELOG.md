# Changelog

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versions follow [Semantic Versioning](https://semver.org/).

---

## [Unreleased]

### Added

- `transChoice()` chooses the plural form of a gettext entry by the `Plural-Forms` header of its file. It always gave
  the first form. `trans()` and the keys `msgid[0]`, `msgid[1]` stay as they were.
- The `msgctxt` of a gettext entry is part of its key: the context, `GetTextLoader::CONTEXT_SEPARATOR` and the
  `msgid`. The `msgid` alone now gives the entry without a context; before, the last entry of the file won.
- `vary` of `LocaleMiddleware` takes a list of header fields, such as `['Accept-Language', 'Cookie']`. Pass it when a
  detector reads a cookie, and the application no longer has to add `Cookie` itself.
- `MessageResolver::resolveMessage()` returns a `ResolvedMessage`: the text and the locale to format it with.
- `ParameterNotUtf8Exception` (9124) names a parameter that is not UTF-8 text. With ext-intl it was reported as a
  pattern that does not parse (9120).

### Changed

- `MessageResolver` keeps a miss of the cache for 5 seconds when no path names the catalog, so a page asks a shared
  cache once for a domain that its locale lacks, and not once for each message. `$missSeconds` in its constructor
  changes the time; 0 asks each time.

### Fixed

- A text from a fallback locale in another language is formatted with the plural rule of its own language: an English
  text no longer says "21 item" to a Russian reader.
- A date for a plain `{due}` is written in ISO 8601 by every formatter. With ext-intl PHP ended in an `Error` when the
  message had a plural, and a message without one showed nothing.
- A missing gettext key with a context comes back without it.

## [6.3.0] — 2026-12-28

### Security

- The variants of a language that have no files of their own, such as `en-GB`
  and `en-US` when only `en` has some, share its catalog. Before, each of them
  kept a copy in memory and in the shared cache, so requests could exhaust the
  memory of a long-running worker (Swoole, FrankenPHP, RoadRunner) and fill the
  shared cache, also under PHP-FPM. Releases up to 6.2.2 are affected when a
  supported language has files under its plain tag. Update: there is nothing to
  configure. Until then, map the detected locale to a supported one with
  `LocaleNegotiator::negotiate()` before you pass it to `withLocale()`.
- Without ext-intl, a message with more than 20 `plural` or `select` arguments
  inside one another is refused with `InvalidIcuPatternException` (I18N_9120).
  Before, a small message could keep a process busy for seconds. This matters when
  others edit or upload your catalogs: format their messages before you publish
  them. With ext-intl nothing changes.
- `XliffLoader` refuses a file with a document type declaration (`<!DOCTYPE …>`)
  with `UnparseableCatalogException` (I18N_9111). Before, a small file could take
  gigabytes of memory while its texts were read, among others with the libxml of
  Debian, which most official PHP images use. Releases up to 6.2.2 are affected
  when others edit or upload your XLIFF files: update. A translation file needs no
  such declaration; if a tool wrote one into yours, remove it.
- The last two entries refuse something that 6.2.2 accepted. They are exceptions to the
  compatibility promise of 6.x, made for security: see *Compatibility* in the README and
  [ADR-I18N-010](docs/adr/ADR-I18N-010-one-class-per-failure-and-names-of-the-domain.md).

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  The packages that you use beside this one must accept 3.0 too: `kariricode/console`, which
  `i18n:coverage` needs, and `kariricode/configurator` do so from 7.1, `kariricode/event-dispatcher`
  from 5.2.1.
- The loader and `CatalogLoaded` get the locale whose files are read: `pt` for a
  request in `pt-BR` that has no files of its own. If your loader or the catalogs
  you store in the cache hold other texts for a variant, register a path for that
  variant too.
- The tests that check a refusal form the PHPUnit group `fail-closed`, and
  `composer security` runs it.
- `composer.json` suggests ext-dom, which `XliffLoader` needs with ext-simplexml.
- Security fixes go to 6.x only: SECURITY.md no longer lists 5.x as supported.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256; its own limit on cognitive complexity
  (Specification E-099) replaces an abandoned package. Nothing changes at run time.

### Fixed

- `CacheBridge` stores catalogs in every PSR-16 cache: its keys no longer hold
  `:`, a reserved character that made `kariricode/cache` refuse them. Entries of
  earlier releases are not read and end with their TTL.
- `CacheBridge` also stores catalogs in a cache that names the parameters of `set()`
  in its own way, as PSR-16 allows. PHP refused the call, and the bridge took this
  for a cache that does not answer.
- `CacheBridge::invalidateLocale()` invalidates the catalogs of the locale in all
  domains, for every process that shares the cache, and with them the texts of the
  variants that read its files. It did nothing before. The price is one more read
  of the cache for each catalog that is read or stored.
- `zh-Hant-TW` reads the files of `zh-Hant`, and `sr-Latn-RS` those of `sr-Latn`,
  when these exist. Before, both read the files of the plain language, which may
  be in another script.
- `GetTextLoader` skips the entries marked `fuzzy`, as `msgfmt` does. `msgmerge`
  marks a translation that it took from a similar text, for a person to check; it
  can say the opposite of the new text. After the update, such a message shows the
  text of the fallback locale or, without one, the source text, and
  `i18n:coverage` counts it as missing. To use a translation, check it and remove
  the mark.
- `GetTextLoader` keeps the first message of a file that starts with a UTF-8 byte
  order mark, and skips an empty `msgstr[n]`, which gave an empty text instead of
  the fallback. Files with thousands of entries load faster.
- `Accept-Language: fr;q=0` no longer selects French: weight 0 means that the
  client does not accept the language (RFC 9110 §12.4.2). `Q=0.5` counts as a
  weight, and a parameter whose name only ends in `q` does not.
- `UrlDetector` reads the tag of a `request_uri` such as `/pt-BR?page=2`. A query
  right after the tag hid it.
- `transChoice()` fills numbered arguments such as `{1}`, as `trans()` does. They
  stayed in the text.
- When ext-intl refuses a pattern that uses one argument with two types
  (`$intlCode` 65804), such as `{count}` inside the plural of `count`, the message
  of `InvalidIcuPatternException` names the rule: write `#` or `{count, number}`.
- Without ext-intl, a plural with a selector of digits, `1 {…}` where `=1 {…}` was
  meant, uses the `other` branch, as ext-intl does. It ended in a `TypeError`.
- `i18n:coverage` exits 1 and says so when the reference locale has no key in the
  domain. A misspelled `--domain` passed with 100% before.
- `CoverageReport::passes()` compares the exact share, not the rounded percentage.
  One missing key in a catalog of 20,001 passed as 100%. A `--min` with decimals
  that you copied from a summary may lie above the exact share: take the next
  lower value.
- `i18n:coverage` lists the keys whose text is empty beside the missing ones, and
  says when `supported_locales` has no other locale to compare. A missing key made
  of digits, such as `404`, ended the command with a `TypeError`.

### Documentation

- `LocaleMiddleware` names `Accept-Language` in `Vary`, never the cookie. When
  your chain reads a cookie, as the provider's does, and a shared cache serves
  your pages, mark them `Cache-Control: private` or add `Cookie` to their `Vary`;
  otherwise the cache can give the language of one visitor to another.
- The README opens with what the library is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101), and its first example runs as it
  is. So does the example in the docblock of every public type.
- SECURITY.md sets the time in which a confirmed vulnerability is corrected: 7, 30, 90 or 180
  days, by its severity (ASVS 5.0 V15.1.1).
- The README names more limits: one type for an argument with ext-intl, 20 nested
  `plural` or `select` arguments without it, empty texts, which do not fall back,
  and the plural rule of a message that comes from a fallback locale.

## [6.2.2] — 2026-12-21

### Added

- Tests of the bootstrap through kariricode/configurator (`tests/Integration/ConfiguratorBootstrapTest.php`): setting only `default_locale` to `pt-BR` works without `supported_locales`, an explicit list without the default locale is still rejected, no section gives the built-in defaults, and a wrong type is refused. No runtime change and no `ConfigProvider`, which would repeat the defaults of `fromConfig()`; `kariricode/configurator` joins `require-dev`, and the README documents the entry.

## [6.2.1] — 2026-12-20

### Changed

- SECURITY.md: private vulnerability reports go to security@kariricode.org,
  and a "Policy boundaries" section states what the policy covers.
  Documentation only; no runtime changes.

## [6.2.0] — 2026-12-18

### Added

- `i18n:coverage`, a command of kariricode/console that compares every
  locale with the reference one and exits 1 under `--min`;
  `TranslationServiceProvider`, which binds the translator, the locale
  context, the coverage analyzer and the command into a container; and
  `extra.kariricode.recipe` for `kcli add i18n` (ADR-I18N-012).

## [6.1.0] — 2026-12-18

The HTTP edge (ADR-I18N-011). Nothing a 6.0 caller uses changes.

### Added

- `Integration\LocaleMiddleware`, a PSR-15 middleware for the framework's
  Localization slot: it builds the context bag of SPEC-I18N-003 from the
  request, asks the detector (falling back to the default), puts the
  `Locale` on the `locale` attribute, and labels the response with
  `Content-Language` (unless the handler set one, or on 204 and 304) and
  `Vary: Accept-Language` (unless listed or `*`; `vary: false` turns it
  off).
- SPEC-I18N-003 §7, the HTTP edge.

### Changed

- Requires `psr/http-message` ^2.0, `psr/http-server-handler` ^1.0 and
  `psr/http-server-middleware` ^1.0 (interfaces only); `nyholm/psr7` is a
  development dependency for the tests.

---

## [6.0.0] — 2026-12-17

One final class per failure, an interface per block, and names of the
domain (ADR-I18N-010). Codes, families and messages stay.

### Changed

- **Breaking:** each code has its own final class with a private
  constructor that fixes its `I18nCode` case: `MalformedLocaleTagException`,
  `UnsupportedLocaleException`, `UnparseableCatalogException`,
  `InvalidCatalogStructureException`, `LoaderNotFoundException`,
  `InvalidCatalogMessageException`, `InvalidIcuPatternException`,
  `IntlExtensionMissingException`, `FormatterNotFoundException`,
  `EmptyTranslationKeyException`, `TranslationKeyTooLongException`,
  `TranslationKeyTooDeepException`, `InvalidOptionException` and
  `UnknownOptionException`. ADR-I18N-010 maps each named constructor.
- **Breaking:** `InvalidLocaleException`, `LoaderException`,
  `FormatterException`, `InvalidTranslationKeyException` and
  `ConfigurationException` are interfaces that the classes of their block
  implement; a `catch` of them keeps working.
- **Breaking:** `Core\CoverageAnalyzerImpl`, `Core\LocaleNegotiatorImpl` and
  `Core\MessageCatalogImpl` are `Core\CoverageAnalyzer`,
  `Core\LocaleNegotiator` and `Core\MessageCatalog`.
- **Breaking:** a locale failure keeps the tag in `$tag` (was `$subject`),
  and `LoaderNotFoundException` the resource in `$resource` (was `$path`).
- The constructors of `CatalogNotFoundException` and
  `TranslationNotFoundException` are private.

### Removed

- **Breaking:** what 5.1.0 deprecated for 6.0.0: the public constructors,
  `invalidOption()`, `unknownOption()`, `icuPatternError()`,
  `unknownFormatter()`, `tooLong()`, `tooDeep()`, `parseError()` and
  `invalidStructure()`.

---

## [5.1.0] — 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-I18N-009). Nothing a
5.0 caller uses is removed; codes stay, and the messages that repeated a
rejected value or an ICU pattern no longer do.

### Added

- One named constructor per rule (§8.4, E-073):
  `ConfigurationException::optionNotANonEmptyString()`,
  `optionNotALocaleList()`, `fallbackModeInvalid()`,
  `translationPathsNotAMap()`, `translationPathNotAString()`,
  `customFallbacksNotAMap()`, `customFallbackNotATag()`,
  `eventListenersNotCallables()` and `optionUnknown()`;
  `LoaderException::poLineNotQuoted()`, `jsonUnparseable()`,
  `xmlUnparseable()`, `jsonRootNotAnObject()` and
  `phpCatalogNotAnArray()`; one per rule of the ICU renderer on
  `FormatterException` (`icuUnmatchedClosingBrace()`,
  `icuOtherBranchMissing()`, `icuArgumentNameExpected()`…),
  `icuPatternRejected()` and `templateUnsupported()`;
  `InvalidTranslationKeyException::keyTooLong()` and `keyTooDeep()`.
- Typed failure data, `public private(set)`: `$option`, `$givenType` and
  `$known`; `$offset`, `$expected` and `$intlCode`; `$path`, `$lineNumber`,
  `$key` and `$type`; `$max`; `CatalogNotFoundException::$path`;
  `TranslationNotFoundException::$key`, `$locale` and `$domain`.
- Instruction lane `i18n-translate`, with OPcache and with JIT, its
  baseline in `tools/quality/devkit-instructions.json` and `composer
  perf-cachegrind` (§13.4).
- `ExceptionShapeTest` and `TestNamesTest` in the conformance suite; the
  exception test checks each rule's code, message and data.

### Changed

- Messages no longer repeat an ICU pattern, ext-intl's message (its code
  stays), libxml's messages (the line of the first error stays), a
  `JsonException`'s message (chained as the previous exception), an unknown
  option, a template or a key over its limits (E-047). Messages are not part
  of the compatibility promise (§32.3).
- The ICU renderer's token reader returns null where it finds no token; the
  caller throws the rule it expected.
- Eight inline overrides name the tool limitation beside them; four `@var`
  tags that changed nothing go (E-077).
- Tests carry `#[Test]` and no `test` prefix (§19.8); the PER-CS rule set
  takes its canonical name, `@PER-CS3x0`.
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `ConfigurationException::invalidOption()` and `unknownOption()`,
  `LoaderException::parseError()` and `invalidStructure()`,
  `FormatterException::icuPatternError()` and `unknownFormatter()`, and
  `InvalidTranslationKeyException::tooLong()` and `tooDeep()`: use the named
  constructor of the rule. All go in 6.0.0.
- The public constructors of `CatalogNotFoundException`,
  `ConfigurationException`, `FormatterException`,
  `InvalidTranslationKeyException`, `LoaderException` and
  `TranslationNotFoundException`, inherited from their `kariricode/exception`
  base: each class now declares it with `@deprecated 5.1.0 Private in
  6.0.0`.

## [5.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 4.x | 5.0 |
  |---|---|
  | `KaririCode\I18n\Cache\` | `KaririCode\I18n\Core\Cache\` |
  | `KaririCode\I18n\Detector\` | `KaririCode\I18n\Core\Detector\` |
  | `KaririCode\I18n\Formatter\` | `KaririCode\I18n\Core\Formatter\` |
  | `KaririCode\I18n\Loader\` | `KaririCode\I18n\Core\Loader\` |
  | `KaririCode\I18n\Plural\` | `KaririCode\I18n\Core\Plural\` |

- The tests mirror the new folders.
- Every method call, static call and `new` with three or more arguments
  in `src/` names them (§30): 1 call.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [4.0.2] — 2026-12-16

Declares KaririCode Specification 4.6.0. Nothing in the public API is
added, removed or renamed.

### Changed

- `composer.json` declares KaririCode Specification 4.6.0
  (`extra.kariricode.spec`), and `docs/quality/QD-V460-COMPLIANCE.md`
  records the gates it asks for.
- Every public type carries one tier of Specification §32.3 (`@api` or
  `@internal`); the README gains the Compatibility and Limits sections.
- The PHP examples of the README run in CI (`kcode docs:examples:run`).
- CI runs KaririCode Devkit 1.8.0 with the Specification 4.6 gates
  (`spec:check`, `perf:audit`), installs kcode with a verified checksum
  and pins every action by commit SHA.
- The README follows the KaririCode layout, with one license line.

## [4.0.1] — 2026-11-28

First release published from this repository: no 4.0.x was ever
installable. It was prepared in passes — the deep reviews and the review of
2026-09-30, whose lists start at "Breaking" below, and the conformance pass
of 2026-11-28 to KaririCode Specification V4.3.3, summarised first.

### Spec V4.3.3 conformance (2026-11-28)

**Breaking**

- `I18nException` is an interface (it was a non-final `\RuntimeException`)
  that declares `$errorCode`; `catch (I18nException $e)` works as before.
  Each exception extends the kariricode/exception base of one
  kariricode/contract family, so the SPL parent follows the family:
  configuration and validation failures are no longer `\RuntimeException`s
  (ADR-I18N-008).
- Codes are `I18nCode` cases: `$e->errorCode` replaces `errorCode()`, which
  returned the string `'I18N_9110'`, and `getCode()` returns the number
  (it returned 0). Messages start with `[I18N_91xx]`.
- `LoaderException::fileNotFound()` moved to the new
  `CatalogNotFoundException` (NotFound, 9110). `InvalidLocaleException`
  keeps the rejected tag in `$subject` and out of the message (E-047).
- The four factories that were never called are gone; 9102, 9121, 9131 and
  9132 join 9112 as retired codes.
- `CacheBridge` stores catalogs as plain arrays: entries written by
  earlier builds are misses and get replaced on the next load.
- `ChainLoader::withDefaults()` no longer ends with an `ArrayLoader`; a
  catalog path no loader supports fails when it is registered.
- Requires `kariricode/contract` ^2.11 and `kariricode/exception` ^2.0.2.

**Fixed**

- `GetTextLoader` decoded `"Line 1\nLine 2"` as `Line 1nLine 2` and lost an
  escaped quote at the end of a literal; literals are now C-unescaped as
  gettext writes them, two entries without a blank line between them no
  longer collapse, and an unquoted literal is a parse error with its line.
- `CacheBridge` read catalogs back with `unserialize()`, letting whoever
  writes the cache backend choose the objects PHP builds (Spec V4.3.3
  §23.4).
- A catalog in an unsupported format (`.yaml`, a binary `.mo`) loaded as an
  empty catalog through the default chain's `ArrayLoader`.
- The provider's coverage analyzer saw only catalogs a translation had
  already loaded, so a fresh audit reported every key missing;
  `MessageResolver::catalog()` loads them.
- `UrlDetector` accepted a locale tag followed by a newline (`$` instead of
  `\z`), and so did `Locale::of()`.

**Changed**

- The quality gates run through KaririCode Devkit with the root configs:
  `composer check` (PER-CS 3.0, PHPStan max with the strict, PHPUnit and
  cognitive rules on `src` and `tests`, Psalm level 1, the complexity
  budgets of §13, the three suites, mutation testing with MSI ≥ 80),
  `composer security` and `composer sbom` (ADR-I18N-007).
  `CldrMessageFormatter` renders through `IcuMessageRenderer`, a parser
  object with its own cursor.
- Type docblocks follow the comment criteria C1–C5 of §17; the ARFA claim
  is level 1 with P1, P4 and P5 (E-009); calls with three or more
  arguments name them (§30).

**Added**

- `Exception\I18nCode`, `Exception\CatalogNotFoundException`,
  `MessageResolver::catalog()`.
- The ecosystem conformance suite (`ArfaConformanceTest`, 26 rules, and
  `CodeBlockRegistryTest`); tests for the detectors, the ICU parser paths,
  the loader chain, configuration errors and reports.
- ADR-I18N-007, ADR-I18N-008, SECURITY.md, CONTRIBUTING.md,
  `docs/quality/QD-V433-COMPLIANCE.md` (replacing QD-V40), `tools/` and the
  CI workflow.

### Breaking (review of 2026-09-30: KaririCode Specification V4.0 conformance, executed toolchain)

- `TranslationManager` → **`MessageTranslator`**; `LocaleManager` → **`LocaleContext`**
  (`final readonly`; `current` must be supported; `withLocale()` returns a new context).
  KaririCode Standard §5.2 forbids Manager/Helper/Util names.
- `Locale` exposes `tag`, `language`, `script`, `region` as public readonly properties
  (§5.3: no getters without logic); `TranslationKey` exposes `raw`, `domain` and `segments` as public readonly properties.
- `I18nServiceProvider::localeManager()` → `localeContext()`; new `fromConfiguration()`.
  `ConfiguratorBridge::build()` delegates to the provider (one wiring path, not two).
- Configuration is parsed once by `Configuration\I18nConfiguration` (unknown options and
  malformed values raise `ConfigurationException` I18N_9160/9161 instead of a `TypeError`).
- `Formatter`/`Translator` accept `array<array-key, mixed>` parameters (positional `{0}`).
- `SimpleFormatter` substitutes whole tokens in a single pass; `:name` needs an identifier key.
- `MessageCatalogImpl` is `final readonly`; non-scalar leaves raise `LoaderException` I18N_9115.
- `CookieDetector` optionally validates against the supported locales.
- Removed the unused `LoaderFormat` enum (its `Yaml` case had no loader) and I18N_9112.

### Fixed — found by running PHP 8.4.23, PHPUnit, PHPStan max and ICU 77.1

- `EventDispatcherBridge` did not compile (`fn (): void =>` is a fatal error).
- Numeric catalog keys (`"404"`) were renumbered by `array_merge()` (translation lost) and
  `merge()` threw a `TypeError` for them.
- `SimpleFormatter`: `:name` replaced inside `:names`; values expanded later placeholders
  (`"{code}"` pulled another parameter); positional keys rewrote `10:00`.
- Plural rules diverged from CLDR in 9 languages (he, ro, da, ar, fr, es, it, pt, ca);
  `pt-PT` had no rule. Rewritten on TR35 operands; 0 mismatches vs ICU on 11,911 pairs.
- `CldrMessageFormatter`: `offset:` rendered an empty string; `#` leaked into nested plurals
  and selects; ICU apostrophe quoting was ignored. Rewritten on ICU's grammar (44/45 parity).
- XLIFF 2.x units kept only their first segment; inline markup dropped its text.
- `JsonLoader` accepted a list root; a UTF-8 BOM failed to parse.
- `HeaderDetector` ignored PSR-7 header lists and non-canonical header-name casing.
- RTL detection marked Hausa and Kurmanji Kurdish as RTL and missed ckb/ug/ks/…; a script
  subtag now decides (`pa-Arab` RTL, `ks-Deva` LTR).
- `CatalogLoaded` was never dispatched; `MessageResolver` now fires it on each loader read.
- The `withDomain()` integration test never exercised a second domain.

### Added

- `ValueObject\PluralOperands`; plural rules for bg, hr, sr, bs, no, hi and `pt-PT`.
- ICU parity suites for plural rules and the formatter; `MessageResolverTest`, configuration,
  provider, bridge, chain-formatter and exception-factory tests (326 tests in total).
- Tooling: PHPStan 2 (level max, src + tests), Psalm 6, PHP-CS-Fixer (PER-CS 2.0),
  `phpunit.xml.dist`, `#[\Override]` on contract implementations, `LICENSE`, `.gitattributes`.
- `docs/quality/QD-V40-COMPLIANCE.md` (measured; replaced by QD-V433 in the conformance pass) and `docs/README.md`.

### Added (Deep Review — Pure-PHP Plural Delivery)

- **`CldrMessageFormatter`** — pure-PHP ICU plural/select formatter backed by
  `CldrPluralEngine`. Closes the gap where `CldrPluralEngine` existed but was **never
  wired into the translation path**: without ext-intl, ICU plural templates previously
  threw `unknownFormatter` (or were not pluralised), contradicting ADR-I18N-004's claim
  that "transChoice() works identically with or without ext-intl". `ChainFormatter::create()`
  now inserts `CldrMessageFormatter` when ext-intl is absent (IcuFormatter when present),
  with `SimpleFormatter` as the final fallback. Handles `{var,plural,…}`, `{var,select,…}`,
  explicit `=N` selectors, the `#` token, and nested `{name}` placeholders via a brace-aware
  recursive parser. Comprehensive test suite added.
- `PluralCategory::cldrKeyword()` — maps a category to its CLDR selector keyword.

### Fixed (Deep Review — CLDR Correctness & Bugs)

- **CLDR fraction handling (operand `v != 0`)**: cardinal rules now categorise fractional
  counts per CLDR instead of discarding the fraction via `(int)`. East Slavic (ru/uk/be) and
  Polish → other; Czech/Slovak → many; Romanian and Slovenian → few. Added a shared
  `CldrPluralEngine::hasVisibleFraction()` helper; English already matched (exact `1`).
  Verified against the CLDR charts for both integer and fractional inputs.
- **`HeaderDetector` subtag pruning**: detection compared the negotiated locale by *exact
  tag* against the client preference list, so a pruned match (client `pt-BR`, app supports
  `pt` → negotiate returns `pt`) was wrongly rejected because `pt` was not literally in
  `[pt-BR]`. Now compares by **language subtag**, which pruning preserves, while still
  treating a pure default fallback as "no opinion" so the detector chain continues.
- **`CacheBridge` serialization**: `unserialize(..., allowed_classes: [MessageCatalogImpl])`
  omitted the nested `Locale` and `CatalogStats`, so a cached catalog deserialised them as
  `__PHP_Incomplete_Class` and fataled on `$catalog->locale()`. Both nested value objects
  (confirmed scalar-only) are now whitelisted. The mixed PSR-16 return is narrowed with
  `is_string()` before `unserialize`. Round-trip + throwing-backend tests added.
- **`composer.json`**: moved `psr/event-dispatcher` (`^1.0`) into `require` —
  `EventDispatcherBridge` hard-imports `Psr\EventDispatcher\EventDispatcherInterface`, so it
  could not load when only `psr/simple-cache` was required (now consistent across bridges).

### Fixed (Deep Review — Static Verification Pass)

**P0 — Critical (would not compile / would fail at runtime)**
- Event classes (`CatalogLoaded`, `FallbackTriggered`, `LocaleChanged`, `TranslationMissing`):
  reverted property-level `readonly` keyword inside `final readonly class`. PHP 8.2+ raises a
  fatal compile error ("readonly modifier not allowed on readonly class properties") when a
  property redeclares `readonly` within a `readonly` class. Properties are now readonly-by-class;
  `$occurredAt` is initialized once in the constructor body (valid).
- `XliffLoader::parseXliff1()`: real CAT-tool XLIFF 1.2 files declare
  `xmlns="urn:oasis:names:tc:xliff:document:1.2"`; SimpleXML child access (`$xml->file`) returns
  empty under a default namespace, so namespaced 1.2 files silently produced empty catalogs.
  Now namespace-aware via XPath registration (mirrors the 2.0 path). Test added.

**P1 — Robustness / Static-analysis**
- `GetTextLoader::parsePo()`: replaced a `match(true)` containing an inline IIFE returning
  `void|string|null` (fragile under PHPStan, against "explicit over implicit") with a plain
  `if/elseif` chain; concatenations are null-safe (`($x ?? '') . …`) for PHPStan level 9.
- `GetTextLoader::parsePo()`: removed unused `$resource` parameter (private method, no contract).
- `CldrPluralEngine` Portuguese rule: removed dead clause `(int)$n === (int)abs($n)` (always true
  when `$n >= 0`); rule is now `$n >= 0 && $n < 2 → One`.
- `LocaleNegotiatorImpl::parseHeader()`: added `list<array{locale: Locale, q: float}>` shape
  annotation to `$entries`, removing the need for a `usort` PHPStan ignore in `phpstan.neon`.
- `ArfaConformanceTest::oneClassPerFile()`: anchored the declaration regex to line starts
  (`/^\s*(?:abstract|final|readonly\s+)*(class|interface|enum|trait)\s+\w+/m`) so docblock
  mentions of "class"/"interface" (in `Translatable`, `TranslationDomain`, `Translator`,
  `TextDirection`) no longer trigger false positives. All 13 conformance checks verified sound.
- Renamed misleading `LocaleManagerTest::testWithLocaleDegradesToLanguageOnly` →
  `testWithLocaleThrowsWhenNeitherRegionNorLanguageSupported` (it asserts a throw).

### Fixed (Code Quality Review — Competitive Analysis vs. Symfony 7.x, Laravel 11.x, ICU/CLDR 44)

**P0 — Critical Bugs**
- `Locale::canonicalise()` — 2-letter region codes were lowercased ("pt-br") instead of RFC 5646 uppercase ("pt-BR"). Caused silent catalog key mismatches. Root cause: `ctype_alpha` condition matched 2-letter regions before the else branch could uppercase them. `parseTag()` also aligned.
- `MessageResolver::applyFallbackMode()` — dispatched `TranslationMissing` unconditionally for ALL `FallbackMode` cases. Now only dispatches for `ReturnKeyAndDispatchEvent` and `ThrowException` (Symfony parity: event only when listeners exist).
- `CldrPluralEngine` Spanish rule — used French rule (n∈{0,1}→one). Corrected to CLDR: only n=1→one. Validated against ICU 74 `PluralRules::forLocale("es")`.
- `CldrPluralEngine` Turkish rule — was mapped to "no plural" (Other only). CLDR Turkish has one/other (n=1→one). Validated against CLDR 44.
- `LoaderException::unsupportedFormat` — message claimed `.mo` was supported; `.mo` binary parsing is not implemented. Removed from message.
- Error code collision — `InvalidTranslationKeyException` used codes 9140–9142 (Fallback range). Relocated to 9133–9135 (Catalog range). Error code allocation table updated.

**P1 — Semantic / Quality**
- `GetTextLoader` .po parser — multi-line `msgid`, `msgid_plural`, and `msgstr[n]` continuation strings now handled (parity with nikic/gettext and Symfony `PoFileLoader`).
- `XliffLoader` XLIFF 2.0 — added XML namespace registration for `urn:oasis:names:tc:xliff:document:2.0` (OASIS XLIFF TC standard; parity with Symfony `XliffFileLoader`).
- `CldrPluralEngine` Czech/Slovak — corrected comment from "one/few/many/other" to "one/few/other" (CLDR has no "many" for cs/sk integer operands).
- `CldrPluralEngine` Slovenian — added `v != 0` → Few approximation for float inputs.
- `MessageCatalogImpl::merge()` — replaced `clone`+mutation with constructor call for ARFA 1.3 P1 purity.
- `FallbackMode::UseFallbackLocale` — documented that fallback chain is always traversed by MessageResolver regardless of mode; this mode's terminal behavior is identical to `ReturnKey`.
- Section markers normalized to 72 characters across all 54 source files.
- ADR-I18N-004 plural table corrected: Spanish moved from `n∈{0,1}→one` to `n=1→one`; Turkish added.

### Added
- `config/i18n.php` — default configuration template for ConfiguratorBridge
- `docs/COMPETITIVE-ANALYSIS.md` — gap analysis vs. Symfony 7.x, Laravel 11.x, PHP-Intl, nikic/gettext
- `docs/adr/ADR-I18N-005-arfa-conformance.md` — ARFA 1.3 Level 1 conformance, error code range allocation
- `docs/adr/ADR-I18N-006-fallback-event-policy.md` — FallbackMode event dispatch conditional policy
- `docs/spec/SPEC-I18N-003-detection-chain.md` — locale detection chain protocol-agnostic specification
- `tests/Conformance/ArfaConformanceTest.php` — 13 structural checks: readonly VOs, no HTTP in Core, strict_types, error codes in range, no backed enums, one class per file, composer.json arfa level
- `phpstan.neon` — PHPStan level 9 configuration
- `composer.json extra.arfa.level = 1, extra.arfa.version = "1.3"` — ARFA 1.3 conformance declaration
- Event classes (`CatalogLoaded`, `FallbackTriggered`, `LocaleChanged`, `TranslationMissing`) promoted to `final readonly class` per the type taxonomy of KaririCode Specification V4.0
- ARFA 1.3 compliance sections appended to all 4 existing ADRs and 2 existing SPECs
- Tests: `XliffLoaderTest` (8 cases incl. XLIFF 2.0 namespace), `FallbackChainTest` (8 cases), `LocaleManagerTest` (10 cases), `TranslationKeyTest` (9 cases), `InMemoryCatalogCacheTest` (7 cases), Spanish/Turkish/French plural tests, multi-line .po continuation tests

---

## [4.0.0] — 2026-03-07

### Architecture

Complete rewrite. KaririCode\I18n V4.0 supersedes V3.1 ARFA 1.2.

ARFA 1.3 / KaririCode Specification V4.0 compliance claimed.

### Added

**ValueObject**
- `Locale` — RFC 5646 / BCP-47 readonly value object; POSIX normalisation, RTL detection, fallback chain decomposition
- `TranslationKey` — dot-notation key with depth/length validation and cache-safe string
- `CatalogStats` — load time, key count, empty-value ratio, memory size, cache-hit flag
- `CoverageReport` — coverage gap analysis with `coveragePercent()`, `passes()`, `hasGaps()`, `summary()`

**Contract**
- `Translator` — core interface: `trans()`, `transChoice()`, `has()`, `withLocale()`, `withDomain()`
- `MessageCatalog` — immutable catalog snapshot with `merge()` overlay semantics
- `Loader` — `load()` + `supports()` for pluggable format backends
- `Formatter` — `format()` + `supports()` for ICU/simple routing
- `LocaleDetector` — `detect(array $context): ?Locale` + priority ordering
- `PluralRule` — CLDR `categorize()` per locale
- `FallbackStrategy` — `fallbacksFor(Locale): list<Locale>`
- `CatalogCache` — two-level cache with `warm()` for bulk pre-loading
- `CoverageAnalyzer` — `analyze()` + `analyzeAll()` gap reporting
- `LocaleNegotiator` — RFC 4647 `negotiate()` + `parseHeader()`

**Enum**
- `PluralCategory` — `Zero | One | Two | Few | Many | Other` (CLDR 44)
- `TextDirection` — `Ltr | Rtl` with `htmlAttribute()` and `cssClass()`
- `FallbackMode` — `ReturnKey | UseFallbackLocale | ReturnEmpty | ThrowException | ReturnKeyAndDispatchEvent`
- `LoaderFormat` — `Php | Json | Yaml | Xliff | Gettext | Array` with `fromExtension()` and `extension()`

**Core**
- `MessageCatalogImpl` — flat-indexed immutable catalog; nested arrays auto-flattened at construction (O(1) lookup)
- `LocaleManager` — supported-locale registry with `withLocale()` returning new instance (P1)
- `MessageResolver` — two-level cache + fallback chain + FallbackMode + PSR-14 event dispatch
- `FallbackChain` — region→language→application-default with custom chain override
- `TranslationManager` — primary `Translator` implementation; immutable per-request via `withLocale()`/`withDomain()`
- `LocaleNegotiatorImpl` — RFC 4647 §3.4 Lookup with progressive subtag pruning
- `CoverageAnalyzerImpl` — missing/extra/empty-value key analysis against reference locale

**Loader**
- `PhpLoader` — PHP array files via `include` (OPcache-friendly)
- `JsonLoader` — flat and nested JSON objects
- `XliffLoader` — XLIFF 1.2 and 2.0 (ISO 21720 / OASIS XLIFF TC); requires ext-simplexml
- `GetTextLoader` — pure PHP .po parser; plural forms stored as `key[n]` variants; no ext-gettext
- `ArrayLoader` — in-memory array; language-only fallback for region variants
- `ChainLoader` — probes loaders by extension; `ChainLoader::withDefaults()` factory

**Formatter**
- `SimpleFormatter` — `{name}` and `:name` placeholder substitution; zero dependencies
- `IcuFormatter` — full ICU MessageFormat 1.0 via ext-intl (plural/select/number/date/spellout)
- `ChainFormatter` — auto-routes to first `supports()` match; `ChainFormatter::create()` with ext-intl detection

**Plural**
- `CldrPluralEngine` — pure PHP CLDR plural rules for 35+ languages; O(1) dispatch table; covers 99% of global web traffic

**Detector**
- `DetectorChain` — priority-ordered chain; stable sort preserves registration order for equal priorities
- `UrlDetector` — path prefix `/pt-BR/` and query string `?lang=pt-BR` (priority 10)
- `HeaderDetector` — RFC 4647 Accept-Language negotiation (priority 30)
- `CookieDetector` — configurable cookie name (priority 40)
- `DefaultDetector` — unconditional application default (priority 90)

**Cache**
- `NullCatalogCache` — no-op; for development and tests
- `InMemoryCatalogCache` — process-scoped array; `count()` and `clear()` for tests

**Attribute**
- `Translatable` — marks a property/parameter as translatable (ClassDiscovery bridge)
- `TranslationDomain` — binds a class to a domain for DI auto-wiring

**Event**
- `TranslationMissing` — key absent from all fallback levels
- `FallbackTriggered` — key resolved via fallback locale (indicates primary gap)
- `LocaleChanged` — active locale changed
- `CatalogLoaded` — catalog loaded from disk with CatalogStats

**Integration**
- `ConfiguratorBridge` — builds full `TranslationManager` from config array (kariricode/configurator compatible)
- `CacheBridge` — PSR-16 `CacheInterface` adapter for `CatalogCache` (kariricode/cache compatible)
- `EventDispatcherBridge` — PSR-14 `EventDispatcherInterface` adapter

**Exception** (error range I18N_9100–I18N_9199)
- `I18nException` — root (9100 block allocation header)
- `InvalidLocaleException` — malformed BCP-47 tag, unsupported locale (9100–9102)
- `LoaderException` — file not found, parse error, unsupported format, no loader found (9110–9114)
- `FormatterException` — ICU pattern error, missing parameter, ext-intl required (9120–9123)
- `TranslationNotFoundException` — key missing, key missing after fallback, catalog not loaded (9130–9132)
- `InvalidTranslationKeyException` — empty, too long, too deep (9133–9135)

**Provider**
- `I18nServiceProvider` — full-graph wiring; `create(array $config)` + `forTesting(Locale)` factory

**Documentation**
- 4 ADRs: Locale VO, flat catalog, cache strategy, plural engine
- 2 SPECs: coverage auditor, loader formats
- README: 13 sections (installation, quick start, loaders, formatters, plural, detection, coverage, integration, ADR index)

### Tests
- 11 test files (9 unit + 2 integration); ~160 assertions
- Coverage: Locale, MessageCatalogImpl, LocaleNegotiatorImpl, CldrPluralEngine, SimpleFormatter, PhpLoader, JsonLoader, ArrayLoader, GetTextLoader, CoverageAnalyzerImpl, DetectorChain, E2E pipeline

### Removed

All V3.1 ARFA 1.2 code (CQRS / database-connection scope — was misaligned with I18n responsibility).
