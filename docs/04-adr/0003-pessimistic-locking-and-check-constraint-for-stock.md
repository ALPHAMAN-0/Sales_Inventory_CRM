---
status: accepted
date: 2026-07-27
decision-makers: project maintainers
---

# Pessimistic row locks and a CHECK constraint for stock

## Context and Problem Statement

Two sales can reach the last unit of a product at the same time. Without a lock, both could pass the stock check, and stock would go negative. A sale can have several lines, so the check must see all lines before any change is made. How should the system prevent overselling under concurrency?

## Decision Drivers

* Stock must never go below zero (NFR-01, NFR-02 in the [RTM](../05-rtm/README.md#non-functional-requirements)).
* A multi-line sale is all-or-nothing, and every short line should be reported.
* Tests must behave like production for locks and constraints.

## Considered Options

* Pessimistic row locks inside a transaction, plus a database `CHECK` constraint
* Conditional atomic decrement (`UPDATE ... WHERE quantity >= ?`)
* Optimistic version column with retry
* SQLite for tests

## Decision Outcome

Chosen option: "Pessimistic row locks inside a transaction, plus a database CHECK constraint", because it lets the code check every line before any write and report all shortages at once, and the `CHECK` constraint stays as the last safety net.

### Consequences

* Good, because stock cannot go negative, even under a race or an application bug.
* Good, because each shortage is reported in one 409 response.
* Bad, because sales for the same branch and product wait on each other.
* Bad, because every code path that touches inventory must lock in the same order.

### Confirmation

`CreateSaleAction` locks the inventory rows with `lockForUpdate()`, ordered by product id, inside `DB::transaction` (`backend/app/Domain/Sales/Actions/CreateSaleAction.php`). The inventory migration adds `CHECK (quantity >= 0)` (`backend/database/migrations/2026_07_27_080005_create_inventories_table.php`). The concurrency test `backend/tests/Concurrency/OversellPreventionTest.php` covers the race. The tests run on MySQL (`backend/phpunit.xml`).

## Pros and Cons of the Options

### Conditional atomic decrement

* Good, because it has higher throughput under heavy contention, with no long lock.
* Bad, because it is harder to check all lines before any write, and to report every shortage at once.
* The code comment in `CreateSaleAction` records this option as documented and not used.

### Optimistic version column with retry

* Good, because no lock is held during the transaction.
* Bad, because every sale needs retry logic under contention (inferred). This option is not present in the code.

### SQLite for tests

* Good, because tests are faster and need no Docker service.
* Bad, because SQLite has no `FOR UPDATE` row locks and a weaker `CHECK` constraint. The README says tests run on MySQL so that "FOR UPDATE row locks and the CHECK constraint have production fidelity".

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Inventory/Services/InventoryService.php`, `backend/database/migrations/2026_07_27_080005_create_inventories_table.php`, `backend/tests/Concurrency/OversellPreventionTest.php`, `README.md`. The date is the date of the first commit that added `CreateSaleAction.php`. The original decision date is unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.

`InventoryService::applyMovement` also locks rows, but it is not on the sale path. A new code path that skips the lock order can deadlock or oversell.
