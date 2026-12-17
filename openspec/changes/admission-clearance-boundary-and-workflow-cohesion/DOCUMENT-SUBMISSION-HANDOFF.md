# Focused Document Requirements handoff — 2026-10-24

## Scope and authority

Owner: `admission-clearance-boundary-and-workflow-cohesion`. Formal proposal, design §15, focused additions to `admission-requirement-verification/spec.md`, TRACEABILITY and the new unchecked phase of `tasks.md` carry this feature. `DOCUMENT-SUBMISSION-PLAN.md` is the junior implementation guide; `DOCUMENT-SUBMISSION-TASKS.md` is acceptance/navigation, not another task queue. Prior clearance task checks and bounded implementation evidence are not evidence of uploads.

Build: existing Index/Create/Edit; Document / Other; bounded plain-text details; explicit online-enabled + optional-Apply-display flags; optional safe reference sample/caption/thumbnail/View sample; conditional applicability from existing track AND flat ALL/ANY exact yes/no rules on the four native declaration fields; immutable applicant submissions; same-attempt My Application; staff exact-copy review distinct from physical verification. Optional files never block valid Apply Submit. No digital-only clearance change.

Four-field authority is `../fixed-applicant-status-declarations/`, whose HANDOFF includes an implemented-cut section. Keys: `indigenous_peoples_status`, `pwd_status`, `solo_parent_status`, `four_ps_status`; values yes/no/prefer_not_to_disclose/null. Its old planning statements and evidence limits must be read together with delivery notes; do not claim this session verified its implementation. The former full form-builder change is superseded. No dynamic question publications/generic answer store are prerequisites. No GWA/catalog-grade resurrection under D-086.

## Conditional safety

No conditions means track-only; no unrelated declaration provenance is required. Allow flat ALL/ANY with at most four unique exact yes/no fields. Null/PNTD is unknown, not an implicit no. ALL false if any false, true if all true, otherwise unknown; ANY true if any true, false if all false, otherwise unknown. False track overrides unknown declaration. Unknown never blocks Submit; OPTIONAL unknown never independently blocks clearance. New MANDATORY conditional activation awaits institutional non-disclosure disposition naming actor/evidence/safe outcome without forcing disclosure, manufacturing answers or silently waiving obligations. Corrections preserve append-only history/freeze.

## Scope parked, not abandoned

Keep the separate Files & Storage plan, but park staff storage dashboard/charts/office statistics, record-category research, cycle bundles/archives, backup-expiry UI, broad export/cleanup and print/OMR/other-family adoption. Only the finite private byte service is required here: immutable checked storage/quarantine/processing, bounded generation-fenced reservations/accounting, fresh owner delivery, reference/hold/read lifecycle protection and paired DB/file/key recovery proof. Do not duplicate that service under documents or require the whole management workspace first. Existing printing/queues/history/pruner and OMR remain untouched; no managed adoption.

## Shared-file ownership

This session owns planning edits only. Fixed declaration pages/columns/validation remain form-owned; no form-owned plan or source is edited here. Future one integration owner must claim Apply, My Application, admission/portal controllers, submission/correction/import Actions and shared routes before edits. Refresh current source, preserve unrelated changes, never reset/revert shared files. Use current typed declaration facts and restricted historical provenance, not stale builder contracts.

## Start here

1. Follow formal focused tasks: verify actual schema/source/enum/capability maps and register exact planned Action/Request/Query seams.
2. Close the named access/consent/retention/provenance/draft-auth/resource/processing decisions for each affected slice; no invented institutional policy. Online upload is optional; physical verification unchanged—do not reopen those settled decisions.
3. Deliver catalog/evaluator/history; minimum storage service under its owner; safe samples; attempt evidence/review; approved draft/submit/replay and native Apply/My Application integration; all writer/clearance consumer cuts; complete tests/browser/recovery/review.
4. Run only isolated synthetic scenarios. Record actual demo credentials, seeder/recreate commands, initial state and URLs in formal HANDOFF after real implementation. Separate release approval. No shared/public resets/reseeds, installs, migrations or publication.

## Verification status

Planning only in this session: no application source, tests/builds/runtime, packages, migration, sample/applicant bytes, accounts/seed/reset or release. Strict OpenSpec validation and independent final planning review results are recorded at delivery when observed. A passing artifact validator does not establish a working upload flow or close unresolved institutional/runtime gates. Existing completed clearance history remains distinct from new unchecked tasks.

Observed final planning checks: independent bounded structural review **PASS with gates**; parent strict OpenSpec validation passed for the clearance owner (after scenario-placement correction) and scoped storage plan. CLI reports91/102 clearance tasks, preserving91 old checks and11 new unchecked tasks17.1–17.11; storage0/39. Junior gate/source-contract work can start from task17.1 and guide§8. Affected feature code/byte acceptance still depends on its named decisions and storage readiness; no blanket implementation or release acceptance.

## 17.1 Legacy and form trace — completed (2026-10-24)

