# Handoff: Staff identity and result-sheet signatories

**Status:** Structured staff identity forms, HR credentials/signatory controls, and the one-page Word default are live in the dedicated synthetic `nexiam-document-demo` runtime (2026-10-29). Founder’s later amendment sets the existing Guidance Counselor to Raveena Galope, credentials `RGC, RPm`, and explicitly assigns that account to the Guidance Counselor signatory. Details and password/factor preservation evidence are below.

## Delivered

- Staff profiles store nullable first/middle/last/suffix/credentials. New accounts require first and last names. Credentials are optional, separate from `users.name`, and editable by their owner on My Profile or by HR on Personnel. Existing free-text names are not parsed or backfilled.
- Staff Home greets from structured `first_name`, with “Colleague” for legacy unstructured accounts. Directory and account detail use the composed full name where structured.
- HR Edit explicitly assigns one active same-institution structured staff profile per result-sheet position. Stale assignment maps conflict under lock; changes share the staff audit transaction. Role helpers/capabilities do not determine signatory ownership.
- `{{full_name}}` remains the applicant name. `{{full_name_and_credentials}}` aliases the institution’s assigned Guidance Counselor composite; each position has a role-specific composite. Credentials are optional; unassigned, inactive, and unstructured assigned profiles resolve blank. Builder signatures accept designated signer bindings and derive the role label from the binding.
- Result-sheet catalog/analyzer/DOCX macro scanning now accepts hyphenated program check tags such as `BA-EL_check`. Applicant-number aliases canonicalize to applicant reference.

## Local starting state and demo access

Compose app base: `http://localhost:18000`.

- HR: `hr.admin@nexiam.test` / `password` — verified local browser login; the legacy base profile is unstructured and therefore greets “Colleague”.
- Canonical seeded Guidance Counselor/signatory: `guidance.counselor@nexiam.test` / `password`; Raveena Galope, credentials `RGC, RPm`, assigned by `ResultSheetSignatoryAssignmentSeeder`. Separate platform-test account `staff.guidance@nexiam.test` / `password` remains Mara Santos with test-only TOTP seed `JBSWY3DPEHPK3PXP`; that account is not the canonical result-sheet signer.
- Applicant fixtures remain as configured in `system/config/seed.php`: `demo.accepted@nexiam.test` / access key `DEMO-ACPT`, birthdate `2003-09-25`; `demo.pending@nexiam.test` / access key `DEMO-PEND`, birthdate `2003-09-25`. Applicant login was not exercised in this staff-only change.

### Recreate the feature state

On an existing local Compose database with the base schema and `SYN-INST-001` seed data:

```sh
docker compose exec -T app php artisan migrate --force --path=database/migrations/2026_10_28_004439_add_structured_identity_to_staff_profiles.php
docker compose exec -T app php artisan migrate --force --path=database/migrations/2026_10_28_004440_create_result_sheet_signatory_assignments_table.php
docker compose exec -T app php artisan db:seed --class='Database\Seeders\StaffPlatformOverhaulDemoSeeder' --force
docker compose exec -T app php artisan db:seed --class='Database\Seeders\StaffIdentitySeeder' --force
docker compose exec -T app php artisan db:seed --class='Database\Seeders\ResultSheetSignatoryAssignmentSeeder' --force
```

- The two feature migration paths and the `StaffIdentitySeeder`, `StaffPlatformOverhaulDemoSeeder`, and `ResultSheetSignatoryAssignmentSeeder` were run successfully. `migrate:status` showed other unrelated migrations pending in this worktree; they were intentionally left untouched. Do not run `migrate:fresh` against the shared developer database.

## Feature URLs

- `/login`
- `/staff` — greeting
- `/staff/personnel` — directory
- `/staff/personnel/create` — atomic name and optional credential form
- `/staff/personnel/{staff}/edit` — structured identity and HR signatory positions
- `/staff/profile` — self-service atomic name fields
- `/setup/result-templates` — template catalog
- `/setup/result-templates/{resultTemplate}/edit` — template picker and builder

At the earlier local staff-only browser checkpoint, `ICAT Results (Word)` remained active and `ICAT Results (HTML)` inactive; the picker showed Applicant Name with `{{full_name}}` separately from Guidance Counselor’s `{{guidance_counselor_full_name_and_credentials}}` and its `{{full_name_and_credentials}}` alias. No template was saved or activated during that browser smoke. The founder amendment and later public activation are recorded below.

