# 6. Runtime view

Four scenarios show the main behaviour. Each one names the code it follows, and the participant names match the C4 Level 2 and Level 3 pages.

**Evidence:** `backend/routes/api.php`, `backend/app/Http/Controllers/Api/V1/SaleController.php`, `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Crm/Services/KpiService.php`, `backend/routes/console.php`, `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`

## 6.1 Record a sale (POS checkout)

A cashier completes a sale on the POS page. The sale is written in one transaction, and the response is sent before any side effect runs.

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
        Act-->>API: SaleCompleted dispatched after commit
        API-->>SPA: 201 with sale
    end
```

Notable points:

- Every line is checked before any stock changes. All shortages are returned together in one 409 response (`backend/app/Domain/Inventory/Exceptions/InsufficientStockException.php`).
- The SPA maps the 409 to shortage messages (`frontend/src/lib/api-client.ts`).
- The invoice number comes from a locked sequence row inside the same transaction (`backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`).

## 6.2 Purchase by a recovered customer (KPI credit)

After commit, three queued listeners run for the `SaleCompleted` event.

```mermaid
sequenceDiagram
    participant Act as CreateSaleAction
    participant Q as Redis queue
    participant W as Queue worker
    participant DB as MySQL
    Act->>Q: SaleCompleted dispatched after commit
    Q->>W: UpdateCustomerPurchaseStats
    W->>DB: Recompute totals and set customer from lost to recovered or active
    Q->>W: CreditRecoveryKpi
    W->>DB: Lock open assignment and set it recovered
    W->>DB: Insert KPI event and increment employee kpi_score
    Q->>W: SendInvoice
    W->>DB: Load sale with relations
    W-->>W: Render invoice PDF and send mail
```

Notable points:

- The customer-status listener and the KPI listener do not depend on each other. Both check the assignment state, so the result is the same in any order (`backend/app/Domain/Crm/Services/CustomerLifecycleService.php`).
- A second purchase finds no open assignment and credits nothing (`backend/app/Domain/Crm/Services/KpiService.php`). A unique key on `kpi_events.assignment_id` is the last guard.
- `SendInvoice` skips the email when the customer has no email address. It logs nothing in that case (`backend/app/Domain/Sales/Listeners/SendInvoice.php`).

## 6.3 Daily lost-customer detection

```mermaid
sequenceDiagram
    participant S as Scheduler at 01:00
    participant C as customers detect-lost
    participant R as SettingsRepository
    participant DB as MySQL
    S->>C: Run daily without overlap
    C->>R: Read lost_customer_threshold_days
    R-->>C: Setting, or config default 90
    C->>DB: Select active customers with last purchase before cutoff
    loop Each chunk of 500
        C->>DB: Set status to lost
        C->>C: Dispatch CustomerMarkedLost
    end
```

Source: `backend/routes/console.php`, `backend/app/Console/Commands/DetectLostCustomers.php`, `backend/app/Domain/Support/Repositories/SettingsRepository.php`. The schedule runs in the `scheduler` container (`docker-compose.yml`).

## 6.4 Store feed request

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

Notable points:

- The route is limited to 60 requests per minute per token or IP (`backend/app/Providers/AppServiceProvider.php`).
- A single product is at `GET /api/v1/store/products/{sku}`. It returns 404 when the SKU is unknown or inactive (`ProductFeedController::show`).
- The 401 and 403 codes come from Sanctum and the `ability` middleware alias (`backend/bootstrap/app.php`). No test checks the exact status codes.
