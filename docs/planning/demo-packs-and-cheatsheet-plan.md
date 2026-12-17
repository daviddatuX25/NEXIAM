# NEXIAM Demo Packs and Cheatsheet Plan

**Status:** PROPOSED, not implemented. All `demo:pack` commands below are proposed interfaces, not commands available today.
**Purpose:** Prepare repeatable, policy-aware demos and bulk/manual QA without resetting staff security, overwriting shared Setup, or creating contradictory applicant records.
**Implementation owner:** A dedicated demo-pack OpenSpec must be approved before code changes. The completed `developer-pipeline-testing-fixtures` change is the baseline, not blanket authority for this expansion. Domain gaps require their own owning changes.

## 1. What the presenter should be able to do

1. Choose one of eight demo menus or prepare all supported menus together.
2. Request a specific applicant count, exact counts per starting state, or a reproducible random distribution.
3. Prepare applicants at the **start** of a use case, perform the action in the real UI, and verify the **end**. Seeding must not consume the action being demonstrated.
4. Populate several queues simultaneously: pending applications, unassigned accepted applicants, live examination rosters, awaiting/partial grading, release-ready results, consultation queues, and enrollment candidates.
5. Replenish one consumed cohort without reversing its history or resetting MFA, staff credentials, shared policies, or unrelated packs.
6. Print a cheatsheet from the actual generated run, including counts, representative applicants, assigned actors, routes, start/action/end contracts, and safe refresh instructions.
7. Distinguish software fixture evidence, successful browser demonstrations, physical OMR qualification, and deployment readiness. A seeded record is not proof of all four.

## 2. Evidence baseline and corrections to earlier discussion

| Source | What it establishes | Consequence for this plan |
|---|---|---|
| `system/app/Console/Commands/Demo/SeedPipelineCommand.php` | Runs nine seeder entries: setup, review, reservation, seating, conduct, grading, consultation, program, enrollment. | Do not describe this as one applicant per stage or equate its labels with eight demo menus. |
| `system/config/seed.php` | Eight applicant cohorts, with three configured profiles each. | Counts are currently fixed, not parameterized. |
| `system/app/Console/Commands/Demo/StageCommand.php` | Numeric menu 0–6; `grading` is an alias of conduct, not a standalone `SeedGradingStage` selection. | New presets need stable descriptive IDs, not ambiguous stage numbers. |
| `system/database/seeders/StaffIdentitySeeder.php:82-114` | Rewrites password, role grants, profile scope, and authentication state including `session_version=1` and `mfa_required=false`. | Exclude this seeder from routine pack creation/refresh. It does not explicitly delete TOTP secrets or recovery-code rows in this block; earlier claims that it does were too broad. |
| `system/app/Testing/Seeders/Stages/BaseStageSeeder.php` | Uses fixed shared context; assignment-clearing helpers delete attendance, submission, allocation, and assignment rows; booklet lookup takes the first finalized version. | Do not reuse these helpers unchanged for isolated refresh or artifact selection. |
| `system/app/Models/Foundation/Institution.php` and `2026_09_27_010000_add_seating_policy_to_institutions_table.php` | Seating and multi-set policies are institution-wide; seating schema/fallback defaults are currently true. | Normal demo wants seating off, but pack seeding must check this setting, not claim it already defaults off or silently change it. |
| `system/app/Release/Actions/ReleaseResult.php` | Online and F2F modes; default F2F; grading/document prerequisites; consultation is not a release prerequisite. | Demo both branches; do not impose an online-first or advice-before-release conveyor belt. |
| `system/app/Consultation/Support/AttemptResultReadiness.php` | Consultation readiness derives from finalized grading and a ready result document. | Consult scheduling is not automatically dependent on online release. |
| `openspec/changes/direct-and-scheduled-consultation-cohesion/HANDOFF.md` | Direct consultation plus scheduled paths; department referral, clearance, and decline/re-advising. | Include direct consultation and department decisions, subject to action-level verification. |
| `openspec/changes/setup-spaces-and-intake-requirements/specs/intake-requirements-catalog/spec.md` | Specifies physical verification and a deficient-document result-release gate. | This is more than a catalog. Trace runtime enforcement before advertising the checklist branch. Do not invent an acceptance gate instead of the specified release gate. |
| `system/app/Assessment/Omr/Canonical/CanonicalOmrFixture.php`, `RestoreCanonicalOmrFixture.php`, `OmrCanonicalDemoSeeder.php` | Existing hashed manifest/authoring/assets fixture restoration; existing canonical draft is returned instead of overwritten. | Reuse the artifact mechanism, not a second hand-authored bundle loader or arbitrary version labels. |
| `docs/GREENFIELD-MASTER-REFERENCE.md` | Physical OMR qualification/provenance blockers remain; compiled version #10 is inactive in the recorded checkpoint. | Never activate a synthetic version merely to satisfy demo dependencies or claim an official template is qualified. |

