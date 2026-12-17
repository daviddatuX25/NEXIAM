## Context

Founder decisions: retain all scored applicants across scheduling/printing states; use Pending Release, Released and For Follow-up metrics and Scheduled/Unscheduled/Released/Follow-ups tabs; widen and globally hide the sidebar; allow individual progression before batch grading finalization; make Printing of Results work end to end; freeze the individual only when existing Prepare succeeds. Four tickets and behavior-level HTTP/action plus browser verification seams were approved. This file records the approved planning baseline; implementation status, private recreation and exercised evidence are in `HANDOFF.md`. Preserve concurrent source edits.

Planning baseline: `AttemptResultReadiness`, `ConsultationReadyPoolQuery`, `SchedulingWaitlistQuery`, `AssignmentInvariant` and `CandidatePoolQuery` coupled eligibility to finalized grading. `ReleaseOverviewQuery::forInertia` excluded open sessions even with status=all. `Release/PrintBatch.svelte` hid individual/bulk Prepare using `isSessionFinalized`; its DTO lacked individual scoring readiness. `PrepareResultDocument` rejected an open batch. `FinalizeGradingSession` created the individual `AssessmentResultSet` and froze administrations only after evaluating the whole roster. `FillAndConvertJob`, bulk preview and the provider re-read assessment data, so backend preparation alone could not prove early printing.

Observed investigation smoke, not implementation proof: the actual readiness predicate in isolated SQLite memory returned false for open grading and true after changing only batch status, holding assignment/document constant. The actual printing overview in isolated SQLite memory returned zero sessions with one open session and status=all. Both exited 0, without shared database access. No new tests or visual acceptance were performed by planning.

### Authority and legacy disposition

This change owns the next cross-domain cut; older delivered checkpoints remain history. It narrowly supersedes batch-finalization-as-individual-readiness, the pending Release Day change §9 UI instructions, the batch gate in cohort automation and corresponding document/consumer gates. Do not modify unrelated concurrent Kit/final-only/OMR work. Current six-construct final-only work is not assumed complete: reuse whichever exact supported profile/input routes exist at implementation time, including complete declared external finals without invented raw/norm data.

| Evidence and disposition | Requirements/story | Target boundaries and acceptance |
|---|---|---|
| Legacy `Grading/GradingSessionController` and `GradingSessionService` distinguish individual scored completeness from whole-batch completion. PRESERVE distinction; REWRITE exact profile/sitting provenance and immutable freeze. | REQ-GRD-003/004/005/006; GF-05 INV-010/012; GF-06 §6; stories 1–8 below | Individual completeness at existing score/convert boundaries; no empty/raw-only/stale readiness; successful Prepare freeze and batch reuse. |
| Legacy `Release/Index.svelte` and `ReleasePrintController` retain session/roster navigation and independent scored/printed facts. PRESERVE useful shape; REWRITE document/current-print evidence and transaction boundaries. | FR-020/021/024, REQ-REL-002/003/004; stories 9–16 | Existing Printing of Results hub → roster → Prepare → preview/job → confirmed print, with open grading and scoped capabilities. |
| Existing greenfield Release Day daily board and sidebar are the approved incumbent; legacy has no equivalent session sidebar. PRESERVE board/theme/actions; REFINE membership, metrics/tabs/width. | E2-S13, GF-22, REQ-REL-001/002; stories 17–23 | Scoped count/list parity, released and outstanding-work access, metric navigation, hide/restore and narrow-screen interactions. |

Every write retains capability/resource/workspace scope, transaction/audit/version checks and explicit failures. Readiness projections remain read-only. No historical record is inferred final or rewritten to satisfy a new predicate.

## Goals / Non-Goals

**Goals:** independently progress complete applicants; make early preparation and actual printing usable; preserve immutable issued data and batch closure; expose truthful scheduled/unscheduled/released/follow-up lists with compact navigation.

**Non-Goals:** a new scoring engine, instrument/norm activation, partial-score issuance, a new individual Finalize page/button, expanding permissions, removing physical-print automation policy, implementing D-043 correction/reopen procedures, automatic physical handover or portal issuance on print, changing clinical/program/quota/clearance rules, general printing redesign, dependency changes or any shared reset/reseed.

