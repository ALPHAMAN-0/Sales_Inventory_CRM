# ADR-0004: Sanctum cookie auth for the SPA and token abilities for the store feed

**Date**: 2026-07-27
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown; 2026-07-27 is the date prefix of the earliest migration file.

## Context
The SPA runs on `localhost:5173` and the API on `localhost:8000`. These are
different origins on the same site. A third-party store also needs read access
to the product feed, without a browser session. The personal access token table
is part of the schema.

## Decision
We use Laravel Sanctum. The SPA uses the session cookie with the XSRF header,
and CORS allows credentials for the listed origins. The store feed uses a
Sanctum token that must have the `store:read` ability.

## Alternatives Considered
### Alternative 1: JWT bearer tokens for the SPA
- **Pros**: No server session. Works across any origin.
- **Cons**: Token storage and revocation in the browser.
- **Why not**: (inferred) Sanctum cookie auth is wired in `backend/config/sanctum.php`, `backend/config/cors.php` and `frontend/src/lib/api-client.ts`.

### Alternative 2: Same-origin proxy in Vite
- **Pros**: No cross-origin cookies.
- **Cons**: Only used in dev. Not a production setup.
- **Why not**: The proxy is in `frontend/vite.config.ts` as a commented fallback, not the default.

## Consequences
### Positive
- One auth system for both the SPA and the feed.
- Feed tokens can be limited to one ability and revoked.
### Negative
- Cookie auth needs CORS and `SANCTUM_STATEFUL_DOMAINS` set correctly for each origin.
### Risks
- Misconfigured `SESSION_DOMAIN` or `SANCTUM_STATEFUL_DOMAINS` breaks login silently for the SPA.
