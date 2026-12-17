# Public FAQ canonical surface and governance handoff

## Architecture summary

This change closes three connected gaps in institutional knowledge governance:

1. **Canonical delivery:** public readers use `/faqs`; applicant-facing support uses the FAQ grounding/projection contract at `/applicant/admission-support`. These surfaces expose eligible, published FAQ content rather than the staff knowledge-management payload.
2. **Governance and ownership:** the Admin Office owns general institutional FAQs such as campus guidance, without becoming a superuser over Registrar or Guidance records. Joint FAQs use exact participating-office membership and version/digest-bound signatures from each participating office lead. A policy-dependent FAQ links to an immutable `PublicPolicyRevision`; the link preserves the authority and version reviewed rather than relying on mutable policy text.
3. **Applicant grounding:** applicant answers are grounded only in active applicant-eligible FAQ material. This does not grant applicants staff knowledge access or broaden retrieval to internal records; unsupported questions remain an inquiry/refusal rather than an invented answer.
**Admin publication boundary:** the supplied demo identities include one Admin Lead, who authors the campus FAQ. The existing lifecycle prohibits a version creator from approving it, and approval is restricted to the owning office; there is no second Admin approver account in the listed seed identities. Therefore this fixture leaves the campus FAQ in its post-extraction review state rather than fabricating an approval or bypassing that boundary. A second authorized Admin approver is required for it to appear on `/faqs`; the Registrar/Admin joint FAQ is separately signed by both participating leads.


The demo seed adds an Admin-owned campus health/visitor FAQ, a Registrar/Admin partner-school waiver FAQ signed by both office leads, and a governing published-policy link on the synthetic application-status FAQ when an eligible published policy revision exists. The campus entry is in category `campus` and uses the `staff_and_applicant_inquiry` audience, but remains in review until a distinct authorized Admin approver is available. The application-status linkage is conditional: if no currently published revision exists, the FAQ is still seeded without an invented dependency.

## Demo accounts

Staff passwords are `password`.

| Email | Role / office | Useful for |
|---|---|---|
| `admin.lead@nexiam.test` | Institutional Admin Lead (`institutional_admin`, Admin office) | Campus FAQ ownership and Admin signature on joint FAQ |
| `registrar.admin@nexiam.test` | Registrar Lead (`registrar_admin`, Registrar office) | Registrar review/signature and policy-dependent FAQ |
| `registrar.clerk@nexiam.test` | Registrar Clerk, Registrar office | FAQ authoring and staff knowledge workflow |
| `guidance.counselor@nexiam.test` | Guidance Lead (`guidance_counselor`, Guidance office) | Guidance-owned knowledge and review demo |
| `guidance.clerk@nexiam.test` | Guidance Clerk, Guidance office | Guidance knowledge authoring |

## Recreate with Docker Compose

Run commands from `system/`, which contains the greenfield Compose runtime. On a clean database, create the schema and baseline/demo accounts, then run the knowledge governance fixture seeder:

```sh
docker compose exec -T app php artisan migrate --seed --force
docker compose exec -T app php artisan db:seed --class='Database\\Seeders\\KnowledgeGovernanceDemoSeeder' --force
```

To rebuild a disposable local database from scratch instead (this deletes its existing database contents):

```sh
docker compose exec -T app php artisan migrate:fresh --seed --force
docker compose exec -T app php artisan db:seed --class='Database\\Seeders\\KnowledgeGovernanceDemoSeeder' --force
```

The seeder expects baseline staff identities and institutional setup from the normal seed run. It is safe to re-run for the fixed FAQ keys; it creates entries only when those keys are absent. A published policy revision is linked only when a current published revision is available.

## Expected starting state and URLs

- **Public `/faqs`** — open `http://localhost:18000/faqs`. Published public FAQ content is available, including the partner-school waiver/testing entry when its governance publication prerequisites are met. The Admin campus FAQ remains out of public delivery pending a distinct authorized Admin approver. The synthetic application-status FAQ carries a governing policy revision when the baseline seed provides one.
- **Applicant `/applicant/admission-support`** — open `http://localhost:18000/applicant/admission-support` after applicant authentication. Applicant-safe FAQ grounding is available alongside the inquiry/support path; it does not expose staff-only knowledge.
- **Staff Studio `/knowledge`** — open `http://localhost:18000/knowledge` after staff login. Use the accounts above to inspect office ownership, published and review states, the joint FAQ’s Admin/Registrar signatures, and policy linkage. Registrar and Guidance remain scoped to their respective office content; Admin ownership is limited to its general institutional FAQ scope.

