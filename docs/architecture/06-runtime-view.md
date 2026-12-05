# 6. Runtime view

Four scenarios that show the main behaviour. Each diagram follows the code
named in its title.

## 6.1 Record a sale (POS checkout)

Source: `backend/app/Http/Controllers/Api/V1/SaleController.php`,
`backend/app/Domain/Sales/Actions/CreateSaleAction.php`,
`backend/app/Domain/Inventory/Exceptions/InsufficientStockException.php`.

```mermaid
sequenceDiagram
    actor Cashier as Cashier on POS page
    participant SPA as React SPA
    participant API as SaleController
    participant Act as CreateSaleAction
    participant DB as MySQL
    Cashier->>SPA: Complete sale
    SPA->>API: POST /api/v1/sales with customer, branch and lines
    API->>Act: execute CreateSaleData
    Act->>DB: Begin transaction
    Act->>DB: Lock inventory rows ordered by product id
    alt Any line exceeds stock
        Act->>DB: Roll back
        API-->>SPA: 409 with shortages
    else Stock is enough
        Act->>DB: Insert sale with next invoice number
        Act->>DB: Insert items with price snapshot and decrement stock
        Act->>DB: Append stock movement rows
        Act->>DB: Commit
        Act-->>API: Sale dispatched as SaleCompleted after commit
        API-->>SPA: 201 with sale
    end
```

The SPA maps a 409 to shortage messages. Source:
`frontend/src/lib/api-client.ts` (`shortages` field on `ApiError`).

## 6.2 Purchase by a recovered customer (KPI credit)

Source: `backend/app/Domain/Sales/Events/SaleCompleted.php`,
`backend/app/Providers/EventServiceProvider.php`,
`backend/app/Domain/Crm/Listeners/CreditRecoveryKpi.php`,
`backend/app/Domain/Crm/Services/KpiService.php`,
`backend/app/Domain/Crm/Services/CustomerLifecycleService.php`.

```mermaid
sequenceDiagram
    participant Act as CreateSaleAction
    participant Q as Redis queue
    participant W as Queue worker
    participant DB as MySQL
    Act->>Q: SaleCompleted dispatched after commit
    Q->>W: UpdateCustomerPurchaseStats
    W->>DB: Recompute totals, set customer from lost to recovered or active
    Q->>W: CreditRecoveryKpi
    W->>DB: Lock open assignment, set it recovered
    W->>DB: Insert KPI event and increment employee kpi_score
    Q->>W: SendInvoice
    W->>DB: Load sale with relations
    W-->>W: Render invoice PDF and send mail
```

The first two listeners do not depend on each other. Both check the
assignment state, so the result is the same in any order. A second purchase
finds no open assignment and credits nothing.

## 6.3 Daily lost-customer detection

Source: `backend/routes/console.php`,
`backend/app/Console/Commands/DetectLostCustomers.php`,
`backend/app/Domain/Support/Repositories/SettingsRepository.php`.

```mermaid
sequenceDiagram
    participant S as Scheduler at 01:00
    participant C as customers detect-lost
    participant R as SettingsRepository
    participant DB as MySQL
    S->>C: Run daily without overlap
    C->>R: Read lost_customer_threshold_days
    R-->>C: Setting or config default 90
    C->>DB: Select active customers with last purchase before cutoff
    loop Each chunk of 500
        C->>DB: Set status to lost
        C->>C: Dispatch CustomerMarkedLost
    end
```

## 6.4 E-commerce feed request

Source: `backend/routes/api.php`,
`backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`,
`backend/app/Domain/Catalog/Resources/ProductFeedResource.php`.

```mermaid
sequenceDiagram
    participant Store as Third-party store
    participant API as nginx and Laravel
    participant Sanctum as auth sanctum and ability store read
    participant Cache as Redis cache
    participant DB as MySQL
    Store->>API: GET /api/v1/store/products with Bearer token
    API->>Sanctum: Check token and ability
    alt Missing token or ability
        API-->>Store: 401 or 403
    else Allowed
        API->>Cache: Get store feed
        alt Cache miss
            API->>DB: Active products with inventory sums
            API->>Cache: Store for CRM_STORE_CACHE_TTL seconds
        end
        API-->>Store: sku, name, price, available_stock only
    end
```

Rate limit for this route is 60 requests per minute per user or IP
(`backend/app/Providers/AppServiceProvider.php`). The 401 and 403 codes follow
from Sanctum and the `ability` middleware alias in `backend/bootstrap/app.php`.
Not verified by a test for the exact status codes.
