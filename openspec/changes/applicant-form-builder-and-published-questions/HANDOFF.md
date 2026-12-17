> **SUPERSEDED (2026-10-24).** The founder rejected the full builder and approved `../fixed-applicant-status-declarations/` as the sole prospective owner for four normal fixed intake fields. The old plan remains unimplemented by this session. All former FINAL PLAN/build directions below are historical, not current authority. Keep the read-only inventory as evidence; do not inherit its builder/source/sheet tasks. Separate document/upload/storage plans remain untouched. Current planning approval is not implementation authorization.

# Application Form planning handoff

Status: FINAL PLAN; implementation requested, with task-group-1 gates required before dependency installation or migration. No application-source change, package installation, migration, seed/reset, deployment, or public activation has been made in this session. Existing parallel work in the tree remains uncommitted and is not treated as feature acceptance.

## Latest founder corrections

- One direct Application Form workspace at the existing Setup entry; no supplemental-form management list, extra editor journey or version browser. Internal immutable revisions remain necessary but are not another staff task.
- Full application canvas: existing core fields and institution-added questions together, not a supplemental-only editor or collapsed separate core-settings panel. Preserve native specialized controls and typed bindings.
- School/strand/previous-course CRUD appears in-workspace through existing shared source Actions/permissions; large lists use search/pagination and CSV, not copied form-owned options.
- Stable source identities, code/label/alias/approved-short metadata, pinned source revisions and shared canonical/presentation resolution are part of this cut. Include sheet formatting cleanup and existing admission-support input integration without changing decision formulas.
- Keep the existing public applicant form's visual appearance. Adopt form-js **staff editor**, and render accepted questions with native NEXIAM controls. This supersedes the earlier suggestion to mount the vendor viewer publicly.
- Document Requirements owns online-submission toggle, upload timing, storage, review and verification. Its submission UI may later appear at both application entry and My Application/requirement views.
- Returned document-side planning decision is recorded in `docs/research/document-submission-foundation-plan-2026-10-24.md` §0: reserve document-owned **Documents & Attachments** after all questions and before existing consent/Submit; Preview composes its authorized projection when available. Existing clearance change owns document semantics; separately scoped Files & Storage owns containment. This form cut adds neither uploads nor a fake implementation.
- Current cut commits stable scoped question/choice/answer identities; it does not implement answer-to-document rules or uploads.

## Files to follow

- `proposal.md`: scope and owner.
- `design.md`: simplified UI, adapter, publication and answer semantics.
- `specs/`: three testable capabilities.
- `TRACEABILITY.md`: legacy/FR/GF/story/page/authz/recovery proof chain.
- `tasks.md`: ordered work and explicit gates.
- Research: `docs/research/institutional-form-builder-options-2026-10-24.md` and linked alternatives evidence.
- Document-side exploration prompt: `/tmp/nexiam-document-submission-planning-handoff.md` (portable session handoff, not implementation authorization).

## Shared interface contract with document work

The following are proposed logical interfaces, not already existing symbols or granted permissions:

1. **PublishedQuestionCatalog query**: view of the unified field catalog scoped by institution/cycle/publication. Returns stable core/custom field identities, native/source kinds, pinned source revision/entry or local-choice IDs, historical labels, supported formats and retirement metadata under purpose-aware access. It is not a competing question registry or permission grant.
2. **ApplicationAnswerFacts query**: resolves permitted typed values from existing core storage and institution-defined answer receipts with explicit unanswered/unresolved state, pinned publication/source and correction lineage. Document consumers must not infer canonical facts from labels or arbitrary browser payloads.
3. **DocumentSubmissionProjection query** (owned later by documents): allowed caller surface (`application_entry` or `my_application`), checklist/requirement identity if available, visibility, upload availability, required-by stage, reason, allowed actions and separate evidence/satisfaction facts. Exact pre-application upload binding is deliberately unresolved and belongs to that change; do not fabricate an attempt ID or make anonymous uploads safe by assumption.
4. **Document submission Actions** (owned later): authorization, receipt/idempotency, private upload lifecycle and review. Neither editor nor answer Actions call these as a hidden side effect.

