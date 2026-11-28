# KaririCode\I18n

[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B-blue)](https://php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](https://opensource.org/licenses/MIT)
[![ARFA 1.3](https://img.shields.io/badge/ARFA-1.3-purple)](https://github.com/KaririCode-Framework/arfa-specification)

Enterprise-grade internationalization for PHP 8.4+.

ICU MessageFormat · Pure PHP CLDR Plural Rules · RFC 5646 Locale · XLIFF 2.0 · GNU Gettext · RTL Detection · Coverage Auditor · Interface-only Dependencies.

**ARFA 1.3:** Level 1 (structural) — P1 immutable locales, catalogs and
translators, P4 detection over a plain context bag, P5 events, statistics
and coverage reports. **KaririCode Spec:** V4.3.3, measured by the gates in
[§14](#14-testing-and-quality-gates).

---

## Table of Contents

1. [Features](#1-features)
2. [Installation](#2-installation)
3. [Quick Start](#3-quick-start)
4. [Locale Value Object](#4-locale-value-object)
5. [Translation Loaders](#5-translation-loaders)
6. [Formatters](#6-formatters)
7. [Plural Rules](#7-plural-rules)
8. [Locale Detection](#8-locale-detection)
9. [Fallback Chain](#9-fallback-chain)
10. [Coverage Auditor](#10-coverage-auditor)
11. [Ecosystem Integration](#11-ecosystem-integration)
12. [ARFA 1.3 Compliance](#12-arfa-13-compliance)
13. [Error Codes](#13-error-codes)
14. [Testing and Quality Gates](#14-testing-and-quality-gates)
15. [Architecture Decisions](#15-architecture-decisions)

---

## 1. Features

- **RFC 5646 / BCP-47 Locale** — canonical value object; POSIX normalisation; RTL auto-detection for Arabic, Hebrew, Farsi, Urdu and more
- **ICU MessageFormat** — `{count, plural, one {# item} other {# items}}`; the **plural/select** sub-grammar works with *or without* ext-intl (pure-PHP `CldrMessageFormatter`). With ext-intl, the full grammar (selectordinal/number/date/spellout) is available
- **Pure PHP CLDR Plural Engine** — 43 CLDR 47 locale rules (incl. `pt-PT`), zero ext-intl; a parity suite compares them with ext-intl (0 mismatches on 11,911 (locale, number) pairs with ICU 77.1 in the review)
- **Five loader formats** — PHP array (OPcache), JSON, XLIFF 1.2/2.0, GNU Gettext (.po), in-memory array
- **RFC 4647 locale negotiation** — Accept-Language header parsing with progressive subtag pruning
- **Priority-ordered detection chain** — URL → Accept-Language → Cookie → default
- **Fallback chain** — region → language → application default, with custom chain overrides
- **Coverage auditor** — missing/extra/empty-value gap analysis; CI-friendly `passes($threshold)`
- **PSR-16 cache adapter** — `CacheBridge` for Redis/APCu via kariricode/cache
- **PSR-14 event dispatch** — `TranslationMissing`, `FallbackTriggered`, `CatalogLoaded`
- **Interface-only dependencies** — `psr/simple-cache`, `psr/event-dispatcher`, `kariricode/contract` and `kariricode/exception` (the exception bases); ext-intl and a concrete event dispatcher are optional

---

## 2. Installation

```bash
composer require kariricode/i18n
```

| Requirement | Needed by |
|---|---|
| PHP >= 8.4 | everything |
| `kariricode/contract` ^2.11, `kariricode/exception` ^2.0.2 | the exception families and `I18nCode` |
| `psr/event-dispatcher` ^1.0 | `EventDispatcherBridge` |
| `psr/simple-cache` ^3.0 | `CacheBridge` |
| ext-intl (optional) | `IcuFormatter`: selectordinal, number, date and spellout |
| ext-simplexml (bundled) | `XliffLoader` |

For full ICU MessageFormat support:

```bash
# Enable ext-intl in php.ini
extension=intl
```

---

## 3. Quick Start

```php
use KaririCode\I18n\Provider\I18nServiceProvider;
use KaririCode\I18n\ValueObject\Locale;

$provider = I18nServiceProvider::create([
    'default_locale'    => 'en',
    'supported_locales' => ['en', 'pt-BR', 'es', 'fr'],
    'translation_paths' => [
        'en'    => ['messages' => __DIR__ . '/lang/en/messages.php'],
        'pt-BR' => ['messages' => __DIR__ . '/lang/pt-BR/messages.php'],
    ],
]);

$translator = $provider->translator();

// Basic translation
echo $translator->trans('app.welcome', ['name' => 'Alice']);
// → "Welcome, Alice!"

// Locale switch (returns new instance — ARFA 1.3 P1)
$ptTranslator = $translator->withLocale(Locale::of('pt-BR'));
echo $ptTranslator->trans('app.welcome', ['name' => 'Alice']);
// → "Bem-vindo, Alice!"

// Plural
echo $translator->transChoice('app.items', 3);
// → "You have 3 items."

// Domain-scoped translator
$validatorTranslator = $translator->withDomain('validators');
echo $validatorTranslator->trans('required', ['field' => 'email']);
// → "email is required."
```

---

## 4. Locale Value Object

```php
use KaririCode\I18n\ValueObject\Locale;

$locale = Locale::of('pt-BR');     // BCP-47
$locale = Locale::of('pt_BR');     // POSIX → normalised to "pt-BR"
$locale = Locale::of('zh-Hant-TW'); // language + script + region

$locale->tag;           // "pt-BR"
$locale->language;      // "pt"
$locale->region;        // "BR"
$locale->script;        // null (or "Hant" for zh-Hant-TW)
$locale->toPosix();       // "pt_BR"
$locale->isRtl();         // false
$locale->languageOnly();  // Locale("pt")
$locale->textDirection()->htmlAttribute(); // "ltr" | "rtl"

// RTL locales: ar, he, fa, ur, ps, yi, dv, ha, ku, sd
Locale::of('ar')->isRtl(); // true
```

---

## 5. Translation Loaders

### PHP Array (recommended — OPcache friendly)

```php
// lang/en/messages.php
return [
    'app'    => ['welcome' => 'Welcome, {name}!'],
    'errors' => ['required' => '{field} is required.'],
];
```

### JSON

```json
{
  "app": { "welcome": "Welcome, {name}!" },
  "errors": { "required": "{field} is required." }
}
```

### XLIFF 2.0 (professional translation workflow)

```xml
<xliff version="2.0" srcLang="en" trgLang="pt-BR">
  <file id="messages">
    <unit id="app.welcome">
      <segment>
        <source>Welcome, {name}!</source>
        <target>Bem-vindo, {name}!</target>
      </segment>
    </unit>
  </file>
</xliff>
```

### GNU Gettext .po

```po
msgid "hello"
msgstr "Olá"

msgid "%d item"
msgid_plural "%d items"
msgstr[0] "%d item"
msgstr[1] "%d itens"
```

### Custom loader

```php
use KaririCode\I18n\Loader\ChainLoader;
use KaririCode\I18n\Loader\PhpLoader;

$loader = (new ChainLoader())
    ->add(new MyDatabaseLoader($pdo))    // probed first
    ->add(new PhpLoader());

// withDefaults() registers the XLIFF, JSON, PHP and gettext loaders; a path
// none of them supports fails with LoaderException (I18N_9114) — at
// bootstrap, when it is registered with MessageResolver::addPath().
```

---

## 6. Formatters

### Simple `{placeholder}` (zero dependencies)

```php
// Template: "Hello, {name}! You have {count} messages."
$translator->trans('greeting', ['name' => 'Alice', 'count' => 5]);
// → "Hello, Alice! You have 5 messages."
```

### ICU plural & select (no ext-intl required)

The plural/select sub-grammar is handled in pure PHP by `CldrMessageFormatter`, so these
work whether or not ext-intl is installed. With ext-intl, `IcuFormatter` additionally
supports `selectordinal`, `number`, `date`, and `spellout` skeletons.

```php
// Template: "{count, plural, one {# message} other {# messages}}"
$translator->transChoice('inbox', 1);  // → "1 message"
$translator->transChoice('inbox', 5);  // → "5 messages"

// Select:
// "{gender, select, male {He replied} female {She replied} other {They replied}}"
$translator->trans('reply', ['gender' => 'female']);
// → "She replied"
```

---

## 7. Plural Rules

```php
use KaririCode\I18n\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;

$engine = new CldrPluralEngine();

$engine->categorize(1, Locale::of('en'));   // PluralCategory::One
$engine->categorize(2, Locale::of('en'));   // PluralCategory::Other
$engine->categorize(1, Locale::of('ru'));   // PluralCategory::One
$engine->categorize(5, Locale::of('ru'));   // PluralCategory::Many
$engine->categorize(0, Locale::of('ar'));   // PluralCategory::Zero
$engine->categorize(5, Locale::of('ar'));   // PluralCategory::Few
```

---

## 8. Locale Detection

```php
use KaririCode\I18n\Detector\DetectorChain;
use KaririCode\I18n\Detector\{UrlDetector, HeaderDetector, CookieDetector, DefaultDetector};
use KaririCode\I18n\Core\LocaleNegotiatorImpl;

$negotiator = new LocaleNegotiatorImpl(Locale::of('en'));
$supported  = [Locale::of('en'), Locale::of('pt-BR'), Locale::of('fr')];

$chain = (new DetectorChain())
    ->add(new UrlDetector(['en', 'pt-BR', 'fr']))          // priority 10
    ->add(new HeaderDetector($negotiator, $supported))     // priority 30
    ->add(new CookieDetector('locale', $supported))        // priority 40
    ->add(new DefaultDetector(Locale::of('en')));          // priority 90

// PSR-7 / Minimal API context bag
$context = [
    'path'            => '/pt-BR/dashboard',
    'accept_language' => 'pt-BR,pt;q=0.9',
    'cookies'         => ['locale' => 'en'],
];

$locale = $chain->detect($context); // → Locale("pt-BR") — URL wins
```

---

## 9. Fallback Chain

```php
use KaririCode\I18n\Core\FallbackChain;

$fallback = new FallbackChain(Locale::of('en'));

// Default chain for "pt-BR":
// 1. pt   (language-only strip)
// 2. en   (application default)
$fallback->fallbacksFor(Locale::of('pt-BR'));

// Custom chain for Norwegian Bokmål:
$fallback->addCustomChain('nb', [Locale::of('no'), Locale::of('da'), Locale::of('en')]);
```

---

## 10. Coverage Auditor

```php
// The provider's analyzer loads the catalogs it compares
$analyzer = $provider->coverageAnalyzer();

$report = $analyzer->analyze(Locale::of('pt-BR'), Locale::of('en'), 'messages');

echo $report->summary();
// [pt-BR/en] messages: 94.50% coverage — 11 missing, 3 empty, 0 extra

if (!$report->passes(95.0)) {
    echo "Missing keys:\n";
    foreach ($report->missingKeys as $key) {
        echo "  - {$key}\n";
    }
}

// Audit all locales at once
$reports = $analyzer->analyzeAll(Locale::of('en'), 'messages');
```

---

## 11. Ecosystem Integration

### PSR-16 Cache (kariricode/cache)

```php
use KaririCode\I18n\Integration\CacheBridge;

$cache = new CacheBridge($psrCache, defaultTtl: 3600);
$provider = I18nServiceProvider::create($config, $cache);

// Catalogs are stored as plain arrays and validated again on read; nothing
// is unserialized. Entries that do not match are misses (ADR-I18N-003).
```

### PSR-14 Event Dispatcher (kariricode/event-dispatcher)

```php
use KaririCode\I18n\Integration\EventDispatcherBridge;

$bridge = new EventDispatcherBridge($psr14Dispatcher);
$provider = I18nServiceProvider::create([...$config, 'event_listeners' => $bridge->listeners()]);
```

### KaririCode\Configurator

```php
use KaririCode\I18n\Integration\ConfiguratorBridge;

$translator = ConfiguratorBridge::build($config->get('i18n'));
```

---

## 12. ARFA 1.3 Compliance

| Principle | Implementation |
|---|---|
| **P1 Immutable State** | `Locale`, `MessageCatalogImpl`, `LocaleContext`, events and reports are `readonly`; `withLocale()`/`withDomain()` return new instances |
| **P4 Protocol Agnostic** | Detectors read a context bag `array<string, mixed>` (plain or PSR-7 header maps); no HTTP type reaches the core |
| **P5 Continuous Observability** | `TranslationMissing`, `FallbackTriggered`, `CatalogLoaded`; `CatalogStats`; `CoverageReport`; coded exceptions |
| P2, P3 | Not claimed: a level 1 (structural) component; the Specification reserves them for level 2 runtimes (E-009) |

---

## 13. Error Codes

Every exception implements `I18nException`, whose `$errorCode` is an
`I18nCode` case (`getCode()` is its integer); messages start with
`[I18N_91xx]`, and each class extends the kariricode/exception base of one
kariricode/contract family (ADR-I18N-008). Block 9100–9199, prefix I18N.

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 9100 | `InvalidLocaleException` | Validation | Malformed BCP-47 tag (the tag is in `$subject`, not the message) |
| 9101 | `InvalidLocaleException` | Validation | Locale not supported |
| 9110 | `CatalogNotFoundException` | NotFound | Catalog file not found |
| 9111 | `LoaderException` | Configuration | Catalog does not parse |
| 9113 | `LoaderException` | Configuration | Catalog is not a message map |
| 9114 | `LoaderException` | Configuration | No loader supports the resource |
| 9115 | `LoaderException` | Configuration | A message is not text |
| 9120 | `FormatterException` | Configuration | ICU pattern does not parse |
| 9122 | `FormatterException` | Configuration | `IcuFormatter` without ext-intl |
| 9123 | `FormatterException` | Configuration | No formatter supports the template |
| 9130 | `TranslationNotFoundException` | NotFound | Key missing everywhere (`FallbackMode::ThrowException`) |
| 9133–9135 | `InvalidTranslationKeyException` | Validation | Key empty, too long or too deep |
| 9160 | `ConfigurationException` | Configuration | Malformed option |
| 9161 | `ConfigurationException` | Configuration | Unknown option |

Retired codes (never thrown, not reused): 9102, 9112, 9121, 9131, 9132.

---

## 14. Testing and Quality Gates

The toolchain comes from `devkit.php` through
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (ADR-I18N-007):

```bash
composer install     # the runtime, from composer.lock
kcode init           # the pinned toolchain, into .kcode/
composer check       # cs-check, phpstan, psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan
```

Results are in [QD-V433-COMPLIANCE](docs/quality/QD-V433-COMPLIANCE.md);
CI runs the same gates on PHP 8.4, and the suites on PHP 8.5 with the
lowest dependencies, both with ext-intl so the ICU parity suites run.
Security: [SECURITY.md](SECURITY.md). Contributing:
[CONTRIBUTING.md](CONTRIBUTING.md). Changes: [CHANGELOG.md](CHANGELOG.md).

---

## 15. Architecture Decisions

Full index: [docs/README.md](docs/README.md)

| ADR | Decision |
|---|---|
| [ADR-I18N-001](docs/adr/ADR-I18N-001-locale-value-object.md) | RFC 5646 Locale value object |
| [ADR-I18N-002](docs/adr/ADR-I18N-002-flat-catalog.md) | Immutable flat-indexed catalog (O(1) lookup) |
| [ADR-I18N-003](docs/adr/ADR-I18N-003-cache-strategy.md) | Two-level cache (L1 in-process + L2 PSR-16), plain arrays in the backend |
| [ADR-I18N-004](docs/adr/ADR-I18N-004-plural-engine.md) | Pure PHP CLDR engine with ext-intl opt-in |
| [ADR-I18N-005](docs/adr/ADR-I18N-005-arfa-conformance.md) | ARFA 1.3 level 1 and the error-code block |
| [ADR-I18N-006](docs/adr/ADR-I18N-006-fallback-event-policy.md) | When missing keys raise events |
| [ADR-I18N-007](docs/adr/ADR-I18N-007-toolchain-through-kcode.md) | Quality gates through KaririCode Devkit |
| [ADR-I18N-008](docs/adr/ADR-I18N-008-exceptions-on-the-family-bases.md) | Exceptions on the kariricode/exception bases |

---

## License

MIT © [Walmir Silva](https://kariricode.org)