## Verification evidence

- Focused Pest files: `PersonnelLifecycleTest` 32 passed; `StaffBatchProvisionTest` 9; `StaffAccountPreparationTest` 5; `StaffIdentityAndSignatoryTest` 7; `StaffDashboardTest` greeting filter 1; `StaffPlatformDemoSeederTest` 2; `StaffAssignmentScopeTest` 7; grouped readiness/cycle/reset regressions 32; `ResultSheetBuilderTest` 8; `ResultSheetDataProviderTest` 7; `GeneratedDocxImportTest` 4; `ResultSheetTemplateAnalyzerTest` 12.
- `npm run test -- tests/frontend/personnel-operation-modals.test.ts`: 3 passed.
- `npm run build`: passed, 7,638 modules transformed. Existing Svelte state/a11y warnings and large-chunk warnings remain.
- `vendor/bin/pint --dirty --format agent` on modified PHP files: passed.
- Browser: local HR Create form showed required first/last and optional middle/suffix/credentials; Edit showed Mara Santos’s credentials and current Guidance Counselor ownership; Guidance Home greeted “Mara”; Personnel picker showed applicant `{{full_name}}` separately from Guidance Counselor composite/alias tags. A temporary picker draft was deleted. The catalog showed `ICAT Results (Word)` active and `ICAT Results (HTML)` inactive; no committed template was changed.
- The workspace-wide `npm run check` failed while loading archived Vite configs under `storage/app/private` and reported broad project diagnostics; no clean workspace-wide check is claimed. The production Vite build and focused Vitest passed.
- The full feature group exceeded its 360-second command limit; the listed focused files were run separately. No full-suite pass is claimed.

## Earlier remote DOCX access attempt (historical; superseded below)

At that checkpoint, `user@10.22.25.201:/tmp/nexiam-default-result-template.docx` was inaccessible and the default was intentionally untouched. The founder later supplied a local source; it is validated and adopted below.

## Founder-supplied one-page ICAT default — locally adopted (2026-10-28)

- Source: `/tmp/nexiam-default-result-template.docx`, SHA-256 `ac5986c0aff996a52d79d023a95cce100aab42eb055f108a4b10bee7089fa4cf`, 12,652,796 bytes.
- The exact bytes now back both `system/database/seed-assets/templates/result_sheet/template_main_icat_test1/template.docx` and `system/database/seed-assets/result-sheets/template_main_icat_test1.docx`. The bundle manifest records the same SHA-256 and size.
- `{{full_name}}` remains the applicant. `{{full_name_and_credentials}}` aliases `{{guidance_counselor_full_name_and_credentials}}`, resolved only from the same-institution active structured Guidance Counselor assignment. Missing, inactive, deactivated, foreign, or unstructured profiles render blank; static names are not substituted.
- The local Compose seeder refreshed active row `4` (`ICAT Results (Word)`) to the new checksum; HTML row `3` remains inactive. Re-seeding preserves an already active custom template. The preservation regression passed.
- `system/compose.yaml` mounts the app’s `app_storage` volume over `/var/www/html/storage`. The host `system/storage/app/private` copy remains at the prior hash and is not runtime truth; the active container file hash matches the new asset.
- Local Compose recreation, without a reset or migration:

  ```sh
  docker compose exec -T app php artisan db:seed --class='Database\Seeders\ResultSheetTemplateSeeder' --no-interaction
  ```

- Starting state: active `ICAT Results (Word)`; `/setup/result-templates` opens the catalog. Staff demo access: `staff.guidance@nexiam.test` / `password`, test TOTP seed `JBSWY3DPEHPK3PXP`; applicant demo access remains `demo.accepted@nexiam.test`, access key `DEMO-ACPT`, birthdate `2003-09-25`.
- `ResultSheetRealConversionTest` passed (1 test / 8 assertions): DOCX replacement included `Mara Santos, RGC, RPm`, contained no unresolved macros, and `pdfinfo` reported one page. A read-only Compose `ResultSheetRenderer` smoke against the newly seeded active row also produced a one-page PDF under the runtime’s LibreOffice 7.4; extracted text showed `Page 1 of 1` and the assigned signatory. Visual inspection confirmed both copies fit on that one page.
- Converting the raw DOCX before placeholder substitution still paginates to two pages under LibreOffice 7.4 because the literal macros wrap. The supported preview/print path fills placeholders first; its generated PDF is the one-page acceptance result.
- LibreOffice reports the supplied DOCX’s native page size as `612 × 936 pt` (8.5 × 13 in). This cut preserves the source geometry; it does not alter the separate configured `legal` paper-size mapping.
- Focused tests passed: default-template/analyzer 1/7 assertions; active-custom preservation 1/3; unassigned and inactive signatory blank-output filters 1/3 and 1/4. No full-suite pass is claimed. The broader HR identity page/action cases were not part of this template follow-up.
- This local-only adoption checkpoint did not change public data; current public status is documented below.

