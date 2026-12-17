# Grading domain use-case audit

## 1. Scope, authority, and sources

This is a source inventory for the `grading` domain, prefix `GRD`. It covers the 36 route IDs assigned in `grading-routes.json`, not every possible business scenario or all system behavior. Route assignment completeness is distinct from complete-code review and runtime evidence. No route was exercised for this audit.

The inventory is owned by `action-core-authority-realignment` only. The manual grading workflow and scoring conversion remain governed by their archived approved changes: `openspec/changes/archive/2026-08-11-grading-workflow/` and `openspec/changes/archive/2026-08-11-scoring-conversion/`. The grading workflow change records the manual scoring/finalization cut shipped; conversion records conversion-table-only scoring, confidentiality, and frozen score snapshots. OMR semantic workflow authority remains with the separate OMR inventory and the current `omr-dual-mode-and-flexible-paper-lifecycle` change. The 24 OMR route IDs assigned to this grading file are mapped to boundary use cases and source-reviewed here; deeper OMR workflow ownership is not duplicated. This audit does not certify any implementation or institutional acceptance.

### Inspected sources

- Assigned route list: `openspec/changes/action-core-authority-realignment/use-case-audit/grading-routes.json:1-542`; current route adapters: `system/routes/web.php:772-893`.
- Manual grading HTTP adapters and projections: `system/app/Http/Controllers/Assessment/GradingController.php:92-209,1009-1018`; `system/app/Http/Controllers/Assessment/GradingScoreController.php:20-122`.
- Session open/finalize and score write/clear owners: `system/app/Assessment/Actions/OpenGradingSession.php:13-67`; `system/app/Assessment/Actions/FinalizeGradingSession.php:17-100`; `system/app/Assessment/Actions/RecordScores.php:16-105`; `system/app/Assessment/Actions/ClearScores.php:13-48`; `system/app/Assessment/Support/GradingRoster.php:11-70`.
- Score request contract and conversion: `system/app/Http/Requests/Assessment/OpenGradingSessionRequest.php:7-18`; `system/app/Http/Requests/Assessment/RecordScoresRequest.php:7-28`; `system/app/Assessment/Support/ScoreConverter.php:8-44`; `system/app/Assessment/Support/ConversionTableValidator.php:7-60`.
- Aptitude and conversion setup: `system/app/Http/Controllers/Setup/AptitudeAreaController.php:24-143`; `system/app/Http/Controllers/Setup/Concerns/HasSetupCapabilities.php:9-48`; `system/app/Http/Requests/Setup/StoreAptitudeAreaRequest.php:7-26`; `system/app/Http/Requests/Setup/UpdateAptitudeAreaRequest.php:7-24`; `system/app/Http/Requests/Setup/StoreAptitudeScoringRequest.php:8-33`; `system/app/Setup/Actions/SaveAptitudeScoring.php:11-71`.
- Test assertions inspected, not run: `system/tests/Feature/Assessment/GradingWorkflowTest.php:14-354`; `system/tests/Feature/Assessment/ScoringConversionTest.php:22-168`; `system/tests/Feature/Setup/AptitudeScoringTest.php:16-182`.
- Non-HTTP callers: `system/app/Examination/Actions/CloseExamSession.php:87-108`; `system/app/Ingestion/Actions/CommitScoreIngestionBatch.php:113-148`; `system/app/Testing/Seeders/Stages/SeedGradingStage.php:129-159`.
- OMR boundary/shared core inspected: `system/app/Http/Controllers/Assessment/GradingController.php:481-545,547-592,690-730,732-835,837-1007`; `system/app/Assessment/Actions/Omr/ConfirmOmrCaptureBatch.php:21-280`.
- Owning manual contracts: `openspec/changes/archive/2026-08-11-grading-workflow/specs/grading-session/spec.md:8-51`; `openspec/changes/archive/2026-08-11-scoring-conversion/specs/nexi-scoring/spec.md:1-23`; historical handoff status in `openspec/changes/archive/2026-08-11-grading-workflow/HANDOFF.md:1-42`.
- Legacy disposition: `docs/legacy-reference/02-feature-replication-catalog.md:13-15`; legacy grading UX pages `legacy_codebase/application/resources/js/Pages/Grading/Dashboard.svelte:1-120`, `legacy_codebase/application/resources/js/Pages/Grading/Session.svelte:48-160`, and `legacy_codebase/application/resources/js/Pages/Grading/ScoreInput.svelte:181-220,292-310`; aptitude catalog list `legacy_codebase/application/resources/js/Pages/Admin/AptitudeAreas/Index.svelte:1-49`. The implementation preserves list/session/per-applicant input shape while rejecting normalized/formula conversion behavior under the approved conversion change. Other legacy create/edit-page details are not fully reviewed.

### Observed authority and lifecycle

Manual scoring routes use authenticated `guidance.scoring.manual`; aptitude catalog and table methods enforce `guidance.assessment.catalog` through `CapabilityAuthorizer` inside the controller. Route middleware strings alone are not the final aptitude authorization check. The roster is not all assignments: active assignment + present attendance + an existing submission record are required by `GradingRoster`. Absent, unmarked, and no-submission entries are excluded from score entry/finalization, not assigned a zero.

