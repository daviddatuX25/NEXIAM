# Ingestion and interoffice intake use cases

## 1. Scope, authority, and inspected sources

Audit scope is the ten assigned route entries R0171–R0180 in `ingestion-routes.json`. The runtime cut reviewed here is `system/`, with legacy used only as behavior evidence. The active ingestion implementation authority is `openspec/changes/direct-assessment-and-ingestion-interoffice-authority/`; `action-core-authority-realignment` owns this inventory only. Relevant target contracts include GF-03 §(unified import direction), GF-04 CAP-006/CAP-017, GF-05, GF-06 §§6–7, GF-07 §§9–10, GF-08 §6, GF-11 REQ-VS-021/SCN-VS-018, and approved D-076. Legacy reference disposition: application import and score import `REWRITE`; preserve staged preview/review affordance, rebuild authorization, state ownership, transaction/idempotency and domain writes. `docs/GREENFIELD-MASTER-REFERENCE.md` §§6.3, 7; `docs/legacy-reference/02-feature-replication-catalog.md:13-15`; `docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md:16-17`.

**Inspected source files (line ranges):**

- `openspec/changes/action-core-authority-realignment/use-case-audit/AUDIT-PROTOCOL.md:6-70`; assigned routes `.../ingestion-routes.json:1-147`; active cross-domain plan `openspec/changes/action-core-authority-realignment/ACTION-CORE-RECOVERY-PLAN.md:1-67`.
- `openspec/changes/direct-assessment-and-ingestion-interoffice-authority/HANDOFF.md:1-72`; its approved feature design `openspec/changes/direct-assessment-and-ingestion-interoffice-authority/design.md:1-49`; historical prior architecture plan `openspec/changes/dynamic-ingestion-and-field-policy/proposal.md:1-30`.
- `system/routes/web.php:452-462`; `system/app/Http/Controllers/Ingestion/ImportController.php:49-575`; `system/app/Http/Controllers/Ingestion/ImportAnalyzeController.php:23-168`.
- `system/app/Ingestion/Actions/StageImportBatch.php:21-303`; `ApproveIngestionBatch.php:20-173`; `RejectIngestionBatch.php:14-72`; `ResumeGuidanceIngestionBatch.php:22-211`; `CommitAllInOneIngestionBatch.php:22-183`; `CommitScoreIngestionBatch.php:21-173`; `CommitApplicantIngestionBatch.php:17-104`; `CommitMultiSessionIngestionBatch.php:10-32`.
- `system/app/Ingestion/Services/SpreadsheetInspector.php:7-125`; `SpreadsheetParser.php` (not all helper branches followed); `SpreadsheetLoader.php` (loader internals not fully traced); `ResolvedImportContract.php:12-198`; `ErrorReportGenerator.php` (export sanitizer path); `system/app/Models/Ingestion/ImportBatch.php:12-104`; `ImportBatchRow.php:10-78`.
- UI states inspected: `system/resources/js/Pages/Import/Index.svelte:1-140,340-430,670-862`; `Review.svelte:1-625` (source retrieval showed collapsed ranges; full-page state details are not asserted beyond the reviewed visible sections).
- Tests inspected by assertions, not executed: `system/tests/Feature/Ingestion/IngestionInterofficeApprovalTest.php:111-267`; `DynamicIngestionPipelineTest.php:106-750`; `IngestionFileStressTest.php:113-679`; recorded historical test evidence in the owning `HANDOFF.md:51-69`.
- Non-HTTP references inspected: `system/database/seeders/DirectAssessmentDemoSeeder.php:5,149-161`; `DynamicIngestionDemoSeeder.php:5-7,113-129`; grep-scoped application routes/actions/seeders/tests.

**Important state boundary:** This hub's spreadsheet workflow has a live analysis recommendation and four explicit modes (`applicants_only`, `scores_only`, `all_in_one`, `multi_session`), but the source does not establish that every business record type is dynamically importable. Import maps to current cycle intake policy and active aptitude catalog. Specialized OMR, result-document, benchmark and report-template destinations are links into separately authorized subsystems, not this batch lifecycle.

