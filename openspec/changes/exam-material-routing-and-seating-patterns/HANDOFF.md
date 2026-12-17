# Exam material routing and seating handoff

## Developer-ready starting state

Run from `system/`:

```bash
docker compose -f compose.yaml up -d postgres app
docker compose -f compose.yaml exec -T app php artisan migrate:fresh --seed --force --no-interaction
```

To refresh only the routed Booklet and room defaults without resetting other demo data:

```bash
docker compose -f compose.yaml exec -T app php artisan db:seed --class=Database\\Seeders\\ExamMaterialRoutingDemoSeeder --force --no-interaction
```

Staff login:

- `guidance.counselor@nexiam.test`
- password: `password`

Applicant logins:

- accepted: `demo.accepted@nexiam.test`, birthdate `2003-09-25`, access key `DEMO-ACPT`
- pending: `demo.pending@nexiam.test`, birthdate `2003-09-25`, access key `DEMO-PEND`

Feature URLs:

- Reusable seating arrangements: `/setup/seating-arrangements`
- Create an arrangement: `/setup/seating-arrangements/create`
- Exam Sessions: `/exams/sessions`
- Create an Exam Session: `/exams/sessions/create`
- Exam Materials: `/setup/exam-materials`
- OMR capture/review for a seeded grading session: `/grading/sessions/{session}/omr`

## Expected starting state

- `Laboratory layout` and `Main examination layout` are active reusable arrangements with deterministic Latin-four and checkerboard desk previews.
- Active rooms have compatible reusable defaults; selected-room arrangements remain restricted instead of being copied per room.
- `Routed entrance assessment` is finalized with complete hidden Sets A–D and is selectable on Exam Session create/edit.
- Seeded published sessions have immutable seating snapshots, deterministic session seats, active applicant allocations, and submission-frozen allocation references where submission evidence exists.
- Exam Session create filters arrangements by room applicability and capacity, shows the exact desk preview, and never exposes Set identity to applicants.
- Normal OMR resolution derives applicant identity from the shaded Applicant Number within the selected session and derives the scoring key through the submission-frozen seat. Applicant and duplicate exceptions require explicit capability-authorized, audited disposition.

## Operator path

1. Open Seating arrangements and create or reuse a compatible pattern.
2. Open Exam Sessions, choose a room, arrangement, and `Routed entrance assessment`, then assign applicants and publish.
3. Confirm the published scheduling detail uses frozen session seats; the dedicated proctor spatial distribution view remains follow-up work.
4. Record submission before capture so the scoring allocation is frozen.
5. In OMR capture/review, resolve Applicant Number and signed blank-instance QR evidence; unresolved, conflicting, duplicate, missing-seat, or missing-key outcomes remain blocking.

## Physical-paper and follow-up boundaries

- A valid signed QR proves NEXIAM issued the instance/version/page payload and that it was not altered. It does not prove the physical sheet is an original; a photocopy repeats the same valid QR and is handled through duplicate/lifecycle controls.
- Applicant Number recognition can be unreadable, unknown, ineligible, or duplicated. Staff must use the explicit audited exception action; handwriting and personal details are not inference inputs.
- The production scanner/OMR Scoring Dry Run workbench, universal ingest, camera/gallery redesign, and new multi-page operator flow are deferred follow-up changes.
- Existing `page_count`, `page_no`, and per-page claim uniqueness are preserved for that later multi-page cut; this change does not add new two-page capture behavior.
- Detection thresholds, physical qualification, and scoring conversion are unchanged.

## Founder follow-up decisions — 2026-09-12

### Room defaults suggest; the Exam Session still selects

Keep both levels because they answer different business questions:

- Room/Seating setup defines which reusable arrangements are available and which one is the room default.
- Exam Session create/edit must retain an explicit `seating_arrangement_id`; selecting a room suggests its compatible default but does not replace the session choice with hidden inference.
- Changing the room must clear an incompatible choice and show only active arrangements allowed for that room and within its capacity.
- Publication freezes the selected arrangement into the immutable session snapshot. Later room-default or arrangement edits affect future sessions only.
- Setup pages should make the relationship easier to inspect in a follow-up: room → default/available arrangements and arrangement → eligible/default rooms.

This selection and suggestion rule is implemented. The setup cross-links and richer `Default / Available / Incompatible` explanation are follow-up UX.

### Proctor seating and Booklet distribution is still missing

Current Exam Monitoring is a duty-scoped attendance/submission roster. The scheduling detail can list each applicant's frozen seat and hidden Set for authorized scheduling staff, but the proctor does not yet receive a spatial, row-by-row frozen seating plan.

The next operational cut should add a duty-scoped **Seating & distribution** view that:

- renders the published session snapshot, never the mutable reusable arrangement;
- marks the room front/entrance, row labels, seat labels, occupied seats, empty seats, absences, and relocations;
- provides a normal privacy-safe seating view and a separately authorized **Distribute Booklets** mode that reveals hidden Set letters only where physically required;
- shows required Booklet counts per Set and a row-by-row distribution order;
- lets the proctor find an applicant/seat without filtering the map out of context;
- preserves the current roster as an accessible alternate view and may record attendance/submission from either view;
- offers a print-friendly offline sheet stamped with session, room, snapshot revision, generation time, and a warning when superseded;
- never exposes answer keys or Booklet Set data to applicants.

Exceptional wrong/damaged Booklet replacement and post-distribution physical relocation need an explicit audited policy before implementation; they must not silently change the submission-frozen scoring Set.

### OMR exception recovery: backend-safe, operator UX incomplete

