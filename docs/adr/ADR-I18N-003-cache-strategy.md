# ADR-I18N-003: Two-Level Catalog Cache Strategy

**Status:** Accepted  
**Date:** 2026-03-07
**Component:** KaririCode\I18n V4.0  

---

**ARFA 1.3 Conformance:** Level 1 (Structural)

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
`NullCatalogCache` (default) → `InMemoryCatalogCache` (dev) → `CacheBridge` backed by PSR-16 (production).

Resolution order: L1 hit → L2 hit (mark `fromCache=true`) → disk load → populate L2 → populate L1.

**Production recommendation:**
- PHP-FPM: `InMemoryCatalogCache` per worker (auto-reset per request via OPcache).
- Swoole/FrankenPHP: `CacheBridge` + Redis (`kariricode/cache`) with TTL 3600s.

## Consequences

**Positive:**
- Zero I/O after first request in PHP-FPM (L1 hit).
- `CatalogStats.fromCache` surfaces cache effectiveness in observability dashboards (P5).

**Negative:**
- Cache invalidation requires explicit call to `CatalogCache::invalidate()`.
  Translation deploys must flush the persistent cache layer.

## Alternatives Rejected

- **OPcache array files:** Couples loader to PHP format. Rejected.
- **Single PSR-16 only:** No L1 would mean per-request deserialisation overhead. Rejected.