## 2. Use-case cards

### UC-IMP-001 — Discover, analyze, and select an authorized import

- **Actor, scope:** Authenticated staff with at least one of `registrar.applications.import`, `guidance.scoring.import`, or `guidance.exam.schedule`; current institution and selected/current academic cycle. R0171 allows the Import Hub, cycle context, capability-filtered mode availability, pending approval/history panes, and specialized import links. The history query is restricted to current institution/current-or-latest cycle, recent 10; pending queue is cycle-filtered when a cycle exists and separately paginated.
- **Trigger/prerequisites:** Open `/imports`; analyze uploaded CSV/TXT/XLS/XLSX (maximum 25,600 KB) with optional cycle. Contract is compiled from that institution/cycle's active intake field policy and aptitude areas. The Hub recommends a mode but user chooses/overrides within authorized modes; UI suggestion is not permission.
- **Normal path:** GET presents Upload, Pending Approval, or Batch History view; analysis inspects sheet structure/header mappings, reports checks/policy version, then classifies only unambiguous supported structures. Single sheet may suggest applicant-only, scores-only, or combined; multiple populated applicant-contract sheets may suggest multi-session; fuzzy/ambiguous mappings remain unresolved. Template route streams cycle/policy-derived CSV headers for applicant, score, or combined mode. Specialized items link only when the actor has corresponding subsystem authoring capability.
- **Alternates/errors/denial:** No capability => 403; no cycle => analysis 422 and Hub guidance state. Unsupported/oversized/corrupt uploads or duplicate/empty column mappings fail validation; empty file can analyze as zero rows/failing check but staging rejects it. Unknown/fuzzy schema gets no automatic mode; operator must select a permitted mode or correct workbook. Analysis reports headers and mappings, not raw cell contents. Template type outside applicant/score/all-in-one => 404; unauthorized mode => 403; foreign cycle => not found. No separate multi-session template is exposed by this route.
- **Before/after:** Analysis and template retrieval do not create a batch or mutate domain records; selected mode is advisory UI state. `policy_version` and active catalog inform generated headers and validation.
- **Owner/evidence:** `ImportAnalyzeController::analyze` and `SpreadsheetInspector`, `ResolvedImportContract::analyzeHeaders`; final capability check in controller and later staging/action. GET and template are adapters/queries, not domain Actions. No analysis audit or saved draft was observed.
- **Gaps:** Analysis does not reserve or pin the policy/catalog version for subsequent stage; stage recompiles current contract. What happens if policy changes between analyze/template and stage is not tested. Route-level web/auth middleware is declared, while business capabilities are controller checks. Runtime analysis behavior is not observed in this audit.

### UC-IMP-002 — Stage, inspect, and export a durable batch