The resolver already fails closed with typed outcomes, and the capture review has a general required-issues list, manual abstention, and an explicit eligible-assignment action for Applicant Number exceptions. The duplicate-disposition backend action also exists. The full state-specific recovery experience is not complete: several outcomes can still fall back to a generic issue code/message, and duplicate disposition is not yet wired as a normal side-by-side operator flow.

| Business problem | Current safe behavior | Future graceful UX and recovery |
|---|---|---|
| Applicant Number unreadable or not found | Blocks automatic scoring; authorized staff can explicitly select an eligible session assignment or abstain | Lead with **Retry scan**; then show session-scoped eligible assignment search, detected digits, and a reasoned explicit match |
| Applicant Number matches more than one eligible assignment | Blocks and requires explicit resolution | Compare only eligible session assignments; require one explicit choice; never infer from handwriting, birthdate, signature, or other personal details |
| Applicant is not eligible for the selected session | Does not match outside the eligible session roster | Explain that the applicant is not assigned to this session; link the authorized owner to scheduling/roster correction rather than offering a scoring override |
| Two captures use the same applicant | Blocks confirmation; audited survivor/rejected backend action exists | Show both capture summaries side by side with **Keep this sheet** / **Reject duplicate** and require a reason |
| QR is present but its signature is invalid | Fails closed; manual display-code recovery is prohibited | Say the sheet cannot be trusted; offer rescan/quarantine only, with technical detail collapsed |
| QR is absent or cannot be decoded | Does not become applicant/Set authority | Offer retry first, then capability-authorized audited display-code recovery |
| The same issued QR page is claimed twice | Fails closed as a duplicate | Show the first claim and current capture side by side; allow explicit duplicate disposition without overwriting history |
| Answer Sheet template/version does not match | Blocks resolution | Direct staff to the correct session/material batch or quarantine/rescan; never override the version into scoring |
| Submission or frozen seat allocation is missing | Blocks key resolution and scoring | Link to Exam Monitoring for a missing submission, or to an authorized session coordinator for allocation repair; return to the same sheet after repair |
| Frozen Booklet Set/key is missing or observed Set conflicts | Blocks scoring; observed Set remains evidence only | Show observed evidence versus authoritative seat-derived material, route setup defects to authorized staff, and never let the observed value choose the key |

Every recovery state should show: what happened, whether scoring is blocked, one primary next action, a retry path where safe, the responsible staff role, a copyable support code, collapsed technical detail, and automatic refresh back to the same sheet after repair. Concurrent staff actions must return a clear stale-change message rather than silently replacing another decision.

### Required QA for the follow-up

The next exception/proctor OpenSpec must include:

- each outcome above at desktop and mobile widths;
- successful recovery, denied capability, invalid choice, stale/concurrent resolution, retry, abstention, and return-to-sheet behavior;
- two simultaneous claims of one QR page and two simultaneous resolutions of one exception;
- same Applicant Number in another session never matching;
- missing submission/seat/key producing no partial score records;
- observed Set mismatch never changing the frozen key;
- active proctor duty scope, denial for another session, and zero applicant-facing Set/key leakage;
- arrangement suggestion/default behavior agreeing with server validation after a room change;
- proctor map/printout bound to the current frozen snapshot and visibly stale after republish.

### Parked operations ideas

Per-aptitude timers, bell/visual cues, accommodations, late starts, interruptions, pause authority, offline recovery, and server-authoritative timekeeping are useful future conduct work. Keep them in a separate policy/OpenSpec after the proctor seating/distribution flow; do not bundle them into OMR exception recovery.

### Recommended sequence

1. Proctor frozen seating and Booklet distribution workspace.
2. OMR state-specific exception recovery UX and adversarial QA.
3. Resume the existing OMR physical-qualification work and production/dry-run scanner integration against the unified resolver.
4. Consider per-aptitude timing only after its conduct and accommodation policies are decided.

## OMR continuation point

The OMR foundation is substantially implemented: canonical Answer Sheet authoring, real OMRChecker integration, signed blank-instance/page handling, guarded image rectification, immutable evidence, item review, effective-answer projection, and the new session/seat/material resolver all exist.

The work is **not production-qualified**. It stopped at evidence and operator completion:

- no approved production-mode 48-positive/12-adversarial real printer/device corpus, pinned baseline, or qualification report exists;
- full designed-source and uploaded-source browser journeys through compile → genuine physical qualification → activation remain incomplete;
- the regular scanner still needs the state-specific recovery UX and complete operator QA described above;
- production scanner/OMR Scoring Dry Run integration and new multi-page operator behavior remain deferred;
- several OMR OpenSpec directories remain active concurrently, so the next implementation must first select one authoritative continuation change and park/archive the others rather than coding across overlapping plans.

Recommended resume point: make one OMR continuation OpenSpec authoritative, preserve the unified resolver from this change, then execute the real physical corpus/qualification gate without weakening fail-closed recognition. The proctor seating/distribution change can be planned independently, but both changes must share the same frozen session-seat/material snapshot.

## Verification evidence

- Compose migration and targeted `ExamMaterialRoutingDemoSeeder` complete against PostgreSQL.
- Focused Pest coverage exercises arrangement applicability/defaults, optimistic concurrency, immutable publication revisions, seat allocation/relocation/submission freeze, Applicant Number resolution, signed-QR lifecycle, audited duplicate disposition, hidden Set/key selection, and scoring projection.
- Production Vite build passes; existing unrelated Svelte warnings and large-chunk warnings remain.
- Browser proof covers the arrangement catalog and create form at 1440 px and 390 px without horizontal overflow, live deterministic preview updates, and Exam Session create with room-filtered arrangement selection and exact preview.
