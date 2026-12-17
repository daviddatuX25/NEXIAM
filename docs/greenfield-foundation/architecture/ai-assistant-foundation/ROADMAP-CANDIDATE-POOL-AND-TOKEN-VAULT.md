# Implementation Roadmap & Tracer-Bullet Execution Plan: AI Candidate Scheduling, PII Token Vault & Control Plane

**Oversight Authority:** Reviewer Agent Audit & Architectural Dossier  
**Status:** Approved by Reviewer (Overall Correctness: Correct, Confidence: 94%)  
**Primary References:** `ADR-CQRS-QUERY-PROJECTIONS-AS-TOOLS.md`, `UNIVERSAL-AI-READINESS-BLUEPRINT.md`, `STRATEGIC-AI-CONTROLS-AND-QUOTAS.md`

---

## Executive Summary & Phase Ordering

To permanently eliminate ad-hoc AI handlers, prevent context overflow bugs, and ensure robust PII protection, the implementation is partitioned into three sequential, tracer-bullet phases:

```
┌────────────────────────────────────────────────────────────────────────┐
│ Phase 1: Candidate Pool AI Projection & Batch Scheduling               │
│ • CandidatePoolQuery::forCandidateListSafe() directly on Query         │
│ • Batch candidate support on exams.session.assign@1                    │
│ • Staff scheduling proposal card with multi-candidate assignment      │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ Phase 2: Ephemeral Bidirectional PII Token Vault                       │
│ • Inbound Tokenizer: [CANDIDATE_1] replaces real names before provider │
│ • Outbound Re-hydration: Real names restored only for UI presentation   │
│ • Vault scoped to actor, conversation, and context_epoch               │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ Phase 3: AI Control Plane, Context Visibility & Tiered Quotas          │
│ • UI Context Window Capacity Gauge (Tokens: 4.2k / 32k)                │
│ • Auto-compaction via Laravel AI HasMiddleware (PendingStep)           │
│ • 3-Tiered Quotas (Admin exempt, Staff 200/day, Applicant ring-fenced) │
│ • Staff-Powered Quota Extension Proposal Cards                         │
└────────────────────────────────────────────────────────────────────────┘
```

---

## Phase 1: Candidate Pool AI Projection & Batch Scheduling (The Immediate Tracer Bullet)

### 1.1 Goal
Unblock the exact conversation scenario where staff ask to schedule candidates into an exam session:
- Xiam reads available candidates directly from `CandidatePoolQuery`.
- Staff requests: *"Schedule 5 people into October 9 session 9-11 AM"*.
- Xiam drafts an exact `XiamProposal` card listing the 5 candidates.
- Staff clicks **Confirm** $\rightarrow$ `AssignApplicantToExamSession` executes idempotently with receipts.

### 1.2 Target Files & Exact Changes
1. **Domain Query (`system/app/Scheduling/CandidatePoolQuery.php`):**
   - Implements `ContextualReadToolHandler` directly (ADR compliance: NO ad-hoc wrapper class).
   - Adds `forCandidateListSafe(int $academicCycleId, int $institutionId, int $limit = 20): array`.
   - Returns full-set SQL totals (`pool_count`, `available_capacity`) plus a bounded list of candidate references (`candidate_ref: 'APP-2026-00042'`, `preferred_program_code`, `strand`).
   - Statically excludes all private PII (names, emails, phones, birthdates).
2. **Capability Registration (`system/app/Application/Capabilities/CapabilityDefinitions.php`):**
   - Registers `scheduling.candidate_pool.list@1` as a Read capability gated by `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE`.
   - Points handler class directly to `CandidatePoolQuery::class`.
3. **Projector Allowlist (`system/app/Ai/Adapters/LaravelAi/XiamProjectorRegistry.php`):**
   - Adds schema for `scheduling.candidate_pool.list@1`:
     ```php
     'scheduling.candidate_pool.list@1' => [
         'summary' => ['pool_count', 'available_capacity', 'returned_count', 'as_of'],
         'candidates' => ['candidate_ref', 'preferred_program_code', 'strand'],
     ],
     ```
4. **Action Batch Support (`system/app/Application/Capabilities/Handlers/Exams/ExamSessionAssignHandler.php` & `CapabilityDefinitions.php`):**
   - Updates input schema of `exams.session.assign@1` to accept either a single `admission_attempt_id` (or `candidate_ref`) or an array `admission_attempt_ids: list<int>` (up to session capacity).
   - In propose mode, preflights all candidates against session capacity and active assignments.
   - Generates a single exact proposal card with summary: `['session_id' => 23, 'candidate_refs' => [...], 'count' => 5]`.