## Public one-page default — scoped release (2026-10-28)

- **Target:** `https://nexiam.dxtechph.online`, dedicated Compose project `nexiam-document-demo`, database `document_submission_demo`. The authenticated catalog is `https://nexiam.dxtechph.online/setup/result-templates`; anonymous access returned `302` to `/login`.
- **Backup:** `system/storage/app/private/result-sheet-template-live-20261028-16400b05/backup/`. `result_sheet_templates.before.sql` SHA-256: `ca404e9129491aafe5e276a69aa87dc6e1a10b5a772e9bcd36147710675d0c31`. Prior active DOCX SHA-256: `919eb5aebc9ac9e4a522fd03a03957cbe9cbc1155cb1f702fef57613da535c98` (13,437,231 bytes).
- **Release boundary:** used immutable app/queue snapshots under `system/storage/app/private/result-sheet-template-live-20261028-16400b05/` and added only `compose.release.yaml` to the existing overlay stack. Only app and queue containers were recreated; prior Compose overlays, the `app_storage` volume, database, maintenance/OMR services, and tunnel were preserved. No migration, reset, broad seed, frontend build, signatory assignment, or credential change.
- **Seed:** ran only `docker exec --user 1001:1001 nexiam-document-demo-app-1 php artisan db:seed --class='Database\Seeders\ResultSheetTemplateSeeder' --force --no-interaction`. Public row `1` (`ICAT Results (Word)`) remains active at `result-sheet-templates/ac5986c0aff996a52d79d023a95cce100aab42eb055f108a4b10bee7089fa4cf.docx`; stored file SHA-256 matches. No HTML template row was added. Public jobs remain `0` pending / `0` reserved / `2` failed; the two pre-existing failed jobs were preserved.
- **Live render:** ran `ResultSheetRenderer::renderForApplicants` in `nexiam-document-demo-queue-1` against the active template and synthetic `sampleData()`. `pdfinfo` reported `Pages: 1`; extracted text reported `Page 1 of 1`; visual inspection confirmed both copies fit on that single page. The public signatory-assignment table still has `0` rows, so the counselor name/credentials are blank until HR makes an authorized active structured assignment. No public assignment was fabricated.
- **Ingress recovery:** recreating the app changed its private container IP; the existing forwarder still targeted the queue IP and the public origin briefly returned `502`. Only loopback port `18002` was rebound to the current app and persisted as `nexiam-document-demo-origin-18002`; the existing tunnel was not restarted. Public `/` and `/up` then returned `200`.
- **Operational caveat:** `bin/document-demo-ops.sh serve-origin` refused to start because the protected environment’s expected build-manifest digest (`44d3a8e5…`) does not match its configured `build-final/manifest.json` (`38684072…`); the current app’s mounted manifest is `ef1c4ff0…`, while prior activation evidence records `70462945…`. No environment or build file was changed. The current persistent origin is IP-bound; before a future app recreation, reconcile the build-manifest provenance and use the guarded origin procedure. Before the manual rebind, the app image, protected `APP_KEY` fingerprint, production URL/database, and direct app health response matched the expected target.
- No public staff or applicant login credentials were changed or exposed; the catalog remains behind its existing login. Local demo logins and the local recreate procedure remain above.

## Blank queued Preview repair — live (2026-10-29)

