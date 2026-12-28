# Sales, Inventory & CRM

A retail back-office that records sales without ever overselling stock, and turns lost customers into tracked win-back work that earns employees KPI points.

![PHP](https://img.shields.io/badge/PHP_8.4-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?logo=laravel&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-3178C6?logo=typescript&logoColor=white)
![React](https://img.shields.io/badge/React_19-20232A?logo=react&logoColor=61DAFB)
![Docker](https://img.shields.io/badge/Docker_Compose-2496ED?logo=docker&logoColor=white)

A full-stack Sales, Inventory & CRM system built as a **modular monolith**: a
Laravel (PHP) JSON API and a React + TypeScript SPA, running entirely on Docker.

It manages a product catalog and per-branch stock, records sales with **atomic
inventory deduction that makes overselling impossible under concurrency**,
maintains per-customer purchase history, detects lost customers, assigns them to
employees for recovery, and credits employee KPI **idempotently** when a
won-back customer buys again.

A static one-page showcase of the project lives in [`site/index.html`](site/index.html).

---

## Completed features

**Core — Sales & Inventory**
- ✅ Product catalog — name, SKU (unique), price, and stock quantity (per branch).
- ✅ Record a sale (header + line items) with a per-branch, race-safe invoice number
  (`INV-<year>-<branch>-<sequence>`).
- ✅ Automatic stock deduction on sale, written to an append-only ledger.
- ✅ Oversell prevention — atomic transaction + `SELECT … FOR UPDATE` row locks +
  a `CHECK (quantity >= 0)` DB backstop; proven with a two-process race test.

**Core — CRM**
- ✅ Per-customer purchase history: records, purchase frequency, last purchase date.
- ✅ Lost-customer detection with a **configurable** threshold (default 90 days),
  runnable on demand and scheduled daily.
- ✅ Customer re-engagement — queued **email + SMS** promotional notification
  (email + a database audit row always; SMS when a phone and Vonage are configured).
- ✅ Employee assignment — admins assign lost customers to employees (admin-only, policy-enforced).
- ✅ KPI tracking — an assigned customer's next purchase **automatically** increases
  the assigned employee's KPI score, **idempotently** (a second purchase adds nothing).

**Bonus**
- ✅ Multi-branch support — multiple locations, branch-specific inventory, sales by branch.
- ✅ Email invoices — an HTML email with a generated **PDF** attachment, sent
  automatically after a purchase (queued, after commit).
- ✅ E-commerce integration API — a token-secured, rate-limited REST feed exposing
  only `{ sku, name, price, available_stock }`.

**Engineering**
- ✅ React SPA (auth, POS, products, sales, customers, CRM, KPI dashboards).
- ✅ Sanctum cookie auth across origins (SPA ↔ API), RBAC via spatie/laravel-permission.
- ✅ Ledger-backed counters (stock, KPI, customer aggregates) that are rebuildable.
- ✅ 16-test Pest suite against MySQL, including the concurrency oversell race.
- ✅ Seeders that create realistic Products, Customers, Employees, **Sales, and
  Transactions** — the app is testable immediately after seeding.

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 (PHP 8.3+; the Docker image runs PHP 8.4 FPM) |
| Auth & roles | Laravel Sanctum (SPA session cookie + API tokens), spatie/laravel-permission (`admin`, `employee`) |
| Invoices & messaging | barryvdh/laravel-dompdf (PDF), Laravel Mail, Vonage notification channel (SMS) |
| Database | MySQL 8 |
| Cache / Queue / Sessions | Redis 7 |
| Mail (SMTP) | Mailpit locally (Mailtrap-compatible — see [Email](#email-smtp--mailtrap)) |
| Frontend | React 19 + TypeScript + Vite 8 + Tailwind CSS 4 |
| Frontend data & state | TanStack Query, Zustand, React Router 7, React Hook Form + Zod, axios |
| Tests & linting | Pest 4 / PHPUnit 12 (backend), oxlint (frontend) |
| Infra | Docker Compose (nginx, php-fpm, queue worker, scheduler, mysql, redis, mailpit, vite) |

---

## Architecture

**Guiding principle:** data-integrity operations are **synchronous + transactional**;
side effects are **asynchronous + queued (after commit)**.

```mermaid
flowchart LR
    spa["React SPA<br/>Vite dev server :5173"] -->|"JSON API + Sanctum session cookie"| web["nginx :8000"]
    store["Third-party store"] -->|"Bearer token with store:read"| web
    web -->|"FastCGI app:9000"| app["Laravel API<br/>php-fpm container"]
    app -->|"Eloquent, row locks"| mysql[("MySQL 8")]
    app -->|"cache, sessions, jobs"| redis[("Redis 7")]
    queue["Queue worker<br/>queue:work redis"] -->|"pull jobs"| redis
    queue -->|"stats, KPI, audit rows"| mysql
    queue -->|"invoice PDF, offers"| mailpit["Mailpit SMTP<br/>inbox :8025"]
    queue -.->|"SMS if configured"| vonage["Vonage"]
    scheduler["Scheduler<br/>schedule:work"] -->|"daily detect-lost"| mysql
```

Every box is a service in [`docker-compose.yml`](docker-compose.yml) except the
third-party store and Vonage. The API container only does synchronous work; the
`queue` container runs everything that can happen later, and the `scheduler`
container runs `customers:detect-lost` every day at 01:00.

- **Mutable counters are caches of append-only ledgers.** `inventories.quantity`,
  `employees.kpi_score`, and customer aggregates are all rebuildable from
  `stock_movements` / `kpi_events` / `sales`. The ledger is the source of truth.
- **Oversell is impossible.** `CreateSaleAction` runs one DB transaction that
  locks every involved inventory row (ordered by `product_id`, deadlock-safe),
  validates all lines before mutating, then decrements — with a DB `CHECK` as the
  final backstop.
- **Prices are snapshotted.** `sale_items.unit_price` is captured at sale time, so
  later price changes never rewrite historical invoices.
- **Side effects fire after commit.** `SaleCompleted` (`ShouldDispatchAfterCommit`)
  → queued listeners update customer stats, credit recovery KPI, and email the invoice.
- **KPI crediting is idempotent.** Gated by an assignment state machine
  (pending/contacted → recovered) with a unique key on `kpi_events.assignment_id`.
- **Cache invalidation is the frontend's coherence mechanism.** After a sale the SPA
  invalidates the `products`, `sales`, `customers`, and `kpi` query keys.

### Recording a sale

```mermaid
sequenceDiagram
    actor Cashier as Cashier (POS page)
    participant API as SaleController
    participant Act as CreateSaleAction
    participant DB as MySQL
    participant Q as Redis queue
    participant W as Queue worker
    Cashier->>API: POST /api/v1/sales with customer, branch and lines
    API->>Act: execute(CreateSaleData)
    Act->>DB: Begin transaction, lock inventory rows FOR UPDATE ordered by product_id
    alt Any line exceeds available stock
        Act->>DB: Roll back
        API-->>Cashier: 409 INSUFFICIENT_STOCK with per-line shortages
    else Stock is sufficient
        Act->>DB: Insert sale with the next per-branch invoice number
        Act->>DB: Insert items with price snapshot, decrement stock, append stock_movements
        Act->>DB: Commit
        Act->>Q: SaleCompleted after commit, three listeners queued
        API-->>Cashier: 201 Created with the sale
        W->>Q: Take the jobs
        W->>DB: UpdateCustomerPurchaseStats and CreditRecoveryKpi
        W->>W: SendInvoice renders the PDF and mails it over SMTP
    end
```

### Customer lifecycle

```mermaid
stateDiagram-v2
    [*] --> active : customer created
    active --> lost : daily detect-lost scan, no purchase within threshold
    lost --> recovered : purchase while an assignment is open, KPI credited
    lost --> active : purchase without an assignment
```

An admin can assign a `lost` customer to one employee at a time (the assignment
starts as `pending`). When that customer buys again, `CreditRecoveryKpi` closes the
assignment as `recovered`, writes one `kpi_events` row and adds the configured
points to the employee's score. The scan only looks at `active` customers. The
`contacted` and `expired` assignment states exist in the enum but nothing sets them yet.

### Data model

Built from the migrations in `backend/database/migrations` (framework tables such as
jobs, cache, tokens, permissions and the key/value `settings` table are left out).

```mermaid
erDiagram
    USER ||--o| EMPLOYEE : "has profile"
    BRANCH ||--o{ EMPLOYEE : "employs"
    BRANCH ||--o{ INVENTORY : "holds"
    PRODUCT ||--o{ INVENTORY : "stocked as"
    PRODUCT ||--o{ STOCK_MOVEMENT : "ledger"
    BRANCH ||--o{ STOCK_MOVEMENT : "ledger"
    BRANCH ||--o{ INVOICE_SEQUENCE : "numbers"
    BRANCH ||--o{ SALE : "records"
    CUSTOMER ||--o{ SALE : "places"
    EMPLOYEE ||--o{ SALE : "sells"
    SALE ||--|{ SALE_ITEM : "contains"
    PRODUCT ||--o{ SALE_ITEM : "sold as"
    CUSTOMER ||--o{ CUSTOMER_ASSIGNMENT : "recovery flow"
    EMPLOYEE ||--o{ CUSTOMER_ASSIGNMENT : "assigned to"
    CUSTOMER_ASSIGNMENT ||--o| KPI_EVENT : "credited once"
    EMPLOYEE ||--o{ KPI_EVENT : "earns"
    PRODUCT {
        int id PK
        string sku UK
        string name
        decimal price
        bool is_active
    }
    INVENTORY {
        int product_id FK
        int branch_id FK
        int quantity "CHECK quantity >= 0"
    }
    STOCK_MOVEMENT {
        int product_id FK
        int branch_id FK
        string type "purchase, sale, adjustment, return"
        int quantity "signed, negative for sales"
        int balance_after
        string reference_type
        int reference_id
    }
    SALE {
        int id PK
        string invoice_number UK
        int customer_id FK
        int employee_id FK
        int branch_id FK
        decimal total
        string status
        datetime sold_at
    }
    SALE_ITEM {
        int sale_id FK
        int product_id FK
        int quantity
        decimal unit_price "price snapshot"
        decimal line_total
    }
    CUSTOMER {
        int id PK
        string status "active, lost, recovered"
        datetime last_purchase_at
        int total_orders
        decimal total_spent
    }
    EMPLOYEE {
        int id PK
        int user_id FK
        int branch_id FK
        int kpi_score "cache of kpi_events"
    }
    CUSTOMER_ASSIGNMENT {
        int customer_id FK
        int employee_id FK
        int assigned_by FK
        string status "pending, contacted, recovered, expired"
        int sale_id FK
    }
    KPI_EVENT {
        int employee_id FK
        int assignment_id FK, UK
        int points
        string reason
    }
```

Domain code is organized under `backend/app/Domain/{Catalog,Inventory,Sales,Crm,Support}`.
Key files: [`CreateSaleAction`](backend/app/Domain/Sales/Actions/CreateSaleAction.php),
[`KpiService`](backend/app/Domain/Crm/Services/KpiService.php),
[oversell test](backend/tests/Concurrency/OversellPreventionTest.php),
[`api-client.ts`](frontend/src/lib/api-client.ts).

### Sanctum cross-origin auth

The SPA (`:5173`) and API (`:8000`) are different origins but the **same site**
(`localhost`), so `SameSite=Lax` session cookies work over plain HTTP. It is wired
in [`backend/.env`](backend/.env.example), [`config/cors.php`](backend/config/cors.php)
(`supports_credentials`, explicit origins), and the axios client
(`withCredentials`, `withXSRFToken`, CSRF-cookie priming). A Vite proxy fallback
is documented in [`vite.config.ts`](frontend/vite.config.ts).

---

## Project structure

```text
Sales_Inventory_CRM/
├── backend/                          # Laravel 13 API
│   ├── app/
│   │   ├── Domain/                   # business logic, one folder per context
│   │   │   ├── Catalog/              # Product model + API resources
│   │   │   ├── Inventory/            # Inventory, StockMovement ledger, InventoryService
│   │   │   ├── Sales/                # CreateSaleAction, invoice numbers, SaleCompleted, invoice mail
│   │   │   ├── Crm/                  # customers, employees, assignments, KPI, re-engagement
│   │   │   └── Support/              # branches, runtime settings repository
│   │   ├── Http/Controllers/Api/V1/  # thin controllers (auth, catalog, sales, CRM, KPI, store feed)
│   │   ├── Http/Requests/            # form-request validation + authorization
│   │   ├── Policies/                 # admin vs employee rules
│   │   └── Console/Commands/         # detect-lost, inventory/KPI rebuild, race-test helper
│   ├── config/crm.php                # lost threshold, tax rate, KPI points, feed cache TTL
│   ├── database/migrations/          # schema, including the CHECK (quantity >= 0) backstop
│   ├── database/seeders/             # branches, catalog, users, customers, sales
│   ├── resources/views/invoices/     # Blade template rendered to PDF by dompdf
│   ├── routes/api.php                # /api/v1 routes
│   ├── routes/console.php            # daily schedule
│   └── tests/                        # Pest: Feature/* and Concurrency/
├── frontend/                         # React 19 + TypeScript SPA (Vite)
│   └── src/
│       ├── app/                      # providers, route guards, layout (sidebar, branch switcher)
│       ├── features/                 # auth, products, sales (POS), customers, crm, kpi
│       ├── components/ui/            # shared UI kit (Button, Table, Modal, ...)
│       ├── lib/                      # axios Sanctum client, query client and keys, formatters
│       └── stores/                   # zustand stores: branch, cart, toasts
├── docker/                           # php-fpm Dockerfile + entrypoint, nginx conf, MySQL init SQL
├── docker-compose.yml                # app, web, queue, scheduler, mysql, redis, frontend, mailpit
├── site/index.html                   # static one-page project showcase
└── ARCHITECTURE.md                   # architecture notes (plus per-component *.md notes)
```

---

## Prerequisites

- Docker + Docker Compose. **Nothing else** is required on the host (PHP,
  Composer, Node, MySQL, and Redis all run in containers).

---

## Setup (from a fresh clone)

```bash
# 1. Create the env files the containers read from the committed examples.
cp backend/.env.example backend/.env      # required: docker-compose.yml loads it via env_file
cp frontend/.env.example frontend/.env    # optional: the SPA falls back to http://localhost:8000

# 2. Build and start all services. On first boot the app container runs
#    `composer install` and generates APP_KEY automatically.
docker compose up -d --build

# 3. Create the schema and load realistic sample data.
docker compose exec app php artisan migrate --seed
```

That's it. Open the app:

| Service | URL |
|---|---|
| React SPA | http://localhost:5173 |
| Laravel API | http://localhost:8000 |
| Mailpit (email inbox) | http://localhost:8025 |

MySQL (`3306`), Redis (`6379`) and Mailpit SMTP (`1025`) are also published on the host.

> **Note:** step 1 is required because `docker-compose.yml` loads `backend/.env`
> via `env_file`. The app container generates `APP_KEY` on first boot, so no manual
> `key:generate` is needed. Only `backend/.gitignore` ignores `.env`; the root and
> `frontend/` ignore files don't, so keep any local `.env` there out of commits.

### Demo credentials

These accounts are created by the seeders for local testing only.

| User | Email | Password | Role |
|---|---|---|---|
| Admin | `admin@salescrm.test` | `password` | admin |
| Employees | `alice@salescrm.test`, `bob@…`, `carol@…` | `password` | employee |

The seeder also prints an e-commerce **`store:read` API token** to the console —
copy it for the feed demo, or mint one any time (see [E-commerce feed](#e-commerce-feed)).

---

## Environment configuration

Env files are copied from a committed `.env.example`:

- **`backend/.env`** — Laravel config. Key values already set for Docker:
  `DB_HOST=mysql`, `REDIS_HOST=redis`, `MAIL_HOST=mailpit`, `QUEUE_CONNECTION=redis`,
  and the Sanctum cross-origin block (`SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173`,
  `SESSION_DOMAIN=localhost`, `FRONTEND_URL=http://localhost:5173`). `APP_KEY` is
  auto-generated on first container boot.
- **`frontend/.env`** — `VITE_API_URL=http://localhost:8000` (the API origin the SPA calls).
- **`.env`** (repo root, optional, no example file) — Docker Compose reads it to
  override the MySQL container defaults built into `docker-compose.yml`. Dev-only values.

| Name | Required | Description | Example |
|---|---|---|---|
| `APP_KEY` | Yes (auto) | Laravel encryption key, generated on first boot of the `app` container | `base64:generated-on-boot` |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Yes | MySQL connection in `backend/.env`; must match the MySQL container settings | `mysql`, `sales_crm`, `sales`, `your-db-password` |
| `REDIS_HOST` | Yes | Redis for cache, sessions and the queue | `redis` |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Yes | SMTP target (Mailpit by default) | `mailpit`, `1025` |
| `FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN` | Yes | Cross-origin cookie auth for the SPA | `http://localhost:5173` |
| `VONAGE_KEY`, `VONAGE_SECRET`, `VONAGE_SMS_FROM` | No | Enables the SMS channel for re-engagement offers | `your-vonage-key` |
| `CRM_LOST_THRESHOLD_DAYS` | No | Days without a purchase before a customer is flagged lost (default 90; an admin value in `settings` overrides it) | `90` |
| `CRM_TAX_RATE` | No | Tax applied to a sale subtotal | `0.05` |
| `CRM_KPI_RECOVERY_POINTS` | No | KPI points per recovered customer | `10` |
| `CRM_STORE_CACHE_TTL` | No | Seconds the e-commerce feed stays cached in Redis | `300` |
| `CRM_INVOICE_PREFIX` | No | Invoice number prefix (read by `config/crm.php`, defaults to `INV`) | `INV` |
| `VITE_API_URL` | No | API origin for the SPA (`frontend/.env`) | `http://localhost:8000` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | No | Root `.env` overrides for the MySQL container; keep them in sync with `backend/.env` | `your-root-password` |

### Email (SMTP / Mailtrap)

Mail is sent over **real SMTP**. The default target is the bundled **Mailpit**
service (inbox at http://localhost:8025) so the stack is self-contained and needs
no external account. To send through **Mailtrap** instead, edit `backend/.env` —
no code changes needed:

```env
MAIL_SCHEME=tls
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=<your-mailtrap-user>
MAIL_PASSWORD=<your-mailtrap-pass>
```

(A commented Mailtrap block is already present in `backend/.env.example`.)

---

## Database: migrations & seeders

```bash
# Run migrations only
docker compose exec app php artisan migrate

# Migrate + seed in one step (used in setup above)
docker compose exec app php artisan migrate --seed

# Re-seed without re-migrating
docker compose exec app php artisan db:seed

# Rebuild everything from scratch (drops all tables, re-migrates, re-seeds)
docker compose exec app php artisan migrate:fresh --seed
```

### What the seeders create

Running the seeders produces a ready-to-test dataset:

- **3 branches** (Main Store, North Branch, Online) with per-branch inventory and
  opening-balance ledger rows.
- **30 products** across all branches.
- **5 employees** (1 admin + Alice/Bob/Carol) and 1 machine user for the store feed.
- **25 customers** spanning every lifecycle state — active, active-but-stale
  (so `customers:detect-lost` flags them), lost, and lost-and-assigned (so a new
  sale immediately triggers a KPI recovery credit).
- **~90 sales with ~130 line items and matching stock-movement transactions**,
  dated to each customer's history so purchase history, KPI/branch reporting, and
  the inventory ledger all carry real data. Customer aggregates are recomputed
  from these real sales (cache == ledger).

---

## Running & useful commands

```bash
docker compose up -d --build                              # start everything
docker compose ps                                         # service status
docker compose exec app php artisan test                  # run the Pest suite
docker compose exec app php artisan customers:detect-lost # flag lost customers now
docker compose exec app php artisan inventory:rebuild     # rebuild stock cache from the ledger
docker compose exec app php artisan kpi:rebuild           # rebuild KPI scores from the ledger
docker compose restart queue                              # reload the queue worker after editing queued code
docker compose logs -f app                                # tail API logs
```

---

## The end-to-end demo (proves every requirement)

Sign in as **admin** at http://localhost:5173, then:

1. **Record a sale** — *Point of Sale* → pick a customer, add products, *Complete sale*.
   Stock decrements immediately and the invoice detail opens. (a)
2. **Oversell is impossible** — set a product's stock to 1 and check out the same
   unit from two tabs at once: one succeeds, the other gets `INSUFFICIENT_STOCK`,
   and stock never goes negative. There is no stock-adjustment screen or endpoint
   yet, so set the quantity with `php artisan tinker` or directly in MySQL. The
   race is proven deterministically by the concurrency test. (b)
3. **Lost detection** — `docker compose exec app php artisan customers:detect-lost`
   flags customers past the threshold as `lost`. (c)
4. **Assign** — *Lost Customers* → *Assign* a lost customer to an employee. (d)
5. **Recovery, live** — record a sale for that assigned customer → their status
   flips to **recovered** and the assigned employee's **KPI rises on the leaderboard**.
   A second purchase adds nothing (idempotent). (e)
6. **Invoice email** — check Mailpit; the customer received an invoice with a PDF attachment. (f)
7. **Re-engagement campaign** — *Lost Customers* → *Re-engage* (all or selected):
   emails queued (SMS too when Vonage is configured) + a database audit row per customer. (g)
8. **E-commerce feed** — see below; only `{sku, name, price, available_stock}` behind
   a token ability and a dedicated rate limit. (h)

---

## API endpoints

All routes are prefixed with `/api/v1` (see [`routes/api.php`](backend/routes/api.php)).
SPA routes use the Sanctum session cookie and the `api` rate limit (120 requests/minute).
"Staff" means a user with the `admin` or `employee` role. A token without a role, such as the store feed
token, gets `403` on those routes. Lists return at most 100 rows per page.

| Method | Path | Who | Purpose |
|---|---|---|---|
| POST | `/login` | public | Start an SPA session (5 tries per minute for one email and address, 20 for one address) |
| POST | `/logout` | signed in | End the session |
| GET | `/user` | signed in | Current user and role |
| GET | `/branches` | staff | Branch list (branch switcher) |
| GET | `/products`, `/products/{product}` | staff | Catalog with per-branch stock |
| POST / PUT / DELETE | `/products`, `/products/{product}` | admin | Create, update or delete a product |
| GET | `/sales`, `/sales/{sale}` | staff | Sales list and detail with line items |
| POST | `/sales` | admin, employee | Record a sale (atomic stock deduction, `409` on shortage). Only an admin can record it for another employee |
| GET | `/sales/{sale}/invoice` | staff | Stream the invoice PDF |
| GET / POST | `/customers` | staff | List or create customers |
| GET | `/customers/{customer}` | staff | Customer detail with purchase history |
| GET | `/crm/lost-customers` | staff (admin page in the SPA) | Customers flagged as lost |
| GET | `/crm/assignments` | staff | Recovery assignments |
| POST | `/crm/customers/{customer}/assign` | admin | Assign a lost customer to an employee |
| POST | `/crm/campaigns` | admin | Queue re-engagement offers (all lost or selected) |
| GET | `/kpi/dashboard`, `/kpi/employees/{employee}` | staff | KPI leaderboard and employee detail |
| GET | `/store/products`, `/store/products/{sku}` | token with `store:read` | E-commerce feed (60 requests/minute) |

---

## E-commerce feed

Read-only product feed for a third party, authenticated by a Sanctum **token**
with the `store:read` ability (not the SPA session), throttled separately:

```bash
# Mint a token (or copy the one the seeder printed):
docker compose exec app php artisan tinker --execute="echo App\Models\User::where('email','store@salescrm.test')->first()->createToken('feed',['store:read'])->plainTextToken;"

# Call the feed:
curl -s http://localhost:8000/api/v1/store/products \
  -H "Accept: application/json" -H "Authorization: Bearer <TOKEN>"
```

The response contains only the whitelisted fields — never cost, internal ids, or
per-branch breakdown. Responses are cached in Redis for `CRM_STORE_CACHE_TTL` seconds.

---

## Testing

The suite runs against a **dedicated MySQL schema** (`sales_crm_testing`), not
SQLite, so `FOR UPDATE` row locks and the `CHECK` constraint have production
fidelity. It never touches the dev database.

```bash
docker compose exec app php artisan test
```

Covers the critical paths: the two-process **oversell race**, the CHECK backstop,
ledger correctness, price snapshotting, after-commit event dispatch, lost
detection + settings override, **KPI recovery idempotency**, the assignment
policy, and the feed's field whitelist + ability gate.

For the frontend, `npm run lint` (oxlint) and `npm run build` (`tsc -b && vite build`)
are the checks; run them inside the container with `docker compose exec frontend npm run lint`.

---

## Operational notes

- **Migrations are manual** (`migrate --seed`) so container restarts stay idempotent.
- **The queue worker caches code** — after editing a queued job/listener/notification,
  run `docker compose restart queue`.
- The daily `customers:detect-lost` scan is declared in `routes/console.php` and run
  by the `scheduler` container.

---

## Author

[ALPHAMAN-0](https://github.com/ALPHAMAN-0)
