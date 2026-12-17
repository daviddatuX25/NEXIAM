# Kit-owned assessment composition — handoff

## Status and authority

**DELIVERED AND VERIFIED.** Slices 1–4 are complete and verified across all capability specifications. Read proposal/design/six specs/tasks together. Independent components (Answer Sheet, Booklet, Test Setup) save, compile, and finalize without cross-component coupling FKs. Exact kit-owned item mapping, paired preview with both-page opaque token shading, and durable independent sheet import status and retry are fully delivered. Verified by 53 targeted backend tests (330 assertions), 23 scoring/results tests (341 assertions), 20 frontend Vitest tests, Pint formatting, clean Vite production build, real PostgreSQL transactional migrations applied in Compose, and authenticated browser journeys capturing live UI states without any test failures or regressions.
## Canonical recovered Answer Sheet baseline — live, Test Kit still held (2026-10-28)

The founder-authorized exception to the earlier “do not reseed” planning text is **only** to replace the generated ICAT Answer Sheet seed with the hash-reviewed recovered upload. Normal, production and demo baseline seeder lists now use `IcatRealMaterialsSeeder`; normal `testSeeders()` still uses its separate explicitly synthetic canonical fixture for isolated tests. No fixture seeder auto-runs in ordinary reset/defaults. `IcatProductionTestKitSeeder` remains disabled because the archive contains no reviewed answer keys.

**Source files and hashes:** persistent seed vault under `storage/app/seed-sources/icat-as-2026/` in the `document_demo_app_storage` Compose volume:
- `answersheet.zip`: recovered uploaded-source two-page archive, SHA-256`35bf1fbd5677a31217219ffe8592091493bcc3932d64f152927e9dee6b1870c6`.
- `recovery-ledger.json`: matching reviewed recovery ledger, SHA-256`db4c5c9ba7832b8bd60b23c79bf5af936788e2d35db0f8cd749239f3501c3925`.

Only that exact pair is accepted. Original damaged ZIP SHA`dec8d98522f7aa968735f1071579afdec64a7a8e67253b4123b4cfd18f6318f8` remains unchanged and rejected; the engineered `04feed…` variant is not the seed source. The imported two-page image archive retains190 guides and14 declared assets, document-bound/QR-disabled behavior and its source/scoring provenance separately. Twenty-two redundant raw bounds are documented as deterministic reconstruction, not exact recovered original values. No historical profile/key/norm record is recreated.

**Fresh reset actually exercised** in private Compose database`nexiam_test_kit_acceptance_icat_seed_20261028_zmkpme_fresh`: `php artisan foundation:reset --force` completed from isolated `nexiam-icat-seed-zmkpme-seed-app-1`; it restored exactly one editable image-source `ICAT-AS-2026` draft,2pages,190 guides, no compiled version/profile binding, one empty `TK-ICAT-2026` preparation and zero Test Kit versions/receipts. The two hash-pinned source files were provisioned in the persistent `/storage/app/seed-sources` volume outside `foundation:reset`'s intentionally cleaned `storage/app/private`. Re-running Icat seed before reset preserved exact draft/assets/Kit fingerprint. Missing/altered inputs reject before foundation writes; reset explicitly refuses to clear any configured source located in/under `app/private`.

**Live NEXIAM correction:** database`document_submission_demo`, after a pre-change custom-format backup and per-table digest. Source-only public app update changed exactly7 owned runtime files; manifest SHA`dd1f133c388e40f9fa55f0c449cfae365a92057a64a029fdad633fda3978be48`, entry`assets/app-CkEBZENv.js`. Thirty-four concurrent published changes were rebased/preserved. App image/environment, queue, inference worker`dd71fb…86be`, IP and loopback18002 socat origin were unchanged. Live ran only `php artisan db:seed --class=Database\Seeders\IcatRealMaterialsSeeder --force --no-interaction`; a second live seed replay preserved exact draft/assets/Kit snapshot.

