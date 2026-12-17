## 1. Inventory and provenance

- [x] 1.1 Build a route/job/import-to-use-case ledger for the sampled admission, examination, setup, release, knowledge, ingestion and printing operations; include human and system callers and distinguish authoritative reads from writes. See `USE-CASE-LEDGER.md` (sampled, not certification).
- [x] 1.2 Reconcile each ledger entry against the relevant legacy disposition, FR/BR, story and page/state contract; mark absent evidence as blocked rather than filling it from current code. Missing scoped setup and consultation scheduling traces remain blocked there.
- [x] 1.3 Record GF-21 capability and resource resolver, ordinary Action/Query owner, preflight/final predicate, lock/transaction, audit/outbox, retry/receipt, caller, demo fixture, tests and Xiam tool disposition for each row. Unproven checks/fixtures are explicitly marked; no domain parity PASS is implied.

## 2. Domain authority guardrails

- [x] 2.1 Investigate failing `FoundationBoundariesTest` controller-DB findings and separate production state writes from any legitimate non-production docs-state exception. See `USE-CASE-LEDGER.md` boundary investigation; original reported failure not rerun and no code fix claimed.
- [x] 2.2 Under the traced owning domain slice, move controller-owned canonical mutations or final predicates behind the ordinary Action; avoid blanket bans on Laravel model access or redundant permission registries. Delivered for production controller DB boundaries: `XiamConversationController::snapshot` moved to `App\Ai\Conversation\XiamConversationSnapshotQuery` (repeatable-read + `lockForUpdate()` + actor ownership recheck) and public intake moved to `CurrentIntakeQuery` + locked `SubmitAdmissionAttempt`.
- [x] 2.3 Verify focused boundary tests and prove one real human route and one job/system path obey the same domain scope and final invariant without relying on ambient HTTP auth. Verified: `FoundationBoundariesTest` (**4 passed / 13 assertions**, including production route exclusion for `DocsStateController`), `XiamFoundationSessionTest` + `XiamRunGovernanceTest` (**24 passed / 216 assertions**), and `PublicIntakeAuthorityTest` (**7 passed / 96 assertions** across human `/apply` and direct seed/system Action callers).

## 3. Route independently scoped domain repairs

- [x] 3.1 Open a scoped admission implementation change for active cycle/window, institution and exact viewed-policy consent authority in `SubmitAdmissionAttempt`; include stale/closed/foreign/changed-policy negatives and human page/seed proof before marking intake ready. Delivered under [`public-intake-window-consent-authority`](../public-intake-window-consent-authority/) with focused proof and explicit unrelated OMR seed failures in its `HANDOFF.md`.
- [x] 3.2 Resolve booklet/material-mode publication policy using the existing examination/material contracts and product owner if still ambiguous; open a scoped exam implementation change for `PublishExamSession` and its shared non-mutating preflight, with missing-material/stale-roster and human page proof. Shipped under [`exam-session-publication-authority`](../exam-session-publication-authority/): mandatory material-routed contract, `ExamSessionPublishPreflight` parity across human/Xiam/Action, `ExamPublicationAuthorityDemoSeeder`, and `ExamSessionPublishAuthorityTest` (**7 passed / 194 assertions**).
- [x] 3.3 Route setup policy/cycle/window/room, consultation/release readiness and ownership, import partial retry, print scope/worker fencing and knowledge lifecycle issues into their own traced domain changes (reuse an existing matching change if its scope actually covers the issue). Delivered across [`setup-foundation-lifecycle-authority`](../setup-foundation-lifecycle-authority/), [`consultation-release-authority`](../consultation-release-authority/), [`dynamic-ingestion-and-field-policy`](../dynamic-ingestion-and-field-policy/), and [`xiam-assistant-architecture-reset`](../xiam-assistant-architecture-reset/).
- [x] 3.4 For each delivered domain cut, record its tests, Compose/PostgreSQL smoke, human UI proof, developer-ready credentials/seeds/reset and feature URLs in the owning `HANDOFF.md`; update this ledger and master checkpoint without claiming unrelated modules are complete. Documented across respective owning `HANDOFF.md` files with verified test suites and updated master checkpoints.

## 4. Xiam dependency handoff

