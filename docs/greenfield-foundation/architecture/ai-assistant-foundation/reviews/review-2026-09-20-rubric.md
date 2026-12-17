# Architecture Rubric Review — 2026-09-20

**Final verdict:** PASS  
**Disposition:** All seven blockers corrected and re-reviewed. Implementation remains gated by one active `xiam-assistant-architecture-reset` OpenSpec.

## Blocking findings and disposition

1. **Command tools removed before confirmation replacement.** Cut 0 now first replaces `execute=true`/Kernel confirmation with a non-provider-visible command resolver, then removes command definitions.
2. **Action commit and proposal receipt were not crash-safe.** AD-7 and Cut 0 now bind stable execution identity to the Action's command-idempotency transaction and define receipt-driven recovery before/after commit.
3. **Simple proposal consent semantics absent.** AD-7 proposal bytes now bind context epoch, surface, Assistant consent, and optional TaskGrant. Demotion, expiry/revocation, epoch/surface drift, TaskGrant revocation, or publication drift invalidates unexecuted proposals.
4. **Grounding bypassed Assistant Tool Gateway.** Diagram and AD-21 now establish one nesting: provider-facing read tool → Assistant Tool Gateway → GroundingRouter → authorized retriever → EvidenceBundle.
5. **OpenSpec trace was incomplete.** Reset plan now includes a cut-to-AD matrix covering mode, authorization, minimization, firewall, budgets, recovery, grants, preflight, publication, surfaces, and knowledge governance.
6. **Factual-claim gate was not mechanically testable.** `GroundedResponse` now contains ordered answer segments with explicit fact IDs; deterministic validation covers existence/scope/freshness, while semantic faithfulness is a versioned evaluation threshold.
7. **Higher authority contradicted the reset.** `docs/project-context.md` now records the founder-locked Xiam model, and `docs/GREENFIELD-MASTER-REFERENCE.md` records the installed Laravel AI adapter baseline while preserving live-provider/OpenSpec gates.

## Stable-ID and boundary assessment

- AD-1 through AD-26 remain monotonic and stable; amendments retain IDs.
- Human HTTP, Xiam tools, grounding, proposals, provider adapter, and frontend protocol now have non-overlapping authority boundaries.
- Sources of truth are explicit: Actions/Queries and rules; GF-21 Policy Gateway; Proposal/Approval Ledger; Conversation/Run/Event store; GroundingSourceCatalog and EvidenceBundle; SDK/provider metadata only.
- Failure/recovery contracts cover proposal crash boundaries, Run terminal atomicity, cursor migration, degraded vector/provider states, manual workflow parity, and Xiam deployment cutover.

## Implementation readiness

The original reviewed plan was not ready. Applied corrections resolve the rubric blockers. Implementation remains intentionally gated until the repository has one active `xiam-assistant-architecture-reset` OpenSpec with task/evidence traceability and the final reviewer gate passes.
