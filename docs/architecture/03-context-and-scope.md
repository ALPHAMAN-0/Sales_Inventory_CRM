# 3. Context and scope

## Business context

```mermaid
flowchart LR
    admin["Admin user"] -->|"manages catalog, assigns, campaigns"| sys["Sales Inventory CRM"]
    emp["Employee user"] -->|"records sales, views customers"| sys
    store["Third-party store"] -->|"reads product feed"| sys
    sys -->|"invoice and offer emails"| mail["Mail server SMTP"]
    sys -->|"SMS offers when configured"| vonage["Vonage SMS"]
```

| Partner | Input to the system | Output from the system |
|---------|---------------------|------------------------|
| Admin user | Products, lost-customer assignments, campaigns | Catalog, KPI and lost-customer views |
| Employee user | Sales, customers | Invoices, customer and sale history |
| Third-party store | `store:read` token | Product feed with `sku`, `name`, `price`, `available_stock` |
| Mail server | None | Invoice email with PDF, re-engagement email |
| Vonage | None | SMS re-engagement (optional) |

Sources: `README.md`, `backend/app/Domain/Sales/Listeners/SendInvoice.php`,
`backend/app/Domain/Crm/Notifications/ReengagementOffer.php`,
`backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`.

## Technical context

```mermaid
flowchart LR
    browser["Browser"] -->|"HTTP 5173 dev server"| spa["React SPA"]
    spa -->|"JSON API with cookie, port 8000"| api["Laravel API via nginx"]
    store["Store client"] -->|"Bearer token"| api
    api --> mysql[("MySQL 8")]
    api --> redis[("Redis 7")]
    queue["Queue worker"] --> redis
    queue --> mysql
    queue -->|"SMTP"| mailpit["Mailpit or SMTP server"]
    queue -->|"SMS"| vonage["Vonage"]
    sched["Scheduler"] --> mysql
```

| Channel | Protocol | Port (default compose) |
|---------|----------|------------------------|
| SPA to API | HTTP JSON, cookies and `X-XSRF-TOKEN` header | 8000 |
| API to MySQL | MySQL protocol | 3306 |
| API and queue to Redis | Redis protocol | 6379 |
| Queue to SMTP | SMTP | 1025 |
| Browser to Mailpit inbox | HTTP | 8025 |

Sources: `docker-compose.yml`, `frontend/src/lib/api-client.ts`,
`backend/config/queue.php`, `backend/config/mail.php`.