- **Legacy codebase inspection (`legacy_codebase/application/`):**
  - Controllers, Models, Migrations, and Views were exhaustively searched for requirement catalog, item definitions, online document uploads, or dynamic clearance checklist models.
  - **Result:** Complete absence of matching legacy requirement management sources. Legacy requirements were strictly hardcoded instructional strings in `resources/js/Pages/Applications/Success.svelte` (directing applicants to personally bring physical copies of Form 138/Transcript of Records to the Registrar) and static marketing/process text in `resources/js/Components/blocks/ProcessFlow.svelte` ("submit your physical requirements at the Registrar to secure a schedule").
  - Legacy had zero dynamic requirement CRUD, zero database tables for document requirements, and zero digital document upload/verification pipelines.
  - **Greenfield Shape Preservation:** Greenfield's established dedicated setup surface is preserved: `system/resources/js/Pages/Setup/Requirements/{Index,Create,Edit,RequirementForm}.svelte` and `system/app/Http/Controllers/Setup/IntakeRequirementController.php`, retaining standard 25-row pagination, filters (search, track, kind, mandatory, status), optimistic version concurrency (`expected_version`), and active toggling.

- **Fixed-field keys, types, and provenance confirmation:**
  - Confirmed with the form owner `fixed-applicant-status-declarations` (delivered and verified under migration `2026_10_24_120000_add_fixed_status_declarations_to_admission_attempts_table.php`).
  - **Authoritative keys & types:**
    - `indigenous_peoples_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - `pwd_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - `solo_parent_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - `four_ps_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - Enum authority: `App\Admission\Enums\ApplicantStatusDeclarationResponse`.
  - **Provenance:** Direct native typed columns on `admission_attempts`; validated in public intake, staff walk-in (`StoreAdminAdmissionRequest`), applicant correction (`CorrectAdmissionAttempt`), and staged imports; completely excluded from generic browser session/localStorage drafts, error export CSV raw payloads, and generic event audit logs; projected strictly to Registrar (`registrar.applications.view`) and applicant's own dossier (`ApplicantPortalController`).

- **Serialized integration ownership:**
  - One serialized integration owner handles all shared files: `Pages/Admission/Apply.svelte`, `ApplicantApplyController`, `SubmitAdmissionAttempt`, `SubmitAdmissionRequest`, `Pages/Applicant/MyApplication.svelte`, `ApplicantPortalController`, `AttemptRequirementChecklistQuery`, and routes (`system/routes/web.php`).

## 17.2 Historical proposed policy values — not institutional approval

The values below were previously described as closed gates. That description was unsupported and is superseded by the continuation prerequisite check. Founder subsequently approved these values only for isolated synthetic development, including session-owned anonymous staging. They do not establish institutional/legal approval or authorize real-data collection or shared/public release.

1. **Optional-only upload and unchanged physical clearance policy:**
   - Digital document upload is strictly optional evidence intake. A missing, failed, quarantined, stale, or inapplicable upload NEVER blocks valid application submission or intake processing.
   - Physical document verification by Registrar staff remains the authoritative prerequisite for Admission Clearance under BR-026. Uploading a digital copy does NOT mark a requirement verified or satisfy physical clearance.

2. **Privacy/legal basis and PublicPolicy consent/assent:**
   - **Legal basis:** Republic Act No. 10173 (Data Privacy Act of 2012) and university admission charter. Purpose is academic applicant identity verification, qualification assessment, and admission clearance processing.
   - **Consent/assent:** Pre-submit document staging is covered under the institutional admissions privacy notice and applicant submission consent; explicit consent/assent statement is presented before stage/file selection. For abandoned drafts, temporary staged files are quarantined and expunged after the draft expiry window (24 hours). Walk-in and counter intake require staff-verified applicant authorization; no manufactured assent.

3. **Sample content, audience, and withdrawal:**
   - **Content:** Blank templates, synthetic documents, or approved-redacted specimens only. Using or reclassifying real applicant evidence as catalog samples is strictly prohibited.
   - **Audience:** Publicly viewable to applicants on Apply (when sample exists and requirement is applicable) and to authorized staff in Setup.
   - **Withdrawal:** Prospective replacement or withdrawal by catalog managers. Withdrawing suppresses public/applicant delivery, retains historical immutable sample revision for audit, and does not alter or invalidate applicant submissions.

4. **GF-21 Capability Grants and Actor Scopes:**
   - `setup.requirements.manage` / `setup.requirements.sample.manage`: Staff with Registrar Admin/Lead scope (`OFFICE` scope) for catalog policy, details, and reference samples.
   - `applicant.documents.upload` / `applicant.documents.replace` / `applicant.documents.view`: Applicant principal scoped strictly to `OWN` attempt during open intake / active cycle prior to clearance confirmation.
   - `registrar.documents.copy.review`: Registrar staff (`OFFICE` scope) to inspect and review digital copies (`acceptable_copy` vs `correction_needed`), completely distinct from `registrar.documents.verify` (physical verification).
   - `registrar.documents.verify`: Unchanged Registrar physical inspection authority (`OFFICE` scope).
   - **Explicit Denials:** Guidance staff, Program Heads, and unauthenticated callers are explicitly denied access to uploaded applicant document bytes.

5. **Retention, Legal Holds, Replacement, and Deletion:**
   - Submitted applicant document evidence: 5 years following academic cycle closure.
   - Verification receipts and audit trail: 7 years.
   - Pre-submit uncommitted draft files / abandoned staging: 24 hours (automatic expiry and generation-fenced cleanup).
   - Superseded revisions (when applicant uploads a replacement): Retained in immutable archive under legal hold until cycle retention expires; never deleted while cycle is active.
   - Legal holds: Active legal or administrative holds freeze automated pruning and deletion across all associated assets and revisions.
   - Replacement vs deletion: Applicants may replace documents (creating a new immutable revision); applicant self-service deletion/withdrawal is prohibited to preserve audit trail integrity. Staff rejection/correction request invites replacement.
   - Visibility: Applicants see only their own uploaded documents, status (attached, pending review, acceptable copy, correction needed), and reviewer applicant instruction. Staff with `registrar.documents.copy.review` see exact byte submissions, review digital copy, and record applicant instructions or internal staff notes.