- **Actor, scope:** Importing staff capability depends on chosen type: Registrar imports applicants; Guidance imports scores/all-in-one; exam scheduling capability starts multi-session. Current institution and a cycle belonging to that institution. Multi-session maps each enabled sheet to a non-cancelled ExamSession in that cycle.
- **Trigger/prerequisites:** R0173 accepts a file, import type, cycle, optional enabled sheets and sheet-to-session map. It validates extension/size, resolves cycle by institution, and calls `StageImportBatch`.
- **Normal path/state:** Stage calculates SHA-256 file hash and batch fingerprint over institution, cycle, policy version, file hash, import type; exact matching fingerprint returns existing batch. Otherwise one DB transaction creates `ImportBatch` plus row records. Batch status is `staged`, except multi-session and non-delegated Guidance all-in-one which start `pending_approval`. Each row stores raw/normalized payload, sheet/physical row, row idempotency key, target session, validity and errors. Review GET R0180 checks institution/status/capability, paginates rows (25), projects fields according to Registrar/Guidance permissions, and provides batch state, row outcomes and allowed actions. R0177 streams error rows as CSV only when errors exist and caller can view; spreadsheet-formula-leading export values are neutralized by `ErrorReportGenerator`.
- **Validation branches:** No importable rows, invalid selected sheet names, unmapped/cancelled/foreign-cycle session, malformed mapping, required fields, duplicate in-file applicant reference, invalid birthdate/email, unknown/non-numeric/out-of-range scores, and score rows pointed to a session without completed grading context produce errors or reject staging. Invalid rows remain durable alongside valid siblings. Scores-only requires applicant number and at least one recognized score. A duplicate header alias/empty header errors at inspection. Unknown columns are not a registered schema field unless resolved by contract; exact policy is in `ResolvedImportContract`/parser helpers.
- **Before/after:** No admission/identity/assignment/score changes occur while staging. Batch stores cycle/institution, policy version, file hash/fingerprint, sheet topology, status and actor; rows persist explicit `valid`/`invalid` and later `failed`, `skipped`, `applicant_imported`, `imported` state.
- **Transaction/idempotency:** Stage wraps batch + row creation in a DB transaction, but the fingerprint lookup occurs before the transaction and no database uniqueness constraint was reviewed. Row keys bind batch fingerprint, sheet, physical row and normalized payload. Re-upload replay is explicitly tested. Exact duplicate batch replay can return prior status, not reprocess. The fingerprint does not include enabled sheet set or sheet-to-session mapping, so same bytes/type/policy with changed selection/mapping can resolve to an earlier batch [source-derived risk, not a tested outcome].
- **Gaps:** Stage has no explicit audit receipt observed. File quarantine/private durable source-file storage was not found in the reviewed action; source stores parsed payload/topology and filename/hash. Max decompression/processing-time controls and loader/parser full defenses not fully traced. Error CSV endpoint scope is enforced by controller institution and batch capability, but exact streamed content privacy/redaction and all row-status cases are not exhaustively tested. Failed rows on completed direct commits have no dedicated resume path (see UC-IMP-004).

### UC-IMP-003 — Registrar consents to or rejects applicant/admission phase

- **Actor, scope:** Registrar holder of `registrar.applications.import`; batch is `all_in_one` or `multi_session`, pending approval, current institution; consent requires active cycle. Registrar review projection hides assessment data/score errors. Consent scope is applicant identity/admission creation only.
- **Consent path:** R0175 requires one or more distinct selected row IDs; Action locks batch/eligible rows and validates selected IDs are valid rows in the batch. In multi-session it rechecks mapped session remains same-cycle/non-cancelled and validates score values against active aptitude area maximums; score-bearing rows require completed target session. Each selected row creates admission through `CreateAdmissionAttempt` inside per-row transaction and becomes `applicant_imported` with attempt/reference and pending Guidance status. Selected valid siblings commit independently; invalid operation row is marked failed with error; unselected valid rows become skipped. Batch becomes `awaiting_guidance` if at least one applicant was consented, else `failed`; counts/selected IDs are stored and audit event `import.batch_applicant_consent_processed` recorded.
- **Reject path:** R0178 requires a reason; Action locks pending `all_in_one`/`multi_session` batch, writes rejected status and rejection actor/reason/time metadata plus `import.batch_rejected` audit event. Repeating same actor/reason is idempotent; a different rejection after decision conflicts. No applicant, exam assignment, or scores are written.
- **Denied/stale/error:** Guidance without Registrar capability cannot approve or reject. Empty selection, duplicate IDs, non-eligible/foreign row ID, unsupported type/status, inactive cycle or stale/cancelled multi-session target is rejected. Inactive-cycle refusal is before applicant creation. Partial row failures remain recorded; a failed approval replay only returns stored outcomes for matching selected IDs, otherwise conflict.
- **Revocation:** No revoke-consent route/action was found. Rejection is available only while pending approval; after consent advances batch to `awaiting_guidance`, this API cannot reverse/revoke consent. No revocation/correction contract is claimed.
- **State/owner/handoff:** `pending_approval → awaiting_guidance | failed` (consent) or `pending_approval → rejected` (deny); row `valid → applicant_imported | failed`, remaining valid → skipped. Registrar cannot schedule/score; Guidance must perform follow-on. Action owns transaction/locks and appends audit; applicant creation Action owns admission domain write.
- **Test evidence:** `IngestionInterofficeApprovalTest.php:130-205,231-267` asserts empty selection has no side effects, consent creates one identity/admission only, Registrar cannot resume, Guidance cannot consent, repeat resume does not duplicate scores, rejection reason replay produces one audit, and cycle delegation allows direct combined path. `DynamicIngestionPipelineTest.php:292-357` tests multi-session staged consent and later Guidance assignment/score.
- **Gaps:** No explicit consent-revocation/reversal path; no test for inactive-cycle or stale session during approval, mixed selected-row per-row failure, or concurrent double-consent race. Approval does not call a distinct application-window-active check; it resolves primary/first window and delegates to CreateAdmissionAttempt, which needs full downstream contract review.