Use immutable IDs, never labels, for joins. Each domain validates its own invariants. Serialize edits to shared Apply/portal/controllers/routes; the document session must read this plan before modifying the integration points. Native document cards can compose beside native question controls without moving file ownership into the form module.

## Gates still requiring evidence/decision

- Exact form-js package/version, dependency/license acceptance and visible attribution obligations; native-renderer/editor round trip and Svelte/Inertia/mobile lifecycle proof.
- Approved semantics and wording of IP/PWD/Solo Parent/4Ps; default optional/disclosure choices are recommendations, not confirmed institutional policy.
- Field-level staff visibility, retention/export/AI boundaries and designated PublicPolicy coverage. Existing broad intake authority is not automatic authority to read every sensitive declaration.
- Schema inventory and precise bounds before migration; preserve all existing data/protected runtime state.
- Inspect the latest active core source and authority before field migration, including any source-vs-approved-contract discrepancy. Do not revive retired catalog-grade collection or silently remove independently changed field behavior.
- Exact affected editable sheet templates and intended code/full/short bindings require inventory. The founder's long-strand output observation is ground truth; do not rerun simply to contest it or blanket-rewrite released documents.

## Developer-ready data and delivery evidence

No demo account or seeder was created for a planning change. Do not invent credentials or reuse stale public passwords. At implementation completion, add guarded synthetic draft/published samples and recorded answers in an isolated Compose environment; record actual staff/applicant credentials, exact seeder/reset commands, starting state and URLs here. No shared/public reset/reseed is permitted.

Planning validation is recorded at delivery; it is not feature acceptance. All build tasks remain unchecked until exercised evidence exists.

## Planning verification and tracker

- `openspec validate applicant-form-builder-and-published-questions --strict` passed.
- `openspec status --change applicant-form-builder-and-published-questions` reports proposal/design/specs/tasks complete (4/4 artifact groups). All implementation tasks remain unchecked.
- Draft planning issue: https://github.com/daviddatuX25/NEXIAM/issues/59 . It is deliberately not labeled `ready-for-agent`, whose repository meaning is approved implementation; unresolved gates must not be presented as approval.
- Portable document-session prompt written to `/tmp/nexiam-document-submission-planning-handoff.md`. The named session was consulted through its archive, not live-notified.
- No application behavior changed, so no feature/backend/browser acceptance is claimed. No dependency was installed, and no migration, account/seed/reset, deployment or public activation was performed.


## Final scope additions and build order

The founder confirmed the unified canvas/in-place source management after reviewing the ASCII variations. Build source/field contracts first, safe publication second, full-canvas/source CRUD third, native intake fourth, imports/sheets/admission-support integration fifth, then end-to-end proof. These are connected delivery steps, not permission to ship only a supplemental scaffold.

Source changes saved in Manage source are shared catalog revisions. A published application stays pinned until staff explicitly refresh/review and publish its source update; no second editable per-form school list. Core and new answers are one logical contract without copying existing typed core values into generic JSON.

The parallel document session remains independent. Its read-only integration references now resolve unified core/custom field facts; file upload timing/storage/review stays document-owned. Do not change that session's implementation or notification state from this plan.


## Task group 1 gate evidence (2026-10-24; read-only inventory)

### 1.1 — Existing fields, sources and consumers