## Staff sidebar destination update (2026-10-14)

The staff sidebar places **Messages**, **Announcements**, **Public policies**, and **FAQs** in one `Communications & Support` group when each destination's existing authorization permits it. Messages retains the existing `/staff/inquiries` URL and inquiry/thread-access gates. Announcements and Public policies reuse their source authorizers at `/communications` and `/communications/policies`; FAQs uses the existing knowledge-catalog view check and canonical `/knowledge` route. The duplicate Public policies item was removed from Governance. No grants, role middleware, reports, audits, templates, or configuration were changed.

Focused verification passed: `tests/Feature/Staffing/StaffNavigationTest.php` **8 passed / 88 assertions**.

## Public FAQ discoverability & institutional footer (2026-10-14)

1. **Institutional footer rebrand:** in `HomeLayout.svelte`, changed the footer services heading from `NEXIAM services` to `Applicant services`, reflecting that the application and portal are institutional services. Preserved `Admissions and testing powered by NEXIAM.` attribution verbatim.
2. **Public header & footer navigation:** added canonical `/faqs` to desktop/mobile `defaultNavigation`, derived `navItems` (deduplicating custom navigation inputs), and the footer **Explore** column.
3. **Public homepage signpost:** added an institutional FAQ guidance section on `Home.svelte` between `AdmissionsGateway` and `PublicPolicyLinks` linking to `/faqs` with a "Browse FAQs" button, without altering backend controller projections or duplicating FAQ data.
4. **Applicant sidebar navigation:** added supplemental `faqs` destination to `ApplicantLayout.svelte` mapped to the `HelpCircle` icon, following the existing pattern for public policies and announcements while leaving the server-authored 7-step lifecycle pipeline builder contract and `ApplicantPortalInterfaceTest` assertions unchanged.
5. **Applicant portal home:** added a compact FAQ and office inquiry signpost card on `Portal.svelte` linking to `/faqs` and `/applicant/admission-support`, and restored the missing `AlertTriangle` icon import.
6. **Public FAQ reader filter recovery:** updated `Public/Faqs.svelte` `selectCategory` and `clearSearch` handlers to perform clean Inertia navigation when the initial visit was filtered by URL query parameters.

## Verified evidence

- **Backend tests:**
  - `ApplicantPortalInterfaceTest.php` + `PublicFaqDeliveryTest.php`: **18 passed / 234 assertions**
  - `StaffNavigationTest.php`: **8 passed / 88 assertions**
- **Frontend tests:**
  - `public-faq-surface.test.ts` + `applicant-portal.test.ts`: **14 passed**
- **Production build:**
  - `npm run build`: **built in 59.16s**, zero Vite compilation errors.

## FAQ edit repair (2026-10-23) — committed and privately verified

- **Finding and legacy disposition:** `/knowledge` previously labeled its detail link **Edit**; detail rendered FAQ content read-only. The reviewed legacy KnowledgeDocuments pages offer no FAQ edit contract. The list-first flow and incumbent editor composition are retained; the list now links FAQ owners to a separate editor and labels non-edit actions **View**.
- **Bounded edit contract:** Edit accepts only question/answer and expected latest version ID. It creates a new successor FAQ draft, never mutates any existing version. Source title/key/class/category/audience/owning office/institution and exact policy revision bindings stay protected. New citation/refusal fixtures are generated, exact policy dependency records are copied, and prior approvals/consensus signatures are not copied. The normal extraction, distinct approver, consensus, and publish lifecycle applies. Stale expected-version submissions are rejected with entered content retained. Public/applicant readers continue to select the existing active version while the successor is a draft; the successor becomes current through the existing publish transition.
- **Implementation files:** `system/app/Ai/Knowledge/Actions/CreateKnowledgeSuccessorFaqDraft.php`, `system/app/Http/Requests/Knowledge/UpdateKnowledgeFaqRequest.php`, `system/app/Http/Controllers/Knowledge/KnowledgeSourceController.php`, `system/routes/web.php`, `system/resources/js/Pages/Knowledge/Create.svelte`, `system/resources/js/Pages/Knowledge/Index.svelte`, `system/app/Ai/Knowledge/KnowledgeCatalogQuery.php`, `system/app/Ai/Knowledge/PublicFaqQuery.php`, and `system/app/Ai/Knowledge/ApplicantPublicFaqRetrievalAdapter.php`. Existing FAQ create form is reused in editor mode with existing Q/A prefilled; staff table/cards retain layout and use text-only Edit/View actions with accessible item names. The catalog sends its server-authorized `can_edit` projection; client office labels do not decide edit capability. The public FAQ contract explicitly covers published-version continuity during successor review.
- **Regression:** Added `system/tests/Feature/Ai/KnowledgeFaqEditingTest.php` covering editor prefill, save/reopen of changed Q/A, successor status and unchanged predecessor, protected title/audience/category inputs, fresh review fixtures, invalid-field old-input preservation, stale-version old-input preservation, other-office denial, and continued public eligibility of an existing active version while the successor remains in review.

