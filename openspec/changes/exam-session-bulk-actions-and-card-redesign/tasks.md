## 1. Backend bulk endpoint contract

- [x] 1.1 Add `BulkExamSessionActionRequest` validation for nonempty existing integer `session_ids`, allowed booking mode, and optional maximum-500-character reason.
- [x] 1.2 Add authenticated exam scheduling routes and `ExamSessionController` bulk endpoints guarded by `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE`.
- [x] 1.3 Implement bulk publish through existing preflight and publication Action per eligible draft; continue processing independent sessions and return published/skipped counts with reason summaries.
- [x] 1.4 Implement bulk booking-mode update using the explicit requested `open_for_reservation` or `staff_only` target and return updated count/target.
- [x] 1.5 Implement bulk cancellation through `CancelExamSession` with each session's current version, an explicit UI reason (endpoint fallback `Bulk cancelled by administrator`), and accurate cancelled count.
- [x] 1.6 Add focused backend contract coverage for validation, capability denial, per-session state/preflight failures, partial summaries, target-mode behavior, cancellation reason/audit, and count accuracy.

## 2. Shared session selection and bulk-action UI

- [x] 2.1 Introduce canonical `selectedSessionIds` state shared by the table and card presentations; preserve selection across view changes and provide clear selection/count.
- [x] 2.2 Add current-display-only select-all semantics with accessible scope wording and retain existing selections outside the displayed set.
- [x] 2.3 Add bulk publish, explicit target booking-mode, and reason-required cancel controls wired to their corresponding endpoints; show authoritative success/partial/error feedback.
- [x] 2.4 Add focused UI coverage for selection parity, clear/select-all scope, action submission, required cancellation reason, and partial publish feedback.

## 3. UI Lab card redesign and end-to-end verification

- [x] 3.1 Redesign session cards with craft-card treatment, clean key metrics, and `grid-cols-1 md:grid-cols-2 xl:grid-cols-3` responsive layout.
- [x] 3.2 Add accessible card selection controls connected to shared selection and a floating selected-count action bar that remains usable without obscuring content.
- [x] 3.3 Verify table/card selection parity and representative publish, booking-mode, and cancellation flows on `/exams/sessions` at mobile and desktop sizes; record observed evidence and update this change's delivery handoff/checkpoint as required.

## 4. Backend feedback recovery — 2026-10-15

- [x] 4.1 Trace rejected bulk cancellation to discarded Action reasons and scan system FormRequest/controller/client feedback boundaries.
- [x] 4.2 Surface existing Inertia validation errors through the shared toast manager without replacing inline validation; remove event subscriptions on unmount.
- [x] 4.3 Preserve exam bulk rejection reasons and use error/warning/success severity for zero/partial/full success; retain cancellation input on request validation failure.
- [x] 4.4 Verify focused backend/frontend regressions and compiled-browser rejected cancellation and invalid-reason recovery; record scan findings and runtime limits in HANDOFF.