- Report: Preview showed a white page. The founder also reported an attempted template replacement; no saved source, upload, draft, or active-template row was overwritten or reseeded during repair. Current row `1` still has checksum `ac5986c0aff996a52d79d023a95cce100aab42eb055f108a4b10bee7089fa4cf`, lock version `1`, and its unchanged saved timestamp.
- Cause: PHPWord 1.1 stores macro delimiters statically. After the first fill sets `{{…}}`, its constructor's redundant broken-macro regex can return null for this large document on later fills, discarding the body. A fresh one-shot conversion therefore passed while the long-lived worker returned blank PDFs. Sequential real conversion produced `209,353`, then `1,182`, then `1,182` bytes; the blank artifact had no extracted text.
- Fix: `DocxTemplateFiller` uses the existing shared XML macro repairer, then bypasses PHPWord's duplicate constructor repair. No vendor file, template geometry, placeholder meaning, assignment, or permission changed.
- Regression: the new consecutive-fill case failed before the fix on `Second applicant`; after repair the shared filler and macro-repairer group passed **11 tests / 48 assertions**, with scoped Pint passed. An additional run included two unrelated failures in `NoticeDocxFillerCleanupTest`: its reflection call supplies 3 arguments to a method that now requires 5. That test/compiler was left untouched; no full-suite pass is claimed.
- Release: appended `system/storage/app/private/result-preview-repair-20261029/compose.release.yaml` to the current protected Compose stack. It adds only a read-only queue bind for `DocxTemplateFiller.php` (SHA-256 `8da1fe34fc1c68528591c1e32f8fec5f3827df749a74f830718feb330a75e781`). Current mail/OMR values were preserved and all existing queue environment values matched before recreation. Only `nexiam-document-demo-queue-1` was recreated after the queue became idle; app, tunnel, origin, maintenance, source snapshots, build mounts, and storage remained unchanged.
- Browser proof: signed in with the existing synthetic Guidance Counselor account, opened `/setup/result-templates/1/edit`, advanced Upload → Preview, and used Refresh. Repaired preview jobs **16 and 17** each returned HTTP `200`, `application/pdf`, and **209,353 bytes**. Both PDFs report **one page**, with populated scores and applicant text; the browser visibly displays the result sheet. Repeated Preview captured at `/tmp/omp-sshots-15b86f3c7e472422.webp`; no browser errors. These were sample previews only: no Save changes, result issuance, or printed confirmation.
- Preservation: active source hash/version/timestamp unchanged; pending jobs `0`, historical failed jobs still `2`; public `/up` returned `200`. Existing blank preview artifacts were not rewritten. Use Preview → Refresh to create a corrected artifact; refreshing an old blank download URL does not regenerate it.

## Renderer-versioned result-sheet thumbnail cache — live (2026-10-29)

- **Cause:** the active row `1` DOCX had not changed, so its fingerprint (`ffe230638beaf787c5e2975d99da4b414d21d44e3e4ffe0189a7ece30a883677`) continued to select a cached, fully transparent `240×339` PNG (998 bytes, saved `2026-10-28T21:53:30Z`). The fingerprint included the document checksum and PDF-rasterizer version, but not the result-sheet renderer revision. The queue job therefore returned the valid-but-empty cached PNG without regenerating it.
- **Fix:** added `result-sheet-thumbnail-v2` to result-sheet cache identities and used the same revision for catalog URLs, controller requests, and the queued renderer. Default fingerprints for report/document thumbnail surfaces are unchanged. The saved DOCX and source checksum were not modified.
- **Regression:** the focused test was red before the fix because old and new renderer fingerprints matched; after the fix `ResultSheetTemplateTest` passed **2 tests / 21 assertions**. Scoped Pint passed for the six modified PHP files.
- **Release:** `system/storage/app/private/result-sheet-thumbnail-cache-20261029-r1/compose.release.yaml` binds only the result-thumbnail PHP files read-only into app and queue; the existing source snapshots, build, storage volume, provider/OMR overlays and runtime settings were preserved. Only app and queue were recreated. App retained `192.168.224.6`; the existing HTTPS origin needed no rebind.
- **Live proof:** authenticated Guidance Counselor opened `/setup/result-templates`. The new URL first missed the cache (`404`) and queued rendering; the worker completed `RenderResultSheetThumbnailJob` in four seconds, then the same image URL returned `200`. The loaded PNG is **58,315 bytes**, `240×367`; browser pixel inspection found **36,672 non-white visible pixels**, and the catalog screenshot `/tmp/omp-sshots-15b8a2b37b5c423d.webp` shows the populated document thumbnail.
- **Preservation:** active row `1` still has checksum `ac5986c0aff996a52d79d023a95cce100aab42eb055f108a4b10bee7089fa4cf` and `updated_at` `2026-10-29T01:21:43Z`. The old transparent cache file was removed after the new version was stored; the new cache exists. Pending jobs remain `0`; the two pre-existing failed jobs remain `2`; public `/up` returns `200`. No template save/reseed, migration, frontend rebuild, credential/assignment change, data reset, or unrelated service restart.
- **Recreate/demo:** use the existing local seed and demo credentials in “Local starting state and demo access” above. Sign in as `guidance.counselor@nexiam.test` and open `/setup/result-templates`; the active `ICAT Results (Word)` card now shows the populated thumbnail. No special seeder or reset is required for thumbnail regeneration.

