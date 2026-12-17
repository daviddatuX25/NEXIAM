# Exam session publication authority — handoff

## Delivered boundary

1. **Unified material-routed publication contract (EMR-S02 / E2-S06):**
   - `App\Examination\Support\ExamSessionPublishPreflight` is the single non-mutating readiness evaluator shared by `ExamSessionPresenter`, `ExamSessionProjection`, `ExamSessionPublishHandler`, and `PublishExamSession`.
   - Checks are evaluated in strict order:
     1. `draft` (`status === 'draft'`)
     2. `room_active` (room present, `is_active === true`, and `isExamRoom() === true`)
     3. `schedule_valid` (`starts_at` and `effective_end_at` present with `effective_end_at > starts_at`)
     4. `has_assignments` (at least 1 active `ExamAssignment` ordered by `admission_attempt_id ASC, id ASC`)
     5. `materials_selected` (both `booklet_version_id` and `seating_arrangement_id` non-null)
     6. `booklet_usable` (`OmrQuestionBookletVersion` exists, `isFinalized()`, `template_version_id !== null`, and `templateVersion->isUsable()`)
     7. `seating_arrangement_compatible` (`SeatingArrangement` exists and passes `SeatingArrangementEligibility::assertEligible($room, $arrangement)`)
     8. `required_sets_available` (all Set codes required by `SeatingArrangementPreview::requiredSetCodes($arrangement)` exist and are finalized on the Booklet)
     9. `roster_within_desk_capacity` (active assignment count $\le$ generated desk count `rows * columns`)
   - When ready, `ExamSessionPublishPreflight` returns a deterministic SHA-256 `roster_material_fingerprint` computed over the session schedule/room, ordered active assignments, Booklet/Template versions and hashes, SeatingArrangement lock version/geometry/pattern, and finalized Booklet Set hashes.

2. **Closed loophole and stale-fingerprint protection in `PublishExamSession`:**
   - Removed the `booklet_version_id === null && seating_arrangement_id === null` bypass in `PublishExamSession::snapshotMaterials`. Every published `ExamSession` now atomically creates an `ExamSessionMaterialSnapshot`, ordered `ExamSessionSeat` manifest, and active `ExamAssignmentSeatAllocation` rows.
   - Inside `DB::transaction`, `PublishExamSession::handle` locks `ExamSession`, ordered active `ExamAssignment` rows, `Room`, `OmrQuestionBookletVersion`, `OmrAnswerSheetTemplateVersion`, and `SeatingArrangement` with `lockForUpdate()`, re-evaluates all preflight invariants, and verifies optional `?string $expectedFingerprint` before any status, snapshot, seat, allocation, notification, or audit write.

3. **Human UI, Read Projection, and Xiam Proposal Parity:**
   - `ExamSessionPresenter` and `ExamSessionProjection` both delegate `is_publishable` and `publish_block_reason` to `ExamSessionPublishPreflight`.
   - `ExamSessionPublishHandler` fails closed on proposal with the exact `ExamSessionPublishPreflight` reason when not publishable, embeds `checks` and `roster_material_fingerprint` in proposal `impact`/`evidence`, and passes the proposed `roster_material_fingerprint` into `PublishExamSession::handle` on execution.

## Developer-ready state and credentials

From `system/`, on a **disposable developer database**:

```bash
docker compose -f compose.yaml up -d postgres app
docker compose -f compose.yaml exec -T app php artisan foundation:reset --force --no-interaction
```

Or to re-seed the material + cohort + publication authority fixtures idempotently without a full reset:

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\ExamMaterialRoutingDemoSeeder' --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\CohortDistributionDemoSeeder' --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\ExamPublicationAuthorityDemoSeeder' --force --no-interaction
```

### Credentials

- **Guidance Counselor / Test Administrator:**
  - Email: `guidance.counselor@nexiam.test`
  - Password: `password`
- **Guidance Clerk (Proctor-eligible):**
  - Email: `guidance.clerk@nexiam.test`
  - Password: `password`
- **Registrar Clerk:**
  - Email: `registrar.clerk@nexiam.test`
  - Password: `password`

### Expected starting state

- **`EX-PUB-READY` (Publish-ready draft fixture):**
  - Status: `draft` (`version = 1`)
  - Room: `RM-101` (`Main examination layout`, active, compatible)
  - Booklet: `DEMO-ROUTED-MATERIALS` (finalized `OmrQuestionBookletVersion` with active usable Answer Sheet and finalized Sets `A`, `B`, `C`, `D`)
  - Assigned roster: 1 dedicated accepted applicant (`APP-PUB-READY01`, `pub.ready.applicant@nexiam.test`) assigned via `AssignApplicantToExamSession`
  - Readiness: `is_publishable = true`, `publish_block_reason = null` — ready to click **Publish** on the human detail page or propose/confirm via Xiam (`exams.session.publish@1`).
- **`EX-DIST-002` (Blocked incomplete draft fixture):**
  - Status: `draft` (`version = 1`)
  - Room: `RM-204`
  - Booklet / Seating arrangement / Roster: none (`0` assigned applicants, no materials selected)
  - Readiness: `is_publishable = false`, `publish_block_reason = 'Assign at least one applicant before publishing.'` (and if an applicant is assigned without materials, blocked with `'Select a finalized Booklet and compatible seating arrangement before publish.'`).
- **`EX-DIST-003` (Action-published fixture):**
  - Status: `published` via `PublishExamSession` with `DEMO-ROUTED-MATERIALS`, compatible seating arrangement, dedicated applicant `APP-PUB-DIST003`, current `ExamSessionMaterialSnapshot`, ordered `ExamSessionSeat` manifest, and active `ExamAssignmentSeatAllocation`.
- **Cohort auto-distribute pool:**
  - The 10 accepted unassigned exam candidates (`APP-DIST-EX01`..`APP-DIST-EX10`) remain unassigned for `CohortAutoDistributeModal` testing.

### Feature URLs

- Staff sign-in: `http://localhost:18000/login`
- Exam sessions index: `http://localhost:18000/exams/sessions`
- Session detail / roster / Publish action: locate `EX-PUB-READY` or `EX-DIST-002` on `http://localhost:18000/exams/sessions` and click **View / Roster** (`/exams/sessions/{session}`).
