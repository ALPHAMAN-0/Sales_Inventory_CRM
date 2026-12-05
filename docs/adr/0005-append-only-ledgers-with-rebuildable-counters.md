# ADR-0005: Append-only ledgers with rebuildable counters

**Date**: 2026-07-27
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown; 2026-07-27 is the date prefix of the earliest migration file.

## Context
Stock, KPI scores and customer totals change often. Staff need to see how a
number got its value. Stock and KPI changes must be auditable. Reads of the
current value must be fast.

## Decision
Every stock change writes a signed `stock_movements` row. Every KPI credit
writes a `kpi_events` row. The current `inventories.quantity`,
`employees.kpi_score` and customer totals are cached counters. Commands
`inventory:rebuild` and `kpi:rebuild` recompute them from the ledgers.

## Alternatives Considered
### Alternative 1: Mutable counters only
- **Pros**: Simple and fast.
- **Cons**: No history. Errors cannot be traced.
- **Why not**: (inferred) The ledgers and the rebuild commands show the team wanted history.

### Alternative 2: Event sourcing with projections
- **Pros**: Full history by design.
- **Cons**: More framework and more code.
- **Why not**: (inferred) Not present in the code. The ledger tables plus rebuild commands give most of the value.

## Consequences
### Positive
- Any counter can be checked against its ledger.
- Test `backend/tests/Feature/Inventory/StockLedgerTest.php` checks that the cache equals the ledger.
### Negative
- Two writes for each change. Ledger rows grow over time.
### Risks
- A counter that is updated without a ledger row drifts from its ledger. Only a rebuild fixes it.
