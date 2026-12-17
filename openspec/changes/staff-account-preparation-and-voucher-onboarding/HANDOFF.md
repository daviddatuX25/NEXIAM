# Staff account preparation and voucher onboarding — main-source handoff

## Delivery status

**Source integrated and founder-authorized public staff release published.** The public `/staff` scanner correction is now verified live. The combined-source recipient flow and focused checks remain the private acceptance evidence below; public verification used an existing account without creating recipients or redeeming vouchers. No new feature scope was added.

- Isolated source: `/tmp/nexiam-staff-preparation-20261020`.
- Application: `/tmp/nexiam-staff-preparation-20261020/system`.
- Owner: `staff-account-preparation-and-voucher-onboarding`.
- Approval brief: `implementation-spec.md` (done; frozen intent preserved).
- Main working tree: `/home/user/Projects/NEXIAM` — feature source, migrations, behavior tests and owning contracts integrated. The requested commit boundary is feature-owned files and staff-only shared hunks; unrelated work remains outside it. No push was requested.
- Source reference: original HEAD `57837a1da049f408901e65f7396aa63ea44574c7`, plus existing uncommitted source copied at isolation. This is NOT a clean-HEAD checkout; do not treat every snapshot/original difference as feature work.
- Source integration itself performed no public migration or publication. The later, separately authorized public release applied only the five staff migrations and published matching assets under maintenance; no account reset, seed, credential change or unrelated migration was performed. Current app containers bind-mount main PHP, so source integration was never entirely runtime-isolated.
- The snapshot is under `/tmp`; preserve it before OS cleanup. Do not overwrite the concurrent workspace to preserve it.

## Quick login scanner modal correction (2026-10-21)

The authenticated staff scanner already used a dialog. The sign-in scanner still rendered below the login card; replaced only that wrapper with the existing portaled `Dialog` primitives. QR classification, applicant authority, voucher redemption and manual-entry behavior are unchanged. External/unsupported QR URLs remain rejected, not followed.

- Focused login/classifier/general-scanner/applicant-lookup checks: **18 passed / 4 files**,19.49s. Updated the existing cancellation regression to require a named dialog and retained entered email. Initial extra assertion about jsdom hiding background inputs was invalid for the existing dialog primitive and was removed; actual modal focus behavior was checked in the browser instead.
- Production build passed **69 seconds**. Mechanical design detector returned `[]`.
- Actual public1365px/390px: centered fixed overlay, `aria-modal=true`, focus inside, Cancel and Escape close it, entered email retained, focus restored to Scan QR code, mobile scrollWidth390, browser error entries `[]`. Headless camera absence produced the expected no-device/retry state, not a physical-scanning acceptance claim.
- Published only the isolated login-modal build,552 verified assets per destination, retaining prior files/manifests. Entry `assets/app-yGHDMjBk.js`; manifest SHA-256 `bfe79d53f47e97e32689afa01082daf9e26f75075336973f58ffd741c6e8e7b0`. No backend/schema/policy change, reset, seeding or unrelated frontend publication.
- Screenshots: `/tmp/omp-sshots-15ae075f45671b28.png` (desktop), `/tmp/omp-sshots-15ae075fd1e71b29.png` (390px). Previous manifests: `/tmp/nexiam-staff-commit-20261021/modal-previous-{0,1}.json`.


## Authenticated staff scanner omission — corrected and published

Founder reported `Scan Applicant QR` on the public `/staff` page after integration. The earlier change covered `Auth/Login.svelte` only; `StaffLayout.svelte` still opened the applicant-only shared modal. This was an implementation coverage omission, not merely a stale label.

The main-source global staff entry now says **Scan QR code** and the existing modal supports exact same-origin staff vouchers as well as authorized applicant lookup. Voucher secrets are classified locally, never sent to the applicant resolver. Detection pauses scanning and offers a warned, explicit transition to existing setup; it does not redeem the voucher, log the current user out or replay a staff action. Applicant reference/name controls remain capability-bound. Context-specific applicant actions reject vouchers locally instead of changing purpose. Manual voucher entry remains available.

Evidence: mounted general-scanner tests failed **3 of 4** before correction; scanner/login/classifier/lookup checks then passed **18 tests / 4 files**. The private combined-source Vite build passed **73 seconds**. Actual compiled desktop staff button → general modal → warned manual voucher transition → cancel → existing applicant reference controls was exercised; the390px voucher warning surface was visually inspected. No backend/schema/credential mutation was required for this correction.

