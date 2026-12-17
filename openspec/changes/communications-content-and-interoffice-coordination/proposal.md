## Why

Staff navigation calls the mixed FAQ/internal-procedure catalog “FAQs”, and management routes expose implementation terminology instead of the visible workspaces. Registrar’s current Messages surface supports applicant inquiries, not two-way Registrar–Guidance staff coordination; the founder requested evidence-first investigation before planning the content split and publication convenience.

A separate program/cycle quota-governance discussion already supports narrowly granted Registrar participation with Guidance/academic staff; preserve it. The missing path is a general office-addressed operational conversation in Messages, not all inter-office communication.

**Status: founder-approved implementation scope (2026-10-24), implemented in `system/`, with public asset activation still pending.** `IMPLEMENTATION-CONTRACT.md` records the selected decisions. This does not convert engineering proof into research acceptance or retroactively change prior feature ownership.

## What Changes

- Separate staff FAQ management from internal policy/procedure management. Retain one existing Communications & Support navigation group; FAQs and Policies & Procedures are siblings, with separate Public/Internal policy lists and editors.
- **BREAKING:** replace mixed `/knowledge` management and ambiguous staff policy paths with audience-explicit route families. Controllers, navigation, links, notifications, Xiam guidance, tests and pending durable links were migrated before removing mixed management routes; active public `/faqs` and `/policies` readers and private source IDs/history stay unchanged. Existing notification payload bytes are not rewritten; typed office-inquiry projection emits the current destination.
- Add optional default-Off **Publish after saving** for public policies only, subject to explicit publisher authority, exact revision, transactional/idempotent save+publish and existing policy-dependent FAQ invalidation. This is not privacy-policy designation, author self-approval or a background auto-publisher.
- Add a separately authorized Registrar–Guidance operational conversation collection within Messages, not a change of applicant-inquiry participants or confidential PH/Dean case membership. The approved scope is office-addressed and same-institution/active-cycle, with optional typed applicant/session context only when existing visibility rules allow it; authorized Registrars and Guidance personnel are grant-listed in GF-21.
- Produce a source → requirement → research-item/task → page/state → test trace. Distinguish current instrument wording about handoff information from a direct-messaging claim; preserve all researcher-authored instruments and record gaps instead of rewriting questionnaires to fit delivery.
- Ship in independent bounded cuts: content separation/routes; public-policy publish convenience; office coordination persistence/access; office inbox/send/read/recovery; private verification, granular commits and separately authorized live activation.

## Capabilities

### New Capabilities

- `communications-content-workspaces`: separate FAQ and public/internal-policy management, full route/caller cutover, preserved classifications and existing governance.
- `public-policy-save-and-publish`: explicit optional exact-revision save+publish convenience using existing policy authority and receipts.
- `registrar-guidance-coordination`: bounded staff-only office-addressed conversations, fresh GF-21 office/institution/cycle scope, reliable send/read/unread and no protected-record access escalation.
- `communications-evidence-trace`: instrument/legacy/runtime evidence, honest feature coverage and per-cut acceptance/deployment gates.
- `unified-governance-messages`: central authorized discovery and continuation of existing governance discussions with original thread identity/protocol.
- `applicant-inquiry-handling`: same-office named handling, linked closed-inquiry follow-up and separately reviewed internal assistance without transcript forwarding.

### Modified Capabilities

No matching affected capability is currently promoted under `openspec/specs/` (the inspected main store contains print-quality only). The new capability specs prospectively supersede only their explicitly named behavior in existing change-owned `public-faq-canonical-surface-and-governance`, `public-content-source-and-navigation-cohesion`, `shared-public-communications` and `unified-messaging-hub-and-attention-pulse`. Their previous delivery evidence remains historical; applicant/case messaging and legal consent contracts remain independent.

## Impact

- Implementation owner: this change for the bounded behavior and its final public asset activation, with domain handoffs to existing content, notification, audit, authorization and Xiam owners. No prior delivery is unarchived or relabeled as this new feature.
- Expected application areas: `system/routes/web.php`; staff navigation/Setup links; Knowledge and Communications policy controllers/queries/pages; public-policy commands and receipts; Messages hub/controller/shared workspace; new office-coordination domain components; badge/notification and audit integration. Exact file/actions and evidence are in design/tasks.
- The approved live cut uses only the two named additive migrations and six office-coordination helper-role permissions, applied after a verified public backup. It preserves real-person data and current privacy gates; no dependencies, role middleware, shared reset/reseed, broad public demo data or automatic public exposure.
- Public policy legal/consent selection and independent FAQ/internal-document review remain unchanged. Research manuscripts/questionnaires are evidence inputs, not edit scope.
