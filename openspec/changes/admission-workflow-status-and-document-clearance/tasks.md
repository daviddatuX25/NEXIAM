> SUPERSEDED TASK GRAPH, 2026-10-07: These unchecked tasks are historical, not an active implementation queue. Use [`admission-clearance-boundary-and-workflow-cohesion/tasks.md`](../admission-clearance-boundary-and-workflow-cohesion/tasks.md). No task is falsely marked delivered or deleted.

# Final workflow/status and document-clearance implementation plan

Planning only. All software tasks below are pending. This change is the selected owner for its bounded work; use the owner/dependency table in design §2. Schema completion is not institutional or runtime readiness. Preserve concurrent edits and re-read each target before implementation. One coordinated delivery pass includes verification and reviewer correction; it is not a promise of flawlessness.

## 1. Authority, trace and rollout readiness

- [ ] 1.1 Record founder-approved pre-enrollment checklist updates and final-enrolled read-only boundary in GF workflow/domain/UX and E2-S03/05/13–16 traces. Reconcile acceptance versus physical verification and the stale glossary acceptance gate; preserve current acceptance/exam semantics and institutional release/enrollment completion gate.
- [ ] 1.2 Approve and implement the GF-21 `registrar.documents.verify` matrix entry, exact resource scope and seed/delegation policy. Confirm existing read authorities for application/eligibility/own-applicant views. No role middleware or automatic cross-office grants.
- [ ] 1.3 Resolve applicant `new`/freshman/transferee/ALS mapping and catalog-versus-ground-truth item coverage, including folder scopes. Freeze the requirement-set initialization/reconciliation policy and document specific earlier acceptance/exam gates only if separately verified; do not invent them.
- [ ] 1.4 Inventory all actual human/API/assistant preflight and final Action callers for release, channel delivery, checklist and enrolling/enrolled. Name exact mutex/root/item/ledger lock order and migration rollout preview. Confirm scope with matching owner contracts before each cut, not blanket authority from action-core/public-content.
- [ ] 1.5 Record current evidence for audit leads without rerunning reported failures to dispute them. Trace legacy ApplicationController/Applications Show, portal schedule, release/print and signed-paper workflows; classify preserve/rewrite/decision-required for WSC-S01–08. Capture visible loading/empty/denied/stale/error/retry/terminal states and existing sibling component patterns.

## 2. Independent confirmed defect and projection repairs

- [ ] 2.1 Repair the current batch-print model type mismatch, if still present, using canonical Assessment GradingSession at every affected history caller. Prove the actual authorized batch-print route renders applicants/history and handles denied/empty/job-error states; do not suppress the exception.
- [ ] 2.2 Correct dashboard pending grading aggregation and scope. Replace fixed trend/turnaround examples with documented actual aggregates or Unavailable. Prove finalized sessions leave backlog and unrelated practice/cycle rows do not contaminate it.
- [ ] 2.3 Repair developer consultation/online fixture conduct through supported scoped attendance/submission/finalization paths. Keep real history untouched. Prove scored numerator, eligible denominator and finalized state agree in actual scoring screens.
- [ ] 2.4 Correct applicant exam and consultation assignment-origin/publication/completion projections and current empty/full/expired/ineligible availability, preserving existing assignment precedence. Prove staff-assigned does not mean self-booked and ended sessions use individual outcomes rather than Passed or Appointment NEXT.
- [ ] 2.5 Correct stale post-advice Book consultation prompts without implying delivery or opening unissued scores. Show pending issuance and preserve exact current portal-channel access and applicant selection/acknowledgement rules.
- [ ] 2.6 Correct Registrar read-only stamp precedence and authorized provisional/final program/follow-up display. Enrolled is not merely Eligible; do not treat a complete four-fact summary as all stage prerequisites.

## 3. Requirement ledger and immutable evidence