`OpenGradingSession` locks the exam session, accepts only `completed`, requires at least one active assignment, and returns an existing session without changing it. It does not itself require a nonempty score-eligible roster; finalization rejects an empty eligible roster. Manual save/clear actions lock the grading session and check current roster membership and finalized state. Saves are transactional multi-area upserts with a request-derived per-attempt/per-area idempotency key, audit event, and converted value computed at entry. Clear deletes all score rows for the attempt and audits the count; the open session then permits resubmission.

Finalization locks the session under the consultation assignment-planning mutex; a non-finalized session must match `expected_version`, have a nonempty eligible roster, and have one score record for every currently active area for every eligible attempt. It then records status/time/actor, increments the version, and audits inside the guarded operation. Repeated invocation of an already-finalized session returns the finalized model before checking expected version. The action subsequently invokes consultation auto-assignment for roster attempts. Manual writes and clears reject finalized sessions; OMR confirmation also checks finalized state. The source does not expose a manual unfinalize/correction-version command in this route set.

Aptitude scoring is a table-only contract: conversion rows must partition `0..max_items` with no gap/overlap; a save transaction replaces rows and preserves already-stored converted snapshots. Conversion rows are visible to the authorized staff grading projection and catalog editor, not applicant-facing routes in this scope.

## 2. Use-case cards

### UC-GRD-001: Open or revisit a grading session

- **Actor/capability/scope:** Authenticated Guidance scorer with `guidance.scoring.manual`; one completed exam session within the actor's institution scope as projected by the list query.
- **Trigger/prerequisite:** `/grading` lists grading sessions and candidate completed exam sessions. Manual POST requires an existing `exam_session_id`. `OpenGradingSession` requires the exam session be completed and at least one active assignment.
- **Normal path:** Open creates one `open` `GradingSession`, records opener/time and `grading.session_opened` audit event, then redirects to session show. Reopen finds and returns the existing row without creating a duplicate or mutating it. Session show derives eligible applicant rows from live active assignments, present attendance, and submission records; it shows per-applicant active-area count and session progress.
- **Alternate/error/empty/stale/retry:** Non-completed session or no active assignment is rejected with a validation flash. Existing session is an idempotent return. The session can be opened with active assignments but an empty eligible roster (for example, absent/no-submit outcomes); finalization later rejects empty roster. An empty session list is rendered through list-query state; `index` selects `degraded` if Xiam mode is degraded, otherwise `empty` or `ready`. Session show's page state is currently `ready` or `degraded`, not an explicit empty-roster state.
- **State/transaction/audit/idempotency:** Unique exam-session relation plus row lock and transaction; status starts open. Manual open event audited. `CloseExamSession` is a distinct non-HTTP auto-open path and does not call this action (details below).
- **Handoffs:** Exam lifecycle owns completed status, attendance, assignments, and submission records. Manual scoring continues in UC-GRD-002/003.
- **Evidence:** `SOURCE_REVIEWED`; `TEST_PRESENT` for idempotent manual open, exam-close auto-open, roster projection, and index progress.
- **Gaps:** Open action's precondition is active assignment, not score-eligible roster; eligibility is checked at finalize. Institution/list scope details delegated to `GradingSessionListQuery` were not opened fully in this audit. No runtime evidence.

### UC-GRD-002: Record, clear, and retry a manual score vector

- **Actor/capability/scope:** Authenticated Guidance scorer with `guidance.scoring.manual`; one attempt must belong to the session's current eligible roster. Score entry page projects active aptitude areas and existing records.
- **Trigger/prerequisite:** From session show, open a roster applicant's score page; submit one or more `{aptitude_area_id, score}` rows with `idempotency_key`.
- **Normal path:** The request requires at least one score, distinct aptitude IDs that exist, numeric scores in `[0,100]`, and a nonempty idempotency key. Controller returns 404 if attempt is not currently roster-eligible. `RecordScores` locks session, rejects finalized state and non-roster attempt, converts each raw score via `ScoreConverter`, then upserts the unique session/attempt/area row with actor/source/key and audit event inside one transaction. The converted label is stored, not recomputed when tables later change. Successful save returns to session show.
- **Alternate/error/empty/stale/retry:** Missing/invalid fields fail request validation. Conversion lookup with no covering row rejects the transaction and leaves no partial score vector. A removed/ineligible assignment or changed attendance/submission state fails the current roster guard. Replaying the same key/values keeps unique rows and is covered by a test; because implementation is an upsert, a replay with changed values is not demonstrated to be a no-op and can update the row. Clear removes every area row for one attempt, audits number removed, and permits a later save; clearing non-roster/finalized attempt is rejected. Score-update HTTP has no supplied score/session version compare; no separate stale-score UI conflict path was found.
- **State/transaction/audit/idempotency:** Session lock and DB transaction cover all areas. Deterministic area-specific idempotency key suffix and unique score-record tuple; score audit event per written area. Finalized status blocks mutations. The request accepts decimals but action passes `(int)$entry['score']` to converter and stores the original numeric value formatted to two places; exact fractional conversion semantics are not specified by inspected contracts/tests.
- **Handoffs:** Aptitude catalog and conversion rows are read as authoritative configuration; OMR review/commit can also persist score records, but is separately owned (see OMR handoff).
- **Evidence:** `SOURCE_REVIEWED`; `TEST_PRESENT` for multi-area transactional/idempotent save, outsider 404, clear/rescore path, conversion rejection, encryption-at-rest assertions, and score projection.
- **Gaps:** Request hard-caps manual score at 100 while area setup permits `max_items` up to 1000; exact intended relationship is unresolved. Save request permits an existing but inactive area ID, while page/finalize use active areas only; no active-area guard is visible in `RecordScores`. Concurrent roster/config changes during score entry are not separately fenced by an expected version. No runtime evidence.

