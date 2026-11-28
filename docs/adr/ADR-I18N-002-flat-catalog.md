# ADR-I18N-002: Immutable Flat-Indexed Message Catalog

## Status

Accepted — V4.0.0 · Revised V4.0.1

## Date

2026-03-07 · revised 2026-11-28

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
- Storable as it is: CacheBridge keeps the flat map as a plain array (ADR-I18N-003).

**Negative:**
- Memory: one extra string allocation per nested key separator level.
  Acceptable — typical catalog has ~200 keys × ~20 chars overhead = ~4 KB per catalog.

## Alternatives Considered

- **Lazy traversal on get():** O(depth) per call. Rejected.
- **Mutable catalog with set():** Breaks thread safety. Rejected.

## References

- Unicode TR35 (LDML) — https://unicode.org/reports/tr35/
- KaririCode Specification V4.3.3 §5.2. ARFA 1.3 P1.
