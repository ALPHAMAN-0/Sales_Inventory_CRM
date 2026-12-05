# C4 Level 1: System Context, whole system

This diagram shows the Sales Inventory CRM as one box, the two kinds of staff who use it, the store client that reads the feed, and the external services it sends mail and SMS through. It is for everyone.

```mermaid
flowchart TB
    admin(["<b>Admin</b><br/>[Person]<br/>Manages products, assigns lost customers, runs campaigns"])
    employee(["<b>Employee</b><br/>[Person]<br/>Records sales and views customers"])
    shop["<b>Sales Inventory CRM</b><br/>[Software System]<br/>Records sales without overselling and tracks lost-customer recovery"]
    store["<b>Third-party Store</b><br/>[External System]<br/>Reads the product feed"]
    smtp["<b>SMTP Mail Server</b><br/>[External System]<br/>Delivers invoice and offer emails"]
    vonage["<b>Vonage SMS</b><br/>[External System]<br/>Delivers SMS offers when configured"]

    admin -->|"Manages catalogue, assigns and runs campaigns using<br/>[HTTPS]"| shop
    employee -->|"Records sales and views customers using<br/>[HTTPS]"| shop
    store -->|"Reads product feed using<br/>[HTTPS, Bearer token]"| shop
    shop -->|"Sends invoice and offer emails using<br/>[SMTP]"| smtp
    shop -->|"Sends SMS offers using<br/>[HTTPS API]"| vonage

    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4system fill:#1168bd,stroke:#0b4884,color:#ffffff
    classDef c4external fill:#999999,stroke:#6b6b6b,color:#ffffff
    class admin,employee c4person
    class shop c4system
    class store,smtp,vonage c4external
```

## Elements

| Element | Type | Technology | Responsibility |
|---------|------|------------|----------------|
| Admin | Person | Role | Manages products, assigns lost customers, runs re-engagement campaigns and views KPI. |
| Employee | Person | Role | Records sales, views customers and their own KPI. |
| Sales Inventory CRM | Software system | Laravel 13 API and React 19 SPA | Sales, stock, customer lifecycle, recovery KPI and the store feed. |
| Third-party Store | External system | Client using a Sanctum token | Reads the read-only product feed. |
| SMTP Mail Server | External system | SMTP (Mailpit in the local Compose setup) | Delivers invoice and re-engagement emails. |
| Vonage SMS | External system | Vonage notification channel | Delivers SMS re-engagement offers when `VONAGE_KEY` is set. |

## Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| Admin | Sales Inventory CRM | Manages catalogue, assigns customers, runs campaigns | HTTPS (JSON API) |
| Employee | Sales Inventory CRM | Records sales, views customers | HTTPS (JSON API) |
| Third-party Store | Sales Inventory CRM | Reads the product feed | HTTPS, Bearer token with `store:read` |
| Sales Inventory CRM | SMTP Mail Server | Sends invoice and offer emails | SMTP |
| Sales Inventory CRM | Vonage SMS | Sends SMS offers, when configured | Vonage SMS API |

**Evidence:** `README.md`, `backend/routes/api.php`, `backend/app/Domain/Sales/Listeners/SendInvoice.php`, `backend/app/Domain/Crm/Notifications/ReengagementOffer.php`, `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`
