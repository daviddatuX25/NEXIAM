# Developer handoff — Unified Messaging Hub and Attention Pulse

## Status and authority

**IMPLEMENTATION COMPLETE & VERIFIED (2026-10-11).** The unified messaging hub, capability-based office inquiry access, navigation badges, and single notification-spine pulse are implemented in `system/`. Existing domain OpenSpecs remain authoritative for case and office inquiry lifecycle, eligibility, and persistence.

## Delivered

- `/staff/inquiries` and `/applicant/admission-support` use a shared responsive two-pane Messages presentation while preserving each domain's independent authorization, resolver, pagination/cursor, read, and write protocols.
- Office inquiry access uses fresh GF-21 capability decisions, linked applicant identity or scoped staff profiles, and preserves institution/office/cycle and practice-fixture boundaries. Helper grants are synced for Registrar and Guidance staff and applicant portal accounts.
- Shared `NavigationBadgeProjector` / `MessagingBadgeProvider` projections and accessible `<NavBadge />` show authorized live unread counts; staff navigation and notifications remain lazy.
- One shared `realtimePulse.svelte.ts` updates notifications and navigation badges, with REST fallback and an after-commit attention event seam. No second polling loop or message-body broadcast was introduced.

## Acceptance evidence

- Pest: **65 passed / 1,187 assertions** across eight feature test files. Suites: `ApplicantOfficeInquiryTest.php`, `ApplicantMessagingProjectionTest.php`, `PracticeMessageAdaptersTest.php`, `XiamNavigationTargetsTest.php`, `AdmissionSupportCapabilityTest.php` (40 / 1,017); `StaffNavigationTest.php`, `CaseThreadAuthorizationTest.php`, `CaseMessageNoticeValidityTest.php` (25 / 170).
- Vitest: **28 passed** across `case-conversation-component.test.ts` and `case-conversation-state.test.ts`.
- Pint formatting passed across all modified PHP files; Vite production build passed.
- `openspec validate unified-messaging-hub-and-attention-pulse --strict` passed: change is valid.
- Live PostgreSQL demo verification confirmed staff office inquiries, in-app notifications, and live unread counts for `guidance.counselor@nexiam.test`, `guidance.clerk@nexiam.test`, `registrar.clerk@nexiam.test`, `registrar.admin@nexiam.test`, and `registrar.checklist-writer@nexiam.test`.

## Demo access and recreation

Run from the repository root; this additive seeder does not reset shared data:

```sh
docker compose exec -T app php artisan db:seed --class=ApplicantOfficeInquiryDemoSeeder --no-interaction
```

- Staff: `guidance.counselor@nexiam.test` and `registrar.clerk@nexiam.test`, password `password`, sign in at `/login`.
- Applicant: `demo.portal.default@nexiam.test`, access key `PORT-DEFL`, birthdate `2003-09-25`, sign in through the applicant portal.
- Expected state: staff can open their scoped office inquiries and see in-app notification/unread badges; applicant can open the Messages hub with independently scoped Program support and Offices groups.
- Feature URLs: staff `/staff/inquiries`; applicant `/applicant/admission-support`.