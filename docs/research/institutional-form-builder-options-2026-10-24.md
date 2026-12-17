# Institutional form builder options

Research date: 2026-10-24. Status: research recommendation, not dependency approval or implementation authority.

**Final planning successor:** [`applicant-form-builder-and-published-questions`](../../openspec/changes/applicant-form-builder-and-published-questions/proposal.md) now covers the unified full-form canvas, in-place school/strand/previous-course CRUD over existing sources, source identity/validation cleanup and shared sheet/admission-support field contracts. It preserves native public styling, internally pinned publications and separate document ownership. This supersedes supplemental-only editor and separate-core-panel sketches; research remains evidence, not implementation approval.

## Question and recommendation

Can NEXIAM embed a Google Forms-like editor so institutional staff can add applicant questions, including Indigenous Peoples affiliation, PWD, Solo Parent, and 4Ps, and connect answers to document requirements?

Yes: embeddable visual builders exist. Evaluate **bpmn-io/form-js first if its mandatory watermark is acceptable**, and **SurveyJS Creator if paid licensing is acceptable and richer authoring is the priority**. Form.io is a reserve candidate where its authoring breadth justifies the larger configuration/security surface. See the [form-js and Form.io evidence comparison](form-builder-alternatives-evidence-2026-10-24.md) for primary-source links and licensing details.

Do not equate a builder with institutional policy infrastructure or proven scalability. No candidate was installed, benchmarked, security-tested, or integrated with NEXIAM in this research. Findings below are official-documentation/source observations; fit assessments are design judgments.

| Candidate | Authoring/runtime fit | Material tradeoff |
|---|---|---|
| SurveyJS Creator + Form Library | Embedded visual editor, preview, conditional questions; vanilla-JS DOM mounting is available | Creator is commercially licensed; renderer is MIT. No official Svelte package listed. |
| bpmn-io/form-js | Separate embedded editor/viewer, JSON definitions, FEEL conditions; standalone without a Camunda engine | bpmn.io license has a mandatory visible-watermark clause; not plain MIT. Svelte requires lifecycle integration. |
| @formio/js | Embedded builder/renderer with JSON definitions and broad conditional/logic features | SDK is MIT, but Form.io server/platform licensing is separate; constrain author-supplied JavaScript and HTML. |
| JSON Forms | JSON Schema-driven renderer and visibility rules | Not a verified complete staff authoring solution; no official Svelte binding listed. |
| moalamri/svelte-form-builder | Native Svelte 5 visual-builder project, MIT | Upstream warns of changing APIs; conditional-logic authoring was not established. |
| SvelteForms | Visual generator exporting SvelteKit/Superforms/Zod source | Developer code generation, not the demonstrated embedded runtime authoring needed here. |

Both shortlisted builders serialize vendor-specific form models. form-js validates its form model against JSON Schema Draft 07; that does not mean its saved forms are interchangeable with JSON Forms or SurveyJS. Its FEEL expressions also need an explicit server-validation plan: use an allowed subset or separately evaluate a compatible runtime, rather than assuming PHP can interpret every expression.

## Verified local constraints

`system/package.json` specifies Svelte ^5.51.3, @inertiajs/svelte ^3.6.1, TypeScript ~5.9.3 and Vite ^7.0.7. This is not a React or SvelteKit frontend. Backend authority remains the existing Laravel application and GF-21 CapabilityAuthorizer.

Existing modules:

- `system/app/Models/Foundation/IntakeFieldKey.php`: code-owned core field registry, including immutable system-mandatory identity/program-choice fields; no supplemental status fields in this enum.
- `system/app/Models/Foundation/IntakeRequirement.php`: existing document/container catalog, active state, mandatory state and track applicability.
- `system/app/Admission/Queries/IntakeRequirementsForApplicantQuery.php`: public requirements filtered by new/transferee applicant type.
- `system/app/Admission/Actions/InitializeAttemptRequirementSet.php`: staff-authorized, idempotent checklist snapshot from active requirements for a resolved track.
- `system/app/Admission/Support/AttemptRequirementChecklistBoundary.php`: current-set checks consider applicant track and forbid normal evidence changes after confirmed clearance.
- `openspec/changes/dynamic-ingestion-and-field-policy/design.md`: existing design explicitly excludes user-defined fields; extending this needs a dedicated traced OpenSpec change.

## SurveyJS Creator and Form Library

### Verified capabilities

Survey Creator is an embeddable visual drag-and-drop editor. It generates SurveyJS JSON definitions covering pages, questions, layouts, validation, logic and appearance. It supports conditional visibility, branching, calculated values, preview and controlled authoring through toolbox/property-grid/tab restrictions. Official packages cover React, Angular, Vue and plain JavaScript, not Svelte. [S1]