## Review follow-up: successor publication, active revocation, and quarantine recovery

- **Joint-office successor binding:** added `system/database/migrations/2026_10_23_130000_add_consensus_required_offices_to_knowledge_source_versions.php`. The new nullable JSON field has no automatic backfill: legacy versions remain `null`, and legacy published joint FAQ participant sets are derived from their persisted signature-office rows. New successor drafts copy only the exact participant-office set into the version-bound requirement field; they copy zero signature evidence. Publication digests include that set, signature writes enforce it, and publication rejects even an empty signature collection when requirements exist until all offices sign the exact successor version/digest.
- **Current publication revocation:** `KnowledgeSourceDetailQuery` now projects the current active publication separately from the latest draft. Authorized approvers get an explicit version-specific revoke control when these differ. `RevokeKnowledgeSourceVersion` permits the current active publication independently of the latest draft, but denies revoked/superseded historical versions; existing latest-version approve/indexing revocation behavior remains.
- **Quarantine durability:** successor drafts use unique version-and-UUID quarantine paths, check `Storage::put()` success, and clean their own unreferenced file after failed writes or transaction rollback. Cleanup checks the durable version reference first and avoids deleting an artifact if the DB outcome is uncertain.
- **Affected files:** `system/app/Ai/Knowledge/Actions/CreateKnowledgeSuccessorFaqDraft.php`, `SignKnowledgeSourceConsensus.php`, `PublishKnowledgeSourceVersion.php`, `RevokeKnowledgeSourceVersion.php`, `system/app/Ai/Knowledge/KnowledgeSourceDetailQuery.php`, `PublicationDigest.php`, `system/app/Models/Ai/KnowledgeSourceVersion.php`, `system/app/Http/Controllers/Knowledge/KnowledgeSourceController.php`, `system/resources/js/Pages/Knowledge/Show.svelte`, `system/tests/Feature/Ai/KnowledgeFaqEditingTest.php`, and `system/tests/Feature/Ai/KnowledgeConsensusAndAdminAuthTest.php`. Exact migration: `system/database/migrations/2026_10_23_130000_add_consensus_required_offices_to_knowledge_source_versions.php`.
- **Additional regressions:** `KnowledgeFaqEditingTest.php` covers current published predecessor revocation with an unchanged successor, historical revoke denial, failed quarantine write, and rollback cleanup. `KnowledgeConsensusAndAdminAuthTest.php` covers exact participant-set carry-forward with no copied signatures and publication denial until fresh signatures exist.
- **Demo state:** no credentials, seeders, or reset commands changed. The current seed/Compose demo instructions above remain unchanged.
- **Verification:** parent must first apply the additive migration to private runtime, then run `docker compose exec -T app php artisan test --compact tests/Feature/Ai/KnowledgeFaqEditingTest.php` and `docker compose exec -T app php artisan test --compact tests/Feature/Ai/KnowledgeConsensusAndAdminAuthTest.php` plus relevant existing governance tests. No migration command should run on public runtime outside the parent’s guarded backup/migration process. This worker ran no tests, build, formatter, or browser session.

## Parent integration and guarded schema activation — 2026-10-23