### UC-GRD-003: Finalize a complete grading session

- **Actor/capability/scope:** Authenticated Guidance scorer with `guidance.scoring.manual`; current eligible roster for a grading session.
- **Trigger/prerequisite:** Session show presents `can_finalize`; client posts the rendered expected session version. Finalize requires at least one eligible attempt and score rows for every currently active aptitude area for each eligible attempt.
- **Normal path:** Under the consultation planning mutex and session lock, action rechecks status, version, roster, and score-area completeness. It sets finalized status/time/actor, increments version, and records `grading.session_finalized`; returns finalized session. Then it requests consultation auto-assignment for each eligible attempt. Result documents downstream require finalized grading (cross-domain owner).
- **Alternate/denied/error/empty/stale/retry:** Empty roster or any missing attempt/area fails without changing session status. Stale expected version fails. Already-finalized retry returns current finalized row even if expected version differs. Manual update/clear and OMR confirm reject finalized session. No unfinalize path appears in this assigned route surface. Finalize compares area membership only; it does not recalculate score range/conversion coverage. Finalization of a session while no aptitude areas are active is rejected by UI (`can_finalize` is false because `areaCount > 0`) but `FinalizeGradingSession` has no explicit nonempty-active-area guard, so direct POST could pass once the nonempty roster check succeeds. This is a source-derived guard mismatch, not a runtime finding.
- **State/transaction/audit/idempotency:** Current code takes planning mutex plus grading-session lock, updates status/version and audit. Completeness evaluates roster and score-record area IDs but the inspected code does not lock every score row or increment session version during manual score saves. After-lock consultation auto-assignment is attempted per roster attempt; failures are logged and swallowed, leaving grading finalized. Repeated already-finalized requests also reach this after-lock loop.
- **Handoffs:** Consultation auto-assignment is called post-finalize; document preparation/release owns result publication. OMR batches and captures are closed by their own finalized-session guards.
- **Evidence:** `SOURCE_REVIEWED`; `TEST_PRESENT` for incomplete single/multiple attempt, empty-roster rejection, success/version bump/actor/time, immutable post-finalize writes/clears, stale-version rejection, capability denial, and degraded-mode manual path.
- **Gaps:** Post-finalize consultation assignment failure does not reverse the finalization and is logged rather than surfaced to the scorer. Active-area empty case above needs disposition. No runtime evidence.

### UC-GRD-004: Maintain aptitude-area definitions

- **Actor/capability/scope:** Test Administrator-authorized Guidance staff with `guidance.assessment.catalog`, checked by `CapabilityAuthorizer` in `AptitudeAreaController`.
- **Trigger/prerequisite:** Authenticated GET `/setup/aptitude`, POST area upsert by code/version, or PUT update for a bound area.
- **Normal path:** Catalog lists area code/name/version, scoring method, max items, conversion-row count, and active flag. POST upserts on code/version and defaults active when flag omitted. PUT updates name and active flag. Both write `setup.aptitude_upserted` audit event.
- **Alternate/error/empty/stale/retry:** Form request validates required code/name/version on upsert and required name/boolean active on update. Model/database constraint behavior beyond the inspected request/controller is not asserted here. No destructive delete route is assigned; deactivation is the available lifecycle control. Catalog list currently sets page state `ready` even if no areas exist.
- **State/transaction/audit/idempotency:** `updateOrCreate` for code+version on POST; update otherwise; audit event follows save. No optimistic version check is visible in this route path.
- **Handoffs:** Area activation changes the set shown for grading and the active-area completeness denominator at finalization; the separate scoring table editor owns conversion rows.
- **Evidence:** `SOURCE_REVIEWED`; setup scoring test confirms authorized list/edit scope and table route denial to registrar.
- **Gaps:** No exact audit of aptitude-area model constraints or every downstream active-area consumer. No runtime evidence.

### UC-GRD-005: Configure conversion tables

- **Actor/capability/scope:** Test Administrator-authorized Guidance staff with `guidance.assessment.catalog`; confidential area conversion table.
- **Trigger/prerequisite:** Open per-area scoring configuration and save `conversion_table`, `max_items`, and conversion rows.
- **Normal path:** GET shows area method/max and conversion rows. Request rejects unsupported method and malformed rows; transaction locks area, validates table starts at zero, is contiguous/non-overlapping, ends at `max_items`, stores method/max, replaces all rows, and records `setup.aptitude_scoring_saved`. Later manual scoring computes through shared `ScoreConverter` and freezes output on score record.
- **Alternate/error/empty/stale/retry:** Empty table, negative/reversed/out-of-range rows, gaps, overlaps, missing coverage, unsupported formula method, and missing max fail; transaction leaves old configuration intact. Save is replacement, so a repeated valid save replaces with that submitted table. There is no optimistic table version in inspected request/action. Later edit does not rewrite prior converted score snapshots; newly entered scores use current rows. Conversion lookup without a covering row rejects score write.
- **State/transaction/audit/idempotency:** Row lock and DB transaction wrap validation, area update, row deletion/recreation, and audit. The approval contract marks table rows confidential and restricts the editor to catalog capability; manual score page sends rows only to manual-scorer-authorized page.
- **Handoffs:** UC-GRD-002 and OMR batch confirmation consume `ScoreConverter`; OMR confirmation has additional provenance, review, and source-conflict rules and is not the same command.
- **Evidence:** `SOURCE_REVIEWED`; `TEST_PRESENT` for authorized page, denied Registrar, full table replacement, gaps/overlaps/coverage/start-zero/malformed errors, preservation after failed save, frozen existing snapshots, converter range selection and out-of-coverage rejection, encrypted raw/converted scores, and score-page projection.
- **Gaps:** No runtime confidentiality observation. Program Head/applicant exposure is bounded by the approved conversion spec, but those downstream surfaces were not exhaustively searched in this domain audit.

