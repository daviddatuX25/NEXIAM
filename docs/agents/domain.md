# Domain Docs

How engineering skills should consume this repo's domain documentation.

## Before exploring, read these

- `CONTEXT.md` at the repo root, or `CONTEXT-MAP.md` if present (then read relevant context files).
- Relevant ADRs under `docs/adr/`; in a multi-context repo, also check context-scoped ADRs.

If these files do not exist, proceed without creating them unless a domain-modeling task establishes that need. NEXIAM's `docs/project-context.md`, greenfield contracts, and approved OpenSpec changes remain binding.

## File structure

This repo currently uses a single-context layout. Add `CONTEXT.md` and ADRs only when needed by domain-modeling work; do not create a parallel context structure by default.

## Use the glossary's vocabulary

Use established domain terms from the relevant context file. If a needed term is missing or overloaded, flag it for domain modeling rather than silently inventing a synonym.

## Flag ADR conflicts

Surface any conflict with an existing ADR explicitly rather than silently overriding it.