Read all sources against the current working tree during implementation; the earlier conversational summaries are not implementation authority.

## 3. Ownership model: foundation, evidence, packs, operations

### A. Protected foundation

Institution, actual Setup settings, staff accounts, MFA enrollment, provider bindings, recovery codes, capability/duty assignments, active policy versions, catalogs, and official assessment artifacts are protected inputs.

- Normal pack operations do not invoke `DatabaseSeeder`, `StaffIdentitySeeder`, `foundation:reset`, or `migrate:fresh`.
- Missing staff/security context is reported with a link to ordinary HR onboarding. Existing MFA remains in use; no synthetic authentication bypass.
- Missing setup/artifact prerequisites block affected presets before writes. No quiet fallback to an arbitrary active cycle, first booklet, or unrelated room.
- Setup rehearsal that intentionally edits institution-wide settings belongs in a separate disposable demo database. It must not be mixed into refresh of a shared rehearsal database.
- New environment bootstrap and official deployment initialization are separate runbooks. Synthetic pack creation is never a production deployment step.

### B. Pinned evidence inputs

Use exact template/booklet/answer-key/conversion identities and hashes. Pack-owned synthetic assets are private and visibly labeled. Official immutable artifacts may be referenced read-only with proper scope, never overwritten or cleaned with a pack.

### C. Pack-owned operational data

Each run owns its applicant identities/attempts, rooms, windows where required, sessions, assignments, audit/action receipts, quota-consuming selections, generated print artifacts, and notification identities. Shared catalog rows are references, not owned resources.

A cycle is usable for isolation only after current active-cycle/window queries, staff scope, program quotas, and applicant projections are traced. `Institution::current()` uses a fixed institutional code today: do not assume an arbitrary new institution is supported. For the first safe implementation, use a dedicated synthetic demo database with the normal institution and supported cycle context. Coexisting runs still require ownership and separate rooms/sessions within it.

### D. Operations and asynchronous work

Time alignment, reminder dispatch, print jobs, inference, and auto-close are separate observable operations, not harmless seed options. Scope pack time operations to owned sessions; do not assume existing global `demo:touch` or scheduler sweeps have this scope.

## 4. Proposed Artisan surface

One discoverable command family:

```text
php artisan demo:pack list
php artisan demo:pack inspect <pack>
php artisan demo:pack plan <pack> [generation options]
php artisan demo:pack seed <pack> --run=<name> [generation options]
php artisan demo:pack status --run=<name>
php artisan demo:pack verify --run=<name> [--expect=start|end] [--preset=<id>]
php artisan demo:pack cheatsheet --run=<name> [--format=terminal|markdown|json]
php artisan demo:pack refresh --run=<name> [--preset=<id>]
php artisan demo:pack touch --run=<name>
```

`list`, `inspect`, `plan`, `status`, `verify`, and `cheatsheet` do not mutate domain data. Verification must avoid audited UI lookup methods that themselves write events; use pure facts queries for command assertions.

### Generation parameters

