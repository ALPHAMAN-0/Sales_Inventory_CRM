# 8. Crosscutting concepts

## Authentication and authorization

- **SPA login.** `POST /api/v1/login` runs `Auth::attempt` and regenerates the
  session. Source: `backend/app/Http/Controllers/Api/V1/Auth/AuthController.php`.
- **Sanctum stateful API.** `backend/bootstrap/app.php` calls `statefulApi()`. The SPA
  sends the session cookie and the XSRF header. Source:
  `frontend/src/lib/api-client.ts`, `backend/config/sanctum.php`.
- **Store feed.** A Sanctum token with the `store:read` ability. The `ability`
  middleware alias checks it. Source: `backend/routes/api.php`.
- **Roles.** `admin` and `employee`, via spatie/laravel-permission. Source:
  `backend/config/permission.php`, `backend/database/seeders/RolePermissionSeeder.php`.
- **Policies.** `ProductPolicy` (create, update, delete: admin), `CustomerPolicy`
  (assign: admin), `SalePolicy` (create: admin or employee). Registered in
  `backend/app/Providers/AppServiceProvider.php`.
- **Frontend guards.** `ProtectedRoute` and `RoleRoute` hide pages. These
  guards are not a security boundary. Source: `frontend/src/app/`.

## Validation

Form requests validate input and call policies in `authorize()`. Examples:
`backend/app/Http/Requests/Sale/StoreSaleRequest.php`,
`backend/app/Http/Requests/Crm/AssignCustomerRequest.php`,
`backend/app/Http/Requests/Auth/LoginRequest.php`. Business rules (open
assignments, lost-only assignment) throw `ValidationException` in
`backend/app/Domain/Crm/Actions/AssignCustomerAction.php`.

## Error handling

- API routes always return JSON errors. Source: `backend/bootstrap/app.php`
  (`shouldRenderJsonWhen`).
- Stock shortage returns 409 with a list of shortages. Source:
  `backend/app/Domain/Inventory/Exceptions/InsufficientStockException.php`,
  `frontend/src/lib/api-client.ts`.
- The SPA retries a request once after a 419 (expired CSRF token). A 401
  outside the session probe clears the session. Source:
  `frontend/src/lib/api-client.ts`.
- Queued listeners use `tries=3` and `timeout=90` in the queue worker command
  (`docker-compose.yml`). No failed-job handling code was found (TODO: verify).

## Logging and observability

- Laravel logging is configured in `backend/config/logging.php`. Log level
  and channel come from env names `LOG_CHANNEL` and `LOG_LEVEL`.
- Developers read logs with `docker compose logs -f app` (`README.md`).
- The dev composite script runs `php artisan pail` for live logs. Source:
  `backend/composer.json`.
- No metrics or tracing code was found.

## Persistence

- Eloquent models with explicit relations. Money uses `decimal` columns.
- Writes that must be atomic use `DB::transaction`. Stock and invoice
  numbers use `lockForUpdate()`. Sources: `backend/app/Domain/Sales/Actions/CreateSaleAction.php`,
  `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`.
- Schema is in `backend/database/migrations/`. The inventory migration adds
  a `CHECK (quantity >= 0)` constraint. Source:
  `backend/database/migrations/2026_07_27_080005_create_inventories_table.php`.
- Price snapshot: `sale_items.unit_price` is copied at sale time. Source:
  `backend/app/Domain/Sales/Actions/CreateSaleAction.php`.

## Caching

- Redis holds cache, sessions and the queue. Source: `backend/config/cache.php`,
  `backend/config/session.php`, `backend/config/queue.php`.
- The store feed caches its result under `store:feed` and under a key per SKU,
  for `CRM_STORE_CACHE_TTL` seconds (default 300). Source:
  `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`.
- The SPA invalidates query keys (`products`, `sales`, `customers`, `kpi`) after
  a sale. Source: `frontend/src/lib/query-keys.ts`.

## Background work

- Queued: `UpdateCustomerPurchaseStats`, `CreditRecoveryKpi`, `SendInvoice`,
  `ReengagementOffer` (implements `ShouldQueue`).
- Scheduled: `customers:detect-lost` daily at 01:00. Source: `backend/routes/console.php`.

## Internationalisation

Not applicable: no `lang/` folder and no translation files are in the
repository. UI and API messages are written in English.

## Testing

Pest tests (16 test cases) run against a MySQL test schema. Source:
`backend/tests/`, `backend/phpunit.xml`. See [10](10-quality-requirements.md).
