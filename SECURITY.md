# Security Policy — kariricode/i18n

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0, target
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification V4.11.0 §20–§24 and §32.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Supported Versions

| Version | Status |
|---|---|
| 6.x | Supported |
| < 6.0 | Not supported |

## Threat Model

The translator runs in the application's process. Two kinds of input
reach it. Locale signals come from requests — the URL, the query string,
Accept-Language, a cookie — and are hostile until validated. Catalogs,
message patterns and the configuration ship with the application and are
trusted as code is; a cache backend sits in between.

```
request ──► detectors (URL, header, cookie) ──► Locale::of() ──► LocaleContext
                                                                     │
catalog files ──► loaders ──► MessageCatalog ◄──► CacheBridge ◄──► PSR-16 backend
                                     │
key + parameters ──► MessageResolver ──► formatter ──► text (not escaped for any sink)
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| Malformed or hostile locale tags from requests | `Locale::of()` accepts only `language[-subtag]*` (2–8 letters, then 1–8 alphanumerics), anchored with `\z`; detectors return a locale only when it is supported, else "no opinion"; a cookie may also name a variant of a supported language, such as `en-GB` for `en`, which reads the catalog of that language; a rejected tag is kept in `InvalidLocaleException::$tag` and never echoed into a message (E-047) | Any well-formed tag passes `CookieDetector` when it is built without a supported set | V2.2 Input Validation |
| Memory filled by the variants of a language | A variant without files of its own, such as `en-GB` when only `en` has some, reads the catalog of its language, so a domain has one catalog in memory and in the cache for all the variants | With ext-intl, ICU keeps some hundred bytes of process memory, which `memory_limit` does not count, for each different tag that formats a plural, a number or a date. In a long-running worker, map the locale to a supported one with `LocaleNegotiator::negotiate()`, or restart the worker after a number of requests | V15.2 Security Architecture and Dependencies |
| Poisoned catalog cache | `CacheBridge` stores plain arrays and rebuilds them through `MessageCatalog`, which validates every message; an entry of another format, generation, locale or domain is a miss; nothing is unserialized (Spec V4.11.0 §23.4) | Whoever writes the backend can still put wrong text into a catalog; the backend's own serialization is outside this package | V1.5 Safe Deserialization |
| Code execution through catalog files | Only the configured paths are read; a path in a format no loader supports fails at bootstrap (I18N_9114) | `PhpLoader` includes, and so runs, the file: PHP catalogs must be files the deployment controls, never uploads | V5 File Handling, V15.3 Defensive Coding |
| XML attacks on XLIFF catalogs | `simplexml_load_file()` without `LIBXML_NOENT` or `LIBXML_DTDLOAD`, so external entities are not resolved; a file with a document type declaration is refused (I18N_9111) before any of its texts is read, so its entities cannot fill the memory; libxml errors are collected, not printed | libxml reads the declaration before the loader refuses it: keep libxml up to date | V1.5 Safe Deserialization |
| Parameter injection into messages | `SimpleFormatter` substitutes whole tokens in one pass, so a value such as `{code}` is never expanded again; the ICU parser never evaluates code | The output is not escaped for HTML, SQL or shells: escape it where it is written | V1.2 Injection Prevention, V3 Web Frontend Security |
| Costly or malformed messages in catalogs that others edit | Without ext-intl, a message with more than 20 `plural` or `select` arguments inside one another is refused (I18N_9120), because each level is read again for the one above it; a malformed pattern is refused with the same code | The loaders do not parse the messages, so the refusal comes when a message is formatted. The length of a message has no limit | V15.2 Security Architecture and Dependencies |
| Reflected content through missing keys | `FallbackMode::ReturnKey` returns the key as text | A key built from request data comes back when it is missing. With parameters it is formatted first: it can print any of them, and one with ICU syntax can throw. Never translate user input as a key, and escape the result | V3 Web Frontend Security |
| Misconfiguration surfacing at run time | `I18nConfiguration` rejects unknown options and malformed values at bootstrap (I18N_9160, 9161); catalog paths are checked against the loaders | Listener callables are checked with `is_callable()` only; their signatures fail when an event reaches them | V13 Configuration |
| Information disclosure through errors | Messages carry an `[I18N_91xx]` code and name options, catalog paths, keys, domains and valid locale tags through `quote()` (control characters escaped, cut at 128 characters), never an ICU pattern, a rejected tag or another configuration value | `getPrevious()` keeps the JSON or ICU error that caused a parse failure | V16.5 Error Handling |

## ASVS 5.0 requirement map

The target is level 2 (`extra.kariricode.asvs`). ASVS verifies applications, so each
row names what the package does toward a requirement and what stays with the
application; the threat model above gives the reasoning. Requirement texts:
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0).

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.1.2 output encoding at the sink | 2 | returns translated text unescaped, so it is encoded once, where it is written; a missing key comes back as text too (`FallbackMode::ReturnKey`) | escape the text for its sink (the template engine does so for HTML); never use request data as a key | [threat model](#threat-model) |
| V1.3.10 format strings | 2 | `SimpleFormatter` substitutes whole tokens in one pass, so a value such as `{code}` is never expanded again; ICU patterns are parsed, never evaluated, and a malformed one fails with its reason | — | `SimpleFormatterTest::replacedValuesAreNeverExpandedAgain`, `IcuMessageRendererTest::malformedPatternsAreRejectedWithTheReason` |
| V1.5.1 XML parsers | 1 | `XliffLoader` parses without `LIBXML_NOENT` or `LIBXML_DTDLOAD`, so external entities stay unresolved; refuses a file with a document type declaration, and with it every entity of the file; libxml errors are collected, not printed | keep libxml up to date | `XliffLoaderTest::throwsOnMalformedXml`, `aFileWithADocumentTypeDeclarationIsRefused`, `aFileWhoseEntitiesGrowIsRefused` |
| V1.5.2 safe deserialization | 2 | `CacheBridge` stores plain arrays and rebuilds them through `MessageCatalog`, which validates every message; an entry of another format, generation, locale or domain is a miss; nothing is unserialized | point the cache at a backend untrusted parties cannot write | `CacheBridgeTest::theBackendHoldsAPlainArray`, `anEntryThatIsNotAValidCatalogIsAMiss` |
| V2.2.1 input validation | 1 | `Locale::of()` accepts only `language[-subtag]*`, anchored with `\z`; detectors return a locale only when it is supported, or when a cookie names a variant of a supported language | build `CookieDetector` with the supported locales | `LocaleTest::malformedTagThrows`, `SignalDetectorsTest` |
| V15.1.2 SBOM | 2 | `composer.lock` committed; `composer sbom` writes CycloneDX 1.5; `composer security` audits both locks (see Supply Chain) | keep the application's own inventory | CI, `composer sbom` |
| V15.2.2 availability | 2 | the variants of a language share the one catalog of its files, in memory and in the cache; without ext-intl, a message has at most 20 `plural` or `select` arguments inside one another | map variants to supported locales, or restart long-running workers after a number of requests; limit the size of catalogs that others edit ([threat model](#threat-model)) | `MessageResolverTest::theRegionsOfALanguageShareTheCatalogOfItsFiles`, `I18nServiceProviderTest::theRegionsOfASupportedLanguageKeepOneCatalog`, `IcuMessageRendererTest::aPatternWithMoreThanTwentyNestedArgumentsIsRefused` |
| V16.4.1 log injection | 2 | messages name options, paths, keys, domains and valid locale tags through `quote()`, which escapes control characters and cuts at 128 characters | — | `ExceptionTest::longIdentifiersAreTruncatedInTheMessage` |
| V16.5.1 generic error messages | 2 | a rejected tag stays in `InvalidLocaleException::$tag`, never in the message; of the configuration, a message holds option names, catalog paths, domains and locale tags, never another value | answer clients without exception messages | `ExceptionTest::theRejectedTagIsDataNotPartOfTheMessage` |
| V16.5.3 fail securely | 2 | unknown options, malformed values and catalogs in a format no loader reads fail at bootstrap, not on a request | keep PHP catalogs, which are executed, inside the deployment | `I18nConfigurationTest::unknownOptionIsRejected`, `malformedOptionIsRejected`, `I18nServiceProviderTest::aCatalogInAnUnsupportedFormatFailsAtBootstrap` |

The refusals of these controls are the test group `fail-closed`:
`kcode test --group=fail-closed`, which `composer security` runs last.

No secrets are committed: `kcode secret:scan` and its self-test run in CI.

## Supply Chain

- Runtime dependencies are interfaces and exception bases only:
  `psr/event-dispatcher`, `psr/simple-cache`, `psr/http-message`,
  `psr/http-server-handler`, `psr/http-server-middleware`, `kariricode/contract` and
  `kariricode/exception`, which builds on the contract alone. ext-intl is a
  suggestion for `IcuFormatter`; ext-simplexml and ext-dom are suggestions for
  `XliffLoader`.
- `composer.lock` is committed, resolved from Packagist with a clean
  Composer home, with no path repository.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, and scans the tree for secrets.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build
  artifact.
- The toolchain is pinned in `devkit.php`; CI installs kcode with a verified
  checksum, pins every action by its full commit SHA and runs the
  dependency review on pull requests.
- Release tags are created by the maintainer (Spec V4.11.0 §32).

## Hardening checklist for applications

- Keep PHP catalogs inside the deployment; use JSON, XLIFF or gettext for
  catalogs that others edit or upload. Limit the size of these, and format their
  messages before you publish them: each one is a pattern, and a malformed one
  throws when it is formatted.
- Build `CookieDetector` with the supported locales.
- Mark a page whose language came from a cookie `Cache-Control: private`, or add
  `Cookie` to its `Vary`: `LocaleMiddleware` names only `Accept-Language`.
- Escape translated text for the sink that receives it.
- Never use request data as a translation key.
- Point `CacheBridge` at a backend that untrusted parties cannot write.

## References

- OWASP ASVS 5.0: https://owasp.org/www-project-application-security-verification-standard/
- RFC 5646, Tags for Identifying Languages: https://www.rfc-editor.org/rfc/rfc5646
- OWASP XML External Entity Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/XML_External_Entity_Prevention_Cheat_Sheet.html
