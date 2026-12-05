# 9. Architecture decisions

Each decision is recorded as an ADR in the [ADR index](../04-adr/README.md). This table lists them all. Every record is `accepted`, and none has been superseded.

**Evidence:** `docs/04-adr/`

| ADR | Title | Status | Date |
|-----|-------|--------|------|
| [0001](../04-adr/0001-use-markdown-architectural-decision-records.md) | Use Markdown Architectural Decision Records | accepted | 2026-12-05 |
| [0002](../04-adr/0002-modular-monolith-laravel-api-react-spa.md) | Modular monolith with a Laravel API and a React SPA | accepted | 2026-07-27 |
| [0003](../04-adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) | Pessimistic row locks and a CHECK constraint for stock | accepted | 2026-07-27 |
| [0004](../04-adr/0004-sanctum-cookie-auth-and-token-abilities.md) | Sanctum cookie auth for the SPA and token abilities for the store feed | accepted | 2026-07-27 |
| [0005](../04-adr/0005-append-only-ledgers-with-rebuildable-counters.md) | Append-only ledgers with rebuildable counters | accepted | 2026-07-27 |
| [0006](../04-adr/0006-queued-after-commit-side-effects.md) | Queued, after-commit side effects for sales | accepted | 2026-07-27 |
| [0007](../04-adr/0007-gap-free-per-branch-invoice-numbers.md) | Gap-free invoice numbers per branch and year from a locked sequence table | accepted | 2026-07-27 |

The dates of ADR-0002 to ADR-0007 are the date of the earliest commit that adds the code the decision shapes. They are not confirmed decision dates. ADR-0001 is dated by the commit that added the ADR folder.
