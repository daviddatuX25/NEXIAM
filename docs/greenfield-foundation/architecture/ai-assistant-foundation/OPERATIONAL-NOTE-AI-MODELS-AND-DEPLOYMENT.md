# Operational Note: AI Model Quotas & Deployment Strategy

**Date:** 2026-10-01  
**Author:** Engineering Team  
**Scope:** AI Model Provider (Xiam), Local Tooling (omp/ACP), and Production Deployment

---

## 1. Context & Root Cause Resolution

During testing and chat interactions with Xiam (NEXIAM's institutional AI assistant), runs initially reported:
> *"That run did not complete. Use ordinary page controls, or try again."*

We investigated the issue end-to-end to see if this was an upstream quota exhaustion requiring a local bridge or harness adapter (`omp` / `acp`). **It was not an unresolvable quota issue.** Two specific application bugs were causing the failures:

1. **Strict OpenAPI Schema Validation (HTTP 400 from Gemini):**
   - The recent candidate pool batch assignment feature introduced array parameters (`admission_attempt_ids` and `candidate_refs`).
   - In `AssistantToolBridge.php`, array schema definitions omitted inner item types (e.g. `$schema->array()`).
   - While OpenAI ignores missing item types, Google Gemini strictly enforces OpenAPI 3.0 schema rules and rejected function declarations with `HTTP 400 INVALID_ARGUMENT: missing field items`.
   - **Resolution:** Added typed array item matching (`integer`, `string`, etc.) in `AssistantToolBridge.php` (commit `00910a5`).

2. **Inline vs Queue Double-Execution Race Condition:**
   - In `TurnSubmitter.php`, runs were being dispatched to the database queue *and* executed inline simultaneously when `XIAM_PROCESS_INLINE=true`.
   - The Docker background queue worker and the web request thread picked up the exact same run at the same time, causing state collisions and `run_not_running` errors.
   - **Resolution:** Ensured inline processing and queue dispatching are mutually exclusive (commit `125d7a9`).

---

## 2. Current Working State

Both direct API calls and full agent turns with tools are now **fully working and operational** on the live system:
- **Provider:** Google Gemini API (`gemini-3.1-flash-lite` and `gemini-2.5-flash`).
- **Live Tool Calling:** Successfully executes operational read tools (e.g. `workspace.summary@1`, `exams.sessions.today@1`), minimizing PII and citing authoritative database facts.
- **Eval Suites:** All 22 tests across `XiamFocusedEvalSuiteTest`, `XiamModelFirstStressEvaluationTest`, and `XiamMultiTurnJourneyEvalSuiteTest` pass (232 assertions).
---

## 4. Deployment Checklist & Instructions

When preparing staging or production deployments:

1. **Set Primary Production Model:**
   In `.env` or container environment:
   ```dotenv
   XIAM_AI_GATEWAY=laravel
   XIAM_AI_PROVIDER=gemini
   XIAM_AI_MODEL=gemini-2.5-flash
   ```
2. **Quota Isolation:**
   - Production instances must use dedicated Google Cloud Project API keys (with billing enabled and tier quotas configured), separate from local developer workstations.
3. **Fallback & Degradation:**
   - If the AI provider is unavailable, NEXIAM's `EmergencyStop` and fallback mechanisms gracefully display degraded status without blocking any core admissions, exam scheduling, or scoring operations (AD-13 invariant).
