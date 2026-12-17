## Context

Founder approved implementing the prior queue/handoff discussion. This change owns read-side workspace membership and a bounded list-control correction only. `admission-lifecycle-four-phase-seven-step-realignment` retains canonical taxonomy; publication, actual attendance, scoring and GF-21 owners retain domain decisions.

## Decisions

1. Reuse the existing `status` parameter. Missing/empty status at Exam Scheduling ingress (`/exams/sessions`) and Release Day Scheduling ingress (`/consultation/sessions`) resolves to `active` = `draft` only. Publishing freezes scheduling/reservation and hands the session to Exam Monitoring (`published`/`in_progress`) or Release Day (`published`/`in_progress`), eliminating dual-badge overlap between Scheduling and Monitoring/Release Day. Explicit `all` or specific states (`published`, `in_progress`, `completed`, `cancelled`) provide historical/all-session access. Do not globally narrow the general examination or consultation queries used by other consumers.
2. Missing/empty status at Scoring ingress (`/scoring`) resolves to `active` = Completed exam and no finalized ledger. Include missing ledgers as repair-required work. Preserve explicit `all`, `open`, `review`, `finalized`, `repair_required`; direct assessments follow their actual Completed/ledger facts, not an invented conduct stage.
3. Monitoring (`/exams/monitoring`) retains existing SQL membership: Active `published`/`in_progress`, History `completed`/`cancelled`. Initial tab defaults to Active, not whichever list happens to contain records. Explicit History remains readable under existing duty/capability scope.
4. Printing of Results (`/release`) scopes its workspace list to `GradingSession::STATUS_FINALIZED`, computes `unprinted_count = max(0, examinees_count - printed_count)` so newly finalized sessions with 0 prepared documents still register as needing printing, defaults web ingress (`ReleaseController::index`) to `status=unprinted` (`unprinted_count > 0`), and exposes a `result_documents` sidebar badge counting finalized sessions in the active cycle with `unprinted_count > 0`. Explicit `printed` and `all` filters recover completed printing work, and general `ReleaseOverviewQuery::forInertia` / `forXiamSafe` callers retain their default `status = 'all'` behavior.
5. Rows, counts, examinee matches, and suggestions honor the same committed scope before row limits/pagination. Clear/reset returns to the normal queue (`active` for Scheduling and Release Day Scheduling, `unprinted` for Printing of Results). All sessions and specific historical state filters remain discoverable. Filtering is not authorization; stale tabs and deep links still pass through existing server-authoritative Actions.
6. Monitoring gets a visible associated Search label, with the positioned input/icon/buttons in an inner wrapper and control baselines aligned. Preserve incumbent table/card layout, keyboard search, dropdown behavior, filter commitment and refresh ownership. No new toolbar framework.
7. Do not add persisted current_module, transfer records, duplicate sessions, a Transfer to scoring button, workflow engine, new grants, route aliases or historical rewrites.
Anchored scoring-detail suggestion lookups (`exam_session_id` / `grading_session_id`) without an explicit status preserve historical Completed-session search; only the unanchored hub defaults to unfinished work. Existing `lookup_scope` still fences current-session versus selected-cycle results. Malformed non-string Scheduling status safely resolves to its normal queue rather than producing a PHP warning.

## Trace and disposition

| Evidence | Disposition | Requirement/story/page | Target and checks |
|---|---|---|---|
| Legacy `Admin/TestScheduling/Index.svelte` and `Admin/ExamSessionController.php`; existing `docs/legacy-reference/11-exam-scheduling-trace.md` | PRESERVE list-first separate create/edit and explicit state vocabulary; REWRITE read-side normal queue | FR-008–016, REQ-VS-005, E2-S06, P-EXM-01/02; EWQ-S01 | ExamSessionListQuery scheduling ingress, Index and suggestions; default/history/aggregate/suggestion tests |
| Legacy `Proctor/MySessions.svelte`, `Admin/TestScheduling/Monitoring.svelte` and corresponding controllers | PRESERVE current/past conduct separation and roster entry; REWRITE actual-state default queue | REQ-EXAM-009; GF-21 duty scope, GF-22 list states; EWQ-S02 | MonitoringRosterQuery existing Active/History, MonitoringIndex default and Search label; denied/history/polling checks |
| Legacy `Grading/Dashboard.svelte`, `Grading/Session.svelte`, grading controller/service; existing scoring TRACE | PRESERVE session-to-examinee scoring and finalized viewing; REWRITE normal queue to unfinished work | FR-017–019, REQ-GRD-001–006, E2-S10/11/12, P-GRD-01/02; EWQ-S03 | GradingSessionListQuery, scoring ingress, Grading and suggestions; missing-ledger/direct/finalized/history tests |

### Stories and page states

- EWQ-S01: Given Draft, Published, running and terminal sessions, when Guidance opens Scheduling normally, then only Draft/Published appear; explicit historical filtering recovers other states without granting operations.
- EWQ-S02: Given only completed conduct, when a scoped staff member opens Monitoring normally, then Active is empty and History is available explicitly. Search remains visibly labeled and keyboard accessible at narrow/desktop widths.
- EWQ-S03: Given completed exams with open/review/finalized/missing ledgers, when an authorized scorer opens Scoring normally, then unfinished and repair-required work appears; explicit finalized/all filtering recovers historical work.
- All pages retain loading, empty, filtered-empty, denied, error and refresh behavior. Queue membership does not turn historical records into active mutation targets. Historical recovery actions retain their own existing guards.

## Authorization, concurrency, audit and recovery

Existing institution/cycle/practice and proctor-duty fences remain mandatory. GF-21 CapabilityAuthorizer remains decision authority. Read-only filtering creates no new transaction, idempotency key, audit event or after-commit effect. Start/Close locks, expected-version checks, attendance/submission reconciliation, scoring ledger uniqueness and finalization remain unchanged. Recovery is existing explicit history/filter navigation and existing owner-authorized repair, never a duplicate handoff action.

## Verification

Focused regressions cover default and explicit filters, coherent suggestions/counts, missing-ledger repair and scope fences. Existing actual Start/Close tests protect stale-write behavior. Compile once after integrated changes, inspect authenticated Scheduling/Monitoring/Scoring desktop and mobile, exercise historical filter/reset and observe visible Search association/alignment with no horizontal overflow. Preserve existing clickable seeds; no reset/reseed.
