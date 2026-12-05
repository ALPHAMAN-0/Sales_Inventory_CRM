# 4. Solution strategy

| Choice | Why (as visible in code) | ADR |
|--------|--------------------------|-----|
| Laravel API and React SPA in one repository, split by folder. Domain logic is in `app/Domain`. | README calls it a modular monolith. Thin controllers delegate to actions and services. | [ADR-0002](../adr/0002-modular-monolith-laravel-api-react-spa.md) |
| Oversell prevention with pessimistic row locks and a DB `CHECK` constraint. | `CreateSaleAction` uses `lockForUpdate()`. The migration adds `CHECK (quantity >= 0)`. | [ADR-0003](../adr/0003-pessimistic-locking-and-check-constraint-for-stock.md) |
| Sanctum session cookies for the SPA, and token abilities for the store feed. | `backend/config/sanctum.php`, `backend/bootstrap/app.php`, `backend/routes/api.php`. | [ADR-0004](../adr/0004-sanctum-cookie-auth-and-token-abilities.md) |
| Append-only ledgers, with cached counters that can be rebuilt. | `StockMovement` rows, `KpiEvent` rows, `inventory:rebuild`, `kpi:rebuild`. | [ADR-0005](../adr/0005-append-only-ledgers-with-rebuildable-counters.md) |
| Side effects are queued and run after commit. | `SaleCompleted` implements `ShouldDispatchAfterCommit`. Three listeners are queued. | [ADR-0006](../adr/0006-queued-after-commit-side-effects.md) |
| Record decisions as ADRs. | Repository practice, see the ADR index. | [ADR-0001](../adr/0001-record-architecture-decisions.md) |

Other choices, not recorded as ADRs:

- Redis is used for cache, sessions and queue (`backend/config/cache.php`,
  `backend/config/queue.php`). This is a configuration choice.
- Tailwind CSS and TanStack Query are used in the SPA. Source:
  `frontend/package.json`.
- Role-based access uses `spatie/laravel-permission` with roles `admin` and
  `employee`. Source: `backend/composer.json`, `backend/config/permission.php`.
