# Handoff: reliable case messaging and applicant replies

## Status and verified acceptance

**IMPLEMENTATION COMPLETE & VERIFIED.** All task entries in `tasks.md` are complete. The verified implementation and acceptance evidence is summarized below.

- **Pest:** 101 tests / 1,790 assertions passed.
- **Vitest:** 28 tests passed across the component and state suites.
- **PostgreSQL concurrency:** 13 acceptance tests / 107 assertions passed on the dedicated `nexiam_messaging_acceptance` database.
- **Frontend production bundle:** Vite build completed cleanly; 7,451 modules transformed.
- **Real Chromium:** applicant Messages home at 390px had 0px overflow; group tabs, case conversation detail, and Back navigation worked. Access History was bounded to 50 events and generated 0 new audits. Office inquiry detail rendered. At 1440px, a Program Head navigated from an operational program's Applicant conversations table to the case record Threads tab, where internal/applicant sections and the active `CaseConversation` rendered.

**Security and scope boundaries:** demo data is synthetic and confined to the isolated acceptance database; no production or live-applicant access was used. An actual legacy enrollment stamp on the exact attempt cuts off case read/list/send/replay/notices, while clearance confirmation and enrollment-sheet issue are not cutoffs; stored history is preserved and closed roots remain readable while otherwise eligible. Case and Office collections authorize independently. Office inquiries retain their explicit synthetic-only guard and production denial. Staff case rows expose only the authorized `{display_name,reference_code}` DTO; no DOB, contact data, scores, choices, or recipient directory is exposed.

## Locked decisions

- Complete existing D-092 case communication: internal Guidance/PH and applicant-visible assigned-PH current-selection/targeted-follow-up support; applicant can reply.
- Do not implement a general Registrar/Guidance helpdesk, applicant-initiated arbitrary PM, or XIAM human-handoff tool under this change. Those need a separate scope/participant/routing/retention/SLA decision.
- Keep thread persistence, Actions, GF-21 authority and audit inside NEXIAM. No hosted chat backend or new package.
- Shared existing-UI-kit Svelte conversation, bounded selected-thread JSON polling (5 seconds after response), stable uncertain-send replay identity, durable sequence cursor, observed read watermark, in-app-only body-free notices.
- Preserve consultation workspace/tab/dock/decision behavior and current per-domain history semantics. The applicant shell may group the existing independent Office and Program support destinations as Messages only under separately authorized collections; privacy/access history remains separate. Governance topics, video/media and model evidence stay separate.
- Internal staff `Start Case Thread` submits subject + actual first body + UUID through `program-head.threads.open` and `SendAdmissionSupportMessage::openInternalThread(attempt,programId,subject,body,creator,uuid)`. One method owns root/message/audit/receipt/notice; no nested `handle()`, no second Action or receipt. Remove both subject-only service helpers only after callers/tests migrate; the test-only applicant helper moves to `OpenApplicantSupportConversation` with an authorized program-side actor. Practice preparation creates no root before a real message.
- No changes to other agents' plans or unrelated shared application files. Only the founder-released seams may be edited by the appointed integration coordinator, preserving concurrent work. No broad reset, seed, credential overwrite or shared-database smoke.

## Authority and retained ownership

GF-21 `CapabilityAuthorizer` remains the decision authority; Spatie role/permission helpers are not authorization. No legacy role middleware, capability broadening, general helpdesk, arbitrary applicant-initiated PM, or Xiam human-handoff tool is introduced.

Case message thread persistence, Actions, audit, sequence/read semantics, and case-level eligibility belong to the case implementation in this change. Internal opening is one body-bearing `SendAdmissionSupportMessage::openInternalThread(attempt,programId,subject,body,creator,uuid)` operation: thread root, first real message, audit, one payload-bound receipt, and notice intent commit atomically under attempt-before-thread locking. Practice preparation creates no root until a real staff body is submitted. Preserve existing stored empty roots as historical data; do not add a subject-only compatibility path.

The Office inquiry aggregate, identity/lifecycle, tokens/cursors, and office notices remain owned by `applicant-office-inquiries-and-xiam-handoff`. This change's applicant Messages shell integrates that independent collection only under the existing exact Office authorization and explicit synthetic marker. Neither domain's access reveals the other.