## Decisions

### 1. Separate individual scoring readiness from document and batch facts

Derive an applicant-level readiness result at the existing assessment module seam; reuse the existing finalization predicate's single-administration rules rather than duplicate a weaker check. Evaluate the exact supported current exam/Direct Assessment sitting and current non-superseded administration. Required metrics must be nonempty; typed outputs must be complete/valid, with matching current raw dependencies and bound conversion sources, or valid attributable external-final provenance. A binding-state string alone is insufficient. Existing frozen individual results qualify without requiring the batch status.

Keep at least these independent facts in projections: scoring completeness and blocker, individual score lock, batch grading status, current prepared document, current confirmed printing, published/tentative appointment, current release and outstanding follow-up. Do not rename every `grading_finalized` field to mean something else; migrate consumers to the appropriate fact and retain truthful batch status where useful. Legacy untyped historic scoring uses its existing required-area rules with exact ledger/sitting checks; no fallback from an unsupported typed profile to legacy rows.

Rejected: deleting the shared ready predicate's batch check globally. It would conflate scheduling with actual result issuance and alter clearance/online consumers without evidence. Migrate each caller to explicit scheduling, prepared-result or released-result facts and remove obsolete gating paths as part of its ticket.

### 2. Scheduling does not freeze scores

Accepted, individually score-complete applicants can enter the waiting pool and be manually/bulk assigned or self-book into otherwise eligible sessions while their grading batch is open/review. Existing terminal/relationship/scope/capacity/idempotency rules remain. No ready document or print receipt is required for these manual/booking paths; automated allocation retains its additional policy in decision 5.

Before Prepare, ordinary authorized score revisions remain legal. Each scheduling write freshly evaluates readiness under the existing consultation-cycle planning boundary. Score/clear/conversion changes affecting readiness must serialize with scheduling eligibility using the established cycle-first lock order. If a previously scheduled unfrozen applicant becomes incomplete/stale, retain the appointment/history/capacity hold and visibly flag Scoring incomplete; block preparation/issuance and further placement eligibility until repaired. Do not silently cancel, reallocate, finalize others or notify an applicant that results are issued. Restoring valid scoring clears that derived blocker. Complete-to-complete changes preserve the appointment but are re-evaluated on subsequent preparation.

### 3. Successful Prepare is the individual freeze boundary

Reuse `AssessmentResultSet` and the existing administration finalized state. Existing Prepare owns a single outer transaction under the consultation cycle mutex, following cycle → grading ledger → attempt → administration/current revisions → document ordering; update touched score mutation, batch finalize and scheduling paths to avoid inverted lock acquisition. Re-read the current real lock paths before implementation; no nested producer acquires the same cycle mutex while holding an attempt-first transaction.

Inside the boundary: freshly authorize and evaluate the exact individual; lock its current evidence; create/reuse an attributable immutable result set from the exact raw/conversion vectors; render/store the document using that frozen evidence and approved template; publish its ready status/current pointer and freeze state atomically with audit. Same-input replay returns the same result set/document without duplicate events. Validate a preexisting frozen snapshot against its exact identity; never replace issued vectors or select an arbitrary latest result from a different sitting.

If validation, rendering, storage or audit fails before successful Prepare commits, roll back any new freeze/result set/document/current pointer; remove only newly owned staging artifacts safely. Do not thaw an individual frozen by an earlier successful Prepare. A later asynchronous print failure leaves the successful prepared snapshot intact for retry. Existing unsupported post-freeze correction commands remain rejected with the established reason; do not invent the unresolved D-043 procedure.

Rejected: freezing on scoring save or waitlist entry (blocks routine corrections too early), and a new individual Finalize button (founder chose existing Prepare).

### 4. Printing of Results remains the real operational entry

Keep existing hub → examination session → roster. Include open/review batches with at least one individually complete score set, plus existing historical finalized/prepared/printed work. Do not flood the hub with empty unscored batches. Both table/cards, search suggestions and filters must expose the same population. Show actual batch Open/Review/Finalized separately from individual Scored/Scoring incomplete.

