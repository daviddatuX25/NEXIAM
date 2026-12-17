# Master Blueprint: Universal AI Readiness Across All NEXIAM Domains

**Author:** NEXIAM System Architect  
**Status:** Approved Master Blueprint (Founder Lock Standard)  
**Date:** 2026-10-01  
**Cross-References:** `ADR-CQRS-QUERY-PROJECTIONS-AS-TOOLS.md`, `STRATEGIC-AI-CONTROLS-AND-QUOTAS.md`, `REVIEWER-AUDIT-DOSSIER.md`

---

## 1. System-Wide State Assessment Across the 4 Domain Clusters

We deployed parallel scout subagents to audit every CQRS query, Action, PII exposure, and execution receipt across the entire monolith:

| Domain Cluster | Existing CQRS Queries & `forXiamSafe()` Status | Existing Actions & Xiam Preflight Status | PII / Security Exposure & Fencing | Required Universal Seam / Tool Additions |
| :--- | :--- | :--- | :--- | :--- |
| **Admission & Ingestion** | `ListAdmissionAttemptsQuery` *(No safe projection; raw names/emails)*, `ShowAdmissionAttemptQuery` *(No safe projection)*, `IntakeCatalogQuery` | `SubmitAdmissionAttempt`, `AcceptAdmissionAttempt` *(No Xiam receipt)*, `ReconsiderAdmissionAttempt`, `DismissAdmissionAttempt` | High PII: LRNs, birthdates, addresses, grades, emails. Tenant fencing currently in controllers only. | • Add `forXiamSafe()` on `ListAdmissionAttemptsQuery` with Token Vault surrogates (`[APPLICANT_1]`).<br>• Add `admissions.attempt.accept@1` propose preflight with action receipt. |
| **Examination & Scheduling** | `ExamSessionListQuery` *(Safe summary)*, `ExamSessionDetailQuery` *(Safe session/roster)*, `CandidatePoolQuery` *(Aggregate-only count/capacity)* | `AssignApplicantToExamSession` *(Receipted single assign)*, `PublishExamSession` *(Receipted)*, `OpenExamSessionReservation` *(Receipted)*, `ReserveExamSlot` *(Receipted)* | Low PII in list/detail; bottleneck in candidate pool: Xiam has no surrogate candidate list tool, so model cannot pick candidates to schedule. | • Add `CandidatePoolQuery::forCandidateListSafe()` exposing surrogate pool (`[CANDIDATE_1]` $\rightarrow$ `APP-2026-00042`).<br>• Add `scheduling.candidate_pool.list@1` catalog tool.<br>• Add batch scheduling proposal support (`exams.session.batch_assign@1`). |
| **Assessment, OMR & Release** | `GradingSessionListQuery` *(Safe summary)*, `ReleaseOverviewQuery` *(Safe totals + sample)*, `OmrEvidenceQuery` *(Human review DTO only)* | `RecordScores`, `FinalizeGradingSession` *(Human-only)*, `RecordOmrItemReviewDecision` *(Receipted)*, `ReleaseResult` *(Human-only)*, `UnreleaseResult` *(Human-only)* | Critical Privacy: Raw/converted test scores encrypted at rest. Unreleased scores must remain staff-private; released scores follow online vs F2F mode gating. | • Keep `FinalizeGradingSession`, `ReleaseResult`, and `UnreleaseResult` strictly human-only.<br>• Add proposal card for OMR item review decisions (`assessment.omr.item_review.propose@1`). |
| **Setup, Result Templates & Consultation** | `ComputeSetupReadinessQuery` *(Grouped categories/checks)*, `ResultSheetTemplatesListQuery` *(Safe metadata)*, `ConsultationSessionListQuery`, `ConsultationSessionDetailQuery` | `ActivateResultSheetTemplate`, `SaveResultSheetTemplateDraft`, `CreateConsultationSession`, `AssignApplicantToConsultationSession`, `ReserveConsultationSlot` | Low PII in setup/templates; single-institution singleton pattern (`Institution::current()`) strictly preserved. Consultation slots require applicant ownership check. | • Register `consultation.sessions.list@1` and `consultation.session.show@1`.<br>• Add `consultation.slot.reserve@1` propose preflight with action receipt. |

---

## 2. The Universal AI Architecture: 4 Foundational Pillars

Instead of hand-crafting brittle one-off handlers for individual prompt phrasings, every domain adheres to these universal patterns:

### Pillar 1: CQRS Domain Query Safe Projections (`forXiamSafe()`)
1. **Self-Contained Projections:** Domain queries directly own their AI projection method (`forXiamSafe()`), stripping HTML bodies, builder JSON, and physical file paths.
2. **Authoritative SQL Totals:** Summaries (total counts, active counts, category readiness) are calculated in PostgreSQL across the entire un-limited tenant dataset before sampling rows for the model.
3. **Tenant & Capability Fencing:** Queries fence by `institution_id` and require GF-21 permissions.

### Pillar 2: Ephemeral Bidirectional Token Vault (PII Surrogate Protocol)
```
[User Input]: "Can we schedule Juan Dela Cruz and Maria Santos on Oct 9?"
                    │
                    ▼
[Inbound Tokenizer]: Vault registers:
  • Juan Dela Cruz ──> [CANDIDATE_1] (Attempt: APP-2026-00042)
  • Maria Santos   ──> [CANDIDATE_2] (Attempt: APP-2026-00057)
                    │
                    ▼
[LLM Provider Context]: Receives ONLY: "Can we schedule [CANDIDATE_1] and [CANDIDATE_2]?"
  • Zero real names, emails, or LRNs touch the external provider.
  • Model calls `exams.session.batch_assign@1` with [CANDIDATE_1], [CANDIDATE_2].
                    │
                    ▼
[Proposal Preflight Card]:
  • Server translates surrogates into exact DB attempt IDs.
  • UI renders human confirmation card: "Assign Juan Dela Cruz and Maria Santos to EX-PUB-READY".
```

### Pillar 3: Action Preflights & Exact Durable Proposals (`XiamProposal`)
1. **Zero Model Direct Writes:** The model can never execute database writes or dispatch mutations directly.
2. **Propose-Only Tools:** Consequential actions expose a propose tool that runs deterministic domain preflights (e.g. checking capacity, session status, attempt eligibility) and creates an immutable `XiamProposal`.
3. **Human Confirmation Gate:** The user reviews the exact proposal card in the UI and clicks **Confirm**. The confirmation endpoint claims the proposal, verifies context epoch and capabilities, and executes the ordinary domain Action with an idempotent receipt.

### Pillar 4: AI Control Plane & Tiered Quotas
1. **Transparent Context Window Meter:** The UI header renders an active context capacity gauge (e.g., `4.2k / 32k tokens`), warning users before limits are reached.
2. **Automatic Context Compaction (`PendingStep` Middleware):** Conversations rolling past 15 turns summarize early turns into `<conversation_summary>`, preventing sudden provider failures.
3. **Role-Tiered Quotas & Staff Extensions:**
   - **Administrators (Registrar Admin, Guidance Counselor):** Excluded from daily throttling (`unlimited: true`) to ensure operational continuity.
   - **Staff Clerks:** High operational baseline (e.g., 200 asks/day).
   - **Staff Extension Power:** Authorized staff can grant temporary burst quotas to users directly through an AI proposal card.
   - **Applicants:** Strict, ring-fenced daily pool (e.g., 15 asks/day) with no self-service bypass.