- [ ] 3.1 Add additive requirement-set/item/verification/receipt schema, FK/unique constraints and models in the existing Admission structure. Verify catalog ownership, attempt/cycle/practice bindings and immutable definition references; do not create another catalog or adopt unrelated records.
- [ ] 3.2 Implement explicit `InitializeAttemptRequirementSet` with frozen active all+track definitions, unknown observations and exact-payload replay. New-attempt creation may invoke it transactionally; existing GETs must remain non-mutating and show unverified preview.
- [ ] 3.3 Implement `RecordAttemptRequirementVerification` and FormRequest/controller adapter with dedicated fresh capability/scope, expected revision, reasoned append-only corrections, safe deficiency instructions and actor/recorded-time provenance. No upload/encoded field auto-verification, synthetic issuer metadata or unchecked bulk verify.
- [ ] 3.4 Implement `ReconcileAttemptRequirementSet` with before/after definition preview, reason, successor set, unchanged-evidence linkage and fresh checks for changed definitions. Inventory all classification correction/amendment/import writers; atomically reconcile or stale the checklist when the resolved track changes, and make final clearance/verification reject a stale classification set until reviewed reconciliation. No live catalog mutation of prior proof or silent waiver/track fallback.
- [ ] 3.5 Implement `AttemptRequirementChecklistQuery` and `AttemptRequirementClearance` with batched facts, optional/mandatory distinction, unknown/empty/track-error blockers and safe audience shaping. No independently editable intake-complete flag.
- [ ] 3.6 Enforce current and prior-final-enrollment ordinary write locks inside every checklist Action and adapter, including reconciliation. Allow authorized correction during enrolling without mutating frozen core milestones. Enrollment reversal must not implicitly reopen checklist writes.
- [ ] 3.7 Add behavior tests for unknown/track/item applicability, optional versus mandatory, physical evidence, exact replay/payload conflict, stale revisions, foreign scope, before/after-final-enrollment and initialization-on-GET denial. Include classification amendment versus release/enrollment races and old-track clearance rejection, as well as enrollment/verification race at the real shared-root seam.

## 4. Shared staff and own-applicant checklist surfaces

- [ ] 4.1 Add one reusable checklist panel to existing Admission Show and selected Registrar eligibility pages. Desktop side panel/mobile stacked layout preserves legacy list/detail shape. Show pending items, outcomes, stage consequence, verifier/time and history on demand; own write grant controls do not replace server checks.
- [ ] 4.2 Add own-applicant read-only document outcomes and safe instructions to portal/application status, distinguishing Not yet checked from Missing/Deficient. Do not expose internal custody/reasons, scores, other applicants, invented deadlines or office-hours promises.
- [ ] 4.3 Provide complete save/loading/error/denied/conflict/replay/read-only behavior with preserved input, refresh-and-review on stale state, keyboard access and correct focus. Avoid repeat confirmation for ordinary reviewed verification.
- [ ] 4.4 Introduce subtle Start Advising blocker explanation from action-specific current readiness, with authorized workspace review and real printing link. Preserve normal direct/scheduled decision transaction and current F2F print/online encounter requirements; no scan-created F2F encounter or unapproved override.
- [ ] 4.5 Browser exercise at 320/390/768/1440px: pending and accepted applicant, during enrolling, final-enrolled history, own applicant, view-only staff and denied/cross-scope principal. Check actual text/actions and layout, not HTTP 200 alone.

## 5. Release and enrollment gate cutover

- [ ] 5.1 Integrate fresh mandatory clearance into every new official release/delivery command and associated preflight from task 1.4, including legacy ReleaseResult and current channel Actions until clean cutover. Preserve current document/print/consultation/channel requirements and commit no notice on denied writes.
- [ ] 5.2 Integrate clearance into StampAttemptEnrolling and StampAttemptEnrolled using the same attempt-root lock and predicate. Keep paper confirmation/reference/hash/verifier, applicant acknowledgement, targeted PH resolution, quota-variance and existing authority independent.
- [ ] 5.3 Wire truthful Registrar action affordances to existing scoped stamp/reversal endpoints using their complete FormRequests/inputs; no new endpoints merely because the page lacked controls. Missing paperwork remains a specific blocker and late receipt does not reconsider acceptance.
- [ ] 5.4 Preserve existing actual-issuance requirements in SelectionGuard/acknowledgement and PH protected views; repair enabled controls/current-document receipt semantics, not ready OR released. Reconcile Guidance separate follow-up gate only under its explicitly approved consultation owner boundary.
- [ ] 5.5 Exercise unknown/missing/deficient mandatory and optional-only cases at all final Actions; prove all Verified does not override stale document, foreign actor, missing paper or unresolved PH checks. Ordinary selection retains quota denial; verified signed-paper final enrollment retains D-090's full/unconfigured-quota record-of-truth exception, attributable variance and unchanged capacity. Cover checklist correction after issuance without fabricated retraction.
- [ ] 5.6 Build affected-pre-enrollment rollout preview and explicit real-verification path; preserve accepted/released/enrolled history with no fabricated backfill. Additive migration/rollback rehearsals retain ledger evidence. New gate rollout must keep page and execution policy consistent.

