## 1. Authority Consolidation

- [x] 1.1 Reconcile unfinished ordinary-scanner, evidence-review, and Dry Run tasks across active OMR changes and mark each moved, retained under physical qualification, superseded, or completed
- [x] 1.2 Record this change as the sole implementation owner of generic session discovery, regular-scanner recovery UX, and Dry Run/production parity
- [x] 1.3 Complete the Legacy → disposition → FR/BR → story → page/state trace for generic scanning and every recovery outcome before application edits

## 2. Session Context Resolution

- [x] 2.1 Characterize the existing route-bound grading capture, generic scan entry points, batch/session records, eligible assignment query, submission state, and frozen allocation resolver with focused failing tests
- [x] 2.2 Implement a typed server-owned scanner context with `route_bound`, `auto_resolved`, and `selection_required` outcomes and an immutable continuation identity
- [x] 2.3 Implement bounded capability-scoped generic discovery by detected Applicant Number, eligible assignment, scannable session, recorded submission, and frozen allocation
- [x] 2.4 Auto-resolve exactly one eligible submitted session, require explicit staff choice for multiple candidates, and refuse time/room/personal-detail/observed-Set inference
- [x] 2.5 Preserve the route-bound Exam/Grading Session as authority and reject client attempts to replace it
- [x] 2.6 Add the generic scanner entry and resolved-session confirmation UI without requiring per-paper session selection

## 3. Recovery Catalog and Commands

- [x] 3.1 Implement one server-owned recovery catalog for session unresolved/ambiguous, applicant unresolved/conflict/duplicate, QR absent/invalid/duplicate, template mismatch, submission missing, seat missing, key missing, and Set conflict
- [x] 3.2 Project plain title, explanation, blocking state, responsible role, support code, allowed actions, and safe technical detail for each outcome
- [x] 3.3 Retain retry-first and eligible-assignment explicit matching for Applicant Number failures without handwriting or personal-detail inference
- [x] 3.4 Wire audited display-code recovery only for absent/undecodable QR and keep invalid signatures quarantine/rescan-only
- [x] 3.5 Wire the existing audited duplicate disposition into a side-by-side survivor/rejected capture workflow with optimistic concurrency
- [x] 3.6 Add missing-submission continuation to Exam Monitoring and re-resolve the same immutable scan on return
- [x] 3.7 Add authority-owner recovery destinations for missing seat, template, Set, or key while prohibiting manual scoring bypass
- [x] 3.8 Keep unresolved sheets in a Needs attention queue grouped by responsible owner and return operators to the same sheet after repair

## 4. Shared Dry Run and Production Pipeline

- [x] 4.1 Map current OMR Scoring and Sheet Builder/Dry Run host-specific paths and identify every duplicated resolver, evidence, review, and scoring branch
- [x] 4.2 Extract or reuse one orchestrator for capture/preflight → session context → Applicant Number/QR/material resolver → evidence/review → effective answer → confirmation
- [x] 4.3 Adapt production mode to real session, assignment, submission, frozen seat, and material snapshot aggregates without changing current score/release contracts
- [x] 4.4 Adapt Dry Run mode through explicit test-owned context aggregates while keeping recognition, resolver codes, evidence, review decisions, and effective answers identical
- [x] 4.5 Ensure Dry Run expected vectors remain comparison-only, never enter detection or transform/key selection, and never create production score/release records
- [x] 4.6 Remove obsolete host-specific aliases, switches, and duplicate mappings after all callers use the shared path
- [x] 4.7 Keep route-bound grading production-only, keep Dry Run beside answer-sheet verification in Setup, and allow Auto, Manual, and Batch intake within one production run

## 5. Operator UX and QA

- [x] 5.1 Implement simple state-specific recovery cards with one primary action, safe retry, blocked/ready status, responsible owner, support code, and collapsed technical detail
- [x] 5.2 Implement automatic authoritative refresh, continuation expiry/recovery, denied capability, invalid input, and stale concurrent-change states
- [x] 5.3 Add focused Pest coverage for exact-one discovery, zero/multiple matches, cross-session isolation, missing submission detour, seat/key/template failure, QR recovery boundary, duplicate races, and zero partial scores
- [x] 5.4 Add focused parity tests proving equivalent Dry Run and production contexts produce identical resolver outcomes, evidence classifications, reviews, and effective answers
- [x] 5.5 Add focused frontend tests for every recovery card, keyboard flow, side-by-side duplicate disposition, Monitoring return, same-sheet restoration, and no applicant Set/key leakage
- [x] 5.6 Browser-verify route-bound batch scanning and generic hybrid discovery at desktop/mobile widths across success, ambiguity, missing submission, invalid QR, duplicate, missing key, stale change, and recovery states
- [x] 5.7 Replace unconditional whole-batch reloads with one guarded run-status snapshot client using session/run/mode/revision checks, immediate refresh, bounded backoff, stale/reconnect UI, and known-unit progress
- [x] 5.8 Embed `OmrDiagnosticEvidencePanel` as the default desktop side-by-side review, retain the modal as a focus wrapper, and present the same state through the mobile review dock
- [x] 5.9 Add mixed camera/upload/batch intake with a visible manifest, per-file progress, deduplication, safe backpressure, resumable failures, and no automatic batch finalization
- [x] 5.10 Add page/sheet/batch state summaries and revision-bound validation so background updates cannot replace current selection, dirty decisions, or a newer confirmation state

## 6. Physical Gate and Handoff