- `IntakeFieldKey` defines 18 code-owned fields in identity, contact/address, academic-history and program-choice groups. Its protected floor is first/last name, birthdate, sex and first-choice program. The cycle-scoped `IntakeFieldPolicy` controls required/optional/disabled status; it is not a published form definition. `GET /setup/intake-fields` seeds default policy rows, and the current writer has no expected-version receipt or explicit transaction around its successor rows and audit.
- `IntakeFields.svelte` submits every policy row, including `system_mandatory`, while `UpdateIntakeFieldPolicyRequest` allows only institution-required/optional/disabled values. **[INFERENCE]** the ordinary complete-page Save payload is rejected on the protected floor; the existing test covers a mutable field only. The new full-form publication action must replace, not copy, this writer.
- Public Apply retains the native personal, academic, address, program-preference, consent and submit sections. It uses a provider-backed Philippine address control and `sessionStorage` draft recovery with a 15-minute default TTL. A new question added to the persisted form object would be saved there unless explicitly excluded; sensitive-answer draft retention is unresolved.
- The current shared suggestion source has `schools`, `shs`, and `programs` (used as previous-course suggestions). The reviewed static base contains 10 school, 37 SHS and 23 program entries; the seeder appends supplementary school/program records. SHS entries include 21 legacy records and 16 current records (2 tracks and 14 elective clusters). The seeder drops the source JSON keys, categories and provenance, saving only labels and aliases. The public query hashes the label for its row key; the SHS adapter chooses an alias by order to derive the submitted “code.” School custom text and transferee previous-course text remain allowed.
- Public, staff walk-in, staff correction/amendment, applicant correction and import paths currently validate/normalize academic-history values separately. Applicant attempts store school and academic history as strings; imports use `IntakeFieldKey` and cycle policy, not a shared source resolver. There are no current `ApplicationForm`, `PublishedQuestionCatalog`, `ApplicationAnswerFacts` or answer-receipt implementations. The shared source editor/action/page/test files in the working tree are untracked; they are not accepted as completion and remain a separate Setup list, not the required in-workspace builder panel.
- Address remains a protected `AddressProvider`/`PhilippineAddressSelector` control; it is not a managed source and gains no geography CRUD. Program preferences continue to use active `Program.code`, distinct from the `programs` previous-course suggestion list.
- Existing focused evidence targets include `IntakeFieldPolicyTest.php`, `PublicIntakeAuthorityTest.php`, `AdmissionFlowTest.php`, `AdmissionDetailTest.php`, `CorrectionAndKeyLifecycleTest.php`, `RegistrarApplicationLifecycleTest.php`, `ApplicantAccessTest.php`, `ImportTemplateContractTest.php`, `DynamicIngestionPipelineTest.php`, `ApplicationSuggestionListsTest.php` (untracked), `apply-shs-strand-identity.test.ts`, `TemplateShortValueTest.php`, `ResultSheetDataProviderTest.php`, `ApplicantReferenceBindingsTest.php` and `ReportTemplateSetupTest.php`. None was run for this inventory.

### 1.1 — Authority discrepancies recorded, not silently resolved