Retain roster context, including incomplete applicants, with non-actionable reason labels. Individual Prepare is available only for complete, unfrozen-or-reusable, unprepared applicants with the existing capability and usable template. Bulk Prepare targets eligible missing-document rows only; incomplete or unrelated rows are not submitted. Preparation outcomes remain row-explicit; one failure must not claim all rows prepared or freeze a failed row. Do not change the existing row-atomic bulk behavior into an all-roster transaction.

Use separate scoring, document and print status columns/badges: Scoring incomplete versus Scored; Not prepared versus Prepared; Not printed versus Printed. Rename the misleading Finalization Status print filter to Print status. Counts carry explicit denominators: roster total, scored count, eligible unprepared count, prepared count, prepared-but-unprinted count and confirmed printed count. The default unprinted-work view includes individually scored applicants who still need preparation, but never counts incomplete applicants as printable backlog. Preparing all currently scored people does not claim batch grading is finished; later scoring brings new work into view.

Previews and actual print workers must render from the same exact prepared document payload/frozen score identity and pinned template inputs, not reconstitute a different current applicant/score vector. Preserve current-document/checksum/version fences, PDF verification, job retry/history, explicit physical print receipts and print-quality contracts. Successful queue submission, PDF generation/download and Mark printed are distinct outcomes; none creates release/handover evidence. Admission Slip rendering, if reached by the same existing preparation/print slot, keeps its own authority; do not expand to unrelated templates.

### 5. Batch finalization and automation coexist with individuals

Batch Finalize still evaluates the entire eligible roster and fails when a required applicant remains incomplete; it validates/reuses already-frozen individual snapshots and creates missing snapshots for the remaining valid applicants without changing earlier actor/time/hash/issued documents. Replay and concurrent Prepare/Finalize serialize and cannot duplicate a snapshot or freeze incompatible evidence. Score clearing, manual external-final writes, raw acceptance, OMR/import replacement, reconversion, rebinding and batch tools must all honor the individual freeze, including open batches (`ClearScores` presently checks batch status only).

Automated/batch distribution requires individual complete/frozen current scoring as appropriate, the exact current ready result document and current confirmed print receipt, retaining institution and revision fences. Replace batch finalized time in eligibility ordering with attributable individual frozen-result time, then max with current document creation and confirmed print times; use deterministic attempt-ID tie breaking. Fingerprints include individual result identity/vectors or immutable identity/hash, document/receipt identities/versions and policy/session versions. Preparation/print confirmation fire ordinary after-commit rechecks; batch closure is no longer required and must not enqueue duplicates. No-capacity stays a waiting-pool outcome, never a scoring/printing rollback.

### 6. Release Day counts and tab membership

Scope every population to the same authorized institution, selected permitted active academic cycle and workspace. Count applicants distinctly, not assignments/rooms/receipts.

- **Pending Release:** accepted, individually scored applicants without a current unretracted result release. Advising alone is not release; display Advised / Awaiting release where appropriate and do not offer repeat Start Advising.
- **Scheduled:** pending-release population with a current published/in-progress Release Day appointment, grouped by session/date, including today's appointments. Cancelled/terminal sessions are not pending published appointments; preserve historical appointment access in the applicant view.
- **Unscheduled:** remaining pending-release applicants without such an appointment. Draft-only active assignments are labelled Tentative; prepared, unprepared, printed and unprinted applicants remain visible. An early score correction that makes scoring incomplete removes a new applicant from the scored eligible pool; an already-held appointment retains its visible blocker on session/roster views.
- **Released:** current unretracted channel release using the existing canonical release ledger. Preserve advised/encounter context but do not count advice, document preparation or printing as release. Retracted releases are history and return to the appropriate eligible pending view.
- **For Follow-up / Follow-ups:** distinct applicants with outstanding work from the existing current program-follow-up statuses or current defer/department-declined re-advising rules. Closed historical referrals and superseded decisions do not count. Show the actual reason and authorized next action. It can overlap Pending Release or Released; metrics are not a funnel and must not be summed as disjoint totals.

Current unretracted release and outstanding follow-up membership are not new-placement eligibility checks. Retain those records if the current sitting is no longer scoring-ready, expose the actual blocker, and preserve all command-level prerequisites. Pending Release remains the individually score-ready accepted population; do not hide canonical completed or outstanding work behind that narrower pending gate.

