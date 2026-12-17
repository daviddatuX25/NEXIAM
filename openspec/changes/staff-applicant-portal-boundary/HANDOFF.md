# HANDOFF — Staff / applicant wrong-shell repair

## Status and founder correction

Implemented under the founder-approved 2026-10-19 account-switch amendment. Focused backend/frontend tests and normal current-source compilation passed; observed runtime evidence and limits are recorded below.

**One Registrar workspace:** Clerk, Admin, and Support Staff use the existing Registrar workspace. Existing authentication identifies the staff session. GF-21 `CapabilityAuthorizer` and existing CQRS queries/actions determine functions and scope; navigation reflects those decisions. Support Staff retain only their explicitly granted subset. No separate role portals or second permission system.

This change owns staff/applicant workspace separation and, since 2026-10-19, safe staff-login landing plus stale-page generation recovery. `staff-platform-overhaul` retains MFA/personnel/lease policy; applicant domain rules remain with `2026-08-15-applicant-portal-interface`.

## Existing diagnostic evidence

The preceding investigation, not this planning revision, exercised the actual Compose UI:

1. `registrar.clerk@nexiam.test` / `password` signed in at `/login` and reached `/staff` with the Registrar dashboard.
2. The same valid session opened `/applicant/portal`, showing the clerk's name, `APPLICANT MENU`, only Public policies / Announcements / FAQs, and “No application found for this account.” A browser assertion verified that combination.
3. Returning to `/staff` restored the staff dashboard. The diagnostic tab was closed. Ephemeral screenshot: `/tmp/omp-sshots-15a6c0eb49dbfcf2.webp`.

`ApplicantPortalController::dashboard()` renders an applicant empty state when its projection is null. `CompleteStaffAuthentication::handle()` honors saved intent. The original founder-session trigger remains unverified; stale intent is a source-supported risk, not a proven attribution. The new account-switch regression must independently exercise the relevant paths.

## Approved implementation contract (2026-10-19)

1. Successful staff completion clears all `url.intended` values and redirects to named `staff.home`. This deliberately supersedes preserving staff deep links across authentication.
2. Existing applicant-dashboard staff identification redirects valid staff before applicant projection.
3. A rendered staff page supplies its existing inactivity-generation UUID as `X-Staff-Generation` on same-origin Inertia/shared Axios/fetch. The existing global validator rejects a stale supplied generation before downstream work with HTTP 409 `staff_account_changed`, no-store and `X-Inertia-Location` to staff home, without clearing or renewing the new session.
4. The root publishes only the non-secret generation as a cross-tab navigation hint, recovers stale pages with a hard `/staff` replacement and never retries writes. Account-change recovery must not invoke idle logout against the newly authenticated principal.
5. Existing authentication, MFA/lease policy, capability/resource scope, real applicant ownership, domain transactions/idempotency and denial auditing remain unchanged. No blanket 403 redirects, role portals, resolver, grants, dependencies, migrations, resets or new domain events.

Proposal/design/spec/tasks contain the complete amended trace and acceptance criteria. Earlier exclusions of any global-validator modification are superseded only for the bounded generation comparison, not for a security-policy redesign.

## Demo and recreation limits

Exercised existing staff accounts on local Compose and the HTTPS test surface: `registrar.clerk@nexiam.test` / `password` and `guidance.counselor@nexiam.test` / `password`. Normal password login succeeded without altering MFA/onboarding policy or issuing credentials. Other staff accounts and live applicant keys are not newly certified.

Starting state: existing seeded institution/cycle/staff; this cut creates no domain demo data. **Seeder/reset commands: none required; do not reset/reseed the shared database.** Feature paths: `/login`, `/staff`, `/applicant/login`, `/applicant/portal`; `/admin` is the exercised genuine denial for ordinary Registrar staff. Recreate the smoke by opening two tabs in one isolated browser profile, signing in with Guidance, confirming Sign out in the second tab, then signing in as Registrar. Both tabs must reach Registrar `/staff`. Also return a sibling tab to `/login` while signed out, then sign in as Guidance in the other tab; both must reach Guidance `/staff`.

## Verification (2026-10-19)