- [x] 6.1 Keep physical qualification blocked and prove successful Dry Run/rehearsal cannot activate or qualify a production template
- [ ] 6.2 Run the existing real printer/device 48-positive/12-adversarial corpus when assets and devices are available, producing the required pinned baseline and qualification report without threshold weakening
- [ ] 6.3 Browser-prove one designed and one uploaded Answer Sheet through compile, genuine physical capture, review, qualification, and activation when the physical gate passes
- [x] 6.4 Seed clickable route-bound, auto-resolved, ambiguous, missing-submission, invalid-QR, duplicate, and missing-key scenarios without fabricating production qualification
- [x] 6.5 Run Pint, focused Pest/Vitest/Python/Playwright/build checks, strict OpenSpec validation, and one Compose-backed Dry Run/production parity scenario
- [x] 6.6 Update HANDOFF, master checkpoint, and task states with credentials, reset commands, URLs, evidence, production qualification status, and explicit proctor/timer/multi-page follow-ups

## 7. Flexible Paper Lifecycle

- [x] 7.1 Reconcile the Exam Materials, Booklet-owned Answer Sheet, QR provenance, duplicate, and no-production-write contracts under `omr-paper-lifecycle`
- [x] 7.2 Add additive copy-policy, append-only page-claim, and scoped reproduction-authorization persistence with PostgreSQL constraints and model relationships
- [x] 7.3 Extend idempotent blank printing for `unique_instance` and `reusable_master` while retaining the signed QR v1 payload
- [x] 7.4 Enforce policy-aware claims and transactional emergency allowance consumption before unchanged applicant/session/material resolution
- [x] 7.5 Replace the Setup header shortcut and two-card Exam Materials overview with Answer Sheet, Booklets, and OMR Test
- [x] 7.6 Keep Exam Session Booklet-only selection, preselect the sole eligible Booklet, and show its inherited Answer Sheet read-only
- [x] 7.7 Add production authorized-copy visibility and reconciliation without weakening duplicate-survivor or one-score rules
- [x] 7.8 Seed and test unique, reusable, authorized, denied, stale, exhausted, wrong-template, invalid-signature, duplicate-applicant, and no-production-write states
- [x] 7.9 Run focused backend/frontend/build/OpenSpec/browser proof and update HANDOFF plus the master checkpoint

## 8. Two-Stage Minimal Interface Distillation

- [x] 8.1 Extract `GradingOmrCapturePresenter` from `GradingController@omr`, keeping the controller thin (< 25 lines) and read-only
- [x] 8.2 Add server-side blind-review answer key redaction to `OmrEvidenceQuery` so expected answers and stencils fail closed during blind review
- [x] 8.3 Update `GradingController@rejectOmrBatch` to redirect to `/grading/sessions/{id}` to prevent auto-start loops
- [x] 8.4 Implement seamless auto-mount in `Capture.svelte`, replacing the blocking start card with an auto-dispatched batch creation POST on mount
- [x] 8.5 Implement camera stream lifecycle controls in `Capture.svelte` (pause stream on gallery/review and visibilitychange) and scope spacebar shutter to camera
- [x] 8.6 Support multi-file uploads in `OmrCameraDeck` without discarding files after the first, retaining intake backpressure
- [x] 8.7 Superseded presentation: retain unmistakable diagnostic isolation in quiet theme-aware console chrome; permanent purple banner replaced with theme-aware diagnostic pill and modal context
- [x] 8.8 Verify the two-stage minimal workflow in the UI Design Lab (`http://localhost:18000/ui-design-lab.html#section-omr-console`)

## 9. Approved Console Remediation

Founder-approved ASCII layout supersedes the stacked capture-plus-idle-review presentation. Prior passing tests do not close these tasks. This cut does not add scoring authority, confidence thresholds, physical qualification, or a new page-pairing policy.

- [x] 9.1 Verify route-bound production and diagnostic item-review payloads and acknowledgments, pending-page evidence projection, and existing physical-page versus evidence-pagination semantics before wiring actions — gate found: diagnostic pending-to-item linkage and retake supersession require approval in design section 15
- [x] 9.2 Extract the shared queue, document viewer, and item-review surfaces; retain exactly one camera controller and capture dock
- [x] 9.3 Render fixed 3:2 desktop camera/queue and document/items stages with semantic theme chrome, no outer scrolling, and a mobile gallery/review surface
- [x] 9.4 Resolve authorized immutable image assets for queue and reel; show processing/unavailable states without synthetic paper thumbnails
- [x] 9.5 Preserve projected recovery, owner destinations, duplicate comparison, completion eligibility, and production key redaction without stacking idle cards in scan mode
- [x] 9.6 Scope drafts to run/sheet/page/item; guard all navigation and save transitions; require typed acknowledged saves, retain failed drafts, and handle partially acknowledged saves without replaying committed decisions
- [x] 9.7 Render only pinned answer options and supported decisions/reasons; never substitute sheet confirmation for an item override
- [x] 9.8 Keep settings drafts separate from immutable active run context; apply atomically only after the permitted replacement run is acknowledged
- [x] 9.9 Implement on-demand settings and shortcuts using accessible focus-managed overlays; advertise only operational shortcuts and prevent them firing in inputs, dialogs, or during save
- [x] 9.10 Replace obsolete presentation assertions with behavior coverage for the approved stages; preserve authorization, recovery, selection, focus, concurrency, and no-production-write coverage
- [x] 9.11 Exercise diagnostic and production paths in desktop/mobile light/dark browsers; run focused frontend/backend checks and build; record actual evidence in HANDOFF and the master checkpoint