### UC-GRD-006: OMR scanner identity, capture, recovery, and adoption boundary

- **Actor/capability/scope:** Authenticated Guidance OMR operator with `guidance.scoring.omr`; pending capture is owner-, institution-, and active-cycle-scoped by `OmrPendingCaptureAccess`.
- **Routes assigned here:** `R0127`, `R0130-R0135`. Workflow owner is OMR; these route IDs remain mapped in this grading route denominator because the fixed route snapshot assigns them here.
- **Normal path:** Scanner GET discovers a context from an Applicant Number or reopens an authorized pending capture. A uniquely resolved context redirects to the OMR session workspace; ambiguous/recovery context renders candidate/recovery data. Generic scanner upload accepts one JPEG/PNG/WebP image up to the request limit, client capture UUID and idempotency UUID, preserves it as a pending capture, and redirects to pending review. Operator may resolve Applicant Number, select only a server-generated candidate session, manually confirm a display code when QR is absent/undecodable, retry, then adopt a ready capture into its production batch for review.
- **Alternate/error/stale/retry:** Pending GET checks owner/institution/cycle scope; adopted pending redirects to its adopted sheet. Manual identity resolution validates identifier syntax and recovery state; session selection must match a resolver candidate. Display-code override requires explicit confirmation and rejects invalid-present QR; allowed manual path only absent/undecodable QR with valid blank provenance/page. Pending operations require expected version and idempotency key; stale, expired, unready, invalid-state, unowned/out-of-scope, absent candidate, missing template/asset, and analysis errors reject. Retry only accepts recovery/resolution/analyzing states, locks/increments version and reruns analysis; completed idempotent retry returns stored result. Adoption requires ready/nonexpired capture, resolved session/template, valid asset HMAC, in-scope blank instance, active matching pinned batch and idempotency claim; stale/racing adoption is returned if already adopted or rejected.
- **State/transaction/final owner:** Scanner adapter delegates to `CaptureGenericOmrImage`, `ResolveOmrPendingCapture`, `AdoptOmrPendingCapture`; OMR owner maintains pending-capture and resolution states. Capture upload validates/preflights before persisting; retry uses lock/version, runs analysis and records operation outcome. Resolution action uses idempotent operation claim and current pending version. Adoption transaction locks pending/session/batch and checks immutable material pins. Manual `RecordScores` is not called.
- **Handoff:** Ready adopted sheet proceeds to UC-GRD-008 OMR review and batch confirmation, owned by OMR. Candidate sessions are resolved within actor's institution/current cycle scope.
- **Evidence:** `SOURCE_REVIEWED` for route adapters, request rules, scanner access, pending resolution/retry and adoption branches cited below. No route was exercised.
- **Test evidence:** `TEST_PRESENT` assertions exist for generic scanner page and route payload, version/idempotency validation, pending owner/scope denial, invalid-QR display-code bypass rejection without score writes, pending identity re-resolution, terminal adoption rejection, retry recovery, and scope mismatch: `system/tests/Feature/Assessment/OmrGenericScannerTest.php:53-114,116-171,243-284,286-344`. Not run.
- **Gaps:** `OmrScannerSessionResolver`, detailed analysis/provider branches and all complete OMR worker behavior are OMR-owned and not exhaustively reviewed here. No runtime evidence.

### UC-GRD-007: OMR batch setup, preflight, confirm, reject, and status boundary

