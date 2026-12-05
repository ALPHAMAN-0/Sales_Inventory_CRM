---
status: accepted
date: 2026-07-27
decision-makers: project maintainers
---

# Sanctum cookie auth for the SPA and token abilities for the store feed

## Context and Problem Statement

The SPA runs on `localhost:5173` and the API on `localhost:8000`. These are different origins on the same site. A third-party store also needs read access to the product feed, without a browser session. How should the system authenticate the SPA users and the store client?

## Decision Drivers

* One authentication system for the SPA and the feed.
* The store token must be limited to one ability and revocable.
* Cross-origin cookies must work over plain HTTP in local development.

## Considered Options

* Laravel Sanctum: session cookie with the XSRF header for the SPA, and API tokens with abilities for the store feed
* JWT bearer tokens for the SPA
* A same-origin proxy in Vite

## Decision Outcome

Chosen option: "Laravel Sanctum", because it gives the SPA a session cookie and the store client a token with one ability, using one package. The store feed token can be limited to `store:read` and revoked.

### Consequences

* Good, because one authentication package serves both the SPA and the feed.
* Good, because feed tokens can be limited to one ability and revoked.
* Bad, because cookie auth needs CORS and `SANCTUM_STATEFUL_DOMAINS` set for each origin.
* Bad, because a wrong `SESSION_DOMAIN` or `SANCTUM_STATEFUL_DOMAINS` can break login for the SPA without a clear error.

### Confirmation

`backend/bootstrap/app.php` calls `statefulApi()` and aliases `ability`. `backend/config/sanctum.php` and `backend/config/cors.php` set the origins and `supports_credentials`. `frontend/src/lib/api-client.ts` sets `withCredentials` and `withXSRFToken`. The store routes are in `backend/routes/api.php`, and `backend/tests/Feature/Ecommerce/ProductFeedTest.php` checks the ability gate.

## Pros and Cons of the Options

### JWT bearer tokens for the SPA

* Good, because there is no server-side session, and it works across origins.
* Bad, because the browser must store the token, and revoking it is harder (inferred).
* The repository wires Sanctum cookie auth instead, in `backend/config/sanctum.php`, `backend/config/cors.php` and `frontend/src/lib/api-client.ts`.

### Same-origin proxy in Vite

* Good, because cross-origin cookies are not needed.
* Bad, because it is for development only. The proxy is a commented fallback in `frontend/vite.config.ts`, not the default.

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `backend/config/sanctum.php`, `backend/config/cors.php`, `backend/bootstrap/app.php`, `backend/routes/api.php`, `frontend/src/lib/api-client.ts`, `frontend/vite.config.ts`. The date is the date of the first commit that added `backend/config/sanctum.php`. The original decision date is unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.
