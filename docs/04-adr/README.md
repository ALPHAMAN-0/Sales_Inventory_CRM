# Architecture Decision Records

This folder records the significant technical decisions of Sales Inventory CRM in the [MADR](https://adr.github.io/madr/) format: one file per decision, numbered, never deleted. Format: [template.md](template.md).

| ADR | Title | Status | Date |
|-----|-------|--------|------|
| [0001](0001-use-markdown-architectural-decision-records.md) | Use Markdown Architectural Decision Records | accepted | 2026-12-05 |
| [0002](0002-modular-monolith-laravel-api-react-spa.md) | Modular monolith with a Laravel API and a React SPA | accepted | 2026-07-27 |
| [0003](0003-pessimistic-locking-and-check-constraint-for-stock.md) | Pessimistic row locks and a CHECK constraint for stock | accepted | 2026-07-27 |
| [0004](0004-sanctum-cookie-auth-and-token-abilities.md) | Sanctum cookie auth for the SPA and token abilities for the store feed | accepted | 2026-07-27 |
| [0005](0005-append-only-ledgers-with-rebuildable-counters.md) | Append-only ledgers with rebuildable counters | accepted | 2026-07-27 |
| [0006](0006-queued-after-commit-side-effects.md) | Queued, after-commit side effects for sales | accepted | 2026-07-27 |
| [0007](0007-gap-free-per-branch-invoice-numbers.md) | Gap-free invoice numbers per branch and year from a locked sequence table | accepted | 2026-07-27 |

The dates of ADR-0002 to ADR-0007 are the dates of the earliest commits that add the code each decision shapes. They are not confirmed decision dates.

## Adding a decision

1. Copy [template.md](template.md) to the next free number: `NNNN-short-title.md`.
2. Fill it in with `status: proposed`, and put it in the same commit (or pull request) as the code change.
3. Set `status: accepted` when the change is merged. Add a row to this table and to [arc42 §9](../02-arc42/09-architecture-decisions.md).
4. To change an accepted decision, write a new ADR and set the old one to `superseded by ADR-NNNN`. Do not edit the old ADR's content.
