# Proposal: Consultation Delivery, Print, and Online Cohesion

## Why

The prior implementation conflated preparing/printing result sheets, result issuance, scheduling, and consultation. The founder now requires Online as the policy default and an explicit F2F mode with optional online exceptions, while retaining existing F2F counseling and independent print/delivery evidence. Policy preferences must not silently convert bookings or publish results.

This change separates consultation medium, booking path, result delivery channel, and physical print confirmation. Setup selects Online (the default) or F2F; F2F may optionally allow explicit individual online exceptions without a reason/target form. Ordinary F2F counseling remains available and unchanged. Policy changes do not mass-convert bookings or issue results. Explicit Start creates a signed, scoped individual online encounter with real media admission/control. The wider cut also targets frozen documents, append-only print receipts, and independent generation-bound notices; reopened audit tasks remain pending until their own evidence exists.

**Founder deferral amendment:** Online consultation calls are deferred behind a deployment-level environment switch, independently of online result publication. While disabled, calls and their controls are unavailable even when a saved cycle policy permits them. Existing F2F work and result delivery remain available; the switch does not rewrite saved policies.

## What Changes

1. **Document Authority and Frozen Snapshot**: `ResultDocument` becomes the immutable subject for printing and delivery. The entire applicant-safe template payload (identity, scores, converted ratings, aptitude labels, recommendation provenance, approved notes) is frozen at preparation along with template content/bytes and checksum. The attempt maintains a current-document pointer with an immutable successor chain; stale documents cannot be printed or delivered as current.
2. **Physical Print Confirmation Receipts**: Physical printing is confirmed via append-only receipts (`result_document_print_receipts`) recording institution, attempt, document, actor, timestamp, and optional job-item linkage. Batch and manual printing confirmations append receipts; corrections append correction evidence rather than deleting records. No renderer completion, browser print-dialog event, or download marks a sheet as physically printed.
3. **Multi-Channel Result Delivery**: Overhauls `ResultRelease` into an attributable multi-channel delivery ledger (`physical`, `portal`, `email`) for the current document. Physical delivery requires current physical print confirmation, a recorded consultation decision, and explicit staff handover attestation on the result-sheet/delivery surface (not in the counseling decision modal). Portal issuance grants authenticated applicant access to the official sheet artifact without equating issuance to download. Direct email attachments remain gated behind privacy policy; authenticated portal-link notifications are used instead. Retraction invalidates future digital access while preserving physical handover history.
4. **Setup-Owned Consultation Modes**: Existing `ConsultationPolicy` and `ManageConsultationPolicyAction` store `normal_method` and `allow_online_exceptions`. Online is the unsaved/new-row default; F2F permits online starts only when its optional checkbox is enabled. Historical exception rows are not authority. Migrate every `online_enabled` caller, preserve intentional prior Off as F2F without exceptions, and fence/terminate access only when effective online permission is removed.
5. **Preserved Ordinary F2F Counseling Experience**: The current daily queue, session list/Create/Edit, direct lookup, applicant workspace, and five-card decision modal remain visually and structurally unchanged. No medium selectors, handover checkboxes, counselor pickers, or media panels are added to normal F2F pages. Only a subtle Setup link and conditional explicit Start online consultation action are added where applicable. F2F decision submissions create and link internal encounters server-side.
6. **Explicit Online Consultation Encounters**: When effective mode permission and real media readiness permit it, an eligible scheduled/direct applicant may be explicitly started in a dedicated online view with the acting counselor pinned as host. Starts are POST/idempotent and freshly scoped; admission and room control are authenticated and fail closed. Online admission/end never automatically records an outcome.
7. **Schedule Event Identity and Decoupled Notifications**: Introduces `schedule_generation` on consultation sessions, incremented only on relevant schedule/medium/counselor/window/capacity changes. Notification events (`consultation.appointment_confirmed.v1`, `.appointment_changed.v1`, `.appointment_cancelled.v1`, `.reminder.v1`, `.direct_invited.v1`, `result.paper_ready.v1`, `result.digital_issued.v1`) are generation-bound and decoupled: appointment confirmation never implies paper readiness, and paper readiness never implies delivery or consultation completion.
8. **Decoupled Nested Release Gates**: Replaces `isResultReleased` checks in `RecordConsultationDecision` and downstream `SetGuidanceProgramPool` with accepted attempt + current finalized/prepared result + latest advised decision. Consultation decisions are recorded without requiring prior release, preventing transaction rollbacks during unreleased F2F or online consultations.