Headline metrics are only Pending Release, Released, For Follow-up, each activating its corresponding sidebar view; Pending Release opens Scheduled by default and preserves a previously chosen pending subview within the current page visit. Four permanent horizontal tabs: Scheduled, Unscheduled, Released, Follow-ups. No extra navigation group for Scored/Walk-in/Re-Advising/Rooms Active. Preserve existing daily schedule, time ranges, early-open confirmation and clinical actions. Hide/Show controls the whole sidebar and preserves tab/filter/search/sort/page state while expanding/restoring the board. Aim for a 60/40 desktop division only where usable; mobile uses full-width Today/Applicants and reachable tabs. Remove repetitive subtitles, not required error/blocker/recovery guidance. Keep keyboard tab semantics/focus and existing theme/reduced-motion conventions.

### 7. State, security and evidence contract

Loading is explicit, not zero-success. Distinguish empty population from filter-no-results; retain retryable error/offline status and stale-version refresh without automatic replay. Denied/foreign records preserve existing 403/404 policy. Conflicting preparation/score edits fail truthfully without partial snapshot/document/audit changes. Scope and capabilities are checked server-side by GF-21; Spatie helpers or visible tabs do not grant authority. Advice/online start, result preparation, physical confirmation, release and clearance retain their distinct permissions and prerequisites.

Use set-oriented readiness projection for lists and count/list parity; do not call a per-row readiness query for each roster. Exported interface changes require current references/LSP where available and complete caller cutover. Respect concurrent edits: no blanket file overwrite, revert, reset, broad formatter or build/public-asset replacement. A changed contract requires coordination before code, not an assumed merge.

### User stories

1. As Guidance staff, I can see a completely scored applicant without waiting for other examinees.
2. As Guidance staff, I can distinguish partial/raw-only/stale scores from complete converted or valid external finals.
3. As Guidance staff, I can manually schedule that applicant while the batch is open.
4. As Guidance staff, I can bulk-schedule eligible applicants without placing incomplete ones.
5. As an applicant, I can book an available permitted Release Day appointment after my own scoring completes.
6. As a scorer, I can correct unfrozen scores without losing an existing appointment silently.
7. As a scorer, I receive a clear rejection when attempting to alter individually frozen results.
8. As an administrator, I can finalize the completed batch without rewriting earlier individual snapshots.
9. As printing staff, I can find a partly scored session in Printing of Results.
10. As printing staff, I can see each applicant's scoring, preparation and print states independently.
11. As printing staff, I can Prepare one eligible applicant before batch closure without an extra approval button.
12. As printing staff, I can bulk Prepare only eligible missing documents and see each failure.
13. As printing staff, a preparation failure does not accidentally lock scores or create a fake-ready document.
14. As printing staff, I can preview and print the same individually frozen scores with correct template output.
15. As printing staff, I can confirm physical printing separately from generation/download/release.
16. As scheduling staff, I can automatically place a current prepared-and-printed applicant without batch finalization, preserving capacity and evidence checks.
17. As Guidance staff, I can find pending applicants in Scheduled or Unscheduled regardless of print status.
18. As Guidance staff, I can find current Released applicants without reopening advising.
19. As Guidance staff, I can find outstanding follow-ups and their actual next action without historical clutter.
20. As Guidance staff, I can click a summary count to open the matching sidebar population.
21. As Guidance staff, I can hide and restore the wider sidebar without losing my place.
22. As mobile staff, I can use the same populations and actions without page overflow.
23. As an authorized reviewer, I can trace who froze/prepared/printed/released a result and cannot view another institution/workspace's applicant.

## Testing decisions

Use existing highest behavior seams: HTTP scoring/prepare/scheduling/printing routes and ordinary Actions where a route adds no relevant behavior. Prior art: `AssessmentResultSetFinalizationTest`, `AssessmentFinalizationPredicateAndFencingTest`, `DirectManualScoringSafeguardsTest`, `AssessmentNormConversionTest`, `ConsultationSessionFlowTest`, `SchedulingWaitlistAndSearchTest`, `CohortAutoAssignFunctionalTest`, `PrintQueriesAndPreviewTest`, `ResultSheetPrintAuthorizationTest`, `ResultSheetPrintedTrackingTest`, `ResultSheetPrintJobTest`, `ResultSheetDataProviderTest`, `DirectConsultationTest` and dashboard consumer tests. Re-read them before changing; do not run all legacy fixtures blindly.