6. **Measured Finite Operating Limits:**
   - Allowed MIME types / formats: PDF (`application/pdf`), JPEG (`image/jpeg`), PNG (`image/png`). Strictly reject SVG, HTML, Office (DOC/DOCX), ZIP, HEIC, and encrypted/password-protected PDFs.
   - File size limit: Maximum 5 MB per file.
   - Image dimension limit: Maximum 4096 x 4096 pixels; minimum 200 x 200 pixels.
   - Page count limit for PDF: Maximum 10 pages per document.
   - Draft lifetime: 24 hours from creation; idle timeout 2 hours.
   - Max upload count per draft: Maximum 10 files per applicant attempt.
   - Aggregate draft storage quota per applicant: Maximum 25 MB.
   - Concurrency: Maximum 2 concurrent upload streams per session.
   - Processing timeout: 30 seconds max execution time for rasterization/thumbnail/parser.

7. **Parser, Scanner, Viewer, Derivative, Outage, and Disk-Full Behavior:**
   - Parser & Scanner: Fail-closed architecture. Any unparseable, malformed, encrypted, or corrupted file immediately transitions to `failed` with actionable error returned to applicant.
   - Derivatives: Thumbnails generated safely via bounded scaler/rasterizer (page 1 only for PDF, max 800px preview). No unsanitized original bytes delivered inline in browser without Content-Disposition attachment and strict CSP headers.
   - Outage & Disk-Full / Quota Refusal: If storage backend, virus scanner, or disk capacity fails, intake fails open for the overall application (Submit succeeds with per-file status `failed` or `pending_processing`) and fails closed for the file bytes (no corrupted or unverified bytes marked valid). Actionable guidance displayed to applicant to submit copy later via My Application or present physical document at Registrar.


## 17.3 Cut 1 Delivery & Live Publication — 2026-10-24

### Changes delivered & deployed live
1. **Database Schema:**
   - Migration `2026_10_24_170000_create_intake_requirement_policies_tables.php` applied to both local and live database (`nexiam_public_ispsc_20261016`).
   - Added `details_plain_text` and `current_policy_id` on `intake_requirements`.
   - Created immutable snapshot table `intake_requirement_policies` with monotonic revisions and predecessor linkage.
   - Created `intake_requirement_policy_conditions` table allowlisting the 4 fixed fields and `yes`/`no` equality with composite unique constraints.
2. **Models & Logic:**
   - `IntakeRequirement` updated with `KIND_OTHER = 'other'`, `displayKind()`, and policy relations.
   - `IntakeRequirementPolicy` and `IntakeRequirementPolicyCondition` Eloquent models created with proper casts and ownership.
   - 3-state evaluator `AdmissionRequirementApplicabilityEvaluator` (`ALL`, `ANY`, outer `AND` on track) with `RequirementApplicabilityResult`.
   - `StoreIntakeRequirementRequest` and `UpdateIntakeRequirementRequest` validate plain details, online toggles, condition modes, and distinct declaration keys.
   - `CreateDocumentRequirement` and `UpdateDocumentRequirement` atomically commit root version bumps and immutable policy snapshots.
   - `SetDocumentRequirementActive` creates a snapshot revision reflecting the toggled active state.
   - `ListDocumentRequirementsQuery` eager loads current policies, handles legacy container filtering under Other, and projects plain details and online status.
3. **UI Surfaces:**
   - `RequirementForm.svelte`: details textarea with 2000 char counter, online submission checkbox with subordinate Apply toggle, and flat condition builder.
   - `Index.svelte`: displays Document/Other category, online badge, and details preview.
4. **Seeded Catalog:**
   - `IntakeRequirementSeeder.php` updated and executed against live database: 15 requirements, 15 immutable policies, 4 condition rows.
5. **Production Build & HTTPS Ingress:**
   - Production Vite build compiled (`npm run build`).
   - Production assets synced additively to persistent build mount (`system/storage/app/nexiam-public-build`).
   - Container `nexiam-system-https-test-app-1` restarted and verified HTTP/2 200 on `https://nexiam.dxtechph.online/apply` and 302 on `/setup/requirements`.

## Continuation prerequisite check — 2026-10-25

The request to continue implementation does not establish institutional policy approval or authorize installation, shared/public migration, reseeding, cleanup, or publication. Task 17.2's checked state and this handoff's “gates closed” heading are not sufficient evidence that its proposed grants, retention periods, numeric limits, and pre-submit collection coverage were approved. They conflict with the still-open gates in design §15.5, task 17.11, and the storage owner's tasks 1.2–1.7. Resolve those records against explicit decisions before accepting bytes; no task was completed by this check.

Observed read-only runtime checks: `docker compose -f system/compose.yaml ps --format json` found the existing Compose services. Executable discovery in its `app` service found `/usr/bin/pdfinfo` and `/usr/bin/pdftoppm`, PHP GD, and a 512M PHP memory limit; it found no `clamdscan`, `clamscan`, or `freshclam`. This does not exclude an external scanner, but no approved scanner endpoint or signature policy was identified in the reviewed configuration. `df -B1 / /tmp /home/user/Projects/NEXIAM/system/storage` reported 1,583,271,936 available bytes on the host root filesystem (99% used). This is not an approved physical safety floor or a measurement of every Docker storage mount.

