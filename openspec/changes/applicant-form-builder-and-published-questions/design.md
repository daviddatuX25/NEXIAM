> **SUPERSEDED — historical design only.** The founder replaced this unimplemented builder plan with `../fixed-applicant-status-declarations/`. Canvas, form-js, source CRUD, publication and source/sheet cleanup below are not current scope. Document ownership/plans remain independent and unchanged.

## Context

Planning finalized for the agreed scope, 2026-10-24; implementation, dependency installation and activation remain gated. Founder direction supersedes both supplemental-form lists and a supplemental-only editor: one full application canvas, in-place managed-source CRUD, native applicant appearance and internally retained history. Research: `docs/research/institutional-form-builder-options-2026-10-24.md`. Related document session: `01a16c37-d1e4-759e-b88e-cdf67a3877e9` (read, not live-notified).

The actual frontend is Svelte 5/Inertia Svelte, not React or SvelteKit. `/setup/intake-fields` already controls code-owned requiredness per academic cycle and includes independent interoffice delegation. Public `Admission/Apply.svelte` uses NEXIAM labels, native/select UI, errors, address selector, published-policy consent and persistent drafts. Legacy `Applications/Apply.svelte` establishes the familiar applicant-type journey; no legacy visual form designer was found in the inspected evidence. Document Requirements has its own list/Create/Edit and shared document cards.

## Goals / Non-Goals

**Goals:** one complete form canvas showing existing and institution-defined fields; reuse source CRUD in-place; consolidate field/source/format contracts across intake, imports, sheets and existing admission support; preserve native public appearance, typed semantics and history; reserve stable references for separately owned document policy.

**Non-Goals:** forms catalog, version browser, arbitrary layout/identity redesign, general workflow automation, Camunda backend, document uploads/toggles/review, answer-to-document rules, automatic status benefits or eligibility, revived catalog-grade collection, publication to production, new AI tools or broad export of sensitive answers.

## Decisions

### D1 — One workspace, direct editing

Retain `/setup/intake-fields` and its Setup discovery entry. Title: **Application Form**. Selected academic year/semester remains visible. Open directly on the whole application canvas: personal information, academic background, contact/address, program preferences and institution-added questions. Existing fields are not relegated to another core-settings panel. Selecting any field shows only its permitted settings and registered source/consumer information. Core/system/linked/group indicators are staff-only; existing Guidance delegation remains a separate control/action without new meaning.

Toolbar: **Save draft**, **Preview**, **Publish changes**. Status: **Published** or **Unpublished changes**, with save/publication time. Save does not publish. Preview is the native applicant layout, in the same workspace/dialog with clear return focus, not another management screen. Publish uses a confirmation dialog listing meaningful changes and states that existing applications are unaffected. No version numbers are necessary in ordinary staff/applicant UI. Developer/audit receipts retain revision IDs.

This is an explicit exception to the project's list-first convention for this single surface. Existing Document Requirements list/Create/Edit stays unchanged.

```text
Setup / Application Form       Academic year / Semester [ ... v ]
[Unpublished changes]        [Save draft] [Preview] [Publish changes]
+----------------+--------------------------------+------------------------+
| Field library  | Complete application           | Selected field         |
| Existing       | Personal / academic / contact  | Type / allowed settings|
| New questions  | Address / program choices      | Source / Manage source |
|                | Institution-added questions    | Registered connections |
+----------------+--------------------------------+------------------------+
[Existing separate interoffice-delegation control]
```

This is conceptual; do not promise exact form-js panel behavior before the integration gate. On narrow staff screens use accessible panel switching/stacking and non-drag reorder controls, not a compressed three-column desktop canvas.

### D2 — Adopt staff authoring; preserve public rendering

Use `@bpmn-io/form-js` editor rather than cloning its drag/drop implementation. Pin the exact reviewed dependency after approval and verify its bpmn.io watermark/license obligations; never strip or obscure required branding. No Camunda engine or forms backend is needed. Lazy-load editor assets only in authorized Setup and isolate its styles.

The public form does **not** mount the default form-js viewer. Use a bounded adapter between editor elements and the unified typed field catalog. System-backed elements represent existing bindings and specialized controls; staff cannot clone or replace their meanings. Native renderer/preview dispatch to existing Svelte controls and their modules. Prove custom system/group elements and protected settings in the integration gate; do not implement a second editor if the library cannot support them.

