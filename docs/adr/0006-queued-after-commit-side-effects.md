# ADR-0006: Queued, after-commit side effects for sales

**Date**: 2026-07-27
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown; 2026-07-27 is the date prefix of the earliest migration file.

## Context
A sale must succeed even if mail, PDF rendering or SMS fails. The customer
stats and the recovery KPI must not be counted for a sale that was rolled back.
The code comments state the rule: data-integrity work is synchronous and
transactional, and side effects are asynchronous and after commit.

## Decision
`SaleCompleted` implements `ShouldDispatchAfterCommit`. Three listeners
implement `ShouldQueue`: `UpdateCustomerPurchaseStats`, `CreditRecoveryKpi` and
`SendInvoice`. The queue worker runs them on Redis.

## Alternatives Considered
### Alternative 1: Side effects inside the sale transaction
- **Pros**: Simple. All or nothing.
- **Cons**: A slow mail server holds the locks. A mail failure can roll back the sale.
- **Why not**: The code comment in `CreateSaleAction` says side effects are never inside the transaction.

### Alternative 2: Synchronous side effects after commit, without a queue
- **Pros**: No worker to run.
- **Cons**: The HTTP request waits for PDF and mail.
- **Why not**: (inferred) The `SendInvoice` listener is queued to keep requests fast. The README mentions the queue worker.

## Consequences
### Positive
- A failed mail does not fail the sale.
- Recovery credit and invoice work do not block the POS.
### Negative
- Eventual consistency: customer stats and KPI update a moment later.
- Worker code is cached. A deploy needs `docker compose restart queue` (`README.md`).
### Risks
- Failed queued jobs have no handler in the code (TODO: verify). A lost job means a missed invoice or KPI.