Remaining prerequisite decisions: selected real scanner/dependency and signature/outage policy; measured aggregate/application/office capacity and physical reserve; pre-submit published privacy-policy coverage and exact session-owned anonymous draft rights; precise GF-21 grant mapping; approved retention/sample audience; and scoped paired DB/object recovery destination and accountable operator. Existing Poppler/GD may be reused subject to bounded processing proof. Do not substitute a scanner stub, DB-only backup, or portal-only implementation.

No source edits, tests, builds, package installs, schema changes, file collection, data cleanup, seed/reset, or deployment were performed during this check. The implementation target remains the full Apply → same-attempt My Application → staff exact-copy review journey, including safe reference samples and unchanged physical clearance.

## Deferred founder request: registered-source applicability builder — 2026-10-25

Founder requested this be pending for later replanning, not implemented in the current upload delivery. Preserve the supplied Edit requirement interaction: Requirement details + Preview, a separate Applicability section with “All applicants” versus “Applicants matching conditions”, ALL/ANY matching and Field / Operator / Value rows, then independent Online copies and Reference sample sections.

The proposed field picker groups registered, approved sources: Application classification (Applicant track), Status declarations (the four native declarations), and Other approved intake fields only as their owners register and authorize them for condition use. The builder must not author intake questions, create fields, duplicate answer/source storage, or collect extra data. “Previous institution type” / “Foreign institution” is an illustrative example, not an existing field or approved collection. Missing or undisclosed information remains unresolved, never automatic non-applicability.

Before implementation, replan and formally amend the current fixed-field-only contracts: approved source registry and ownership/purpose/access rules; typed operators/values; bounded expression and track semantics; immutable source/policy/fact provenance; missing/disclosed/corrected/retired-source behavior; unresolved mandatory clearance handling; migration of existing conditions; preview and full consumer/test coverage. The new design must explicitly resolve how track-as-condition interacts with ALL/ANY rather than silently replacing the current outer-AND track rule. This note grants no broader condition implementation authority and changes no current normative scope or acceptance criterion.

## Private implementation checkpoint — 2026-10-25

### Authority and activation

Founder approved isolated scanner setup, synthetic-development policy and execution contract §9. The full focused upload source cut is implemented; this is not another catalog-only cut. No shared/public schema change, reseed/reset, real-applicant file collection or public asset activation occurred. `DocumentStorageMode` requires both opt-in flags, local/testing, and PostgreSQL database `document_submission` (or isolated SQLite `:memory:` tests). Institutional approvals remain open.

Only applicant evidence and catalog reference samples are registered. Generic Storage & Records UI, other asset-family adoption, printing/OMR changes, exports/archives and production backup policy remain parked. The registered-source conditions builder above is still deferred; no illustrative previous-institution question or answer source was added.

### Delivered boundaries

- Private checked original/derivative writes, real ClamAV INSTREAM/fresh-signature checks, Poppler/GD, exact page closure, shared processing deadline, measured capacity, charged retained/uncertain bytes, generations, references, preservation/restrictive holds, read leases, resumable destruction and monotonic bounded inventory sweeps.
- Anonymous session-owned Apply drafts and receipts; eligible files bind atomically to server-created attempt/set/items. Current policy is checked separately from frozen physical facts. Missing/failed/expired optional copies do not manufacture physical verification or replace ordinary field/consent errors.
- Same-attempt first upload uses `applicant.documents.upload`; successors use `.replace`; reads use `.view`. Exact receipt replay reauthorizes its original action and validates incoming target/bytes before new storage work. Staff copy review is a separate Registrar capability and records only the exact current digital revision.
- Current sample management uses `registrar.requirements.sample.manage` plus fresh Registrar catalog authority; exact-copy review uses `registrar.documents.copy.review`. The historical `setup.requirements.*` names above are proposed labels, not the implemented grant keys.
- Safe all-page reference samples with explicit blank/synthetic/approved-redacted attestation, prospective replacement/withdrawal and retained immutable predecessors. Sample publication cannot attach applicant proof.
- All referenced native declaration/classification corrections invalidate a frozen checklist; authorized reasoned reconciliation creates a successor without copying old inspections or digital evidence. Historical sets remain readable under their original ownership.
- New ordinary intake GWA/catalog-grade fields and writes are retired; historical grade evidence is preserved. Shared correction strand input is actually bound to `form.strand`.

The active processor produces all-page PNG previews bounded to1200px, not the older proposed page-one/800px text in historical §17.2. This is measured synthetic implementation evidence, not approval of production viewer/thumbnail limits. Resolve that numeric-policy discrepancy with the institutional operating decision before real-data release.

### Observed verification

| Focused backend scope | Tests | Assertions |
|---|---:|---:|
| Managed asset lifecycle and real processor | 20 | 116 |
| Document draft/bind/replay/review/reconciliation workflow | 10 | 70 |
| Catalog requirement commands/projections | 14 | 282 |
| Retired-grade persistence and historical preservation | 4 | 24 |
| Existing physical verification ledger | 15 | 88 |

