---
status: accepted
date: 2026-07-27
decision-makers: project maintainers
---

# Queued, after-commit side effects for sales

## Context and Problem Statement

A sale must succeed even if mail, PDF rendering or SMS fails. Customer statistics and the recovery KPI must not count a sale that was rolled back. The code comments state the rule: data-integrity work is synchronous and transactional, and side effects are asynchronous and run after commit. How should side effects of a sale be run?

## Decision Drivers

* A failed mail must not fail the sale.
* A slow mail server must not hold the stock locks.
* A rolled-back sale must not change customer or KPI data.

## Considered Options

* Queued listeners on an after-commit event
* Side effects inside the sale transaction
* Synchronous side effects after commit, without a queue

## Decision Outcome

Chosen option: "Queued listeners on an after-commit event", because the sale commits first, and the slow or failing work runs later on the queue without holding locks or failing the sale.

### Consequences

* Good, because a failed mail does not fail the sale.
* Good, because recovery credit and invoice work do not block the POS.
* Bad, because customer statistics and KPI update a moment later (eventual consistency).
* Bad, because a worker must run, and worker code is cached until the worker restarts (`docker compose restart queue`, README).

### Confirmation

`SaleCompleted` implements `ShouldDispatchAfterCommit` (`backend/app/Domain/Sales/Events/SaleCompleted.php`). `UpdateCustomerPurchaseStats`, `CreditRecoveryKpi` and `SendInvoice` implement `ShouldQueue`. The event is dispatched after the transaction in `CreateSaleAction`. `backend/tests/Feature/Sales/SaleCompletedAfterCommitTest.php` checks the dispatch.

## Pros and Cons of the Options

### Side effects inside the sale transaction

* Good, because it is simple and all or nothing.
* Bad, because a slow mail server holds the locks, and a mail failure can roll back the sale.
* The code comment in `CreateSaleAction` says side effects are never inside the transaction.

### Synchronous side effects after commit, without a queue

* Good, because no worker needs to run.
* Bad, because the HTTP request waits for PDF rendering and mail (inferred). The `SendInvoice` listener is queued to keep requests fast.

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `backend/app/Domain/Sales/Events/SaleCompleted.php`, `backend/app/Providers/EventServiceProvider.php`, `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Sales/Listeners/SendInvoice.php`, `backend/tests/Feature/Sales/SaleCompletedAfterCommitTest.php`. The date is the date of the first commit that added `SaleCompleted.php`. The original decision date is unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.

Failed queued jobs have no handler in the code. A lost job means a missed invoice or KPI credit (see [arc42 §11](../02-arc42/11-risks-and-technical-debt.md), R-13).
