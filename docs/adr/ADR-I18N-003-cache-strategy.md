# ADR-I18N-003: Two-Level Catalog Cache Strategy

## Status

Accepted — V4.0.0 · Revised V4.0.1, V6.3.0

## Date

2026-03-07 · revised 2026-11-28, 2026-12-28

## Context

Catalog loading involves disk I/O (PHP `include`, `file_get_contents`, SimpleXML parse).
For a 10-locale × 5-domain deployment, that is 50 file reads per cold start.
In Swoole long-running processes, catalogs must be loaded once and shared.

## Decision

Two-level cache hierarchy:

**Level 1 — Process-local registry (always present):**
`MessageResolver::$loaded` — `array<string, MessageCatalog>` in-process map.
Zero serialisation cost. Per-request in PHP-FPM; per-coroutine-group in Swoole.

**Level 2 — Persistent cache (optional, `CatalogCache`):**
`InMemoryCatalogCache` (the provider's default), `NullCatalogCache` (no caching) or
`CacheBridge` over a PSR-16 backend (shared between workers).

Resolution order: L1 hit → L2 hit (mark `fromCache=true`) → disk load → populate L2 → populate L1.

**Production recommendation:**
- PHP-FPM: the default `InMemoryCatalogCache` lives as long as the request; `CacheBridge`
  over APCu or Redis keeps catalogs across requests.
- Swoole/FrankenPHP: `CacheBridge` + Redis (`kariricode/cache`) with TTL 3600s.

### Revision 4.0.1

`CacheBridge` wrote catalogs with `serialize()` and read them with `unserialize()`, limited
to the catalog and its value objects. Whoever can write to the backend could then choose
which objects PHP rebuilds, and Spec V4.3.3 §23.4 rules out `unserialize()` of data the
package does not control. A catalog is now stored as a plain array (format version, locale
tag, domain, flat messages) and rebuilt through `MessageCatalogImpl`, which validates every
message again; an entry of another format, locale or domain, or that fails validation, is a
miss. Entries written by 4.0.x are serialized strings, so they are misses and get replaced.

### Revision: portable keys and generations (format 2)

The keys are `i18n.{posix tag}.{domain}`, or `i18n.` and 40 characters of a SHA-256 digest
when the readable key has a character or a length that PSR-16 does not guarantee. The key
`i18n.{posix tag}`, without a TTL, holds the generation of the locale, a random text that each
of its entries repeats. `invalidateLocale()` deletes it, and the catalogs of the locale become
misses in every domain for every process. The price is one more read for each `get()` that
finds an entry and for each `set()`.

### Revision: one catalog for the variants of a language

A locale without a path of its own read the files of its language, but kept the result under
its own tag. The catalogs in memory and in the cache then grew with the number of tags in
use, and `invalidateLocale()` of the locale whose files had changed missed the copies of its
variants. Such a locale now reads the catalog of the nearest locale that has a path in the
domain: its language with its script, then its language alone. The catalog is loaded, cached
and invalidated once, under the tag of the path, which is also the locale that the loader and
`CatalogLoaded` get. The formatter still gets the locale that was asked for, so its plural
rule and its number formats stay.

The price is a look at the registered paths for each message of a variant. A catalog that the
application stores in the cache for a variant is read only when its language has no path in
the domain. A variant with texts of its own needs a path, or a catalog given to
`MessageResolver::addCatalog()`.

## Consequences

**Positive:**
- Zero I/O after first request in PHP-FPM (L1 hit).
- `CatalogStats.fromCache` surfaces cache effectiveness in observability dashboards (P5).

**Negative:**
- Cache invalidation requires an explicit call to `CatalogCache::invalidateLocale()` or
  `invalidate()`, which a deployment of new translations must make.

## Alternatives Considered

- **OPcache array files:** Couples loader to PHP format. Rejected.
- **Single PSR-16 only:** No L1 would mean per-request deserialisation overhead. Rejected.
- **`serialize()` of the catalog object, limited by `allowed_classes`:** used until 4.0.1;
  rejected because it lets the cache backend decide which objects are built (§23.4).

## References

- PSR-16, Common Interface for Caching Libraries — https://www.php-fig.org/psr/psr-16/
- KaririCode Specification V4.3.3 §23.4 (no `unserialize()` of data the package does not control). ARFA 1.3 P5.

## Amendment — 6.4.0 (2027-01-01): a miss is kept for a few seconds

`MessageResolver` asked the shared cache once for each message of a domain that a locale
lacks. It now keeps such a miss for 5 seconds, or for the `$missSeconds` of its constructor,
when no path names the catalog. A catalog that another process stores later is found after
that time, and so is one that a cache did not give while it failed. A locale or a domain may
come from a request, so only the last 256 misses are kept.

With a cache that takes 1 ms to answer, 200 messages of a domain that only the English
fallback has took 442 ms and 400 reads for a reader of pt-BR, and take 3.5 ms and 2 reads
(PHP 8.4.29).
