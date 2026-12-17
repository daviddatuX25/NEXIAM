# Developer handoff — Applicant Office Inquiries and Xiam

## Status and boundary

The original synthetic baseline is retained below. Corrections 9.1–9.4 and Xiam §22 are delivered with bounded developer verification for the reported, proven owned `Default Portal` fixture. This is not institutional privacy approval, production readiness, or a substitute for founder acceptance.

The feature remains synthetic-only. The local/testing console seeder registers only its dedicated actors and exact, source-verified `ApplicantPortalDemoSeeder` fixtures. Unknown collisions, missing submission provenance, invalid scopes/challenges, and revoked grants fail closed. No general staff messaging, live applicant access, retention duration, SLA, or external email/SMS delivery is established.

**Founder-approved alignment addendum (source: founder's explicit answer in this session, 2026-10-08):** “Appoint this coordinator as integration owner and release case, page/routes, office-navigation, notification and typed-link seams required by plan. Preserve existing eligibility, synthetic-only office access and concurrent work; no TabFM, quota or clearance changes.” For this Office change, this releases only the bounded list/search/navigation adapter into the Offices group of the applicant Messages shell and isolated synthetic acceptance; it does not authorize Office production access or alter the Office aggregate, Actions, lifecycle, cursor/token, notice, retention or eligibility rules. Tasks 10.1–10.5 are delivered and verified in automated tests and the mobile browser, including Messages collection integration, the embedded Office workspace, navigation links and the staff applicant DTO. Use only a disposable isolated synthetic database with additive fixtures; do not reset shared data, overwrite passwords or run broad seeders.

## Recreate the demo safely

Prerequisites: the existing synthetic foundation must already contain active `SYN-INST-001`, active `SYN-CYCLE-2026`, published `SYN-WINDOW-2026-A`, and an active synthetic privacy policy; the existing foundation roles/capabilities used by the seeder must be present. The feature seeder does not create or repair these prerequisites and does not run a foundation reset. If any prerequisite is absent, stop and use the project’s approved foundation setup procedure rather than broad-resetting a shared database.

From repository root, apply only the feature migration and run only the feature seeder:

```sh
docker compose -f system/compose.yaml exec -T app php artisan migrate --path=database/migrations/2026_10_05_160000_create_applicant_office_inquiry_tables.php --no-interaction
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=ApplicantOfficeInquiryDemoSeeder --no-interaction
```

Equivalent commands when already in `system/`:

```sh
docker compose exec -T app php artisan migrate --path=database/migrations/2026_10_05_160000_create_applicant_office_inquiry_tables.php --no-interaction
docker compose exec -T app php artisan db:seed --class=ApplicantOfficeInquiryDemoSeeder --no-interaction
```

These commands were exercised against the current Compose app. Migration execution is idempotently tracked by Laravel; the seeder is additive and retains existing owned actors and workflow. It does not reset credentials, permissions, MFA, cycles, programs, quotas, or prior inquiry work. Do not use `migrate:fresh`, `foundation:reset`, or a broad database reset to recreate this demo. If an owned actor’s scope/authentication no longer matches, seeding fails closed; investigate rather than repairing or deleting data.

### Demo logins

- Applicant portal: `applicant.office-inquiry-demo@nexiam.test`; access key `SYNQ-7K9A`; birthdate `2004-05-15`.
- Registrar staff: `registrar.office-inquiry-demo@nexiam.test`; password `InquiryDemo!2026`.
- Guidance staff: `guidance.office-inquiry-demo@nexiam.test`; password `InquiryDemo!2026`.

Applicant authentication uses access key plus birthdate. The two staff accounts are separate office-scoped synthetic actors; do not substitute one for the other when checking queue isolation.

### Expected data

A fresh seeder run creates/retains three applicant inquiries: open Registrar requirements question, open Guidance examination-guidance question, and a resolved Registrar portal question with a staff reply. Initial demo totals observed after the run were 3 inquiries, 4 messages, 5 operations, and 4 notification deliveries. The seeder retains pre-existing owned workflow, so a rerun need not restore those counts or the original state.

Additional browser acceptance work changed the live demo state: a fourth Registrar inquiry was created by the applicant, replied to and explicitly resolved by Registrar; a fifth Registrar inquiry was created through an applicant-confirmed Xiam proposal. Observed totals after confirmation were 5 inquiries and 7 messages. Seeder reruns retain this work rather than restoring clean-seed counts.

## URLs

- Applicant login: `/applicant/login`
- Applicant inquiry list/create: `/applicant/inquiries`
- Applicant selected inquiry: `/applicant/inquiries/{inquiry}`
- Staff login: `/login`
- Staff queue: `/staff/inquiries`
- Staff selected inquiry: `/staff/inquiries/{inquiry}`

The observed local Compose origin was `http://localhost:18000`. Use the appropriate configured deployment origin rather than assuming that host/port elsewhere. The inquiry pages display the synthetic-data banner.

### Applicant Messages alignment (delivered and verified, 2026-10-09)

- Applicant Messages shell: `/applicant/admission-support?group=offices`
- Selected Office inquiry: `/applicant/admission-support?group=offices&inquiry_id={inquiry}`
- Canonical `/applicant/inquiries/{inquiry}` and `/staff/inquiries` remain preserved; applicant navigation and inquiry links open the selected Office record in the Messages Offices group.
- Office Query/action/API and `/staff/inquiries` remain unchanged; the Office group reuses the existing domain-scoped cursor and snapshot token, and never accepts a case cursor or root.

These paths, the embedded Office workspace and Back navigation were verified in the automated test suite and mobile browser. The URLs are route-relative; use the configured deployment origin rather than assuming a host or port.

### Parent-reported bounded integration evidence (2026-10-08; not full acceptance)

Parent reports an isolated additive fixture run succeeded and repeated with stable counts: 23 case threads, 125 case messages, 3 Office inquiries, 232 notices; the fixture rerun did not change those counts. Parent also reports actual PH, applicant and owning Dean login plus an authorized case snapshot returning HTTP 200. In the case internal-open HTTP path, subject-only returned 422, a body-bearing open returned 200 with a new root/sequence 1, exact replay returned the same IDs with 200, and changed payload returned 409. An actual legacy-stamped attempt's read/ack request returned 404. This is reported evidence only; no production/live Office access is enabled, and it does not prove the Office Messages UI, full caller migration, PostgreSQL race acceptance, accessibility, or complete applicant/staff workflows. Tasks 10.1–10.5 remain unchecked; no Messages-shell credentials/reproduction path is verified.

## Exercised evidence

- Focused feature tests: `tests/Feature/Admission/ApplicantOfficeInquiryTest.php` (three scenarios) and `tests/Feature/Ai/XiamApplicantOfficeInquiryTest.php` (one scenario). The original compact run reported 3 passed and 1 failure in the domain seeder-preservation scenario because SQLite returned integer values for a boolean baseline. Refreshing before baseline `getAttributes()` corrected that comparison; the exact `synthetic demo reruns preserve` scenario then passed (1 passed / 23 assertions). All four scenarios passed across those runs; do not sum overlapping assertion totals. An additional Artisan XIAM rerun timed out at 120 seconds; direct Pest then passed the same XIAM scenario after formatting (1 passed / 83 assertions, 5.85s). No full suite was run.
- `npm run build` passed (51.84s); existing Svelte/chunk warnings were emitted. Scoped Pint passed for feature-owned PHP (1.84s); this was not a broad formatting run.
- Actual browser: applicant authenticated, reviewed the exact Registrar subject/body before sending, and observed the Registrar reply by polling. Registrar explicitly resolved the inquiry; applicant history remained readable with new messages unavailable. Guidance authenticated and saw only its Guidance inquiry. Guidance could not retrieve Registrar inquiry 5: snapshot returned 404, `no-store, private`, and generic `Inquiry not found.`
- Applicant viewport checks at 320, 390, and 1440px observed document scroll width equal to viewport width; synthetic banner and closed history were visible. After a fresh Guidance sign-in, the authenticated Guidance queue was healthy (`expired=false`) at 320, 390, and 1440px, with document scroll width equal to the viewport at each width. Screenshots: `/tmp/guidance-office-inquiry-{320,390,1440}.png`. The prior staff session expired under the real 15-minute idle guard; re-authentication was required normally, not bypassed.
- Live Xiam integration used Gemini `gemini-3.1-flash-lite`: options and open proposal were observed, followed by explicit applicant confirmation returning 200. Before confirmation the proposal was pending and counts remained four inquiries/six messages; confirmation created inquiry 5/message 7 and returned receipt `01a10a49-452f-72b7-919b-eb70ccfbcd89` for run `c59d3a0e-9d07-4b03-90dc-dc2d81629bf8`. This is one observed provider flow, not a reliability evaluation. Existing ProposalService/ActionExecutionIdentity invokes the same ordinary inquiry Action used by the human page; there is no AI-only domain write path.
- New notification deliveries were observed delivered with generic body-free previews and appropriate links; recipients were `ApplicantIdentity` or staff user identities rather than raw inquiry bodies.
- Strict OpenSpec validation passed historically for the original 19-task baseline. Those tasks remain checked as that bounded baseline; this does not include or validate the reopened correction tasks 9.1–9.4.

The browser tooling could not reach the locally started Vite `0.0.0.0` asset server directly; network asset translation enabled the real Guidance UI without file/runtime changes. This is a tooling limitation, not proof of production asset delivery.

## Privacy and authority limits

Office scope was exercised: Guidance saw its own queue and could not retrieve Registrar inquiry 5. Applicant and staff history are scoped to their eligible inquiries. Inquiry content is not copied into notification previews. Xiam uses the same ordinary Actions through existing confirmation execution; it does not grant broader office scope or bypass authorization. These observations do not establish privacy-policy approval, retention/deletion policy, production authorization, or external notification channels.

## Founder correction — delivered (2026-10-05)

### Ownership and safe recreation

The reported actor is user 11, `demo.portal.default@nexiam.test`, `Default Portal`, own attempt 7 / `APP-2026-00007` (accepted). Ownership was established from the exact portal fixture tuple, linked account/identity/attempt, and immutable `admission.attempt_submitted` audit attributed to `applicant-portal-seeder`, not inferred from a SYN prefix, local environment, or route. Its original inquiry marker was absent. The additive feature seeder now validates this provenance plus the existing access challenge before registration and preserves credentials, MFA, admission lifecycle, and revoked permissions.

Canonical `DatabaseSeeder` demo discovery now includes `ApplicantOfficeInquiryDemoSeeder`; the test seeder list is unchanged. On an existing shared database, run only:

```sh
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=ApplicantOfficeInquiryDemoSeeder --no-interaction
```

This command succeeded on the current Compose PostgreSQL runtime. No migration, broad seeder, reset, or lifecycle repair was run for the correction. Do not rerun canonical foundation setup on a shared database merely to discover this feature.

- Reported applicant: access key `PORT-DEFL`, birthdate `2003-09-25`, `/applicant/login`.
- Additional pinned portal fixtures, if already present and fully proven: `PORT-ONLN` and `PORT-F2F2`, same birthdate. Unknown or partially matching actors remain unregistered; an existing revoked permission is not restored.
- Dedicated applicant and Registrar/Guidance staff logins above remain unchanged.

### Observed current-account behavior

- Applicant Index now distinguishes safe unavailable shell rendering from resource denial. Focused HTML/Inertia checks cover unregistered availability, empty destinations/history, private no-store responses, and opaque foreign-resource 404; existing Query/Action gates are unchanged.
- `PORT-DEFL` authenticated normally and used the ordinary applicant inquiry UI, reviewed the exact Registrar message, and sent inquiry 6. Registrar authenticated with its existing demo credentials and replied on `/staff/inquiries/6`; the applicant observed the reply through normal polling.
- Official `/applicant/inquiries` history works with Xiam minimized. Actual 1440px and 390px browser widths matched document scroll width, retained the synthetic banner, and showed both inquiries 6 and 7. Captures: `/tmp/default-portal-inquiry-history-{1440,390}.png`.
- Xiam's real options → exact proposal → human confirmation journey for this same account is recorded in the Xiam HANDOFF §22 delivery addendum. No inquiry/message was written before confirmation (6/9); explicit confirmation created inquiry 7/message 10 (7/10), with attempt 7 still accepted and reference unchanged. The inquiry asks about procedure; it does not apply a course change.

The historical baseline above remains separate. Privacy/production gates and unrelated Xiam §16/§17 debt remain open. See Xiam HANDOFF for provider limitations and the final scoped test/build evidence.

## Granular feature commit context (2026-10-05)

The original Admission inquiry UI/domain, server-owned capability/nav/HTTP middleware/navigation/discovery/notification shared hunks, synthetic fixture seeder, focused tests and this approved OpenSpec were committed independently of broader concurrent admission/governance/Communications/practice/OMR work. Aggregate capability-discovery definitions, notification templates/dispatcher, generic `CaseConversation` base, application root, and other Admission helper/portal paths remain partial/uncommitted where their working tree changes contain additional domains or predated delivery scope; do not assume they ship with these commits. Xiam links/mode/runtime changes are separately scoped in its OpenSpec commits.

## 10. Applicant Messages Offices integration — delivered and verified (2026-10-09)

- Integrated the applicant Messages Offices collection at `/applicant/admission-support?group=offices`, including selected-inquiry links and Back navigation.
- Preserved the canonical `/applicant/inquiries/{inquiry}` route and staff queue `/staff/inquiries`.
- Latest message activity timestamps are truthful and nullable.
- Staff applicant metadata is limited to `display_name` and `reference_code`.
- The Messages collection integration, embedded Office workspace, navigation links, and staff applicant DTO were verified in the automated test suite and mobile browser.
