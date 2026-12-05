# Requirements traceability matrix

Prepared on 2026-12-05 by reading the code, config and README. No test was run.

## 1. Sources and legend

**Sources.** Requirements come from `README.md` (features and demo steps) and
from `Inferred from code` where the code shows a behaviour that the README
does not list. Each row names its source.

**Status legend**

| Status | Meaning |
|--------|---------|
| `Implemented` | The code does what the requirement says. |
| `Partial` | Some of the requirement is in the code, and part is missing or only in the UI. |
| `Not implemented` | Described in the docs, but missing in the code. |
| `Unverified` | Cannot be decided from static reading. |

Design links point to the arc42 sections and ADRs in this docs set.

## 2. Functional requirements

| ID | Requirement | Source | Design (arc42 / ADR) | Implementation | Verification | Status |
|----|-------------|--------|----------------------|----------------|--------------|--------|
| FR-01 | Catalog of products with name, unique SKU, price and active flag. | `README.md` | [§5](../architecture/05-building-block-view.md) | `backend/app/Http/Controllers/Api/V1/ProductController.php`, `backend/app/Domain/Catalog/Models/Product.php` | None (no automated test) | Implemented |
| FR-02 | Admin creates, updates and deletes products. | Inferred from code | [§8](../architecture/08-crosscutting-concepts.md) | `backend/app/Policies/ProductPolicy.php`, `backend/app/Http/Requests/Product/StoreProductRequest.php` | None (no automated test) | Implemented |
| FR-03 | Record a sale with line items and a per-branch invoice number. | `README.md` | [§6](../architecture/06-runtime-view.md), [ADR-0003](../adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) | `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Http/Controllers/Api/V1/SaleController.php`, `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php` | None (no automated test for invoice numbers) | Implemented |
| FR-04 | Reject a sale when any line exceeds stock, and list the shortages (409). | `README.md` | [§6](../architecture/06-runtime-view.md), [ADR-0003](../adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) | `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Inventory/Exceptions/InsufficientStockException.php` | `backend/tests/Concurrency/OversellPreventionTest.php` | Implemented |
| FR-05 | Deduct stock on each sale and write a signed stock ledger row. | `README.md` | [ADR-0005](../adr/0005-append-only-ledgers-with-rebuildable-counters.md) | `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Inventory/Models/StockMovement.php` | `backend/tests/Feature/Inventory/StockLedgerTest.php` | Implemented |
| FR-06 | Store the unit price on each sale item. Later price changes do not change it. | `README.md` | [§8](../architecture/08-crosscutting-concepts.md) | `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Sales/Models/SaleItem.php` | `backend/tests/Feature/Sales/PriceSnapshotTest.php` | Implemented |
| FR-07 | Keep purchase history and totals per customer (orders, spend, first and last purchase). | `README.md` | [§5](../architecture/05-building-block-view.md) | `backend/app/Domain/Crm/Services/CustomerLifecycleService.php`, `backend/app/Domain/Crm/Listeners/UpdateCustomerPurchaseStats.php`, `backend/app/Http/Controllers/Api/V1/CustomerController.php` | None (no automated test) | Implemented |
| FR-08 | Flag active customers as lost after a configurable number of days (default 90). Run daily. | `README.md` | [§6](../architecture/06-runtime-view.md) | `backend/app/Console/Commands/DetectLostCustomers.php`, `backend/routes/console.php` | `backend/tests/Feature/Crm/DetectLostCustomersTest.php` | Implemented |
| FR-09 | Admin assigns a lost customer to one employee. Only one open assignment at a time. | `README.md` | [§6](../architecture/06-runtime-view.md) | `backend/app/Domain/Crm/Actions/AssignCustomerAction.php`, `backend/app/Http/Controllers/Api/V1/Crm/AssignmentController.php`, `backend/app/Policies/CustomerPolicy.php` | `backend/tests/Feature/Auth/CustomerAssignmentPolicyTest.php` | Implemented |
| FR-10 | Credit the assigned employee once when the customer buys again. | `README.md` | [§6](../architecture/06-runtime-view.md), [§10](../architecture/10-quality-requirements.md) | `backend/app/Domain/Crm/Services/KpiService.php`, `backend/app/Domain/Crm/Listeners/CreditRecoveryKpi.php` | `backend/tests/Feature/Crm/KpiRecoveryIdempotencyTest.php` | Implemented |
| FR-11 | Send re-engagement offers by email and a database audit row. Add SMS when Vonage is configured. | `README.md` | [§5](../architecture/05-building-block-view.md) | `backend/app/Domain/Crm/Notifications/ReengagementOffer.php`, `backend/app/Http/Controllers/Api/V1/Crm/CampaignController.php` | None (no automated test; SMS path unverified) | Implemented |
| FR-12 | Email an invoice with a PDF attachment after a sale. Queued. | `README.md` | [§6](../architecture/06-runtime-view.md), [ADR-0006](../adr/0006-queued-after-commit-side-effects.md) | `backend/app/Domain/Sales/Listeners/SendInvoice.php`, `backend/app/Domain/Sales/Mail/InvoiceMail.php`, `backend/resources/views/invoices/invoice.blade.php` | None (`SaleCompletedAfterCommitTest` checks dispatch only) | Implemented |
| FR-13 | Download the invoice PDF for a sale. | Inferred from code | [§5](../architecture/05-building-block-view.md) | `backend/app/Http/Controllers/Api/V1/SaleController.php` | None (no automated test) | Implemented |
| FR-14 | Read-only product feed for a store token with `store:read`. Shows only `sku`, `name`, `price`, `available_stock`. | `README.md` | [§4](../architecture/04-solution-strategy.md), [ADR-0004](../adr/0004-sanctum-cookie-auth-and-token-abilities.md) | `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`, `backend/app/Domain/Catalog/Resources/ProductFeedResource.php`, `backend/routes/api.php` | `backend/tests/Feature/Ecommerce/ProductFeedTest.php` | Implemented |
| FR-15 | Sign in and sign out with the SPA session. Show the current user. | `README.md` | [§8](../architecture/08-crosscutting-concepts.md), [ADR-0004](../adr/0004-sanctum-cookie-auth-and-token-abilities.md) | `backend/app/Http/Controllers/Api/V1/Auth/AuthController.php`, `backend/bootstrap/app.php`, `frontend/src/features/auth/LoginPage.tsx` | None (no automated test) | Implemented |
| FR-16 | Role-based access for `admin` and `employee`. | `README.md` | [§8](../architecture/08-crosscutting-concepts.md) | `backend/app/Policies/SalePolicy.php`, `backend/app/Policies/CustomerPolicy.php`, `backend/app/Policies/ProductPolicy.php`, `backend/database/seeders/RolePermissionSeeder.php` | `backend/tests/Feature/Auth/CustomerAssignmentPolicyTest.php` (assign only) | Implemented |
| FR-17 | List, create and view customers. | `README.md` | [§5](../architecture/05-building-block-view.md) | `backend/app/Http/Controllers/Api/V1/CustomerController.php`, `frontend/src/features/customers/CustomersPage.tsx` | None (no automated test) | Implemented |
| FR-18 | Admin page that lists lost customers. Restricted to admin. | `README.md` | [§8](../architecture/08-crosscutting-concepts.md), [§11](../architecture/11-risks-and-technical-debt.md) | `backend/app/Http/Controllers/Api/V1/Crm/LostCustomerController.php`, `frontend/src/features/crm/LostCustomersPage.tsx`, `frontend/src/app/RoleRoute.tsx` | None (no automated test) | Partial: the admin rule is only in the SPA (risk R-02) |
| FR-19 | Branch list and branch switcher. Stock and sales per branch. | `README.md` | [§5](../architecture/05-building-block-view.md) | `backend/app/Http/Controllers/Api/V1/BranchController.php`, `frontend/src/stores/branch-store.ts`, `frontend/src/app/layout/BranchSwitcher.tsx` | None (no automated test) | Implemented |
| FR-20 | KPI leaderboard and employee detail page. | `README.md` | [§5](../architecture/05-building-block-view.md) | `backend/app/Http/Controllers/Api/V1/KpiDashboardController.php`, `frontend/src/features/kpi/KpiDashboardPage.tsx`, `frontend/src/features/kpi/EmployeeKpiPage.tsx` | None (no automated test) | Implemented |
| FR-21 | Point-of-sale screen to build a cart and complete a sale. | `README.md` | [§5](../architecture/05-building-block-view.md) | `frontend/src/features/sales/PosPage.tsx`, `frontend/src/stores/cart-store.ts` | None (no automated test) | Implemented |
| FR-22 | Rebuild cached stock and KPI counters from their ledgers. | `README.md` | [ADR-0005](../adr/0005-append-only-ledgers-with-rebuildable-counters.md) | `backend/app/Console/Commands/RebuildInventory.php`, `backend/app/Console/Commands/RebuildKpi.php`, `backend/app/Domain/Inventory/Services/InventoryService.php`, `backend/app/Domain/Crm/Services/KpiService.php` | None (no automated test for the commands) | Implemented |