**The correction is now live on the public URL.** The coordinated release below supersedes the previous asset hold for staff onboarding only. Actual authenticated desktop/390px general QR entry, voucher warning, cancel, manual voucher form and preservation of the existing staff session were verified. Final Kit layout and concurrent applicant UI were excluded from the published build.


## Main-tree integration verification

The integration used an explicit allowlist of **80 application/test files**, additive feature routes, retirement of the obsolete source-text-only personnel test, and this owning OpenSpec root. Existing files were hash-anchored and checked for intervening edits; no whole-snapshot copy into the main tree occurred.

Preserved current parallel behavior:
- Results Notifications definition/import in the Setup registry.
- `application_suggestions` capability in Setup.
- The AD-15 final-only versus OMR readiness operation parameter.
- Unrelated current routes, scoring/release/OMR source, deployment configuration and public assets.

The existing incomplete duplicate voucher-issuance edit and unused local authenticator state were reconciled with the tested feature implementations, not carried forward as syntax errors or a second security-state source.

QA `.env`, Compose override, private fixture seeder, database/storage/PDF captures, dependencies and generated frontend assets were **not** copied into main. Integration checks used a fresh copy of the combined working source at `/tmp/nexiam-staff-main-integration-20261021`, with independent dependencies, storage, PostgreSQL volume and loopback ports. No test, build or migration ran against the shared/public database.

| Combined-source check | Observed result |
|---|---|
| Focused backend set below | **132 passed / 1,239 assertions**, 137.19s |
| Focused frontend set below | **21 passed / 5 files**, 33.08s |
| Full Vite production build | **Passed, 73 seconds**, wall time 74.75s |
| Fresh private PostgreSQL migration chain | All applied, including current AD-15 and all five staff migrations |
| Scoped PHP formatter | Feature PHP checked privately; only import/blank-line adjustments in two feature test files, carried back without application changes |
| Actual compiled 390px recipient flow | HR voucher issuance → manual voucher entry → recipient email → local password → required authenticator/TOTP → recovery acknowledgment → truthful finish → rendered Guidance Support `/staff`; browser error entries `[]` |
| OpenSpec strict validation | Passed in the main tree |

Private integration project: `nexiam-staff-integration-20261021`. Application: `http://127.0.0.1:18204`; Mailpit: `http://127.0.0.1:18205`. The private-only fixture is the guarded `StaffAccountPreparationDemoSeeder` in that verification copy, not in main. Synthetic operator logins/factor procedure below remain applicable there; the verified recipient is `qa.integrated.recipient@nexiam.test` and has completed setup. New one-time voucher secrets are intentionally not recorded here.

Verification commands run from the combined copy's `system/`:

```bash
docker compose -p nexiam-staff-integration-20261021 -f compose.yaml -f compose.staff-integration-qa.yaml up -d --no-build app postgres mailpit
docker compose -p nexiam-staff-integration-20261021 -f compose.yaml -f compose.staff-integration-qa.yaml exec -T app php artisan migrate --no-interaction
docker compose -p nexiam-staff-integration-20261021 -f compose.yaml -f compose.staff-integration-qa.yaml exec -T app php artisan db:seed --class=StaffAccountPreparationDemoSeeder --no-interaction
```

The backend/frontend file lists below were rerun against this combined source using the integration project/override above. The generic route-list command remains blocked by the unrelated unresolved `KnowledgeSourceController`; actual feature HTTP routes execute and the focused suite passes. The minimal QA issuer's executive Home request returned 404 before direct authenticated Personnel access; the recipient's real post-setup `/staff` landing rendered successfully. Broader institution/executive-dashboard fixture qualification was not added to this integration.

### Founder-authorized public release (2026-10-21)

