# Examination Action execution receipts — handoff

## Authority and scope

- Owning OpenSpec: `examination-action-execution-receipts`.
- Reuses the approved D-016 Test Administrator capability set and D-088 session `booking_mode` applicant flow; this change adds no role, permission, booking state, or page layout.
- Staff session operations keep the existing `guidance.exam.schedule` gate. Applicant reservation keeps the existing own-attempt, accepted-status, open-session, same-cycle, capacity, and active-assignment checks.
- Receipt support covers only `OpenExamSessionReservation`, `AssignApplicantToExamSession`, `PublishExamSession`, and `ReserveExamSlot` when called from server-confirmed Xiam context. Ordinary human Action calls do not get a synthetic Xiam receipt.

## Delivered behavior

- The gateway creates a typed execution identity from the persisted proposal context after input validation. Tool input cannot supply it.
- The Examination receipt table has a unique execution ID and binds action, actor, complete target IDs, proposal digest, normalized command fingerprint, safe result, and completion time.
- Receipt claim, Action write, audit, notification intent, and receipt completion share the Action transaction. An exact retry returns the stored result; mismatched reuse conflicts; failures roll back the receipt claim.
- Xiam confirmation continues through `AssistantToolGateway`. Existing capability, TaskGrant, and applicant-own-attempt checks run before receipt replay. Recovery never infers execution from current session or assignment rows.
- Human routes, request shapes, and applicant idempotency behavior remain unchanged.

## Verification

- Focused Pest files: `XiamAssistantGatewayTest.php` **8 passed / 104 assertions**; `ExamSlotReservationFlowTest.php` **21 passed / 167 assertions**; `ExamSessionPublishAuthorityTest.php` **8 passed / 96 assertions**; `XiamExamSessionAssistantTest.php` **8 passed / 200 assertions**; `ApplicantChooseSlotSkillTest.php` **12 passed / 178 assertions**.
- Test configuration uses in-memory SQLite. A separate isolated Compose PostgreSQL database ran all migrations and an Action receipt smoke: exact replay returned the same result, then transaction rollback removed both the receipt and mutation.
- PostgreSQL concurrency smoke raced two confirmed opens with the same execution ID: one call executed, one replayed; the database contained one receipt and one `exam.session_reservation_opened` audit, and the session reached version 2 once. The isolated smoke database was removed afterward.
- Scoped Pint passed. Strict OpenSpec validation passed for `examination-action-execution-receipts` and `xiam-assistant-architecture-reset`.
- No browser or live-provider verification is claimed; no UI changed.

## Developer-ready fixtures

Run from `system/`. Use a disposable developer database only; `foundation:reset` replaces its schema and cleans private storage.

```bash
docker compose -f compose.yaml up -d postgres app
docker compose -f compose.yaml exec -T app php artisan foundation:reset --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\ExamMaterialRoutingDemoSeeder' --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\CohortDistributionDemoSeeder' --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\ExamPublicationAuthorityDemoSeeder' --force --no-interaction
```

- **Staff / Test Administrator:** `guidance.counselor@nexiam.test` / `password`.
- **Applicant:** access key `DEMO-ACPT`, birthdate `2003-09-25`; `JourneyFixtureSeeder` creates the accepted attempt during reset.
- **Starting state:** `EX-PUB-READY` is a material-ready draft with one assignment; `EX-DIST-002` is a blocked draft; `EX-DIST-004` is open for reservation with no active assignment. The applicant may reserve only their own accepted attempt while an eligible session is open.
- **URLs:** staff sign-in `http://localhost:18000/login`; exam sessions `http://localhost:18000/exams/sessions`; applicant sign-in `http://localhost:18000/applicant/login`; applicant schedule `http://localhost:18000/applicant/schedule`.

The receipts are backend recovery evidence, not a new screen. Use the unchanged staff and applicant pages to demonstrate the existing exam flow; focused Xiam tests exercise confirmed Action replay.