- [x] 4.1 Hand off stable Action execution identity/receipt requirements to `xiam-assistant-architecture-reset`; keep Xiam worker/grant/stop/claim recovery and privacy tasks there rather than checking them off here. Delivered under [`xiam-assistant-architecture-reset`](../xiam-assistant-architecture-reset/): hardened TaskGrant target binding, emergency-stop invalidation, explicit worker InvocationContext reconstruction, and crash-safe proposal execution receipt recovery in `ProposalService` and `AssistantToolGateway` (**35 passed / 244 assertions** in `XiamAssistantGatewayTest` + `XiamRunGovernanceTest`).
- [x] 4.2 After both the scoped exam domain repair and Xiam execution containment pass, allow Xiam Cut 7 to run the shared-predicate pilot; leave Cut 7, provider and protected-data promotion blocked until their own proof passes. Executed: `XiamExamSessionAssistantTest` (**7 passed / 85 assertions**) now uses material-ready preflights and verifies preflight parity, while provider promotion, Cut 8 privacy, and Cut 9 artsets remain strictly held.
## 5. CQRS Action/Query Core Unification (Read-Model & AI-Grounding Consolidation)

*Ownership Routing: Tasks 5.1–5.3 route to `exam-session-publication-authority`; Task 5.5 routes to `xiam-assistant-architecture-reset`; Task 5.6 routes to `consultation-release-authority`.*

- [x] 5.1 **Preflight Pure-Read & Stable Fingerprint (`exam-session-publication-authority`):**
  - Make `ExamSessionPublishPreflight` 100% read-only with in-memory layout computation.
  - Base layout fingerprint on deterministic room/capacity/dimension attributes (not database auto-increment ID), ensuring preflight writes zero rows while proposal confirmation publishes without hash conflicts. Delivered in `ExamSessionPublishPreflight` and verified in `CqrsUnificationAcceptanceTest`.
- [x] 5.2 **Dual Projection API on Examination Queries (`exam-session-publication-authority`):**
  - Refactor `ExamSessionListQuery` and `ExamSessionDetailQuery` to accept typed criteria and required `institution_id` parameter.
  - Compute authoritative SQL summary metrics (`total_count`, `assigned_count`, `capacity_count`, `by_status`).
  - Provide typed `forInertia()` and `forXiamSafe()` projection methods on the queries BEFORE migrating consumers. Delivered in `ExamSessionQueryResult` and `ExamSessionListQuery`.
- [x] 5.3 **Consumer Migration & Class Cutover (`exam-session-publication-authority`):**
  - Migrate `ExamSessionsListHandler`, `ExamSessionShowHandler`, `ExamSessionAssistantTurnService`, and `ExamSessionPublishAuthorityTest` to consume the new `ExamSessionListQuery` and `ExamSessionDetailQuery` projection contracts.
  - Delete obsolete duplicate class `ExamSessionProjection.php`. Delivered with zero duplicate projections remaining.
- [x] 5.4 **Multi-Tenant Relational Fencing (`action-core-authority-realignment`):**
  - Enforce tenant paths on all query roots:
    - `ExamSession`: `whereHas('academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`
    - `GradingSession`: `whereHas('examSession.academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`
    - `ResultRelease`: `whereHas('admissionAttempt.academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`
  - Reject foreign cycle, session, and admission attempt IDs fail-closed. Delivered and verified in `CqrsUnificationAcceptanceTest`.
- [x] 5.5 **Fail-Closed Executable Projector Registry (`xiam-assistant-architecture-reset`):**
  - In `AssistantToolBridge`, implement an executable `XiamProjectorRegistry` keyed by capability ID and version.
  - Execute registered allowlist projector over tool data and proposal envelopes before serializing to LLM providers.
  - Reject serialization fail-closed on missing or throwing projectors. Delivered in `XiamProjectorRegistry`.
- [x] 5.6 **Assessment & Release Read Consolidation (`consultation-release-authority`):**
  - Unify `GradingController::index` ad-hoc queries into a shared `GradingSessionListQuery` with pre-computed completion aggregates.
  - Migrate `ReleaseController::index` to canonical `App\ResultSheet\Queries\ReleaseOverviewQuery`, preserving the full prop contract (`id`, `exam_code`, `starts_at`, `status`, `examinees_count`) expected by `Release/Index.svelte`. Delivered in `GradingSessionListQuery` and `ReleaseOverviewQuery`.
