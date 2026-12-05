# C4 Level 3: Component, inside the Laravel API

This diagram opens the Laravel API container. It shows its main components and how a sale flows through them. It is for developers. The frontend has no component diagram in this set: its blocks are listed in [arc42 §5](../02-arc42/05-building-block-view.md#frontend-blocks).

```mermaid
flowchart TB
    spa["<b>React SPA</b><br/>[Container: React]"]
    queue["<b>Queue Worker</b><br/>[Container: Laravel queue]"]
    db[("<b>MySQL Database</b><br/>[Container: MySQL 8]")]
    redis[("<b>Redis</b><br/>[Container: Redis 7]")]

    subgraph apiBoundary ["Laravel API [Container: PHP 8.4, Laravel 13]"]
        routes["<b>HTTP Controllers</b><br/>[Component: Laravel controllers and form requests]<br/>Versioned JSON endpoints under /api/v1"]
        policies["<b>Authorization Policies</b><br/>[Component: Laravel policies and spatie roles]<br/>Admin and employee rules"]
        feed["<b>Store Feed Controller</b><br/>[Component: Laravel controller]<br/>Read-only product feed with cache"]
        sales["<b>Sales Module</b><br/>[Component: CreateSaleAction]<br/>Records a sale in one transaction and dispatches SaleCompleted"]
        inventory["<b>Inventory Module</b><br/>[Component: InventoryService]<br/>Stock per branch, stock ledger and rebuilds"]
        crm["<b>Crm Module</b><br/>[Component: services and actions]<br/>Lifecycle, assignments, KPI and re-engagement"]
        catalog["<b>Catalog Module</b><br/>[Component: Eloquent models and resources]<br/>Products and their API resources"]
        support["<b>Support Module</b><br/>[Component: models and repository]<br/>Branches and runtime settings"]
        console["<b>Console Commands</b><br/>[Component: Artisan commands]<br/>customers:detect-lost, inventory:rebuild, kpi:rebuild, test:record-sale"]
    end

    spa -->|"Calls endpoints such as POST /sales<br/>[JSON/HTTPS]"| routes
    routes -->|"Checks the caller with<br/>[Laravel gates]"| policies
    routes -->|"Delegates a sale to"| sales
    routes -->|"Delegates the feed to"| feed
    feed -->|"Reads products through"| catalog
    sales -->|"Locks and decrements stock through"| inventory
    sales -->|"Reads product prices from"| catalog
    sales -->|"Reads branch data from"| support
    sales -->|"Dispatches SaleCompleted to"| crm
    crm -->|"Reads settings from"| support
    console -->|"Runs rebuilds and detection through"| inventory
    console -->|"Runs detection through"| crm
    sales -->|"Reads and writes using<br/>[SQL]"| db
    inventory -->|"Reads and writes using<br/>[SQL]"| db
    crm -->|"Reads and writes using<br/>[SQL]"| db
    feed -->|"Caches the feed in<br/>[Redis protocol]"| redis
    sales -->|"Queues SaleCompleted listeners on<br/>[Redis protocol]"| redis
    queue -->|"Runs queued listeners of"| crm

    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4component fill:#85bbf0,stroke:#5d82a8,color:#000000
    class spa,queue c4container
    class db,redis c4container
    class routes,policies,feed,sales,inventory,crm,catalog,support,console c4component
    style apiBoundary fill:none,stroke:#444444,stroke-dasharray:5 5
```

## Elements

| Element | Type | Technology | Responsibility | Source path |
|---------|------|------------|----------------|-------------|
| HTTP Controllers | Component | Laravel controllers, form requests, resources | Versioned JSON endpoints, validation and responses | `backend/app/Http/Controllers/Api/V1/` |
| Authorization Policies | Component | Laravel policies, spatie roles | Admin and employee rules for products, customers and sales | `backend/app/Policies/` |
| Store Feed Controller | Component | Laravel controller with cache | Read-only feed for the third-party store | `backend/app/Http/Controllers/Api/V1/Store/` |
| Sales Module | Component | `CreateSaleAction`, `InvoiceNumberGenerator`, `SendInvoice` | Sale transaction, invoice number, price snapshot, invoice mail | `backend/app/Domain/Sales/` |
| Inventory Module | Component | `InventoryService`, `StockMovement` | Stock per branch, ledger rows and rebuilds | `backend/app/Domain/Inventory/` |
| Crm Module | Component | Services, actions and listeners | Customer lifecycle, lost detection, assignments, KPI and re-engagement | `backend/app/Domain/Crm/` |
| Catalog Module | Component | Eloquent models and resources | Products and the feed resource | `backend/app/Domain/Catalog/` |
| Support Module | Component | Branch model, `SettingsRepository` | Branches and runtime settings | `backend/app/Domain/Support/` |
| Console Commands | Component | Artisan commands | Lost detection, rebuilds and the race-test helper | `backend/app/Console/Commands/` |

## Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| HTTP Controllers | Authorization Policies | Check that the caller may act | Laravel gates |
| HTTP Controllers | Sales Module | Delegate a sale | PHP call |
| Sales Module | Inventory Module | Lock and decrement stock in one transaction | PHP call, SQL locks |
| Sales Module | Crm Module | Sale completed, handled after commit | `SaleCompleted` event, queued |
| Store Feed Controller | Redis | Cache the feed for `CRM_STORE_CACHE_TTL` seconds | Redis protocol |

**Evidence:** `backend/routes/api.php`, `backend/app/Providers/EventServiceProvider.php`, `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Inventory/Services/InventoryService.php`, `backend/app/Domain/Crm/Services/CustomerLifecycleService.php`, `backend/app/Console/Commands/`