| Parameter | Contract |
|---|---|
| `--run=office-demo` | Required for `seed`; human-readable ownership namespace, not an applicant credential. Collision outside ownership is an error. |
| `--count=100` | Total number of primary applicant attempts in the pack, not per state. Auxiliary participants needed for capacity/transfer demonstrations are separately itemized. |
| `--states=pending:60,needs-correction:20,dismissed:20` | Exact, mutually exclusive starting cohorts from that pack's registered presets. Counts must total `--count` when both are given. When count is omitted, derive it from the sum. |
| `--distribution=balanced|random|weighted` | Alternative to `--states`; default balanced across selected compatible presets. Explicit state counts cannot be combined with distribution/weights. |
| `--weights=pending:60,needs-correction:25,dismissed:15` | Required for weighted distribution; positive relative weights, not percentages that must sum to 100. |
| `--seed=42` | Deterministic randomization of distribution/profile data, not a way to weaken credential generation. Fixed default seed is displayed. |
| `--profile=campus-f2f` | Registered effective policy requirements; normal profile requires desk layouts off. Institution-wide differences cannot coexist in one shared database. |
| `--booking=self|staff` | Session-local override only for compatible scheduling/consultation presets. Never overrides institution/authz policy. |
| `--release=f2f|online|mixed` | Per-release branch selection for compatible release presets; mixed generates separate cohorts. Default F2F. Does not require online release for consultation. |
| `--sessions=4` | Number of pack-owned examination sessions for compatible packs; helps test session bulk actions as well as applicant bulk actions. |
| `--capacity=25` | Capacity for new pack-owned rooms/sessions. Reject infeasible counts unless the selected preset deliberately includes an overflow waiting cohort. Never increase shared room capacity. |
| `--anchor=now|<ISO-8601-with-offset>` | One captured time anchor and explicit application timezone. Derive all relative session bounds from it. Persist resolved times. |
| `--with=notifications,imports,reports,omr-software` | Registered extension modules, not arbitrary feature names. Each has its own evidence/prerequisites and coverage report. Unavailable requested extensions block, never silently disappear. |
| `--format=terminal|json` | Seeding/preflight output format; generated cheatsheet additionally supports Markdown. |

Proposed safety limits: default single-menu count 12; default maximum 1,000 primary applicants and 50 sessions. Larger explicitly requested developer load experiments require a separate reviewed load-testing path, not an override into production.

Capacity means a valid occupancy envelope. For a 100-applicant pack with four rooms of capacity 25, sessions can distribute appropriately. A single capacity-25 session cannot receive 100 assignments. The `full-capacity` preset creates the necessary occupant peers and at least one unassigned candidate; both counts appear before seeding.

### Randomization semantics

- Choose registered valid starting presets first; generate valid prerequisite graphs second. Never randomize arbitrary status columns independently.
- Balanced distribution uses quotient/remainder in catalog order. Weighted uses floor quotas plus largest remainders with catalog-order ties. Random samples one compatible preset per applicant using the specified seed; it may produce an empty bucket.
- Names, strands, grades, and program preferences may vary within the active intake/scoring contracts. Random scores cannot exceed instrument limits or bypass conversion requirements.
- Exact counts are the right choice for bulk demonstrations. Random is for exploratory variety, not guaranteed branch coverage.
- Payload fingerprint includes catalog version, normalized options, policy/artifact identities, deterministic profile seed, and resolved time anchor.

## 5. Eight menus: start, presenter action, expected end

These are rehearsal contracts, not new workflow statuses. Every preset maps to authoritative records/actions and current page state. Seed only through its start boundary; `verify --expect=end` checks what the presenter subsequently did.

