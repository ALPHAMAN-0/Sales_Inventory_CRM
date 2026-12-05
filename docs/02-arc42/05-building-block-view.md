# 5. Building block view

The system is one deployable Laravel application with a separate React build, plus the database and the cache. Diagrams are in the C4 model, and this section names the building blocks and their source folders.

**Evidence:** `backend/app/`, `backend/routes/`, `backend/database/`, `frontend/src/`, `docker-compose.yml`

## Level 1: whole system

Diagram: [C4 Level 2: Container](../03-c4-model/02-container.md).

| Building block | Responsibility | Source path |
|----------------|----------------|-------------|
| React SPA | Screens for login, POS, products, sales, customers, lost customers and KPI. | `frontend/src/` |
| Laravel HTTP layer | Routes, controllers, form requests, JSON resources and auth middleware. | `backend/app/Http/`, `backend/routes/api.php` |
| Domain modules | Business rules, transactions, locks, events and listeners. | `backend/app/Domain/` |
| Policies and providers | Admin and employee rules, rate limiters, policy and event mapping. | `backend/app/Policies/`, `backend/app/Providers/` |
| Console commands | Lost detection, stock and KPI rebuilds, and a helper that records a sale from the command line for race testing. | `backend/app/Console/Commands/` |
| Database schema | Migrations, seeders and factories. | `backend/database/` |
| Invoice view | Blade template rendered to PDF for the invoice email and download. | `backend/resources/views/invoices/invoice.blade.php` |
| Container setup | Dockerfile, entrypoint, nginx and MySQL init scripts. | `docker/`, `docker-compose.yml` |
| Static site | One landing page for the project. It is not used by the application. | `site/index.html` |

## Level 2: domain modules

Diagram: [C4 Level 3: Component](../03-c4-model/03-component.md).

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
| Catalog | Product model and API resources, including the store feed resource. | `backend/app/Domain/Catalog/Models/Product.php`, `backend/app/Domain/Catalog/Resources/ProductFeedResource.php` | Nothing in the domain |
| Inventory | Stock per branch, the stock ledger, rebuilds, and the shortage exception. | `backend/app/Domain/Inventory/Services/InventoryService.php`, `backend/app/Domain/Inventory/Models/StockMovement.php` | Catalog, Support |
| Sales | Records a sale, invoice numbers, price snapshot and invoice mail. | `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`, `backend/app/Domain/Sales/Listeners/SendInvoice.php` | Inventory, Catalog, Crm (through the event) |
| Crm | Customer lifecycle, lost detection, assignments, KPI and re-engagement. | `backend/app/Domain/Crm/Services/KpiService.php`, `backend/app/Domain/Crm/Services/CustomerLifecycleService.php`, `backend/app/Domain/Crm/Actions/AssignCustomerAction.php` | Sales (through the event), Support |
| Support | Branches and runtime settings. | `backend/app/Domain/Support/Models/Branch.php`, `backend/app/Domain/Support/Repositories/SettingsRepository.php` | Nothing in the domain |

The Sales and Crm modules are linked only through the `SaleCompleted` event and its listeners (`backend/app/Providers/EventServiceProvider.php`). Domain boundaries are folders, not enforced module boundaries (see [ADR-0002](../04-adr/0002-modular-monolith-laravel-api-react-spa.md)).

## Frontend blocks

| Block | Responsibility | Source path |
|-------|----------------|-------------|
| App shell | Providers, route guards, layout and branch switcher. | `frontend/src/app/` |
| Feature modules | One folder per domain: auth, branches, crm, customers, kpi, products, sales. | `frontend/src/features/` |
| API client | Axios client with cookies, CSRF priming, one retry after 419, and error mapping. | `frontend/src/lib/api-client.ts` |
| Stores | Zustand stores for the branch, the POS cart and toasts. | `frontend/src/stores/` |
| UI kit | Shared components such as Button, Table, Modal and Pagination. | `frontend/src/components/ui/` |
| Types | TypeScript types that mirror the API resources. | `frontend/src/types/api.ts` |
