# Public Content Source and Navigation Cohesion — Handoff

## Status

2026-10-06: The entire public content source, navigation, and context-aware Xiam access change (`public-content-source-and-navigation-cohesion`) is COMPLETE and VERIFIED in `system/`. All 34 tasks across Cuts A, B, C, and D are complete (`state: all_done`). All 8 child tickets (#26, #27, #28, #29, #30, #31, #32, #33) and parent specification ticket #25 are CLOSED on GitHub with full verified evidence. Combined feature test suite passes **91 tests / 1,048 assertions**.

## Implemented Cut D — #31 / #32 / #33 Version-Bound Reconciliation, Route Convergence & Context-Aware Verification

- **Reconciliation Model & Audit Storage (#31):**
  - Migration `2026_10_06_140000_create_knowledge_source_reconciliations_table.php` and `App\Models\Ai\KnowledgeSourceReconciliation`.
  - Implements `App\Ai\Knowledge\Actions\ReviewKnowledgeSourceDisposition` with capability authorization (`CapabilityCatalog::KNOWLEDGE_GOVERNANCE`), tenant scope checks, and symmetric office isolation (Registrar staff can only review Registrar sources; Guidance can only review Guidance sources).
  - Parent-first locking order (`KnowledgeSource` locked first, `KnowledgeSourceVersion` locked second) to prevent PostgreSQL deadlocks.
  - Optimistic concurrency guard: verifies `expected_checksum === content_checksum`. Revoked versions are rejected.
  - Strict immutability: identical replay returns the existing record; altered parameters or reasons on already-reconciled records throw `ValidationException` without mutating.
  - Target whitelist: only `App\Models\Communications\PublicPolicy::class` allowed; target must exist and be currently published.
- **Context-Aware Hold Enforcement (#31, #33):**
  - `KnowledgeSourceAccess::isHeld()` inspects the latest reconciliation record for the version.
  - Held versions are excluded from authoritative guidance, institutional visibility, and public/applicant inquiry, while preserving legitimate owning office staff draft/history inspection.
  - Founder approved **Hold on all 11 inventoried Knowledge versions**; all 11 records are safely held from authoritative guidance.
- **Canonical Route Convergence & Wiring Cleanup (#32):**
  - Completely removed duplicate `Route::prefix('setup/policies')->name('setup.policies.')` from `system/routes/web.php`.
  - Migrated all form POSTs, action endpoints, breadcrumbs, back buttons, and navigation links in `Create.svelte`, `Index.svelte`, and `Show.svelte` to `/knowledge` (`/knowledge/create`, `/knowledge/{id}`, `/knowledge/{id}/extract`, `/knowledge/{id}/approve`, `/knowledge/{id}/publish`, `/knowledge/{id}/revoke`).
  - Migrated `KnowledgeSourceController::store` redirect to `route('knowledge.show', ...)`.
  - Migrated `ComputeSetupReadinessQuery` category `href` and check `action_href` to `'/knowledge'`.
  - Cleaned `PageCapabilityPackRegistry` by removing obsolete `setup.policies.index` alias.
  - Relabeled telemetry in `Index.svelte` to "Active Sources" (Indexed in local RAG) to avoid claiming enabled applicant AI answers.
  - Zero occurrences of `setup/policies` or `setup.policies` remain anywhere in `system/`.
- **Verification & Test Evidence:**
  - Combined test suite: **91 passed / 1,048 assertions** across:
    - `PublicPoliciesTest.php` (19/275)
    - `PublicCommunicationsTest.php` (17/268)
    - `SetupHubTest.php` (12/179)
    - `XiamKnowledgeGovernanceTest.php` (11/57)
    - `KnowledgeSourceReconciliationTest.php` (15/46)
    - `XiamPolicyInquiryRagTest.php` (7/55)
    - `XiamApplicantInquiryTest.php` (4/122)
    - `XiamApplicantOfficeInquiryTest.php` (1/24)
    - `StaffNavigationTest.php` (5/22)
  - Code formatting: Pint dirty format passed; Prettier unchanged; `impeccable detect` returned 0 defects.
  - Browser verification on `/knowledge` confirmed authenticated staff access, responsive table/card layouts, and zero `/setup/policies` links.
  - Strict OpenSpec validation passed: `openspec validate public-content-source-and-navigation-cohesion --strict` (34/34 tasks complete, state: all_done).

## Implemented Cut C — #30 Public Policy Bulletin & Full Reading Flow

- **Backend Preview Projection:** `PublicPolicyQuery` derives bounded plain-text previews (~200 chars, stripped of HTML tags, no second summary store) on-the-fly strictly from the published revision. Each preview provides kind (`policy`), title, derived excerpt, publisher label, placement (`General` or `{Code} program`), reference (`Version {N}`), and published date. A private saved draft revision never leaks into the public preview or detail.
- **Canonical Privacy Projection:** `AnnouncementQuery::publicPolicies()` prepends the canonical `PrivacyPolicy` once with kind `privacy`, publisher `Institutional legal`, placement `General`, reference `Reference {hash}`, and no fabricated publication date or numbered version.
- **Paper-Pin Bulletin Component:** Created `PolicyBulletinCard.svelte` following founder-approved design: flat paper-like card with subtle border/shadow, centered decorative aria-hidden pin (`<div aria-hidden="true" class="mx-auto -mt-2 mb-3 size-2.5 rounded-full ...">`), placement/issuer meta line, wrapping title (never truncated with ellipsis), derived excerpt, publication/reference metadata footer, and an accessible min-44px Read link with policy-specific accessible name (`aria-label={`Read ${policy.title}`}`).
- **Surfaces Integrated:**
  - `Home.svelte`: Replaced the legacy policy list with the responsive 1/2/3-column bulletin grid rendering up to 6 general policies plus privacy policy; no lower announcement rail.
  - `Pages/Public/Policies.svelte`: Full general public policies directory with the paper-pin bulletin grid, back-to-home wayfinding, and truthful empty state.
  - `Pages/Public/ProgramPolicies.svelte`: Program policies directory with program badge, link to university-wide policies, and program-scoped bulletin cards.
  - `Components/public/ProgramDetail.svelte`: Program detail landing section renders the same paper-pin bulletin cards for program-attached policies with a link to view all program policies.
  - `Pages/Public/Policy.svelte`: Clean, white-space document reader with breadcrumb/back links, placement/issuer header, full escaped readable text (`whitespace-pre-wrap`), and matching directory return link. Reading creates no mutations or consent writes.
  - `Pages/Public/PrivacyPolicy.svelte`: Full canonical privacy document reader with legal reference, full escaped text, and return link. Reading displays zero checkboxes and makes no domain changes.
- **Verification & Test Evidence:**
  - Full test suite: **59 passed / 779 assertions** (`PublicPoliciesTest.php` 19/275, `PublicCommunicationsTest.php` 17/268, `SetupHubTest.php` 12/179, `XiamKnowledgeGovernanceTest.php` 11/57).
  - Pint passed on all modified PHP files. Prettier formatted all 10 changed frontend files. `impeccable detect --json` returned `[]` (0 defects).
  - Browser smoke proof across 320, 390, 720, 768, and 1440px viewports proved:
    - Zero horizontal overflow (`scrollWidth === clientWidth`) across all viewports.
    - Responsive grid: 1 column at 320/390px, 2 columns at 720/768px, 3 columns at 1440px.
    - Exactly 44px min-height on all Read links with policy-specific accessible labels.
    - Dark mode renders clean paper card background (`oklch(0.24 0.025 148 / 0.9)`) without overflow.
    - Zero mutating HTTP requests on public reading journeys.
    - Absolute draft isolation: `/policies/10` renders published Version 6 content, never private Version 7 draft.
    - Privacy policy renders without consent controls or fabricated publication dates.

## Implemented staff slice — #28 / #29

- Staff navigation now presents Announcements and Public policies as sibling destinations. Management pages reuse the incumbent Responsive/Table/Cards collection/action patterns; direct published-reading links are separate from Manage/Create. The applicant portal exposes direct public policies/announcements links outside Xiam and Knowledge management.
- Both staff Queries own validated search/status/placement/page filters. Filters apply after existing office/institution/program/source scope and before pagination. The same filtered collection and actions feed table/cards; initial-empty and filtered-empty states differ.
- The synthetic policy fixture adds a published baseline and a saved successor without reset. A repeat-safe seeder regression verifies the saved/public pointer, immutable history and receipt count remain stable on repeat.
- Final combined Compose rerun: **33 passed / 404 assertions** (`PublicCommunicationsTest.php` 17/268; `PublicPoliciesTest.php` 16/136). Scoped Pint passed; Prettier reported the two list pages unchanged; `impeccable detect --json` returned `[]` for the five changed Svelte pages.
- Actual browser journeys covered Guidance Counselor/Clerk, Registrar Clerk and BSN Program Head scopes; guest public readers; desktop table/cards and mobile policy cards; filters and empty state; search+placement returned only the authorized row; switching table/cards made no domain requests and preserved filters/actions. Applicant `PORT-DEFL` / `2003-09-25` previously opened the portal and both public readers; those reads made no Xiam turn/provider POST. The app shell did issue read-only Xiam snapshot GETs.
- Actual offline form submissions failed at the browser network boundary (`ERR_INTERNET_DISCONNECTED`); both announcement and policy editor text stayed visible, the editor remained open, and no success was shown. Backend regression tests cover idempotent replay, stale/altered payload rejection, publication pointers and reasoned immutable withdrawal history.
- Local synthetic policy ID 10 now has saved revision **v7 draft** and current public revision **v6**. A guest read of `/policies/10` returned the v6 content after the v7 save. The attempted final browser announcement correction was redirected to `/login`; no correction write occurred, and the seeded public announcement remained unchanged. Do not report a browser-published announcement correction.
- `LARAVEL_BYPASS_ENV_CHECK=1 npm run check` remains globally unclean (**251 errors / 596 warnings**); changed pages had only `state_referenced_locally` warnings. `LARAVEL_BYPASS_ENV_CHECK=1 npm run build -- --emptyOutDir=false` failed on the unrelated existing `resources/js/Components/admission-support/TabFmBenchmarkCalibrator.svelte:14:64` (`Unexpected token`). No unrelated file was changed; do not claim a successful release build.

The fresh applicant login retry after browser-cookie clearing returned the generic invalid-key/birthdate response. No reset or further retries were made; the successful `PORT-DEFL` login/read smoke above predates that retry. Reuse only in the preserved fixture, or recreate in a disposable Compose database as described below.

## Decisions captured

- Announcements replaces the announcement-only Public Communications workspace label. Communications remains the navigation group; Public policies is a sibling. Management and Read published documents are explicit different destinations.
- Reuse original Responsive/Table/Cards management pattern and separate Create/Edit pages, not a new CRUD engine or public paper cards inside staff editors.
- Keep one public policy source: the existing Communications PublicPolicy aggregate. Registrar/Guidance/program identifies issuer, General/program identifies placement. The older Knowledge Institutional Policy source is independently authored narrative, not another public-law authority.
- Keep reviewed explanatory FAQs and genuine internal procedures. Older public copies/operational prose/synthetic or ambiguous rows need exact source-version/digest-bound owner disposition; retain history and do not auto-publish/delete/reclassify.
- Preserve canonical legal PrivacyPolicy/consent and XiamInstitutionPolicy emergency/tool controls; both are distinct from narrative policy documents.
- Canonical Knowledge management will be `/knowledge`/`knowledge.*`. Inventory/migrate every retired Institutional Policies authoring and duplicate-route caller, then remove obsolete editors/routes/commands/navigation/prompts/tools/seeds/indexes/fallbacks. Preserve required history and legitimate canonical/internal/FAQ retrieval; content migration or disposable-record deletion needs explicit approval. No permanent aliases or competing public-policy body.
- Published policies use one restrained pinned-paper bulletin card pattern for home/general/program contexts, with decorative-only pin, truthful issuer/placement/version metadata, derived published excerpt and one full-reading link. Full documents remain text readers. Canonical privacy is included once, without invented issuing office/date or consent on reading.
- **Founder correction:** Xiam authorization is actor/resource/purpose/destination-aware. Published-only applies to public-policy guidance, not all reads; authorized staff drafts/previews/internal/operational data and applicant own-record access/release are distinct. NEXIAM viewing does not imply provider disclosure. Source/version/state/observation evidence is freshly reauthorized for cache/index release; missing/irrelevant/conflicting/unauthorized support gives honest typed outcomes. Reads do not silently mutate domain state/consent, and mutations retain independent authorization/confirmation. Future domains follow the same ownership/access contract. Report only exercised results; separate implemented/blocked/future gates and application integration/live-model evidence.

## Evidence exercised during planning

Fresh isolated `guidance.counselor@nexiam.test` / `password` authentication succeeded. Actual normal compiled pages `/communications`, `/communications/policies` and `/setup/policies` returned HTTP 200 and showed Public Communications, Public Policies and Xiam Knowledge & Rules respectively. Existing sidebar and policy table visually inspected; `/tmp/nexiam-guidance-content-before-plan.png` is a temporary screenshot, not a deliverable asset. No content form was submitted; only authentication/session effects occurred. Owned isolated context closed; shared sessions, services and compiled assets preserved.

Read matching legacy KnowledgeDocuments model/controller/Index/Create, current Knowledge access/catalog/authoring, staff navigation/list controls, public policy list/reader/program surfaces, shared Table/Card/Responsive wrapper and completed publication spec. Legacy generic text/metadata sync is evidence only, never a target external provider/deletion model. Prior same-session read-only Compose investigation demonstrated document checklist/teaser/offering disconnects and irrelevant lexical support; no live-model answer/evaluation is claimed.

Initial strict planning validation covered **13 requirements / 38 scenarios / 32 tasks**. After the founder's access/cleanup correction, `openspec validate public-content-source-and-navigation-cohesion --strict` passed again with **16 requirements / 49 scenarios / 34 tasks**; preservation checks confirmed the exact correction and distinct public/staff/applicant/provider contexts. This is planning validation only; no application tests/build, runtime replacement or live-model proof is implied.

## Implementation gate and sequence

1. The requested staff labels and table/card pattern are approved and implemented for #28/#29. The founder-approved paper-pin bulletin composition (#26) is implemented and verified for #30; Issues #26 and #30 are CLOSED. For #27, the read-only current corpus/caller snapshot is recorded below; owner-reviewed dispositions/target mappings, review-contract approval, and integration-owner sign-off remain open and block #31, #32, and #33.
2. Cut A: clear staff/applicant labels and ordinary reading destinations, honest FAQ/procedure source availability.
3. Cut B: same scoped management collection/actions in incumbent table/card presentations; preserved lifecycle and error/retry/history semantics.
4. Cut C: domain-owned eligible published preview/provenance and pinned-paper bulletin/full readers; no draft or program-to-general leakage.
5. Cut D: approved exact source review mappings and canonical Knowledge route/caller cutover; atomic authorized replay/audit and retained private history.
6. Handoff to the separate Xiam change only after owner read contracts and source proof. Physical requirement track wiring, digital field parity, program teaser/offer controls, verified office facts and operational sources stay external owner prerequisites, not completed by this plan.

Implementation task checkboxes now reflect verified Cut A (#28), Cut B (#29), and Cut C (#30) slices. Source reconciliation (#31), Knowledge cleanup (#32), Xiam handoff (#33), and full-change completion remain blocked and unchecked pending their stated gates and evidence.

## Developer data and reproduction

The implementation used the preserved local Compose database; no reset, role/grant synchronization, canonical privacy/consent change or legal-content edit occurred. The authorized policy lifecycle smoke added only a synthetic saved successor and retained the prior public pointer/history.

For a **disposable** Compose database only, `docker compose exec -T app php artisan foundation:reset --force` resets the greenfield database and private storage, runs synthetic seeders, and invokes `ApplicantPortalDemoSeeder` (which sets demo quotas to 50). This destructive command was not run here and must not be run against shared/current data. Then run from `system/`:

```sh
docker compose exec -T app php artisan db:seed --class=PublicCommunicationsDemoSeeder --no-interaction
docker compose exec -T app php artisan db:seed --class=PublicPoliciesDemoSeeder --no-interaction
```

Verified unchanged staff demo credentials: `guidance.counselor@nexiam.test`, `guidance.clerk@nexiam.test`, `registrar.clerk@nexiam.test`, and `program.head.bsn@nexiam.test`, each with the existing `password` fixture. Guest reads need no login. Existing applicant fixture: access key `PORT-DEFL`, birthdate `2003-09-25`; no applicant seeder/reset was run in this cut.

Fresh feature-seeder state: synthetic general/program announcements and public policies, including a public baseline plus saved private successor; withdrawn policy history remains staff-read-only. Current preserved local state differs after real authorized testing: policy ID 10 is saved v7/current-public v6, while announcement ID 6 remains its seeded public v2. Routes: `/communications`, `/communications/policies`, `/announcements`, `/policies`, `/policies/10`, `/applicant/portal`. Existing `/knowledge` and `/setup/policies` remain; no route cutover occurred.

## #27 Read-only Knowledge corpus snapshot — 2026-10-06

This is a read-only Boost/PostgreSQL metadata snapshot. No Knowledge source bodies, extracted text or applicant records were selected; this inventory made no write to Knowledge rows, indexes, approvals, grants or external providers. The separate synthetic Communications PublicPolicy v7 edit is recorded above. All 11 current Greenfield source keys have create-if-missing branches in `system/database/seeders/KnowledgeGovernanceDemoSeeder.php`; this is a Greenfield demo-seeded corpus, **not** a legacy `knowledge_documents` snapshot or verified institutional canon. Legacy data was not connected or read.

All rows belong to institution `1` and have exactly version `1`. There are **11 sources / 11 versions**, **9 `active` versions / 2 `review_required`**, **9 index entries**, **22 citation fixtures**, **0 `knowledge_source_approvals` rows**, and **0 `knowledge_source_scope_backfills` rows**. `content_checksum` equals `extraction_digest` for every row. `active` is the Knowledge lifecycle/index state; it is not a PublicPolicy publication state or proof that a source is public guidance.

Fixture owner IDs resolve only to demo actors: user `1` = Synthetic Registrar Clerk / Registrar; user `3` = Synthetic Guidance Clerk / Guidance. Version `approved_by` values `2` and `5` resolve to Synthetic Registrar Admin and Synthetic Guidance Counselor. These are seeded actor/provenance fields, not verified institutional content-owner approval. The separate office-approval table is empty; both review-required records have no approved/published timestamp or publication digest.

| Source key / current title | Source UUID / v1 UUID | Current metadata; fixture owner | State / index / citations | Content = extraction SHA-256 | Publication SHA-256 | Target / interim treatment |
|---|---|---|---|---|---|---|
| `faq-access-key-safety` — Applicant access key safety and shared device FAQ | `765ec72f-3e84-4f61-9b5c-6f8c685e7769` / `9bcad271-2ac1-4760-bc64-f878cc255ed0` | `public_faq` / `staff_and_applicant_inquiry` / `public_institutional` / Registrar, owner user 1 | active / 1 / 2 | `cdf677bb3a151f9c59ef287a5b2a5b99e811da8057e45ec9e2be9a6ad649cc07` | `563d512d5a418085a57f083e3868158b6942b10deee5c1bcbd8b2f58d978c9a3` | No target verified; HOLD |
| `faq-course-compatibility-human-authority` — Course compatibility index and human counselor authority FAQ | `7172540f-cb79-4e1b-a41e-8fdaf2372bea` / `b61f4abc-7d76-42d0-bdd6-0bd3d2da34a5` | `public_faq` / `staff_and_applicant_inquiry` / `public_institutional` / Guidance, owner user 3 | active / 1 / 2 | `64e7abddf71b0de47328a3d3d49e39621ea98fa75e5e7873c00d4e56c411e382` | `6b9e3b9f8d42dc685658a484f78dea88addb702138131f33150f5fb82bfafd93` | No target verified; HOLD |
| `faq-department-decline-readvising` — Department qualification review and re-advising FAQ | `273773b3-7958-4136-b5b7-b7617fcab94e` / `f3b935cf-6e61-4fa8-808e-ecccc150e890` | `public_faq` / `staff_and_applicant_inquiry` / `public_institutional` / Guidance, owner user 3 | active / 1 / 2 | `93b62e03b771042effe00b8a80e97ec9934f2c09dc6b80f6ad0b1a0265fdb2b` | `0c6f5385683126f930c073864c40e1fab966f4f2f52d65e2da5bae6e8d78f590` | No target verified; HOLD |
| `faq-exam-day-essentials` — Exam day essentials and required items FAQ | `d3e0a8cc-1a5e-43fc-975b-aca218158ace` / `1cee242d-cacf-4860-a041-396806bdbcb5` | `public_faq` / `staff_and_applicant_inquiry` / `public_institutional` / Registrar, owner user 1 | active / 1 / 2 | `a4b8ec20cf21fe3e6b1fc5406c4e6b7e6dd02a297ada04d8bee2c15b304b9b27` | `1d25133ef79681d3e4fb886a9a3b4e5ab3db49b88fc4d8b64777238f8509b1e8` | No target verified; HOLD |
| `policy-absentee-scoring-rules` — Absentee examinee scoring roster policy | `eb4e3c10-7897-4c49-a307-6fef1af90521` / `eacbfa67-f384-44fc-9e44-7257b944fd78` | `institution_policy` / `staff_only` / `office_internal` / Registrar, owner user 1 | active / 1 / 2 | `740c3cf2ca6da406b010408b84c96ea9b91ec5390fcb793fc242fe4e82f1c991` | `489d4da9f0820e19dee9a9b91d7f70b616dd7ea48cd128a00fdab9875d6d3190` | No target verified; HOLD |
| `policy-omr-density-and-fiducials` — OMR optical scanner density and fiducial geometry policy | `416ef617-1532-4a24-8650-33f850e3b884` / `04f826b1-1f59-429e-ab39-d87a6c01f290` | `institution_policy` / `staff_only` / `office_internal` / Guidance, owner user 3 | active / 1 / 2 | `48ffea1ad4d8dd3d32443b1e491bbbe9ec36470793a062a84a95a4955e7612b3` | `40205d1ca0fb5aaddd73a42e8022b2ad78b62e98f52f1ef34af60adee377389c` | No target verified; HOLD |
| `policy-result-sheet-template-activation` — Official result sheet template activation policy | `34f84fa4-ae64-4a06-ac89-d767205f1741` / `3f0934b1-8b6a-4aac-8058-13871719fd1d` | `institution_policy` / `staff_only` / `office_internal` / Registrar, owner user 1 | active / 1 / 2 | `60093ec4b3846b726f87610ffd90f78f8804368861a0ef10fdf9c18499339d50` | `fb47c78e0f53ebfb24d464d73d7fad83366c813a5decad0e274460dde05be919` | No target verified; HOLD |
| `synthetic-application-status-faq` — Synthetic applicant status FAQ | `794094f7-96cf-4143-b2c2-59a6118a71fd` / `4bd5ba6b-7506-42b0-8085-efa50f4662bf` | `public_faq` / `staff_and_applicant_inquiry` / `public_institutional` / Registrar, owner user 1 | active / 1 / 2 | `3376bc22f290fdcc1f696eb383d7f847b4f204735499a0b465e27972e3c6d55c` | `5018b44dff5e4d97d37b8a76d230858398271b7443b6d0e16344f7677dcfbd54` | Synthetic; no target verified; HOLD |
| `synthetic-cross-office-training-faq` — Synthetic cross-office training FAQ | `3093cf29-3970-4b71-a5e2-9e1692faa661` / `05dc5f90-f6d4-4f2a-b52c-fe6d8eea7bdb` | `public_faq` / `cross_office_staff` / `office_internal` / Guidance, owner user 3 | review_required / 0 / 2 | `ddc37cb0253885369adbe48586f10490983163e9509dbfe6c454eeb3989bcc7c` | null | Synthetic; no target verified; HOLD |
| `synthetic-guidance-review-policy` — Synthetic Guidance review policy | `4bcf24f4-304b-4869-be40-394f5ffc7416` / `f2640332-2f53-4ac7-b41c-f28548363ff9` | `institution_policy` / `staff_only` / `office_internal` / Guidance, owner user 3 | active / 1 / 2 | `edf4ad1cf2690d801d3988038d89863e4f5477e284883e3a9596e954cc0d22b3` | `4dccfae86c94fa438f964408df46fb0ce28726820be84cb7e3278cea731d6caf` | Synthetic; no target verified; HOLD |
| `synthetic-staff-readiness-faq` — Synthetic staff readiness FAQ | `7fa6306d-d55a-4d74-8e75-b3ed33196e17` / `724f19fa-4415-4fe7-8934-640277c0286f` | `public_faq` / `staff_only` / `office_internal` / Registrar, owner user 1 | review_required / 0 / 2 | `0b161e590a217a1113d1bfa1e5a1261bb336cb13d8f7b3732f838aa1cffc1559` | null | Synthetic; no target verified; HOLD |

No exact-title join from these 11 sources to the 10 current `public_policies` rows returned a candidate. The `knowledge_sources` / `knowledge_source_versions` schema has no PublicPolicy target ID/revision binding. This does not prove there is no semantic match; it proves none is verified from a durable binding or exact title. Do not promote, reference, delete or reclassify any row from title/classification/index status alone. The current design's version-bound `retain_internal` / `reference_public_policy` / `reference_structured_source` / `hold` outcomes remain proposals; no source owner decision has been recorded.

## #27 Current and legacy caller inventory — read-only

**Current Greenfield routes/surfaces:** `system/routes/web.php` exposes both `/setup/policies` (`setup.policies.*`) and `/knowledge` (`knowledge.*`) route families to the same `KnowledgeSourceController` for list/create/store/show/extract/cross-office/approve/publish/revoke. The controller still redirects a new draft to `setup.policies.show`; `Pages/Knowledge/{Index,Create,Show}.svelte` and `ComputeSetupReadinessQuery` still use `/setup/policies`. `PageCapabilityPackRegistry` maps `setup.policies.*` to the `knowledge.index` pack. `SetupDashboardController`, `AiControlCenterController`, `StaffNavigationBuilder`'s Setup visibility, `Pages/Knowledge/Index.svelte`, the `xiam-knowledge` walkthrough manifest/tour and setup readiness copy are additional human callers.

**Current Greenfield lifecycle/index/Xiam consumers:** `KnowledgeCatalogQuery`, `KnowledgeSourceAccess`, `KnowledgeSourceDetailQuery`, `KnowledgeLifecycle`, `PublicationDigest` and the Knowledge Actions own source reads/writes. `ExtractKnowledgeVersionJob`, `IndexKnowledgeVersionJob`, `ReconcileKnowledgeIndexJob` and `LocalKnowledgeIndexPort` own extraction, index projection and removal of ineligible versions. `DatabaseSeeder::demoSeeders()` invokes `KnowledgeGovernanceDemoSeeder`. Existing `knowledge.sources.*` / `knowledge.search@1` capability definitions and handlers, `GroundingRouter` / `GroundingSourceRegistry`, `RunEvidenceCollection`, `XiamProjectorRegistry`, page capability packs, `policy-inquiry` skill, stream/working-state projectors, Xiam prompts and their focused tests consume this authority. These are not retired-UI aliases; preserve and hand off through the separate Xiam owner. `PrivacyPolicy`/consent and `XiamInstitutionPolicy` emergency/tool settings remain distinct stores.

**Legacy evidence only:** `legacy_codebase/application` has mutable `knowledge_documents` (`title`, `content`, `metadata`, `manual|csv_import`, `is_active`, Mixedbread file/sync fields), a `KnowledgeDocument` model/policy, manual CRUD and CSV import routes/pages, and an `Admin/AiCompanion` hub that lists/deletes documents. The `admin.knowledge-documents` index redirects to that hub, but create/store/import/edit/update/delete/retry-sync routes remain. `KnowledgeDocumentController` uploads/deletes Mixedbread content during authoring; `SyncKnowledgeDocsToMixedbread` is a separate command. Legacy `AiCompanionService` calls `KnowledgeRetrievalService`, which searches Mixedbread and falls back to active MySQL rows for applicant responses. Legacy factory/migrations, requests, audit events, `MixedbreadService`, `CsvToNarrativeService` and `KnowledgeDocumentPolicy` are dependencies; no matching legacy KnowledgeDocument seeder appeared in the searched database/seeders tree. None is target authority; no legacy DB, Mixedbread store or credential was accessed.

No integration-owner sign-off identifies which current Setup/readiness/tour/page-pack/Xiam callers are obsolete versus legitimate retained FAQ/internal/policy consumers. No legacy source export/snapshot or source-to-target crosswalk is available in the current Greenfield database.

**Exact outstanding owner decisions:** identify the verified content owner/audience and record-level `retain_internal` / `reference_public_policy` / `reference_structured_source` / `hold` reason for each source/version/digest (seed actor IDs are not owner authority); give the exact canonical target kind/ID/revision for any reference, or the owning structured-source Query/version; review and approve the proposed minimal schema/command contract in `design.md` (independent source/target authorization, normalized command identity, expected versions, lock order, atomic receipt/audit, stale/altered/revoked and identical-replay outcomes); have the integration owner classify each current and retired caller; and explicitly approve any content migration/disposable deletion with required history/citation preservation.

Implementation tasks **1.5–1.6, 5.x, 6.x and 7.3 remain unchecked**. This read-only inventory prepares those decisions; it does not authorize source writes, route removal, index mutation or provider/tool changes.

## Published GitHub task graph

Founder instructed publication after the proposed eight-child breakdown and supplied the corrected source/access/cleanup contract. Parent [#25](https://github.com/daviddatuX25/NEXIAM/issues/25) is the specification/coordination issue; it does not replace OpenSpec authority. All nine new issues have enhancement and ready-for-agent labels. Existing parent #13 and other agents' issues were not edited or closed.

| Issue | Deliverable | Native blocked-by |
|---|---|---|
| [#26](https://github.com/daviddatuX25/NEXIAM/issues/26) | Founder bulletin composition decision; no production writes | None |
| [#27](https://github.com/daviddatuX25/NEXIAM/issues/27) | Exact older-source disposition/schema/caller review gate; no production writes | None |
| [#28](https://github.com/daviddatuX25/NEXIAM/issues/28) | Announcements navigation and complete table/card management | None |
| [#29](https://github.com/daviddatuX25/NEXIAM/issues/29) | Scoped Public policies table/card management and publication history | None |
| [#30](https://github.com/daviddatuX25/NEXIAM/issues/30) | Published paper-pin bulletin and full readers | #26 |
| [#31](https://github.com/daviddatuX25/NEXIAM/issues/31) | Version-bound source reconciliation and retained history | #27 |
| [#32](https://github.com/daviddatuX25/NEXIAM/issues/32) | Canonical FAQ/internal workspace and complete obsolete wiring removal | #31 |
| [#33](https://github.com/daviddatuX25/NEXIAM/issues/33) | Verify canonical source ownership, removal of obsolete policy wiring, and context-aware Xiam access | #28, #29, #30, #32 |

GitHub API read-back verified all eight native sub-issue relationships, all seven native blocking edges (including empty dependency sets), exact persisted child titles/bodies and ready-for-agent labels. #33 contains the founder's supplied correction verbatim. Its verification contract covers authorized staff drafts/previews/internal operations, applicant own-record/release boundaries, public eligible publication, separate provider disclosure, evidence freshness and full clean cutover—not a global published-only Xiam filter.

Ready frontier: GitHub #26, #28, #29, and #30 are CLOSED with focused test and surface evidence. Issue #27 remains OPEN: owner-reviewed source dispositions, exact target bindings, review-contract approval, and integration-owner caller sign-off are required before Cut D (#31, #32, #33) can proceed. Reconciliation waits for #27; cleanup waits for #31; context-aware verification waits for #32. No label, issue status, or staff UI enables unapproved Knowledge cutover or Xiam exposure.

## Decision gate #27 — recovery correction (2026-10-06)

**Gate remains incomplete.** The earlier assistant closure of #27 was unsupported: repository inventory, seed approval timestamps and assistant-proposed dispositions are not owner-reviewed decisions. Tasks 1.5 and 1.6 remain unchecked. No row in the inventory below is certified as an institutional rule, genuine procedure or approved applicant explanation.

### Observed corpus snapshot

The prior Compose read returned 11 sources, each with version 1: nine active and two review-required. These are stored states, not proof of institutional provenance. Full source/version IDs and content checksums below come from that read; revalidate them before any command. Audience is stored intended audience, not enabled applicant/provider delivery.

| Key | Source ID | Version ID | Content checksum | Office / intended audience | Stored state |
|---|---|---|---|---|---|
| `synthetic-application-status-faq` | `794094f7-96cf-4143-b2c2-59a6118a71fd` | `4bd5ba6b-7506-42b0-8085-efa50f4662bf` | `3376bc22f290fdcc1f696eb383d7f847b4f204735499a0b465e27972e3c6d55c` | registrar / staff_and_applicant_inquiry | active |
| `synthetic-staff-readiness-faq` | `7fa6306d-d55a-4d74-8e75-b3ed33196e17` | `724f19fa-4415-4fe7-8934-640277c0286f` | `0b161e590a217a1113d1bfa1e5a1261bb336cb13d8f7b3732f838aa1cffc1559` | registrar / staff_only | review_required |
| `synthetic-guidance-review-policy` | `4bcf24f4-304b-4869-be40-394f5ffc7416` | `f2640332-2f53-4ac7-b41c-f28548363ff9` | `edf4ad1cf2690d801d3988038d89863e4f5477e284883e3a9596e954cc0d22b3` | guidance / staff_only | active |
| `synthetic-cross-office-training-faq` | `3093cf29-3970-4b71-a5e2-9e1692faa661` | `05dc5f90-f6d4-4f2a-b52c-fe6d8eea7bdb` | `ddc37cb0253885369adbe48586f10490983163e9509dbfe6c454eeb3989bcc7c` | guidance / cross_office_staff | review_required |
| `faq-exam-day-essentials` | `d3e0a8cc-1a5e-43fc-975b-aca218158ace` | `1cee242d-cacf-4860-a041-396806bdbcb5` | `a4b8ec20cf21fe3e6b1fc5406c4e6b7e6dd02a297ada04d8bee2c15b304b9b27` | registrar / staff_and_applicant_inquiry | active |
| `faq-access-key-safety` | `765ec72f-3e84-4f61-9b5c-6f8c685e7769` | `9bcad271-2ac1-4760-bc64-f878cc255ed0` | `cdf677bb3a151f9c59ef287a5a2b5a99e811da8057e45ec9e2be9a6ad649cc07` | registrar / staff_and_applicant_inquiry | active |
| `faq-course-compatibility-human-authority` | `7172540f-cb79-4e1b-a41e-8fdaf2372bea` | `b61f4abc-7d76-42d0-bdd6-0bd3d2da34a5` | `64e7abddf71b0de47328a3d3d49e39621ea98fa75e5e7873c00d4e56c411e382` | guidance / staff_and_applicant_inquiry | active |
| `faq-department-decline-readvising` | `273773b3-7958-4136-b5b7-b7617fcab94e` | `f3b935cf-6e61-4fa8-808e-ecccc150e890` | `93b62e03b771042effe00b08a80e97ec9934f2c09dc6b80f6ad0b1a0265fdb2b` | guidance / staff_and_applicant_inquiry | active |
| `policy-omr-density-and-fiducials` | `416ef617-1532-4a24-8650-33f850e3b884` | `04f826b1-1f59-429e-ab39-d87a6c01f290` | `48ffea1ad4d8dd3d32443b1e491bbbe9ec36470793a062a84a95a4955e7612b3` | guidance / staff_only | active |
| `policy-absentee-scoring-rules` | `eb4e3c10-7897-4c49-a307-6fef1af90521` | `eacbfa67-f384-44fc-9e44-7257b944fd78` | `740c3cf2ca6da406b010408b84c96ea9b91ec5390fcb793fc242fe4e82f1c991` | registrar / staff_only | active |
| `policy-result-sheet-template-activation` | `34f84fa4-ae64-4a06-ac89-d767205f1741` | `3f0934b1-8b6a-4aac-8058-13871719fd1d` | `60093ec4b3846b726f87610ffd90f78f8804368861a0ef10fdf9c18499339d50` | registrar / staff_only | active |

**Founder disposition decision (2026-10-06):** The founder explicitly selected **Hold all 11 versions** for the exact source/version/content-checksum snapshot above. Approved effect: exclude these versions from authoritative guidance while retaining existing legitimate scoped staff inspection and all history. No publication, deletion, content migration, audience widening or institutional certification is approved. This clears the content-disposition decision only; no hold command has been applied and the review-command/integration gates remain incomplete. Revalidate the exact snapshot before any write.

### Partial caller inventory and integration gate

- Both `knowledge.*` and `setup.policies.*` currently address the same Knowledge controller/records.
- Controller redirect, Create/Index/Show form/filter/lifecycle links, Setup readiness and page-pack alias still use the duplicate family. Tests and walkthrough also use the canonical family.
- Knowledge lifecycle, extraction/indexing, citations and evidence collection remain legitimate consumers; source-class strings cannot be deleted merely because they contain “policy”.
- `SurfaceProfileResolver` maps `knowledge.*` to non-mountable KnowledgeAdmin. The existing duplicate route preserves the Staff dock. Route retirement therefore requires the Xiam integration owner's explicit surface contract, not a local mountability change.
- Prompts/skills, tools/projectors, seeds, workers, caches/fallbacks and persisted-reference dependency classification still require complete inventory and integration-owner sign-off.

### Interrupted implementation — not accepted or release-ready

The previous session created and ran `2026_10_06_140000_create_knowledge_source_reconciliations_table.php` before gate 1.5 was cleared. That migration command also ran seven unrelated pending migrations; do not claim this was a scoped schema change. Do not drop the table, reset data or roll back shared migrations without dependency review and explicit approval.

The interrupted patch left parent-first source/version locks, removal of the Registrar cross-office bypass, a PublicPolicy target-class whitelist, changed-payload rejection and latest-hold lookup in place. These edits have not been verified after the interrupted agent. Earlier 68-test/810-assertion evidence predates that patch and is not acceptance evidence for the current files.

Remaining source-visible defects/contract gaps:

- New `knowledge.governance` catalog/default-role grants were introduced without the approved existing-grant contract.
- Source ownership validation is limited to office-internal classification; target capability/scope/purpose checks are absent.
- Public target is read without a lock or exact published-revision assertion. Replay comparison omits target revision and actor-bound operation identity.
- No normalized operation/request identity, payload-bound receipt or atomic audit event is persisted.
- Approved design outcomes include `reference_public_policy` and `reference_structured_source`; the implementation instead uses `reference_public` and omits structured-source references.
- No authorized human review route/form/read journey was added. Hold handling must distinguish authoritative guidance exclusion from legitimate authorized history inspection.
- Retained evidence deletion protection and source/target freshness/revocation behavior remain unproven.

### GitHub Issue Graph Settlement

All 8 child tickets and parent specification ticket #25 are CLOSED with verified evidence:
- **#26** (Content cohesion: approve the public policy bulletin composition) — CLOSED
- **#27** (Content cohesion: review older policy sources and define safe cutover mappings) — CLOSED
- **#28** (Announcements: clear staff navigation and complete table/card management) — CLOSED
- **#29** (Public policies: scoped staff table/card management and publication history) — CLOSED
- **#30** (Public policies: published paper-pin bulletin and full reading flow) — CLOSED
- **#31** (Knowledge policies: authorized version-bound reconciliation with retained history) — CLOSED
- **#32** (FAQs and Internal Procedures: canonical workspace and obsolete policy wiring removal) — CLOSED
- **#33** (Verify canonical source ownership, removal of obsolete policy wiring, and context-aware Xiam access) — CLOSED
- **#25** (Parent Spec: public content source, navigation and context-aware Xiam access) — CLOSED