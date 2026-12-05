# 1. Introduction and goals

Sales Inventory CRM is a back office for a retail business with several branches. It records sales without overselling stock. It keeps purchase history per customer, finds customers who have stopped buying, and hands them to employees for recovery. An employee earns KPI points when a recovered customer buys again.

**Evidence:** `README.md`, `backend/app/Domain/Catalog/`, `backend/app/Domain/Crm/`, `backend/app/Domain/Sales/`

## Requirements overview

Key features, in short. The full list with IDs and status is in the [RTM](../05-rtm/README.md).

- Product catalogue with a unique SKU, a price and stock per branch.
- Point-of-sale checkout that writes a sale with line items and an invoice number (`FR-03`).
- Append-only stock ledger for every stock change (`FR-05`).
- Lost-customer detection with a configurable threshold, 90 days by default (`FR-08`).
- Admin assignment of a lost customer to one employee (`FR-09`).
- KPI credit, once per recovery, when an assigned customer buys again (`FR-10`).
- Re-engagement offers by email, and by SMS when Vonage is configured (`FR-11`).
- Invoice email with a PDF attachment after a sale (`FR-12`).
- Read-only product feed for a third-party store, behind a token with the `store:read` ability (`FR-14`).
- React single-page app for the POS, products, sales, customers, lost customers and KPI pages (`FR-21`).

## Quality goals

| Priority | Quality goal (ISO 25010) | Motivation | Requirement |
|----------|--------------------------|------------|-------------|
| 1 | Reliability: stock is never negative, even under concurrent sales | Stated in the README as the main correctness rule. Row locks and a database `CHECK` enforce it. | NFR-01, NFR-02 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| 2 | Functional correctness: a recovered customer credits KPI once only | Stated in the README. A unique key and a locked assignment enforce it. | FR-10 ([RTM](../05-rtm/README.md#functional-requirements)) |
| 3 | Functional correctness: past sales keep their prices | Price snapshot on each sale item (`unit_price`). | FR-06 ([RTM](../05-rtm/README.md#functional-requirements)) |
| 4 | Reliability: a failed side effect does not fail the sale | Motivation (inferred) from the code comments on after-commit listeners. | NFR-03 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| 5 | Portability: the whole stack starts with one Docker Compose command | Stated in the README. The Docker-only prerequisite is the main reason (inferred). | NFR-05 ([RTM](../05-rtm/README.md#non-functional-requirements)) |

## Stakeholders

| Role | Expectation |
|------|-------------|
| Admin | Manages products, assigns lost customers, runs re-engagement campaigns, sees KPI results. |
| Employee | Records sales, views customers and their own KPI. |
| Store integrator | Reads the product feed with a `store:read` token. This is an external client, not a user of the web app. |
| Developer | Runs, tests and extends the system. |
| Operator | Starts the Docker Compose stack and runs migrations and seeders (inferred: no production hosting is in the repository). |
