# Sales, Inventory & CRM: documentation index

These docs describe the code as it is in this repository. They were
reconstructed from the code, config and README on 2026-12-05.

## What is in this folder

| Folder | What it holds |
|--------|---------------|
| [architecture/](architecture/README.md) | arc42 architecture documentation, one file per section (sections 1 to 12). |
| [adr/](adr/README.md) | Architecture Decision Records. Each file records one decision. Template: [adr/template.md](adr/template.md). |
| [requirements/](requirements/traceability-matrix.md) | Requirements traceability matrix (requirements, design, code, tests). |

The top-level `README.md` is the user-facing guide (setup, demo, API table).
The root-level notes `ARCHITECTURE.md`, `CLAUDE.md` and the `*.md` component
notes were already in the repository and are not part of this docs set.

## Docs as code

- Docs live in this repository, next to the code they describe.
- Docs are Markdown. Diagrams are Mermaid, so they render on GitHub.
- Change the docs in the same pull request as the code they describe.
- A new architectural decision gets a new ADR in [adr/](adr/README.md).
  Never rewrite an accepted ADR. Supersede it with a new ADR and mark the
  old one as superseded.
- Every new requirement gets a row in the
  [traceability matrix](requirements/traceability-matrix.md).
- Never put secrets, passwords, tokens or personal data in the docs. Name
  environment variables, but do not copy their values.
