# Strategic Exploration & Governance Dossier: AI Control Plane, Context Visibility & Tiered Quotas

**Author:** NEXIAM System Architect  
**Status:** Architecture Proposal / ADR Draft (Ready for Founder Review)  
**Date:** 2026-10-01  

---

## 1. Context Visibility & Context Window Safety (Preventing "Over-the-Limit" Bugs)

### The Problem: Invisible Context Creep
When users converse over multiple turns (e.g. asking for briefings, inspecting sessions, discussing examinees), the conversational history plus injected domain evidence accumulates tokens. Without visibility:
1. **User Blindness:** The user does not know how close the conversation is to the model's context ceiling.
2. **Provider Failures:** When the prompt exceeds model/budget ceilings, the provider suddenly fails (`RuntimeException: provider_unavailable` or token overflow), leaving the user with an unexpected `"That run did not complete"`.

### The Proposed Architecture: Transparent Context Metering in the UI
In our `XiamSessionView` and `VercelUiMessageStreamProjector`:
1. **Session Context Gauge (UI Header):**
   - Alongside the ask percentage circle, expose an informative **Context Capacity Gauge** (e.g., `Tokens: 4.2k / 32k` or `Context: 14% used`).
   - Visually indicates health:
     - 🟢 *Normal (< 60%):* Healthy conversational space.
     - 🟡 *Warning (60%–85%):* Approaching ceiling; Xiam suggests summarizing or clearing the session.
     - 🔴 *Critical (> 85%):* Auto-triggers window compaction or gentle prompt to start a fresh thread.
2. **Conversation Pruning & Summarization Seam (Laravel AI `HasMiddleware`):**
   - The installed Laravel AI SDK has native support for `PendingStep` middleware.
   - When a conversation exceeds a configurable window (e.g. > 15 turns or > 20k tokens), server-side middleware automatically summarizes early conversational turns into a concise context block (`<conversation_summary>`) while keeping the last 3–5 turns verbatim.
   - **User Benefit:** Conversations never crash on context overflow; they gracefully roll over without losing crucial earlier facts.

---

## 2. Fine-Grained, Role-Tiered AI Usage Quotas & Staff Extension Power

### The Problem: Flat Daily Asks Anti-Pattern
Currently, `UsageBudgetService` applies a flat ceiling (`xiam.usage.limit = 50 asks`) across all actors. This causes two major issues:
- **Operational Blockers:** An active Registrar Admin or Guidance Counselor running admissions, validating OMR sheets, and scheduling 50 exam sessions can burn through a generic quota in an hour, blocking administrative operations.
- **Applicant Abuse Risk:** Applicants do not need the same ask velocity as staff.

### The Proposed Architecture: 3-Tiered Quota & Staff Extension Engine

```
┌────────────────────────────────────────────────────────────────────────┐
│                        NEXIAM AI Usage Control Plane                   │
├────────────────────────────────┬───────────────────────────────────────┤
│ Tier 1: System Administrators  │ UNLIMITED / Zero-Throttle             │
│ (Registrar Admin / Lead Guidance)  │ Operational continuity guaranteed      │
├────────────────────────────────┼───────────────────────────────────────┤
│ Tier 2: Institutional Staff    │ High Baseline (e.g. 200 asks/day)     │
│ (Counselors, Clerks, Evaluators)  │ + Self-service or Lead Grant Extension │
├────────────────────────────────┼───────────────────────────────────────┤
│ Tier 3: Applicants             │ Protected Pool (e.g. 15 asks/day)     │
│ (Prospective examinees)        │ Hard boundary; no extension override  │
└────────────────────────────────┴───────────────────────────────────────┘
```

### Key Capabilities & Controls:

1. **Role-Based Dynamic Quotas (`UsageBudgetService`):**
   - **Administrative Exemption:** Accounts holding `REGISTRAR_SETUP_MANAGE` or `GUIDANCE_ASSESSMENT_CATALOG` (or specific leadership profiles) are configured with `unlimited: true` or an extremely high operational ceiling (e.g., 2,000 asks). They are never cut off mid-shift.
   - **Staff Baseline:** Standard clerks and counselors receive a generous operational allocation (e.g., 200 asks/day).
   - **Applicant Ring-Fence:** Applicants draw from a separate, dedicated daily pool (e.g., 15–25 asks/day) that can never consume staff quotas.

2. **Staff-Powered Quota Extension Action (`GrantXiamUsageExtension`):**
   - **The Use Case:** A clerk is processing a heavy intake batch or an applicant has legitimate difficulties.
   - **The Action:** An authorized staff member (Registrar Admin or Guidance Counselor) can grant an ephemeral quota extension:
     - Target: Specific User (`actor_id`).
     - Amount: +50 asks or +2 hours unlimited burst.
     - Justification: Reason logged in immutable `xiam_usage_reservations` for institutional audit.
   - **Self-Service Assistant Integration:** A clerk can say to Xiam: *"I've hit my daily ask limit for admissions review; can you request an extension?"*  
     Xiam drafts an extension proposal card for the Registrar Admin to approve with a single click.
