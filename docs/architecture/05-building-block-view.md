# 5. Building block view

## Level 1: system

```mermaid
flowchart TD
    spa["React SPA frontend"] -->|"JSON API"| http["Laravel HTTP layer"]
    http --> domain["Domain modules"]
    console["Artisan commands"] --> domain
    domain --> db[("MySQL")]
    domain --> redis[("Redis")]
    queue["Queue worker"] --> domain
    queue --> redis
    queue -->|"mail"| smtp["SMTP mail"]
```

| Block | Responsibility | Source path |
|-------|----------------|-------------|
| React SPA | Screens for login, POS, products, sales, customers, lost customers, KPI. | `frontend/src/` |
| Laravel HTTP layer | Routes, controllers, form requests, JSON resources, auth middleware. | `backend/app/Http/`, `backend/routes/api.php` |
| Domain modules | Business rules, transactions, locks, events and listeners. | `backend/app/Domain/` |
| Artisan commands | Lost detection, ledger rebuilds, race-test helper. | `backend/app/Console/Commands/` |
| Policies | Admin and employee rules for products, customers and sales. | `backend/app/Policies/` |
| Providers | Registers policies, rate limiters, event mapping. | `backend/app/Providers/` |
| Migrations, seeders, factories | Schema and demo data. | `backend/database/` |
| Views | Invoice template rendered to PDF. | `backend/resources/views/invoices/invoice.blade.php` |
| Static site | Single landing page, not used by the app. | `site/index.html` |

## Level 2: domain modules

```mermaid
flowchart LR
    sales["Sales"] -->|"stock lock and decrement"| inventory["Inventory"]
    sales -->|"SaleCompleted event"| crm["Crm"]
    sales -->|"product and price"| catalog["Catalog"]
    crm -->|"customer and branch lookups"| support["Support"]
    sales -->|"branch lookups"| support
```

| Module | Responsibility | Main files | Depends on |
|--------|----------------|------------|------------|
| Catalog | Product model and API resources. | `backend/app/Domain/Catalog/Models/Product.php`, `backend/app/Domain/Catalog/Resources/ProductFeedResource.php` | Nothing in the domain |
| Inventory | Stock per branch, stock ledger, non-sale stock changes, shortage exception. | `backend/app/Domain/Inventory/Services/InventoryService.php`, `backend/app/Domain/Inventory/Models/StockMovement.php` | Catalog, Support |
| Sales | Records a sale, invoice numbers, price snapshot, invoice mail. | `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`, `backend/app/Domain/Sales/Listeners/SendInvoice.php` | Inventory, Catalog, Crm (through event) |
| Crm | Customer lifecycle, lost detection, assignments, KPI, re-engagement. | `backend/app/Domain/Crm/Services/KpiService.php`, `backend/app/Domain/Crm/Services/CustomerLifecycleService.php`, `backend/app/Domain/Crm/Actions/AssignCustomerAction.php` | Sales (through event), Support |
| Support | Branches and runtime settings. | `backend/app/Domain/Support/Models/Branch.php`, `backend/app/Domain/Support/Repositories/SettingsRepository.php` | Nothing in the domain |

The Sales and Crm modules are linked only through the `SaleCompleted` event
and its listeners. Source: `backend/app/Providers/EventServiceProvider.php`.

## Frontend blocks

| Block | Responsibility | Source path |
|-------|----------------|-------------|
| App shell | Providers, route guards, layout, branch switcher. | `frontend/src/app/` |
| Feature modules | One folder per domain (auth, products, sales, customers, crm, kpi, branches). | `frontend/src/features/` |
| API client | Axios client with cookies, CSRF refresh and error mapping. | `frontend/src/lib/api-client.ts` |
| Stores | Zustand stores for the branch, the POS cart and toasts. | `frontend/src/stores/` |
| UI kit | Shared components such as Button, Table, Modal and Pagination. | `frontend/src/components/ui/` |
| Types | TypeScript mirror of the API resources. | `frontend/src/types/api.ts` |