## 6. Examination boundary repairs and typed owner dependencies

- [ ] 6.1 Verify reassignment source/target allocation invariants and callers, then repair source-ending and published-target allocation atomically under established scope/lock rules. Cover simple-capacity logical allocations as well as physical seating and prove otherwise-valid session closure/submission after transfer.
- [ ] 6.2 Reconcile approved reconsideration disposition for manual/reserved/batch/continuous assignments and conduct/history. Repair swallowed reconciliation success and surface unresolved work truthfully; do not cancel already-conducted history by blanket origin removal.
- [ ] 6.3 Reconcile calendar/final reservation effective timing, publication and capacity predicates with approved scheduling policy. Reject ordinary past/ineligible booking without inventing a universal starts-at restriction that breaks an approved accommodation window.
- [ ] 6.4 Obtain `versioned-test-instruments-and-scoring` R2 delivery for canonical raw/norm/finalization preflight/action/list parity. Integrate truthful Raw complete / Awaiting norms / Ready to finalize projections; do not weaken required conversion gates.
- [ ] 6.5 Obtain that owner's R10/R11 delivery for selected finalized result discovery and typed document providers. Reconcile release overview/batch/backlog consumers without manufacturing duplicate legacy scores or zero percentile defaults. Preserve institution/source/physical/correction evidence holds.
- [ ] 6.6 Prove combined stage boundaries using the owner's protected synthetic fixtures and real browser/API paths. An empty typed runtime database or passing legacy test is not evidence of typed completion.

## 7. Recovery-policy decisions, not blanket bypass implementation

- [ ] 7.1 Record a bounded decision for externally authored official Word/DOCX/PDF intake: approved verifier/source, identity and finalized-score correspondence, template approval, private immutable artifact/successor semantics and separate printing/delivery. Do not implement automatic upload→official binding without that authority.
- [ ] 7.2 Record an explicit decision for F2F advice without printed paper: permitted actors/cases, current finalized evidence and consequences. Until approval, retain the print gate and provide ordinary recovery; reason/double-confirm does not create authority.
- [ ] 7.3 Record the retrospective/historical conduct and post-enrollment repair boundaries: contemporaneous offline replay versus later attestation, happened-at versus recorded-at, scope, serialization, exact replay and grading/release/correction dependencies. No arbitrary backdating or final-enrolled checklist reopening in this cut.
- [ ] 7.4 Review decisions 7.1–7.3 independently and create/amend their matching scoped capability contracts only if approved. Clearly mark declined/unapproved methods as unavailable rather than shipping placeholders, generic overrides or fake fallback completion.

## 8. Full acceptance and handoff

- [ ] 8.1 Run focused affected backend and rendered frontend checks once after integrated edits, plus actual staff/applicant cross-stage smoke. Exercise canonical predicate parity, privacy, origin/publication, none/full/expired calendars, absent/void/unverified conduct, typed readiness, current print/issuance, same checker late documents and terminal enrollment lock.
- [ ] 8.2 Complete independent reviewer assessment against all spec scenarios; fix material findings in one bounded batch and confirm affected paths. Do not claim flawless/all-suite/institution-ready results from narrow checks.
- [ ] 8.3 Leave additive developer-ready practice fixtures for unrecorded, deficient, accepted outstanding, fully verified release-ready, enrolling and enrolled-history cases. Include exact recreated states, scoped staff/applicant credentials, seed commands and URLs in this change's HANDOFF; no automatic institutional verification.
- [ ] 8.4 Update affected permanent FR/story/page/crosswalk contracts, owner task dispositions and master checkpoint after actual proof. Record exercised evidence, unchanged policies, failed/unavailable checks and any remaining recovery decisions accurately; archive only when full accepted scope is complete.