## 3. Non-functional requirements

| ID | Requirement | Source | Design (arc42 / ADR) | Implementation | Verification | Status |
|----|-------------|--------|----------------------|----------------|--------------|--------|
| NFR-01 | Two concurrent sales of the last unit cannot both succeed. | `README.md` | [§10](../architecture/10-quality-requirements.md), [ADR-0003](../adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) | `backend/app/Domain/Sales/Actions/CreateSaleAction.php` | `backend/tests/Concurrency/OversellPreventionTest.php` | Implemented |
| NFR-02 | The database rejects negative stock even if the application has a bug. | `README.md` | [ADR-0003](../adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) | `backend/database/migrations/2026_07_27_080005_create_inventories_table.php` | `backend/tests/Concurrency/OversellPreventionTest.php` | Implemented |
| NFR-03 | Side effects of a sale run only after the transaction commits. | `README.md` | [§6](../architecture/06-runtime-view.md), [ADR-0006](../adr/0006-queued-after-commit-side-effects.md) | `backend/app/Domain/Sales/Events/SaleCompleted.php`, `backend/app/Providers/EventServiceProvider.php` | `backend/tests/Feature/Sales/SaleCompletedAfterCommitTest.php` | Implemented |
| NFR-04 | API rate limits: 120 requests per minute for SPA routes, 60 for the store feed. | `README.md` | [§10](../architecture/10-quality-requirements.md) | `backend/app/Providers/AppServiceProvider.php`, `backend/routes/api.php` | None (no automated test) | Implemented |
| NFR-05 | The full stack starts with one Docker Compose command. | `README.md` | [§7](../architecture/07-deployment-view.md) | `docker-compose.yml`, `docker/php/entrypoint.sh` | None (manual check described in `README.md`) | Implemented |
| NFR-06 | The store feed is cached for a configurable time. | `README.md` | [§8](../architecture/08-crosscutting-concepts.md) | `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`, `backend/config/crm.php` | None (no cache test) | Implemented |