- D-086’s 2026-10-11 amendment retires catalog-grade intake and requires new ordinary attempts to leave `admission_attempts.gwa` null. Current Apply still displays a required GWA; current request/action changes in the working tree accept and write scalar GWA plus metadata. The parser also maps GWA headers, and staged payloads can retain unrecognized `gwa` values. Historical GWA columns, payload evidence and downstream model bindings remain separate; this form plan does not revive intake GWA.
- The 2026-10-08 D-086 PublicPolicy consent receipt is present on public Apply, using the designated published revision and digest. Staff walk-in and import creation do not record that receipt; no channel-specific exemption or alternate applicant consent source was found. The staff detail query projects consent, but the current `Admission/Show.svelte` does not render the dedicated consent card described by D-086. Resolve before collecting new answers; do not infer consent from staff action or an import label.
- The local synthetic `PublicIntakeConsentDemoSeeder` policy is not institutional approval and includes academic-grade language despite the current D-086 retirement. The current isolated local Compose database has zero institutions and no designated policy rows, so actual PublicPolicy coverage is unverified. `docs/project-context.md` §3.6 also still summarizes the superseded grade-collection decision; D-086’s 2026-10-11 amendment remains authority.
- The founder-reported long-strand sheet output is accepted as ground truth and was not rerun. Static sheet candidates bind `{{strand}}` to raw stored text; `{{strand_or_prev_course_short}}` / `{{history_short}}` are separate short-output fields backed by `TemplateShortValue`’s hard-coded map/derived initials. The seeded `ICAT Results (Word)` asset (`ICAT_MAIN_TEST1`) uses `{{strand}}`; the HTML comparison does too. The local database has zero `result_sheet_templates` and `report_templates` rows, so no static candidate is claimed to be the template used for the founder-observed output. Do not blanket-rewrite full-name bindings or issued artifacts.
- A tested formatter edge remains: `strand_or_prev_course` falls back to `last_school_enrolled` when `strand` is null, but `strand_or_prev_course_short` is computed from `strand` alone and is empty. Preserve school and prior-course meanings as distinct fields when consolidating presentation.
- `ConsultationAdmissionSupportQuery` and `AdmissionInputPayload` are existing downstream consumers; keep their decision formulas unchanged and resolve source identity/presentation separately. Current GWA intake changes would make applicant-entered values available to those consumers and are not approved by this form plan.
- An uncommitted `ConsultationAdmissionSupportQuery` change reads `preferred_strands` from benchmark authoring as an override to `PhilippineDegreeHollandMap`; where values differ, it changes displayed strand-alignment classification. This is separate parallel work, not authorization to alter the form’s decision-support mapping.
- The worktree has parallel edits in the listed intake, suggestion and sheet/support files. Ownership is not inferred. Reviewer consultation flagged removal of `bind:value={form.strand}` in `IntakeCorrectionFields.svelte` (likely losing edits from POST payload; not runtime-tested) and the GWA conflict above. The current user has prompted the parallel session; neither issue is silently overwritten here.
- The uncommitted suggestion-control change removes explicit `role="option"` from suggestion buttons while the updated frontend test still queries options by role. This source/test consistency and accessibility risk was not executed or accepted here.

### 1.2 — Editor evidence and remaining decision

- `system/package.json` contains no form-js dependency. NPM currently publishes `@bpmn-io/form-js-editor@2.1.1` as `latest`; it depends on `@bpmn-io/form-js-viewer@^2.1.1`. The exact v2.1.1 package license is the bpmn.io License. It requires the watermark source not be removed or changed and the watermark remain fully visible and unobscured in the application. GitHub’s Releases “latest” page still points to v2.1.0 although the v2.1.1 tag/package exists. Proposed pin: editor 2.1.1, with lockfile-resolved transitive viewer; this is not yet founder license/dependency acceptance.
- No package was installed and no private editor/native-renderer prototype was run. Protected system/compound elements, schema round-trip restrictions, source-panel return, Svelte teardown, keyboard and mobile proof remain open.

### 1.3–1.5 — Remaining gates

- IP/PWD/Solo Parent/4Ps wording, applicant/dependent subject, purpose, optional/disclosure values, field-level staff visibility, retention/export/AI boundaries and current-policy coverage are not institutionally confirmed. Keep these examples synthetic/private; default sensitive answer visibility closed. No new custom answers may be exposed through generic lookups, exports or Xiam by implication.
- The current authoring schema still needs explicit numeric bounds for field/choice counts, lengths, ranges and condition depth. Preserve exact raw historical strings; only exact, reviewed source mappings may acquire an entry identity. Ambiguous/unknown values remain unresolved. Static seed keys can support reviewed seed mappings, but current saved source rows contain only labels/aliases and the local database has none to inspect.
- Exact live sheet template IDs and intended code/full/approved-short bindings are unavailable from the empty isolated database. The reported long output remains accepted; use the ordinary ResultSheet template workflow after the affected template and intended binding are confirmed.

This inventory used source reads and read-only queries against the isolated local Compose database only. No migrations, seeds, resets, dependency installs, code changes, builds, tests or public-runtime queries were performed by this session. The source and template counts above do not describe any public/live institution.
