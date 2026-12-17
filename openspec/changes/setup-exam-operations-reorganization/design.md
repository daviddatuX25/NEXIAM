## Context

The greenfield Setup hub currently reproduces the legacy readiness checklist but exposes nine unrelated catalogs in one accordion. The legacy room experience establishes the staff pattern to preserve: searchable room list, separate create/edit pages, activation controls, and capacity as the scheduling boundary. Neither legacy nor current greenfield code contains reusable seating-layout authoring.

OMR data is split between mutable canonical authoring drafts and immutable compiled template versions. `/setup/omr` lists the latter while the current approved work is `CANONICAL-HTML` in `omr_template_authoring_drafts`, so completion returns staff to a page that does not show their work. Default seeding also mixes the approved canonical draft with an empty preset draft and unrelated synthetic compiled fixtures.

The production OMR capture page already owns camera/upload, preflight, gallery, sheet review, evidence review, scoring projection, and batch confirmation. It must be modularized during the later scoring-workbench change before a dry-run consumer is introduced. This change therefore contains no dry-run page or scanner behavior.

The work runs on isolated branch `feature/setup-ia-reorganization`. The `feature/exam-monitoring-offline` and `feature/result-sheet-printing` worktrees remain independent and untouched.

## Goals / Non-Goals

**Goals:**

- Give staff one task-oriented Setup entry for exam preparation without removing actionable readiness evidence.
- Make the current canonical answer sheet visible immediately and present draft/compiled states as one lineage.
- Preserve the exact approved Draft 1 definition and required artifacts before seed cleanup.
- Leave the default developer environment with one approved canonical OMR dataset while retaining synthetic fixtures only where focused tests require them.
- Restore the legacy list → create/edit room interaction shape and add real reusable rectangular seating profiles with deterministic previews.
- Keep authorization, audit, activation, qualification, immutability, and route compatibility explicit.

**Non-Goals:**

- OMR scoring dry-run UI or backend behavior.
- Redesigning live OMR capture, auto/batch capture, scoring, evidence review, or manual fallback.
- Session seating snapshots, applicant-to-desk allocation, booklet-set assignment, monitoring grids, or seating-chart printing.
- Modifying or merging the result-sheet-printing or offline-monitoring worktrees.
- Treating candidate rehearsal as physical qualification or operational activation.
- Introducing a generic CMS, dashboard framework, or new dependency.

## Decisions

### 1. Preserve the canonical artifact before changing seed or navigation

The implementation starts by exporting the current `CANONICAL-HTML` authoring JSON and the minimum current artifact set referenced by its canonical artifact manifest. A committed fixture manifest records stable code, definition hash, artifact hash, geometry identity, and SHA-256 for every required file. A full backup of retained historical evidence remains separate from the default seed because replaying hundreds of historical assets would make ordinary seeding slow and misleading.

A clean-database round trip must recreate the same semantic definition and generated artifact hashes before any local reset or synthetic-row cleanup. Seeder lookup uses stable code, never numeric draft ID. Seed cleanup affects clean/demo reconstruction; it does not ship a migration that deletes existing production rows.

**Alternative rejected:** Keep the hand-authored PHP approximation in `OmrCanonicalDemoSeeder`. It does not prove byte/semantic equivalence with the operator-approved database state.

### 2. Keep readiness evidence but organize navigation by staff job

`/setup` remains a readiness surface, but categories are grouped into Exam preparation and Institutional setup. Each destination appears once. Capability-denied categories remain visible only when current policy permits the readiness fact to be disclosed; actions remain capability-gated by `CapabilityAuthorizer`.

Exam preparation contains Exam materials, Rooms & seating, and Result sheets. No OMR Engine or dry-run destination is rendered in this cut. The later scoring-workbench change may add OMR Scoring Dry Run only when it has a real shared implementation.

**Alternative rejected:** Replace readiness with decorative module cards. That would lose actionable create/activate failures and repeat the legacy card-plus-checklist duplication.

### 3. Project one answer-sheet lineage across draft and immutable versions

`/setup/exam-materials` receives a dedicated read projection that joins, by stable template code/lineage identity, the current authoring draft and any compiled versions. The projection provides one truthful current state, primary actions, version history, booklet/key summary, and compatible Exam Kit summary. It does not copy OMR mutation rules into the controller.

The current answer sheet is first and directly opens the existing studio. Completion from the studio returns to `/setup/exam-materials`. Existing deep studio, preview, booklet, and pair URLs remain valid during cutover; obsolete list routes redirect only after all internal callers move.

**Alternative rejected:** Put a link to canonical drafts on the old hub. That preserves two competing template catalogs and leaves staff responsible for understanding storage internals.

### 4. Split default demo data from test-only diagnostic fixtures

Default development seeding creates one `CANONICAL-HTML` lineage and only the companion data explicitly required for its visible, clickable state. `CANONICAL-PRESET`, `SYN-OMR-PROFILE-150`, and `SYN-DIAG-CONTRACT` do not appear in the normal developer workspace. Focused tests may invoke isolated diagnostic seeders directly; those fixtures do not run as part of the normal staff demo seed.

The UI never filters rows by a `SYN-` prefix as a substitute for correct seeding. Existing databases are not destructively rewritten by page reads.

### 5. Preserve the legacy room workflow and deepen the room module

Room management becomes list → create → edit/detail instead of an inline create form above the list. Room detail owns reusable seating profiles.

The first seating-profile contract is intentionally rectangular and complete:

