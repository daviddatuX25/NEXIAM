## Context

The founder approved four fixed native intake fields and rejected the full-builder approach. This change is the sole prospective owner for those fields; `applicant-form-builder-and-published-questions` is superseded, not another implementation queue. Planning approval does not resume implementation.

Existing evidence is preserved in the old HANDOFF's read-only task-group-1 inventory. Actual runtime is Svelte 5/Inertia Svelte and Compose under `system/`. Existing public/staff/portal intake, typed AdmissionAttempt storage, cycle field policy and import Actions remain the integration points. Legacy applicant journey evidence: `legacy_codebase/application/resources/js/Pages/Applications/Apply.svelte` and `app/Http/Requests/StoreApplicationRequest.php`. Preserve the familiar layout, rewrite only necessary safety boundaries.

## Goals / Non-Goals

**Goals:** ordinary optional typed fields; native current layout; consistent channel validation; applicant-own and scoped Registrar access; retained consent and correction provenance; no document side effects.

**Non-Goals:** form-js or another dependency, full canvas, dynamic questions, generic answer JSON, form publications/version browser, in-place source CRUD, source identities/migrations, strand/sheet formatting repair, admission-support changes, document requirements/uploads/storage implementation, public release or real-data activation.

## Decisions

### 1. Fixed field contract, not a configurable question engine

Code-owned keys and neutral synthetic-development wording:

| Key | Question | Meaning |
|---|---|---|
| `indigenous_peoples_status` | Do you identify as Indigenous Peoples (IP)? | Applicant self-identification |
| `pwd_status` | Do you identify as a person with disability (PWD)? | Self-identification, not accommodation request |
| `solo_parent_status` | Are you a solo parent? | Applicant, not applicant's parent |
| `four_ps_status` | Are you a registered 4Ps beneficiary? | Applicant beneficiary status |

All accept exactly `yes`, `no`, or `prefer_not_to_disclose`. An explicit choice among these three options is required upon new submission; no blank or pre-selected default exists, ensuring intentional interaction without forced disclosure. Historical attempts remain null in the database and display as Unanswered. Partial corrections preserve omitted fields (`sometimes|required`). Reject booleans, unknown tokens, and coerced truthy values. No proof upload or dependent details.

Use nullable typed attempt attributes/columns and one shared finite value type/validator, not a generic answer ledger or per-form schema. Historical attempts remain null with no inferred answer. Partial correction omission means unchanged; explicit update requires an allowed enum choice. Preserve existing command concurrency, idempotency and lifecycle behavior.

### 2. Preserve the current native journey

Insert the four controls together after program preferences and before existing consent. If documents supply their separately authorized entry section, it remains after questions and before consent. Reuse current labels, selects, errors, spacing and responsive controls; no new wizard or staff Setup screen. Existing applicant correction/amendment restrictions continue; no unrestricted portal editor.

Public, staff walk-in, correction/amendment and import call the same value validator through existing ordinary Actions. Persist answers atomically with existing attempt/row writes and correction provenance; failed validation or missing assent causes no partial attempt/answer writes. Preserve existing retry receipts, unique constraints and per-row import isolation. New import columns use the fixed keys and exact tokens, with blank as unanswered; outbound import review remains limited to the authorized Registrar workflow, not generic data export.

Exclude these answers from browser session/local-storage drafts and clear stale stored keys during draft hydration. Preserve unrelated draft recovery and retain entered answers only in active page memory for recoverable validation errors. This avoids persisting sensitive values on shared devices without adding a new draft-retention policy.

### 3. Ordinary intake integration with restricted projections

Applicant sees only their own answers. Registrar capture/view/correct uses current GF-21 CapabilityAuthorizer decisions, institution/cycle and existing lifecycle scope; no legacy role middleware or blanket role grants. A generic applicant-view grant alone is insufficient: the field-purpose boundary must explicitly allow the Registrar intake workflow. Inventory and record exact existing capability mapping before code; do not invent permission strings or silently grant new access. Guidance, generic lookup, sheets, general reports/exports and Xiam receive no declaration values. Enforce omission server-side, not by hidden UI.

Audit mutation identity, actor, purpose and correction linkage without copying values into generic logs. Protected correction evidence follows existing restricted storage. Working applicant-record retention is five years after cycle closure, subject to institutional approval and holds; audit/security evidence has the existing seven-year default. No separate indefinite retention.

### 4. Policy assent across channels; no invented evidence

Use the designated immutable PublicPolicy revision/digest receipt under D-086. Public, staff walk-in and every imported row need explicit applicant assent, never inferred from a staff click, file upload, batch title or current policy alone. The previous inventory found public receipt support but no equivalent walk-in/import evidence. Before implementing these channels, record the approved capture/verification mechanism and receipt contract; unresolved evidence is a gate, not permission to invent paper/checkbox/legal wording. Existing interoffice consent does not substitute for applicant assent.

Synthetic-only demonstration until institutional policy covers subjects, wording, support-context purpose, access and retention. No automatic public activation. Do not copy stale demo policy grade language or revive D-086-retired GWA collection.

### 5. Document work remains independent

Leave `admission-clearance-boundary-and-workflow-cohesion` and its document-submission companion plan, and `files-and-storage-foundation`, untouched. Document Requirements alone owns optional upload toggles, timing, applicability, sample/proof distinction, private files, review and satisfaction. The four declarations neither create requirements nor satisfy them. No builder publication IDs or new generic question API are prerequisites for the document plan; any future authorized applicability integration uses scoped typed facts under that document owner's explicit contract.

## Risks / Trade-offs

- [Parallel edits in Apply/Create/Edit/requests/Actions/imports] → inspect current owner changes before each edit; serialize shared integration; never restore/revert unrelated work.
- [Normal fields mistaken for unrestricted metadata] → explicit Registrar purpose-shaped server projections and negative disclosure proof.
- [Consent channel gap] → retain explicit capture/verification gate and block affected real collection; synthetic fixtures are not institutional approval.
- [Fixed schema requires code to add questions] → accepted simplicity; no speculative generic engine.
- [Older builder references] → mark the old plan superseded and update master checkpoint; historical research/inventory remains evidence only.

## Migration Plan

After separate implementation authorization: inspect current source/schema and resolve gates; add nullable fields without backfill; integrate all listed channels and scoped projections; exercise synthetic isolated Compose tests and actual compiled desktop/mobile UI; provide guarded demo credentials/recreate commands in HANDOFF. No shared seed/reset, deployment or public data mutation. Rollback disables collection/projections while retaining accepted values, receipts and correction history; no destructive schema rollback.

## Open Questions / Gates

- Exact existing capability/action mapping and protected correction/audit storage must be verified against current source before implementation.
- Approved staff walk-in and per-row import applicant-assent capture/verification mechanism remains unresolved; do not infer one.
- Institutional policy wording/coverage and real activation remain release gates. Neutral synthetic wording above is not claimed legal approval.
- Implementation remains paused until explicitly authorized. No full-builder gates or source/sheet repairs are inherited.
