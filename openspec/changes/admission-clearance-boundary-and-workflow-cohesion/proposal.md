## Why

The founder clarified that NEXIAM finishes admission checks and enables the applicant to obtain a physical enrollment sheet; the institution's enrollment processing and enrolled outcome are external. Existing enrolling/enrolled stamps drive far more than labels, so removing them requires a complete consumer, authority, history and quota cutover rather than a renamed status badge.

## Founder amendment — 2026-10-19

This amendment supersedes the separate sheet-issue workflow described below. **Confirm Admission Clearance is the final normal NEXIAM action.** Retire the sheet-issue command/API, active sheet-issued milestones and counters, and handoff prompts. Retain existing physical-issue receipts only as read-only history; never infer a handoff from confirmation. Staff see a completed workflow with compact confirmation details and reasoned reopening for corrections. Applicants see a thank-you completion message only while clearance is confirmed; ready, pending and reopened records must not claim completion. External enrollment remains outside NEXIAM. Existing prerequisites, GF-21 scope, receipt/audit/idempotency, freeze/reopening and quota commitments remain unchanged.

## What Changes

- **BREAKING:** Retire new NEXIAM enrolling/enrolled/reverse-enrollment operations and their active human/AI interfaces. Replace them with derived admission-clearance readiness, explicit Registrar confirmation, separate physical enrollment-sheet handoff evidence and reasoned admission-clearance revocation. Never claim external enrollment success.
- Introduce one per-attempt document checklist from the existing requirements domain. Registrar can receive/verify/correct actual documents during admission clearance; confirmed clearance closes ordinary edits until authorized reasoned reopening, not until an external enrollment event NEXIAM cannot observe.
- Require applicable verified documents, accepted application, evidenced assessment, required result issuance/advice, acknowledged selected program and resolved targeted admission follow-ups before clearance confirmation. Readiness is derived; confirmation is an attributable immutable receipt, not another manually editable pipeline status.
- Support PH/Dean digital follow-up resolution and Registrar-recorded verified paper countersignature as different evidence sources. The planned paper method remains unavailable until the founder provides the specimen and approved endorsement/verification policy; no automatic inference from a signature or fabricated PH login.
- Preserve ordinary program pool, choice, acknowledgement and FCFS reservations. Clearance pins the admission program and retains the existing reservation; it is not external final-program truth and does not inherit the old signed-enrollment-paper quota override.
- Map every consumer: Registrar/application detail, applicant portal/schedule/program-choice, Guidance, PH/Dean lists/endorsements, quota/report/export/dashboard, QR/action hub, support conversations/notifications, AI catalog/proposals/projectors, seeds/demo/research/glossary, authority/BR/FR/GF contracts and old migration history.
- Preserve legacy enrollment stamps and associated evidence in historical views without automatically retyping them as clearance or erasing their quota commitments. Reconciliation is explicit and cannot duplicate capacity or manufacture document verification.
- Carry forward the reviewed status accuracy, printing/backlog/exam boundary work and checklist security/correction requirements from the superseded plan. Typed assessment repair remains its owner's R2/R10/R11 dependency, not a parallel implementation.
- Keep unapproved Word official intake, screen-only F2F advice, retrospective conduct and post-clearance correction policy changes separate from ordinary recovery; reason/double-confirm does not waive facts.

## Capabilities

### New Capabilities

- `admission-clearance-endpoint`: Current readiness, Registrar confirmation/revocation, enrollment-sheet handoff, admission-program pinning and safe legacy stamp cutover.
- `admission-requirement-verification`: One per-attempt physical checklist, history, track snapshots, Registrar and own-applicant views, clearance freeze/reopen and action-scoped verification gates.
- `admission-follow-up-paper-evidence`: Targeted PH/Dean digital versus Registrar-verified physical outcome records with document/endorsement provenance and conflict handling.
- `admission-clearance-interface-cutover`: All audience-specific status/actions, quota/report semantics, QR/messaging/notification/AI consumer migration and reviewed workflow fixes.

