# 1. Introduction and goals

## Purpose

A back-office for a retail business with several branches. It records sales
without overselling stock. It keeps purchase history per customer, finds
customers who have stopped buying, and gives them to employees for recovery.
An employee earns KPI points when a recovered customer buys again.
(Source: `README.md`.)

## Key features

- Product catalog with a unique SKU, price and stock per branch.
- Point-of-sale checkout that writes a sale with line items and an invoice number.
- Append-only stock ledger for every stock change.
- Lost-customer detection with a configurable threshold (default 90 days).
- Admin assignment of lost customers to employees.
- Idempotent KPI credit when an assigned customer buys again.
- Re-engagement campaign by email, and by SMS when Vonage is configured.
- Invoice email with a PDF attachment, sent after a purchase.
- Read-only e-commerce feed for a third-party store, behind an API token.
- React SPA for POS, products, sales, customers, lost customers and KPI pages.

## Top quality goals

1. **Correctness of stock.** Stock never goes below zero, even under concurrent sales. See [10](10-quality-requirements.md).
2. **Exactly-once recovery credit.** A recovered customer credits KPI once only.
3. **Integrity of history.** Prices and totals of past sales do not change.
4. **Clear separation of synchronous and deferred work.** Data-integrity work runs in the request. Side effects run after commit.
5. **Easy local setup.** Docker is the only host prerequisite (`README.md`).

## Stakeholders

| Role | Interest | Source |
|------|----------|--------|
| Admin user | Manages products, assigns lost customers, runs campaigns, sees KPI | `README.md`, `backend/database/seeders/UserSeeder.php` |
| Employee user | Records sales, views customers and own KPI | `README.md`, `backend/app/Policies/SalePolicy.php` |
| Third-party store | Reads the product feed with a `store:read` token | `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php` |
| Developers | Run, test and extend the system | `CLAUDE.md`, `README.md` |