The plain-JavaScript package mounts into a supplied DOM element, accepts an existing JSON definition, and exposes a save callback. Integration with a Svelte-owned mount element is a plausible approach, not a verified NEXIAM integration; mount/dispose and repeated Inertia navigation must be exercised. [S2]

Definitions and responses are separate JSON objects. Storage, authentication, authorization and application endpoints are supplied by the host backend. SurveyJS does not supply a production-ready Laravel admissions backend. [S3]

Conditional expressions are a SurveyJS-specific feature. JSON serialization alone does not make these definitions standard JSON Schema or automatically interchangeable with other builders. [S4]

### Licensing

The Form Library renderer is MIT-licensed. Survey Creator, PDF Generator and Dashboard are proprietary products requiring developer licenses. The official licensing page states a perpetual right to received versions, an initial 12-month update/support period, no per-end-user charge, and restrictions including competing development tools. Verify the EULA against the intended distribution before procurement; the marketing label “open-source form builder” must not be read as an MIT license for Creator. Prices are changeable; consult the live pricing page rather than treating this note as a quote. [S1, S5]

### Laravel validation implications

SurveyJS offers a TypeScript backend service using `survey-core` for schema and response validation. Its optional PDF/AI extraction features are not needed for this use case. This is evidence of a server validation route, not a recommendation to add another runtime immediately. [S6]

For NEXIAM, choose explicitly between:

1. A restricted supported schema/logic subset that Laravel can authoritatively validate and evaluate; reject unsupported properties server-side at publication.
2. Broader SurveyJS semantics with a pinned internal validation runtime, while Laravel retains authorization, document rules and persistence.

Do not silently accept the complete expression language in the editor and then validate only a few unrelated PHP rules. Likewise, calling a browser-driven server validation hook is not sufficient protection against requests that bypass the browser.

### Assessment

Strong candidate for the requested staff authoring experience. Costs: commercial Creator licensing, an imperative Svelte adapter, vendor-specific schema and disciplined backend-validation integration. No throughput or accessibility conformance claim was verified.

## Svelte-native and adjacent options

### moalamri/svelte-form-builder

The upstream project identifies itself as a Svelte 5 drag-and-drop builder under MIT. Its README explicitly warns that it is under active development and may change. Documented field types are text input, checkbox, radio and textarea; title/divider are available and containers are marked forthcoming. A conditional-logic authoring system and production backend contract were not established from the inspected documentation. [S7, S8]

Assessment: useful reference or prototype candidate, not the current first choice for long-lived institutional policy authoring. Native Svelte compatibility does not compensate by itself for missing verified behavior.

### SvelteForms

The official site describes a visual generator that exports SvelteKit routes, Superforms/Zod validation and server actions. It requires SvelteKit 2, Superforms v2, Svelte 5 and Zod 3. [S9]

Assessment: developer scaffolding, not a demonstrated drop-in runtime editor for NEXIAM staff. NEXIAM uses Inertia/Laravel rather than SvelteKit server actions. Avoid selecting it just because its name includes Svelte.

### JSON Forms

The official project provides JSON Schema-driven rendering, validation and rule-based visibility, with React, Angular and Vue bindings. Its core is framework-independent JavaScript; an official Svelte binding is not listed. The repository license is MIT. [S10, S11]

Assessment: relevant if standard JSON Schema interoperability is the priority. The inspected core documentation does not establish a complete Google Forms-like authoring editor, and Svelte rendering work remains. Do not confuse a schema renderer with the required staff builder.

## Proposed integration contract — design judgment

Use a library to buy staff authoring capability, not to replace admissions authority or the established public application renderer.

- Keep identity, authentication, applicant type and program choices on the existing code-owned contract. Start with a supplemental application section rather than replacing the entire form.
- Give supplemental fields immutable internal IDs and choice IDs, separate from editable labels. Store answers against the admission attempt and published form version.
- Retain vendor JSON for editing/layout, but maintain an explicit mapping to NEXIAM's supported fields. Document migration/export semantics; arbitrary JSON is not a portability guarantee.
- Publish immutable versions per institution/cycle. Use separate drafts, publish authorization and stale-edit conflict detection. A builder's autosave must never publish policy automatically.
- Reserve stable field/choice references for later document-domain rules. Their editing, evaluation and checklist consequences are outside the form-builder cut.
- Separate conditional question visibility from document applicability and clearance-blocking policy. A self-reported status is not a verified status.
- Do not infer mutually exclusive statuses: an applicant can be both PWD and a member of a 4Ps household. Do not interpret omitted answers as No.
- Restrict both the editor UI and the saved schema on the server. Disable arbitrary scripts, custom executable components, arbitrary HTML, external data URLs and external uploads unless separately designed and authorized.
- Keep uploaded documents in the existing protected storage and verification lifecycle. A generic upload question must not bypass evidence authorization or retention.
- Sensitive answers must not automatically enter exports, AI/provider context or shared projections. Define disclosure wording, access and retention before publication.
- Changed status answers require reviewed checklist reconciliation where obligations/evidence change. Preserve historical evidence and confirmed-clearance protection.

