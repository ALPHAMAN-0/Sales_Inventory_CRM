# arc42 architecture index

Sales Inventory CRM is a modular monolith for a retail back office with several branches. A Laravel 13 JSON API (`backend/`) serves a React 19 and TypeScript single-page app (`frontend/`). Both run in Docker Compose with MySQL 8, Redis 7 and Mailpit. Business rules live in `backend/app/Domain/`, split into five contexts: Catalog, Inventory, Sales, Crm and Support. A sale is written synchronously in one database transaction. Side effects (customer statistics, recovery KPI, invoice email) run afterwards on a queue.

This folder is the whole architecture in the 12 arc42 sections. Diagrams live once in [C4 model](../03-c4-model/README.md), and decisions live in the [ADR index](../04-adr/README.md). The sections link to both instead of copying them.

**Evidence:** `README.md`, `ARCHITECTURE.md`, `backend/app/Domain/`, `docker-compose.yml`

## Sections

| § | Section | Summary for this project |
|---|---------|--------------------------|
| 1 | [Introduction and goals](01-introduction-and-goals.md) | Back office for sales, stock, lost-customer recovery and KPI points, with five quality goals. |
| 2 | [Architecture constraints](02-architecture-constraints.md) | PHP 8.3+ and Laravel 13, React 19 with Vite 8, MySQL 8, Redis 7, all run in Docker Compose. |
| 3 | [Context and scope](03-context-and-scope.md) | Admin and employee users, a third-party store reading a token-protected feed, SMTP and optional Vonage SMS. |
| 4 | [Solution strategy](04-solution-strategy.md) | Modular monolith, row locks for stock, cookie auth for the SPA, after-commit queued side effects. |
| 5 | [Building block view](05-building-block-view.md) | The SPA, the Laravel HTTP layer, five domain modules, console commands and the database. |
| 6 | [Runtime view](06-runtime-view.md) | Four scenarios: recording a sale, KPI credit on repurchase, daily lost detection, store feed request. |
| 7 | [Deployment view](07-deployment-view.md) | Local Docker Compose stack with eight services. No production deployment files are in the repository. |
| 8 | [Crosscutting concepts](08-crosscutting-concepts.md) | Authentication and roles, validation, errors, ledgers and transactions, caching, background work, testing. |
| 9 | [Architecture decisions](09-architecture-decisions.md) | Index of the seven ADRs, all accepted. |
| 10 | [Quality requirements](10-quality-requirements.md) | Quality tree and nine scenarios, with the tests that cover them. |
| 11 | [Risks and technical debt](11-risks-and-technical-debt.md) | Authorisation gaps on personal data, stale store feed, committed or leaked configuration values, manual migrations. |
| 12 | [Glossary](12-glossary.md) | Domain terms such as branch, lost customer, assignment, KPI event and stock movement. |

## Quick tour

For a ten-minute overview, read these four sections in order:

1. [§1 Introduction and goals](01-introduction-and-goals.md) for what the system does.
2. [§3 Context and scope](03-context-and-scope.md) for who uses it and what it talks to.
3. [§4 Solution strategy](04-solution-strategy.md) for the main choices and why.
4. [§5 Building block view](05-building-block-view.md) for the parts and their source folders.

Then open [C4 Level 2](../03-c4-model/02-container.md) to see the containers.