### UC-IMP-004 — Commit applicant-only, score-only, or delegated/dual-authorized all-in-one rows

- **Actor, scope:** Applicant-only requires Registrar application-import capability; score-only requires Guidance scoring-import; all-in-one requires Guidance scoring-import plus either Registrar co-authority or active cycle's explicit `allow_guidance_all_in_one_intake` delegation. Batch must be current institution and staged; users cannot use UI visibility as authority.
- **Applicant-only:** R0176 dispatches `CommitApplicantIngestionBatch`. It locks staged batch and valid rows; optional selection is validated; unselected valid rows are skipped. Each selected row invokes `CreateAdmissionAttempt` per row in a transaction; success makes row imported and failure persists failed row/error. Batch records counts, completion time and `import.applicants_committed` audit. Completed replay returns existing batch. No score/assignment created.
- **Scores-only:** Same route dispatches `CommitScoreIngestionBatch`. Resolves reference in batch cycle to existing admission attempt, then requires active exam assignment with grading session; requires recognized score values; writes using `RecordScores` with row idempotency key and import source in a per-row transaction. Missing/unknown reference, no open grading roster, absent scores or score Action rejection fails only that row. It never creates applicant. Batch is marked completed after one processing pass with counts/audit.
- **All-in-one:** Route dispatches `CommitAllInOneIngestionBatch`; one per-row transaction invokes `CreateAdmissionAttempt`, `AssignDirectAssessmentSession`, and `RecordScores` (if scores present), using row ID as score idempotency identity. Row status imported/reference/attempt set on success; exception rolls back that row's domain effects and stores failed/error. Batch status becomes completed after one pass even when rows fail; skipped selections retained. Authorization and initial transition use lock; each row is independently transactional; batch audit occurs after row processing.
- **Denials/replays:** Wrong capability/type/status, duplicate or foreign/invalid selected rows denied. Completed batches return existing result without repeating domain effects. Batch entering `committing` is locked in initial transaction; code shown processes rows outside that transaction, so crash/interruption recovery and contention across simultaneous processors are not proven. Import Action catches `Throwable` and stores exception text in row error; output-safety/redaction of exception detail is not established.
- **Ordinary Action handoffs:** `CreateAdmissionAttempt`, `AssignDirectAssessmentSession`, and `RecordScores` own domain operations; scores are source=`import`. Score-only references bind by reference code in cycle, and selected assignment must have grading context. Direct-assessment room selection and combined Action's window/room fallbacks are first active/somewhere fallbacks in the reviewed source; whether those Actions enforce institutional scope/final eligibility needs owner-level review.
- **Partial retry semantics:** Source/test demonstrates row-atomic commit and valid-sibling success, but direct applicant, score and all-in-one commits mark batch completed and failed rows `failed`; no route resumes those failed rows. The route-level resume endpoint is only for interoffice applicant-imported rows. Thus retrying a completed partial direct batch returns completed state and does not retry failed rows. This conflicts with broader expected “partial commit retry” semantics in the planning contract and must be fixed/decided by the owning implementation change before claiming recoverability. Idempotency evidence covers successful row replay, not replay of a failed direct row.
- **Test evidence:** `DynamicIngestionPipelineTest.php:106-127` denies Registrar-only all-in-one; `129-214` asserts identities/admissions/assignments/scores and imported states; `216-290` proves score-only adds scores to existing attempt without new identity; `359-432` proves failing row transaction rollback while sibling commits; `480-547` selected row/skipped sibling; `581-631` rejects missing/empty/foreign row selections. Interoffice test `208-228` exercises delegated all-in-one.
- **Gaps:** No exact current tests proving failed direct rows are retried, process crash recovery from `committing`, parallel double-commit exclusion, transaction/audit atomicity across final batch status, foreign-cycle/institution applicant-reference matching, or stale policy/catalog behavior. Scores-only lookup scopes to cycle but not visibly institution in the query. All-in-one import creates attempt then direct exam assignment regardless of mapped external session; this is intentional specialized mode, not generic roster mapping.

