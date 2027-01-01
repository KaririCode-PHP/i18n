# SPEC-I18N-002: Translation File Loader Formats

**Version:** 1.0  
**Status:** Approved  
**Date:** 2026-03-07  
**Revised:** 2026-11-28 (4.0.1), 2026-12-28 (6.3.0)

---

## 1. Supported Formats

| Format | Class | Extension | Dependency |
|---|---|---|---|
| PHP array | `PhpLoader` | `.php` | None (OPcache-friendly) |
| JSON | `JsonLoader` | `.json` | None |
| XLIFF 1.2 / 2.0 | `XliffLoader` | `.xlf`, `.xliff` | `ext-simplexml`, `ext-dom` (bundled) |
| GNU Gettext | `GetTextLoader` | `.po` | None (pure PHP parser) |
| In-memory array | `ArrayLoader` | any | None |

---

## 2. Loader Selection

`ChainLoader` probes loaders in registration order via `supports()`.
Default order (`ChainLoader::withDefaults()`): XliffLoader → JsonLoader →
PhpLoader → GetTextLoader. A resource none of them supports raises
`LoaderNotFoundException` I18N_9114, and `MessageResolver::addPath()` checks this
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

JSON root must be an object. Arrays at root throw `InvalidCatalogStructureException::jsonRootNotAnObject()`.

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

> **6.3.0:** a file with a document type declaration (`<!DOCTYPE …>`) is refused with
> `UnparseableCatalogException` I18N_9111 before any of its texts is read, whatever the
> declaration holds. XLIFF needs none, and its entities can make a small file fill the
> memory.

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

Plural forms stored as `key[0]`, `key[1]`... variants, and the rule of the
`Plural-Forms` header as `key[n]` (6.4.0).
Base key maps to `msgstr[0]` for simple lookups.

ext-gettext is **not** required — pure PHP parser.

> **4.0.1:** string literals are C-unescaped as gettext writes them (`\n`, `\t`,
> `\"`, `\\`, octal, hex); a line that is not a quoted string raises I18N_9111 with
> its line number; a blank line, a comment or a second `msgid` ends an entry;
> `msgctxt` is read but is not part of the key; untranslated entries, and entries
> marked `fuzzy`, are skipped, as `msgfmt` does.

> **6.3.0:** the mark is a flag of its own on a `#,` or `#=` line above the entry; other
> comments and blank lines may stand between. Each empty `msgstr[n]` is skipped, and the
> base key with it when `msgstr[0]` is empty or absent, so the fallback chain applies. A
> UTF-8 BOM is tolerated.

> **6.4.0:** `transChoice()` works out the C expression of `key[n]` for the count, without
> `eval()`, and returns `key[<form>]`, or the base key when the file lacks that form. The
> header is read for `nplurals` and `plural` only. One that is missing, does not parse or
> has more than 1,000 characters gives no `key[n]`, and `transChoice()` returns the base key
> as before. `trans()` is not changed. An entry with a `msgctxt` has the key
> `<context>U+0004<msgid>`, as in a `.mo` file. The `msgid` alone is the key of the entry
> without a context, or of the last one when all have one. `FallbackMode` gives back a missing
> key without its context.

---

## 7. Messages Are Patterns

A loader does not parse the messages: each one is read as a pattern when it is
formatted, and a malformed one raises `InvalidIcuPatternException` I18N_9120 then.
Without ext-intl, so does a message with more than 20 `plural` or `select` arguments
inside one another (6.3.0; ADR-I18N-004). A tool that publishes the catalogs of others
formats their messages first.

---

## 8. Error Codes

| Code | Exception (family) | Condition |
|---|---|---|
| `I18N_9110` | `CatalogNotFoundException` (NotFound) | File not found |
| `I18N_9111` | `UnparseableCatalogException` (Configuration) | Parse error (JSON, XML, PO literal), or an XLIFF file that declares a document type |
| `I18N_9113` | `InvalidCatalogStructureException` (Configuration) | Invalid catalog structure (e.g. JSON root not an object, PHP file not returning an array) |
| `I18N_9114` | `LoaderNotFoundException` (Configuration) | No loader supports the resource |
| `I18N_9115` | `InvalidCatalogMessageException` (Configuration) | A message is not text |

The four Configuration classes implement `LoaderException`, one `catch` for
the failures of a loader (ADR-I18N-010).

9112 (unsupported extension) was retired in 4.0.1; ADR-I18N-008 has the full table.

---

## 9. ARFA 1.3 Compliance

| Principle | How |
|---|---|
| P1 (Immutable) | Loaders are stateless factories — produce new `MessageCatalog` instances |
| P4 (Protocol Agnostic) | Loaders read from filesystem or arrays, not from HTTP context |
| Level 1 (Structural) | All loaders work on PHP-FPM — no persistent runtime required |

Reference: KaririCode Specification V4.3.3 — ARFA 1.3