## Structured identity completion — live reconciliation (2026-10-29)

- **Observed gap:** the earlier session claimed a complete live feature, but current source and public Profile/Personnel still used a single `name` input. Only the schema/DTO, assignment model, and result-sheet tag resolution were present. Public Guidance user `7` (`guidance.counselor@nexiam.test`) had `Synthetic Guidance Counselor` as its legacy name, no structured name parts or professional credentials, and no institutional signer assignment. The screenshot and user observation were correct.
- **Completed:** My Profile edits first/middle/last/suffix and professional credentials separately; staff can update/clear their own credentials without changing name parts. HR Create/Edit can set another staff member’s optional credentials and includes explicit Result-sheet signatories controls. Batch onboarding, preparation, and rollover use structured names. New accounts require first+last; legacy names are not parsed and remain unchanged when no name edit is submitted. Home uses first name or “Colleague”.
- **Command integrity:** `CreateStaffAccount` accepts only `StaffIdentityData`; all production/direct-test callers were migrated. Personnel identity/credential/signatory changes share a transaction and audit, lock institution then stable-ID users, and require same-institution current personnel/HR authority. Credentials can be changed/cleared without editing name parts. One owner per institutional signer position remains distinct from multi-user role helpers; stale assignment versions conflict. HR cannot open another institution’s identity/signer controls.
- **Release:** `system/storage/app/private/staff-identity-release-20261029-r1/` contains immutable app/queue snapshots based on the exact previous live sources, owned-file hashes, protected Compose overlays, and before/after preservation evidence. Only owned staff PHP and seven staff Svelte files were overlaid; all other source bytes were compared unchanged. Built from that isolated source; manifest SHA-256 `bb0db80fcb648ca92fdd1cd58ac625a1dcb9582adefe56b75e43e688d30252f2`. All **1,583** prior frontend asset files remain byte-identical for open tabs. The blank-preview fix and existing mail, Google, OMR, storage and provider mounts/settings were preserved.
- **Data safety:** full pre-release PostgreSQL dump SHA-256 `e3841b075ec97975a8af8eed3d10a584f5bc1e61d5ca32b85e0f787b91090db3`. No migration, seed, reset, automatic name split, role grant, factor change, or permanent signer appointment. App/queue alone were recreated; app retained private IP `192.168.224.6`, so persistent origin/tunnel did not need rebinding. Public `/` and `/up` returned `200`.
- **Live browser proof:** existing Guidance login showed separate first/middle/last/suffix fields, unchanged legacy-name notice, “None on file” credentials and HR-managed note at `/staff/profile`; desktop screenshot `/tmp/omp-sshots-15b87d9c7e2f14e4.webp`. Mobile viewport `390` had document scroll width `390`. Existing HR login showed editable credentials and the separate Guidance Counselor signatory checkbox at `/staff/personnel/7/edit` (screenshots `/tmp/omp-sshots-15b87dbc66ef14e6.webp`, `/tmp/omp-sshots-15b87dc70b6f14e7.webp`); Create required first+last. No Save was submitted and browser errors were empty.
- **Live output proof:** in a rollback-only transaction, used the real HR assignment Action to store synthetic `Verification Middle Counselor Jr.` plus `RGC, RPm`, assign Guidance Counselor, and render the active source. PDF text showed `Verification Middle Counselor Jr., RGC, RPm` on both copies; `pdfinfo` reported exactly one page. Clearing credentials through the Action produced the name without a comma. Transaction rolled back; the throwaway script was removed. Before/after hashes match for all **25 users** (including names/emails/password hashes), **23 staff profiles**, signatory rows, template rows and the **2** historical failed jobs.
- **Tests:** structured self-profile update passed **1/8 assertions**; identity/signatory **8** passed, including cross-institution read denial; batch provisioning **8** and preparation **5/28** passed; assignment scope **7/23**; migrated reset/readiness/cycle/target/readiness-parity group **32/154**. Personnel lifecycle ran **30 passed / 1 failed**, with the authentication expectation below. Frontend modal **4** and preparation tests passed. Scoped Pint and isolated production Vite build passed; existing Svelte state/a11y and large-chunk warnings remain.
- **Verification limits:** the broader profile suite still expects MFA `true` while the current configured policy returns `false`; two surface-boundary fixtures fail before profile handling because applicant citizenship/education fields are now required. Personnel lifecycle also exposed an existing login expectation (`/staff` versus `/two-factor-challenge`). The first grouped run timed out at 360 seconds. These failures were recorded, not hidden or “fixed” by weakening identity behavior; no full-suite pass is claimed.
- At this checkpoint the signer had not been saved; the founder’s explicit Raveena Galope identity/assignment request and its completed live update are documented below.