- **Actor/capability/scope:** Authenticated OMR-capable Guidance operator; batch must belong to the route grading session. Route middleware enforces `guidance.scoring.omr`.
- **Routes assigned here:** `R0141-R0146`, `R0158`. Workflow owner is OMR; IDs remain in the grading-assigned route denominator.
- **Normal path:** OMR session GET presents the OMR capture view through `ProductionOmrAuthorityAdapter` and `GradingOmrCapturePresenter`. Batch POST requires idempotency UUID; action locks the grading session, requires non-finalized session and complete pinned template/booklet on its current exam material snapshot, returns an existing active batch only if pins match, otherwise opens/audits a batch. Preflight accepts bounded JPEG/PNG/WebP upload; invalid resource or MIME errors return 422. Camera preflight returns not-applicable guidance for scan/CropPage templates, otherwise delegates detection. Status GET requires batch/session match and returns snapshot. Confirm binds batch to session, requires revision, then OMR action rechecks batch/session/revision/sheets/issues/reviews and transactionally commits source=omr scores. Reject binds batch to session and only allows an open empty batch; an already-rejected batch returns unchanged. Reproduction authorization requires display code/page/quantity/reason/expiry/idempotency, then checks session and exam lifecycle, unique-instance policy, valid current material pin/page, active authorization uniqueness/expiry, and audits a bounded authorization.
- **Alternate/error/stale/retry:** Confirm rejects foreign batch 404, missing revision, stale run revision, finalized session, open pending capture sets, empty batch, duplicate attempt bindings, unreviewed sheets, unresolved required issues/items, stale item reviews, invalid roster, invalid score/conversion, or existing manual score. Reject refuses non-open or nonempty batch, which must use its separate cleanup path. Preflight reports invalid upload/MIME/template or detection outcome without creating authoritative score. Batch creation is repeat-safe for same pinned active batch and conflicts if active pins differ. Reproduction authorization is idempotent, rejects duplicate active page authorization and invalid/expired page/session/source, caps effective expiry in action.
- **State/transaction/final owner:** Batch create, reject and confirm are OMR Actions; confirm writes score records only after review, under grading-session and batch locks, and commits sheet/batch status and audit in one transaction. It invokes shared `GradingRoster` and `ScoreConverter`, not `RecordScores`. Preflight and status are read/analysis projections, not score writes. OMR worker/status owner is OMR.
- **Handoff:** Confirmed OMR source records contribute to the same grading session completion denominator; UC-GRD-003 owns finalization. OMR capture/review lifecycle and material pins remain OMR-owned.
- **Evidence:** `SOURCE_REVIEWED` for the route adapters, request, create/preflight/reject/confirm/reproduction owners cited below. No route was exercised.
- **Test evidence:** `TEST_PRESENT` assertions cover marker preflight pass/reject, scan-mode not-applicable without worker call, OMR capability denial, read-only state behavior, session status/paging, stale revision rejection, confirmed score-record provenance, and scoped reproduction-authorization claims: `system/tests/Feature/Assessment/OmrCapturePreflightTest.php:147-277`; `system/tests/Feature/Assessment/OmrMultipageTest.php:19-98`; `system/tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php:370-425`; `system/tests/Feature/Assessment/OmrGradingBlankInstanceWiringTest.php:396-425`. Not run.
- **Gaps:** The route and immediate presenter/status authority branches are reviewed, but full projector/status fields, immutable material lifecycle, and worker behavior remain OMR-owned and were not exhaustively traced here. No runtime evidence.

### UC-GRD-008: OMR sheet upload, review, identity/duplicate resolution, evidence, and retry boundary

- **Actor/capability/scope:** Authenticated OMR-capable Guidance operator; sheet and issue must be nested under the supplied grading session. Route middleware and OMR actions enforce capability; media also checks `CapabilityAuthorizer`.
- **Routes assigned here:** `R0159-R0162`, `R0164-R0169`. Workflow owner is OMR; IDs remain in grading-assigned denominator.
- **Normal path:** Upload request accepts capture mode, client capture ID, bounded image and page data; adapter selects an active batch belonging to the session and delegates to `UploadOmrCaptureSheet`. Sheet GET evidence paginates with query validation and private cache/ETag; image/page-image streams require nested sheet/page, authorized capability, stored path/HMAC and optional matching SHA-256. Review accepts only confirm/abstain and prohibits client-provided attempt/scores; action locks batch/sheet, requires open batch and reviewable state, projects server-derived answers/provenance, attributes reviewer, increments version and audits. Identity resolution binds only an active assignment from the same exam session and requires reason. Duplicate disposition keeps a survivor and terminally rejects the matching duplicate only after same-session/same-applicant and both expected-version checks. Issue resolution accepts supported resolution codes/reason and does not bypass item review. Retry queues only retryable failed/needs-review page in an open batch with no active run and original asset present. Page replacement requires an image and delegates to a separate action.
- **Alternate/error/stale/retry:** Cross-session/nonexistent sheet or issue is 404. Upload errors for absent active batch, invalid mode/material/page/registration/QR policy, or stale expected batch revision are flashed. Review rejects closed or wrong sheet state; repeated already-reviewed confirm returns unchanged; abstain requires reason and resolves required issues with an abstained disposition. Identity resolution rejects assignment outside session/inactive/no attempt. Duplicate resolution rejects same sheet, foreign session, mismatch, terminal capture, stale versions or closed rejected batch. Image readers reject unsupported variant, unauthorized access, absent/integrity-failed assets, hash mismatch, unavailable thumbnail, and absent page. Retry rejects closed batch, nonretryable status, missing page, active analysis, or missing original. Issue resolver rejects non-open batch, item-level issues (must go through item review), blank reason, or unsupported code. Replace missing-file is explicitly rejected by adapter; replacement action handles remaining guards.
- **State/transaction/final owner:** OMR actions own upload, review, issue resolution, identity exception, duplicate disposition, retry, and page replacement. Manual review does not accept client score vectors; scores are only written at OMR batch confirmation (UC-GRD-007). Images use sensitive asset store and HMAC checks. Retry dispatches `AnalyzeOmrCaptureSheetJob` after commit.
- **Handoff:** A reviewed, bound, complete sheet is eligible for UC-GRD-007 batch confirmation; manual scoring/finalization stays in UC-GRD-002/003. OMR full item-level adjudication and media contract remain with OMR owner.
- **Evidence:** `SOURCE_REVIEWED` for route adapters, requests and representative final owner branches cited below. No route was exercised.
- **Test evidence:** `TEST_PRESENT` assertions cover upload registration, open-batch review guard, retry run/status and active-run rejection, unresolved required issue handling, nested media/hmac/hash/thumbnail guards, client score/identity rejection, and review provenance: `system/tests/Feature/Assessment/OmrGradingBlankInstanceWiringTest.php:127-167`; `system/tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php:267-368`; `system/tests/Feature/Assessment/OmrHardeningTest.php:80-124,200-230,279-306,307-369`. Not run.
- **Gaps:** Full thumbnail/evidence asset internals, item-level adjudication, and asynchronous analysis branches are delegated to OMR inventory. No runtime evidence.