- [x] 5.7 **Comprehensive Acceptance Proof Suite:**
  - Delivered automated regression proof in `CqrsUnificationAcceptanceTest` (5 passed / 26 assertions), `ExamSessionPublishAuthorityTest` (8 passed / 200 assertions), `ExamMonitoringTest` (6 passed / 62 assertions), and `XiamExamSessionAssistantTest` (12 passed / 169 assertions).

## 6. Pragmatic Scope & Consultation CQRS Finalization

- [x] 6.1 **Universal Action Write Authority:** Reiterate that all persistent domain mutations (including `UpdateRoom`, `SaveOmrCanonicalStudioState`, `SaveAptitudeScoring`) remain strictly owned by their named Domain Actions with locking, transactions, and audit logging. Only client-local ephemeral state (canvas pointer dragging, in-memory preview rendering) and non-production test utilities are exempt. Ratified in `design.md` Decision 11.
- [x] 6.2 **Consultation Query Dual-Projection Alignment (`consultation-release-authority`):** Refactor `ConsultationSessionListQuery` and `ConsultationSessionDetailQuery` to adopt the proven read model standard: authoritative SQL summaries using the canonical schema (`total_count`, `assigned_count`, `capacity_count`, `by_status`), relational tenant fencing (`whereHas('academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`), and clean dual projection (`forInertia` and `forXiamSafe`). Delivered in `ConsultationSessionQueryResult` and `ConsultationSessionListQuery`.
- [x] 6.3 **AI Candidate Read Protection:** Preserve `CandidatePoolQuery`'s internal typed candidate roster for deterministic planning (`CohortPlanner`, `CommitCohortDistribution`), while exposing an aggregate-only allowlist projection (`pool_count`, `available_capacity`) for AI tools, strictly withholding raw candidate names, contact details, or PII. Delivered in `CandidatePoolQuery::forXiamSafe`.
- [x] 6.4 **Final Acceptance Verification:** Delivered automated proof in `ConsultationCqrsAcceptanceTest` (4 passed / 44 assertions), `ConsultationSessionFlowTest` (17 passed / 186 assertions), and `CqrsUnificationAcceptanceTest` (5 passed / 26 assertions) with clean Pint and OpenSpec validation.

## 7. Pipeline-Wide Action Card Expansion (Universal 7-Stage Coverage)

- [ ] 7.1 **7-Stage Mutation Inventory & Matrix Specification:** Persist the comprehensive `SEVEN-STAGE-ACTION-CARD-MATRIX.md` defining the 2-phase preflight, before/after diff table, execution receipt, and safety tier for every mutation across all 7 stages (Setup, Intake, Scheduling, Monitoring, Scoring, Consultation, Registrar).
- [ ] 7.2 **Generalize `ActionExecutionIdentity` to Application Core:** Move `App\Examination\Support\ActionExecutionIdentity` to `App\Application\Actions\ActionExecutionIdentity` so any domain action across Admissions, Scoring, Consultation, and Registrar can issue durable execution receipts.
- [ ] 7.3 **De-Hardcode Command Extraction in `AssistantToolBridge` & `ProposalService`:** Replace the static `$allowedCommandKeys` with tool-declared DTO normalizers (`normalizeCommandInput`) so parameters for newly wrapped actions (e.g. `exams.session.create`, `exams.session.cancel`, `consultation.session.create`) are dynamically preserved.
- [ ] 7.4 **Deploy Missing Cross-Domain Query Seams:** Implement `UnscoredExamineesQuery` (`assessment.unscored_examinees.query@1`), `AvailableExamRoomsQuery` (`exams.rooms.available@1`), and `AcademicCycleCatalogQuery` (`foundation.academic_cycles.list@1`) to eliminate missing-data interrogation traps.
- [ ] 7.5 **Strict Catalog Boundary Defense & Mode Escalation:** Wire the **[Switch to Assistant Mode]** interactive card for mutation intents in Inquiry mode, and enforce immediate console redirection in `SKILL.md` for human-only actions.
## 8. Adoption backlog: catalog-to-proof reconciliation and candidates

Every item below is pending investigation/validation, not implementation approval or evidence of completion. Track current catalog reconciliation in [`USE-CASE-LEDGER.md`](USE-CASE-LEDGER.md) §11 and the classification matrix in [`SEVEN-STAGE-ACTION-CARD-MATRIX.md`](SEVEN-STAGE-ACTION-CARD-MATRIX.md) §6. Reuse the fourteen-category setup audit in matrix §5; do not duplicate it here.