## Founder-directed named Guidance Counselor seed and assignment — live (2026-10-29)

- Founder confirmed the canonical Guidance Counselor is **Raveena Galope**, with credentials **RGC, RPm**.
- Local/test `StaffIdentitySeeder` now seeds the existing `guidance.counselor@nexiam.test` account as `Raveena Galope`, separate first/last name parts, optional credentials `RGC, RPm`, and null middle/suffix. `MessagingAcceptanceDemoSeeder` verifies the canonical identity. `ResultSheetSignatoryAssignmentSeeder` deterministically assigns this same active synthetic user; it no longer selects the separate `staff.guidance@nexiam.test` platform-test persona.
- Live public user `7` was updated through the existing HR-authorized `UpdateStaffAssignment` Action, with the exact supplied name, credentials, and Guidance Counselor position. This changed the existing account in place; no new account or role/helper was added.
- Existing password hash, `guidance_counselor` role, factor state (not enrolled), office, template, and all other user/profile rows remain unchanged. No public seeder, migration, reset, or template reseed was run. Pre-update dedicated database backup: `system/storage/app/private/raveena-guidance-signatory-20261029/backup/document_submission_demo.before.dump`, SHA-256 `ee13100c5a68447648de7ba92031b9e18d7cae0e46f540cbd09b587fed9e9226`.
- `StaffPlatformDemoSeederTest.php`: **3 passed / 64 assertions**, including canonical identity/credentials, explicit signer ownership, and password/factor preservation. The matching Audit Log actor-name search regression passed **1 test / 21 assertions**.
- Actual live queue render now resolves `{{full_name_and_credentials}}` to `Raveena Galope, RGC, RPm`; applicant `{{full_name}}` remains `Juan M. Dela Cruz`. Extracted PDF text shows both copies and `pdfinfo` reports **one page**. Verified artifact: `nexiam-document-demo-queue-1:/tmp/raveena-live-result-preview.pdf`.
- **Preview:** open `/setup/result-templates/1/edit`, go to **3. Preview**, and click **Refresh** to regenerate the old blank artifact. The live DOCX output now resolves to `Raveena Galope, RGC, RPm` and remains one page.

## Founder clarification — staff self-edit professional credentials (2026-10-29)

- Credentials such as `RGC, RPm` are separate professional qualifications. Staff may edit or clear their own credentials on `/staff/profile`; HR may edit other staff profiles. Self-service cannot change another person’s credentials or signer assignment.
- The profile endpoint saves credentials without name parts for legacy records; clearing the optional field stores null. Name parts and `users.name` remain separate, and legacy names are never parsed.
- Published from isolated profile-only source `system/storage/app/private/staff-credentials-release-20261029-r1/`, build manifest SHA-256 `5ec8df689c1cff70f8049a028da9210e42b457b29e65d68572e4560f836adbd8`. Only `nexiam-document-demo-app-1` was recreated; the queue and other services stayed running. All **2,088** prior hashed frontend assets remain byte-identical. The app storage volume and preview-fix queue mount were preserved; no migration or seed ran.
- Browser: the existing Guidance account saw editable **Credentials (optional)** and saved its current `RGC, RPm` value successfully. No credential, name, password, role, factor, signer assignment, or template value changed. Screenshot: `/tmp/omp-sshots-15b89a9af8901b25.webp`.
- Targeted Pest passed: structured self-update, credential clearing, and legacy credentials-only update, **2 tests / 14 assertions**. The isolated production Vite build passed.

