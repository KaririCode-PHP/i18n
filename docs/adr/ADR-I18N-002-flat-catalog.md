# ADR-I18N-002: Immutable Flat-Indexed Message Catalog

**Status:** Accepted  
**Date:** 2026-03-07
**Component:** KaririCode\I18n V4.0  

---

## Context

Translation files typically use nested arrays for organisational clarity:
```php
['errors' => ['required' => ':field is required.']]
```

At lookup time, nested traversal costs O(depth) per `trans()` call.
With hundreds of translations per request, this accumulates.

## Decision

`MessageCatalogImpl` flattens nested arrays to dot-notation keys at **construction time**:
`'errors.required' => ':field is required.'`

Lookup is then O(1) `array[$key]` at translation time.

**Immutability:** `merge()` returns a new instance (ARFA 1.3 P1).
PHP clone + array merge is O(n) but only called at boot/warm-up, not per request.

## Consequences

**Positive:**
- O(1) `trans()` call — zero traversal cost.
- Thread-safe — immutable after construction (safe under Swoole coroutines).
- Serialisable — catalog can be stored in opcode cache as-is.

**Negative:**
- Memory: one extra string allocation per nested key separator level.
  Acceptable — typical catalog has ~200 keys × ~20 chars overhead = ~4 KB per catalog.

## Alternatives Rejected

- **Lazy traversal on get():** O(depth) per call. Rejected.
- **Mutable catalog with set():** Breaks thread safety. Rejected.