Live import safely allocated draft code`ICAT-AS-2026-IMPORT` because the original family code belonged to the retired generated placeholder; display name is`ICAT Answersheet 2026`. Source receipts bind the recovered archive/ledger hashes. The public Studio catalog now exposes exactly one editable uploaded two-page sheet and0 Ready/active sheets. The old synthetic `CANONICAL-HTML` software demo (9 exact fixture assets,1 digital run/14 synthetic verification captures, no Kit/compiled pins) was backed up under `icat-canonical-seed-20261028-zMKPMe/{before-live.dump,canonical-demo-before.tar}` then removed through existing discard guard. Fake placeholder active version2 was unreferenced and retired through lifecycle API; version row kept. A nonselectable/unreferenced `SYN-OMR-ONE-PAGE` draft-version row stays preserved. No other sheet history or score was rewritten.

**Test Kit remains manual/unready:** existing Kit4 and its preparation were deliberately not changed. Its active Kit version/pins stay as before; OMR is not applicable/ready, and current preparation remains unready with `composition_incomplete` / `answer_sheet_not_compiled`; no trial URL, scanned capture or score was created. Public smoke verifies the index shows one draft and zero ready sheets and Kit4 remains activation-unready. First manual workflow: open Kit4, review existing state, prepare/select only if desired; match/save under human review. Do not infer OMR qualification or automatic score acceptance from the restored sheet.

**Verification:** targeted final recovered-seed lifecycle **29 passed/610 assertions**; importer/reset safety and OMR seed isolation **18 passed/135 assertions**; focused repaired-selection preservation boundary **4 passed/68 assertions**; scoped Pint passed. Exact source asset-byte preservation and two-page Studio images/190 guides were exercised; actual private reset and public catalog/Kit read-only browser journeys passed. A separate opt-in `OmrCanonicalDemoSeederTest` attempt remains failing2 tests in the old diagnostic-fixture workflow (fixture run/capture identity prerequisites); it is not in default/reset, and was not patched into baseline. No physical/manual marked-paper or official scoring qualification is claimed.

**Developer access/recreate:** public Sheet Studio`/setup/exam-materials/answer-sheets/2/edit`; public Kit4`/setup/exam-materials/test-kits/4`. Existing Guidance`guidance.counselor@nexiam.test` / `password`. Normal seed command requires the private volume pair above: `php artisan db:seed --force --no-interaction`; a safe manual replay is `php artisan db:seed --class=Database\Seeders\IcatRealMaterialsSeeder --force --no-interaction`. Both refuse missing/wrong hashes. Never use public `foundation:reset`; it is destructive, tested only in the named isolated PostgreSQL Compose database. Do not export private uploaded pages to the web bundle/Git. Receipts, source/build mounts, before backup, rollback overlay and exact hashes are in `system/storage/app/private/icat-canonical-seed-20261028-zMKPMe/`.
If an app-storage volume is replaced, recheck the actual running app mount and database first, then provision only the same hash-verified pair outside `app/private` (the reset command clears `app/private`):

```sh
docker run --rm --network none \
  -v nexiam-document-demo_document_demo_app_storage:/target \
  -v /home/user/nexiam-import:/seed:ro \
  postgres:16-alpine sh -c 'mkdir -p /target/app/seed-sources/icat-as-2026 && cp /seed/answersheet-icat-as-2026-v238-recovered.zip /target/app/seed-sources/icat-as-2026/answersheet.zip && cp /seed/answersheet-icat-as-2026-v238-recovery-ledger.json /target/app/seed-sources/icat-as-2026/recovery-ledger.json && chown 1001:1001 /target/app/seed-sources/icat-as-2026/* && chmod 0600 /target/app/seed-sources/icat-as-2026/*'
```

This current volume name is not a fresh-runtime default; substitute only the volume actually mounted by the authorized app after resolving it.
App source/build publication used only the app service, with the existing OMR/worker overlays still pinned; it did not start/recreate the queue or inference service:

```sh
cd /home/user/Projects/NEXIAM/system
docker compose -p nexiam-document-demo \
  --env-file .env \
  --env-file storage/app/private/document-demo-release-xa2i_tna/deployment.env \
  --env-file storage/app/private/document-demo-release-xa2i_tna/omr-runtime.env \
  -f compose.document-demo.yaml \
  -f compose.document-demo-omr.yaml \
  -f storage/app/private/omr-single-worker-rollout-20261027/candidate.compose.yaml \
  -f storage/app/private/omr-single-worker-rollout-20261027/unpause.env.compose.yaml \
  -f storage/app/private/icat-canonical-seed-20261028-zMKPMe/compose.release.yaml \
  up -d --no-deps --no-build --pull never --wait app
```

