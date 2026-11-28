# SPEC-I18N-002: Translation File Loader Formats

**Version:** 1.0  
**Status:** Approved  
**Date:** 2026-03-07

---

## 1. Supported Formats

| Format | Class | Extension | Dependency |
|---|---|---|---|
| PHP array | `PhpLoader` | `.php` | None (OPcache-friendly) |
| JSON | `JsonLoader` | `.json` | None |
| XLIFF 1.2 / 2.0 | `XliffLoader` | `.xlf`, `.xliff` | `ext-simplexml` (bundled) |
| GNU Gettext | `GetTextLoader` | `.po` | None (pure PHP parser) |
| In-memory array | `ArrayLoader` | any | None |

---

## 2. Loader Selection

`ChainLoader` probes loaders in registration order via `supports()`.
Default order (`ChainLoader::withDefaults()`): XliffLoader → JsonLoader →
PhpLoader → GetTextLoader. A resource none of them supports raises
`LoaderException` I18N_9114, and `MessageResolver::addPath()` checks this
when the path is registered, so a catalog in an unsupported format fails
at bootstrap.

`ArrayLoader` supports every resource and ignores it, so it is not in the
default chain (until 4.0.1 it was, last, and turned an unsupported file
into an empty catalog). Add it explicitly, with its messages, after the
loaders that should take precedence. Custom loaders implementing `Loader`
are added with `ChainLoader::add()`, in the order they should be probed.

---

## 3. PHP Loader (Recommended for PHP-FPM)

```php
// lang/en/messages.php
return [
    'app' => [
        'welcome' => 'Welcome, {name}!',
    ],
    'errors' => [
        'required' => '{field} is required.',
    ],
];
```

PHP files are loaded via `include` — OPcache compiles them once.
Repeated access has zero I/O overhead.

---

## 4. JSON Loader (Recommended for JS/TS shared keys)

> **4.0.1:** the root must be a JSON object (a list root is rejected with I18N_9113); a UTF-8 BOM is tolerated. Every leaf must be a string, number or null — anything else raises I18N_9115 with the dotted key.

```json
{
  "app": {
    "welcome": "Welcome, {name}!"
  },
  "errors": {
    "required": "{field} is required."
  }
}
```

JSON root must be an object. Arrays at root throw `LoaderException::invalidStructure()`.

---

## 5. XLIFF 2.0 Loader (Recommended for professional translation)

> **4.0.1:** units are matched by local name (with or without the OASIS namespace); an XLIFF 2.x unit's text is the concatenation of all its `<segment>` and `<ignorable>` children in order; text inside inline markup (`<g>`, `<mrk>`, `<pc>`) is kept; a missing `<target>` falls back to `<source>`.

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

Compatible with CAT tools: SDL Trados, memoQ, Phrase, Lokalise, Crowdin.

---

## 6. GNU Gettext .po Loader

```po
msgid "hello"
msgstr "Olá"

msgid "%d item"
msgid_plural "%d items"
msgstr[0] "%d item"
msgstr[1] "%d itens"
```

Plural forms stored as `key[0]`, `key[1]`... variants.
Base key maps to `msgstr[0]` for simple lookups.

ext-gettext is **not** required — pure PHP parser.

---

## 7. Error Codes

| Code | Condition |
|---|---|
| `I18N_9110` | File not found |
| `I18N_9111` | Parse error (JSON / XML / PHP syntax) |
| `I18N_9112` | Unsupported file extension |
| `I18N_9113` | Invalid catalog structure (e.g. JSON root not object) |
| `I18N_9114` | No loader found in ChainLoader |

---

## 8. ARFA 1.3 Compliance

| Principle | How |
|---|---|
| P1 (Immutable) | Loaders are stateless factories — produce new `MessageCatalog` instances |
| P4 (Protocol Agnostic) | Loaders read from filesystem or arrays, not from HTTP context |
| Level 1 (Structural) | All loaders work on PHP-FPM — no persistent runtime required |

Reference: KaririCode Specification V4.0 — ARFA 1.3
