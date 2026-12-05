# 4. Solution strategy

The strategy is a modular monolith with one database. Sales and stock change inside one transaction. Everything that can happen later runs on a queue after commit.

**Evidence:** `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Domain/Sales/Events/SaleCompleted.php`, `backend/config/sanctum.php`, `docker-compose.yml`

| Goal or problem | Approach | Decision |
|-----------------|----------|----------|
| One codebase for the API and the web app, with clear places for the rules | A Laravel JSON API and a React SPA in one repository. Business rules sit in `backend/app/Domain/`, and controllers stay thin. | [ADR-0002](../04-adr/0002-modular-monolith-laravel-api-react-spa.md) |
| Stock never goes negative (QS-01, QS-02 in [§10](10-quality-requirements.md)) | Pessimistic row locks (`lockForUpdate()`) on the stock rows in a fixed order, a check of every line before any write, and a database `CHECK (quantity >= 0)`. | [ADR-0003](../04-adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) |
| Browser login across two origins, and a token for the store | Laravel Sanctum. The SPA uses the session cookie with the XSRF header, and CORS allows credentials. The store feed uses a token with the `store:read` ability. | [ADR-0004](../04-adr/0004-sanctum-cookie-auth-and-token-abilities.md) |
| An audit trail that can be checked | Append-only ledgers (`stock_movements`, `kpi_events`). The cached counters can be rebuilt from them. | [ADR-0005](../04-adr/0005-append-only-ledgers-with-rebuildable-counters.md) |
| Side effects must not fail or slow a sale | `SaleCompleted` is dispatched after commit. Three listeners are queued. | [ADR-0006](../04-adr/0006-queued-after-commit-side-effects.md) |
| Invoice numbers are unique per branch and year, without gaps | A sequence row per branch and year, locked inside the sale transaction. | [ADR-0007](../04-adr/0007-gap-free-per-branch-invoice-numbers.md) |
| Easy local setup (NFR-05) | Docker Compose with eight services. The entrypoint installs Composer packages on first boot and generates the application key. | Not recorded as an ADR. See [§7](07-deployment-view.md). |
| Record architecture decisions | Markdown decision records in MADR format. | [ADR-0001](../04-adr/0001-use-markdown-architectural-decision-records.md) |

Other choices, not recorded as ADRs:

- Redis is the configured store for cache, sessions and the queue in the example environment (`backend/.env.example`). This is configuration.
- TanStack Query manages server state in the SPA, and Zustand holds the branch, cart and toast state (`frontend/package.json`, `frontend/src/stores/`).
- Role-based access uses `spatie/laravel-permission` with two roles, `admin` and `employee` (`backend/composer.json`, `backend/database/seeders/RolePermissionSeeder.php`).
- The daily scan runs in its own Compose service, `scheduler` (`docker-compose.yml`).