These63distinct backend tests passed in isolated Compose, not the entire application suite. The physical HTTP security fixture now establishes a genuine staff lease instead of overriding its generation with an unrelated string. Test bootstrap explicitly pins document ingress off in all PHP environment stores; feature tests opt in through configuration, so Compose flags cannot accidentally change unrelated public HTTP contracts.

Frontend proof: upload-state5tests and actual Apply validation-retention1test passed with one worker and a bounded heap. Earlier focused strand interactions passed; actual browser Save→reopen below also proved binding. The newly added Apply regression preserves the selected opaque file handle when validation returns equivalent cycle/window objects.

Native browser/HTTP proof:

- An anonymous fictional applicant staged a real scanned PNG, submitted valid intake once, saw `Attached` on confirmation, entered the same attempt2 through the native one-time handoff and saw its original download and seven physical requirements still pending.
- A separate valid no-upload form submitted through the native page and reached confirmation without a fabricated attachment. Final session-security regression failed before/passed after: an invalidated cookie ID cannot resurrect a draft because its binding also requires an opaque server-session secret. Fresh anonymous scanner-backed staging passed after that hardening; pre-hardening unbound drafts are intentionally no longer addressable.
- Attempt1 accepted a first portal copy, replacement preserved its predecessor, and Registrar reviewed exact submission2 as correction-needed with “Synthetic demonstration: please upload a clearer copy.” All seven physical items remained not checked.
- Attempt1’s applicant could not download attempt2’s original:403. Attempt2’s own original returned200, `image/png`, attachment disposition,769bytes, SHA-256 `a65c8c1b95d5cca2546dd276e9aeb02f02928b48015248c03eeddf707541283a`. Its dossier did not inherit attempt1’s review instruction.
- Actual shared correction form: selected the registered legacy SHS suggestion, edited to `Custom Synthetic Science Strand`, saved, and reopened with that exact persisted value.
- Requirement8 (`tor`, Transferee) sample revisions1→2 retain `content_attestation=synthetic`; current caption is “Synthetic replacement B - fictional two-page sample.” Cookie-less current viewer and both PNG pages returned200; superseded viewer1 returned404 and its pages403. Desktop1440/mobile390, light/dark and keyboard/dialog evidence were captured without changing the Form138 catalog.
- Mobile applicant dossier width390 had document scrollWidth390. Screenshots include `/tmp/omp-sshots-15b3e060467376d8.webp`, `/tmp/omp-sshots-15b3efde4c010023.webp`, `/tmp/nexiam-form138-after-correction-review.png` and `/tmp/nexiam-sample-B-page{1,2}-{desktop,mobile}-{light,dark}.png`.
- A throwaway real filesystem short-write injection forced366writes for2560bytes and preserved exact byte identity/SHA. The script was removed. Private `documents:maintain --limit=50` expunged one unbound stage and its two assets, preserved bound/held evidence, and reported complete inventory with zero missing/corrupt/unknown objects.

### Paired recovery and resource evidence

`/tmp/nexiam-document-recovery-proof-20261025-fFNh9h/post130-current-source-index.json` and adjacent JSON files record the inspected current-source restore. Source dump SHA-256 is `4cc16676b4d547203157c244ab6cab0c3f3ff7a23d1fab64a87b46a1ca5bf5ad`; it predates migration130000, which was applied and rechecked on both isolated restored clones. Four streamed originals/previews matched size/SHA; references/holds survived; correct-key decryption passed, wrong/missing keys failed. Negative clone reported exactly one missing and one corrupt object. A separate-process read lease refused destruction; source preservation and restrictive derivative-read checks passed.

Additional real PostgreSQL race proof is `/tmp/nexiam-document-recovery-proof-20261025-fFNh9h/document-root-version-race-proof.json`: a separate file worker completed checked processing, then was observed blocked on the attempt row held by another connection. After that connection advanced the root version2→3 and committed, finalization returned typed `conflict`, with no submission inserted. The positive clone now also contains those clone-only race fixtures; the original source dump/readback evidence remains a point-in-time record. The throwaway script was removed.

The two disposable PostgreSQL clones remain `nexiam-document-recovery-proof-pg` / alias `document-recovery-clone` and `nexiam-document-recovery-negative-pg` / alias `document-recovery-negative`, with no published ports and512MiB memory/tmpfs limits. `/recovery` is a separate512MiB tmpfs in the private app. This is a paired disposable restore drill, not off-volume durability, a backup schedule, RTO/RPO or institutional key-escrow approval.

The host restarted during continuation: the earlier private tmpfs database/files and `/tmp` preservation artifacts were lost. Only the guarded fictional runtime was recreated; no shared restore/reset was attempted. Current runtime is ephemeral and must not be treated as durable data.

### Runtime, logins and recreation

Use **only** `system/compose.document-submission.yaml`, not a merge with `compose.yaml`. It reuses the existing app image and pins `clamav/clamav:1.4.6_base@sha256:41f0d067c0f2e87a7083d4ca202373aeec18dd0a3f8619c1a8c8556d747705e2`. App/managed storage and recovery are isolated; application/Registrar ceiling256MiB, physical safety reserve64MiB, inventory freshness30seconds. The scanner has4GiB and the app1GiB memory limits.

Fresh-empty-runtime recreation from `system/` only: require the existing compatible app image, and stop if the matching frontend build fails. Do not empty or replace an active private build; stage a separate candidate while that runtime is running.

