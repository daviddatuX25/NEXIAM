## 1. Public read and explicit consent

- [x] 1.1 Resolve the active, in-date current-institution cycle and effective published window in an Admission Query; make `/apply` ready only for that pair while preserving P-PUB-01 layout and empty state.
- [x] 1.2 Add a stable policy title/text revision and pass displayed ID/revision through the public form, FormRequest and `AdmissionIntakeData`; remove request-side policy substitution and the empty after-validator.

## 2. Final Action authority and demo data

- [x] 2.1 In `SubmitAdmissionAttempt`'s existing transaction, lock and validate current institution, active/in-date same-institution cycle, published/effective same-cycle window and submitted active policy ID/revision before any canonical write; return field-specific public errors without seed/system bypass.
- [x] 2.2 Align the 2026 synthetic public window with its cycle's dates and update all direct Action seed/test callers to provide explicit current policy snapshots.

## 3. Proof and handoff

- [x] 3.1 Cover in-range positive and closed/future/expired, inactive/foreign cycle/window, missing/stale policy ID/text and no-write rejection paths with focused Pest tests; update any directly impacted prior contract tests.
- [x] 3.2 Run scoped Pest, Pint, Compose route/application smoke and actual public page/form proof; document staff/applicant seed credentials, recreate/reset steps, initial state, fixture date limits and URLs in `HANDOFF.md`; update the domain ledger and master checkpoint without claiming other domain repairs.

## 4. Immutable PublicPolicy consent cutover

- [x] 4.1 Reconcile the approved owner contract in this OpenSpec before implementation: new intake binds only the same-institution general designated published privacy PublicPolicy immutable revision; legacy `privacy_policy_id` remains untouched historical provenance; there is no fallback or ID remap/backfill.
- [x] 4.2 Update request, data DTO, Apply controller/form and final Action to transport and lock-check `public_policy_id`, exact `public_policy_revision_id`, and digest from the current immutable published snapshot before any write; store the single authoritative receipt in payload and leave legacy `privacy_policy_id` null on new attempts.
- [x] 4.3 Keep migration history additive and nullable; preserve all existing `privacy_policy_id` and nullable `public_policy_id` values, add no redundant revision FK, and cover migration up/down plus historical detail behavior without resolving unknown revisions through the current published pointer.
- [x] 4.4 Update all live, direct, test and seed callers to use a currently published PublicPolicy snapshot. Add an additive local/testing synthetic designated-policy fixture only if no canonical one already exists; publish through the supported action and do not auto-designate/overwrite an existing policy or seed production authority.
- [x] 4.5 Converge `CurrentIntakeQuery`, `PublicPolicy::designatedIntake`, public privacy/list reads, `ShowAdmissionAttemptQuery`, and the applicant detail projection on the exact immutable snapshot; distinguish recorded legacy, recorded public, and unknown historical consent.
- [x] 4.6 Add consumer-visible regressions for non-colliding IDs, invalid policy scope/state/designation, stale pointer (including identical text), draft-save versus publish semantics, no-write rejection, legacy history preservation and demo fixture isolation; update the two conflicting Communications design contracts and D-086 amendment.
- [ ] 4.7 Update this HANDOFF with the fixture prerequisite/limitations, credentials, reset/recreate commands, initial state and URLs; record exact scoped verification commands/scenarios and mark tasks complete only after separately coordinated verification.

## 5. Unified PublicPolicy privacy management cutover

- [x] 5.1 Reconcile with `shared-public-communications` the exact split: revisioned `kind` is mutable only before first publication/reference and `is_designated_intake` is a separate institution-selection flag changed only by a Designate action; selection does not change the revision/pointer, and withdrawal retains selection identity while closing availability.
- [x] 5.2 Extend existing Save/Publish/Queries and add `DesignateIntakePublicPolicy` plus its FormRequest/controller adapter using existing CAP-050/051 source authorization, `expected_revision`, nullable `expected_intake_policy_id`, actor→institution→sorted-policy→receipt lock order, standard receipt/audit, and no new grant.
- [x] 5.3 Add reversible nullable `public_policy_revisions.kind` and partial unique current-selection index on PostgreSQL/SQLite; leave historical revisions NULL/unknown and fail visibly on duplicate old designation flags. Do not remap public/legacy IDs, backfill consent or modify the existing `public_policy_id` migration.
- [x] 5.4 Extend existing Communications/Policies form/index with kind (editable only before publication/reference), immutable-kind label after publish, published-snapshot confirmation and separate `Use for applicant intake` row action; expose `can_designate_intake` from fresh authority and current selected ID/status without foreign private title/body. Coordinate `/setup/privacy` route/controller/page retirement with Ingress; do not edit its route file concurrently.
- [x] 5.5 Change local/testing fixtures to create privacy kind through ordinary Save/Publish and select through Designate; seed only if no designation flag exists, including withdrawn/invalid flags, never overwriting or auto-selecting existing policy.
- [x] 5.6 Author consumer-visible action/HTTP regressions for staff-to-applicant policy setup, source/capability denial, immutable kind, draft/save, explicit select/replacement, stale expected-current conflict, one-current index, audit rollback, withdraw/re-select behavior, replay after switch/withdraw without reselect, exact reader/consent revision and untouched historical provenance.
- [x] 5.7 Add explicit recovery for an existing privacy root with NULL historical revision kind: offer authorized publication of unchanged current text to create a known privacy snapshot without changing selection identity or historical receipts; prevent relabeling a published policy root.
- [ ] 5.8 Update HANDOFF with the unified workspace and retired route boundary, credentials, reset/recreate steps, production approval conditions and exact final test/browser/migration/build commands. Keep unchecked until Main runs integrated verification.
- [x] 5.9 Preserve the existing source Manage boundary through Setup discovery: policy-only office and owned-program managers can follow staff navigation to the Setup Public Policies card/workspace without `registrar.setup.manage`, while announcement diagnostic links remain governed by announcement Manage. Add route/rendered-prop regressions; do not add grants.
