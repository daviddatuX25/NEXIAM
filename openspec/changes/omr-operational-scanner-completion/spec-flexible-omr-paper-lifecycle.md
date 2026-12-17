---
title: 'Flexible OMR paper lifecycle'
type: 'feature'
created: '2026-09-13'
status: 'done'
review_loop_iteration: 0
baseline_commit: '6bb93150a8f5a2dc5182a3a08ad9da49e8bfbe4c'
context:
  - 'docs/project-context.md'
  - 'openspec/changes/omr-operational-scanner-completion/design.md'
  - 'openspec/changes/simplify-secure-booklet-authoring/specs/secure-booklet-authoring/spec.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Exam Materials exposes Dry Run as a scattered action while paper issuance assumes every signed QR is single-use. Staff need one minimal preparation model that also supports deliberate photocopy masters and a controlled emergency copy during an exam.

**Approach:** Make Exam Materials a three-area hub—Answer Sheet, Booklets, and OMR Test—while preserving Booklet-owned Answer Sheet selection. Add a policy-aware signed-paper lifecycle where each print job creates either unique instances or one reusable master, and narrowly authorized session copies can handle emergencies without weakening signature, template, applicant, Set, or scoring authority.

## Boundaries & Constraints

**Always:** One institution-wide Answer Sheet version is active for new Booklet preparation; activating another retires the prior version without changing finalized Booklets or published snapshots. A Booklet permanently pins its Answer Sheet when finalized. An Exam Session selects a finalized Booklet only and publication snapshots the inherited Answer Sheet, Sets, keys, seating, and assignments. Every QR remains signed and resolves an issued record, Answer Sheet version, page number/count, and signing key; policy is server-owned issuance metadata, not client authority. `unique_instance` allows one accepted page claim. `reusable_master` allows distinct applicant captures from the same signed master page through append-only claims. Emergency reproduction is session/source/page/quantity/time scoped, reasoned, capability-authorized, idempotent, locked, and audited. One accepted scoring capture per applicant assignment remains invariant. OMR Test may persist diagnostic evidence/audit but never writes production captures, scores, releases, qualification, activation, or paper lifecycle.

**Ask First:** Introducing a third copy policy; allowing emergency approval to outlive session closure; permitting an invalid signed QR, wrong Answer Sheet, quantity overrun, or second accepted applicant score; changing physical-qualification thresholds.

**Never:** Reintroduce Pair or Exam Kit staff workflows; select an Answer Sheet again in Exam Session setup; encode applicant/session/Booklet/Set/key in QR; infer Booklet/Set from paper marks; silently downgrade a unique instance; let reproduction bypass duplicate review or signature validation; claim photocopy originality or production qualification.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|---------------|----------------------------|----------------|
| New session | One eligible finalized Booklet | Booklet is preselected and its pinned Answer Sheet is displayed read-only | Missing/incompatible material blocks publication |
| Unique capture | Unclaimed valid unique page | One append-only claim is accepted | Later claims enter duplicate review |
| Reusable capture | Valid reusable master used by different eligible applicants | Separate claims are accepted against one master | Same-applicant second capture requires survivor review |
| Emergency copy | Unique source plus open authorization with remaining quantity | Repeated page is recorded as an authorized-copy claim | Missing/stale/exhausted authorization blocks acceptance |
| Invalid paper | Invalid signature, wrong version/page, retired/void source | No material or score resolution occurs | Quarantine with typed recovery; no fallback |
| OMR Test | Diagnostic image and explicit Booklet/Set test context | Recognition and score projection shown without production writes | Typed evidence/recovery remains diagnostic only |

</frozen-after-approval>

## Code Map

- `system/app/Assessment/Omr/Canonical/OmrQrPayload.php` -- existing signed instance/page payload; preserve format and keyring verification.
- `system/app/Models/Assessment/OmrBlankInstance.php` and `OmrBlankInstancePage.php` -- issued paper aggregate to extend with policy and append-only claims.
- `system/app/Assessment/Actions/Omr/Canonical/PrintOmrBlankInstances.php` and `OmrBlankPrintOrchestrator.php` -- pin policy per print job and render unique instances or a reusable master.
- `system/app/Assessment/Actions/Omr/UploadOmrCaptureSheet.php` and `system/app/Assessment/Omr/OmrCaptureResolver.php` -- enforce policy-aware claims before unchanged applicant/session/material resolution.
- `system/app/Examination/Actions/PublishExamSession.php` -- preserve Booklet-only selection and immutable material snapshot.
- `system/app/Assessment/Omr/Queries/ExamMaterialsQuery.php` -- derive the three-area overview and readiness without mutable Pair/readiness state.
- `system/resources/js/Pages/Setup/ExamMaterials.svelte` -- replace two cards and scattered Dry Run action with Answer Sheet, Booklets, OMR Test.
- `system/resources/js/Pages/Setup/OmrConfiguration/Templates/TestCapturePanel.svelte` -- retained no-production-write OMR Test implementation.
- `system/resources/js/Pages/Setup/OmrConfiguration/Canonical/BlankInstancePrintPanel.svelte` and `BlankInstanceHistoryPanel.svelte` -- policy choice, lineage, and authorized reproduction UI.
- `system/resources/js/Pages/Assessment/Omr/Capture.svelte` -- authorized-copy evidence and reconciliation in production review.

## Tasks & Acceptance