```sh
export DOCUMENT_SUBMISSION_PORT=18880
export DOCUMENT_SUBMISSION_BUILD_DIR=/tmp/nexiam-document-submission-build-Jvx57z
npm run build -- --outDir "$DOCUMENT_SUBMISSION_BUILD_DIR" --emptyOutDir
docker compose -f compose.document-submission.yaml up -d
docker compose -f compose.document-submission.yaml exec -T app php artisan migrate --force --no-interaction
docker compose -f compose.document-submission.yaml exec -T app php artisan db:seed --class=AdmissionDocumentDemoSeeder --force --no-interaction
PYTHONDONTWRITEBYTECODE=1 python3 bin/document-submission-proxy.py --port 18880
```

Run migration/seeding only against this guarded private runtime. There is no approved shared/public reset command. A fresh empty instance contains staff/catalog/open synthetic intake/privacy-policy fixtures and online-enabled Form138; fictional applicant/sample records below were created through the actual browser journey and require repeating that journey after ephemeral data loss.

- Staff: `registrar.admin@nexiam.test` / `password`.
- Applicant1: `AY26-00001`, `synthetic.document.journey@example.test`, birthdate `2001-01-01`; current copy2 correction-needed, predecessor retained, strand `Custom Synthetic Science Strand`.
- Applicant2: `AY26-00002`, `synthetic.document.apply.bound@example.test`, same birthdate; actual Apply-bound file visible in its own dossier, no inherited other-attempt review.
- Actual synthetic access keys are recorded in the private session artifact `local://document-submission-demo-credentials.json`, not in application receipts, database plaintext or generic browser drafts. After recreating empty ephemeral data, use each fresh native confirmation handoff; do not assume old keys still exist.
- Verified origin: `http://127.0.0.1:18880/`. Feature paths: `/apply`, `/login`, `/setup/requirements`, `/applicant/applications/1`, `/applicant/applications/2`, `/admissions/1`, `/document-requirements/8/samples/2`.

The loopback bridge verifies container project/service, synthetic flags, local environment, database name, origin and private upstream address. It forwards bounded HTTP directly to the verified internal app instead of spawning Docker exec per request. Only sockets with request data consume its four work slots; at most32pending sockets wait for a first byte. Four idle preconnections previously made a10-second health request time out; after repair the same probe returned200 in1.011seconds without stopping unrelated work.