- Fail-before: old staff/applicant intended URLs were restored rather than `/staff`; stale-generation reads returned 200 instead of 409; staff applicant dashboard returned 200 instead of redirecting; account-change 409 displayed Session expired. A later lifecycle regression exposed old request headers surviving logout, and compiled smoke exposed a sibling already waiting at staff login.
- Final Compose: `php artisan test --compact tests/Feature/Auth/StaffLoginIngressTest.php tests/Feature/Auth/StaffSessionLeaseTest.php tests/Feature/Applicant/ApplicantSessionBoundaryTest.php` — **27 passed / 142 assertions**. Genuine setup completion filter in `StaffAccountSetupTest.php` — **1 passed / 11 assertions**. Both commands ran through `docker compose exec -T app` from `system/`; tests use isolated in-memory SQLite, not shared PostgreSQL.
- Additional unchanged applicant boundary checks passed: `ApplicantPortalInterfaceTest.php --filter='hub renders empty state|my application is read-only and own-scope'` — **2 passed / 28 assertions**; `ApplicantAccessTest.php --filter='confirmation entry does not switch a mismatched authenticated applicant'` — **1 passed / 7 assertions**, both through Compose.
- Test-fixture corrections: MFA enrollment now explicitly enables its policy and rejects completion before the attempt is ready; actual completion/intent clearing is covered by the genuine activation fixture. Remember-cookie restoration uses a normal GET with JSON Accept because the test client's JSON helper omits cookies by default. No runtime MFA/remember weakening.
- Final frontend: `npx vitest run tests/frontend/staff-account-generation.test.ts tests/frontend/staff-idle-guard.test.ts tests/frontend/staff-session-lease.test.ts` — **30 passed**. Scoped `tsc --noEmit --skipLibCheck --moduleResolution bundler --module esnext --target es2022 --lib es2022,dom` for both session libraries passed.
- `vendor/bin/pint --dirty --format agent` passed in Compose. Scoped ESLint is not clean: TypeScript parser errors in five TS files plus existing IdleTimeoutGuard `TimeoutPreset` no-undef, unused activity variable and unkeyed-each diagnostics. No repository-wide typecheck/lint or whole-suite success is claimed.
- Normal full-source `npm run build -- --emptyOutDir false` passed; final observed build **1m 43s**, with existing Svelte/chunk warnings. An earlier build was blocked by concurrent incomplete `PlaceholderPicker` state declarations; a temporary committed-source smoke override was superseded once that unrelated owner completed the file. Temporary config/output were removed; no picker source was changed by this cut.
- Refreshed ignored compiled snapshots additively with `cp -a public/build/. storage/app/nexiam-public-build/`; old hashed assets retained. Local shared builds briefly removed their manifest during concurrent work, so final two-tab UI acceptance used the stable HTTPS test snapshot. No service recreation, hot file, schema/grant change or shared-data reset/reseed.
- Actual local HTTP smoke: stale read and stale lease-extension write returned **409** with `staff_account_changed`, recovery location `/staff`, and no-store caching; immediately afterward the current session status remained **200**.
- Actual compiled HTTPS Chromium: Guidance login, normal confirmed logout, Registrar login, both tabs at Registrar `/staff` without Forbidden; an explicitly waiting `/login` sibling followed the next completed Guidance login and both tabs showed Guidance `/staff`. Direct staff `/applicant/portal` recovered to Registrar `/staff` with no applicant menu; direct `/admin` retained **403 Forbidden**. Recovered desktop screenshots inspected at `/tmp/nexiam-account-switch-registrar.png` and `/tmp/nexiam-account-switch-waiting-login.png`. Shared build snapshots were updated concurrently by other owners; the observed HTTPS entry was `app-rAsxMK2g.js`, with the generation signal/recovery exercised directly rather than inferred from a filename.
- `openspec validate staff-applicant-portal-boundary --strict` passed after the final lifecycle scenarios were added.

The earlier original intermittent founder-session trigger is not retrospectively attributed. These are direct regression/runtime proofs for the identified login and stale-context defects. Genuine applicant login/ownership was covered by isolated backend tests; no live applicant credential reset or applicant workflow mutation was performed.