| Menu / preset IDs | Prepared start | Presenter action | Expected end / negative proof |
|---|---|---|---|
| **1. Staff & Setup**: `setup-inspection`, `setup-rehearsal` | Existing authenticated staff with unchanged MFA; inspect requirements, field policies, quotas, capacity, artifacts. Mutation rehearsal uses disposable DB. | Registrar manages requirement/field catalog under actual capabilities; Guidance configures testing; scoped department staff manage quotas; HR handles personnel. | Saved settings reflected by their consumers; normal desk policy off; no MFA/security reset. Ownership/capabilities must be traced, not inferred from role labels. |
| **2. Application Review**: `pending-review`, `correction-needed`, `resubmitted-review`, `dismissed-review` | Valid pending records; separately correction-requested, resubmitted, and dismissed attempts. Physical checklist branch only when connected and enforced. | Accept pending; request correction; applicant resubmits; Registrar dismisses with reason. | Correct transitions and audit; dismissed not exam-eligible; pending/deficient document effects follow the owning contract. No missing-required-field submission through a validator that forbids it. |
| **3. Exam Scheduling**: `self-book-ready`, `staff-assign-ready`, `full-capacity`, `bulk-session-drafts` | Accepted unassigned candidates; published/open session or staff-only session; full session plus waiting candidate; valid drafts for bulk publish. | Applicant books; authorized staff assign/distribute; attempt booking/assignment when full; bulk publish/change booking mode/cancel with reason. | Assignment and occupancy correct; full session rejects overflow; staff-only prevents self-booking; no mandatory desk grid in normal profile. |
| **4. Exam Day**: `attendance-unrecorded`, `present-awaiting-close`, `absent-recorded`, `late-transfer-ready`, `void-recorded` | Live roster; present candidates deliberately have no submission yet; completed morning absence with no participation plus eligible afternoon target; void with reason. | Record attendance/void; close room; authorized staff accommodate eligible late arrival. | Closure submits present only; absent/void remain non-submitted; transfer preserves provenance and valid capacity. Do not pre-execute the transfer or closure being demonstrated. |
| **5. Scoring**: `awaiting-scores`, `partially-scored`, `finalization-ready`, `grading-finalized` | Completed session with eligible submissions; none/some/all valid scores; separately finalized session. | Enter manual scores; complete missing areas; finalize. | Partial/incomplete session cannot falsely finalize; completed valid scores finalize under actual session-level lock/version rules. Synthetic OMR is a labeled optional module, not physical proof. |
| **6. Result Release**: `release-ready-f2f`, `release-ready-online`, `released-f2f`, `released-online` | Finalized grading, ready document, no current release for action-ready cases; separate already-released cases. | Release selected mode; request/observe printing; inspect applicant payload/page. | Online scores visible only after release; F2F scores absent from applicant payload; private printing available under its own gates. Printing completion and result release are distinct facts. |
| **7. Consultation**: `consultation-self-book`, `consultation-staff-assign`, `direct-consultation-ready`, `awaiting-advice`, `advised-pool`, `department-follow-up` | Result-ready applicants; session-local booking branch; direct-ready applicant; separate pending advice, advised, referred cohorts. | Book/assign/start direct consultation; counselor commits pool; department clears/declines referral. | Advice/default/quota facts correct; clearance and re-advising follow real actions. No mandatory online release or scheduled appointment for the direct path. |
| **8. Enrollment**: `not-eligible`, `enrollment-cleared`, `enrolling`, `enrolled`, `variance-ready` | Missing-gate applicant with identified blockers; eligible applicant without stamp; distinct enrolling/enrolled fixtures; supported verified-paper variance candidate. | Inspect blockers; stamp enrolling/enrolled; execute supported final-program variance. | Gate enforcement, correct stamps, final-program/quota accounting; no double quota charge or automatic over-capacity waiver. Variance branch blocks if its owning action/evidence is unavailable. |

A preset may have multiple representative applicants: one ready for a positive action and one deliberately blocked. Their role and expected result must be explicit. `not-eligible` is not a forged persisted stage.

Session-scoped constraints matter: do not put “partially scored” and “already finalized” cohorts in the same grading session. Separate rooms/sessions and material snapshots where lifecycle states conflict.

## 6. Convenient packs and command recipes

**All commands in this section are proposed.** Run Compose commands from `system/`. No shell alias or new dependency is required.

### A. Focused bulk application review

```bash
docker compose exec -T app php artisan demo:pack plan applications --count=100 --states=pending-review:60,correction-needed:20,dismissed-review:20
docker compose exec -T app php artisan demo:pack seed applications --run=bulk-review --count=100 --states=pending-review:60,correction-needed:20,dismissed-review:20 --seed=42
docker compose exec -T app php artisan demo:pack cheatsheet --run=bulk-review
```

Registrar gets 60 pending candidates for bulk accept/dismiss, 20 correction cases, and 20 dismissed read-state cases. Presenter-induced transitions are not auto-reversed by another `seed` call.

### B. Bulk exam scheduling and session actions

```bash
docker compose exec -T app php artisan demo:pack seed scheduling --run=bulk-sessions --count=100 --booking=staff --sessions=4 --capacity=25 --seed=42
```

Default scheduling pack starts with accepted unassigned applicants and action-ready sessions. Occupancy/blocking/full-room examples use named presets, not random overfilling. Session bulk actions require multiple session records, not just many applicants.

### C. Exam-day closure and exceptions