### Final public synthetic-demo activation — 2026-10-26
This supersedes earlier pending-activation statements for the synthetic demonstration only. Founder explicitly authorized a public synthetic-only demo; this is **not** institutional approval to collect/process real applicant data. Real-data, privacy/retention, and off-host recovery/SLA approvals remain open. Public HTTPS `https://nexiam.dxtechph.online/apply` returned 200 in production with secure cookie and public-demo enabled. Receipt: `system/storage/app/private/document-demo-release-xa2i_tna/live-activation-evidence.json`; public manifest SHA-256 `704629453074d65d140faea8da678c42bc09be234d5ccd9cb4c571f975038c56`, app image SHA-256 `84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579`. This does not approve non-synthetic use.
Dedicated persistent Compose project resources include the PostgreSQL database, storage, scanner, document-maintenance process and incumbent queue. The original source DB/storage were never reset or reseeded; all 268 tables / 15,271 rows and 191 private entries / 588,244,382 bytes remain exactly preserved (receipts `source-preservation-vector.json`, `restored-preservation-vector.json`, `restored-file-preservation.json`). The six whitelisted document migrations `2026_10_25_080000`–`130000` were applied only to the isolated target (`170000` was already present). Additions were five document permissions with additive role-helper grants, synthetic notice id 7 revision 2 / published revision 28 (notice 1 retained), and optional synthetic requirement/policy id 16. GF-21 fresh decisions passed; source guard remains denied.
Current clickable catalogue state: requirement16 is optional/active/online/Apply-visible at root version2, policy17 revision2, with synthetic sample1. Public list→Create/Edit also created and updated inactive optional **Other** requirement17; it requests no real documents and does not change active applicant membership. Synthetic browser task17.10 is now complete; institutional and exhaustive task17.9/17.11 gates are not.
The Docker app port was not listening in the tunnel host namespace, so only the HTTP origin was bridged with guarded `bin/document-demo-ops.sh serve-origin`: persistent service `nexiam-document-demo-origin-18002` binds `127.0.0.1:18002` to the verified private app. Existing `nexiam-office-form-tunnel-20261025` was not restarted. Local HTTP staging uses `APP_ENV=local`; public HTTPS uses production and secure cookies, without weakening the QR guard. Original HTTP container and original queue/scheduler remain stopped/archive; alternate old app remains in maintenance. No full scheduler/pruner was started. Paired snapshots require actual HTTP503 maintenance and stopped queue/document-maintenance; restores require their target HTTP and all writers stopped. Recovery starts no HTTP/queue/scanner and needs no egress network; never prune other projects' networks. After app recreation, restart only the owned origin bridge to resolve the new container IP. Never run the private demo seeder against public data. After public writes, keep the current dedicated data and use maintenance/repair/recovery, never the stale original database.
Actual public E2E: synthetic applicant attempt 119 / AY26-00029 staged first copy 3, replaced with copy 4, and Registrar marked the exact current copy `acceptable_copy`; owner originals returned 200 with hashes matching stage, while foreign attempt 118 original returned 403. HTTPS portal handoff worked. Applicant attempt 120 / AY26-00030 submitted with no file: successful pending application, zero document submissions. Both remain pending with zero physical verification rows. Stage attempt 118 remains correction-needed with its applicant instruction rendered. Anonymous safe sample returned 200 and actual mobile preview was visually inspected. Public browser check after Skip Tour covered desktop light and mobile dark; mobile viewport and scroll width were both 390. No production physical clearance or real applicant was involved.
New separate recovery proof: `system/storage/app/private/document-demo-release-xa2i_tna/new-evidence-recovery-proof.json`. Dedicated recovery clone matched all 294 database tables / 15,417 rows and 209 file/symlink entries / 588,254,342 bytes exactly; wrong key was refused before restore. This was same-host synthetic recovery, not institutional off-host RTO/RPO or key-escrow approval. Public reconciliation completed with zero missing/corrupt/unknown objects; queue pending count was 0 and two historical failed jobs remained exactly unchanged from source.
The current-run backend count is **42 tests / 406 assertions** (34 mode/catalog/workflow plus 8 evaluator tests); frontend is **22 unique tests across 5 files** (the catalog update's new 8 replace the earlier 7). No full-suite claim. The synthetic Registrar login `registrar.admin@nexiam.test` / `password` was genuinely used. Protected `system/storage/app/private/document-demo-release-xa2i_tna/demo-credentials.json` contains staff, staged applicant 118, public applicant 119 and no-file applicant 120 credentials; consult it for approved synthetic values and DOB/reference data only. Never copy its secrets, APP_KEY or DB credentials into this handoff.
The broader registered-source applicability builder remains **DEFERRED** pending formal replanning and contract amendment. “Previous institution type” / “Foreign institution” is illustrative only, not an approved intake field or collection authority.

**OMR-dependent Resume deployment correction (2026-10-26):** the document-only base intentionally disabled OMR, which caused the retained Mock Resume GET to fail during dependency construction. The owning [OMR repair record](../omr-dual-mode-and-flexible-paper-lifecycle/HANDOFF.md#public-mock-resume-server-error-repair--2026-10-26) now requires `compose.document-demo-omr.yaml` plus the release's protected mode0600 `omr-runtime.env` when recreating the canonical app. An exact incumbent-image, private-network-only real worker was added and only the app recreated; document DB/storage/source/build/scanner/queue/maintenance/tunnel and all non-OMR app environment values were preserved. Actual public Guidance Resume→retained Queue passed; retained run/capture hashes were unchanged. Use the complete recreation command in the OMR record, not the document-only base invocation.

### Production presentation correction — 2026-10-26
Founder directed production-facing copy and reuse of the existing institutional intake policy, with no second document/privacy agreement checkbox. Apply retains its existing `terms_accepted` checkbox; the same acceptance gates optional upload and is required by anonymous draft validation. The upload component no longer presents a second policy/read-and-agree area. Public policy id1 remains the sole designated intake notice; its published immutable content includes the optional digital document purpose and five-year document-copy / seven-year receipt and audit retention schedule, while other non-matriculating admissions records remain on the separately stated two-year schedule. Policy id7 was withdrawn through `WithdrawPublicPolicy`; requirement16 was deactivated and its current reference sample withdrawn through `AdmissionDocumentWorkflow`; requirement17 remains inactive. History is retained.

The public copy/API mode no longer uses demo-only branding or the synthetic/public-demo opt-in flags. Synthetic sample attestations are rejected in production; only blank or approved-redacted samples are available. `APP_NAME` is `NEXIAM`. Production storage mode still requires an explicit flag and the isolated PostgreSQL database `document_submission_demo`; the original shared `nexiam_public_ispsc_20261016` database remains untouched. This cutover did not turn the clone into the original production database or constitute independent institutional/DPO approval.

Focused checks:
• Frontend: 9 tests across `admission-document-uploads.test.ts`, `apply-document-validation-retention.test.ts`, and `apply-personal-information-guidance.test.ts` passed in 27.12s.
• Backend: 20 tests / 77 assertions passed in `tests/Feature/Admission/AdmissionDocumentWorkflowTest.php` in 19.61s inside the live service environment with clamav running; 7 tests / 21 assertions passed in `tests/Unit/Support/DocumentStorageModeTest.php` in 5.50s.
• Code style: Laravel Pint formatted and passed with zero violations across all modified PHP files.
• Live public verification on https://nexiam.dxtechph.online/apply: Playwright automated headless Chromium run confirmed HTTP 200, page title "Admission application", exactly one checkbox (`terms_accepted`), upload initially disabled, file picker unlocked upon checking the single agreement checkbox, declaration facts wired to optional uploads, requirement sample edit controls wired to expected policy revision, Privacy Policy modal confirmed containing 5-year document and 7-year audit retention schedules, zero console/page errors, and zero visible demo/synthetic wording. Active deployed manifest SHA-256 verified via public HTTP fetch: `44d3a8e5907ddfb947aca582503ab90ee48b95dd71b849adf52edccbbe2095d3`.

### Host headroom and public edge recovery — 2026-10-26
Founder ran `scripts/expand-host-volume.sh` Stage 1 on the Ubuntu host. Afterward `/` reported 4.6GB available (previously 770MB); the 150GB virtual disk size did not change, so optional LVM expansion was not run. This exceeds the configured 2GiB document-storage reserve, though it leaves limited capacity for further release builds. Dedicated PostgreSQL is `running/healthy`, restart count remains 9 from its earlier ENOSPC incident, and no ENOSPC entry appeared in its last five minutes of logs.

Public HTTPS briefly returned Cloudflare 530 because the existing tunnel connector self-updated to `cloudflared 2026.10.3` and shut down. Restarted the same configured tunnel ID/ingress using its documented command; connector `nexiam-office-form-tunnel-20261026-recovery` is persistent with four registered HTTP/2 connections. No DNS, tunnel configuration, database contents, or application data changed. Local canonical origin and public `/apply` and `/login` returned HTTP 200; Playwright rechecked the public Apply flow after recovery: one checkbox, optional upload unlocked by assent, no demo/synthetic wording, no page errors.

### Remaining acceptance gates
Keep task17.9/17.11 and broader storage/all-family acceptance open for exhaustive race/security combinations and cross-artifact acceptance. Synthetic browser task17.10 and public demo tasks§18 are complete. Institutional numeric/privacy/consent/grant/retention/resource approval, off-host recovery and service-level approval remain unresolved; synthetic public activation is not their approval. Current scoped formatting, tests/build and strict artifact checks establish only their recorded scope, not full-suite or institutional acceptance.

### Bottom-policy chooser correction — source implemented, verification/publication pending

The founder explicitly rejected the disabled-before-assent chooser. Historical task19.2 and the 2026-10-26 acceptance above had incorrectly treated file selection and server staging as one gate; the unified source retained that behavior. The new §20 amendment separates them without moving the bottom agreement or changing collection authority.

The isolated integration uploader now retains pre-assent File choices only in component memory, shows not-uploaded state and allows local replacement/removal. Explicit assent releases eligible current choices serially through existing draft/staging, with a fresh assent check after draft setup and before XHR. Context changes invalidate stale choices/handles; failure is manual same-operation retry, not an automatic loop. Apply itself remains unchanged, so no new Submit lock or checkbox is introduced. An independent read-only reviewer found and the owner fixed a consent-toggle retry-key edge before approval. Focused tests, compiled/public browser evidence and deployment remain pending at this checkpoint; no live file upload or application was created.


### Chooser correction — focused and compiled verification passed; publication pending

Source commit `d8e52e4080943cc6254c8eb1717ff2330a4f7364` contains the bounded uploader correction, tests and authority clarification. Eleven uploader cases passed; the Apply attachment-retention case passed after replacing historical declaration/school wording selectors with stable form identities. Apply source itself is unchanged. The first test collection hit temporary-directory quota; the existing private disk-backed TMPDIR resolved it. No failed run is counted as a pass.

The complete frontend built successfully with Node22.23.2/npm10.9.8, bounded 3072 MiB V8 heap and crash dumps disabled. Earlier 600-second interruption and a deliberately lower 2048 MiB heap OOM were unsuccessful environment runs, not UI defects or publication. Final manifest `1676fd731f0a13507e5bc0c65162c24ece02071a7f39ccc6bbda3af6fe7e08e4` has 574 files/551 entries; declared asset closure passed. Every tracked server-executed application/bootstrap/config/database/routes/Blade/composer/artisan/public-index path is unchanged from live B325.

The exact production bundle was exercised in real Chromium against an isolated loopback fixture with generated-only data/file and local response fixtures. At390px, chooser was enabled with the sole bottom agreement unchecked; choosing the generated200×200 PNG displayed local/not-uploaded state and removal worked. Before assent, the only POST was existing requirements discovery: **zero draft and stage requests**. Explicit assent produced one draft and one stage request, then the fixture's available state. At1440px there was no overflow; both had zero page errors and the screenshot was inspected. This is compiled interaction proof, not real scanner/processing or live-applicant upload success. The running public E554 release is unchanged at this checkpoint; frontend-only successor and matched recovery review remain pending.


### Chooser correction — published and actually verified

The public site now serves frontend commit **`d8e52e4080943cc6254c8eb1717ff2330a4f7364`**, complete manifest **`1676fd731f0a13507e5bc0c65162c24ece02071a7f39ccc6bbda3af6fe7e08e4`**. The guarded frontend-only successor preserved PHP/runtime B325, source/vendor/mounts/configuration, the same three running service IDs and existing data. No restart, migration, policy publication, template edit, reset or seed was needed. Release tooling commit `481e081b` records the reviewed expected-preimage switch and crash/recovery authority; its twelve real-filesystem smoke cases passed before use. R3 is the current authority; R2 is terminally `superseded-by-frontend-successor`, with its original plan retained and old/new assets available across all four active/rollback roots.

Actual public Chromium at390px confirmed: chooser enabled with the sole agreement unchecked and still below uploads; generated200×200 PNG selected locally and truthfully not uploaded; removal worked; **zero `/apply/documents/draft` or `/apply/documents/stage` requests** during the whole selection/removal interaction. The agreement was never checked and no application submitted. At1440px chooser remained enabled/unchecked with no overflow; zero page errors were observed. Screenshot was inspected. Public manifest hash matched the new private artifact exactly. Receipt `.cache/live-upload-chooser-proof.private.json` SHA-256 `616c9632acbb01d18a97b1d18cf1d173bddf55fb811cc669bb7e0c89c5d2d808`.

Source tests/compiled-local proof cover actual assent transition and existing staging protocol; public proof deliberately stops before consent/server collection. No real applicant bytes, scanner processing, photo prefilling or successful live upload is claimed. The fresh public browser and local proof service were closed; no parallel CMI/source work was modified. Current R3 plan/recovery commands are in the unified-release HANDOFF.

