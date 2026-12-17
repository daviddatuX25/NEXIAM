# D-080 — Program Head candidate and protected-record visibility

**Status:** APPROVED — founder decisions reconciled 2026-08-15; referral-path amendment approved in the 2026-10-21 implementation conversation
**Closes:** GF-04 CAP-002/024/036 individual-data gate · REQ-REP-001 individual-view hold
**OpenSpec:** `2026-08-15-admission-model-program-head`

## Decision

### Tier A — Potential overview

An assigned-program PH may see an identified Potential row only after Registrar acceptance and when the program occurs in application preferences or the Guidance pool. Allowed: applicant name/reference, preference/pool basis, and pipeline tags (accepted, exam done, result released, consulted/advised, selected, follow-up, enrolling, enrolled).

Preference alone does **not** expose scores, result document, counselor notes, model inputs, contact information, or internal threads. Submitted/pre-accept candidates remain aggregate-only.

### Tier B — Protected admission-support record

Protected record access requires current assigned-program authorization and an accepted applicant, plus either:

1. an effective unresolved targeted follow-up routed to this program by Guidance (open or appearance-requested, excluding effective digital/paper resolution), without waiting for applicant-facing issuance; or
2. a released result and the existing qualifying applicant-acknowledged selection or targeted program relationship.

The founder-approved amendment is implemented under `academic-referral-review-and-messaging-cohesion` design/tasks §13. F2F Refer initiates the existing exact-current portal-copy issuance path, but review access, actual result issuance, referral resolution and clearance remain independent. Defer is unchanged; no historical bulk issuance or physical-handover inference.

Preference/pool membership alone never crosses this gate. A Guidance default remains insufficient until the applicant acknowledges it, unless Guidance separately opens an effective targeted follow-up.

Allowed:

- converted per-domain scores;
- result/remark sheet;
- consultation outcome;
- program-relevant counselor notes (bounded exception approved by founder);
- assigned-program preference/pool basis tag, current relationship, selection/follow-up/reconsideration outcome, and Registrar stamp state;
- attributable assigned-program analysis evidence only when a separately approved future plugin has produced it; the current cut exposes none.

Never exposed:

- raw answer sheets / bubble scans;
- confidential conversion tables;
- pre-release scores without the effective unresolved target-program referral authority above;
- counseling notes unrelated to program requirements/decision;
- other program names/options, cross-program selection history, case records, or internal threads.

### Audit and applicant visibility

Every protected open emits an audit event with actor, applicant, program, cycle, correlation id, and timestamp. Applicant access history retains all events. A user-facing notice is deduplicated to the first protected open by the same PH/program in a 24-hour window.

PH-applicant messaging requires current selection or targeted follow-up (D-092); potential preference alone is insufficient.

## Rationale

This preserves the founder's visual-ground requirement (preference/pool candidates + stage tags) while preventing every PH from receiving sensitive records merely because an applicant listed several preferences.