```bash
docker compose exec -T app php artisan demo:pack seed exam-day --run=room-ops --count=40 --states=attendance-unrecorded:10,present-awaiting-close:20,absent-recorded:5,void-recorded:5 --capacity=40
```

Mixed attendance candidates share a valid closeable scenario once unresolved attendance is recorded. Late-transfer is separately selected because it needs compatible source and target sessions. No pre-created submission for the candidates whose auto-submission is the demonstration.

### D. Both release branches

```bash
docker compose exec -T app php artisan demo:pack seed results --run=release-modes --count=20 --release=mixed --states=release-ready-f2f:5,release-ready-online:5,released-f2f:5,released-online:5
```

Five candidates per branch: action-ready and already-released inspection. No online disclosure is implied by printing or consultation advice.

### E. Whole-system queues populated together

```bash
docker compose exec -T app php artisan demo:pack plan full-system --count=160 --profile=campus-f2f
docker compose exec -T app php artisan demo:pack seed full-system --run=campus-demo --count=160 --profile=campus-f2f --seed=42
docker compose exec -T app php artisan demo:pack cheatsheet --run=campus-demo --format=markdown
```

Proposed deterministic full-system distribution:

| Queue / start bucket | Applicants |
|---|---:|
| Pending review | 25 |
| Needs correction | 10 |
| Dismissed | 5 |
| Accepted, unassigned, self-book ready | 15 |
| Accepted, unassigned, staff-assign ready | 15 |
| Live exam attendance/closure | 20 |
| Awaiting scores | 15 |
| Partially scored | 10 |
| Finalization-ready | 5 |
| Finalized, prepared, unreleased F2F | 10 |
| Released F2F, awaiting advice | 10 |
| Advised, enrollment-cleared | 10 |
| Enrolling | 5 |
| Enrolled | 5 |
| **Total** | **160** |

This is a collection of independent cohorts, not one applicant stamped into every queue. Downstream applicants naturally appear in upstream history, but each counts once toward the primary start bucket. Counts in page projections can overlap; the cheatsheet explains that.

For other `--count` values, scale these catalog weights using largest remainders. Explicit `--states` replaces this distribution. `--release=mixed` splits compatible release buckets deterministically; one individual's release mode is never both.

“Full-system” means all supported lifecycle queues, not proof of every function. A generated coverage matrix must list Setup/security, checklist gating, imports/direct assessment, reminders, reports, print jobs, referrals, quotas, and OMR as `included`, `not selected`, `blocked`, or `not applicable`, with reasons. Requested blocked capabilities fail preflight; never claim an omitted capability passed.

### F. Reproducible scatter

```bash
docker compose exec -T app php artisan demo:pack seed scatter --run=random-day --count=200 --distribution=random --seed=731 --profile=campus-f2f
docker compose exec -T app php artisan demo:pack seed scatter --run=weighted-day --count=200 --distribution=weighted --weights=pending-review:50,attendance-unrecorded:20,awaiting-scores:20,enrollment-cleared:10 --seed=731
```

`scatter` draws from the same verified catalog as full-system. Changing the seed changes valid synthetic profiles/distribution, not business policy or constraint enforcement. The manifest reports actual counts.

## 7. Re-run, replenish, time alignment, cleanup

| Operation | Required behavior |
|---|---|
| Seed same run, same normalized plan | Return existing run and verify/report drift; never rewind applicants who progressed during the demo. |
| Seed same run, different count/options/profile | Refuse plan fingerprint mismatch. Use a new run name or explicit refresh generation. |
| Refresh run or one preset | Allocate a new owned generation from the persisted plan. Previous generation/history remains; cheatsheet points to new applicants/sessions. No deletes or reverse business transitions. |
| Touch run | Re-anchor only eligible owned time-sensitive sessions, with room overlap/lock checks. Preserve completed/cancelled histories; report incompatible progressed sessions instead of reopening them. |
| Verify start/end | Inspect expected facts and forbidden facts for selected presets. Before the action, end verification reports not satisfied, not a fabricated pass. |
| Remove old generations | Not a routine pack operation. Initially retire from the active cheatsheet and reset only the disposable demo database when intentional teardown is approved. A future deletion command requires proven FK/audit/queue/quota ownership and authorized reversals. |