### Modified Capabilities

None in canonical `openspec/specs/`, where the affected change-local capabilities have not been archived. This change prospectively supersedes the enrolling/enrolled endpoint in D-091 and the final-paper/program/list/commitment portions of D-090 only after task 1.1 propagates the founder correction. Other portions, confidentiality, acknowledgement and ordinary quota rules remain. Exact existing-owner handoffs are in design §8.

## Impact

Selected planning owner: `admission-clearance-boundary-and-workflow-cohesion`. It supersedes `admission-workflow-status-and-document-clearance` as an implementation plan; the previous reviewed package remains historical design/evidence, not a second task queue. Code changes later occur only in `system/`; no code, migrations, seeds, runtime checks, tickets or dependency changes are authorized by this document-writing session.

Affected authority: BR-026 external-enrollment boundary; FR-001/003/004/008–019/028–033/062/084/085, D-090/091, GF-05/06/19/20/21/22/23, requirements evidence and existing domain OpenSpecs. Implementation starts with finite authority/caller/rollout decisions, including the official-result issuance versus late-document order conflict and legacy quota accounting. Independent verified projection/printing repairs need not wait for the supplied paper specimen; paper follow-up activation does.
## Focused document-submission amendment — 2026-10-24 (planning; not implementation approval)

This change's existing Document Requirements capability is amended to cover a bounded applicant document-submission workflow alongside, but separate from, physical inspection and admission clearance: prospective policy in the existing requirement catalog; optional safe reference sample; optional Apply upload when authorized; same-attempt My Application continuity; and fixed-status/track applicability. Preserve the existing Index → Create/Edit management shape and historical requirement, inspection, request, and clearance receipts. Replace visible “container/folder” terminology with **Document / Other**; preserve historical stored kind values and render them through the new safe label without destructive recoding.

Applicant online submission and samples are not physical verification, cannot satisfy clearance by themselves, and cannot block application Submit. Online availability is off for existing requirements; show-optional-upload-on-Apply is subordinate and off by default. For optional requirements, unknown applicability is not independently a clearance blocker. An unresolved mandatory conditional requirement cannot be activated without an institution-approved safe non-disclosure disposition recorded with authorized actor, evidence, and outcome; after activation unresolved cases follow that disposition without inventing an outcome, and physical clearance obligations remain intact. Four fixed native declarations may inform explicit applicability only; no answer creates an obligation automatically. The separate `files-and-storage-foundation` change owns byte containment, quarantine, bounded processing, reservations/accounting, authorized delivery and recovery; this amendment is not a generic storage-management module.

The formal applicant-submission protocol is specified in design §15 and the matching requirement spec: optional upload failures never block otherwise-valid intake; typed per-file receipts distinguish attachment, processing, policy/applicability skips, expiry and failure. Draft/session authority, one-time scoped handles, replay/credential boundaries, current-policy checks and separate digital-copy review are explicit. Fixed-field provenance is retained only for condition-referenced keys, with none for track-only policies. These design decisions do not approve the still-open privacy/legal, consent, sample audience/withdrawal, GF-21, retention, resource-limit, parser/viewer, storage-recovery or fixed-field provenance gates. Tasks §17 own execution and explicit contract completion.

The existing implementation artifacts were historically checked and their verification claims remain intact; this amendment adds a new unchecked phase. No source, migration, package, runtime, test, build, seed, or release change was performed. Formal and operational policy, consent/collection authority, exact grants/scope, retention/expiry and finite resource limits remain mandatory decision gates rather than inferred approvals.

## Public synthetic-demo release authority

Founder explicitly confirmed the current live records are synthetic demonstrations and requested full end-to-end upload publication with granular commits. The release is limited to a conspicuously labelled synthetic-only demonstration on a dedicated persistent database/runtime, preserving the current dataset by paired clone rather than reset/reseed. The shared public database stays excluded from document ingress. This does not approve real applicant collection, institutional privacy/retention policy or the deferred general conditions builder. Execution contract§10 and tasks§18 own the finite release.