Preserve existing public sections/order, responsive grid, fonts, spacing, errors, help, controls, draft recovery and privacy modal. Institution-added fields can be placed within approved existing sections at safe insertion points without moving/removing core elements or breaking group/dependency order; declarations default after program preferences and before consent. They are not a separate managed form or isolated data contract. Reject invalid placement and hide empty optional sections. No arbitrary page-layout redesign, new public navigation or multi-page wizard.

The document session's returned planning decision (`docs/research/document-submission-foundation-plan-2026-10-24.md` §0) reserves **Documents & Attachments** below all application questions and before existing consent/Submit, when the document projection is available. Native Preview composes it through that query; the editor schema cannot create/reorder/redefine it. This is a placement contract only in this cut, not a fake upload panel or document implementation.

### D3 — Deliberately restricted field and condition contract

Institution-defined primitive types: short/long text, finite number, ISO date, single/multiple choice and help text. Existing system elements additionally represent birthdate, controlled strand, school/previous-course suggestions, contact, address group and program choices through registered native controls. Use explicit disclosure choices rather than unchecked booleans. Bound schema/field/option counts, lengths, ranges, condition depth and source search payloads. Staff cannot add generic uploads, executable components, arbitrary HTML/JS/FEEL, external URL sources, calculations or duplicates of system bindings.

Conditions: ALL/ANY groups of equality or selected-option predicates against stable IDs of earlier questions. Reject missing references, type-incompatible predicates, cycles and unsupported schema properties. Compile this finite contract for editor/native UI/PHP evaluation; do not implement a general FEEL interpreter or trust browser validity. Hidden answers are excluded from new effective submissions; historical answer receipts remain preserved. Requiredness applies only when visible; explicit unknown/disclosure options count according to the published definition, not implied Yes/No.

Field and choice IDs are immutable opaque identifiers; labels are editable. Reject core-key/ID collisions. After first publication, changing a field's type or a choice's meaning requires replacement identity, not reuse. Removing a published field/choice retires it prospectively; referenced historical definitions remain available.

### D4 — Internal snapshots, simple human actions

Logical records: one form root per institution/cycle, one optimistic draft, immutable publications and an active pointer. Publications contain the ordered unified field contract, protected core-policy reference, managed-source revisions/option snapshots, presentation profile versions and checksum. Core values retain existing typed storage; institution-defined answers use owned answer receipts under the same resolution interface. Do not duplicate core values in competing generic answer JSON. Receipts retain publication, field/source-entry/choice identity where applicable, accepted value/display snapshot, actor/source and correction lineage. Inspect the actual schema before choosing tables/constraints; no fabricated historical identities.

Reuse existing core-policy authority. Do not store competing core requiredness settings in vendor JSON. In-place core-policy edits join the draft/publication transaction; existing policy writers/callers must cut over to that ordinary action, not retain a second independently live policy editor. Preserve existing policy revision IDs on historical attempts/imports. Delegation changes remain independent existing operations.

Save and Publish require fresh existing capability decisions (currently Registrar requirements management or institution setup management, with institution/cycle scope), expected draft token and actor-bound operation key. Publish validates/compiles everything before an atomic pointer/core-policy update and audit receipt. Repeated same-key/same-payload requests replay the receipt; payload mismatch or stale edits conflict; no last-writer-wins or partial publication. A database constraint prevents competing active roots/drafts. Publication of unchanged effective content is a no-op receipt, not another historical snapshot. Reads do not seed/publish forms.

Previously submitted attempts retain their exact contract. New submissions include rendered publication ID/digest; if publication changed while the page was open, return a recoverable conflict with no application/credential/answer writes and retain entered values for review against the new form. Do not silently discard incompatible fields or auto-consent. Already submitted corrections use their pinned definition, existing status-dependent correction/amendment authority and clearance protections; no mass migration to today's questions.

### D5 — All intake channels, one module

The module resolves scoped definitions, validates submitted answers and returns the accepted typed contract. Public/staff controllers and import orchestrators call ordinary domain Actions/Queries, not separate validators with diverging semantics.

- Public Apply: unified native field contract, existing specialized controls and safe institution-added placements; persistent draft correlated with publication and source snapshots.
- Staff walk-in/New Application: identical definitions, with current intake/verification capabilities unchanged.
- Staff detail, Edit, applicant correction, accepted amendment: retained labels and authorized values; correction receipts preserve prior answers and existing lifecycle restrictions.
- Applicant My Application: own answers read-only by default; use existing correction workflow, no new unrestricted post-submission editor.
- Imports/template builder: stable generated column keys and enumerated accepted choice IDs; multiple selections use a documented JSON-array cell format. Bind staging to publication ID/checksum, record answer provenance and honor existing per-row transactions/idempotency/interoffice consent. Stale analyze/export/confirm rejects recoverably before writes rather than applying current rules to old rows. Previously staged batches require explicit reanalysis, never inferred defaults.

