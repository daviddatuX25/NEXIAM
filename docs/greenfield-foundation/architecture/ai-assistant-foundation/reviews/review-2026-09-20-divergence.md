# Divergence Adversary Review — 2026-09-20

**Final verdict:** PASS  
**Disposition:** All divergence findings, including final page-context, knowledge-use-case, ingress-order, and cursor-migration blockers, were corrected and re-reviewed.

## Blocking findings

1. **Caller-authored authority ingress was broader than `/skills/invoke`.** Current turn and skill-start endpoints accept mode/page-pack/skill hints that could activate Assistant or mint TaskGrant continuity without the target trusted-context contract. Correction: Cut 0 now includes `/nexi/turns` and `/nexi/skills/start`, trusted route/pack/consent derivation, and forged-field rejection evidence.
2. **Legacy proposals were not safely migratable.** Existing rows lack complete scope, digest, publication, rule, confirmation, and receipt bindings. Correction: preserve terminal audit rows/IDs; invalidate every legacy nonterminal proposal and awaiting TaskGrant; never map old `proposed` rows into confirmable `pending` state.
3. **Event cursor migration/reconnect was unspecified.** Existing `seq` is per Run but consumed as conversation cursor. Correction: retain it as diagnostic ordinal, deterministically backfill a conversation cursor, bump open epochs to force snapshots, initialize allocator from max, verify counts/uniqueness, then switch readers.
4. **Run terminal state and terminal event were not atomic.** Correction: one row-locked/CAS transaction now owns legal terminal transition, unique terminal event, and usage settlement; crash/retry evidence is required.
5. **Grounding came after real-provider promotion.** Current governed-document and applicant-own-data factual paths would remain dual authority. Correction: purpose-grounded retrieval is now Cut 4; real-provider/Vercel promotion is Cut 5 and depends on grounding gates.
6. **Nexi→Xiam lacked deployment choreography.** Correction: Cut 6 now quiesces, drains serialized jobs, reconciles Runs, preserves ledger IDs across schema/code/public-contract rename, invalidates old epochs/grants/nonterminal proposals, deploys backend/frontend together, verifies, then re-enables without aliases.

## Non-blocking corrections

- Fixed `SkillToolInvoker` target from `app/Ai/Tools` to current `app/Ai/Skills`.
- New custom browser parts use `data-xiam-*`, not `data-nexi-*`.

## Evidence reviewed

- `system/app/Ai/Skills/SkillToolInvoker.php`
- `system/app/Http/Controllers/Nexi/NexiTurnController.php`
- `system/app/Http/Controllers/Nexi/NexiSkillController.php`
- `system/app/Ai/Proposals/ProposalService.php`
- `system/database/migrations/2026_08_10_130000_create_nexi_run_governance_tables.php`
- `system/app/Ai/Runs/RunEventAppender.php`
- `system/app/Jobs/ProcessNexiRun.php`
- `ARCHITECTURE-SPINE.md` AD-4, AD-7, AD-12, AD-17, AD-19, AD-21, AD-24, AD-26

## Implementation-readiness assessment

Original reviewed plan: not implementation-ready. Corrected plan now closes the identified migration and ordering gaps, but remains planning authority only until the repository's multiple-unarchived-OpenSpec conflict is resolved and one `xiam-assistant-architecture-reset` change becomes active.
