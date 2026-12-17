> SUPERSEDED PLANNING, 2026-10-07: Do not implement this task graph. The founder clarified that NEXIAM ends at admission clearance and physical enrollment-sheet issue, not external enrolling/enrolled processing. Use [`admission-clearance-boundary-and-workflow-cohesion`](../admission-clearance-boundary-and-workflow-cohesion/proposal.md). This package is retained as historical reviewer/evidence context; its enrolled-based lock and enrollment-stamp controls are no longer the target.

## Why

Applicants and staff receive conflicting status labels and next actions across scheduling, scoring, consultation, result delivery and enrollment. Registrar has an existing requirements catalog but no per-applicant physical verification ledger or checklist in the status checker, so acceptance is incorrectly treated as evidence of document clearance.

## What Changes

- Add one attempt-scoped document checklist using the existing `IntakeRequirement` domain. Registrar can record and correct physical verification throughout pre-enrollment, including `enrolling`; final `enrolled` locks ordinary checklist writes while authorized historical reads remain available.
- Separate application acceptance, physical verification, exam assignment origin/publication, individual conduct, scoring readiness, document readiness, printing, consultation outcome, attributable issuance, program acknowledgement and enrollment stamps. Do not add a competing editable pipeline status.
- Preserve acceptance with outstanding document evidence under the existing acceptance command; do not add an all-documents acceptance/exam gate or call accepted applicants document-cleared. Institutional requirements remain a gate before new official result issuance and enrollment stamping. Any proposed earlier per-document gate requires separate verified policy.
- Reuse the same checklist in application detail, Registrar eligibility and the applicant's own read-only status. Existing records start as evidence unknown, never automatically Verified or Missing.
- Correct applicant exam/consultation messages: staff assignment is not self-booking; publication is not assignment; no current slots is not a promise of future booking; session closure is not individual attendance, submission or passing. Show conditional future possibilities only for supported policy paths.
- Correct stale consultation prompts and Registrar enrolled/enrolling display without weakening applicant selection, portal disclosure, quota, signed-paper or reversal rules.
- Repair the previously observed batch-print model mismatch, truthful operational backlog and fixture lifecycle evidence. Recheck current source before edits; findings are historical observations, not assertions about a concurrently changing worktree.
- Include the whole audit in a bounded owner/dependency map: published-session reassignment, reconsideration reconciliation, past reservation eligibility, and typed assessment consumer gaps have explicit evidence/authority checkpoints. Typed scoring implementation remains with `versioned-test-instruments-and-scoring` R2/R10/R11, not a duplicate implementation here.
- Classify legitimate recovery separately from bypass: existing direct consultation, independent printing and manual scoring stay normal workflows. External Word official intake, screen-only F2F exceptions and retrospective conduct recording need their own approved contracts before implementation; double confirmation does not authorize them.
- **BREAKING:** New release and enrollment writes will reject missing, deficient or unrecorded mandatory document evidence. Additive rollout preserves all existing documents, releases, selections, stamps and audit history. Previously enrolled records remain read-only and are not rewritten to manufacture clearance.

## Capabilities

### New Capabilities

- `pre-enrollment-document-clearance`: Per-applicant verification records, requirement snapshots, Registrar/own-applicant views, stage gates, correction history and final-enrollment locking.
- `admission-workflow-status-cohesion`: Cross-stage factual projections, truthful scheduling expectations, named blockers, current issuance semantics, bounded defect repairs and domain-owner handoffs.

### Modified Capabilities

None in the canonical `openspec/specs/` store. This proposal explicitly reconciles change-local contracts rather than pretending their capabilities have been archived into main specs. Before implementation, the affected owners must record the precise prospective amendments listed in design §2; unrelated owner contracts remain unchanged.

## Impact

Implementation is limited to `system/` under this selected change for its bounded checklist/projection/repair cuts. Admission, Registrar, applicant pages, release/delivery commands and shared readiness projections are affected; physical requirement catalog remains Setup-owned. GF-21 authorization is authoritative. No dependency changes, new AI mutation tools, automatic waivers, queue-management system, arbitrary backdating, score recalculation, credential changes or data reset.

Trace anchors: FR-001/003/004/008–019/028–033/062; E2-S03/05/06/08–16; GF-05/06/19/20/21/22/23; institutional ground truth §2 and §5; D-090/091; `setup-spaces-and-intake-requirements` verification contract. New local stories and complete evidence dispositions are in design §9.

Status: FINAL PLANNING PACKAGE, not shipped software or global implementation readiness. The founder's latest instruction settles the ordinary pre-enrollment recording/final-enrolled lock boundary. It does not authorize unverified recovery policies. Design §10 names each remaining prerequisite and the cuts it blocks, without blocking unrelated verified repairs.
