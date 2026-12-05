# ADR-0001: Record architecture decisions

**Date**: unknown
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown.

## Context
The system has several decisions that shape the code: the monolith layout, the
locking strategy for stock, the auth model and the ledger design. Some are
explained only in code comments and in the root notes (`ARCHITECTURE.md`,
`README.md`). A new contributor cannot see the reasons without reading the code.

## Decision
We record each architecture decision as a short Nygard-style ADR in `docs/adr/`,
using the template in `docs/adr/template.md`.

## Alternatives Considered
### Alternative 1: Keep decisions in the root notes only
- **Pros**: One place for the architecture. Already in use (`ARCHITECTURE.md`).
- **Cons**: No status, no history, and no alternatives. The notes are short.
- **Why not**: The notes do not record what was rejected or why.

### Alternative 2: Record decisions in the code comments
- **Pros**: Lives next to the code.
- **Cons**: Hard to find. Mixes reasons with implementation.
- **Why not**: (inferred) Comments are used for the locking and listener reasons, and these are now also in the ADRs.

## Consequences
### Positive
- Decisions are easy to find and to review in pull requests.
- Each decision has a status and a date basis.
### Negative
- Each change of direction needs a new ADR, which takes time.
### Risks
- ADRs in this set are reconstructed from code. They may miss reasons that only the authors know.
