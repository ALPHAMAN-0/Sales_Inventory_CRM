# 3. Context and scope

The system is used by two kinds of staff, and it serves one machine client. It sends email and, when configured, SMS.

**Evidence:** `README.md`, `backend/app/Domain/Sales/Listeners/SendInvoice.php`, `backend/app/Domain/Crm/Notifications/ReengagementOffer.php`, `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`

## Business context

Diagram: [C4 Level 1: System Context](../03-c4-model/01-system-context.md).

| Partner | Input to the system | Output from the system |
|---------|---------------------|------------------------|
| Admin | Products, lost-customer assignments, re-engagement campaigns | Catalogue, KPI leaderboard, lost-customer list |
| Employee | Sales, new customers | Invoices, customer and sale history, own KPI |
| Third-party store | Requests with a token that has the `store:read` ability | Product feed: `sku`, `name`, `price`, `available_stock` |
| SMTP mail server | Invoice email with PDF, re-engagement email | None (one-way) |
| Vonage SMS | SMS re-engagement, only when Vonage is configured | None (one-way) |

## Technical context

| Interface | Protocol / format | Channel |
|-----------|-------------------|---------|
| SPA to API | HTTP JSON, session cookie and `X-XSRF-TOKEN` header | HTTPS in production (not defined here); port 8000 in Compose |
| Store client to feed | HTTP JSON, `Authorization: Bearer` token | Port 8000 in Compose |
| API to MySQL | MySQL protocol | TCP, port 3306 in Compose |
| API and queue to Redis | Redis protocol | TCP, port 6379 in Compose |
| Queue worker to SMTP | SMTP | `MAIL_HOST` and `MAIL_PORT` (Mailpit on port 1025 by default) |
| Queue worker to Vonage | Vonage SMS API | `VONAGE_KEY` and `VONAGE_SECRET` set |

Sources: `docker-compose.yml`, `frontend/src/lib/api-client.ts` (`VITE_API_URL`), `backend/config/queue.php`, `backend/config/mail.php`.

## Scope

**Inside the system:** product catalogue, sales with stock deduction, invoice numbers and PDF, customer purchase history, lost detection, assignments, KPI ledger, re-engagement offers, the store feed, the SPA, and the console commands for detection and rebuilds.

**Outside the system:**

- Payment. A sale is recorded without a payment step (`backend/app/Domain/Sales/`). Payment handling is not in the code.
- Stock adjustments. There is no screen or endpoint for them yet. Stock is changed by sales and by the rebuild commands (see [RTM gaps](../05-rtm/README.md#gaps)).
- Accounting and tax filing. The tax rate is a single configured value (`CRM_TAX_RATE`).
- Production hosting, backups and monitoring. None are in the repository.