### D6 — Sensitive declarations are not general applicant metadata

The proposed four status questions are draft examples, not founder-verified wording. Unknowns: whether Solo Parent concerns the applicant or a dependent relationship; exact 4Ps household/beneficiary subject; approved disclosure options and collection purpose. No automatic public activation or document obligation follows from naming these examples.

Protected handling: applicant sees own answers; collection follows the actual intake/consent authority; staff visibility defaults closed pending an explicit field-level capability/scope decision. A general applicant lookup, report/export or Xiam grounding grant does not automatically disclose these answers. Audit records mutation identity and purpose/provenance without copying sensitive values into generic logs. Confirm the designated PublicPolicy revision covers the collection before activation; do not substitute an invented consent checkbox or legal text.

### D7 — Three domains compose, no cross-domain ownership

Form module owns unified field definitions/resolution and typed answers. Application composition presents native fields/questions, then the document-owned Documents & Attachments section, then existing consent/Submit. Document Requirements owns applicability, online toggle, timing, submissions, review and satisfaction; its selected existing owner is `admission-clearance-boundary-and-workflow-cohesion` pending formal amendments. Separately scoped Files & Storage owns byte containment/operations, not form or admission semantics.

Later the document domain consumes read-only scoped definition/answer references and renders its own requirement UI at supported entry and My Application locations. Form publication never mutates a document checklist. No generic upload question can bypass document policy. Detailed shared seam and document-session prompt are in HANDOFF.md. Upload-available-at, upload-required-by and final requirement satisfaction are independent decisions; no automatic hybrid default is approved here.

### D8 — One logical field catalog, several real source adapters

The catalog is a composition of existing code-owned metadata and persisted institution-defined definitions, not another database master of core fields. Each field descriptor exposes identity, value type, source kind, native control, normalization/validation, allowed settings/placement, privacy and explicit consumer bindings. Reuse existing catalogs rather than establishing another independent token registry. Views are purpose-shaped: imports, sheets and admission support receive only their permitted subset.

Three option modes: (1) question-owned choices editable directly; (2) institution-managed sources referenced by identity/revision; (3) specialized provider controls. Address uses `AddressProvider` and the installed `@aivangogh/ph-address` adapter, not a newly assumed HTTP dependency. Keep geography/cascades/public-vs-staff fallback inside that module. No provider-options CRUD or staff-selected arbitrary endpoint.

SHS strand for new applicants is constrained to canonical permitted codes; transferee previous course is a different semantic branch using suggestions/custom text even while existing storage shares `strand`. School remains searchable suggestions plus custom entry, not a closed whitelist. Keep that difference across web, staff corrections and imports. Admission support receives explicit canonical strand/type/program values, never a display string or a similarly named new question.

Current evidence: `shs-strand-options.ts` infers codes from aliases and contains fallback codes; `SubmitAdmissionRequest` independently accepts defaults/labels/aliases; correction requests accept general text. `ApplicationSuggestionListsQuery` hashes labels for public keys; managed entries currently contain labels/aliases, not stable entry IDs or explicit codes. `TemplateShortValue` maintains separate hardcoded abbreviation maps. Consolidate these active paths through the shared source/normalization/presentation modules. Do not remove old spellings from historical evidence or invent certainty for ambiguous legacy values.

### D9 — Managed-source CRUD appears here; records remain source-owned

Selecting School, Strand or Previous course shows source identity, mode, search preview and **Manage source**. Open a named accessible dialog/drawer in the same workspace, returning focus and retaining unsaved form edits. Use existing source Actions/capabilities and institution scope; shared catalog management authority is not expanded by access to the form editor. Keep the existing source entry point as another adapter to the same Actions, not another data store or duplicate validation engine.

Source panel provides paged/searchable entries, Add/Edit, safe removal/retirement, CSV import, explicit errors/conflicts and save. Do not send all thousands of school entries in the initial editor/page payload. Import validates and previews duplicates, code/alias collisions and ambiguous matches before atomic save; preserve expected-revision protection and current bounded input conventions. Existing text/CSV input can remain an advanced bulk view of the same source.

Entry metadata separates immutable ID, canonical code where meaningful, full label, search aliases and optional approved abbreviation. Aliases are not canonical codes; label hashes cannot remain primary identity. An existing matched school selection records reference plus accepted text; unlisted school text stays valid and is never silently linked by fuzzy match. Only exact unambiguous reviewed mappings establish historical source references. Deletion of referenced entries becomes retirement; never cascade-delete answer/issued-document evidence.

