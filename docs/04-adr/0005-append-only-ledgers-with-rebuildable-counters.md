---
status: accepted
date: 2026-07-27
decision-makers: project maintainers
---

# Append-only ledgers with rebuildable counters

## Context and Problem Statement

Stock, KPI scores and customer totals change often. Staff need to see how a number got its value, and stock and KPI changes must be auditable. Reads of the current value must also be fast. How should the system store these changes?

## Decision Drivers

* Every stock and KPI change must be traceable.
* Current values must be cheap to read.
* A drifted counter must be fixable.

## Considered Options

* Append-only ledger tables, with cached counters that can be rebuilt from them
* Mutable counters only
* Event sourcing with projections

## Decision Outcome

Chosen option: "Append-only ledger tables, with cached counters that can be rebuilt", because each change leaves a signed row that explains the new value, and the cached counter gives fast reads. The rebuild commands fix any drift.

### Consequences

* Good, because any counter can be checked against its ledger.
* Good, because the ledger rows explain how a value was reached.
* Bad, because each change makes two writes, and ledger rows grow over time.
* Bad, because a counter updated without a ledger row drifts, and only a rebuild fixes it.

### Confirmation

Each stock change writes a `StockMovement` row, and each KPI credit writes a `KpiEvent` row (`backend/app/Domain/Inventory/Models/StockMovement.php`, `backend/app/Domain/Crm/Services/KpiService.php`). The rebuild commands recompute the counters (`backend/app/Console/Commands/RebuildInventory.php`, `backend/app/Console/Commands/RebuildKpi.php`). `backend/tests/Feature/Inventory/StockLedgerTest.php` checks that the cached quantity matches the ledger.

## Pros and Cons of the Options

### Mutable counters only

* Good, because it is simple and fast.
* Bad, because there is no history, and errors cannot be traced (inferred).
* The ledger tables and rebuild commands show that the team wanted history (inferred).

### Event sourcing with projections

* Good, because it gives full history by design.
* Bad, because it needs more framework and more code (inferred). The repository does not use it. The ledger tables and rebuild commands give most of the value.

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `backend/app/Domain/Inventory/Models/StockMovement.php`, `backend/app/Domain/Crm/Services/KpiService.php`, `backend/app/Console/Commands/RebuildInventory.php`, `backend/app/Console/Commands/RebuildKpi.php`, `backend/tests/Feature/Inventory/StockLedgerTest.php`. The date is the date of the first commit that added `StockMovement.php`. The original decision date is unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.
