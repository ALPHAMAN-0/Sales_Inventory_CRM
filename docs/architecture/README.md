# Architecture (arc42)

The system is a modular monolith. A Laravel 13 JSON API (`backend/`) serves a
React 19 and TypeScript single-page app (`frontend/`). Both run in Docker Compose
with MySQL 8, Redis 7 and Mailpit. Business rules live in `backend/app/Domain/`,
split into five contexts: Catalog, Inventory, Sales, Crm and Support. Sale
writes are synchronous and run in one database transaction. Side effects
(customer stats, recovery KPI, invoice email) run afterwards on a queue.

## Sections

1. [Introduction and goals](01-introduction-and-goals.md)
2. [Architecture constraints](02-architecture-constraints.md)
3. [Context and scope](03-context-and-scope.md)
4. [Solution strategy](04-solution-strategy.md)
5. [Building block view](05-building-block-view.md)
6. [Runtime view](06-runtime-view.md)
7. [Deployment view](07-deployment-view.md)
8. [Crosscutting concepts](08-crosscutting-concepts.md)
9. [Architecture decisions](09-architecture-decisions.md)
10. [Quality requirements](10-quality-requirements.md)
11. [Risks and technical debt](11-risks-and-technical-debt.md)
12. [Glossary](12-glossary.md)