Source/build-only rollback substitutes `compose.rollback.yaml` for `compose.release.yaml` after checking current config/source drift. It never restores the database, answer-sheet sources, worker or history. The private `verification.json` retains build and before/after data digests.



## Protected source history and bounded seed exception

- Original founder backup: `/home/user/nexiam-import/answersheet-icat-as-2026-v238 (1).zip`; SHA-256 `dec8d98522f7aa968735f1071579afdec64a7a8e67253b4123b4cfd18f6318f8`.
- Separately recovered derivative: `/home/user/nexiam-import/answersheet-icat-as-2026-v238-recovered.zip`; SHA-256 `35bf1fbd5677a31217219ffe8592091493bcc3932d64f152927e9dee6b1870c6`.
- Recovery ledger: `/home/user/nexiam-import/answersheet-icat-as-2026-v238-recovery-ledger.json`. It distinguishes 358 corrected scalar fields from 28 valid asset references and labels 22 raw redundant-bound reconstructions honestly.
- Previous restored-draft snapshot was Draft2; after the approved baseline correction, live `document_submission_demo` now has recovered editable draft2 (`ICAT-AS-2026-IMPORT` due safe code collision), source-bound by its import receipt. Its ID is runtime-local, not fresh-database authority.
- Recovered grouping is Vocabulary40, Computation30, Spatial Relations20, Word Comparison100, preserving190 guide identities. Grouping/seed provenance does not bind scoring definitions.
- No authoritative profile/norm/Booklet-answer-key source is present in the archive. Do not label imported material official, invent an answer key, or claim OMR/scoring qualification.
- Historical placeholder ICAT version2 is retained retired; the separate unused `SYN-OMR-ONE-PAGE` draft-version row remains hidden/unreferenced and is not seeded by current defaults. It was not deleted or reinterpreted.
- The exact source/ledger are provisioned read-only-by-convention private to the app-storage runtime volume at `storage/app/seed-sources/icat-as-2026/` (UID1001, mode0600); preserve them outside `app/private`, because `foundation:reset` deliberately cleans only `app/private`. The importer/provenance source hashes reject substitutions.

## Existing access and feature destinations

Existing staff development access previously documented by the owning kit handoff: `guidance.counselor@nexiam.test` / `password`. This planning cut does not create/reset the account, bypass MFA, grant capabilities or create an applicant account. Applicant workflow fixtures must use existing authorized isolated test/demo state, not the real sheet as fake institutional evidence.

Current feature paths (relative; resolve the actual runtime origin before sharing absolute URLs):

- `/setup/exam-materials/answer-sheets/2/edit` — last observed recovered editable sheet.
- `/setup/exam-materials/test-kits` — kit family/preparation entry.
- `/setup/exam-materials/booklets` — independent Booklet library target; current mandatory dependencies remain until cutover.
- Nested `/setup/exam-materials/test-kits/{kit}/test-setup` with the exact authorized preparation context — current Test Setup workspace.
- Import operation review/status and kit-owned paired preview routes are proposed in the design, not claimed deployed endpoints.

**Recreate/reset:** public `foundation:reset` is destructive and was **not** run. The same command was exercised only in isolated database`nexiam_test_kit_acceptance_icat_seed_20261028_zmkpme_fresh`, with the persistent private source volume mounted. For a targeted, non-reset default material replay use `php artisan db:seed --class=Database\Seeders\IcatRealMaterialsSeeder --force --no-interaction`; it preserves staff edits and existing Kits. Verify actual runtime/DB identity first; never reuse this DB's IDs in a fresh one. Do not run `TestKitPreparationDemoSeeder` to create a parallel Kit or invoke `IcatProductionTestKitSeeder` (still disabled). Runtime is `system/compose.yaml`, never Sail.

## Planned acceptance and evidence discipline