### UC-IMP-005 — Guidance continues Registrar-consented all-in-one or multi-session batch

- **Actor, scope:** `all_in_one`: Guidance scoring-import. `multi_session`: Guidance exam-schedule; any row containing score data also requires Guidance scoring-import. Batch must be `awaiting_guidance`, same institution, and batch type is supported.
- **Normal path:** R0179 accepts no selected-row list (explicitly rejects it); locks batch to verify awaiting Guidance or returns if already completed. It loads consented `applicant_imported` rows, active areas and current room. Per row transaction locks row/attempt, resolves score entries against active catalog, and either creates direct assessment (all-in-one), assigns applicant to mapped session (uncompleted session), or creates a direct assessment bound to completed session. Scores require grading context and use `RecordScores` with `import-guidance:<row idempotency key>`. Successful row becomes imported/guidance completed. Batch computes remaining applicant-imported rows; completed only when none remain, else stays awaiting Guidance. Audit event `import.guidance_phase_resumed` records per-run completed/failed/remaining counts.
- **Failure/retry:** Missing/cancelled/mismatched session, invalid current score range, no grading context, record-score failure or domain Action failure rolls row transaction back; row stays applicant-imported with `guidance_status=failed` and error message, batch remains awaiting Guidance while unresolved rows remain. Subsequent resume selects all still applicant-imported rows; already imported rows are not selected, score idempotency key fences repeats. If batch already completed it returns without rerun. Multi-session Guidance without scoring capability is denied when any consented row contains scores.
- **Ordinary Action and safety:** Assignments and scores use canonical `AssignApplicantToExamSession`, `AssignDirectAssessmentSession`, and `RecordScores`, not direct model writes. Current code's per-row failure makes a retryable path for post-consent Guidance execution, unlike the direct commit actions in UC-IMP-004.
- **Tests:** `IngestionInterofficeApprovalTest.php:130-183` verifies Registrar cannot resume, malformed selection rejected, Guidance resume assigns and records scores, repeated completed resume has no duplicate score; `DynamicIngestionPipelineTest.php:292-357` confirms mapped session and score attribution. `668-750` verifies malformed nonblank multi-session scores are invalid and score-bearing row mapped to non-completed session lacks grading context.
- **Gaps:** No test found for partial Guidance row failure then successful retry, revoked capability between staging/consent/resume, canceled session after consent, changed/inactive aptitude catalog, room absence, concurrent workers/resumes or failure after domain Action committed but before row status. No background queue worker was identified; continuation is explicit HTTP command.

## 3. Assigned route coverage

