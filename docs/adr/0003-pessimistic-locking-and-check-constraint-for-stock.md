# ADR-0003: Pessimistic row locks and a CHECK constraint for stock

**Date**: 2026-07-27
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown; 2026-07-27 is the date prefix of the earliest migration file.

## Context
Two sales can reach the same last unit at the same time. Without a lock, both
could pass the stock check and stock would go negative. A sale can have several
lines, so the check must see all lines before any change. The README says the
race is proven by a two-process test.

## Decision
`CreateSaleAction` locks every involved inventory row with `lockForUpdate()`,
ordered by product id, inside one database transaction. It checks all lines,
then decrements. The inventory table has `CHECK (quantity >= 0)` as the last
safety net.

## Alternatives Considered
### Alternative 1: Conditional atomic decrement
- **Pros**: Higher throughput under heavy contention. No long lock.
- **Cons**: Harder to check all lines before any write. Harder to report all shortages at once.
- **Why not**: The code comment says this was documented and not used, for readability across multi-line orders.

### Alternative 2: Optimistic version column with retry
- **Pros**: No locks held during the transaction.
- **Cons**: Retries under contention. More code.
- **Why not**: (inferred) Not present in the code. Retry logic would be needed for each sale.

### Alternative 3: SQLite for tests
- **Pros**: Faster tests, no Docker service.
- **Cons**: No `FOR UPDATE` and weaker `CHECK` behaviour.
- **Why not**: `README.md` says tests run on MySQL "so FOR UPDATE row locks and the CHECK constraint have production fidelity".

## Consequences
### Positive
- Stock cannot go negative, even under a race or an application bug.
- Each shortage is reported in one 409 response.
### Negative
- Sales for the same branch and product wait on each other.
- Lock order must be kept the same in every code path that touches inventory.
### Risks
- `InventoryService::applyMovement` also locks, but it is not in the sale path. A new code path that skips the lock order can deadlock or oversell.