Accumulated generations consume real demo quota. Preflight accounts for prior holds and confirmed enrollments; it must fail visibly when budget is exhausted. Never restore a shared quota by direct subtraction or increase it silently. A dedicated authorized quota setup/reversal or fresh disposable demo environment is the remedy. Refresh cannot promise unlimited replenishment.

Timeline anchor is fixed on first seeding. A repeat `--anchor=now` uses the stored anchor for that run; it does not create a new payload at each invocation. Explicit `touch` records the new effective anchor and verification evidence.

Concurrency: unique run/generation claim; stable action idempotency identities; current mutex/transaction protocols; FK/unique constraints. Two commands cannot duplicate seats or quota claims. Partial runs expose completed/failed steps and resume only safe unfinished actions. External jobs are not enclosed in a fictitious all-system transaction.

## 8. Generated cheatsheet contract

Generate this from the run manifest plus current projections, not copied static credentials or guessed routes:

```text
RUN: campus-demo / generation 1
PLAN: full-system v1 | seed 42 | anchor <resolved timestamp and timezone>
POLICY: seating OFF | release F2F | effective Setup version/fingerprint
READINESS: verified starts; checklist branch BLOCKED (not implemented)

MENU 2 / pending-review: 25 primary applicants
ROLE: actual Registrar account with required capability
LOGIN: existing account; MFA preserved; no password/secret printed
SCREEN: resolved current named-route path
FILTER: run-owned references to identify this cohort
REPRESENTATIVE: generated reference, valid access key and demo DOB (private output)
START: pending; acceptance not yet recorded
DO: review -> Accept
END: accepted; eligible for supported exam scheduling; audit recorded
CHECK: demo:pack verify --run=campus-demo --preset=pending-review --expect=end
REFRESH: demo:pack refresh --run=campus-demo --preset=pending-review

OTHER COHORTS: counts, roles, paths, start/action/end for each
SIDE EFFECTS: printing/reminders queued, ready, failed, or not requested
BOUNDARIES: synthetic OMR only; no physical qualification/deployment claim
```

- Include command recipes for prepare, verify, fresh-generation refresh, time alignment, and reopening the cheatsheet.
- Include both student and staff viewpoints for mode-dependent behavior; privacy checks inspect serialized payload, not just a hidden visual card.
- Export a representative applicant per preset plus a private complete applicant directory for bulk QA. Respect D-085 `XXXX-XXXX` credential shape; run/reference prefixes are not long access keys. New credentials are generated using the existing credential boundary, with collisions checked; reproducibility uses stored run credentials, not publicly predictable random keys.
- Never export MFA secrets, recovery codes, real PII, provider keys, or staff passwords. Demo applicant credentials are local synthetic secrets; private file permissions and no source-control export by default. A shareable redacted cheatsheet omits credentials and confidential scores.
- Persist a machine-readable private manifest/report and print the exact generated path. Markdown export is explicit and overwrites only that run's owned generated file. No made-up record IDs, login accounts, URLs, or readiness percentages.
- Resolve URLs from configured runtime/named routes at generation time. Stored links must include actual session/attempt IDs; generic `{attempt}` placeholders are insufficient for a ready cheatsheet.

## 9. OMR fixtures and official artifact arrival

1. Preserve/export the actual scratch design with the existing manifest, asset hashes, mapping, page count, registration/QR policy, and synthetic provenance. Strip environment-specific IDs; rebind them through supported restoration.
2. Pin pack template/booklet/material snapshot identities. Compilation and activation are separate actions with independent gates; do not directly insert an active version to appease foreign keys.
3. Reuse `CanonicalOmrFixture`/restore conventions where applicable. A draft restore is not automatically a finalized booklet or qualified active template. Resolve and report each dependency.
4. Official institutional paper is authored/imported and qualified through its own owning OMR change. The existing qualification command takes an actual run and manifest; production-mode corpus requires its baseline arguments and provenance. Never assume run ID 1 or claim running one command guarantees qualification.
5. New eligible sessions can select the official approved version. Published/historical demo material snapshots remain pinned; no hot swap of existing exam evidence.
6. Software OMR pack extension may show synthetic processing/review paths. Real printer/device evidence and production qualification remain separately reported blockers.

## 10. Implementation sequence and acceptance

### Cut 1: Authority inventory and safety contract

