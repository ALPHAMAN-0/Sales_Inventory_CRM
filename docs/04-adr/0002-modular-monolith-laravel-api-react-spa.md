---
status: accepted
date: 2026-07-27
decision-makers: project maintainers
---

# Modular monolith with a Laravel API and a React SPA

## Context and Problem Statement

The system has a product catalogue, sales, inventory, CRM and KPI features. These features share one database and must stay consistent, because a sale changes stock and customer data in the same step. The team wants one repository and one `docker compose up`. The README calls the design a modular monolith. Which deployment shape and code layout should the system use?

## Decision Drivers

* A sale must lock stock and write the sale in one transaction.
* One repository and one local start command.
* Clear places for each business rule.

## Considered Options

* Modular monolith: one Laravel 13 JSON API and one React 19 TypeScript SPA, with business rules split into domain folders
* Separate services per domain
* Server-rendered Laravel pages only

## Decision Outcome

Chosen option: "Modular monolith", because a sale must lock stock and write the sale in one database transaction, and one repository with one Compose file keeps the local setup simple.

### Consequences

* Good, because stock and sale code run in one transaction in one process.
* Good, because domain folders give a clear place for each rule.
* Bad, because one database and one deploy unit serve all contexts.
* Bad, because the frontend and the backend need separate dev servers.

### Confirmation

`backend/composer.json` requires `laravel/framework`, and `frontend/package.json` requires `react`. Business rules sit under `backend/app/Domain/<Context>/`. The Sales and Crm modules are linked only through the `SaleCompleted` event (`backend/app/Providers/EventServiceProvider.php`). A new cross-module call that bypasses the event should fail review.

## Pros and Cons of the Options

### Separate services per domain

* Good, because each area can be deployed and scaled on its own.
* Bad, because a sale would need distributed transactions for stock and sales, and more infrastructure (inferred).

### Server-rendered Laravel pages only

* Good, because there is no separate frontend build.
* Bad, because the rich POS and KPI screens are harder to build this way (inferred). The repository has a full SPA with TanStack Query and Zustand stores.

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `backend/composer.json`, `frontend/package.json`, `backend/app/Domain/`, `backend/app/Providers/EventServiceProvider.php`, `README.md`. The date is the date of the first commit that added `backend/composer.json`, which is also the date prefix of the earliest migration. The original decision date is unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.

Domain boundaries are folders, not enforced modules. Code can cross them (see [arc42 §5](../02-arc42/05-building-block-view.md)).
