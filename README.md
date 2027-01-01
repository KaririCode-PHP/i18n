# KaririCode I18n

[![CI](https://github.com/KaririCode-PHP/i18n/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/i18n/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/i18n)](https://packagist.org/packages/kariricode/i18n)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Translation with ICU MessageFormat, CLDR plural rules, locale negotiation and PHP, JSON, XLIFF and gettext catalogs.

An application that serves people in several languages has to choose the
language of each request, find the message, apply the plural rules of that
language and notice which translations are still missing. This library does the
four. Use it to publish a site in several languages, send e-mail and
notifications in the language of the recipient, take XLIFF or gettext files back
from translators, and fail a build when a locale is incomplete.

It works in any PHP 8.4 project, without a framework or a running service.
ext-intl is optional: plurals and choices work without it.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Locale value object](#locale-value-object)
- [Translation loaders](#translation-loaders)
- [Formatters](#formatters)
- [Plural rules](#plural-rules)
- [Locale detection](#locale-detection)
- [Fallback chain](#fallback-chain)
- [Coverage auditor](#coverage-auditor)
- [From the console](#from-the-console)
- [Limits](#limits)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

Messages live in catalogs, one per locale and domain (`messages`,
`validators`…). `I18nServiceProvider` takes one configuration array and builds
the translator, the locale detection and the coverage auditor over them. A
translator is bound to one locale: `withLocale()` returns another translator, so
two requests in one long-running worker never change the language of each other.
A catalog file is read when a message first needs it.

| You want to | Use | See |
|---|---|---|
| show an interface in the language of the visitor | the detector chain, or `LocaleMiddleware` in a PSR-15 application | [Locale detection](#locale-detection) |
| write "1 item" and "5 items" correctly in Russian or Arabic | ICU plural messages with `transChoice()` | [Formatters](#formatters) |
| send an e-mail or run a job in the language of its recipient | `withLocale()` | [Usage](#using-application-files) |
| exchange files with translators | XLIFF or gettext catalogs | [Translation loaders](#translation-loaders) |
| show a language before it is fully translated | the fallback chain and its events | [Fallback chain](#fallback-chain) |
| stop a release with missing translations | `CoverageReport::passes()`, or `i18n:coverage` | [Coverage auditor](#coverage-auditor) |
| lay out a page from right to left | `Locale::textDirection()` | [Locale value object](#locale-value-object) |

**Boundaries.** The application writes the messages, stores the preference of
each user, passes the detected locale to the translator and escapes the
translated text for HTML. The library does not translate text by machine and
does not extract keys from source code. Declaring the routes that carry a
language prefix is the work of the router, such as
[`kariricode/router`](https://github.com/KaririCode-PHP/router).

## Features

**Messages**

| Message syntax | Without ext-intl | With ext-intl |
|---|---|---|
| `{name}` placeholders | yes | yes |
| `:name` placeholders, in messages without ICU syntax | yes | yes |
| ICU `plural` and `select`, nested | yes, 43 locale rules ([ADR-I18N-004](docs/adr/ADR-I18N-004-plural-engine.md)) | yes, the ICU data |
| ICU `selectordinal`, `number`, `date`, `time`, `spellout` | no | yes |

- **Formatter choice.** The default chain picks the formatter from the message
  and the extension; a class that implements `Formatter` adds another syntax.
  [Formatters](#formatters)
- **Plural rules on their own.** Ask for the CLDR cardinal category of a number
  in a locale. [Plural rules](#plural-rules)
- **Domains.** Separate catalogs for validation, e-mail or a module, chosen per
  call or with `withDomain()`. [Usage](#using-application-files)

**Catalogs**

| Format | Files | Notes |
|---|---|---|
| PHP array | `.php` | compiled by OPcache; the file is executed, so never load an upload |
| JSON | `.json` | flat or nested keys |
| XLIFF 1.2 and 2.x | `.xlf`, `.xliff` | needs ext-simplexml and ext-dom; a unit without a target gives its source text |
| gettext | `.po` | no ext-gettext; `.mo` files are not read |
| Array in memory | none | catalogs that come from a database or an API; also for tests |

A class that implements `Loader` adds a source of your own.
[Translation loaders](#translation-loaders)

**Locales**

- **Locale tags.** One value object that accepts `pt-BR` and `pt_BR`, rejects
  malformed tags and knows the writing direction.
  [Locale value object](#locale-value-object)
- **Detection.** URL path or query parameter, then `Accept-Language`, then a
  cookie, then the default; build another chain, or write a detector, to change
  that. Detectors read a plain array, so they also serve commands and queue jobs.
  [Locale detection](#locale-detection)
- **Negotiation.** RFC 4647 Lookup between what the client accepts and what the
  application supports. [Locale detection](#locale-detection)

**Missing translations**

- **Fallback.** `pt-BR`, then `pt`, then the application default, or a chain of
  your own per locale. [Fallback chain](#fallback-chain)
- **Policy.** When no locale has the key: return the key, return an empty
  string, throw, or return the key and raise an event (the default).
  [Fallback chain](#when-no-locale-has-the-key)
- **Coverage.** Missing, empty and extra keys of each locale against a reference
  locale, with a percentage and a threshold. [Coverage auditor](#coverage-auditor)
- **Key markers.** The `Translatable` and `TranslationDomain` attributes mark
  the properties and classes that hold keys, for a tool of yours; the library
  itself does not read them. [Reference](src/Attribute)

**Integrations**

- **PSR-15**: a middleware that puts the locale on the request and sets
  `Content-Language` and `Vary`. [In the HTTP pipeline](#in-the-http-pipeline)
- **PSR-16**: share parsed catalogs between workers, through any PSR-16 cache,
  such as `kariricode/cache`. Without a shared cache, they stay in process
  memory. [Ecosystem](#ecosystem)
- **PSR-14**: events for a loaded catalog, a fallback and a missing key.
  [Ecosystem](#ecosystem)
- **Containers and the console**: a service provider for the containers of
  `kariricode/contract`, and `i18n:coverage` for `kariricode/console`.
  [From the console](#from-the-console)
- **KaririCode applications**: `kcli add i18n` writes the configuration and
  sample catalogs; a `kariricode/configurator` section builds the translator.
  [From kariricode/configurator](#from-kariricodeconfigurator)

## Requirements

- PHP ^8.4
- [kariricode/contract](https://github.com/KaririCode-PHP/contract) ^2.11
- [kariricode/exception](https://github.com/KaririCode-PHP/exception) ^3.0
- [psr/event-dispatcher](https://packagist.org/packages/psr/event-dispatcher)
  ^1.0
- [psr/simple-cache](https://packagist.org/packages/psr/simple-cache) ^3.0
- [psr/http-message](https://www.php-fig.org/psr/psr-7/) ^2.0,
  psr/http-server-handler and psr/http-server-middleware ^1.0 (interfaces
  only, for `LocaleMiddleware`)

## Installation

```bash
composer require kariricode/i18n
```

| Requirement | Needed by |
|---|---|
| PHP >= 8.4 | everything |
| `kariricode/contract` ^2.11, `kariricode/exception` ^3.0 | the exception families and `I18nCode`; the container provider |
| `psr/event-dispatcher` ^1.0 | `EventDispatcherBridge` |
| `psr/simple-cache` ^3.0 | `CacheBridge` |
| ext-intl (optional) | `IcuFormatter`: selectordinal, number, date and spellout |
| ext-simplexml and ext-dom (bundled) | `XliffLoader` |

For full ICU MessageFormat support:

```bash
# Enable ext-intl in php.ini
extension=intl
```

## Usage

Save this as `demo.php` beside `composer.json` and run `php demo.php`: it
prints `Welcome, Alice!`. The example creates its own temporary JSON catalog and
removes it afterward.

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\I18n\Provider\I18nServiceProvider;

$catalog = sys_get_temp_dir() . '/messages-' . bin2hex(random_bytes(8)) . '.json';
try {
    file_put_contents($catalog, json_encode([
        'welcome' => 'Welcome, {name}!',
        'items' => '{count, plural, one {# item} other {# items}}',
    ], JSON_THROW_ON_ERROR));

    $translator = I18nServiceProvider::create([
        'default_locale' => 'en',
        'supported_locales' => ['en'],
        'translation_paths' => ['en' => ['messages' => $catalog]],
    ])->translator();

    $message = $translator->trans('welcome', ['name' => 'Alice']);
    assert($message === 'Welcome, Alice!');
    assert($translator->transChoice('items', 3) === '3 items');
    echo $message, PHP_EOL;
} finally {
    unlink($catalog);
}
```

### Using application files

```php
// illustrative — reads files of your application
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

// Another locale: a new translator; the first one keeps its own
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

A locale without files of its own in a domain reads those of the nearest locale
that has them: `zh-Hant-TW` reads `zh-Hant`, else `zh`; `pt-PT` reads `pt`. All
the variants of a language share that one catalog. The text is still formatted
for the locale that was asked for, so `pt-PT` keeps its own plural rule.

### From kariricode/configurator

The package declares no `ConfigProvider`: its defaults live in
`I18nConfiguration::fromConfig()` alone. Pass the section an application
keeps under `i18n` to the bridge, or an empty array when there is none:
`ConfiguratorBridge::build($config->get('i18n', []))`. Without
`supported_locales`, the list is the default locale alone, so setting only
`default_locale` to `pt-BR` works; an explicit list that leaves the default
locale out is rejected when the bridge builds the translator
(`UnsupportedLocaleException`).

## Locale value object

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

// Right to left by language: ar, ckb, dv, fa, he, ks, lrc, mzn, nqo, ps, sd, syr, ug, ur, yi
// A script subtag decides first: Locale::of('ku-Arab') is right to left, 'ku' is not
Locale::of('ar')->isRtl(); // true
```

## Translation loaders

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

### XLIFF 2.0

The exchange format of translation tools. A unit that has no `<target>` yet
answers with its source text. A file with a document type declaration
(`<!DOCTYPE …>`) throws `UnparseableCatalogException`: XLIFF needs none, so remove it.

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

The key is the `msgid`. `transChoice('%d item', 3)` gives the plural form that the
`Plural-Forms` header of the file names for the count, for instance
`Plural-Forms: nplurals=2; plural=(n > 1);`. Write `{count}` where the number goes, or
put it in for `%d` with `sprintf()`. Without such a header the first form is given.
`trans()` gives the first form, and each one is under `%d item[0]`, `%d item[1]` and so on.

Two entries that differ in their `msgctxt` have two keys: the context, the character
U+0004 and the `msgid`, as in a `.mo` file:

```php
// illustrative — msgctxt "menu", msgid "Open"
$translator->trans('menu' . GetTextLoader::CONTEXT_SEPARATOR . 'Open');
```

As with `msgfmt`, an entry marked `fuzzy` or without a translation is skipped, and
the fallback chain gives the text.

### Custom loader

```php
// illustrative — MyDatabaseLoader is a class of your application
use KaririCode\I18n\Core\Loader\ChainLoader;
use KaririCode\I18n\Core\Loader\PhpLoader;
use KaririCode\I18n\Core\MessageResolver;

$loader = (new ChainLoader())
    ->add(new MyDatabaseLoader($pdo))    // probed first
    ->add(new PhpLoader());

// withDefaults() registers the XLIFF, JSON, PHP and gettext loaders; a path
// none of them supports fails with LoaderNotFoundException (I18N_9114) — at
// bootstrap, when it is registered with MessageResolver::addPath().
```

## Formatters

### Simple `{placeholder}` (zero dependencies)

```php
// illustrative — $translator comes from your application or an earlier example
// Template: "Hello, {name}! You have {count} messages."
$translator->trans('greeting', ['name' => 'Alice', 'count' => 5]);
// → "Hello, Alice! You have 5 messages."
```

### ICU plural & select (no ext-intl required)

The plural/select sub-grammar is handled in pure PHP by `CldrMessageFormatter`, so these
work whether or not ext-intl is installed. With ext-intl, `IcuFormatter` additionally
supports `selectordinal`, `number`, `date`, and `spellout` skeletons. Inside a plural,
write the count as `#` or `{count, number}`: ext-intl refuses a plain `{count}` there.

```php
// illustrative — $translator comes from your application or an earlier example
// Template: "{count, plural, one {# message} other {# messages}}"
$translator->transChoice('inbox', 1);  // → "1 message"
$translator->transChoice('inbox', 5);  // → "5 messages"

// Select:
// "{gender, select, male {He replied} female {She replied} other {They replied}}"
$translator->trans('reply', ['gender' => 'female']);
// → "She replied"
```

## Plural rules

```php
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\Enum\PluralCategory;
use KaririCode\I18n\ValueObject\Locale;

$engine = new CldrPluralEngine();

$engine->categorize(1, Locale::of('en'));   // PluralCategory::One
$engine->categorize(2, Locale::of('en'));   // PluralCategory::Other
$engine->categorize(1, Locale::of('ru'));   // PluralCategory::One
$engine->categorize(5, Locale::of('ru'));   // PluralCategory::Many
$engine->categorize(0, Locale::of('ar'));   // PluralCategory::Zero
$engine->categorize(5, Locale::of('ar'));   // PluralCategory::Few
```

## Locale detection

```php
use KaririCode\I18n\Core\Detector\DetectorChain;
use KaririCode\I18n\Core\Detector\{UrlDetector, HeaderDetector, CookieDetector, DefaultDetector};
use KaririCode\I18n\Core\LocaleNegotiator;
use KaririCode\I18n\ValueObject\Locale;

$negotiator = new LocaleNegotiator(Locale::of('en'));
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

### In the HTTP pipeline

`Integration\LocaleMiddleware` runs the chain for each request, in the
framework's Localization slot: it builds the context bag from the request
(headers, path, query, cookies), puts the `Locale` on the `locale`
attribute (pass it to `withLocale()`), and labels the response with `Content-Language` and
`Vary: Accept-Language`, so a cache keeps apart the languages that this header
chose ([ADR-I18N-011](docs/adr/ADR-I18N-011-the-http-edge.md)):

```php
use KaririCode\I18n\Core\Detector\{DefaultDetector, DetectorChain, HeaderDetector};
use KaririCode\I18n\Core\LocaleNegotiator;
use KaririCode\I18n\Integration\LocaleMiddleware;
use KaririCode\I18n\ValueObject\Locale;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

$supported = [Locale::of('en'), Locale::of('pt-BR')];
$chain = (new DetectorChain())
    ->add(new HeaderDetector(new LocaleNegotiator(Locale::of('en')), $supported))
    ->add(new DefaultDetector(Locale::of('en')));
$middleware = new LocaleMiddleware($chain, Locale::of('en'));

$psr17 = new Psr17Factory();
$dashboard = new class ($psr17) implements RequestHandlerInterface {
    public function __construct(private readonly Psr17Factory $psr17) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->psr17->createResponse(200)->withBody($this->psr17->createStream('locale ' . $request->getAttribute(LocaleMiddleware::ATTRIBUTE)));
    }
};

$request = $psr17->createServerRequest('GET', '/dashboard')->withHeader('Accept-Language', 'pt-BR,pt;q=0.9');
$response = $middleware->process($request, $dashboard);
echo $response->getBody(), "\n";                          // locale pt-BR
echo $response->getHeaderLine('Content-Language'), "\n";  // pt-BR
echo $response->getHeaderLine('Vary'), "\n";              // Accept-Language
```

A `Content-Language` the handler set is kept; 204 and 304 get none, and
the 304 keeps the Vary. With a chain that reads no Accept-Language, pass
`vary: false`. When the chain reads a cookie too, as the provider's does, pass
`vary: ['Accept-Language', 'Cookie']`, or mark the page `Cache-Control: private`, or a
shared cache gives the language of one visitor to another.

## Fallback chain

```php
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\ValueObject\Locale;

$fallback = new FallbackChain(Locale::of('en'));

// Default chain for "pt-BR":
// 1. pt   (language-only strip)
// 2. en   (application default)
$fallback->fallbacksFor(Locale::of('pt-BR'));

// Custom chain for Norwegian Bokmål:
$fallback->addCustomChain('nb', [Locale::of('no'), Locale::of('da'), Locale::of('en')]);
```

### When no locale has the key

The `fallback_mode` option decides what the caller gets after the whole chain
was tried ([ADR-I18N-006](docs/adr/ADR-I18N-006-fallback-event-policy.md)):

| `FallbackMode` | Result | `TranslationMissing` event |
|---|---|---|
| `ReturnKeyAndDispatchEvent` (default) | the key | yes |
| `ReturnKey`, `UseFallbackLocale` | the key | no |
| `ReturnEmpty` | an empty string | no |
| `ThrowException` | `TranslationNotFoundException` | yes |

The chain runs in every mode. A message found in a fallback locale raises
`FallbackTriggered`.

## Coverage auditor

```php
// illustrative — $provider comes from your application or an earlier example
use KaririCode\I18n\ValueObject\Locale;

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

## From the console

In an application created by `kcli new`, `kcli add i18n` installs the
package and writes `config/packages/i18n.php` with English and Brazilian
Portuguese catalogs under `lang/`, the translator in the container and
`i18n:coverage` in `bin/console`:

```bash
php bin/console i18n:coverage --reference=en --domain=messages --min=100
#   pass  [pt-BR/en] messages: 100.00% coverage — 0 missing, 0 empty, 0 extra
```

A locale under `--min` lists its missing and empty keys, and the command exits 1. It
also exits 1 when the reference locale has no key in the domain, such as a misspelled
`--domain`. When `supported_locales` has no other locale, nothing is compared: the
command says so and exits 0.
Elsewhere, install `kariricode/console` ^7.1 and register `TranslationServiceProvider`
with a configured `I18nServiceProvider` ([ADR-I18N-012](docs/adr/ADR-I18N-012-coverage-command-and-recipe.md)).

## Limits

- The pure-PHP plural formatter reads ICU `{name}` placeholders inside branches but not the `:name` syntax, which stays with `SimpleFormatter` ([ADR-I18N-004](docs/adr/ADR-I18N-004-plural-engine.md)).
- Without ext-intl, `number`, `date`, `time`, `spellout` and `selectordinal` do not work: outside a plural or select the pattern comes back as written, and inside one a number gets no locale formatting. A message with more than 20 `plural` or `select` arguments inside one another throws `InvalidIcuPatternException`. A language without a rule in the table uses the `other` form for every number ([ADR-I18N-004](docs/adr/ADR-I18N-004-plural-engine.md)).
- With ext-intl, an argument has one type in the whole message: `{count, plural, other {{count} items}}` works without the extension and throws `InvalidIcuPatternException` with it (`$intlCode` 65804). Inside a plural, write `#` or `{count, number}` ([ADR-I18N-004](docs/adr/ADR-I18N-004-plural-engine.md)).
- The plural rule of a gettext file is made for whole numbers; a count with a fraction goes through the same comparisons, which is right for `n != 1` and not for every language. `.mo` files are not read ([SPEC-I18N-002](docs/spec/SPEC-I18N-002-loader-formats.md)).
- A text from a fallback locale in another language is formatted in that language, with the region of the reader when its locale names none. When it names one, as `en-US` does, `{price, number, currency}` takes the currency of that region ([ADR-I18N-006](docs/adr/ADR-I18N-006-fallback-event-policy.md)).
- The translated text is not escaped, and a missing key comes back as text, with the parameters filled in: escape the output, and never use request data as a key ([SECURITY.md](SECURITY.md#threat-model)).
- Coverage compares keys, not texts. An XLIFF unit without a target counts as translated, because its source text is used. An empty `<target/>`, like an empty text in a JSON or PHP catalog, counts as empty, and `trans()` returns the empty text without a fallback. When the reference locale has no key in the domain there is nothing to compare: `CoverageReport` says 100%, so check `totalReferenceKeys`; `i18n:coverage` fails ([SPEC-I18N-001](docs/spec/SPEC-I18N-001-coverage-auditor.md)).
- The default detection reads `Accept-Language` before the cookie, so a language saved in a cookie does not win over a browser that sends a supported one. Put the saved choice in the URL, or build a chain without `HeaderDetector` or with a detector of your own ([SPEC-I18N-003](docs/spec/SPEC-I18N-003-detection-chain.md)).
- A long-running worker keeps the catalogs it has loaded; after a change to the files, invalidate the shared cache and restart the worker ([ADR-I18N-003](docs/adr/ADR-I18N-003-cache-strategy.md)).
- Most methods take a `Locale`, built with `Locale::of()`; the optional `locale` argument of `trans()`, `transChoice()` and `has()` is a string tag, and it is not checked against the supported locales ([ADR-I18N-001](docs/adr/ADR-I18N-001-locale-value-object.md)).

## Ecosystem

### PSR-16 cache

Any PSR-16 cache serves: the keys, such as `i18n.pt_BR.messages`, have only the
characters and the length that the standard guarantees. After a change to the
files of a locale, `invalidateLocale()` makes its stored catalogs misses in every
domain, for all the processes that share the cache; the variants that read those
files, such as `pt-PT` for `pt`, are included. A failing cache is a miss and
reports no error.

```php
// illustrative — $psrCache comes from your application or an earlier example
use KaririCode\I18n\Integration\CacheBridge;
use KaririCode\I18n\Provider\I18nServiceProvider;
use KaririCode\I18n\ValueObject\Locale;

$cache = new CacheBridge($psrCache, defaultTtl: 3600);
$provider = I18nServiceProvider::create($config, $cache);

$cache->invalidateLocale(Locale::of('pt-BR'));

// Catalogs are stored as plain arrays and validated again on read; nothing
// is unserialized. Entries that do not match are misses (ADR-I18N-003).
```

### PSR-14 Event Dispatcher (kariricode/event-dispatcher)

```php
// illustrative — $psr14Dispatcher comes from your application or an earlier example
use KaririCode\I18n\Integration\EventDispatcherBridge;
use KaririCode\I18n\Provider\I18nServiceProvider;

$bridge = new EventDispatcherBridge($psr14Dispatcher);
$provider = I18nServiceProvider::create([...$config, 'event_listeners' => $bridge->listeners()]);
```

### KaririCode\Configurator

```php
// illustrative — $config comes from your application or an earlier example
use KaririCode\I18n\Integration\ConfiguratorBridge;

$translator = ConfiguratorBridge::build($config->get('i18n'));
```

## Errors

Every exception implements `I18nException`, whose `$errorCode` is an
`I18nCode` case (`getCode()` is its integer); messages start with
`[I18N_91xx]`, and each class extends the kariricode/exception base of one
kariricode/contract family (ADR-I18N-008). Block 9100–9199, prefix I18N.
Each code has its final class, built by named constructors that state one
rule each and set typed data that a handler reads instead of the message —
`$tag`, `$option`, `$givenType`, `$known`, `$offset`, `$intlCode`, `$path`,
`$lineNumber`, `$resource`, `$key`, `$type`, `$max`, `$locale`, `$domain`; a
message names the file, option, key or offset that locates the fault, never
the rejected value or the ICU pattern (E-047; ADR-I18N-009). The classes of a
block implement its interface, so one `catch` takes them all (ADR-I18N-010).

| Code | Exception | Block interface | Family | Meaning |
|---|---|---|---|---|
| 9100 | `MalformedLocaleTagException` | `InvalidLocaleException` | Validation | Malformed BCP-47 tag (the tag is in `$tag`, not the message) |
| 9101 | `UnsupportedLocaleException` | `InvalidLocaleException` | Validation | Locale not supported |
| 9110 | `CatalogNotFoundException` | — | NotFound | Catalog file not found |
| 9111 | `UnparseableCatalogException` | `LoaderException` | Configuration | Catalog does not parse, or an XLIFF file declares a document type |
| 9113 | `InvalidCatalogStructureException` | `LoaderException` | Configuration | Catalog is not a message map |
| 9114 | `LoaderNotFoundException` | `LoaderException` | Configuration | No loader supports the resource |
| 9115 | `InvalidCatalogMessageException` | `LoaderException` | Configuration | A message is not text |
| 9120 | `InvalidIcuPatternException` | `FormatterException` | Configuration | ICU pattern does not parse, or without ext-intl nests more than 20 `plural` or `select` arguments |
| 9122 | `IntlExtensionMissingException` | `FormatterException` | Configuration | `IcuFormatter` without ext-intl |
| 9123 | `FormatterNotFoundException` | `FormatterException` | Configuration | No formatter supports the template |
| 9124 | `ParameterNotUtf8Exception` | `FormatterException` | Validation | A parameter is not UTF-8 text, with ext-intl (its name is in `$parameter`) |
| 9130 | `TranslationNotFoundException` | — | NotFound | Key missing everywhere (`FallbackMode::ThrowException`) |
| 9133 | `EmptyTranslationKeyException` | `InvalidTranslationKeyException` | Validation | Key empty |
| 9134 | `TranslationKeyTooLongException` | `InvalidTranslationKeyException` | Validation | Key over 256 characters |
| 9135 | `TranslationKeyTooDeepException` | `InvalidTranslationKeyException` | Validation | Key over 10 segments |
| 9160 | `InvalidOptionException` | `ConfigurationException` | Configuration | Malformed option |
| 9161 | `UnknownOptionException` | `ConfigurationException` | Configuration | Unknown option |

Retired codes (never thrown, not reused): 9102, 9112, 9121, 9131, 9132.

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

The records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | I18N 9100–9199 |

### ARFA 1.3 compliance

| Principle | Implementation |
|---|---|
| **P1 Immutable State** | `Locale`, `MessageCatalog`, `LocaleContext`, events and reports are `readonly`; `withLocale()`/`withDomain()` return new instances |
| **P4 Protocol Agnostic** | Detectors read a context bag `array<string, mixed>` (plain or PSR-7 header maps); no HTTP type reaches the core |
| **P5 Continuous Observability** | `TranslationMissing`, `FallbackTriggered`, `CatalogLoaded`; `CatalogStats`; `CoverageReport`; coded exceptions |
| P2, P3 | Not claimed: a level 1 (structural) component; the Specification reserves them for level 2 runtimes (E-009) |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The public types tagged `@api` are covered: within 6.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). A member to be removed is deprecated first, in a minor release, and goes in the next major ([ADR-I18N-010](docs/adr/ADR-I18N-010-one-class-per-failure-and-names-of-the-domain.md) lists what 6.0.0 removed and renamed). Message texts, performance and cache or serialized formats are not part of the promise.

6.3.0 makes two exceptions, both for security: `XliffLoader` refuses a file with a document type declaration (`<!DOCTYPE …>`), and without ext-intl a message with more than 20 `plural` or `select` arguments inside one another is refused ([ADR-I18N-010](docs/adr/ADR-I18N-010-one-class-per-failure-and-names-of-the-domain.md)).

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`), which installs the versions that `devkit.php` pins
([ADR-I18N-007](docs/adr/ADR-I18N-007-toolchain-through-kcode.md)). Install once
the `kcode` release that [ci.yml](.github/workflows/ci.yml) pins by version and
SHA-256, then:

```bash
composer install     # the runtime, from composer.lock
kcode init           # the pinned toolchain, into .kcode/
composer check       # cs-check, phpstan, psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan, the fail-closed tests
composer perf-cachegrind  # the instructions of a translation, where Valgrind is installed (ADR-I18N-009)
```

CI runs the same gates on PHP 8.4, and the suites on PHP 8.5 with the
lowest dependencies, both with ext-intl so the ICU parity suites run. The
values each gate measured are in the [quality records](docs/quality).
Security: [SECURITY.md](SECURITY.md). Contributing:
[CONTRIBUTING.md](CONTRIBUTING.md). Changes: [CHANGELOG.md](CHANGELOG.md).

## Documentation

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
| [ADR-I18N-009](docs/adr/ADR-I18N-009-specification-4.8.1-failures-and-a-translate-lane.md) | Specification 4.8.1: one rule per named constructor, typed failure data, a translate lane |
| [ADR-I18N-010](docs/adr/ADR-I18N-010-one-class-per-failure-and-names-of-the-domain.md) | One class per failure, an interface per block, names of the domain |
| [ADR-I18N-011](docs/adr/ADR-I18N-011-the-http-edge.md) | The HTTP edge: a PSR-15 middleware for the Localization slot |
| [ADR-I18N-012](docs/adr/ADR-I18N-012-coverage-command-and-recipe.md) | The `i18n:coverage` command and the recipe for `kcli add` |

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/i18n/issues); pull requests
must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
