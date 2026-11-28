# ADR-I18N-003: Two-Level Catalog Cache Strategy

## Status

Accepted — V4.0.0 · Revised V4.0.1

## Date

2026-03-07 · revised 2026-11-28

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

## Consequences

**Positive:**
- Zero I/O after first request in PHP-FPM (L1 hit).
- `CatalogStats.fromCache` surfaces cache effectiveness in observability dashboards (P5).

**Negative:**
- Cache invalidation requires explicit call to `CatalogCache::invalidate()`.
  Translation deploys must flush the persistent cache layer.

## Alternatives Considered

- **OPcache array files:** Couples loader to PHP format. Rejected.
- **Single PSR-16 only:** No L1 would mean per-request deserialisation overhead. Rejected.
- **`serialize()` of the catalog object, limited by `allowed_classes`:** used until 4.0.1;
  rejected because it lets the cache backend decide which objects are built (§23.4).

## References

- PSR-16, Common Interface for Caching Libraries — https://www.php-fig.org/psr/psr-16/
- KaririCode Specification V4.3.3 §23.4 (no `unserialize()` of data the package does not control). ARFA 1.3 P5.
