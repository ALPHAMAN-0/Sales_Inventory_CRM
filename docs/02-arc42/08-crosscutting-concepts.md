# 8. Crosscutting concepts

These concepts apply across the modules. Each one lists how it works and the files that show it.

**Evidence:** `backend/bootstrap/app.php`, `backend/app/Policies/`, `backend/app/Http/Requests/`, `backend/app/Domain/`, `backend/config/`, `frontend/src/lib/api-client.ts`

## Authentication and authorisation

- **SPA login.** `POST /api/v1/login` checks the credentials with `Auth::attempt` and regenerates the session (`backend/app/Http/Controllers/Api/V1/Auth/AuthController.php`).
- **Sanctum stateful API.** `backend/bootstrap/app.php` calls `statefulApi()`, so the SPA sends the session cookie and the XSRF header (`frontend/src/lib/api-client.ts`, `backend/config/sanctum.php`).
- **Store feed.** A Sanctum token with the `store:read` ability. The `ability` middleware alias checks it (`backend/routes/api.php`).
- **Roles.** `admin` and `employee`, through `spatie/laravel-permission` (`backend/config/permission.php`, `backend/database/seeders/RolePermissionSeeder.php`).
- **Policies.** `ProductPolicy` allows create, update and delete for admins only. `CustomerPolicy::assign` allows admins only. `SalePolicy::create` allows admins and employees. The policies are registered in `backend/app/Providers/AppServiceProvider.php`.
- **Staff gate.** Every business route needs the `admin` or `employee` role (`role:admin|employee` in `backend/routes/api.php`). A token without a role, such as the store feed token, gets `403`.
- **Login limit.** Five tries per minute for one email and address, and 20 per minute for one address (`RateLimiter::for('login')` in `backend/app/Providers/AppServiceProvider.php`).
- **Gaps.** Read endpoints do not separate admins from employees. The customer and lost-customer lists are one example. See [§11](11-risks-and-technical-debt.md), risks R-01 and R-02.
- **Frontend guards.** `ProtectedRoute` and `RoleRoute` hide pages from users who should not see them. These guards are not a security boundary (`frontend/src/app/`).

## Validation

Form requests validate input and call policies in `authorize()`. Examples: `backend/app/Http/Requests/Sale/StoreSaleRequest.php`, `backend/app/Http/Requests/Crm/AssignCustomerRequest.php`, `backend/app/Http/Requests/Auth/LoginRequest.php`. Business rules, such as "only a lost customer can be assigned" and "one open assignment at a time", throw `ValidationException` in `backend/app/Domain/Crm/Actions/AssignCustomerAction.php`.

## Error handling

- API routes always return JSON errors (`backend/bootstrap/app.php`, `shouldRenderJsonWhen`).
- A stock shortage returns 409 with the list of shortages (`backend/app/Domain/Inventory/Exceptions/InsufficientStockException.php`).
- The SPA retries a request once after a 419 (expired CSRF token). A 401 outside the session probe clears the session (`frontend/src/lib/api-client.ts`).
- Queued listeners are retried up to three times, with a timeout of 90 seconds (`docker-compose.yml`). No `failed()` method exists in the listeners, so a final failure is not handled in code (see [§11](11-risks-and-technical-debt.md), R-13).

## Persistence and transactions

- Eloquent models with explicit relations. Money uses `decimal` columns.
- Writes that must be atomic run in `DB::transaction`. Stock rows and invoice sequences are locked with `lockForUpdate()` (`backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`).
- Schema is in `backend/database/migrations/`. The inventory migration adds `CHECK (quantity >= 0)` as a raw statement, because the schema builder cannot express it (`backend/database/migrations/2026_07_27_080005_create_inventories_table.php`).
- Price snapshot: `sale_items.unit_price` is copied at sale time (`backend/app/Domain/Sales/Actions/CreateSaleAction.php`).
- Ledgers: `stock_movements` for stock and `kpi_events` for KPI. `inventory:rebuild` and `kpi:rebuild` recompute the cached counters from them (`backend/app/Console/Commands/RebuildInventory.php`, `backend/app/Console/Commands/RebuildKpi.php`).

## Caching

- The store feed caches its results under `store:feed` and under one key per SKU, for `CRM_STORE_CACHE_TTL` seconds (default 300). The cache is not cleared when a sale changes stock (`backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`).
- Settings are cached under `settings:<key>` and cleared when a setting is written (`backend/app/Domain/Support/Repositories/SettingsRepository.php`).
- The SPA invalidates the `products`, `sales`, `customers` and `kpi` query keys after a sale (`frontend/src/lib/query-keys.ts`).

## Background work

- Queued after commit: `UpdateCustomerPurchaseStats`, `CreditRecoveryKpi` and `SendInvoice` (listeners for `SaleCompleted`). `ReengagementOffer` is a queued notification (`backend/app/Providers/EventServiceProvider.php`, `backend/app/Domain/Crm/Notifications/ReengagementOffer.php`).
- Scheduled: `customers:detect-lost` every day at 01:00, without overlap and on one server only (`backend/routes/console.php`).

## Logging and observability

- Logging is configured in `backend/config/logging.php`. The channel and level come from `LOG_CHANNEL` and `LOG_LEVEL`.
- Logs are read with `docker compose logs -f app` (`README.md`). The dev Composer script also starts `php artisan pail` (`backend/composer.json`).
- No metrics or tracing code exists in the repository.

## Internationalisation

Not applicable: there is no `lang/` folder and no translation file. Interface and API messages are in English.

## Testing

The Pest suite has 16 test cases in 8 files. It runs against a MySQL test schema (`backend/tests/`, `backend/phpunit.xml`). The tests cover the oversell race, the `CHECK` constraint, ledger consistency, price snapshots, after-commit dispatch, lost detection, KPI idempotency, the assignment policy and the feed's field list and ability gate. No test was run for this page. See [§10](10-quality-requirements.md).
