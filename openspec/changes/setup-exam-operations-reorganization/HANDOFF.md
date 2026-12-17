# Setup and exam operations handoff

## Preservation gate

The approved answer-sheet source is the draft-only `CANONICAL-HTML` lineage. Capture was read-only against the existing Compose PostgreSQL database and private asset volume.

- Draft ID at capture: `1`
- Template ID: `null`
- Compiled version ID: `null`
- Stage: `digital_verified`
- Lock version: `502`
- Definition hash: `83b531326235c24bbc04f5fd472fa934886c4dd4f817bf7d208e191561a414a7`
- Artifact hash: `1a21323883252a99561abf99ac13cdc2bdd0b1bc0cfeaf9194f1aa11d48ad2c5`
- Geometry identity: `a21f13dfea9c0fa948e715f4bfec98dc791c5bca558d0c8b059b3ad14d01c40f`
- Native bundle hash: `2cb34ed4f0a6111cb91780b48eeb3c56d6d4df28be8e6d0fce59226ba2450935`
- Review manifest hash: `aadad9120af70688297bfffa2a64221ba507f34d419ea4d91f0b55e78c6daf01`
- Config hash: `00cd60cfa39f8b3db902f4680de37df9ea769af34e71001e66fb6b9b1c743a52`

### External immutable recovery copy

Location, intentionally outside Git:

```text
/home/user/Backups/NEXIAM/setup-exam-operations/CANONICAL-HTML-lock-502/
```

Contents and checksums:

- Full PostgreSQL custom-format dump: `database.dump`
  - SHA-256: `bd84cecc516ff14ab76d0c2872c3994cdbb80bb34964679ce5b01656e8b9d28e`
- Canonical draft relational evidence export: `canonical-draft-evidence.json`
  - SHA-256: `5dfbcbd2cdea2980ce70c0d63beeb8b34ad5644378bb7881c9cf8c0155934dfe`
- Complete draft asset directory: `assets/`
  - Files: `948`
- Sorted per-file asset checksums: `assets.sha256`
  - SHA-256: `8accf701a0e466e93a2ac70da39a15f344c64f71a89d9d2737157d4d73b50089`

The source draft identity was queried again after copying and still matched code, lock, stage, definition, artifact, and geometry values above. No database row was updated or deleted.

### Committed deterministic fixture

```text
system/database/fixtures/omr/canonical-html/
├── authoring.json
├── verification.json
├── manifest.json
└── assets/
```

The committed fixture contains the exact authoring payload, the source page, the seven assets referenced by the current canonical artifact set, and its current digital proof: source page, marker profile, native config, reference page, rendered page, print PDF, native template, native manifest, and digital proof. `manifest.json` records stable-code lookup, source lock, all semantic identities, logical asset slots, verification evidence, and every file SHA-256. Numeric source IDs are evidence only; reconstruction remaps logical slots, the current verification run, and its proof to newly created rows. Superseded historical artifact sets remain in the immutable external recovery copy rather than becoming dangling rows in a clean database.

## Implementation boundary

The isolated reconstruction test now proves a clean database restores the approved definition, exact nine asset hashes, persisted rendered page and print PDF, native bundle identity, artifact hash, geometry identity, and a valid current 14-variant digital-verification result. Fixture restoration is idempotent and returns any pre-existing `CANONICAL-HTML` row without mutation.

## Developer-ready starting state

Run from `system/`:

```bash
docker compose -p nexiam-system -f compose.yaml up -d
docker compose -p nexiam-system -f compose.yaml run --rm --no-deps app php artisan migrate:fresh --seed --force
```

Staff logins use password `password`:

- Assessment/setup/quota: `guidance.counselor@nexiam.test`
- Institutional setup only: `registrar.clerk@nexiam.test`
- Program quota only: `program.head.bsn@nexiam.test`

Normal seeding exposes only the approved `CANONICAL-HTML` OMR lineage. `OmrDiagnosticDemoSeeder` is explicit test/diagnostic data and is not called by normal or test database seeds.

Feature URLs:

- Setup: `/setup`
- Exam Materials: `/setup/exam-materials`
- Answer Sheet Studio entry: `/setup/exam-materials/answer-sheet`
- Exact approved Draft 1 editor: `/setup/exam-materials/answer-sheets/1/edit` after a clean seed
- Rooms & seating: `/setup/rooms`
- Result sheets: `/setup/result-templates`
- Booklet workspace: `/setup/exam-materials/booklets/{booklet}`
- Legacy `/setup/omr/booklets*` and `/setup/omr/pairs` GET bookmarks redirect to Exam Materials; their mutations are removed.
- Former `/setup/omr/studio/{draft?}` and `/setup/omr/templates/canonical[/drafts/{draft}]` GET bookmarks redirect to the corresponding Answer Sheet Studio page.

Observed clean starting state:

- Exam Materials immediately shows **NEXIAM answer sheet** and a Booklets list; it has no staff Pair or Exam Kit controls.
- `Entrance assessment keys` is a non-sensitive key-only draft after normal seeding.
- `RM-101` and `RM-LabA` have active default seating profiles. Their responsive previews show deterministic row-major seat labels and booklet intent; session publication now assigns finalized Booklet Sets using that geometry.
- Result sheets remains the existing `/setup/result-templates` authority.
- Capability-limited staff see readiness facts but receive actions only for their authorized pages; direct unauthorized Exam Materials access returns `403`.

## Deferred boundaries

This cut now hands Booklet authoring and session material binding to `simplify-secure-booklet-authoring`: stored-question or key-only modes, deterministic Sets, finalization, session snapshots, and exact Set pins. Seating print and monitoring-grid redesign remain deferred.

The staff-facing answer-sheet list, create, editor, save, and discard routes now live under `/setup/exam-materials/answer-sheets`. Canonical class names, artifact keys, stable codes, hashes, renderer identifiers, verification routes, and status/mutation endpoints remain the internal OMR protocol; they are intentionally not renamed by this navigation cut.

## Verification

- Active-root focused Pest: 46 tests, 2,756 assertions.
- Production Vite build: passed from `/home/user/Projects/NEXIAM/system`; the active root already contains the newer diagnostic evidence dependencies absent from the isolated feature branch.
- Targeted Studio completion test: 1 passed, 28 skipped.
- Changed Setup/Exam Materials/Rooms ESLint: passed.
- Pint completed against the 33 integrated PHP files.
- Impeccable detector on Setup, Exam Materials, and Rooms: zero findings in the isolated implementation review.
- Active LAN browser proof at `http://10.22.25.201:18000`: `/setup` renders distinct **Exam preparation** and **Institutional setup** sections with no horizontal overflow; `/setup/rooms` renders the searchable room list and seating-profile counts without the former `App\Http\Controllers\Setup\Request` exception.
- Answer-sheet route cutover: 25 focused Pest tests passed with 216 assertions; three migrated editor ownership/read-only checks passed with 12 assertions; the active-version overlay redirect check passed with 12 assertions.
- Answer Sheet Studio production build passed. The targeted `studio-refresh-hydration.test.ts` run still has 10 existing copy/state failures outside this route cut; its changed answer-sheet image-alt assertions passed before those later assertions.
- Active navigation proof opened `/setup/exam-materials`, observed **NEXIAM answer sheet** with no Pair or Exam Kit controls, and resolved **Open Answer Sheet** through `/setup/exam-materials/answer-sheet`; exact editor routes remain under `/setup/exam-materials/answer-sheets/{draft}/edit`.

## Active-root integration correction

The first implementation handoff incorrectly stopped at isolated branch `feature/setup-ia-reorganization` (`16d1179`) while port `18000` bind-mounted the dirty root worktree at `/home/user/Projects/NEXIAM/system`. On 2026-09-09 the complete cut was integrated into that bind-mounted root without overwriting unrelated work. Six overlapping root paths were three-way merged: the OMR setup controller, Setup readiness query, canonical/diagnostic seeder boundary, routes, and two OMR tests. The evolved root diagnostic implementation remains in `OmrDiagnosticDemoSeeder`; `OmrCanonicalDemoSeeder` remains the exact fixture restorer.
