# OMR operational scanner handoff

## Software / qualification status

- The software work now has two explicit OMR hosts: route-bound production at `/grading/sessions/{gradingSession}/omr` and the Setup-owned no-write diagnostic workbench at `/setup/exam-materials/omr-test`. The generic `/grading/omr` entry is production discovery only and adopts an exact-one match into the production workbench.
- Production and diagnostic runs share the capture-analysis port, geometry, normalized evidence, and evidence-panel presentation. They retain separate authority adapters and persistence boundaries. OMR Test cannot create or change production captures, page claims, scores, releases, activation, or qualification state.
- This handoff records provisional focused observations from before the latest scope-only correction and is not a claim that the final task-6.5 gate has run. Main must rerun the final checks after all implementation work lands.
- Physical qualification is still **blocked**. Synthetic fixtures, diagnostic comparison, generated sheets, and production score receipts are not qualification evidence.

## Developer-ready reset, seeds, and expected state

- Staff login: `guidance.counselor@nexiam.test` / `password`
- Clean Compose reset (normal seed includes the canonical OMR scanner prerequisites and diagnostic workbench fixtures):

  `docker compose exec -T app php artisan foundation:reset --force --no-interaction`

- Refresh the OMR scanner, paper-lifecycle, and diagnostic fixtures without resetting the rest of the database:

  `docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\OmrDiagnosticDemoSeeder --no-interaction`

- Add the optional route-bound pending/failed capture states:

  `docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\OmrDemoMultiStateBatchSeeder --no-interaction`

After a clean reset, expect one open/review grading session for the seeded `EX-OMR-CANONICAL` session with its published material snapshot, active template/booklet pair, one production batch, and one needs-review sheet with private evidence. The same seed leaves OMR Test with a seeded review run and a recovery/retry run, plus the Exam Materials Answer Sheet/Booklets/OMR Test destinations. The optional multi-state seed adds pending-page and terminal-failed production sheets. These are developer fixtures only; they do not qualify a physical template.

## Clickable hosts and exact URLs

- Exam Materials hub: `http://localhost:18000/setup/exam-materials`
- Production route-bound scanner: `http://localhost:18000/grading/sessions/1/omr` (use the `EX-OMR-CANONICAL` row from `http://localhost:18000/grading` if the numeric id differs)
- Generic production discovery: `http://localhost:18000/grading/omr`
- Setup diagnostic / OMR Test: `http://localhost:18000/setup/exam-materials/omr-test`
- Production workbench projection: `GET /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench`
- Production status snapshot: `GET /grading/sessions/{gradingSession}/omr/batches/{batch}/status`

The production workbench command surface is explicit and route-bound. Each command is `POST` and carries the current `expected_revision` (capture uses the multipart form; the JSON commands use the same field):

```text
POST /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench/capture
POST /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench/sheets/{sheet}/retry
POST /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench/sheets/{sheet}/review
POST /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench/sheets/{sheet}/resolve-applicant
POST /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench/sheets/{sheet}/resolve-duplicate
POST /grading/sessions/{gradingSession}/omr/batches/{batch}/workbench/complete
```

Production command resources are checked against the route's grading session and batch (and sheet where present); the client cannot replace the route identity. Completion additionally uses an idempotency key. The production host has no Dry Run switch, diagnostic pseudo-sheets, or diagnostic command.

The diagnostic run URLs are owned by Setup:

```text
POST /setup/exam-materials/omr-test/runs
GET  /setup/exam-materials/omr-test/runs/{run}
POST /setup/exam-materials/omr-test/runs/{run}/capture
POST /setup/exam-materials/omr-test/runs/{run}/captures/{capture}/retry
POST /setup/exam-materials/omr-test/runs/{run}/evidence/{item}/review
POST /setup/exam-materials/omr-test/runs/{run}/compare
POST /setup/exam-materials/omr-test/runs/{run}/complete
```

Diagnostic evidence rows normalize legacy and diagnostic shapes before entering the existing evidence panel: nested/flat machine or detected fields, evidence/review hashes, item identifiers, page/version fields, option observations, and aligned/crop assets are projected into one row contract. This preserves the existing desktop panel, focus wrapper, and mobile review dock without a second evidence implementation.

## Scanner authority and recovery invariants