The founder explicitly selected **Deploy the public release** after the prior hold. Followed [`system/README.md` — Staff preparation release ordering](../../../system/README.md#staff-preparation-release-ordering): verified the actual public database/workers, preserved `APP_KEY`, backed up, entered maintenance, drained only the public queue, applied five scoped forward migrations, published the complete matching asset set, recreated the public worker with its existing image and correct asset mount, then verified and reopened.

No demo seeding, password/factor reset, account activation or voucher issuance was performed. Six unrelated pending migrations were deliberately left pending. No `migrate:fresh`, key generation, database restore, source overwrite, branch switch, commit, push or orphan cleanup was performed.

The sections below retain the earlier isolated implementation evidence and private recreation history. Real Google OAuth consent/callback and physical printed-paper phone scanning remain external acceptance gates; they are not replaced by test doubles or PDF-raster decoding.

#### Release and preservation evidence

- Runtime/database: `nexiam-system-https-test-app-1` (public HTTPS origin, port18002), `nexiam-system-public-ispsc-app-1` (port18155), shared `public_ispsc_storage`, and `nexiam_public_ispsc_20261016` on `nexiam-system-postgres-1`.
- Durable private backup/evidence directory: `system/storage/app/private/staff-release-backups-20261021/` in the host working tree, mode0700; contains the quiesced dump, release evidence, previous manifests, source preimages/guards and preservation vectors. Staging and the earlier preflight backup remain in `/tmp/nexiam-staff-public-release-20261021/`. Neither directory is published as an asset.
- Quiesced PostgreSQL backup: `system/storage/app/private/staff-release-backups-20261021/public-quiesced-before.dump`,192,580,498 bytes, mode0600, SHA-256 `456f5d8dfacac9b4328757084a7939e74901313612479e0f2c2f3668085a19a1`; host-retained copy hash matches. `pg_dump` succeeded; `pg_restore --list` read3,207 archive entries. No restore rehearsal or live restore was performed.
- Existing row counts and canonical full-row digests matched before/after migration for ten tables: users, staff profiles/authentication states/attempts/provider identities/recovery codes/vouchers, admission attempts, result releases and Kit versions. Only newly added nullable/default metadata was excluded from digest comparison. All43 users and26 staff profiles were preserved.
- Reused the verified isolated build, not a whole current-main rebuild: only three new staff page entries, no removed page entries; held equal-column Final Kit layout and concurrent applicant redesign excluded. Preserved live AD-15's pre-layout `Show.svelte` hash `949f3bf764cc3902645bc4fd6d4465d0dd315bdf98bd133af085ea20994ceeb1`.
- New entry `assets/app-C4xtdV8D.js`; manifest SHA-256 `dc31b3adf67893aada2374bfa2fa641eeb0d1c6e853addac73de01776168b176` at both `system/public/build` and `system/storage/app/nexiam-public-build`. Verified549 manifest-referenced files plus QR worker/viewfinder worker/WASM:552 assets per destination,1,104 byte-hash checks. No same-name content collisions. Old assets and prior manifests retained; switches used atomic renames.
- Guarded61 staff-owned source inputs against intervening changes. Public queue alone was recreated; existing image `sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579` and `APP_KEY` preserved. Its stale temporary build bind was replaced with `system/storage/app/nexiam-public-build`. Other containers were not stopped or removed.

Exact migration command, executed once against the public database:

```bash
docker exec nexiam-system-public-ispsc-app-1 php artisan migrate --force --no-interaction \
  --path=database/migrations/2026_10_20_120000_allow_pending_staff_email.php \
  --path=database/migrations/2026_10_20_120000_create_staff_account_operation_receipts.php \
  --path=database/migrations/2026_10_20_120100_add_reset_protection_to_staff_authentication_states.php \
  --path=database/migrations/2026_10_20_120100_create_staff_setup_email_verifications.php \
  --path=database/migrations/2026_10_20_120100_create_staff_voucher_batch_row_receipts.php
```

All five completed:15.36ms,28.79ms,3.10ms,14.95ms,17.85ms respectively.

#### Public acceptance and remaining rollout gates

- Public login and new entry returned **HTTP200** after maintenance was removed. Downloaded entry SHA-256 `8ce594235509f9bc1a4a03ca2c96168e007eeacdece5e309eac0b749958c46a9` matched staged bytes. QR decoder worker and WASM each returned200.
- Existing documented staff password login rendered `/staff`; actual button reads **Scan QR code**. General modal retains authorized applicant Reference/Name controls. Manual voucher choice shows the session-replacement warning; Cancel restores controls. Explicit Open voucher setup renders the voucher-reference/fallback-code form; returning to `/staff` proves GET entry did not sign out or redeem anything.
- Actual390px navigation → general scanner → voucher warning rendered with document scrollWidth390. No observed application browser errors. Screenshot evidence: `/tmp/omp-sshots-15ae01b97d10c767.webp` (desktop warning), `/tmp/omp-sshots-15ae0218a550c768.webp` (mobile warning).
- Maintenance is **off**. Public worker is **running**; pending jobs0, failed jobs0. Full recipient voucher→email→password→required MFA→staff-access acceptance remains the previously exercised private flow, not a claim of public onboarding or factor changes.
- **Before real staff rollout:** actual HTTPS runtime still has `CIAM_MFA_ENABLED=false` and SMTP directed to Mailpit. These existing settings were preserved, not represented as enforced public MFA or real mailbox delivery. The separate port18155 production service has MFA enabled but mail transport `array`; it is not equivalent to the actual HTTPS runtime. Production transport/policy configuration and external mailbox acceptance remain necessary.
- Real Google OAuth consent/callback and physical printed-paper phone scanning remain unverified. Do not substitute provider doubles or PDF-raster decoding for these checks.
- Integration status: feature source/tests/contracts are in main working source; public staff schema/assets are published; private QA environment/seeder/data remain outside main. Concurrent source remains untouched. Prior manifest backups are available for guarded frontend rollback; do not blindly reverse email nullability or restore an old database over newer writes.



## Implemented behavior

1. Shared current-institution readiness: active-program explicit Program Head coverage, active-department Dean ownership, central-office people, missing/conflicting/inactive scope and separate employment/setup/voucher status. HR, own-office managers and department-scoped Deans receive only their authorized projections; Setup-only summaries expose no personnel identities.
2. Separate reviewed preparation: identified people, optional email, existing head assignment, multiple missing-program choices, explicit transient recipient counts and nonproduction fictional mode. Signed expiring review fingerprints, locked scope/coverage checks and per-row actor/institution/purpose/payload receipts prevent duplicates/replay.
3. Missing Dean preparation uses canonical `program_head`, never an invented permanent Dean role. It does not assign Department ownership or falsely mark coverage complete. Authorized Admin Office users finish ownership in existing Departments; HR without that capability receives instructions rather than new privileges.
4. New/full-reset accounts are Awaiting setup. No distributed/default password. Normal login methods remain blocked until recipient setup completes. Directory edits cannot inject a known replacement password; password recovery uses existing restricted vouchers.
5. Explicit protected full reset: fresh operator password/TOTP, reason, selected targets, security generations, exact batch proof, scope/self/protected/last-usable-HR checks, serialized institution boundary, per-row rollback/receipts and truthful partial results. Identity, employment, assignments and business history remain intact.
6. Initial activation expiry: 24h, 7/30/90/180 days, future custom date/time and HR-only no expiry. Recovery stays finite. Reprinting does not reissue; replacement explicitly invalidates prior same-purpose slips and unfinished attempts, including consumed-voucher attempts.
7. Private grouped A4 **four-up** cut-out vouchers via the document compiler, QR quiet zones and individual-slip alternative. Four-up was selected after actual DomPDF evidence; no unreadable eight-up claim. Secret POST bodies/no-store responses, one-time reveal receipts and encrypted credential-bearing mail queues.
8. Login says Scan QR code, accepts exact supported same-origin voucher/applicant shapes and offers manual entry. Scanning/GET never consumes a voucher; arbitrary scanned URLs are rejected.
9. Restricted recipient email choice or explicit setup Google linking, local password, required MFA, recovery-code acknowledgment, truthful finish status and non-secret login card. Ordinary password recovery cannot change email. Manual email stays unverified/recovery-disabled until explicit mailbox confirmation; real Google provider remains unaccepted below.
10. Ten-minute session-bound setup remains separate from voucher calendar life. Consumed vouchers never revive; expired unfinished setup has explicit authorized-issuer replacement guidance. Existing factors are not silently removed by ordinary replacement.

## Exact verification observed

| Check | Result |
|---|---|
| Final affected Pest set | **132 passed / 1,239 assertions**, 147.20s |
| Final frontend set | **21 passed / 5 files**, 23.52s |
| Private PostgreSQL migrations | All applied; nullable email, reset protection, operation receipts, UUID-bound setup verification and voucher receipts |
| PostgreSQL actual command contention | 2 preparation processes → 1 recipient; 2 reciprocal reset processes → committed/conflicted; 1 race HR remains ready; protected HR ready |
| Audit rollback | Focused reset regression passes; failed audit does not commit target reset |
| Queued credential confidentiality | Real persisted queue payload excludes raw voucher token, PIN and recipient email; decrypted queued mail retains deliverable credential content |
| Latest private Vite build | **Passed, 81 seconds** (full command wall time 83.60s); incumbent warnings remain |
| Scoped Laravel Pint | Completed on feature-owned PHP; no original/shared formatter execution |
| Targeted frontend lint | **0 errors / 19 incumbent-style warnings** on listed changed surfaces |
| Impeccable detector | `[]` |
| OpenSpec | Strict validation passed; final tasks/specs retained |

Final backend command (from isolated `system/`):

```bash
docker compose -p nexiam-staff-preparation-20261020 -f compose.yaml -f compose.staff-preparation-qa.yaml exec -T app php artisan test --compact \
  tests/Feature/Staffing/StaffAccountReadinessTest.php \
  tests/Feature/Staffing/StaffAccountPreparationTest.php \
  tests/Feature/Staffing/ResetStaffAccountForSetupTest.php \
  tests/Feature/Staffing/StaffTargetManagementScopeTest.php \
  tests/Feature/Auth/StaffVoucherDistributionTest.php \
  tests/Feature/Auth/StaffAccountSetupTest.php \
  tests/Feature/Auth/StaffActivationVoucherTest.php \
  tests/Feature/Auth/StaffActivationEmailTest.php \
  tests/Feature/Auth/StaffGoogleAuthenticationTest.php \
  tests/Feature/Auth/StaffInactivityGenerationTest.php \
  tests/Feature/Auth/StaffSessionEpochTest.php \
  tests/Feature/Auth/StaffLoginIngressTest.php \
  tests/Feature/Auth/ApplicantQrEntryTest.php \
  tests/Feature/Auth/StaffCredentialMailProtectionTest.php \
  tests/Feature/Staffing/PersonnelLifecycleTest.php \
  tests/Feature/Staffing/StaffAssignmentScopeTest.php

npm exec -- vitest run \
  tests/frontend/staff-recipient-setup.test.ts \
  tests/frontend/staff-account-preparation.test.ts \
  tests/frontend/batch-vouchers.test.ts \
  tests/frontend/staff-login.test.ts \
  tests/frontend/login-qr-classifier.test.ts
```

The obsolete `staff-personnel-overhaul.test.ts` contained only file-source/string-format assertions. It was removed, not repinned after formatting. Mounted preparation/Edit/setup/scan/batch behavior and backend scope/security tests are the acceptance evidence. Whole-suite success is not claimed.

### Actual compiled flow

- Desktop HR normal email/password → actual TOTP challenge → Personnel preparation.
- HR selected an awaiting recipient and issued a 180-day activation voucher without activating the account.
- Guidance Counselor normal login/MFA → preparation showed Guidance subordinates only, no Registrar/Dean personnel; created **Elena Mobile QA** with no email or user-set password through review/commit.
- Final current compiled 390px flow: login manual voucher entry → restricted email choice `qa.elena.final@nexiam.test` → recipient-chosen password → actual required authenticator QR/secret → valid TOTP → one-time recovery codes → acknowledgment → final **Password: set / Authenticator: enrolled / email unverified** → deliberate Enter Staff Portal → rendered `/staff` as Elena with Guidance Support scope. No horizontal overflow observed during email/password/MFA flow.
- Earlier missing `two_factor_required`, missing `ready_to_complete`, stale password/MFA display and Google XHR-navigation blockers were fixed. The final flow above exercised the corrected compiled artifact; old console entries are historical, not counted as final pass evidence.
- Private database queue worker delivered the real setup verification message to private Mailpit. Mail link opened standalone non-mutating confirmation; explicit POST confirmed ownership after setup, without granting staff access to the mailbox holder.
- Actual authenticated PDF response: one-card **5,833 bytes / one A4 page**. Four distinct issued recipients: **16,283 bytes / one A4 page**, all still awaiting setup after rendering. Rasterized actual PDF and decoded with the production QR worker: **4 distinct QR results, all exact intended recipient URLs**. This is rendered software evidence, not a physical paper-phone scan.
- Registrar/Dean allowed/denied scope and security transitions are covered by focused backend tests, not represented as exhaustive browser walkthroughs.

## Private runtime and credentials

Use **only** the private Compose project/override below. The base Compose defaults alone point at the normal project/ports and must not be run for this handoff.

```bash
# cwd: /tmp/nexiam-staff-preparation-20261020/system
docker compose -p nexiam-staff-preparation-20261020 -f compose.yaml -f compose.staff-preparation-qa.yaml up -d --no-build app postgres mailpit
docker compose -p nexiam-staff-preparation-20261020 -f compose.yaml -f compose.staff-preparation-qa.yaml exec -T app php artisan migrate --no-interaction
docker compose -p nexiam-staff-preparation-20261020 -f compose.yaml -f compose.staff-preparation-qa.yaml exec -T app php artisan db:seed --class=StaffAccountPreparationDemoSeeder --no-interaction
npm run build
```

The `.env` contains a newly generated synthetic app key and private QA database credentials, no original environment secrets. Dependencies were copied into the snapshot. Runtime uses existing local app image, private source bind, its own PostgreSQL volume and mail service; required MFA is explicitly enabled in the QA override.

Seeder refuses any database except `nexiam_staff_preparation` and environments other than local/testing. It creates only fictional operator/personnel/institution/program fixtures, no applicants. Existing fixture reruns preserve credentials/setup state; no destructive reset command is supplied.

| Synthetic operator | Email | Password |
|---|---|---|
| Protected HR | `qa.staff.hr@nexiam.test` | `HR-Prep!2026Secure` |
| Protected Institutional Admin | `qa.staff.admin@nexiam.test` | `Admin-Prep!2026Secure` |
| Guidance Counselor | `qa.staff.guidance@nexiam.test` | `Guidance-Prep!2026Secure` |
| Registrar Admin | `qa.staff.registrar@nexiam.test` | `Registrar-Prep!2026Secure` |
| Dean | `qa.staff.dean@nexiam.test` | `Dean-Prep!2026Secure` |
| Program Head | `qa.staff.head@nexiam.test` | `Head-Prep!2026Secure` |

These explicit **QA operator** fixtures have a known synthetic factor to exercise issuer security. They are not the new-recipient baseline. All newly prepared recipients start without a confirmed authenticator or user-set password.

Generate operator test TOTP only inside private runtime:

```bash
docker compose -p nexiam-staff-preparation-20261020 -f compose.yaml -f compose.staff-preparation-qa.yaml exec -T app php artisan tinker --execute 'echo (new PragmaRX\Google2FA\Google2FA)->getCurrentOtp(Database\Seeders\StaffAccountPreparationDemoSeeder::OPERATOR_FACTOR);'
```

URLs (private loopback only):
- Login: `http://127.0.0.1:18198/login`
- Personnel: `http://127.0.0.1:18198/staff/personnel`
- Preparation: `http://127.0.0.1:18198/staff/personnel/prepare`
- Recipient entry: `http://127.0.0.1:18198/staff/activate`
- Mailpit: `http://127.0.0.1:18199`

Expected current state: QA-BSIT covered; QA-BSMATH missing; QA-SCI Dean assigned; HR protection intact. Two actual recipient flows completed; additional awaiting private concurrency/print recipients exist. Normal seeder rerun does not make these completed recipients unactivated again. Do not promise fresh one-time vouchers can be reconstructed from database digests.

## Remaining gates / limitations

1. **No code blocker remains in the exercised focused set.** Real Google credentials, consent and callback acceptance were not exercised; Socialite test doubles establish software behavior only. Google domain policy remains unchanged.
2. Actual printed-paper/physical-phone camera acceptance is unperformed. Production-worker decoding of real PDF rasters passed, but is not substituted for that gate.
3. **Source integration and authorized public release gates resolved.** Feature-only deltas are in the main working tree; five staff migrations and matching public assets are published. Whole-snapshot replacement and unrelated frontend activation remain prohibited.
4. No shared account reset or seeding was performed. Public mail/MFA production-readiness limits remain as stated above. Main PHP source is bind-mounted; retain the reviewed release ordering, backups and concurrent-work boundaries.
5. Global `artisan route:list --except-vendor` fails in this snapshot on an unrelated unresolved `KnowledgeSourceController` route; the focused feature routes/HTTP/browser flows execute. That unrelated routing inventory repair was not added to frozen scope.
6. Existing style/compiler warnings remain. No broad UI redesign, global formatting, dependency or framework-config change was made to silence them.

## Isolation incidents, resolved

During the earlier isolated work, a worker used one relative source edit and briefly inserted a method into the original voucher print service. Parent removed exactly that insertion; restored content hash matched the pre-edit snapshot (`0F56`, 177 lines). Other workers reported absolute snapshot-only edits. That historical incident preceded the later explicitly approved integration described above.

The same worker later omitted the private Compose project/override for a diagnostic print command, causing a shared-runtime read attempt and a copied `/tmp/print-payload.json`. The read failed before rendering because the target user was absent; the worker removed only its copied temporary file. No shared account/database mutation, migration, reset or deployment was reported. This was an isolation violation, not a verified shared-runtime feature pass; no such command appears in the approved recreation steps.
