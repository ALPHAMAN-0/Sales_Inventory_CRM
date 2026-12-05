# 10. Quality requirements

## Quality tree

```mermaid
flowchart TD
    q["Quality"] --> c["Correctness"]
    q --> s["Security"]
    q --> p["Performance"]
    q --> m["Maintainability"]
    q --> o["Operability"]
    c --> c1["No overselling"]
    c --> c2["Exactly-once KPI credit"]
    c --> c3["Stable price history"]
    s --> s1["Role checks on writes"]
    s --> s2["Token ability for feed"]
    p --> p1["Feed cache"]
    p --> p2["Rate limits"]
    m --> m1["Domain modules"]
    o --> o1["One command local setup"]
```

## Quality scenarios

| ID | Quality | Scenario | Measure in code | Test |
|----|---------|----------|-----------------|------|
| QS-01 | Correctness | Two buyers race for the last unit. One sale succeeds and the other gets a shortage. Stock never goes negative. | Row lock in `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `CHECK (quantity >= 0)` in the inventory migration. | `backend/tests/Concurrency/OversellPreventionTest.php` |
| QS-02 | Correctness | A recovered customer buys twice. The employee is credited once. | Open assignment closed in one transaction, unique key on `kpi_events.assignment_id`. | `backend/tests/Feature/Crm/KpiRecoveryIdempotencyTest.php` |
| QS-03 | Correctness | A price changes after a sale. The old invoice keeps the old price. | `unit_price` snapshot in `backend/app/Domain/Sales/Actions/CreateSaleAction.php`. | `backend/tests/Feature/Sales/PriceSnapshotTest.php` |
| QS-04 | Correctness | A sale fails. No listener runs. | `ShouldDispatchAfterCommit` on `SaleCompleted`. | `backend/tests/Feature/Sales/SaleCompletedAfterCommitTest.php` |
| QS-05 | Security | An employee tries to assign a lost customer. The request is refused. | `CustomerPolicy::assign` and `AssignCustomerRequest::authorize`. | `backend/tests/Feature/Auth/CustomerAssignmentPolicyTest.php` |
| QS-06 | Security | The store feed is called without the `store:read` ability. | `ability:store:read` middleware in `backend/routes/api.php`. | `backend/tests/Feature/Ecommerce/ProductFeedTest.php` |
| QS-07 | Performance | A store client polls the feed. Redis serves repeated requests for 300 seconds by default. | `CRM_STORE_CACHE_TTL` read in `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`. | None (no cache test) |
| QS-08 | Performance | A client sends more than 120 API requests per minute. Requests are throttled. | `RateLimiter::for('api')` in `backend/app/Providers/AppServiceProvider.php`. | None |
| QS-09 | Operability | A developer starts the full stack on a clean machine. | `docker compose up -d --build` with `docker/php/entrypoint.sh`. | None (manual, `README.md`) |

## Measured numbers in code

- API rate limit: 120 requests per minute. Store feed limit: 60 requests per minute.
- Lost threshold: 90 days by default.
- KPI points per recovery: 10 by default.
- Tax rate: 0.05 by default. Source: `backend/config/crm.php`.
- Feed cache TTL: 300 seconds by default.

These are defaults from config. The environment can change them.