The OMR route families are scanner discover/capture/adopt/identity/display-code/session/retry (`R0127`, `R0130-R0135`); capture/review workspace, batch lifecycle/status (`R0141-R0146`); reproduction authorization, upload, evidence, image, issue resolution, page image/replacement, applicant/duplicate resolution, retry, and sheet review (`R0158-R0162`, `R0164-R0169`). `R0163` is not assigned and is not manufactured. These routes are mapped below to grading boundary UCs but the deeper workflow authority remains OMR.

## 3. Complete assigned route-to-use-case coverage

The table uses the assigned fixed route IDs. Each of the 36 assigned IDs occurs once. `source_reviewed` means the assigned adapter, request contract and relevant final-owner guard branches were inspected; it does not mean runtime behavior was proven. OMR workflow responsibility remains with OMR; the route IDs remain mapped here because they are assigned here. GET|HEAD is one route entry.

| Route ID | Route | Classification | Use case / owner |
|---|---|---|---|
| R0125 | `grading.index` | source_reviewed | UC-GRD-001 |
| R0126 | `grading.store` | source_reviewed | UC-GRD-001 |
| R0127 | `grading.omr.scanner` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0130 | `grading.omr.scanner.capture` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0131 | `grading.omr.scanner.capture.adopt` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0132 | `grading.omr.scanner.capture.resolve-applicant` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0133 | `grading.omr.scanner.capture.resolve-display-code` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0134 | `grading.omr.scanner.capture.retry` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0135 | `grading.omr.scanner.capture.select-session` | source_reviewed | UC-GRD-006, workflow owner OMR |
| R0136 | `grading.sessions.show` | source_reviewed | UC-GRD-001 |
| R0137 | `grading.sessions.attempts.scores` | source_reviewed | UC-GRD-002 |
| R0138 | `grading.sessions.attempts.scores.update` | source_reviewed | UC-GRD-002 |
| R0139 | `grading.sessions.attempts.scores.destroy` | source_reviewed | UC-GRD-002 |
| R0140 | `grading.finalize` | source_reviewed | UC-GRD-003 |
| R0141 | `grading.sessions.omr` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0142 | `grading.sessions.omr.batches.store` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0143 | `grading.sessions.omr.batches.confirm` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0144 | `grading.sessions.omr.batches.preflight` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0145 | `grading.sessions.omr.batches.reject` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0146 | `grading.sessions.omr.batches.status` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0158 | `grading.sessions.omr.reproduction-authorizations.store` | source_reviewed | UC-GRD-007, workflow owner OMR |
| R0159 | `grading.sessions.omr.sheets.store` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0160 | `grading.sessions.omr.sheets.evidence` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0161 | `grading.sessions.omr.sheets.image` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0162 | `grading.sessions.omr.sheets.issues.resolve` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0164 | `grading.sessions.omr.sheets.pages.image` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0165 | `grading.sessions.omr.sheets.pages.replace` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0166 | `grading.sessions.omr.sheets.resolve-applicant` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0167 | `grading.sessions.omr.sheets.resolve-duplicate` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0168 | `grading.sessions.omr.sheets.retry` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0169 | `grading.sessions.omr.sheets.review` | source_reviewed | UC-GRD-008, workflow owner OMR |
| R0250 | `setup.aptitude` | source_reviewed | UC-GRD-004 |
| R0251 | `setup.aptitude.store` | source_reviewed | UC-GRD-004 |
| R0252 | `setup.aptitude.update` | source_reviewed | UC-GRD-004 |
| R0253 | `setup.aptitude.scoring` | source_reviewed | UC-GRD-005 |
| R0254 | `setup.aptitude.scoring.update` | source_reviewed | UC-GRD-005 |

## 4. Non-HTTP entrypoints