- Create/approve a dedicated demo-pack OpenSpec covering this plan, one owner for demo orchestration.
- Trace each preset: legacy evidence/disposition -> FR/BR/story -> real route/page states -> Setup knob -> Action/Query -> transaction/audit/idempotency -> evidence.
- Record checklist enforcement under its owning requirements change; do not invent received/pending/waived semantics or acceptance gates without authority.
- Inventory all shared mutations/seed dependencies, active-cycle assumptions, action actors/duties, and artifact selection. Decide supported demo DB/cycle boundary before any generator implementation.
- Establish safe foundation bootstrap separated from refresh; protect auth/security and Setup fields. Existing legacy command hazards must be documented until fixed; no compatibility shim that silently calls old destructive helpers.

### Cut 2: Minimal pack engine and application bulk pack

- Reuse current domain Actions and narrow typed preset definitions; do not introduce a generic workflow DSL/state-machine framework.
- Implement run manifest/ownership, count parsing, deterministic profiles, preflight, seed/replay/refresh, status/verification, and cheatsheet from one catalog.
- Deliver application menu first with exact bulk counts and proven no mutation to staff security/shared Setup. Missing checklist behavior remains a declared blocker, not a mock.

### Cut 3: Scheduling, exam-day, scoring, results

- Parameterize owned rooms/session counts/capacity, isolate conflicting session-level grading states, select exact material evidence, and seed starts only.
- Verify applicant and session bulk paths, present-only reconciliation, eligible transfer, void exclusion, partial grading block, and online/F2F payload boundaries.
- Add scoped time alignment and asynchronous print/reminder evidence only through supported seams.

### Cut 4: Consultation, referrals, enrollment

- Add self/staff/direct consultation and supported department outcomes.
- Exercise pool selection/quota semantics, eligibility blockers, stamps, and authorized variance. Prove real quota accounting across multiple active generations.

### Cut 5: Full-system, scatter, and final demo runbook

- Compose registered presets, deterministic default/scatter distributions, exact-state overrides, extension coverage, and generated terminal/Markdown/private JSON guides.
- Replace misleading examples in `docs/STAKEHOLDER-BETA-DEMO-GUIDE.md` and update the active OpenSpec HANDOFF/master checkpoint after implementation evidence exists.
- Migrate affected callers; remove obsolete seed reset/ambiguous stage paths only as part of approved cutover, not during planning.

### Acceptance evidence required before shipping

- Exact 100-applicant state distribution, valid capacity partitioning, and 160-applicant full-system totals; impossible/unknown options rejected before writes.
- Same seed/replay does not duplicate records; progressed applicants are not rewound. Refresh produces new owned applicants while old evidence remains.
- Two concurrent run creations cannot duplicate assignments/quota claims; PostgreSQL constraints exercised, not only SQLite.
- MFA/TOTP/recovery/provider bindings/password/session version, staff grants/duties, shared policies and official artifacts remain unchanged across pack operations.
- Correct start and end proof for every included preset; absent/void never falsely submitted; incomplete grading never falsely finalized; F2F never leaks scores.
- Department referral, enrollment and variance reflect current authorized actions rather than asserted diagram behavior.
- Real browser runs per supported menu with named actors and generated links; actual print/queue/notification outcomes observed when selected. Tests alone are not demo proof.
- Generated cheatsheet reflects actual counts/records/routes, private credentials, effective settings, drift, and unavailable features. No blanket "all functions pass" claim.
- Production/staging pack writes rejected without an override; dedicated demo host uses only synthetic data and contained mail/provider delivery. Deployment checklist remains separate.

## 11. What is safe to inspect now

Existing commands confirmed by Compose Artisan inspection:

```bash
# From system/: read-only discovery, does not seed or reset records
docker compose exec -T app php artisan list demo --raw
docker compose exec -T app php artisan demo:stage
```

Available today: `demo:seed-pipeline`, `demo:stage`, `demo:touch`, `demo:warp`. They do not yet implement this plan's parameterized packs, owned refresh, or generated run manifests. The old `demo:stage` walkthrough still contains assumptions that need correction; use it as command discovery, not verified current UI instructions.

Do not run `foundation:reset --force` or repeat broad database seeders on an MFA-configured demo environment as a routine refresh. This planning change adds no runnable command and modifies no application/database state.
