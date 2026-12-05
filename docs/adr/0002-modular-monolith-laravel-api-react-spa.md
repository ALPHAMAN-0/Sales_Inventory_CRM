# ADR-0002: Modular monolith with a Laravel API and a React SPA

**Date**: 2026-07-27
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown; 2026-07-27 is the date prefix of the earliest migration file.

## Context
The system has a product catalog, sales, inventory, CRM and KPI features. These
share one database and must stay consistent. The team wants one repository and
one `docker compose up`. The README calls the design a modular monolith.

## Decision
We use one Laravel 13 JSON API in `backend/` and one React 19 TypeScript SPA in
`frontend/`. Business logic is split into domain folders under
`backend/app/Domain/` (Catalog, Inventory, Sales, Crm, Support).

## Alternatives Considered
### Alternative 1: Separate services per domain
- **Pros**: Independent deploys and scaling per area.
- **Cons**: Distributed transactions for sales and stock. More infrastructure.
- **Why not**: (inferred) The sale must lock stock and write the sale in one transaction. Splitting it would need a saga.

### Alternative 2: Server-rendered Laravel pages only
- **Pros**: No separate frontend build.
- **Cons**: Rich POS and KPI screens are harder to build.
- **Why not**: (inferred) The repo has a full SPA with TanStack Query and Zustand stores.

## Consequences
### Positive
- Stock and sale code run in one transaction in one process.
- Domain folders give a clear place for each rule (`CLAUDE.md` gives the steps).
### Negative
- One database and one deploy unit for all contexts.
- The frontend and backend need separate dev servers.
### Risks
- Domain boundaries are folders, not enforced modules. Code can cross them (see [../architecture/05-building-block-view.md](../architecture/05-building-block-view.md)).
