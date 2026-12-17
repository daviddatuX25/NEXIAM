## Context

The sampled authority audit in `../xiam-assistant-architecture-reset/HANDOFF.md` found admission, exam publication, setup, release, import and print boundaries with partial or competing rule owners. `ACTION-CORE-RECOVERY-PLAN.md` preserves the detailed risk inventory and ordered gates. Existing GF-21 contracts and the Xiam architecture spine already establish the single domain use-case core; this change makes domain ownership executable as a **planning and verification gate**, without taking ownership of Xiam's gateway or rewriting every domain at once.

## Goals / Non-Goals

**Goals:**
- Inventory significant production state transitions and fact reads from actual routes, jobs and legacy-to-target traces, including operations with no assistant exposure.
- Identify exactly one canonical rule owner and the caller, scope, lock, audit and retry contracts per use case; sequence independently deliverable domain repairs with evidence.
- Establish dependency evidence for the Xiam exam pilot and each later tool candidate without making the domain plan a provider catalog.

**Non-Goals:**
- No AI connector, gateway, skill, proposal-claim, projection, privacy, or UI implementation here.
- No blanket authorization for business-behavior edits across domains; domain changes require matching legacy disposition, FR/BR/story/page-state authority and their own scoped OpenSpec.
- No universal dispatcher, automatic tool publication, AI-only domain permission, or mass conversion of existing working Actions.

## Decisions

1. **Domain authority is the ordinary Action/Query; the ledger is evidence, not a runtime registry.** Inventory routes/jobs and their targets rather than counting classes. A row names its owner, callers, source trace, GF-21 key and target resolver, input/preflight, transaction/lock, audit/outbox, execution identity, failure/retry behavior, human page state, fixture and tests. For system jobs, name the originating actor or explicit system mandate. This catches rules living in controllers/presenters while avoiding an extra abstraction.
2. **Human and job ingress remain distinct.** FormRequests, policies and `CapabilityAuthorizer` reject early; final target scope and mutable predicates live in the Action. Queries own reads. A non-mutating domain preflight may share the Action's predicate; the Action rechecks under lock. No HTTP session or model/provider argument becomes domain authority.
3. **Repair in scoped vertical cuts.** First inventory/architecture guardrails, then public intake scope/consent, exam publication material policy, and separate setup, release, import/print and knowledge lifecycle cuts. The existing feature OpenSpecs remain binding where applicable. Do not modify domain behavior from this cross-domain inventory change alone.
4. **Xiam has an independent gate.** The ledger may mark a use case `internal_only`, `human_only`, `held`, or `candidate`; `published` is recorded only after the Xiam change proves schema, confirmation, idempotent execution receipt, purpose/privacy projection, consent and browser evidence. Xiam owns its ProposalService/worker containment and Cut 8; a domain repair does not check off those tasks.
5. **Pilot dependency is conjunctive, not global.** Exam Cut 7 needs a scoped exam Action predicate and the Xiam execution safety gate. Other unrelated domain operations need their own authority proof before *their* tool publication; every domain need not be fixed before a safe isolated Xiam slice proceeds.
6. **Unified Read Architecture: Single Query Authority with Dual Projections.**
   - Controllers and AI capability handlers must never write ad-hoc Eloquent queries or independent projection classes for authoritative business reads.
   - For every operational read use case (listing sessions, scoring rosters, release candidates, consultation planning, and AI grounding), exactly one Domain Query class exists (e.g. `ExamSessionListQuery`).
   - The Domain Query produces a typed result containing authoritative SQL aggregations (`summary`: `total_count`, `assigned_count`, `capacity_count`, `by_status`) computed in PostgreSQL.
   - All AI aggregate consumers (such as `ExamSessionAssistantTurnService`) must read `result['summary']['total_count']` rather than `count(result['sessions'])`.
   - The Query provides two explicit projection methods:
     - `forInertia()`: Full rich payload for web UI (pagination, action flags, human labels, preflight status warnings).
     - `forXiamSafe()`: Minimized, privacy-scrubbed DTO for LLM tool results (authoritative SQL numbers + capped 5-item sample; zero applicant PII).
   - This completely eliminates client-side and LLM-side arithmetic hallucinations (such as the `status: 'active'` bug) and drops token consumption by ~80%.

7. **Pure Read-Only Guarantee and Stable Preflight Fingerprints.**
   - Preflight evaluators (such as `ExamSessionPublishPreflight`) must be 100% pure and non-mutating on all GET/query paths.
   - Any synthetic default generation (such as `ensureUniformArrangementForRoom()`) is strictly computed in-memory during reads with zero database persistence.
   - To prevent proposal confirmation hash conflicts, `computeFingerprint()` must base its layout hash on deterministic room/capacity/dimension attributes rather than persistence-only auto-increment IDs. Persistence occurs exclusively within the locked `PublishExamSession` write Action.

8. **Multi-Tenant Root Fencing for All Queries (Direct and Relational).**
   - Every Domain Query must accept and require the authenticated actor's `institution_id` (or `ActorScope`) at its root.
   - Queries on models without a direct `institution_id` column must enforce tenant scoping through their authoritative relationship paths:
     - `ExamSession`: `whereHas('academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`
     - `GradingSession`: `whereHas('examSession.academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`
     - `ResultRelease`: `whereHas('admissionAttempt.academicCycle', fn ($q) => $q->where('institution_id', $institutionId))`
   - Any foreign cycle ID, session ID, or attempt ID passed in criteria must fail closed or return empty within tenant scope.