| Entry point | Observed behavior | Evidence and scope limit |
|---|---|---|
| Exam session closure | `CloseExamSession` reconciles present submissions, sets exam session completed, then `firstOrCreate`s an open grading session. This can bypass manual `OpenGradingSession` action. | `system/app/Examination/Actions/CloseExamSession.php:87-108`; `GradingWorkflowTest.php:40-44` observes auto-open in test. The auto-created row records `opened_at` but no `opened_by_user_id` in the shown creation data and does not call `grading.session_opened`; audit/provenance distinction needs explicit disposition. |
| Score import commit | Staged score importer resolves recognized area values then calls shared `RecordScores` with `source=import` inside per-row transaction; rows are marked imported or failed. | `system/app/Ingestion/Actions/CommitScoreIngestionBatch.php:113-148`; import workflow and preflight ownership are not re-audited here. |
| All-in-one and resume ingestion | Search located shared `RecordScores` callers in `CommitAllInOneIngestionBatch` and `ResumeGuidanceIngestionBatch`; both pass `source=import`. | `system/app/Ingestion/Actions/CommitAllInOneIngestionBatch.php:134-144`; `system/app/Ingestion/Actions/ResumeGuidanceIngestionBatch.php:134-145` (line ranges from symbol search; full functions were not inspected). This is a caller inventory pointer, not complete ingestion branch review. |
| Test/demo grading seed | `SeedGradingStage` writes scores through `RecordScores`, preserving the ordinary conversion/upsert path. | `system/app/Testing/Seeders/Stages/SeedGradingStage.php:129-159`; this is developer test-data construction, not production authority. Other stage seeders also call score/finalize actions; complete seeder family was not traced. |
| Xiam typed actions | Capability handlers for score recording and finalization preflight then call the same `RecordScores` / `FinalizeGradingSession` actions on execute. | `system/app/Application/Capabilities/Handlers/Assessment/AssessmentScoresRecordHandler.php:22-85`; `AssessmentGradingFinalizeHandler.php:21-67` found by source search, not independently read in full. Xiam tool execution contracts and authorization remain Xiam owner; no AI-only score persistence path is implied. |
| OMR sheet retry dispatch | `RetryOmrCaptureSheet` commits a processing run then dispatches `AnalyzeOmrCaptureSheetJob` after commit. | `system/app/Assessment/Actions/Omr/RetryOmrCaptureSheet.php:33-136`; OMR job implementation and worker outcomes are OMR-owned and were not traced. |
| Scheduled jobs / callbacks | No non-OMR grading-specific scheduled transition or callback was found in the scoped action-caller searches. | Bounded search only; no claim that there are no indirect/conditional background triggers. OMR workers remain owned by OMR. |

## 5. Cross-domain handoffs and unresolved contracts

| From | To | Condition | Contract / evidence | Gap |
|---|---|---|---|---|
| UC-GRD-001 | examination | Exam must be completed; current assignments, present attendance, and submission records define grading eligibility. | `system/app/Assessment/Actions/OpenGradingSession.php:23-57`; `system/app/Assessment/Support/GradingRoster.php:11-70`; archived `grading-workflow/specs/grading-session/spec.md:14-18`. | Exam-close auto-open path bypasses manual open audit/opener fields; reconcile which lifecycle owns provenance. |
| UC-GRD-002 | setup | Each score uses an aptitude area and its active conversion configuration. | `system/app/Assessment/Actions/RecordScores.php:62-98`; `system/app/Assessment/Support/ScoreConverter.php:13-27`; `system/app/Setup/Actions/SaveAptitudeScoring.php:11-71`. | Manual score range `[0,100]` conflicts potentially with `max_items` up to 1000; inactive area submission guard absent at action level. |
| UC-GRD-003 | consultation | Finalization triggers an auto-assignment attempt for each eligible roster applicant. | `system/app/Assessment/Actions/FinalizeGradingSession.php:87-97`; consultation auto-assignment is a separate owner. | Failures are logged after finalization and do not change response/state; no visible repair command traced here. |
| UC-GRD-003 | documents | Finalized grading is a prerequisite for result document preparation and subsequent result publication. | `openspec/changes/action-core-authority-realignment/SEVEN-STAGE-ACTION-CARD-MATRIX.md:110-114`; `openspec/changes/archive/2026-08-11-grading-workflow/HANDOFF.md:39-42`. | Document preparation/release route owners and their current branch guards are not re-audited in this domain. |
| UC-GRD-002 / UC-GRD-005 | omr | OMR review/confirmation commits scan-derived score records after human review and scope guards; it shares eligibility and conversion lookup but has distinct source/provenance/revision/conflict rules. | `system/app/Assessment/Actions/Omr/ConfirmOmrCaptureBatch.php:21-280`; boundary adapters and owners in UC-GRD-006 through UC-GRD-008. | OMR owns the deeper workflow and its 108 assigned routes; this inventory maps only the 24 fixed grading route IDs. |
| UC-GRD-006 | omr | Scanner pending capture becomes a reviewable OMR sheet after identity/session/material resolution and explicit adoption. | `system/app/Assessment/Actions/Omr/ResolveOmrPendingCapture.php:32-225`; `AdoptOmrPendingCapture.php:38-180`. | OMR resolver/analysis workers remain delegated. |
| UC-GRD-007 | omr | Batch creation pins current immutable material; preflight is advisory; confirm commits only reviewed eligible source=omr scores; reject is limited to empty open batch. | `system/app/Assessment/Actions/Omr/CreateOmrCaptureBatch.php:12-75`; `PreflightOmrCapture.php:26-69`; `ConfirmOmrCaptureBatch.php:39-280`; `RejectOmrCaptureBatch.php:17-54`. | OMR owns worker/material readiness and full batch lifecycle. |
| UC-GRD-008 | omr | Capture sheets and evidence remain session-nested; reviewed sheets, issue resolution, identity/duplicate dispositions, and re-analysis feed batch confirmation. | `system/app/Http/Controllers/Assessment/GradingController.php:778-1007`; corresponding OMR actions cited in UC-GRD-008. | OMR owns full evidence, media, page replacement, item review and job branches. |

## 6. Actor-lane activity diagrams

These source-derived activity views show manual scoring and conversion configuration separately. They are not runtime proofs or formal UML claims. The score vector, names, answer keys, and conversion values are intentionally omitted.

