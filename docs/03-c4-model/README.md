# C4 model

The C4 model shows the architecture as maps at different zoom levels: first the whole system, then its containers, then the components inside one container. These pages are the single source of the diagrams. The [arc42 sections](../02-arc42/README.md) link here instead of copying them.

| Level | Diagram | Shows | Audience | Page |
|-------|---------|-------|----------|------|
| 1 | System Context | The system as one box, its users and the external systems it talks to | Everyone | [01-system-context.md](01-system-context.md) |
| 2 | Container | The runnable parts (SPA, API, queue worker, database) and how they talk | Technical people | [02-container.md](02-container.md) |
| 3 | Component | The main parts inside the Laravel API | Developers | [03-component.md](03-component.md) |
| 4 | Code | The core domain model, as classes and relations | Developers | [04-code.md](04-code.md) |
| + | Deployment | Where the containers run in the local Compose setup | Developers, operators | [05-deployment.md](05-deployment.md) |

## Legend

```mermaid
flowchart LR
    p(["<b>Person</b>"])
    s["<b>Software system</b><br/>this one"]
    c["<b>Container</b>"]
    k["<b>Component</b>"]
    x["<b>External system</b>"]
    d[("<b>Data store</b>")]
    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4system fill:#1168bd,stroke:#0b4884,color:#ffffff
    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4component fill:#85bbf0,stroke:#5d82a8,color:#000000
    classDef c4external fill:#999999,stroke:#6b6b6b,color:#ffffff
    class p c4person
    class s c4system
    class c,d c4container
    class k c4component
    class x c4external
```

## Notation rules

1. Every element shows its name, its type in brackets, its technology (for containers and components) and a one-line responsibility.
2. Every arrow has a label: what it does, and the protocol or technology.
3. Every diagram has a heading with its level and scope.
4. A diagram has at most about 15 to 20 elements. Larger areas are split.
5. The same names are used in every level, in arc42, in the ADRs and in the RTM. The names are fixed in the table below.
6. Only what exists in code or configuration is drawn. External systems come from SDK use, env variable names and the README.

## Names used on every page

| Kind | Name |
|------|------|
| Person | Admin, Employee |
| Software system | Sales Inventory CRM |
| Containers | React SPA, Nginx Web Server, Laravel API, Queue Worker, Scheduler, MySQL Database, Redis |
| Components (in Laravel API) | HTTP Controllers, Authorization Policies, Store Feed Controller, Sales Module, Inventory Module, Crm Module, Catalog Module, Support Module, Console Commands |
| External systems | Third-party Store, SMTP Mail Server, Vonage SMS |