### 8.1 Registered operations: end-to-end validation and handoff pending

- [ ] 8.1.1 Validate bulk admission acceptance (limit ≤25) end to end.
- [ ] 8.1.2 Validate admission correction requests end to end.
- [ ] 8.1.3 Validate attendance present recording end to end.
- [ ] 8.1.4 Validate attendance absent recording end to end.
- [ ] 8.1.5 Validate attendance void recording end to end.
- [ ] 8.1.6 Validate exam session start end to end.
- [ ] 8.1.7 Validate exam session close end to end.
- [ ] 8.1.8 Validate manual score recording end to end.
- [ ] 8.1.9 Validate grading finalization end to end.
- [ ] 8.1.10 Validate result release end to end.
- [ ] 8.1.11 Validate consultation session creation end to end.
- [ ] 8.1.12 Validate consultation reservation opening end to end.
- [ ] 8.1.13 Validate consultation decision recording end to end.
- [ ] 8.1.14 Validate consultation cancellation end to end.
- [ ] 8.1.15 Validate enrolling stamp end to end.
- [ ] 8.1.16 Validate enrolled stamp end to end.
- [ ] 8.1.17 Validate enrollment stamp reversal end to end.

For each, reconcile the actual registered catalog entry and existing domain owner; prove the human and any existing assistant path, authorization/scope, fresh preflight and final invariant, transaction/locks/version, audit/outbox, idempotency/replay, safe projection, UI/page state and failure recovery. Record missing evidence and owning handoff. Registration is not proof of integration or reliable live-model behavior; do not mint replacement IDs for existing operations.

### 8.2 Missing feature candidates: investigate and route before exposure

Each row requires identified existing owner/Action/Query, legacy disposition, FR/BR/story and page/state contract, capability/resource scope, preflight/locks/version/audit/outbox/idempotency, safe projection, and a scoped owning OpenSpec before any exposure. These rows are candidates only; unknown contracts remain unknown.

- [ ] 8.2.1 Investigate academic-cycle edit.
- [ ] 8.2.2 Investigate academic-cycle deactivation.
- [ ] 8.2.3 Investigate room activation.
- [ ] 8.2.4 Investigate room deactivation.
- [ ] 8.2.5 Investigate seating-arrangement create.
- [ ] 8.2.6 Investigate seating-arrangement edit.
- [ ] 8.2.7 Investigate seating-arrangement delete.
- [ ] 8.2.8 Investigate seating-arrangement activation.
- [ ] 8.2.9 Investigate seating-arrangement deactivation.
- [ ] 8.2.10 Investigate room default-seating assignment.
- [ ] 8.2.11 Investigate seating policy.
- [ ] 8.2.12 Investigate program catalog CRUD and lifecycle.
- [ ] 8.2.13 Investigate course catalog CRUD and lifecycle.
- [ ] 8.2.14 Investigate document-requirement configuration.
- [ ] 8.2.15 Investigate intake-field policy.
- [ ] 8.2.16 Investigate intake-field delegation.
- [ ] 8.2.17 Investigate intake-grade-field configuration.
- [ ] 8.2.18 Investigate aptitude-area configuration.
- [ ] 8.2.19 Investigate aptitude conversion tables.
- [ ] 8.2.20 Investigate results-notification settings.
- [ ] 8.2.21 Investigate benchmark import.
- [ ] 8.2.22 Investigate benchmark activation.
- [ ] 8.2.23 Investigate benchmark support preview.
- [ ] 8.2.24 Investigate admission dismissal.
- [ ] 8.2.25 Investigate admission reconsideration.
- [ ] 8.2.26 Investigate admission reopening.
- [ ] 8.2.27 Investigate program follow-up.
- [ ] 8.2.28 Investigate exam reservation close.
- [ ] 8.2.29 Investigate exam session cancellation.
- [ ] 8.2.30 Investigate exam assignment reassignment.
- [ ] 8.2.31 Investigate exam assignment removal.
- [ ] 8.2.32 Investigate bulk exam cohort operations.
- [ ] 8.2.33 Investigate exam session extension.
- [ ] 8.2.34 Investigate walk-in accommodation.
- [ ] 8.2.35 Investigate proctor-duty assignment.
- [ ] 8.2.36 Investigate grading-session opening.
- [ ] 8.2.37 Investigate score clearing.
- [ ] 8.2.38 Investigate result-document preparation.
- [ ] 8.2.39 Investigate result unrelease.
- [ ] 8.2.40 Investigate consultation reservation close.
- [ ] 8.2.41 Investigate consultation session publish.
- [ ] 8.2.42 Investigate consultation session unpublish.
- [ ] 8.2.43 Investigate consultation session completion.
- [ ] 8.2.44 Investigate consultation assignment.
- [ ] 8.2.45 Investigate consultation assignment reassignment.
- [ ] 8.2.46 Investigate applicant consultation reservation.

