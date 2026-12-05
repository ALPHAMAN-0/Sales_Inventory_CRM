---
status: accepted
date: 2026-12-05
decision-makers: project maintainers
---

# Use Markdown Architectural Decision Records

## Context and Problem Statement

Architectural decisions in this project were not written down, so the reasons behind the current design are hard to recover. Some are explained only in code comments and in the root notes (`ARCHITECTURE.md`, `README.md`). A new contributor cannot see the reasons without reading the code. How should decisions be recorded so they stay next to the code and are easy to review?

## Decision Drivers

* Decisions must sit in the repository, next to the code they describe.
* A record must show the options that were considered, not only the result.
* The format must be plain text that can be reviewed like code.

## Considered Options

* MADR (Markdown Architectural Decision Records) in `docs/04-adr/`
* Nygard-style ADRs
* A wiki page outside the repository
* No written records

## Decision Outcome

Chosen option: "MADR in `docs/04-adr/`", because it is plain Markdown that lives in the repository, is reviewed with the code, and has a well-known structure that records options and trade-offs, not only the result.

### Consequences

* Good, because every significant decision has a dated, reviewable record.
* Good, because new contributors can read why the design is the way it is.
* Bad, because each significant change needs a short extra document.

### Confirmation

Changes to the architecture come with a new ADR in the same commit (or pull request) as the code change, and the [ADR index](README.md) lists every record. The checker `check_docs.py` verifies that each ADR file is listed in the index and in arc42 §9.

## More Information

Backfilled on 2026-12-05 from the code and converted to MADR on 2026-12-06. Evidence: `docs/adr/` (the folder added by commit `019cb32`), `ARCHITECTURE.md`, `README.md`. This record replaces the 2026-12-05 Nygard-format record `0001-record-architecture-decisions.md`. The earlier record gave the date as unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.

MADR: https://adr.github.io/madr/