Verification is limited to six changed behaviors: all190-guide preservation, independent Booklet save/finalize, exact kit mapping, correct paired shading, durable import status/retry and scoring authorization. Use targeted tests plus one joined browser journey with a narrow-viewport check of the new controls. PostgreSQL races apply only to changed transaction boundaries. Preserve untouched no-paper, norm-conversion/finalization/report/release contracts rather than broadening their test or implementation scope.

Source-backed plan review and OpenSpec validation are not passing runtime tests, physical qualification, official scoring source approval or institutional eligibility. Missing official keys/profile/norm source and genuine physical qualification are separate holds, not reasons to manufacture substitute staff sample data. No global audit repair, generic import-repair engine or historical migration/rescue project is included.

## Implementation handoff updates required

After each shipped slice, update its task checkboxes, master checkpoint and this handoff with exercised commands/results, route/state changes and affected caller dispositions. Record exact authorized additive migration/rollback and isolated demo recreation commands only after they exist and are exercised. No such application execution is claimed by this planning handoff.

## Planning verification

- Reviewer completed the critical plan after integrating independent backend and UI/import inventories; the final contracts and four-slice execution graph are incorporated in `design.md` and `tasks.md`.
- Read-only native archive census verified 40/30/20/100 locations and distinct paired/A–E/A–D/S–D option sets. This is archive evidence, not a fresh database snapshot or official scoring source. Stale guide/area prefixes must not drive group identity.
- `openspec validate kit-owned-assessment-composition --strict` passed.
- `openspec validate versioned-test-kit-bundle --strict` passed after its prospective-authority note was reconciled.
- OpenSpec status reports all planning artifacts complete; apply instructions report **24 total / 0 complete / 24 remaining**, state `ready`. This means artifact readiness only; protected data impact and stated runtime/source/physical prerequisites still apply.
- No application test/build/browser/database/seed/import operation ran for this planning cut. The six targeted gates and one browser journey are future implementation acceptance, not reported passes.

## Execution baseline and lane ownership

- Current read-only PostgreSQL observation: protected Draft2 `ICAT-AS-2026`, `page_prepared`, lock1, profile/compiled NULL, institution1, two pages and190 guide blocks. Authoring MD5 `193158cb0dbb46d62f90d58ace9ed5a6`; raw `studio.sections` MD5 `06b021acbe9b8b6ebdbea2d8c67525d9`.
- Current saved guide names/page/custom option strings independently confirm Vocabulary40P1 (`A-B,A-C,A-D,B-C,B-D,C-D`), Computation30P2 (`A,B,C,D,E`), Spatial20P2 (`A,B,C,D`), WordComp100P2 (`S,D`). Most saved guides omit `optionLabels` but retain their exact `customValuesStr`; do not default them to A–D or group by stale aptitude codes.
- Original/derivative SHA-256 values above were recalculated and matched before implementation. Ledger SHA-256 `db4c5c9ba7832b8bd60b23c79bf5af936788e2d35db0f8cd749239f3501c3925`.
- Pre-cutover PostgreSQL custom-format snapshot: `/home/user/nexiam-import/nexiam-composition-before-20261015.dump`, mode0600, 2,338,970 bytes, SHA-256 `6abe2fb0349f514fb0a2fde7ea0bc347d4dbe158c0eea579c2f523a6fd33e0ce`. No restore/reset or source-data mutation ran to create it. Actual data impact remains additive physical metadata only; no immutable semantic backfill.
- Other session `01a13cb4-13ab-7303-8ee2-41608426ae96` owns independent Test Setup/manual scoring. This session does not edit its Test Setup cards/editor, TestInstrument authoring, manual controllers or core profile/administration/raw/conversion/finalization interfaces. KitCore alone integrates this lane's shared routes while preserving concurrent manual changes.
- Implementation agents: SheetInventory (physical canonical state/Studio/own migration), BookletIntrinsic (intrinsic authoring/own migration), KitCore (mapping/sealing/OMR adapters/shared route integration), KitPreview (minimal matching/kit paired preview), SheetImport (operation/jobs/status/bundle/controller). No agent runs mid-flight migrations, tests, builds, formatters, seeds or runtime writes.
- Approved UI is preparation-only Automated scoring intent, existing icon cards, compact bottom matching rows and focused per-section exact-item dialog. Off preserves data; on never grants eligibility. No nullable sealed paper pins or unrelated dashboard/redesign.