## Capabilities

### New Capabilities

- `result-document-authority`: Immutable frozen input snapshot, current-document pointer on admission attempts, revision checksums, successor chain, and private artifact manifest (PDF/DOCX).
- `physical-print-confirmation`: Document-bound append-only physical print receipts (`result_document_print_receipts`), staff attestation, correction provenance, and decoupling from rendering jobs.
- `result-delivery-channels`: Attributable multi-channel issuance ledger (`result_releases` with channels `physical`, `portal`, `email`), explicit physical handover attestation linking consultation receipts, portal issuance access control, and historical retraction.
- `consultation-policy-and-exceptions`: Versioned Online/F2F mode, Online default, and optional F2F-only online exception permission.
- `online-consultation-encounter`: Explicit individual online encounter starts for eligible scheduled/direct applicants, signed admission, truthful readiness, and pending media-close semantics.

### Modified Capabilities

No existing specs in `openspec/specs/` cover consultation delivery or print releases. All specification requirements are established through the change-local delta specifications above.

## Non-Goals

- Redesigning the Guidance consultation daily queue, session list, direct lookup, applicant workspace, or five-card decision modal.
- Adding medium dropdowns, handover checkboxes, or media frames to ordinary face-to-face consultation pages.
- Public media hosting or open unauthenticated Jitsi rooms (anonymous joins are strictly prohibited).
- Unapproved email attachments containing raw score sheets (authenticated portal links are used exclusively).
- Replacing Spatie permissions or role helpers with raw role middleware.
- Allowing AI models to mutate consultation decisions, media controls, print receipts, or Setup policy.
- Treating PDF rendering, document download, or browser print dialog triggers as physical print confirmation.
- Rolling back consultation decisions if after-commit notifications fail.

## Impact and Authority

- **Owning Change**: `openspec/changes/consultation-delivery-print-and-online-cohesion`
- **Governing Plan**: `docs/planning/consultation-print-release-implementation-plan.md` (incorporating founder amendment §2.1)
- **Authority Order**: Founder decisions (D-010, D-044, D-077, D-078, D-080, D-087, D-090, D-091, D-092, D-093) -> Master Reference -> GF contracts (GF-04, GF-05, GF-06, GF-07, GF-08, GF-11, GF-12, GF-20, GF-21, GF-22) -> active OpenSpec -> tests -> legacy evidence.
- **Affected Subsystems**: `system/app/ResultSheet/`, `system/app/Release/`, `system/app/Consultation/`, `system/app/Scheduling/`, `system/app/Notifications/`, `system/app/Admission/`, `system/resources/js/Pages/Consultation/`, `system/resources/js/Pages/Release/`.
- **Database Changes**: Add current-document pointer to `admission_attempts`; create `result_document_print_receipts`; update `result_releases` schema (channel, result_document_id, print_receipt_id, consultation_encounter_id, partial unique index); add online permission to existing cycle-scoped `ConsultationPolicy` via additive rename preserving historic values; retain existing exception table as historical data only; create `consultation_encounters`; add `schedule_generation` to `consultation_sessions` and `consultation_assignments`.
- **Locking Discipline**: `AssignmentPlanningMutex::DOMAIN_CONSULTATION` for cycle root; ascending session ID order; ascending attempt ID order; assignment/encounter; document/print/delivery; pool/quota/referral locks.
