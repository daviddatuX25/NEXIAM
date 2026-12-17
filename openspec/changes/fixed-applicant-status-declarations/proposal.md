## Why

Applicants need four optional self-reported statuses collected through the existing intake experience. The founder rejected the full form builder in favor of ordinary code-owned typed fields, without changing the separately owned document requirements/upload plan.

## What Changes

- Add fixed Indigenous Peoples, PWD, Solo Parent and 4Ps declarations to existing native intake controls and typed attempt storage. Subjects are the applicant: IP/PWD self-identification, applicant solo-parent status, and registered 4Ps beneficiary status.
- Each field is optional: Yes, No, Prefer not to disclose, or unanswered. Never infer No from omission.
- Carry the same validation through public intake, staff walk-in, existing correction/amendment and staged imports; show own answers and authorized Registrar workflow projections.
- Preserve D-086 immutable PublicPolicy receipts and explicit applicant assent across channels. Real collection remains gated by approved policy coverage; development uses synthetic data.
- Restrict generic reports, sheets, exports and Xiam; answers do not affect scoring, eligibility, benefits or document obligations automatically.
- Supersede the unimplemented `applicant-form-builder-and-published-questions` plan. No editor dependency, canvas, dynamic schema, publication/version engine, source CRUD or sheet/source/support cleanup in this cut.
- Leave Document Requirements, optional upload policy, timing, storage, review and clearance under their existing separate owners and plans, unchanged.

## Capabilities

### New Capabilities

- `fixed-applicant-status-declarations`: fixed native status collection, typed persistence, channel parity, authorized display, consent provenance and independent document ownership.

### Modified Capabilities

None in the promoted `openspec/specs/` tree. Preserve existing code-owned intake-field policy and lifecycle authority; do not revive retired D-086 grade collection.

## Impact

Future implementation is restricted to `system/` and Compose: existing Admission public/staff/portal controls, requests, Actions, queries, typed persistence and import contracts. No dependency changes. Existing application layout, capability authority and correction/clearance boundaries remain intact. Shared intake surfaces contain parallel work; integrate without overwriting it.

This approval finalizes planning artifacts only. Implementation and public activation are not authorized by artifact completion. See design, tasks and HANDOFF for gates and evidence.