9. **Fail-Closed Executable Projector Enforcement in Assistant Tool Gateway.**
   - In `AssistantToolBridge` (under `xiam-assistant-architecture-reset`), `privacy_projection` is enforced via an executable projector registry.
   - Before serializing any tool response (including proposals) to external LLM providers, the bridge executes the registered capability projector over the data array.
   - If a capability lacks a registered projector or the projector fails, tool output is rejected fail-closed, guaranteeing that unmasked PII (birthdates, contact info, raw internal notes, unreleased grades) can never cross the network.

10. **Clean Cutover for Duplicate Query Projections.**
    - All existing consumers of `ExamSessionProjection` (`ExamSessionsListHandler`, `ExamSessionShowHandler`, and `ExamSessionPublishAuthorityTest`) must be migrated to `ExamSessionListQuery` and `ExamSessionDetailQuery` before `ExamSessionProjection.php` is deleted.
    - For result releases, the existing canonical `App\ResultSheet\Queries\ReleaseOverviewQuery` must be reused and hardened rather than creating a duplicate query class.
11. **Pragmatic CQRS Boundary: High-ROI Domain Lifecycle vs. Lightweight UI Reads.**
    - To prevent over-engineering and wasted dev time on low-value boilerplate, operations are evaluated against the 3-question test:
      1. *Does it drive a business lifecycle or state transition with domain invariants?*
      2. *Is it an active candidate for AI/Xiam tool exposure (read query or proposal confirmation)?*
      3. *Does it perform complex cross-table aggregations or sit on a strict PII disclosure boundary?*
    - **Universal Action Write Authority:** Every canonical persistent domain state mutation—including room updates (`UpdateRoom`), OMR canvas draft saves (`SaveOmrCanonicalStudioState`), and scoring configurations (`SaveAptitudeScoring`)—is strictly owned by a named Domain Action with locking, database transactions, GF-21 scope verification, and audit trails. Only client-local ephemeral state (mouse drag coordinates on the canvas before save) and non-production test fixtures are exempt.
    - **Read Queries for High-ROI Lifecycle Surfaces:** Operational surfaces requiring filtering, reporting, or AI exposure (Examination, Admission, Grading, Release, Consultation) are served by authoritative Domain Queries computing exact SQL summaries (`total_count`, `assigned_count`, `capacity_count`, `by_status`).
    - **Lightweight Ephemeral Reads Reconciled:** Simple option dropdown lookups (e.g. active cycle list for a select box) do not require artificial Query wrapper classes; they must reuse existing tenant-scoped, field-bounded Eloquent scopes (e.g. `AcademicCycle::where('institution_id', $id)->where('is_active', true)->get(['id', 'name'])`).
    - **AI Candidate Read Protection:** In `CandidatePoolQuery`, internal planning callers (`CohortPlanner`, `CommitCohortDistribution`) retain the full typed candidate record for deterministic sorting and fingerprinting. However, AI scheduling tools consume exclusively an aggregate-only allowlist projection (`pool_count`, `available_capacity`); raw applicant rosters, names, and contact details are strictly withheld from AI tool payloads.
12. **Adoption backlog distinguishes registration from proof.** The seven-stage matrix and use-case ledger classify existing registered operations, pending validation, missing feature candidates, exploratory candidates, and permanent/hardware-only exclusions separately. Catalog registration is not evidence of end-to-end domain Action integration, human-route parity, safe projection, or live-model reliability. Every registered-but-unvalidated operation keeps its existing key; reconciliation must not fabricate replacement IDs. Detailed current proof gaps and individual stable tracking IDs live in `tasks.md` §8 and the linked matrix/ledger sections.
13. **Candidate investigation precedes feature authority.** A missing or unexplored use case remains pending/candidate only. Before exposure, its owner must be identified and its legacy disposition, FR/BR/story/page-state, GF-21 capability and resource scope, preflight plus locked final predicate/version, transaction/lock, audit/outbox/idempotency, safe projection, and scoped domain-owning OpenSpec must be established. Previously held bulk cohort operations, walk-in accommodation and proctor-duty assignment remain investigate-only. No roles, policies, dates, code symbols, or permissions are inferred.
14. **Adoption preserves modular locality and hard boundaries.** An approved use case adds its local DTO, evaluator, thin adapter, projector, registration and evaluations; generic orchestration/card and domain-rule duplication are not the feature seam. Deepen a shared seam first if necessary, through its owning OpenSpec. Preserve permanent exclusions (OMR interactive geometry/calibration; secret answer keys, stems and provider data; physical scanning/adjudication and human attestation; clinical notes; authentication/secrets/MFA/security/deployment) and hardware-only printer/device qualification. D-087 PH/TA quota authority with Registrar denied must be repaired/confirmed by the domain owner before AI quota adoption; no role ceiling or Registrar authority is invented.
## Risks / Trade-offs

- A route-only inventory misses scheduled or imported mutations; include job/system callers and reconcile against legacy behavior.
- A green architecture test can be gamed by moving DB calls without moving invariants; acceptance requires negative, stale, concurrency/retry and page parity proof.
- Changing the exam predicate without resolving booklet-less policy would codify an accident. Hold that domain cut until its contract/product owner decides.
- Xiam's current proposal claim/finalization crash window and `xiam_safe` identity projection cannot be declared fixed by this plan. Keep provider promotion blocked independently of the domain ledger.