Saving a source publishes its source revision through existing source authority, not the form. It does not mutate a published form's pinned options. The returning builder marks affected definitions as pending source updates, lets staff refresh/review the source and requires form Publish for new source content to enter that form contract. Concurrent source edits cause an actionable refresh conflict at form publication. Definition snapshots keep old options/codes/labels available to old attempts/corrections/import receipts. There is one catalog, not a private per-form editable copy.

### D10 — Canonical meaning versus presentation is explicit

Consumers request a registered field plus supported format (code, full label, code-and-label, or approved abbreviation), not independent hand-maintained aliases/maps. Preserve existing template tokens and historical template meaning through registered bindings; they are external document contracts, not newly invented synonyms. Never shorten stored academic values to fix layout.

For the founder-reported long-strand sheet issue, inventory exact affected templates and their full/short bindings. Correct the editable intended code/short bindings through the ordinary template workflow and unify preview, synthetic context and actual output formatting. Do not blanket-rewrite every full-name token or already-issued artifact. Verify the selected field, not merely the existence of a short placeholder. Unknown/ambiguous values keep original text and an explicit unresolved mapping; no guessed classification. School abbreviations use approved metadata; absent one, default to full text unless the template explicitly chooses a clearly derived format.

The same field-source facts must feed existing admission-support mapping, but recommendations/formulas remain unchanged. New custom questions are not automatically sheet tokens, report/export fields, decision inputs or AI context; each consumer binding is explicit and authorized. Capture source/format versions or rendered artifacts at issuance so later label/code changes do not rewrite released documents.


## Risks / Trade-offs

- [Editor/native renderer drift] → strict subset, round-trip fixtures and browser/server/import truth-table proof before dependency adoption; unsupported features reject clearly.
- [Licensing/branding conflict] → retain exact license obligations and record approval before installation; if incompatible, stop and revise the selection rather than quietly switching vendors or hiding attribution.
- [Publication complexity hidden behind simple UI] → immutable snapshots, explicit Publish, atomic Actions and retained history; do not expose this as another staff management journey.
- [Privacy inference] → deny unapproved staff/export/AI access and gate real status-question publication on wording/purpose/scope decisions.
- [Concurrent sessions] → document-side session owns its cards/uploads, this change owns questions; integration owner serializes shared Apply/portal/routes changes.
- [Older docs contradict retirement] → D-086 2026-10-11 grade-retirement amendment wins; no resurrection of grade catalogs.
- [Managed source saved after form publication] → source revision pinning and explicit Refresh source / Publish review; never silently expand/restrict an active form.
- [Legacy alias ambiguity or label-hash identity] → reviewed exact migration, preserve raw evidence, explicit unresolved values; no guessed canonical identities.
- [Sheet formatting changes classification] → independent canonical value and display profile; preserve historical template/issued output and existing decision algorithms.

## Migration Plan

1. Resolve gates and source/schema/reference inventory; prove selected editor/native-renderer round trip privately without production dependency/runtime changes.
2. Add reviewed bounded records/constraints and ordinary Actions in `system/`; no backfill claiming answers or historical publication provenance.
3. Cut over all active field/source validators and normalizers; core-policy writers share publication authority, source writers share their existing source Actions. Integrate canonical inputs and common format resolution across all listed consumers; remove obsolete ad-hoc active maps, not historical template contracts. Zero custom questions retains existing native intake behavior.
4. Prove behavior in isolated Compose with synthetic data. Run only affected backend/frontend tests, review, formatting and actual compiled desktop/mobile browser paths. No whole-suite claim.
5. Add guarded developer-ready seed/recreate instructions and record actual demo credentials in HANDOFF at delivery. Never seed/reset shared/public data.
6. Publication is a separate founder-authorized release after backups and preservation checks. Rollback may restore the previous publication pointer for new submissions through an authorized action, retaining later snapshots/answer receipts; never delete history or downgrade schema destructively.

## Open Questions

Before dependencies/activation: exact form-js package/version/license approval and protected system/group-element proof; precise schema/source bounds and legacy mapping disposition; approved IP/PWD/Solo Parent/4Ps subjects/disclosure/purpose/access; privacy-policy coverage; exact editable sheet templates intended to show code/short versus full labels. Core-only snapshots and unresolved legacy values must be covered. The unified canvas, in-place source management and separation of domains are now confirmed planning direction; these evidence/policy gates are not approval to invent remaining semantics.