```text
RoomSeatingProfile
├── room_id
├── name
├── rows
├── columns
├── booklet_pattern: uniform | checkerboard | latin_four | linear_alternating
├── is_default
└── is_active
```

Desk count is derived as `rows × columns`; it is not stored separately. The invariant is `rows × columns <= room.capacity`. Seat labels are deterministically derived in row-major order as row letters plus one-based column numbers (`A1`, `A2`, …). The booklet pattern is stored and previewed as intent but does not assign applicants or mutate booklets in this change.

Creating/updating a default profile clears the prior default for the same room in one transaction. A room may have many profiles but at most one active default. Deactivation is used instead of destructive deletion once a profile is referenced by later session work. Current cut authorization remains the room setup capability and mutations emit audit events.

**Alternative rejected:** Store one row per desk now. It creates unnecessary data volume and premature support for irregular floor plans before a verified requirement exists.

### 6. Derive the seating preview; do not persist presentation data

The server returns validated profile facts and a deterministic ordered desk projection. The Svelte page renders the preview responsively from that projection. Booklet-pattern labels are visual planning evidence only. The preview explicitly says no applicants are assigned at room-setup time.

Complex aisles, blocked desks, accessibility reservations, and non-rectangular layouts require a later requirement and schema extension; the first cut does not imply support through arbitrary JSON.

### 7. Defer operational seating to a clean later boundary

A later change will let an Exam Session select a seating profile, snapshot its effective geometry/pattern at publication or monitoring seal, allocate applicants/booklet sets, enforce unique active desks, and feed monitoring/printing. This change does not add a nullable profile field to sessions without the snapshot/immutability contract.

The offline-monitoring branch currently consumes `seat_label` and reserves a disabled print action; it does not own profile authoring. It can integrate after both branches land on master through a normal rebase/merge, not by coupling this change to that worktree.

### 8. Preserve independent result-sheet work

Setup links to the existing `/setup/result-templates` authority. No result-template component, controller, migration, or worktree file is changed by this cut except navigation/breadcrumb callers required for Setup integration.

### 9. Keep staff routes and vocabulary inside the Exam Materials mental model

The answer-sheet authoring pages use a staff-facing resource interface under `/setup/exam-materials/answer-sheets`. The draft editor is `/setup/exam-materials/answer-sheets/{draft}/edit`; staff should not need to understand the internal OMR, canonical-artifact, or database-draft hierarchy to navigate it. Exam Materials, the answer-sheet list, create flow, redirects, and breadcrumbs all generate this interface.

The internal canonical model remains unchanged. Class names, table fields, stable codes, artifact keys, hashes, verification contracts, and machine endpoints may retain `canonical` where it describes a correctness invariant. Staff-visible headings, descriptions, success/error messages, alt text, and the primary answer-sheet label instead use plain terms such as **answer sheet**, **print preview**, **version**, and **Answer Sheet Studio**.

Existing bookmarked GET routes under `/setup/omr/studio` and `/setup/omr/templates/canonical` perform one intentional redirect to the new editor or answer-sheet list. Internal callers do not generate those legacy locations. Mutation routes that form the existing verification protocol remain stable unless changing them is required to remove an address-bar destination.

**Alternative rejected:** Rename the entire canonical domain and every verification endpoint. That would churn machine contracts without improving the page URL or staff comprehension.

## Risks / Trade-offs

- **Approved Draft 1 changes after fixture capture** → Pin and display hashes during export; abort round-trip validation on any source lock/hash drift and recapture intentionally.
- **Seed cleanup breaks tests that relied on global synthetic fixtures** → Move those tests to explicit focused seeders before removing fixtures from the default path.
- **Unified lineage joins unrelated records by a weak key** → Define one stable lineage code contract and test collisions; do not infer by display name.
- **Route cutover strands bookmarks** → Keep deep routes stable and add focused redirect tests before removing obsolete navigation.
- **Room capacity later drops below a profile desk count** → Reject the room update while active profiles exceed the proposed capacity and identify the blocking profiles.
- **Pattern preview is mistaken for assigned seats** → Label it as a reusable layout preview and omit applicant identity from Setup.
- **Concurrent default-profile updates create two defaults** → Use a transaction, row locks, and a database-enforced uniqueness strategy supported by PostgreSQL.
- **Planning surface grows into scoring or monitoring** → Keep named non-goals in tasks and reject cross-boundary additions during review.

## Migration Plan

1. Capture and checksum the current canonical Draft 1 definition and required assets; create a separate evidence backup.
2. Add the deterministic canonical fixture and prove clean-database round-trip equivalence.
3. Isolate synthetic diagnostic seeders and update focused tests that call them.
4. Add seating-profile schema/model/actions/requests/audit and focused domain tests.
5. Reshape room routes/pages to list → create/edit/detail and add real profile CRUD/preview.
6. Add the Exam Materials projection, route, page, and current-answer-sheet actions.
7. Reorganize Setup readiness/navigation and update breadcrumbs/callers.
8. Add compatibility redirects only after internal route migration.
9. Browser-verify Setup, Exam Materials, Rooms & seating, and existing Result Templates on desktop/mobile.

Rollback keeps old deep routes and does not delete canonical or historical evidence rows. Seating-profile tables can remain unused if UI routing is rolled back; seed rollback restores prior synthetic demo behavior only in non-production environments.

## Open Questions

None block this cut. Irregular room geometry, session allocation, seating-chart print layout, and OMR dry-run retention are explicitly deferred to their owning future changes.