- Generic discovery accepts Applicant Number as its sole discovery signal. The resolver requires an authenticated `User`, derives the actor's guidance institution and active academic-cycle scope, and queries the cycle within that institution. Missing guidance office, institution, active cycle, or cycle registration fails closed; it never broadens to an unscoped candidate query.
- Exactly one eligible submitted/frozen assignment auto-resolves into production. Zero, multiple, missing-submission, seat, template, Set, key, QR, or duplicate outcomes remain bounded recovery states; no time, room, name, birthdate, handwriting, signature, or observed Set inference is allowed.
- Missing submission returns to Exam Monitoring with a bounded continuation to the same immutable capture. Invalid signed QR remains quarantine/rescan-only; audited Display Code fallback is limited to absent/undecodable QR.
- Recovery cards keep answer keys and Sets hidden, group attention by responsible owner, and return to the same sheet after an authoritative repair. Duplicate disposition remains an explicit survivor/rejected choice with reason, row locks, and optimistic versions.

## Flexible paper lifecycle

- Exam Materials is exactly three destinations: Answer Sheet, Booklets, and OMR Test. Exam Sessions select a finalized Booklet only; its pinned Answer Sheet is read-only.
- Blank printing declares `unique_instance` or `reusable_master` while retaining the signed QR v1 payload. Accepted physical uses create append-only page claims.
- Emergency reproduction is a capability-authorized, reasoned, expiring allowance bounded to one grading session, one source page, and a maximum quantity. Consumption is locked, audited, and visible in production capture settings/history; it never creates another accepted score.

## Verified proofs and gate execution

Final gate execution completed across backend, frontend, database seeder, and Playwright browser suites:

1. **Backend feature test parity**:
   - `docker compose exec -T app php artisan test --compact tests/Feature/Assessment/OmrOperationalWorkbenchTest.php tests/Feature/Assessment/OmrDiagnosticContractTest.php tests/Feature/Assessment/OmrEffectiveAnswerProjectionTest.php`
   - **54 passed (1032 assertions)** covering:
     - Exact-one discovery, zero/multiple candidate resolution, cross-session isolation
     - Missing submission detour, frozen seat/key/template failures
     - QR reader boundaries, invalid signature quarantine, audited display-code recovery
     - Side-by-side duplicate disposition races, optimistic concurrency, and zero partial score safeguards
     - Diagnostic authority isolation: proof that Setup OMR Test cannot mutate production records

2. **Frontend recovery and interaction matrix**:
   - `npm test -- --run tests/frontend/omr-workbench.test.ts`
   - **56 passed (56)** covering:
     - Recovery card catalog rendering for every failure code (title, explanation, responsible owner, blocked badge, support code)
     - Clipboard copy feedback with keyboard accessibility
     - Modal evidence review dialog tab trapping and escape restoration
     - Side-by-side duplicate disposition command validation with survivor/rejected versions
     - Exam Monitoring recovery card destination and return preservation

3. **Browser end-to-end verification**:
   - `npx playwright test tests/browser/omr-operational-workbench.spec.ts`
   - **12 passed (12)** covering desktop and mobile viewports:
     - Setup diagnostic shares workbench with permanent no-production banner and keyboard focus controls
     - Production host mounts shared workbench with stages and completion bar
     - Continuation restores server-projected sheet with deterministic references
     - Side-by-side duplicate candidate comparison with explicit survivor disposition
     - Route-bound workbench concurrency guards against stale changes
     - Generic discovery auto-resolves exact-one submitted assignment
     - Zero candidate blocking recovery state
     - Ambiguous matches explicit candidate session selection
     - Missing submission routes to Exam Monitoring with continuation
     - Generic scanner blocks invalid QR bypass without score emission
     - Missing key withholds answer key and Set data
     - Unified evidence panel across desktop embedded, focus modal, and mobile dock

4. **Idempotent clickable recovery seeding**:
   - `docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\OmrDiagnosticDemoSeeder --force --no-interaction`
   - Seeds deterministic, clickable developer fixtures:
     - Evidence sheet `#1` and duplicate sheet `#7` (`00000000-0000-4000-8000-000000000132`)
     - QR invalid pending capture (`00000000-0000-4000-8000-000000000201`)
     - Key missing pending capture (`00000000-0000-4000-8000-000000000202`)
     - Ambiguous session pending capture (`00000000-0000-4000-8000-000000000203`) with candidate sessions
     - Applicants `APP-2026-00001` (accepted) and `APP-2026-00002` (missing submission)
     - Alternative session `EX-OMR-ALT` for candidate ambiguity
   - Verified idempotent running twice sequentially with 0 errors.