| Route ID | Method and route | Use case | Classification / evidence |
|---|---|---|---|
| R0171 | GET|HEAD `/imports` | UC-IMP-001 | `source_reviewed`: current cycle, capability gates, pending/history query/projection in `ImportController.php:137-280`; UI states in `Import/Index.svelte:340-430,696-862`. |
| R0172 | POST `/imports/analyze` | UC-IMP-001 | `source_reviewed`: authorization, upload bounds, cycle resolution, classification and response in `ImportAnalyzeController.php:29-167`; exact analysis assertions in `DynamicIngestionPipelineTest.php:632-667`, `IngestionFileStressTest.php:249-305`. |
| R0173 | POST `/imports/stage` | UC-IMP-002 | `source_reviewed`: type capabilities/foreign-cycle resolution in `ImportController.php:283-336`; transaction/fingerprint/rows in `StageImportBatch.php:33-190,198-303`; invalid file and duplicate replay tested in stress test `181-247,308-328,367-420`. |
| R0174 | GET|HEAD `/imports/templates/{type}` | UC-IMP-001 | `source_reviewed`: supported type/capability/cycle-scoped catalog headers and streamed CSV in `ImportController.php:443-475`; dedicated route-specific tests not found. |
| R0175 | POST `/imports/{batch}/approve` | UC-IMP-003 | `source_reviewed`: controller validates institution/capability/selection `ImportController.php:338-361`; action state/row locks, per-row attempts, audit `ApproveIngestionBatch.php:30-171`; interoffice assertions above. |
| R0176 | POST `/imports/{batch}/commit` | UC-IMP-004 | `source_reviewed`: type dispatcher `ImportController.php:397-419`; applicant/all-in-one/score actions, per-row processing and audit reviewed; focused tests as UC-IMP-004. Multi-session commit deliberately 409s and must use consent then R0179. |
| R0177 | GET|HEAD `/imports/{batch}/errors` | UC-IMP-002 | `source_reviewed`: institution/capability/status/error checks `ImportController.php:421-441`; CSV formula sanitization asserted `IngestionFileStressTest.php:330-365`. |
| R0178 | POST `/imports/{batch}/reject` | UC-IMP-003 | `source_reviewed`: reason/institution/Registrar checks `ImportController.php:363-379`; idempotent same decision, conflicting decision, audit in `RejectIngestionBatch.php:18-71`; rejection test `IngestionInterofficeApprovalTest.php:186-205`. |
| R0179 | POST `/imports/{batch}/resume` | UC-IMP-005 | `source_reviewed`: no selected IDs/controller current institution and action dispatch `ImportController.php:381-395`; capability, locks, row transactions/retry state in `ResumeGuidanceIngestionBatch.php:31-193`; interoffice test `130-183`. |
| R0180 | GET|HEAD `/imports/{batch}/review` | UC-IMP-002, UC-IMP-003, UC-IMP-005 | `source_reviewed`: status/institution/capability, score hiding, row pagination/action capabilities in `ImportController.php:60-135,477-550`; review UI and decision sections in `Import/Review.svelte:226-624`; tested HTTP rendering/visibility/review flow in interoffice test `111-183`. |

All 10 route IDs occur once in JSON `route_coverage`. GET|HEAD represents one Laravel route entry. No assigned endpoint is excluded.

## 4. Non-HTTP entrypoints

| Entry | Source | Use cases | Evidence and scope limit |
|---|---|---|---|
| `DirectAssessmentDemoSeeder` imports a synthetic all-in-one file through `StageImportBatch` and validates the resulting pending batch | `system/database/seeders/DirectAssessmentDemoSeeder.php:149-161` | UC-IMP-002, UC-IMP-003 | `source_reviewed`; seeder was not run; no fixture inserts/execution performed in this audit. |
| `DynamicIngestionDemoSeeder` stages a synthetic all-in-one batch and invokes `CommitAllInOneIngestionBatch` when stage is direct-commit eligible | `system/database/seeders/DynamicIngestionDemoSeeder.php:113-129` | UC-IMP-002, UC-IMP-004 | `source_reviewed`; historical/demo caller, not HTTP; no seeder execution. It bypasses hub review by explicitly invoking the Action; seed-path parity is not a user workflow proof. |
| Focused Pest feature tests invoke Actions and route adapters | `system/tests/Feature/Ingestion/{IngestionInterofficeApprovalTest,DynamicIngestionPipelineTest,IngestionFileStressTest}.php` | UC-IMP-001–005 | `test_present`; assertions reviewed, none executed. |

No ingestion scheduled command, production job, callback, queue consumer or provider caller was discovered in the grep-scoped current `system/app`, `system/routes`, `system/database` search. This is bounded search evidence, not proof no indirect caller exists. The owning handoff describes the demo seeder and manual user continuation; no worker process is claimed.