Permanent coverage targets plausible behavior bugs: two-person partly scored batch; raw and supported external-final completeness; late scoring arrival; prepare success/failure/replay; individual freeze honored by every mutation path; mixed frozen/unfrozen batch finalization; concurrent Prepare/score edit/Finalize; exact PDF/preview score and frozen-template parity; current print receipt vs merely generated PDF; stale automation plan; distinct count/list membership including retraction/follow-up overlap; denied/cross-scope and narrow UI state retention. Avoid source-string/wiring-only/incidental-copy assertions.

Before any runtime verification, use an explicitly disposable Compose database/container and independently inspect its resolved database/connection name; shared `nexiam` is incident state. Never run destructive test traits on shared/public runtime. Run focused affected tests and scoped PHP formatting once after the connected slice is integrated; then actual compiled browser at desktop and 390px, real print worker/PDF output and serialized PostgreSQL race scenarios. Runtime/browser evidence must show the thing working, not just passing mocks. If dependencies/source qualification block a path, record the exact blocker rather than fabricated scores or fake PDFs. No existing test removal without project approval; update changed behavior contracts and preserve useful historical invariants.

## Risks / Trade-offs

- [Concurrent user edits] → Re-read live source before editing, keep one integration owner and scoped slices, never overwrite unrelated WIP; coordinate shared action/provider changes.
- [Preparation freezes earlier than current batch completion] → Existing Prepare is the chosen explicit commitment; display the score-lock consequence and preserve D-043 restrictions/history.
- [Print worker re-reads live data] → Pin prepared document payload and template identity for preview/job rendering; compare produced PDF content with the individual snapshot before claiming done.
- [Open batch score clearing bypasses individual freeze] → Fence every mutator by individual snapshot/state under the same lock order, not batch status alone.
- [Scheduling and score corrections race] → Shared cycle boundary and fresh completeness checks; preserve appointment as a visibly blocked hold if later made incomplete.
- [Metrics overlap] → Count distinct applicants per fact; do not render a summed funnel or silently classify advised as issued.
- [Historical duplicate result sets] → Do not deduplicate/delete history automatically; detect ambiguity for the selected sitting and fail/record the gap instead of selecting arbitrary latest. Inspect actual schema/data before any additive constraint proposal.

## Migration Plan

Implement four approved connected tickets: 1 individual scheduling; 2 early printing/preparation/freeze with batch coexistence; 3 automation; 4 dashboard. Tickets 2 depends on 1; 3 and 4 depend on 1 and 2, not each other. One integration owner controls shared readiness/snapshot/provider edits. Prefer existing schema and row-lock/idempotency guarantees; no migration is assumed or executed in planning. Inspect actual schema through the configured tools before proposing any necessary additive constraint; never rewrite old migrations or adopt/delete existing snapshots.

Cut over every caller within each slice; no permanent compatibility alias or second readiness engine. Shared deployment is separate: no public migration, seed, reset or asset replacement without the existing authorization and handoff procedure. Rollback must not thaw/delete newly frozen individual evidence; after any early snapshots exist, old batch-only readers are not a safe rollback target. Preserve data and forward-fix, or deploy an explicitly reviewed reader-compatible rollback.

Before a feature cut is called shipped, update tasks, master checkpoint and a HANDOFF with exact disposable recreation commands, existing/synthetic staff and applicant credentials, start state, URLs, tests/browser/PDF/race evidence and limits. Reuse test-only factories/isolated scenario fixtures; do not seed applicant pipeline data into the institution-only baseline or shared/public runtime.

## Open Questions

No unresolved product choice for this plan: four tickets and successful-Prepare locking were explicitly selected. Current-source reconciliation, fixture isolation, exact supported profile paths and historical ambiguity checks are implementation prerequisites, not permission to invent a correction procedure or overwrite concurrent work.