5. **Instruction Skills (`system/app/Ai/Skills/Catalog/exam-scheduling/SKILL.md`):**
   - Informs Xiam of the available candidate pool query. When asked to schedule candidates, Xiam invokes `scheduling.candidate_pool.list@1` to see candidate references before drafting the assignment proposal card.

### 1.3 Test Specifications
- **`tests/Feature/Scheduling/CandidatePoolSafeQueryTest.php`:**
  - Verifies full SQL count over all accepted attempts without active assignments.
  - Verifies sample limit capping (e.g. 20) and absolute omission of names, emails, LRNs.
- **`tests/Feature/Ai/XiamBatchExamSchedulingTest.php`:**
  - Full end-to-end conversation: Model queries candidate pool $\rightarrow$ model calls `exams.session.assign@1` with 5 candidate references $\rightarrow$ server creates `XiamProposal` $\rightarrow$ user confirms $\rightarrow$ 5 active `ExamAssignment` records created with receipts.

---

## Phase 2: Ephemeral Bidirectional PII Token Vault

### 2.1 Goal
Allow staff and applicants to converse naturally with real names in user chat bubbles without ever leaking real names, emails, or LRNs into external LLM prompts or provider logs.

### 2.2 Architecture & Flow
```
User Bubble (Browser):  "Can we assign Juan Dela Cruz to Room 101?"
                               │
                               ▼
TurnSubmitter / Vault:   Replaces 'Juan Dela Cruz' with '[CANDIDATE_1]'
                         Saves: Vault[actor_id, conversation_id, context_epoch]['[CANDIDATE_1]'] = 'Juan Dela Cruz'
                               │
                               ▼
External Provider:       Sees ONLY: "Can we assign [CANDIDATE_1] to Room 101?"
                               │
                               ▼
Assistant Output:        "I have prepared an assignment proposal for [CANDIDATE_1]."
                               │
                               ▼
OutputFirewall / Stream: Replaces '[CANDIDATE_1]' with 'Juan Dela Cruz' ONLY for authenticated UI
UI Bubble (Browser):     "I have prepared an assignment proposal for Juan Dela Cruz."
```

### 2.3 Target Files & Changes
1. **Token Vault Engine (`system/app/Ai/Privacy/PiiTokenVault.php`):**
   - Scoped storage in Redis/Cache tagged by `(actor_id, conversation_id, context_epoch)`.
   - Methods: `tokenize(string $text, array $entities): string`, `detokenize(string $text): string`.
   - Lifetime: TTL matches conversation session / context epoch; strictly wiped on epoch turnover.
2. **Turn Submitter Integration (`system/app/Ai/Conversation/TurnSubmitter.php`):**
   - Resolves known candidate/applicant names in the institution $\rightarrow$ tokenizes to surrogates before storing in `xiam_turns`.
3. **Stream & Snapshot De-tokenizer (`system/app/Ai/Streaming/VercelUiMessageStreamProjector.php`):**
   - Outbound stream projector replaces surrogates with original names on the fly before SSE framing.
   - Provider history maintains surrogates so provider context stays 100% PII-free.

---

## Phase 3: AI Control Plane, Context Visibility & Tiered Quotas

### 3.1 Goal
Prevent unexpected `"That run did not complete"` crashes due to context window creep, provide visual headroom indicators in the UI dock, and ensure administrators and staff are never throttled during operations.

### 3.2 Target Files & Changes
1. **Context Window Gauge (`system/resources/js/Components/kit/Xiam/XiamDock.svelte` & `XiamAssistPanel.svelte`):**
   - Adds visual token capacity meter alongside the ask meter: `Tokens: 4.2k / 32k`.
   - Color cues: Normal (< 60%), Warning (60-85%), Compacting (> 85%).
2. **Automatic Context Compactor (`system/app/Ai/Middleware/CompactConversationHistory.php`):**
   - Implements Laravel AI `HasMiddleware` for `XiamAgent`.
   - When turns > 12 or tokens > 20k, compacts turns 1–8 into `<prior_turns_summary>` while keeping recent turns verbatim.
3. **Role-Tiered Quota Engine (`system/app/Ai/Policy/UsageBudgetService.php`):**
   - Administrator Exemption: Users with `REGISTRAR_SETUP_MANAGE` or `GUIDANCE_ASSESSMENT_CATALOG` are exempted (`unlimited: true`).
   - Staff Default: 200 asks/day.
   - Applicant Ring-Fence: 15 asks/day.
4. **Staff Extension Proposal Action (`system/app/Ai/Policy/Actions/GrantXiamUsageExtension.php`):**
   - Gated Action allowing authorized staff to grant +50 asks or 2 hours burst capacity to an actor, logged in `xiam_usage_reservations`.