## 5. Cross-domain handoffs and unresolved contracts

| From | To | Condition / contract | Gap |
|---|---|---|---|
| UC-IMP-002 | Admissions | Registrar consent/applicant-only commit creates identity + AdmissionAttempt through `CreateAdmissionAttempt`; app lifecycle/policy and identifiers owned by Admission. `system/app/Ingestion/Actions/ApproveIngestionBatch.php:122-128`; `CommitApplicantIngestionBatch.php:64-85`. | Inspect full admission Action for exact institution/cycle/window/duplicate-consent guarantees and application lifecycle transitions; no admission-side scope test cited here. |
| UC-IMP-004 | Examination | Combined direct assessment creates assignment through `AssignDirectAssessmentSession`; multi-session continues via `AssignApplicantToExamSession` or direct assessment bound to completed session. | Confirm institutional scope/assignment invariants in Examination owner; no claim that arbitrary imported data may bypass session constraints. |
| UC-IMP-004 / UC-IMP-005 | Assessment/Grading | Scores use `RecordScores`, import source and row identity; score-only maps attempt to active assignment/grading roster; multi-session score intake requires completed session grading context. `system/app/Ingestion/Actions/CommitScoreIngestionBatch.php:97-143`; `ResumeGuidanceIngestionBatch.php:92-148`. | Review full `RecordScores` capability, score version, encryption, existing-score/correction and roster constraints; score import page currently does not prove failed direct row retry. |
| UC-IMP-001 | Setup | `ResolvedImportContract` compiles cycle's intake policy/version and active aptitude catalog; template headers reflect current compiled contract. | Analyze/stage policy version race and catalog versioning are not specified; stage stores policy version but no aptitude-catalog revision observed. |
| UC-IMP-001 | OMR / Document Template / Admission Support / Documents & Reporting | Hub presents capability-filtered links to authorized specialized import/authoring operations, not generic spreadsheet batch commits. `ImportController.php:215-247`. | Destination workflows have separate contracts and were not traced in this assigned ingestion review. |

## 6. Activity diagrams

### Combined import with Registrar consent and Guidance continuation

```mermaid
flowchart TD
  subgraph Guidance[Guidance staff]
    G0([Entry: open Import Hub]) --> G1[Upload and request analysis]
    G2{Schema unambiguous and supported?}
    G2 -- no --> GERR[Correct file or choose authorized mode]
    GERR --> G1
    G2 -- yes --> G3[Select all-in-one mode and stage]
    G4[Open review after Registrar consent]
    G5[Resume Guidance work]
    G6([Exit: completed batch or durable failed rows])
  end
  subgraph System[Import system and domain Actions]
    S1[Analyze policy/catalog headers; return suggestion]
    S2{Guidance can import scores?}
    S3[Persist batch and valid/invalid row states; audit not observed]
    S4{Registrar capability or cycle delegation?}
    S5[Set staged for authorized direct commit]
    S6[Set pending_approval; no domain records]
    S7[Create identity/admission per selected row; row transaction]
    S8{Any applicant rows consented?}
    S9[Set awaiting_guidance; save consent metadata and audit]
    S10[Create exam assignment and record score through ordinary Actions]
    S11{Row succeeds?}
    S12[Mark row imported; recompute batch state and audit]
    S13[Keep applicant_imported row with error for Guidance retry]
    S14([Exit: rejected batch or failed consent])
  end
  subgraph Registrar[Registrar staff]
    R0[Review applicant-only projection]
    R1{Consent selected rows?}
    R2[Reject with reason]
  end
  G1 --> S1 --> G2
  G3 --> S2
  S2 -- no --> SDENY[403; no batch]
  S2 -- yes --> S3 --> S4
  S4 -- yes --> S5 --> COMMIT[Commit per-row applicant, assignment, optional score]
  S4 -- no --> S6 --> R0
  R0 --> R1
  R1 -- no --> R2 --> S14
  R1 -- yes --> S7 --> S8
  S8 -- no --> S14
  S8 -- yes --> S9 --> G4 --> G5 --> S10 --> S11
  S11 -- yes --> S12 --> G6
  S11 -- no --> S13 --> G5
  COMMIT --> G6
```