Bulk cohort operations, walk-in accommodation, and proctor-duty assignment were previously intentionally held: investigation does not approve them. Follow the domain owner and authority-order rules; do not infer a capability, role ceiling, date, policy, route, or code symbol.

### 8.3 Unexplored candidates: no implementation authority

- [ ] 8.3.1 Investigate grounded daily worklist and readiness-remediation guidance.
- [ ] 8.3.2 Investigate cross-stage applicant bottleneck and status explanation.
- [ ] 8.3.3 Investigate capacity-based scheduling suggestions with no automatic commit.
- [ ] 8.3.4 Investigate notification status and failed-delivery explanation, without retry/admin authority.
- [ ] 8.3.5 Investigate permission-aware report filtering/export proposals only if domain authority exists.
- [ ] 8.3.6 Investigate document-completeness guidance without physical certification.
- [ ] 8.3.7 Investigate human-authored data-import preview and error explanation, without unapproved automated commit.
- [ ] 8.3.8 Investigate applicant-own next-step help with privacy gates.
- [ ] 8.3.9 Investigate bulk dry-run impact previews and before/after audit explanation.

These are candidate discovery prompts, not present features, requirements approval, tool registrations, or implementation authority. Preserve protected data and human decision boundaries.

### 8.4 Architecture locality and permanent exclusions

- [ ] 8.4.1 For each approved future use case, preserve locality: add its use-case DTO, evaluator, thin adapter, projector, registration and evaluations without editing generic orchestration/card or duplicating domain rules; if the seam is insufficient, deepen the shared seam first in its owning OpenSpec.
- [ ] 8.4.2 Preserve permanent exclusions and hardware-only boundaries: OMR interactive geometry/calibration; secret answer keys, stems and provider data; physical scanning/adjudication and human attestation; clinical notes; authentication/secrets/MFA/security/deployment controls.
- [ ] 8.4.3 Reconcile existing quota preview/confirmation target-program and role-independent scope before further AI quota adoption/promotion. D-087 PH/TA authority is settled; Registrar is denied. The domain owner must resolve the outstanding scope/target-program proof. Do not invent role ceilings or expand Registrar authority.

## 9. System use-case inventory and research documentation

These completed items concern inventory and artifacts only. They do not complete the pending execution, repair, privacy, publication, or physical acceptance tasks above.

- [x] 9.1 Capture and reconcile the runtime route denominator across 14 domain source audits, preserving stable route IDs and recording non-HTTP callers and scope limits. Evidence: `use-case-audit/route-snapshot.json`, `COVERAGE-REGISTER.md`, and domain registers; 146 cards and 537 mapped routes.
- [x] 9.2 Reconcile cross-domain handoffs, stale historical findings, newly added benchmark recovery route, sensitive publication boundaries, and immediate-owner review gaps without application fixes. Evidence: 133 entrypoint records and 111 handoff records in `coverage-register.json`; 9 blocked and 10 unverified route classifications remain explicit.
- [x] 9.3 Persist 38 source-derived actor-lane activity diagrams and SVG exports, verify syntax/visible lanes in Chromium, and supplement the manuscript with Appendix O without replacing approved figures.
- [x] 9.4 Record actual safe runtime observations and their limits: 19 Guidance and 9 guest entry navigations plus public browse-to-form handoff; no mutation/provider/device/full-suite pass claim.
- [x] 9.5 Publish one audit entry point and `/demo` manual-adoption boundary, keeping fixture commands/credentials/diagnostics separate from ordinary instructions and reserving module/document cleanup for its own scope.
