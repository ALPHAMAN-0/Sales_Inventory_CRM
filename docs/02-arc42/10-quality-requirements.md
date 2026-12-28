# 10. Quality requirements

The quality scenarios below trace to the non-functional and functional requirements in the [RTM](../05-rtm/README.md). A measure is given only where the repository states one.

**Evidence:** `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/app/Providers/AppServiceProvider.php`, `backend/config/crm.php`, `backend/tests/`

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

| ID | Quality | Scenario | Measure | Related requirement | Test |
|----|---------|----------|---------|---------------------|------|
| QS-01 | Correctness | Two buyers race for the last unit. One sale succeeds and the other gets a shortage. Stock never goes negative. | Row lock in `CreateSaleAction`, and `CHECK (quantity >= 0)` in the inventory migration. Measure: no negative stock in the test. | NFR-01 ([RTM](../05-rtm/README.md#non-functional-requirements)) | `backend/tests/Concurrency/OversellPreventionTest.php` |
| QS-02 | Correctness | A recovered customer buys twice. The employee is credited once. | Open assignment closed in one transaction, and a unique key on `kpi_events.assignment_id`. | FR-10 ([RTM](../05-rtm/README.md#functional-requirements)) | `backend/tests/Feature/Crm/KpiRecoveryIdempotencyTest.php` |
| QS-03 | Correctness | A price changes after a sale. The old invoice keeps the old price. | `unit_price` snapshot in `CreateSaleAction`. | FR-06 | `backend/tests/Feature/Sales/PriceSnapshotTest.php` |
| QS-04 | Correctness | A sale fails. No listener runs. | `ShouldDispatchAfterCommit` on `SaleCompleted`. | NFR-03 | `backend/tests/Feature/Sales/SaleCompletedAfterCommitTest.php` |
| QS-05 | Security | An employee tries to assign a lost customer. The request is refused. | `CustomerPolicy::assign` and `AssignCustomerRequest::authorize`. | FR-09, FR-16 | `backend/tests/Feature/Auth/CustomerAssignmentPolicyTest.php` |
| QS-06 | Security | The store feed is called without the `store:read` ability. | `ability:store:read` middleware in `backend/routes/api.php`. | FR-14 | `backend/tests/Feature/Ecommerce/ProductFeedTest.php` |
| QS-07 | Performance | A store client polls the feed. Redis serves repeated requests for `CRM_STORE_CACHE_TTL` seconds. Measure: 300 seconds by default. | `CRM_STORE_CACHE_TTL` in `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`. | NFR-06 | None (no cache test) |
| QS-08 | Performance | A client sends more than 120 API requests per minute. Requests are throttled. Measure: 120 per minute for the SPA API, 60 for the store feed. | `RateLimiter::for('api')` and `RateLimiter::for('store')` in `backend/app/Providers/AppServiceProvider.php`. | NFR-04 | None |
| QS-09 | Operability | A developer starts the full stack on a clean machine. Target: one command. | `docker compose up -d --build` with `docker/php/entrypoint.sh`. | NFR-05 | None (manual check in `README.md`) |

## Measures in the code

- API rate limit: 120 requests per minute per user or IP. Store feed limit: 60 requests per minute. Login limit: 5 per minute for one email and address, 20 for one address.
- Lost threshold: 90 days by default (`CRM_LOST_THRESHOLD_DAYS`). An admin value in the settings table overrides it.
- KPI points per recovery: 10 by default (`CRM_KPI_RECOVERY_POINTS`).
- Tax rate: 0.05 by default (`CRM_TAX_RATE`).
- Feed cache time: 300 seconds by default (`CRM_STORE_CACHE_TTL`).

These are defaults from `backend/config/crm.php` and the rate limiters. The environment can change them.