## 4. Coverage summary

- Requirements: 28 in total, 22 functional (FR) and 6 non-functional (NFR).
- With automated tests: 11 (8 FR and 3 NFR).
- Implemented without an automated test: 16.
- Partial: 1 (FR-18).
- Not implemented: 0 among the rows above. See the gap list for documented items that are missing.
- Unverified: 0 rows. SMS delivery (FR-11) is the one path that could not be checked.

The test suite has 16 test cases in 8 files (`backend/tests/`). Count from
the source. No test was run.

## 5. Gaps

**Requirements without automated tests** (listed by ID):
FR-01, FR-02, FR-03 (invoice numbers), FR-07, FR-11, FR-12, FR-13, FR-15,
FR-17, FR-18, FR-19, FR-20, FR-21, FR-22, NFR-04, NFR-05, NFR-06.

**Documented features missing from the code:**

- Stock adjustment screen or endpoint. `README.md` says there is none yet. Demo
  stock is set with tinker or SQL.
- The `contacted` and `expired` assignment states exist in
  `backend/app/Domain/Crm/Enums/AssignmentStatus.php`, but no code sets them.

**Partial requirements:**

- FR-18. The lost-customer list is restricted to admin in the browser only.
  See [risk R-02](../architecture/11-risks-and-technical-debt.md).
