# Sales Inventory CRM: documentation

Sales Inventory CRM is a back office for a multi-branch retail business. It records sales without overselling stock, keeps purchase history per customer, finds lost customers and assigns them to employees for recovery. The main technologies are a Laravel 13 JSON API, a React 19 TypeScript single-page app, MySQL 8 and Redis 7, all run with Docker Compose.

## The five pillars

| # | Pillar | What it answers | Start here |
|---|--------|-----------------|------------|
| 1 | Docs as Code | How these docs are written, reviewed and kept current | [01-docs-as-code](01-docs-as-code/README.md) |
| 2 | arc42 | The whole architecture, in 12 standard sections | [02-arc42](02-arc42/README.md) |
| 3 | C4 model | Architecture diagrams: context, containers, components, code | [03-c4-model](03-c4-model/README.md) |
| 4 | ADR (MADR) | Why each significant technical decision was made | [04-adr](04-adr/README.md) |
| 5 | RTM | Requirement, design, code and test, and the gaps | [05-rtm](05-rtm/README.md) |

## Where to start

| You are… | Read |
|----------|------|
| New to the project | [arc42 §1 Introduction](02-arc42/01-introduction-and-goals.md), then [C4 Level 1](03-c4-model/01-system-context.md) and [Level 2](03-c4-model/02-container.md) |
| About to change the code | [Docs as Code guide](01-docs-as-code/README.md) and [ADR index](04-adr/README.md) |
| Reviewing or testing | [Traceability matrix](05-rtm/README.md) |
| Running or deploying it | [arc42 §7 Deployment view](02-arc42/07-deployment-view.md) |

## Other documentation

These files are not part of the five pillars. They were already in the repository.

- [README.md](../README.md): the user guide, with setup, the demo steps, the API table and the test command.
- [ARCHITECTURE.md](../ARCHITECTURE.md): earlier architecture notes, with the stack and a directory map.
- Short component notes at the repository root, one per part of the stack: [Laravel_API.md](../Laravel_API.md), [Domain_Layer.md](../Domain_Layer.md), [React_SPA.md](../React_SPA.md), [MySQL_Database.md](../MySQL_Database.md), [Redis_Cache.md](../Redis_Cache.md), [Queue_Worker.md](../Queue_Worker.md), [Mailpit_SMTP.md](../Mailpit_SMTP.md) and [Docker_Compose.md](../Docker_Compose.md).
- `site/index.html`: a static one-page showcase of the project. The application does not use it.

## Status

| Generated | Commit | Scope |
|-----------|--------|-------|
| 2026-12-06 | `c40e695` | Whole repository. Migrated from the 2026-12-05 layout to the five pillars. |