The approved cut adds no hosted chat service or package, no retention change, no quota/clearance workflow, and no TabFM work. Keep consultation tabs/dock/decision behavior and current per-domain history semantics.



## Runtime and migration/reversal safeguards

Use the greenfield Compose runtime in `system/compose.yaml` (not Sail). Run demo acceptance only against the dedicated isolated synthetic database; do not use shared databases, broad resets, production/live applicant data, or remove the Office synthetic marker.

For migration or recovery work, preserve these controls:

- Obtain a database-owner-approved backup and pause only message writers; do not pause unrelated admissions without explicit operations approval.
- Backfill message ordering deterministically by `(created_at,id)`, initialize observed-read watermarks conservatively, and validate counters, uniqueness, message bodies, and receipt preservation.
- Keep every writer on the common attempt-before-thread lock order and every reader on sequence/read-through semantics. Remove old timestamp-based state only after every caller has migrated.
- If cutover fails, stop writers and restore the owner-approved backup or use an explicitly tested reversible migration. Never drop populated conversations or resume an incompatible writer.

These are recovery safeguards, not permission to reset the isolated acceptance database or any shared data.

## Developer-ready demo and recreate

Use the dedicated `nexiam_messaging_acceptance` database with this seeder. From `system/` (the Compose workspace), run:

```sh
docker compose exec -T -e DB_DATABASE=nexiam_messaging_acceptance -e NEXIAM_MESSAGING_DEMO_ISOLATED=1 -e NEXIAM_MESSAGING_DEMO_DATABASE=nexiam_messaging_acceptance app php artisan db:seed --class=MessagingAcceptanceDemoSeeder --no-interaction
```

The verified replay preserves **23 threads, 125 messages, 3 inquiries, and 232 notification deliveries**. These are synthetic acceptance fixtures; do not run a shared reset or use live applicant records.

| Persona | Verified login |
|---|---|
| Applicant | `demo.portal.default@nexiam.test` / Access Key `PORT-DEFL` / DOB `2003-09-25` |
| Program Head | `ph.messaging-demo@nexiam.test` / Password `MessagingDemo!2026` |
| Dean | `dean.messaging-demo@nexiam.test` / Password `MessagingDemo!2026` |
| Guidance | `guidance.messaging-demo@nexiam.test` / Password `MessagingDemo!2026` |
| Registrar | `registrar.messaging-demo@nexiam.test` / Password `MessagingDemo!2026` |

The seeded starting state is the isolated messaging acceptance dataset shown by the counts above, with applicant case Messages, Office inquiry detail, Access History, and staff operational-program/case conversation paths available as described below.

## Feature URLs and verified browser paths

- Applicant Messages: `/applicant/admission-support`
- Applicant Access History: `/applicant/access-history`
- Program Head operations: `/staff/programs/MSG-DEMO`
- Staff Applicant Consultation Record: `/consultation/applicants/{attempt}?thread_id={id}&program_id={id}`

Real Chromium observations:

- At 390px, applicant Messages home had **0px overflow**; group tabs, case conversation detail, and Back navigation worked.
- Access History showed a bounded 50-event view and produced **0 new audits**.
- Office inquiry detail rendered in the applicant experience.
- At 1440px, Program Head operations showed the Applicant conversations table; opening a case record's Threads tab showed internal/applicant sections and the active `CaseConversation`.

## Verification evidence

| Area | Verified evidence |
|---|---|
| Backend behavior | **101 Pest tests / 1,790 assertions passed.** |
| Client behavior | **28 Vitest tests passed** across component and state suites. |
| PostgreSQL concurrency | **13 acceptance tests / 107 assertions passed** against the dedicated `nexiam_messaging_acceptance` database. |
| Frontend production build | Vite build completed cleanly with **7,451 modules transformed**. |
| Real-browser surface | Chromium observations and viewport details are recorded above. |
| Security boundary | Synthetic isolated demo only; actual legacy stamp is the exact-attempt cutoff; clearance confirmation and sheet issue are not cutoffs; case/Office access stays independent; no unauthorized PII is exposed. |

These facts describe the exercised automated and local synthetic acceptance scope. They do not grant production access or change the underlying case/Office authorization boundaries.