### Manual score through finalize to result-preparation handoff

```mermaid
flowchart TD
  subgraph Guidance[Guidance scorer]
    A([Entry: open /grading]) --> B[Select completed exam session]
    C[Open applicant score page] --> D[Submit score vector with idempotency key]
    H[Review progress and resolve missing scores]
    J[Confirm finalize with expected version]
  end
  subgraph Assessment[Grading actions and queries]
    B --> K{Completed and active assignment exists?}
    K -- No --> K1[Reject open]
    K -- Yes --> L[Lock exam session; create or return unique open grading session]
    L --> M[Project eligible roster: active + present + submitted]
    M --> C
    D --> N{Attempt currently eligible and session open?}
    N -- No --> N1[Reject unauthorized/ineligible or finalized write]
    N -- Yes --> O{Each score valid and conversion-covered?}
    O -- No --> O1[Reject transaction; retain prior state]
    O -- Yes --> P[Upsert scores; freeze converted outputs; audit]
    P --> Q[Refresh roster progress]
    Q --> R{Every eligible attempt has every active area?}
    R -- No --> H
    R -- Yes --> J
    J --> S{Expected version current and roster nonempty?}
    S -- No --> S1[Reject stale or empty roster]
    S -- Yes --> T{Every current active area recorded for every eligible attempt?}
    T -- No --> T1[Reject incomplete; session stays open]
    T -- Yes --> U[Finalize, increment version, attribute and audit]
    U --> V[Attempt consultation auto-assignment]
    V --> W{Assignment succeeds?}
    W -- No --> W1[Log failure; grading remains finalized]
    W -- Yes --> X[Consultation work may proceed]
    U --> Y[Handoff: finalized grading enables result-document preparation]
  end
  subgraph Downstream[Documents / consultation owners]
    Y --> Z([Exit: result preparation owner])
    X --> X1([Exit: consultation owner])
  end
  K1 --> E([Error end: session not openable])
  N1 --> F([Denied/error end: roster or state guard])
  O1 --> G([Validation end: score not saved])
  S1 --> I([Conflict end: refresh current state])
  T1 --> I
  H --> D
```

### Aptitude conversion lifecycle

```mermaid
flowchart TD
  subgraph TestAdmin[Test Administrator-authorized staff]
    A([Entry: open aptitude catalog]) --> B[Select area and scoring configuration]
    C[Edit max and conversion ranges]
    H[Review validation error or corrected ranges]
    J([Exit: saved configuration available to authorized grading])
  end
  subgraph Setup[Setup controller and configuration action]
    B --> D{CapabilityAuthorizer allows assessment catalog?}
    D -- No --> D1[403 denied]
    D -- Yes --> E[Project area configuration and existing rows]
    C --> F{Table starts at zero, contiguous, non-overlapping, ends at max?}
    F -- No --> F1[Reject; prior rows remain]
    F -- Yes --> G[Lock area; replace rows and max in transaction; audit]
    G --> J
  end
  subgraph Grading[Manual grading owner]
    J --> K[Later score entry resolves through shared ScoreConverter]
    K --> L{Matching current range exists?}
    L -- No --> L1[Reject score transaction]
    L -- Yes --> M[Persist converted snapshot with score]
    M --> N[Later table edits do not rewrite prior snapshot]
    N --> O([Exit: score record owns frozen output])
  end
  D1 --> P([Denied end])
  F1 --> H
  L1 --> Q([Error end: no score write])
```

## 7. Manual disposition

- **Manual grading/open/score/clear/finalize:** `explain_with_caveat`. Approved manual lifecycle and test assertions support explanation, but route coverage is not runtime proof; exam-close auto-open provenance, score-range/area-active mismatch, empty-active-area finalize guard, and post-finalize consultation repair are caveats.
- **Aptitude catalog/conversion setup:** `explain_with_caveat`. Approved table-only model and source tests cover table validation and immutable snapshots; runtime confidentiality and stakeholder acceptance are not established.
- **OMR routes assigned through `GradingController`:** `explain_with_caveat` at the route-boundary level and handed to OMR for complete workflow authority. All assigned route adapters, request contracts, and selected immediate final-owner guards are inspected and mapped to UC-GRD-006 through UC-GRD-008; deeper OMR worker/material/item-review/media behavior remains OMR-owned, and no runtime proof is claimed.

## 8. Uninspected dependencies and limits

- `GradingSessionListQuery`, `GradingFinalizationEvaluator`, model casts/constraints, audit event implementation, `AutoAssignEligibleAttempt`, and full consultation/document owners were not opened in this audit.
- Full OMR analysis workers, media/thumbnail internals, evidence rendering details, item-level adjudication, and other OMR-assigned routes remain with the OMR owner; this audit traced all 24 grading-assigned adapters and their immediate request/final-owner guard branches.
- Legacy backend scoring controller/service and legacy aptitude Create/Edit page behaviors were not exhaustively source-traced; crosswalk and archived OpenSpec dispositions are cited above.
- Tests are evidence of authored assertions only. No build, test, lint, runtime/browser observation, seed execution, provider call, or mutation was performed.
- Coverage is bounded by the captured runtime route snapshot and discovered caller searches. Conditional production-only routes, static assets, unsearched indirect callers, and unknown input combinations remain outside these claims.
