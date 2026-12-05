# C4 Level 2: Container, inside Sales Inventory CRM

This diagram opens the system box. It shows the runnable parts and the data stores, and how they talk. It is for technical people. The containers match the services in `docker-compose.yml`.

```mermaid
flowchart TB
    admin(["<b>Admin</b><br/>[Person]"])
    employee(["<b>Employee</b><br/>[Person]"])
    store["<b>Third-party Store</b><br/>[External System]"]
    smtp["<b>SMTP Mail Server</b><br/>[External System]"]
    vonage["<b>Vonage SMS</b><br/>[External System]"]

    subgraph boundary ["Sales Inventory CRM [Software System]"]
        spa["<b>React SPA</b><br/>[Container: React 19, TypeScript, Vite]<br/>Screens for POS, products, sales, customers, CRM and KPI"]
        web["<b>Nginx Web Server</b><br/>[Container: nginx 1.27]<br/>Serves the API and passes PHP requests to php-fpm"]
        api["<b>Laravel API</b><br/>[Container: PHP 8.4 php-fpm, Laravel 13]<br/>Business rules, sales, stock, CRM and feed"]
        queue["<b>Queue Worker</b><br/>[Container: Laravel queue worker]<br/>Runs listeners and notifications after commit"]
        sched["<b>Scheduler</b><br/>[Container: Laravel schedule worker]<br/>Runs customers:detect-lost daily at 01:00"]
        db[("<b>MySQL Database</b><br/>[Container: MySQL 8]<br/>Products, stock, sales, customers, assignments, KPI ledger")]
        redis[("<b>Redis</b><br/>[Container: Redis 7]<br/>Cache, sessions and job queue")]
    end

    admin -->|"Uses<br/>[HTTPS]"| spa
    employee -->|"Uses<br/>[HTTPS]"| spa
    spa -->|"Calls JSON API with session cookie<br/>[HTTPS]"| web
    store -->|"Reads product feed with token<br/>[HTTPS]"| web
    web -->|"Passes PHP requests to<br/>[FastCGI]"| api
    api -->|"Reads and writes data using<br/>[SQL over TCP]"| db
    api -->|"Reads and writes cache and sessions using<br/>[Redis protocol]"| redis
    api -->|"Queues side-effect jobs on<br/>[Redis protocol]"| redis
    queue -->|"Takes jobs from<br/>[Redis protocol]"| redis
    queue -->|"Reads and writes data using<br/>[SQL over TCP]"| db
    queue -->|"Sends invoice and offer emails using<br/>[SMTP]"| smtp
    queue -->|"Sends SMS offers using<br/>[HTTPS API]"| vonage
    sched -->|"Flags lost customers using<br/>[SQL over TCP]"| db

    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4external fill:#999999,stroke:#6b6b6b,color:#ffffff
    class admin,employee c4person
    class spa,web,api,queue,sched,db,redis c4container
    class store,smtp,vonage c4external
    style boundary fill:none,stroke:#444444,stroke-dasharray:5 5
```

## Elements

| Element | Type | Technology | Responsibility |
|---------|------|------------|----------------|
| React SPA | Container | React 19, TypeScript, Vite 8 | Screens for login, POS, products, sales, customers, CRM and KPI. |
| Nginx Web Server | Container | nginx 1.27 | Serves `backend/public` on port 8000 and passes PHP requests to php-fpm. |
| Laravel API | Container | PHP 8.4 php-fpm, Laravel 13 | JSON API, domain rules, sales transactions and the store feed. |
| Queue Worker | Container | Laravel queue worker on Redis | Runs `UpdateCustomerPurchaseStats`, `CreditRecoveryKpi`, `SendInvoice` and the re-engagement notification. |
| Scheduler | Container | Laravel schedule worker | Runs `customers:detect-lost` each day at 01:00. |
| MySQL Database | Data store | MySQL 8 | Stores the catalogue, stock, sales, customers, assignments, KPI events and settings. |
| Redis | Data store | Redis 7 | Holds cache, sessions and the job queue. |

## Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| Admin, Employee | React SPA | Use the screens | HTTPS |
| React SPA | Nginx Web Server | Calls the JSON API with the session cookie | HTTPS, JSON |
| Third-party Store | Nginx Web Server | Reads the product feed | HTTPS, Bearer token |
| Nginx Web Server | Laravel API | Passes PHP requests | FastCGI, port 9000 |
| Laravel API | MySQL Database | Reads and writes data | SQL over TCP, port 3306 |
| Laravel API | Redis | Cache, sessions and queued jobs | Redis protocol, port 6379 |
| Queue Worker | Redis | Takes jobs | Redis protocol |
| Queue Worker | MySQL Database | Updates customers, KPI and invoice data | SQL over TCP |
| Queue Worker | SMTP Mail Server | Sends emails | SMTP |
| Queue Worker | Vonage SMS | Sends SMS offers when configured | HTTPS API |
| Scheduler | MySQL Database | Flags lost customers | SQL over TCP |

**Evidence:** `docker-compose.yml`, `docker/nginx/default.conf`, `backend/config/queue.php`, `backend/config/mail.php`, `backend/routes/console.php`, `frontend/src/lib/api-client.ts`
