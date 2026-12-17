> **SUPERSEDED — NOT AN IMPLEMENTATION QUEUE (2026-10-24).** Founder rejected the full builder. Follow `../fixed-applicant-status-declarations/proposal.md` for the approved fixed-field plan. This file is historical planning evidence only; no builder implementation is authorized. Separate document/upload plans remain unchanged.

## Why

Institutional staff need one complete application-form workspace covering existing identity, academic, contact, address and program fields alongside new institutional questions. School/strand sources, validation and sheet formatting are currently spread across modules; the foundation must unify their contracts without replacing native controls, changing admission-support meaning or taking ownership of document submission.

## What Changes

- Extend the existing `/setup/intake-fields` entry into one Application Form workspace: direct embedded editing, native applicant preview, Save draft and Publish changes. No supplemental-form catalog, separate Create/Edit journey, or revision-management screen.
- Adopt `@bpmn-io/form-js` for staff visual authoring, subject to dependency/license and integration gates. This is an explicit founder-requested exception to the usual list-first layout for this workspace only. Keep required branding; do not copy the editor or adopt Camunda's backend.
- Show existing core fields and institution-added questions together on the full form canvas. Preserve each field's typed binding, protected settings, native control and registered consumers; no generic JSON replacement of existing core data.
- Bring school, strand and previous-course source CRUD into accessible in-workspace management dialogs, reusing existing data/actions/permissions and CSV workflows rather than creating another list. Distinguish constrained strand choices, school/previous-course suggestions with custom entry, and the locked address provider.
- Establish stable source-entry identity, explicit codes/labels/aliases/approved abbreviations and pinned source revisions; consolidate scattered frontend/server validation and presentation mappings.
- Render applicant-facing questions with current NEXIAM Svelte controls. The form-js default viewer/theme must not replace the public form. A narrow schema adapter supports authoring without building another drag/drop editor.
- Keep immutable publication snapshots, field/choice IDs and version-bound answers internally; staff see only Draft changes / Published state and a save/publication time, not a versions catalog.
- Apply the published field contract consistently to public intake, staff entry, authorized correction, applicant-owned display, staged imports, eligible sheet bindings and existing admission-support inputs. Preserve historical answers/issued artifacts and privacy provenance; new questions do not automatically enter sheets, exports or decision formulas.
- Establish a read-only field/answer interface for later Document Requirements applicability. Document uploads, online-submission toggles, timing, private files, verification and requirement-card redesign are not implemented by this cut.

## Capabilities

### New Capabilities

- `institutional-application-form-authoring`: unified full-form canvas, source-aware settings, in-place managed-source CRUD, protected controls and internal publication lifecycle.
- `version-bound-application-answers`: shared source/answer resolution, native rendering, history, channel parity and explicit full/short/code formatting for eligible consumers.
- `application-form-document-extension-contract`: stable, scoped field/answer references for a separately owned document feature across entry and applicant portal surfaces.

### Modified Capabilities

None in the promoted `openspec/specs/` tree. This change explicitly extends the code-owned-only scope of `dynamic-ingestion-and-field-policy` without removing its protected floor or historical policy receipts; it does not revive the retired catalog-grade requirements in its older delta.

## Impact

Target implementation remains in `system/` and its Compose runtime. Affected areas include Setup IntakeFields/ApplicationSuggestions and their Actions, Admission public/staff/portal intake/correction, ingestion contracts, sheet catalogs/data providers/formatters and admission-support field mapping. Retain existing management permissions, core typed storage, PublicPolicy consent and document clearance; do not rewrite admission-support algorithms or automatically expose sensitive custom fields.

Planning only: no installation, migration, seed/reset, source release or public activation is authorized by artifact completion. Preconditions include a Svelte/editor/native-renderer proof, exact supported component/condition schema, sensitive-field visibility decisions and reviewed question meanings/disclosure wording. See design.md, TRACEABILITY.md, tasks.md and HANDOFF.md. The separate document exploration prompt is linked from HANDOFF.md.