Diagram is source-derived, unexercised here. The “cycle delegation” route avoids Registrar consent only when the active cycle flag and Guidance scoring-import capability pass. No revocation edge is shown because none was found.

### Multi-session import and Registrar consent

```mermaid
flowchart TD
  subgraph Guidance[Guidance staff]
    G0([Entry: choose multi-session workbook]) --> G1[Enable populated sheets and map each to cycle session]
    G2[After consent, resume all applicant_imported rows]
    G3([Exit: assignment/scores committed or row remains retryable])
  end
  subgraph Registrar[Registrar staff]
    R0[Review applicant fields only] --> R1{Consent selected valid rows?}
    R2[Reject batch with reason]
  end
  subgraph System[Import system and domain Actions]
    S0{Sheet map valid, target session same cycle and not cancelled?}
    S1[Stage each row with session ID and validation state]
    S2{Scores present?}
    S3[Mark row invalid; no domain write]
    S4[Set pending_approval]
    S5{Selected rows eligible and target context current?}
    S6[Create admission only; mark applicant_imported]
    S7{Guidance scheduling capability and, if scores, score-import capability?}
    S8[Assign mapped session or create completed-session direct context via ordinary Action]
    S9{Scores present?}
    S10[Record scores via ordinary Action; mark row imported]
    S11[Roll back row writes; keep applicant_imported with error for retry]
    S12([Exit: rejected batch])
    SCORE_TARGET{Target session completed with grading context?}
    CONSENTED{Any applicant rows consented?}
    CONSENT_FAILED([Exit: failed consent])
    APPROVAL_ERROR[Validation or conflict; no approval write]
    SCORE_CONTEXT{Current grading context and scores valid?}
    ASSIGN_ONLY[Mark assignment-only row imported]
  end
  G1 --> S0
  S0 -- no --> INVALID[Validation error; correct mapping]
  INVALID --> G1
  S0 -- yes --> S2
  S2 -- no --> S1 --> S4
  S2 -- yes --> SCORE_TARGET
  SCORE_TARGET -- no --> S3 --> S4
  SCORE_TARGET -- yes --> S1
  S4 --> R0
  R1 -- no --> R2 --> S12
  R1 -- yes --> S5
  S5 -- no --> APPROVAL_ERROR
  S5 -- yes --> S6 --> CONSENTED
  CONSENTED -- no --> CONSENT_FAILED
  CONSENTED -- yes --> G2 --> S7
  S7 -- no --> DENY[403; no Guidance mutation]
  S7 -- yes --> S8 --> S9
  S9 -- no --> ASSIGN_ONLY --> G3
  S9 -- yes --> SCORE_CONTEXT
  SCORE_CONTEXT -- no --> S11 --> G2
  SCORE_CONTEXT -- yes --> S10 --> G3
```

The source distinguishes assignment-only rows from score-bearing rows. Assignment-only rows may target a non-cancelled same-cycle session; score-bearing rows require a completed target with grading context. Guidance continuation commits imported row state without a score write when scores are absent. Tests contain mapped completed-session score assertions and invalid score-row handling for non-completed targets; this audit did not run them or exercise the partial-failure retry edge.

## 7. Manual disposition

**Explain with caveat.** The hub and staged-review journey, current capability split, durable row outcomes, interoffice applicant-consent boundary, and ordinary Action handoffs are source-backed and several are covered by focused tests. Do not describe the full import subsystem as exhaustively safe or fully recoverable: direct partial commits mark failed rows in completed batches with no retry operation, interoffice consent has no revocation, failure recovery/concurrency is not proven, and destination Action scope plus file-loader defenses remain incompletely reviewed. Existing focused test totals in handoff are historical reports, not test results from this audit. No live runtime evidence was recorded.