**Execution:**
- [x] Reconcile active OpenSpec proposal/design/spec/tasks with the three-area IA and paper-lifecycle authority.
- [x] Add policy, append-only page claims, and scoped reproduction authorization using additive PostgreSQL migrations, typed models, capability, audit, locking, and idempotency.
- [x] Extend printing and capture resolution for unique, reusable-master, and authorized emergency-copy paths without changing QR cryptography or scoring authority.
- [x] Update Exam Materials, print/history, Exam Session, OMR Test, and production reconciliation projections and Svelte surfaces using existing visual patterns.
- [x] Seed clickable unique, reusable, authorized-copy, unauthorized-copy, and duplicate-applicant states; update handoff and checkpoint.

**Acceptance Criteria:**
- Given authorized setup staff, when Exam Materials opens, then exactly three destination cards appear and no Pair, Exam Kit, or global Dry Run shortcut appears.
- Given Booklet creation or Exam Session setup, when exactly one eligible choice exists, then it is preselected while Answer Sheet inheritance is shown once and never separately selected by the session.
- Given competing or replayed paper claims/authorizations, when commands execute, then database constraints, locks, and idempotency produce one deterministic outcome and append-only audit evidence.
- Given any reusable or emergency copy, when scoring resolves it, then the published session still exclusively supplies Booklet, seat-derived Set, and frozen key.
- Given OMR Test completes, when persistence is inspected, then no production capture, score, release, activation, qualification, or paper-claim state changed.

## Spec Change Log

- 2026-09-13 review loop 0: adversarial review exposed claim-only provenance, cross-batch duplicates, missing OMR Test Booklet/Set context, activation uniqueness, legacy backfill conflicts, authorization replay/projection, and seed upgrade paths. The patch now resolves provenance through append-only claims, validates session-wide duplicates, supplies explicit diagnostic context, enforces one active Answer Sheet, quarantines conflicting legacy pointers, makes authorization replay deterministic, and derives demo data from published snapshots.

## Design Notes

Copy policy belongs to the print job and issued blank record, not the Answer Sheet or Booklet. This permits mixed physical handling without duplicating academic material state. A reusable master keeps the existing signed QR format; the server looks up issuance policy and records each physical use in a separate claim. An emergency authorization grants bounded extra claims against a unique source; it never rewrites the QR or source policy.

## Verification

**Commands:**
- `docker compose run --rm app vendor/bin/pint --dirty --format agent` -- passed.
- Focused Pest: OMR lifecycle, print, signed-QR wiring, effective-answer resolution, Exam Materials, and OMR Test capture -- passed.
- `npm run build` -- passed; only pre-existing Svelte reference and chunk-size warnings remain.
- `openspec validate omr-operational-scanner-completion --strict` -- passed after final task/document updates.

**Manual checks (if no CLI):**
- Browser-check Setup, print policy, OMR Test, Exam Session, and authorized-copy review at desktop and 390 px with no overflow or console/page errors.

## Suggested Review Order

**Authority and paper lifecycle**

- Start with the transaction that distinguishes original, reusable, and authorized claims.
  [`OmrBlankInstanceService.php:122`](../../../../system/app/Assessment/Omr/Canonical/OmrBlankInstanceService.php#L122)

- Review bounded, audited emergency-copy authorization and deterministic replay.
  [`AuthorizeOmrPaperReproduction.php:26`](../../../../system/app/Assessment/Actions/Omr/AuthorizeOmrPaperReproduction.php#L26)

- Inspect additive constraints, active-sheet uniqueness, and legacy backfill handling.
  [`2026_09_13_001602_add_copy_policy_to_omr_blank_instances.php:9`](../../../../system/database/migrations/2026_09_13_001602_add_copy_policy_to_omr_blank_instances.php#L9)
  [`2026_09_13_001605_backfill_omr_blank_instance_page_claims.php:8`](../../../../system/database/migrations/2026_09_13_001605_backfill_omr_blank_instance_page_claims.php#L8)

**Published material and diagnostics**

- Follow capture provenance into session-owned Booklet, Set, and frozen key resolution.
  [`OmrCaptureResolver.php:234`](../../../../system/app/Assessment/Omr/OmrCaptureResolver.php#L234)

- Review the three-area readiness projection and explicit OMR Test material context.
  [`ExamMaterialsQuery.php:85`](../../../../system/app/Assessment/Omr/Queries/ExamMaterialsQuery.php#L85)
  [`OmrTest.svelte:56`](../../../../system/resources/js/Pages/Setup/OmrTest.svelte#L56)

- Inspect diagnostic score projection with no production mutation.
  [`OmrConfigurationController.php:661`](../../../../system/app/Http/Controllers/Setup/OmrConfigurationController.php#L661)

**Operator surface and proof**

- Review policy-aware printing and emergency reconciliation controls.
  [`BlankInstancePrintPanel.svelte:1`](../../../../system/resources/js/Pages/Setup/OmrConfiguration/Canonical/BlankInstancePrintPanel.svelte#L1)
  [`Capture.svelte:1`](../../../../system/resources/js/Pages/Assessment/Omr/Capture.svelte#L1)

- End with end-to-end lifecycle and signed-QR regressions.
  [`OmrGradingBlankInstanceWiringTest.php:139`](../../../../system/tests/Feature/Assessment/OmrGradingBlankInstanceWiringTest.php#L139)