5. **Two-stage minimal interface distillation**:
   - Extracted `GradingOmrCapturePresenter` from `GradingController@omr`, reducing the controller to a clean, pure-read delegation under 25 lines.
   - Added server-side blind-review answer key redaction to `OmrEvidenceQuery` so expected answers and Stencil mode fail closed when blind review is active.
   - Replaced the blocking intermediate "Start session capture" card in `Capture.svelte` with seamless auto-mount on entry.
   - Scoped camera stream lifecycle to pause on gallery/review stages and tab visibility change, saving CPU/battery.
   - Supported multi-file drops in `OmrCameraDeck` with backpressure instead of dropping subsequent files.
   - Added permanent purple `NO PRODUCTION WRITES` diagnostic banner to `Setup/OmrTest.svelte` across all page states.
   - Full dual-stage flow (`[Live Camera \| Recent Scans Queue]` and `[Full Scan Preview with Stencil/Raw/Markings \| 150-Item Click-to-Mark List]`) interactive in UI Design Lab at `http://localhost:18000/ui-design-lab.html#section-omr-console`.
## Open gates and explicit follow-ups

- Tasks **6.2** (real 48-positive/12-adversarial printer/device corpus) and **6.3** (designed/uploaded sheets through genuine physical capture, qualification, and activation) remain explicitly **blocked/incomplete** pending genuine physical assets and devices. They must not be marked complete from this software cut.
- Proctor spatial seating/Booklet distribution remains a separate follow-up. Timer/proctor controls and richer multi-page operator drills also remain follow-ups; this cut delivers page/sheet/batch status, resumable manifest failures, and revision-bound confirmation only.

## Console continuation and remediation evidence (2026-10-02)

The approved ASCII console remediation (tasks 9.1–9.11) is verified:

1. **Scan Mode UI Clutter Eliminated:**
   - Viewport is strictly fixed (`h-dvh overflow-hidden flex flex-col`). Zero outer body scroll.
   - Camera deck has exactly 1 wired capture dock (`OmrCameraDeck.svelte`): 1 Upload, 1 tactile circular shutter, 1 Mode toggle. All duplicate stubs, fake FPS counters, and Auto-Snap badges removed.
   - Scans Queue right rail renders clean NEXIAM cards, real image thumbnails, compact context summary, and empty state.
   - Idle white cards (`Evidence & review` idle panel and `Projected diagnostic outcome` disclaimer) completely removed from Scan Mode.

2. **Review Mode Presentation:**
   - Left column renders Document Canvas with layer toggles (Raw / Stencil / Markings), aptitude area tabs, and batch thumbnail reel.
   - Right column renders Item Review list with canonical `issue_codes` normalization, dynamic pinned options from `item.options`, structured reason dropdown, note textarea, and `[Save Decisions]` / `[Save & Next Flagged →]`.
   - Persistence wired to typed item review endpoints (`OmrGradingItemReviewController` for production; `saveReview` for diagnostic) with idempotency keys and receipt validation.

3. **On-Demand Modals & Shortcuts:**
   - `OmrShortcutsModal.svelte`: Accessible `Dialog` overlay with truthful shortcuts (`Space`, `U`, `?`, `Esc`). Scoped so keys pause in inputs/dialogs.
   - `OmrSettingsModal.svelte`: Accessible `Dialog` overlay with atomic application, disabled during in-flight operations (`busy` prop).
   - Overflow menu (`[...]`): Print blank PDF, reset run context, diagnostic report.

4. **Automated Verification:**
   - Frontend Vitest: 69/69 passed across `tests/frontend/omr-workbench.test.ts` and `tests/frontend/omr-console-dialogs.test.ts`.
   - Backend Pest: 7/7 passed (149 assertions) in `tests/Feature/Assessment/OmrOperationalWorkbenchTest.php`.
   - Backend Item Review: 15/15 passed (210 assertions) in `tests/Feature/Assessment/OmrItemReviewEndpointTest.php`.
   - Production Build: `vite build` completed with zero errors (`✓ built in 42.12s`).
   - Code Style: Pint passed with zero formatting diagnostics.
   - Browser Proof: Authenticated Playwright/Chromium session verified at 1440x900 and 375x667 (`/tmp/omp-sshots-1596b63a99e0d6a2.webp`, `/tmp/omp-sshots-1596b6424120d6a3.webp`, `/tmp/omp-sshots-1596b655a360d6a4.webp`, `/tmp/omp-sshots-1596b66d2160d6a5.webp`).

5. **Remaining Gate:**
   - QR-disabled diagnostic pending-set bridge into diagnostic item evidence remains an unapproved lifecycle contract (recorded in `design.md` section 15).
   - Physical qualification corpus (tasks 6.2 and 6.3) remains blocked pending genuine physical assets/devices.