- Source commits`951d04d8` backend/schema/regressions and`dc93d0d5` actual editor/minimal list controls. Public frontend activation recorded separately below when exercised; no Git push.
- Final focused Compose SQLite editing/consensus/public-delivery suites: **21passed/157assertions**. Existing FAQ frontend behavior group: **14passed/2files**. Removed source-text/wording/layout assertions and retired tandem mobile-menu test instead of repinning to unrelated current navigation; existing applicant dock behavior has separate owned coverage. No full-suite claim.
- Review exposed and integration fixed active-predecessor withdrawal, joint-office requirements, failed-write/quarantine rollback, missing revoke actor, removed error-message prop and legacy partial-signature liveness. Legacy null-requirement partial signature sets can complete a supported pair without rewriting old digests; ambiguous partial sets cannot create a successor until completed. Explicit successor requirements remain exact and digest-bound. Existing signing tests now refresh the model after a stateful signature command before calculating the persisted digest.
- Scoped Pint, strict owner OpenSpec and UI detector`[]` passed. Final corrected private Vite build64.06s. Existing broad-tree Svelte/chunk warnings remain outside this bounded claim.
- Actual private ordinary Guidance login through a loopback asset proxy to existing18271 runtime: created one explicitly synthetic unpublished FAQ, list showed text-only Edit with0SVGs, Edit prefilled Q/A, changed both fields, saved and reopened exact new values. Durable read confirmed unchanged review-required v1 and edited review-required v2. Desktop1440/mobile390 editor screenshots inspected; mobile width390/scrollWidth390. No publish/revoke or real institutional content edit was used for this smoke. Compiled fixture separately exercised failed/error recovery and explicit version-specific active-publication revoke control; no page exceptions.
- Private fixture source`f8f7ffda-58bb-4cb7-b76c-7bf9a638a306`; key`synthetic-faq-edit-verification-iuuh`. Existing private runtime`nexiam-setup-nav-smoke-20261023`, SQLite`/setup-nav/smoke.sqlite`, Guidance`guidance.counselor@nexiam.test` /`password`. Feature URLs`/knowledge`, `/knowledge/{source}/edit`; reuse the guarded runtime instructions in notification-policy-and-delivery-cohesion/HANDOFF. No shared/public seed or reset; fixture remains unpublished.
- Applied only`2026_10_23_130000_add_consensus_required_offices_to_knowledge_source_versions` first to private SQLite, then to verified public database`nexiam_public_ispsc_20261016` after consistent custom dump. Backup`system/storage/app/private/faq-edit-live-20261023/public-before.dump`, SHA256`e00e031af3af6a8f1b6c32890e917c11d753a8f1060656dbdf7d73dcd9a2f193`;`pg_restore --list` read3351lines, no restore-rehearsal claim. Existing50users/25identities/25attempts/19sources/19versions/4signatures/2policy dependencies retained exact preexisting-field row digests. New nullable field has no backfill; recorded version/content/signature digests were not rewritten. No unrelated migration or queue restart.

## Actual public FAQ publication acceptance — 2026-10-23

- Activated only the three Knowledge pages from the private build with incumbent-preserving AST/import-export mapping and coherent single-root closure. Both manifests now`aee8573f0d57608939b5a8803c002c75f3e28ec11d9c25a470b083408c20c959`; entry`assets/app-DuArTmvc-auditManila20261023-faqEdit20261023.js`. Added523versionedJSfiles; all unrelated module semantics/CSS/binaries and old assets retained. Static523modules/11542imports and79-moduletargetclosure passed. Stage/backup manifests/activation proof:`system/storage/app/private/faq-only-release-20261023/`.
- Exact scoped candidate passed private error/detail/editor/list browser smoke before activation. Actual public normal Guidance session→`/knowledge`→Edit rendered prefilled live Q/A and text-only Edit controls with0icons. A temporary trailing-space form edit proved field editability, then restored original form text without submitting. Desktop1440/mobile390 rendered; width390/scrollWidth390 and no page exceptions. No real FAQ revision, publication or withdrawal was created for acceptance. Save/reopen, invalid-input preservation and unchanged predecessor are the real private/browser and isolated HTTP proofs above, not claimed as public content writes.
- Additional existing persistence/reconciliation suites **19passed/57assertions**; final combined frontend audit/FAQ/advising **35passed/5files**. No full-suite, physical-device or external-provider proof implied.
- Rollback is frontend-only and guarded: if live manifest still matches this exact release, atomically restore each saved pre-FAQ manifest while retaining additive assets. Do not drop the nullable consensus field or rewrite approved historical evidence to roll back UI.