## Evaluation gate before choosing a dependency

A throwaway, isolated proof should compare the shortlisted editors against the same scenario:

1. Staff creates four independent status questions and a conditional follow-up.
2. Publish version 1; enter synthetic Yes/No/unanswered combinations; compare browser validation with direct server submissions.
3. Map an affirmative answer to an existing synthetic document requirement; prove applicant preview and staff checklist agree, including overlap/deduplication.
4. Change a label without losing answers or document mappings; publish version 2 without rewriting a version-1 application.
5. Correct an answer after checklist creation without silently deleting verification history or changing confirmed clearance.
6. Exercise keyboard authoring, non-drag alternatives, applicant mobile layout and repeated Inertia navigation; observe lifecycle cleanup.
7. Record actual editor/runtime bundle additions, initialization behavior on a representative mobile device, large-form behavior and backend validation cost. Lazy-load the editor only in authorized Setup, not every applicant request.
8. Reject unsupported schema properties and hostile direct submissions. Confirm no unintended external requests contain applicant data.

These are proposed checks, not completed verification. No dependencies or application code were changed.

## Primary sources

- S1: Survey Creator overview: https://surveyjs.io/survey-creator/documentation/overview
- S2: Plain-JavaScript integration: https://surveyjs.io/survey-creator/documentation/get-started-html-css-javascript
- S3: Backend integration: https://surveyjs.io/documentation/backend-integration
- S4: Conditional logic: https://surveyjs.io/form-library/documentation/design-survey/conditional-logic
- S5: Licensing: https://surveyjs.io/licensing ; pricing: https://surveyjs.io/pricing
- S6: Official backend validation service (linked former repository URL resolves to surveyjs-server): https://github.com/surveyjs/surveyjs-json-schema-validator
- S7: Svelte 5 builder source and README: https://github.com/moalamri/svelte-form-builder
- S8: Svelte builder MIT license: https://raw.githubusercontent.com/moalamri/svelte-form-builder/main/LICENSE
- S9: SvelteForms scope and generated stack: https://svelteforms.com/
- S10: JSON Forms capabilities/frameworks: https://jsonforms.io/
- S11: JSON Forms MIT license: https://raw.githubusercontent.com/eclipsesource/jsonforms/master/LICENSE

## Cross-session planning alignment — 2026-10-24

Related OMP session: `01a16c37-d1e4-759e-b88e-cdf67a3877e9` (document requirement status/card planning). Its archived substantive messages were read for this alignment; this note does not modify or notify that session.

- Founder clarified in the form-builder discussion: adopt the library rather than imitate its editor; defer answer-to-document connections to the Document Requirements domain and its existing management interface.
- Final form-builder scope: one full application canvas at `/setup/intake-fields`, including existing protected core/control groups and institution-defined fields. Source-aware panels expose in-place managed-source CRUD through shared Actions; native Preview/Save/Publish remain, no separate form/version management. Public/staff/portal/import/sheet/support consumers share explicit field/source/presentation contracts.
- The related session discusses stronger page-sheet requirement cards/status/selection and separately proposes digital-copy upload, physical/digital channels, opening stage and required-by timing. These remain document-domain planning, not features to add through the generic form builder.
- Shared seam: immutable supplemental field/choice IDs, published definition versions and scoped answers. Later Document Requirements applicability may reference those IDs; no duplicate question editor or form-owned document policy.
- An eventual generic file field must not bypass document storage, submission, review or clearance rules. Keep document uploads out of the initial supplemental-field palette.
- Preserve the distinction between digital-copy receipt/review, any required physical verification and final requirement satisfaction. Exact physical-original obligations, timing, channels and defaults require institution-specific approved policy; the related session's broad legal assertions were not independently verified here.
- Interface sketches are conceptual, not exact third-party editor capabilities or implemented routes. Adoption still needs a Svelte/mobile lifecycle proof and acceptance of the mandatory bpmn.io watermark.
- Returned document-side decision is in `document-submission-foundation-plan-2026-10-24.md` §0: reserve Documents & Attachments below application questions and above consent/Submit, supplied by the document projection; no upload element in form-js.

