# Admission-Clearance Boundary & Workflow Cohesion (BR-026) Handoff

## Status: BOUNDED CHECKLIST/REQUEST CUT COMPLETE — unrelated larger change remains open and uncertified

### Current evidence (parent-observed, 2026-10-08)

- Backend focused checks: core suite **25 tests / 222 assertions passed**, followed by affected-consumer coverage **33 tests / 444 assertions passed**. These are separate reported runs, not a combined total or full-suite result. Checklist UI coverage: **17 passed**.
- Three scoped migrations were applied. PostgreSQL migration run: **3 passed / 11 clean exit**. Unique schema/storage inspection found **223 real manifest entries**, excluding only `010050` and `010060` from the incomplete Test Kit; this is not full Test Kit certification.
- Parent reports final production build passed in **1m48s** (artifact 286). The independent Ship reviewer reported **no findings**. Flash/redirect tests passed **6 tests / 132 assertions**. Parent's live Registrar list observation showed aligned headers/cells with correct Program BSIT, Status Accepted, 5-of-6 pending, Oct 8 date, Review action, and In pipeline state; real table seven-cell match and status/date alignment are confirmed. Final focused backend integration run: **10 files / 68 tests / 771 assertions passed in 218.48s (exit 0; artifact 296)**; checklist frontend **18 passed / 2 files** (artifact 38). PostgreSQL migration run: **3 passed / 11 clean exit** (artifact 215). Strict OpenSpec validation passed after documentation closure. Full typecheck reported **328 unrelated errors**, no owned diagnostic errors, and LSP is unconfigured. No full-suite pass is claimed.
- The additive checklist seeder ran successfully twice before browser workflow changes. No reset was run; no policy was designated and no applicant consent was created or inferred. Its repeatability after changed fixture states is not proven; it may refuse the UI-initialized fixture.
- Actual browser paths exercised: `/admissions/4536`, `/registrar/enrollment-eligibility/4536`, `/registrar/enrollment-eligibility/4537`, `/registrar/enrollment-eligibility`, and `/applicant/portal`. Initialization POST: `/registrar/enrollment-eligibility/4537/requirements/initialize`; verification POST: `/registrar/enrollment-eligibility/4536/documents/verify`; itemized request POST: `/admissions/4536/document-correction-requests`. These route observations do not claim every route was tested at every viewport.
- Main synthetic staff-created attempt **4536**, reference `SYN-CHK-2026-001`, is accepted at version **7**, requirement set **1**, items **1–6**. Current snapshot: Form 138 Verified; PSA Deficient; items 4 and 5 unchecked, item 5 mandatory/pending; request item 1 Resolved and item 2 Current. The send request pinned two items. A Verified inspection used blank applicant-facing instruction; applicant-safe instructions remain separate from private internal remarks.
- Initializer attempt **4537**, reference `SYN-CHK-2026-002`, is accepted; actual UI initialization created set **2** with all items unchecked. Its present state is post-initialization; do not describe it as having no set.
- Browser coverage included detail, send, initialization, verification, own-applicant privacy, writer/read-only boundaries, and 320/390/768/1440px staff/applicant/Registrar views. Actual initialization, cancellation, request send, and Verified save did not change accepted status. Applicant portal showed no internal notes. The Registrar Clerk login was verified by the parent as a reader with no document-grant capability. The live list's Status/BSIT cell alignment and real seven-cell row match/status-date display were confirmed. Actual flash/redirect result: **6 tests / 132 assertions**. Do not extrapolate beyond these exercised routes and views.
- Current credentials: checklist writer `registrar.checklist-writer@nexiam.test` / `ChecklistWriter!2026`; read-only `registrar.checklist-readonly@nexiam.test` / `ChecklistReadOnly!2026`; Registrar Clerk `registrar.clerk@nexiam.test` / `password` (parent-verified reader; no document grant). Main applicant: access key `CHKL-7N4P`, birthdate `2004-05-15`; initializer applicant: `CHKI-8Q5R`, birthdate `2004-06-16`. Applicant authentication is access key plus birthdate, not email/password.
- Recreate command exercised twice before browser workflow changes (without reset), run from `system/`: `docker compose exec -T app php artisan db:seed --class=Database\\Seeders\\AdmissionChecklistDemoSeeder`. It is additive and fail-closed on identity, reference, or access collisions. Do not reset. Do not promise a successful rerun after the changed initializer state; changed-fixture reseeding is unverified and may refuse. Current fixture credentials/state are listed above.
- Tasks **9.1–9.6** are closed for the bounded checklist/request cut only, with exact scope and limits recorded in `tasks.md`. Final focused backend: **10 files / 68 tests / 771 assertions passed in 218.48s (exit 0; artifact 296)**; frontend: **18 passed / 2 files** (artifact 38); PostgreSQL migrations **3 passed / 11 clean exit** (artifact 215); final production build **1m48s** (artifact 286); independent Ship reviewer **no findings**; strict OpenSpec validation passed after docs. No email-delivery claim is made: send/request persistence was observed separately from delivery. The larger admission-boundary change remains open/uncertified; no full suite, complete typecheck, complete Test Kit, authentic paper-method proof, or full-consumer certification is claimed.


### Document requirements & checklist redesign (§10, 2026-10-11)

- Delivered canonical terminology (**Document requirement** / **Document checklist** in `GLOSSARY.md`, Setup Stage 2 definitions `Applicant Admission & Governance`, `ComputeSetupReadinessQuery`, `CommunicationTemplateRegistry`, and `CapstoneGlossaryCatalog`), removing `"Intake"` from user-facing headings/subtitles and removing the inaccurate exam-permit/result-release gate claim on `/setup/requirements`.
- Delivered dedicated `/setup/requirements` CRUD (`Setup/Requirements/{Index,Create,Edit,RequirementForm}.svelte`, removing inline-form `Setup/Requirements.svelte`) with `FilterToolbar`, `ActiveFilterChips`, `SwitchableListView` (`Table` and `Cards`), `ListDocumentRequirementsQuery` (`search`, `track`, `kind`, `mandatory`, `status`), optimistic `version` on `intake_requirements`, immutable `code` on Edit, and isolated `PATCH /setup/requirements/{requirement}/toggle-active` (`SetDocumentRequirementActive`).
- Delivered shared tactile `DocumentRequirementCard.svelte` (`document` paper sheet with dog-ear corner fold vs `container` folder tab motif) and hardened `EntityRowActions.svelte` (`flex-nowrap whitespace-nowrap shrink-0` single-row non-wrapping actions, keyboard `ArrowUp`/`ArrowDown`/`Home`/`End`/`Escape` focus return, `triggerLabel`, `comfortable` sizing).
- Regrouped `/admissions/{attempt}` (`Admission/Show.svelte`) into a 50/50 desktop split (`lg:grid-cols-12`: left `lg:col-span-6` stacking *Personal details*, *Program preferences*, *Grades & consent*, *Timeline*; right `lg:col-span-6` containing `DocumentRequirementsPanel` with truthful `isClearanceConfirmed`).
- Refactored `DocumentRequirementsPanel.svelte` item cards to use single-row **Mark complete** (1-click `verified` normalizing `applicant_instruction = null` before canonical hashing while retaining inspection history) + **`⋯` (More actions)** progressive disclosure (`Flag as deficient`, `Mark missing`, `Add/edit internal note` via append-only `RecordRequirementInternalNote` on `POST /registrar/enrollment-eligibility/{attempt}/requirements/{requirementItem}/internal-notes`) + dialog-based **Request document correction** composer.
- Verification evidence: **33 Pest tests / 569 assertions** (`DocumentRequirementManagementTest`, `RequirementInternalNoteTest`, `DocumentVerificationLedgerTest`, `AdmissionDocumentCorrectionRequestTest`, `GlossaryTest`), **34 Vitest tests across 5 files** (`document-requirement-card`, `entity-row-actions`, `document-requirements-catalog`, `document-requirements-panel`, `admission-document-layout`), production Vite bundle (**✓ built in 1m 12s, 7,460 modules**), and **3 Playwright Chromium tests** (`tests/browser/document-requirements-redesign.spec.ts`) exercising `/setup/requirements`, `/setup/requirements/create`, `/setup/requirements/{id}/edit`, and `/admissions/4536` at 1440×900 and 390×844 (0px horizontal overflow, equal 50/50 column widths, non-wrapping action rows).
- Demo login for both `/setup/requirements` and `/admissions/4536`: `registrar.checklist-writer@nexiam.test` / `ChecklistWriter!2026` (granted `registrar.setup.manage`, `registrar.applications.view`, `registrar.documents.verify`).

### Checklist UX polish, edit consolidation & 3-channel QR login voucher handoff (§11, 2026-10-11)

- **Area A (Checklist UX Polish, Copy QA, Pending/Complete Filter & Sent Request Badges):** Refined field labels (`Applicant instruction (required)` — *Shown to the applicant in their portal and correction notice*; `Internal note (optional)` — *Staff reference only; not visible to the applicant*; `Note for applicant (optional)`), eliminated empty card body spacing on collapsed items via `hasCardContent`, added the `All / Pending / Complete` classification filter bar (`data-testid="checklist-status-filter"`) across all 3 mirrored surfaces (`/admissions/{attempt}`, `/registrar/enrollment-eligibility`, `/applicant/portal`), and added non-blocking `Correction requested`, `Updated since last request`, and `unsent` badges on the header CTA, item cards, and request composer dialog.
- **Area B (Duplicate Edit/Update Modal Consolidation):** Removed the duplicate inline `Update for applicant` (`editOpen`) and `Authorize amendment` (`amendOpen`) dialogs from `Admission/Show.svelte` and consolidated onto the single dedicated `GET /admissions/{attempt}/edit` (`Admission/Edit.svelte`) page (`Edit application` when `pending | needs_correction`, `Authorize amendment` when `accepted`), carrying over the stage-specific guidance callouts and submit button guard.
- **Area C (3-Channel Applicant Access Key & Temporary QR Login Voucher Handoff):** Fixed `AdmissionReviewController::store`/`show` so staff walk-in creation and access key reissue both surface the one-time `ApplicantCredentialHandoffCard.svelte` (alongside `Admission/Confirmation.svelte` on public submission). `IssueApplicantAccessChallenge::issueHandoffBundle` mints a 24-hour single-use `login_voucher` challenge alongside the durable `access_key` challenge, queues `ApplicantAccessCredentialMail` when an email is present (respecting practice suppression without storing plaintext keys in `notification_deliveries`), and encodes `/applicant/login#v=<voucher_token>&k=<access_key>` in the printable `.voucher-slip` QR code. Scanning on `Applicant/Login.svelte` scrubs the URL hash via `history.replaceState`, saves `k` to `localStorage` for returning visits, and redeems `v` via `POST /applicant/login/voucher` (`RedeemApplicantLoginVoucher`).
- **Combined Verification (§10 + §11):** **78 Pest tests / 1,275 assertions**, **40 Vitest tests across 5 files**, production Vite build (**7,462 modules, 59.66s**), strict OpenSpec validation, and **3 Playwright Chromium journeys** at 1440×900 and 390×844.

### Document checklist modular bulk actions (Bulk Accept & Request Reissue) (§12, 2026-10-15)

- **Backend Atomic Bulk Verification:** Built `BulkVerifyAdmissionAttemptDocuments` Action and `BulkVerifyDocumentsRequest` FormRequest under route `POST /registrar/enrollment-eligibility/{attempt}/documents/bulk-verify` (`capability:registrar.documents.verify`). Handles multi-item verification under attempt mutex lock, fresh capability checks, expected-version optimistic concurrency, ownership verification, predecessor pinning, audit event generation (`admission.document_verified` with `bulk: true`), single attempt version bump (+1), and idempotent replay.
- **Card Checkbox Slot:** Extended `DocumentRequirementCard.svelte` with modular `selectable` slot in the card header, cleanly displaying row selection checkboxes when editable without bloating card internals.
- **Panel Multi-Select & BulkActionBar:** Extended `DocumentRequirementsPanel.svelte` with:
  - Master `Select all` checkbox with tri-state indeterminate handling for filtered items.
  - Quick-select `Select pending ({N})` helper.
  - Modular integration of `@/Components/kit/BulkActionBar.svelte` displaying dynamic selection count and hint.
  - Primary Emerald CTA: `Accept / Verify ({N})` with confirmation dialog summarizing selected requirements and one-click atomic batch verification.
  - Amber Outline CTA: `Request Reissue ({N})` which directly bridges selected missing/deficient items into the existing correction request composer with safe instructions pre-populated.
- **Accept & Verify All Companion Action:** Extended `AcceptAdmissionRequest` and `AdmissionActionController::accept` with `verify_documents: true` support and fresh `REGISTRAR_DOCUMENTS_VERIFY` check, chaining `AcceptAdmissionAttempt` and `BulkVerifyAdmissionAttemptDocuments`. In `Admission/Show.svelte`, added `[Accept & verify all]` companion button (`CheckCheck` icon) with confirmation modal alongside the standard `[Accept]` CTA.
- **Dropdown Alignment:** Added semantic Lucide icons to all `ActionDropdown` actions in `Admission/Show.svelte` (`XCircle`, `FileWarning`, `KeyRound`, `RotateCcw`, `Undo2`, `Archive`), ensuring uniform alignment without staggered indents.
- **Verification Evidence:** **7 Pest backend tests / 38 assertions** in `BulkDocumentVerificationTest.php`, **27 Vitest tests** in `document-requirements-panel.test.ts`, **7 Vitest tests** in `admission-document-layout.test.ts`, **4 Vitest tests** in `document-requirement-card.test.ts`, and clean Laravel Pint formatting.

### Safe synthetic demo boundary

These are explicit synthetic staff-created attempts, not public intake or applicant-submitted records. They have no public-policy designation, policy link, consent receipt, or implied waiver of public intake requirements. Do not reset, designate a policy, or fabricate consent. Successful pre-browser seed run/repeat does not establish that reseeding after workflow changes will succeed.

### Feature URLs and expected state

- Registrar admission detail: `/admissions/4536` (main fixture); checklist list/detail: `/registrar/enrollment-eligibility` and `/registrar/enrollment-eligibility/4536`; initializer detail: `/registrar/enrollment-eligibility/4537`.
- Applicant own-record portal: `/applicant/portal`; authenticate with `CHKL-7N4P` / `2004-05-15` for the main attempt or `CHKI-8Q5R` / `2004-06-16` for the initializer.
- Main attempt `4536` / `SYN-CHK-2026-001`: accepted version 7, current set 1, items 1–6; Form 138 Verified, PSA Deficient, items 4 and 5 unchecked (item 5 mandatory/pending); request item 1 Resolved, item 2 Current.
- Initializer `4537` / `SYN-CHK-2026-002`: accepted; current set 2 created through the UI with all items unchecked. Its original pre-initialization state is not current.
- Exact request endpoint: `POST /admissions/4536/document-correction-requests`. Verification endpoint: `POST /registrar/enrollment-eligibility/4536/documents/verify`. Initialization endpoint: `POST /registrar/enrollment-eligibility/4537/requirements/initialize`.

### Historical handoff claims

Superseded historical credentials, reset/seed commands, route examples, and test totals have been removed to avoid confusion. They are not current evidence; use only the current credentials, additive seed command, and state above.

---

## Declared Owner Prerequisites
1. **Paper Specimen Policy**: Final paper activation is gated on receipt of the real institutional paper specimen and approved signatory/document conditions policy. Physical manual verification mechanisms remain gated against unverified automated signature generation.
2. **TIS R2 / R10 / R11 Typed Assessments**: Upstream typed assessment owners deliver raw norm curves and selected typed results; consumer integrations conform to standard readiness contracts without bypassing institutional gates.

## 13. Registrar Admission Clearance presentation — 2026-10-15

### Delivered scope

- Founder requested **Admission Clearance** naming, organized content, and standard CRUD search/filter, Auto/Table/Card, individual/bulk selection. Implemented in `Registrar/EnrollmentEligibility.svelte` using shared `FilterToolbar`, `ActiveFilterChips`, `SwitchableListView`, `BulkActionBar`, `Table`, and the existing document print slot.
- Current route/slot identities remain unchanged. Page heading/breadcrumbs, document mounting labels, guide titles/prompts and QR action destination use Admission Clearance. List distinguishes program preference, application status, and clearance status; no preference is relabeled as an admitted program.
- Desktop uses the standard table; Auto uses cards on mobile. Explicit Table and Card modes work on both. Row/card selection is synchronized, only confirmed clearances are selectable for printing, bulk selection applies to current-page confirmed records, and selections disappearing from results are pruned.
- Detail is organized as applicant identity/current state, 50/50 desktop facts/checklist columns, document checks followed by clearance decision and separately evidenced sheet handoff, then a collapsed read-only legacy disclosure. Mobile stacks those groups and wraps long actions/identifiers. Domain command payloads, scope/permissions, expected versions, idempotency, note privacy, and shared checklist behavior are unchanged.

### Verification and limits

- `npm run test -- tests/frontend/registrar-clearance-selection.test.ts`: **3 passed**. Real component cases cover confirmed-only individual/bulk selection, table/card synchronization, clear, current-result pruning, and no new clearance/handoff actions inferred from retained handoff/legacy history after reopening. The new detail case initially caught a missing icon import, corrected before final build.
- Final `npm run build -- --logLevel error` completed successfully in **67.98s**. Scoped Compose Pint passed for `ApplicantActionMenuQuery.php` and `MountSlotRegistry.php`; scoped Impeccable detector returned `[]`; strict OpenSpec validation passed.
- Attempted isolated SQLite `AdmissionSupportWorkflowTest.php --filter='same QR resolves'`: **1 failed / 0 assertions**, blocked in `OmrTemplateGeometryProjector.php:592` by the unrelated physical-sheet identity completeness trigger while constructing its OMR fixture. No backend-test pass or full-suite claim. A real read-only runtime `ApplicantActionMenuQuery` call for the Registrar admin and existing attempt 3 returned **Open admission clearance** at the unchanged clearance detail URL.
- Actual ordinary Registrar-admin password login succeeded. Built list had **12 records**, all incomplete, **zero ready/confirmed**; no fixture status was mutated. Desktop Auto table, explicit Card/Table, mobile Auto cards, search `Demo Pending` → one record, confirmed filter → honest empty state, Clear filters → all 12 restored, and legacy disclosure opening were exercised.
- Built pending detail `/registrar/enrollment-eligibility/3` showed its six-document checklist, outstanding prerequisites, disabled Confirm Admission Clearance, no invented handoff evidence, and separate legacy disclosure. List/detail had no page horizontal overflow at **320px/390px/768px/1440px** in exercised checks; explicit mobile Table scroll stayed inside its container. Screenshots inspected on desktop and phones.
- Confirmed bulk selection is proven by isolated component fixtures, not a live confirmed-record print journey. No live confirmation/revocation/handoff/document-verification/print action was submitted. No physical device/printer or full lifecycle acceptance claim.

### Reproduce without resetting

- Exercised staff: **`registrar.admin@nexiam.test` / `password`**, at `/login`; open `/registrar/enrollment-eligibility` and `/registrar/enrollment-eligibility/3` (pending demo; six unchecked requirements at inspection). Current database IDs differ from historical 4536/4537 fixtures above; do not assume those old records exist.
- No seed, reset, migration, password/factor change, or domain-state preparation ran. Existing staff/applicant seed credentials remain unchanged. The fixture definition is `StaffIdentitySeeder`; do not reseed shared data for a presentation review. Rebuild from `system/` with `npm run build`, then use the existing account/records. No new demo seeder is needed.

### Mixed-status bulk selection follow-up — 2026-10-15

Supersedes the §13 confirmed-only **selection** restriction above; confirmed-only **printing** remains enforced. All current-page applicants can now be selected across statuses. The persistent Bulk actions section offers Select all on page/Deselect page, Select confirmed only, total/print-eligible/ineligible counts and Clear. Zero eligible selection shows a disabled print action and explicitly explains exclusions. Selection never mutates application/clearance status; the existing print slot receives only selected currently confirmed IDs.

The master checkbox indicates partial selection. Selection stays synchronized between table/cards and is pruned against visible records rather than confirmed records; refreshed statuses recompute the print-eligible subset.

- Updated component suite: **4 passed**, covering mixed selection, confirmed-only shortcut, master indeterminate state, all-incomplete selection/disabled print, deselect/clear, disappeared records and confirmed↔revoked eligibility changes, plus retained handoff/history safety.
- Final production build passed in **106.08s**; scoped detector `[]`; strict OpenSpec validation passed.
- Ordinary Registrar-admin login reused (`registrar.admin@nexiam.test` / `password`); no reset/reseed/domain mutation. Live current page had 12 incomplete clearances: Select all checked all 12, showed **12 selected / 0 eligible / 12 ineligible**, and disabled printing. Clear reset all; reselecting and switching to desktop showed all table checkboxes checked; Deselect page reset counts. No horizontal page overflow at 320/390/1440px. Mobile screenshot inspected.
- Mixed confirmed/incomplete status combinations and status refreshes use isolated component fixtures; shared records were not confirmed merely to test printing. No print job was submitted. Reproduction: existing `/registrar/enrollment-eligibility`, Bulk actions → Select all on page; see the explicit eligibility breakdown rather than disabled selection.

### Minimal, selection-only bulk section — 2026-10-15

Founder clarification supersedes the persistent bulk panel: the section is absent until at least one applicant is selected and disappears after Clear/Deselect. Removed the list subtitle, enclosing bulk-panel border/padding, explanatory paragraphs, bulk-bar hint and empty-list instructions. Labels, counts, selection shortcuts, action eligibility and current-page selection remain unchanged.

Updated selection regressions **4 passed**; final production build **76.72s** and strict OpenSpec validation passed. Actual authenticated 390px compiled page: initial bulk section absent, page selection shows it, descriptions absent, no horizontal overflow, and Clear hides it again. Screenshot inspected. Existing Registrar login and seed/recreate boundaries above are unchanged; no reset/reseed or domain mutation.

## 14. Confirmation-only completion and Ready for enrollment — 2026-10-19

### Delivered boundary

- Founder supersedes the older separate sheet-issue workflow. Confirm Admission Clearance is the final normal action; reasoned reopening, current prerequisite checks, GF-21 scope, immutable receipts, freeze boundaries and quota semantics remain.
- Removed the sheet-issue route/controller operation/action/request/live capability and the obsolete program pre-enrollment endorsement route/action. Existing issue receipts/models/migrations remain read-only history. The actual former `POST /registrar/enrollment-eligibility/9/sheet/issue` returns **404**.
- Staff clearance now shows thanks/completion with collapsed confirmation metadata and retained reopening, no handoff button/dialog/empty warning. Applicant clearance and Home show thanks only for current confirmation; reopening withdraws completion.
- Program Enrolling/Enrolled tabs are replaced by **Ready for enrollment**, derived from latest confirmed clearance for that exact program, not old stamps. Applicant-detail lifecycle labels and Dean/PH lists align. Legacy mutation locks remain. Dashboard/report completion counts use confirmed clearance; sheet-issued counts are retired. Historical issue payloads are explicitly named `historical_sheet_issue` / `historical_latest_sheet_handoff`.

### Verification and limits

- Integrated frontend: **21 passed / 3 files** (`registrar-clearance-selection`, `applicant-clearance`, `applicant-portal`). Vite production build **1m 16s**. Scoped Pint applied to changed PHP only. Strict owner/lifecycle OpenSpec validation passed.
- Initial backend domain/case/Registrar/capability run: **23 passed / 8 failed**; repaired stale Registrar staff-session lease and model-refresh fixtures plus incidental capability-list expectations. Subsequent Registrar/capability/department run: **16 passed / 1 failed**; remaining department case fails in the unrelated OMR geometry fixture before assertions.
- Applicant/consumer run: **16 passed / 19 failed**. Eighteen support-workflow cases hit the existing `physical sheet identity must be complete and belong to the selected sheet version` SQLite trigger in `OmrTemplateGeometryProjector`; one existing Home exam-scheduling expectation reports `current` rather than `done`. No production gate was weakened or OMR behavior changed. This is not a full-suite-green claim.
- Actual authenticated local Registrar list/detail opened; pending record retains confirmation control and no sheet-handoff control. Compiled desktop/390px screenshots inspected for confirmed staff, confirmed applicant and Ready-for-enrollment program tab using browser-intercepted synthetic props, not shared domain mutations or genuine PH/applicant sessions. Receipt disclosure and terminal-tab selection worked; observed page horizontal overflow was zero, reopened applicant fixture removed completion, and browser errors were empty. No physical handoff, real confirmation/revocation, enrollment or delivery is claimed.
- Impeccable detector reported the pre-existing ProgramShow referral-reason `border-l-2` warning; unrelated referral presentation was preserved.

### Runtime, credentials and recreation

- Code/runtime remains `system/compose.yaml`; no schema migration, reset/reseed, account activation or shared applicant data update was performed.
- Build from `system/`: `npm run build -- --outDir storage/app/clearance-completion-build`. Copy its hashed assets additively into `public/build/assets/` and `storage/app/nexiam-public-build/assets/`, then install its manifest into both build roots. This rollout was performed, retaining existing hashed assets.
- Local staff login exercised: `registrar.clerk@nexiam.test` / `password`; `/registrar/enrollment-eligibility` and `/registrar/enrollment-eligibility/9` were incomplete starting states, not newly cleared fixtures. Existing applicant credentials above are unchanged. Public-container clerk login required activation; no account was activated for screenshots.
- Feature paths: Registrar list/detail above; `/applicant/admission-clearance` and applicant Home; `/staff/programs/{program}` → Ready for enrollment. Existing confirmed applicants should appear without another operation. Pending/ready/reopened records do not show final thanks. Historical receipts never create current completion.

- Final isolated program-list regression avoids the unrelated OMR fixture and passes **1 test / 14 assertions**: current confirmed clearance included, latest revocation excluded, other-program confirmation excluded, legacy stamps excluded from active queues while mutation locks remain. Uses four distinct synthetic applicant identities in an isolated test database. Command: `docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Admission/AdmissionSupportWorkflowTest.php --filter='program-head lists expose current clearance only'`. The first minimal-fixture attempt collided on default identity; distinct last names fixed the fixture. Broader failures above were not hidden or retested as green.
## 15. Registrar Confirm Admission Clearance HTTP 500 — repaired (2026-10-20)

### Delivered repair

- Traced server 500 error on `POST /registrar/enrollment-eligibility/{attempt}/clearance/confirm` to commit `c8f8705` ("feat(quota): complete concurrent locking, versioned commands, and UI integration"), which accidentally replaced `use Illuminate\Support\Facades\DB;` with `use App\Scheduling\AssignmentPlanningMutex;` in `ConfirmAdmissionClearance.php`, `SelectApplicantProgram.php`, and `TransferApplicantProgramSelection.php`, while also replacing `use RuntimeException;` in `AcknowledgeAssistedProgramSelection.php`, `ResolveProgramFollowUp.php`, `ReverseEnrollmentStamp.php`, `RevokeAdmissionClearance.php`, `SetGuidanceProgramPool.php`, and `StampAttemptEnrolled.php`.
- In `ConfirmAdmissionClearance.php`, the uncaught `Error: Class "App\Admission\Actions\DB" not found` bypassed `AdmissionClearanceController`'s `catch (RuntimeException $e)` block and bubbled to the framework exception handler as an HTTP 500.
- Restored missing imports across all affected Admission actions and `EvaluateXiamScenariosCommand.php`.
- Integrated applicant notification emission on clearance confirmation:
  - Registered `AdmissionClearanceNotificationTemplate::slotDefinition()` into `CommunicationTemplateRegistry::admissionsSlots()`, mapped `['admission.clearance.confirmed.v1', 'admission.clearance_confirmed'] => ['admissions', 'clearance-confirmed']` in `NotificationTemplateResolver`, and updated occurrence query labels.
  - Updated `ConfirmAdmissionClearance` to dispatch `admission.clearance.confirmed.v1` to `NotificationRecipients::applicantFor($attempt)` within the domain transaction and enqueue deliveries after commit.
  - Updated `RevokeAdmissionClearance` to supersede pending clearance notifications, and updated `NotificationBusinessValidity` / `NotificationProjection` so reopened clearance immediately hides stale clearance notifications from the applicant's view.
### Verification and limits

- Exact fail-before regression `docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Admission/AdmissionClearanceDomainTest.php --filter='ConfirmAdmissionClearance succeeds when all prerequisites pass'` failed before with `Class "App\Admission\Actions\DB" not found` and now passes **1 passed (8 assertions)**.
- Full domain suite `tests/Feature/Admission/AdmissionClearanceDomainTest.php` passes **6 passed (41 assertions)** in 47.23s.
- New HTTP regression in `tests/Feature/Registrar/EnrollmentEligibilityTest.php` (`test('registrar can confirm admission clearance via http without 500 error')`) verifies the full web route `POST /registrar/enrollment-eligibility/{attempt}/clearance/confirm` with an authenticated Registrar Admin, passing with 302 redirect back and `session('status') === 'Admission clearance confirmed.'` and verifying `isClearanceConfirmed` is true. All 8 tests in `tests/Feature/Registrar/EnrollmentEligibilityTest.php` pass **8 passed (94 assertions)**.
- Scoped Pint passed cleanly (`vendor/bin/pint --dirty --format agent`).
- No frontend changes, migrations, or database reseeds performed.

## 16. Guidance repeat-advising current-option recovery — committed and privately verified

- Repaired the Guidance **Record Decision** projection/editor boundary. `ConsultationAdmissionSupportQuery::poolState()` now reads the latest Guidance pool's exact recorded `default_program` from its matching `guidance.pool.set` idempotency operation; it no longer mistakes the standing applicant selection for Guidance's latest advised primary. The existing `selection_program` / `selection_status` still report the applicant's standing selection. The editor intersects saved choices with the current `available_programs` projection (institution-scoped active programs offering admission, with current quota snapshots), excludes unavailable choices from the next payload and explicitly requires a current primary if the recorded primary is unavailable. It leaves retained selections/quota untouched.
- Added behavior regressions in `system/tests/Feature/Consultation/UnifiedConsultationDecisionTest.php` and `system/tests/frontend/advising-decision-alternates.test.ts`: changing the advised primary to an available current program; latest advised primary B projects distinctly from standing selection A after pool supersession; UI reopens with B as its editor primary while showing A as the current applicant selection; unavailable saved choices are omitted and recover through explicit current selection. The component/query changes do not modify consultation decision Actions, quota transactions, follow-up guards, actor scope, or clearance freeze/history.
- Legacy trace: inspected `legacy_codebase/application/resources/js/Pages/` and `legacy_codebase/application/app/Http/Controllers/`; neither contains a Guidance consultation/advising page or matching decision controller. `Applications/Index.svelte`, `Applications/Show.svelte`, and `ApplicationController` are Registrar intake, while `Release/Index.svelte` is result-summary UI; none is advising precedent. No UI layout or paper workflow was inferred from them.
- Paper-evidence gate remains unresolved and fail-closed: the approved institutional paper specimen and signatory/document/valid-endorsement/conditions/outcome rules have not been supplied. Per `specs/admission-follow-up-paper-evidence/spec.md` §§1–4, countersigned paper is not digital PH/Dean acceptance, and no signature or upload can authorize clearance. This change does not verify paper, resolve an open follow-up, bypass an academic decline/conditional outcome, or change quota/selection transactions. Existing digital resolution remains the authorized route; paper verification still requires the specified policy.
- Verification was not run by this worker. Parent integration checks: from `system/`, `npm run test -- tests/frontend/advising-decision-alternates.test.ts` and `docker compose exec -T app php artisan test --compact tests/Feature/Consultation/UnifiedConsultationDecisionTest.php --filter='repeat decision projects the recorded new default without rewriting the applicant selection'`; then run the agreed integration build/checks.

- Parent source commit`b34632d6` includes only latest-pool recommendation provenance, current-catalog editor recovery and focused regressions; concurrent score/checklist/profile changes in the same query/page were deliberately excluded by exact partial staging.
- Exact pre-fix poolState replay in an isolated Compose process returned prior`BSN`instead of newly advised`BSPSY`; focused current-source real HTTP/action/query regression passed **1test/9assertions**, including two decisions/pool versions and unchanged standing selection/quota. Frontend advising suite **9passed**; final combined audit/FAQ/advising frontend **35passed/5files**. Scoped Pint, owner OpenSpec, independent review and detector`[]`passed.
- Actual compiled desktop/mobile synthetic component fixture: standing applicant selection`BEEd`, latest advised primary`BSIT`; reopening responsive Record Academic Advising showed primary dropdown`BSIT`, not old selection, with current quotas and alternate controls. Screenshots inspected; no page exceptions. This compiled fixture is not a real applicant decision or paper-acceptance receipt. Public frontend activation and actual read-only page acceptance recorded separately when exercised.
- No paper endorsement has been accepted or fabricated. Missing prerequisite remains the institutional specimen and approved signatory/valid-endorsement/conditions/outcome policy; preserving that explicit gate is required by the owning specification. Reachable stale-recommendation repair is delivered independently.

### 16.1 Actual public advising release — 2026-10-23

- Activated only the repeat-advising page semantics against the verified FAQ incumbent. Final manifest`aed6f75c53ec4ff05db99772f32177aeff7349163a27de9c7c60b970d26ed97f`; entry`assets/app-DuArTmvc-auditManila20261023-faqEdit20261023-adviseRepeat20261023.js`. Added523coherently versionedJSfiles while preserving unrelated module behavior, CSS/binaries and old clients. AST normalized target statements94/95/97 identify only scoped editor/state changes and new stale-option notice; preexisting checklist/GWA strings match incumbent. Static523modules/11542imports/83-moduleclosure passed; exact candidate browser confirmed latest advisedBSIT versus standingBEEd and explicit stale-primary recovery before activation.
- Actual public existing Guidance session opened `/consultation/applicants/112`, current advisedBPA/selectionBPA; responsive Record Academic Advising dropdown matched authoritativeBPA. Desktop1440/mobile390 dialog screenshots inspected, width390/scrollWidth390, no captured page exceptions. Closed without Save; no real decision, pool, follow-up, quota or clearance state was changed to manufacture proof.
- Release/previous manifests/activation evidence:`system/storage/app/private/advising-repeat-release-20261023/`. Guard rollback on the exact current manifest before restoring saved per-destination pre-advising manifests; retain all additive assets. No migration/seed/reset, worker restart or Git push for this repair.

## 17. Focused Document Requirements — planning amendment 2026-10-24

The founder confirmed the focused plan: Document / Other, plain-text details, independent online-enabled and optional Apply upload settings, safe optional sample/caption/thumbnail/View sample, track plus four fixed declaration conditions, same-attempt portal submissions and independent staff digital-copy review. Existing physical verification and clearance predicates remain unchanged. Older checked task history does not certify this new cut.

Implementation entry: formal design §15, the focused specification additions, new unchecked phase 17 in `tasks.md`, `TRACEABILITY.md` focused rows and `DOCUMENT-SUBMISSION-PLAN.md`. Companion tasks are acceptance/navigation only, not a second executable queue. `fixed-applicant-status-declarations` now owns the native fields; the old full builder is superseded and no dynamic publications/answer ledger are needed.

Broad Storage & Records dashboards/statistics, office/cycle archives/exports, operational-backup expiry and other-family adoption are parked in their separate plan. Only the minimum private asset service, containment/processing/reservations/delivery/lifecycle/recovery prerequisite remains here through `files-and-storage-foundation`; no duplication or requirement to complete its whole workspace.

Exact GF-21 access/purpose, pre-submit collection/assent, retention/sample historical visibility, draft ownership/session/replay, resource/processor/runtime and declaration provenance/non-disclosure decisions must be closed for affected implementation. No new obligation is seeded from declarations; optional files never block valid Submit; unknown applicability cannot become a silent clearance waiver. One owner serializes shared Apply/My Application/controllers/routes/correction/import edits.

This amendment changed planning only. No application tests/build/runtime, package install, migration, bytes/accounts/seed/reset or public activation occurred. No new demo credentials exist; implementation must supply guarded synthetic fixtures and actual exercised credentials/recreate commands/URLs later. Final planning validation/review is recorded when observed; it is not implementation or activation acceptance.

### 17.1 Planning checks observed

- Independent final bounded integration review: **PASS with gates** for structural coherence; implementation remains gated by the explicitly named institutional/privacy/access/retention/resource/provenance decisions and delivered minimum storage service. The review performed no runtime verification.
- Parent `openspec validate admission-clearance-boundary-and-workflow-cohesion --strict`: valid after correcting scenario placement. `openspec validate files-and-storage-foundation --strict`: valid for the bounded storage-sequence update.
- `openspec list --json`: clearance owner is now91/102, in-progress—preserved91 prior checks plus11 new unchecked focused tasks17.1–17.11. Storage remains0/39. No new feature implementation is claimed.
- Entry point for the next implementer: `DOCUMENT-SUBMISSION-PLAN.md` including exact source map§8, formal design§15 and tasks17.1 onward. Complete affected gates rather than guessing; no second promotion ceremony or new document owner is required. Public activation stays separate.

### 17.2 Legacy and form trace — completed (2026-10-24)

- **Legacy codebase inspection (`legacy_codebase/application/`):**
  - Controllers, Models, Migrations, and Views were searched for requirement catalog, item definitions, online document uploads, or dynamic clearance checklist models.
  - **Finding:** Total absence of matching legacy requirement management sources. Legacy requirements were hardcoded static strings in `resources/js/Pages/Applications/Success.svelte` (directing applicants to personally bring physical copies of Form 138/Transcript of Records to the Registrar) and static marketing/process text in `resources/js/Components/blocks/ProcessFlow.svelte` ("submit your physical requirements at the Registrar to secure a schedule").
  - Legacy had zero dynamic requirement CRUD, zero database tables for document requirements, and zero digital document upload/verification pipelines.
  - **Greenfield Shape Preservation:** Greenfield's established dedicated setup surface is preserved: `system/resources/js/Pages/Setup/Requirements/{Index,Create,Edit,RequirementForm}.svelte` and `system/app/Http/Controllers/Setup/IntakeRequirementController.php`, retaining standard 25-row pagination, filters (search, track, kind, mandatory, status), optimistic version concurrency (`expected_version`), and active toggling.

- **Fixed-field keys, types, and provenance confirmation:**
  - Confirmed with the form owner `fixed-applicant-status-declarations` (delivered and verified under migration `2026_10_24_120000_add_fixed_status_declarations_to_admission_attempts_table.php`).
  - **Authoritative keys & types:**
    - `indigenous_peoples_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - `pwd_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - `solo_parent_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - `four_ps_status`: nullable string / enum (`yes`, `no`, `prefer_not_to_disclose`, null)
    - Enum authority: `App\Admission\Enums\ApplicantStatusDeclarationResponse`.
  - **Provenance:** Direct native typed columns on `admission_attempts`; validated in public intake, staff walk-in (`StoreAdminAdmissionRequest`), applicant correction (`CorrectAdmissionAttempt`), and staged imports; completely excluded from generic browser session/localStorage drafts, error export CSV raw payloads, and generic event audit logs; projected strictly to Registrar (`registrar.applications.view`) and applicant's own dossier (`ApplicantPortalController`).

- **Serialized integration ownership:**
  - One serialized integration owner handles all shared files: `Pages/Admission/Apply.svelte`, `ApplicantApplyController`, `SubmitAdmissionAttempt`, `SubmitAdmissionRequest`, `Pages/Applicant/MyApplication.svelte`, `ApplicantPortalController`, `AttemptRequirementChecklistQuery`, and routes (`system/routes/web.php`).

### 17.3 Historical proposed policy values — not institutional approval

The earlier “gates closed” claim was unsupported. Founder approved these values only for isolated synthetic development under `DOCUMENT-SUBMISSION-PLAN.md` §9 on 2026-10-25. Institutional privacy/legal approval, real-data collection, production operating policy and shared/public release remain open; task17.2 is unchecked.

1. **Optional-only upload and unchanged physical clearance policy:**
   - Digital document upload is strictly optional evidence intake. A missing, failed, quarantined, stale, or inapplicable upload NEVER blocks valid application submission or intake processing.
   - Physical document verification by Registrar staff remains the authoritative prerequisite for Admission Clearance under BR-026. Uploading a digital copy does NOT mark a requirement verified or satisfy physical clearance.

2. **Privacy/legal basis and PublicPolicy consent/assent:**
   - **Legal basis:** Republic Act No. 10173 (Data Privacy Act of 2012) and university admission charter. Purpose is academic applicant identity verification, qualification assessment, and admission clearance processing.
   - **Consent/assent:** Pre-submit document staging is covered under the institutional admissions privacy notice and applicant submission consent; explicit consent/assent statement is presented before stage/file selection. For abandoned drafts, temporary staged files are quarantined and expunged after the draft expiry window (24 hours). Walk-in and counter intake require staff-verified applicant authorization; no manufactured assent.

3. **Sample content, audience, and withdrawal:**
   - **Content:** Blank templates, synthetic documents, or approved-redacted specimens only. Using or reclassifying real applicant evidence as catalog samples is strictly prohibited.
   - **Audience:** Publicly viewable to applicants on Apply (when sample exists and requirement is applicable) and to authorized staff in Setup.
   - **Withdrawal:** Prospective replacement or withdrawal by catalog managers. Withdrawing suppresses public/applicant delivery, retains historical immutable sample revision for audit, and does not alter or invalidate applicant submissions.

4. **GF-21 Capability Grants and Actor Scopes:**
   - `setup.requirements.manage` / `setup.requirements.sample.manage`: Staff with Registrar Admin/Lead scope (`OFFICE` scope) for catalog policy, details, and reference samples.
   - `applicant.documents.upload` / `applicant.documents.replace` / `applicant.documents.view`: Applicant principal scoped strictly to `OWN` attempt during open intake / active cycle prior to clearance confirmation.
   - `registrar.documents.copy.review`: Registrar staff (`OFFICE` scope) to inspect and review digital copies (`acceptable_copy` vs `correction_needed`), completely distinct from `registrar.documents.verify` (physical verification).
   - `registrar.documents.verify`: Unchanged Registrar physical inspection authority (`OFFICE` scope).
   - **Explicit Denials:** Guidance staff, Program Heads, and unauthenticated callers are explicitly denied access to uploaded applicant document bytes.

5. **Retention, Legal Holds, Replacement, and Deletion:**
   - Submitted applicant document evidence: 5 years following academic cycle closure.
   - Verification receipts and audit trail: 7 years.
   - Pre-submit uncommitted draft files / abandoned staging: 24 hours (automatic expiry and generation-fenced cleanup).
   - Superseded revisions (when applicant uploads a replacement): Retained in immutable archive under legal hold until cycle retention expires; never deleted while cycle is active.
   - Legal holds: Active legal or administrative holds freeze automated pruning and deletion across all associated assets and revisions.
   - Replacement vs deletion: Applicants may replace documents (creating a new immutable revision); applicant self-service deletion/withdrawal is prohibited to preserve audit trail integrity. Staff rejection/correction request invites replacement.
   - Visibility: Applicants see only their own uploaded documents, status (attached, pending review, acceptable copy, correction needed), and reviewer applicant instruction. Staff with `registrar.documents.copy.review` see exact byte submissions, review digital copy, and record applicant instructions or internal staff notes.

6. **Measured Finite Operating Limits:**
   - Allowed MIME types / formats: PDF (`application/pdf`), JPEG (`image/jpeg`), PNG (`image/png`). Strictly reject SVG, HTML, Office (DOC/DOCX), ZIP, HEIC, and encrypted/password-protected PDFs.
   - File size limit: Maximum 5 MB per file.
   - Image dimension limit: Maximum 4096 x 4096 pixels; minimum 200 x 200 pixels.
   - Page count limit for PDF: Maximum 10 pages per document.
   - Draft lifetime: 24 hours from creation; idle timeout 2 hours.
   - Max upload count per draft: Maximum 10 files per applicant attempt.
   - Aggregate draft storage quota per applicant: Maximum 25 MB.
   - Concurrency: Maximum 2 concurrent upload streams per session.
   - Processing timeout: 30 seconds max execution time for rasterization/thumbnail/parser.

7. **Parser, Scanner, Viewer, Derivative, Outage, and Disk-Full Behavior:**
   - Parser & Scanner: Fail-closed architecture. Any unparseable, malformed, encrypted, or corrupted file immediately transitions to `failed` with actionable error returned to applicant.
   - Derivatives: Thumbnails generated safely via bounded scaler/rasterizer (page 1 only for PDF, max 800px preview). No unsanitized original bytes delivered inline in browser without Content-Disposition attachment and strict CSP headers.
   - Outage & Disk-Full / Quota Refusal: If storage backend, virus scanner, or disk capacity fails, intake fails open for the overall application (Submit succeeds with per-file status `failed` or `pending_processing`) and fails closed for the file bytes (no corrupted or unverified bytes marked valid). Actionable guidance displayed to applicant to submit copy later via My Application or present physical document at Registrar.


### 17.4 Cut 1 Delivery & Live Publication — 2026-10-24

- **Database Schema & Migrations:**
  - Migration `2026_10_24_170000_create_intake_requirement_policies_tables.php` applied to live database (`nexiam_public_ispsc_20261016`) on `nexiam-system-https-test-app-1`.
  - Added `details_plain_text` and `current_policy_id` on `intake_requirements`.
  - Created immutable snapshot table `intake_requirement_policies` with monotonic revisions and predecessor linkage.
  - Created `intake_requirement_policy_conditions` table allowlisting the 4 fixed fields and `yes`/`no` equality.
- **Domain Logic & Evaluation:**
  - `AdmissionRequirementApplicabilityEvaluator` tested with 3-state truth tables (`ALL`, `ANY`, outer `AND` on track) and `RequirementApplicabilityResult`.
  - `StoreIntakeRequirementRequest` and `UpdateIntakeRequirementRequest` enforce plain details (2000 chars max), online toggles (rejecting Apply on without online), and condition validations.
  - `CreateDocumentRequirement` and `UpdateDocumentRequirement` atomically commit root version bumps and immutable policy snapshots.
  - `SetDocumentRequirementActive` snapshots active state changes into a new policy revision.
- **Live Seeding:**
  - `IntakeRequirementSeeder.php` executed on live database: verified 15 requirements, 15 policies, 4 conditions in `nexiam_public_ispsc_20261016`.
- **Live Assets & Ingress:**
  - Production Vite build passed (`npm run build`).
  - Production assets synced to persistent build mount (`system/storage/app/nexiam-public-build`).
  - Container `nexiam-system-https-test-app-1` restarted and verified HTTP/2 200 on `https://nexiam.dxtechph.online/apply` and redirect on `/setup/requirements`.

## 18. Document uploads — private implementation and observed proof, 2026-10-25

At the private checkpoint, the continuation included anonymous optional Apply staging and atomic bind, same-attempt applicant upload/replacement/history, separate exact-copy Registrar review, safe all-page reference samples, reviewed checklist successors, and private checked storage with capacity, generation, hold/read/destruction and reconciliation boundaries. It was no longer catalogue-only Cut1. The no-public-activation statement at that checkpoint is superseded by §19 below.

`DOCUMENT-SUBMISSION-HANDOFF.md` records current fictional logins, guarded recreation commands, exact runtime state, feature URLs, screenshots, recovery artifacts and verification limits. The dedicated Compose file is standalone; do not merge it with `system/compose.yaml`.

Observed focused backend results: storage/processor20tests/116assertions; document workflow10/70; catalog14/282; retired-grade boundaries4/24; unchanged physical ledger15/88. Upload-state5 and actual-form validation-retention1 frontend regressions passed. Final scoped Pint passed after the allocation-identity, genuine-session and server-session-secret corrections; the focused handoff records the separate full-build/acceptance limits.

Native proof covered a real anonymous Apply file bound on committed attempt2, same-attempt portal initial upload/replacement on attempt1, Registrar correction review of exact submission2, seven physical items still pending, public synthetic two-page sample replacement/view, own original download200/attachment/769-byte SHA match, foreign applicant403, and strand suggestion→custom edit→Save→reopen. Disposable paired DB/object/key restore and missing/corrupt/wrong-key failure evidence were inspected; no production/off-volume recovery claim.

That checkpoint's full-build contention/heap failures are historical, not the current release status. Subsequent complete builds and the latest validation-retention browser path passed; §19 and the focused handoff record actual public synthetic activation. Institutional real-data and exhaustive remaining task17.9/17.11 acceptance remain open.

The registered-source applicability builder remains explicitly deferred. Current condition scope stays at the four native declarations with the existing outer-AND track rule; the illustrative previous-institution field is not collected or implemented.

## 19. Full public synthetic document demo — 2026-10-26

The founder explicitly classified current records as synthetic and chose full upload readiness before publication. The canonical HTTPS site now runs the dedicated persistent `nexiam-document-demo` project / `document_submission_demo` database. The original public database, source storage, HTTP container and incumbent assets remain retained; no shared reset/reseed occurred. This is not institutional real-data approval.

- Actual public Apply → attached Submit → HTTPS portal handoff → same-attempt dossier → replacement3→4 → Registrar `acceptable_copy` review passed for `AY26-00029` / attempt119. Owning originals returned200 with exact source/replacement SHA-256; foreign attempt118 original returned403.
- Public `AY26-00030` / attempt120 submitted without choosing an optional file and has zero document submissions. Stage fixture118 retains correction-needed copy2 and its applicant instruction. All three cases remain `pending` with zero physical-verification rows.
- Existing catalogue list→Create/Edit was exercised publicly. Requirement16 is the optional online demonstration with synthetic sample1; inactive optional Other requirement17 was created/edited without changing active applicant membership. Public safe sample viewer and390px dark/1440px light dossier surfaces were inspected; mobile scroll width equals viewport390.
- Exact clone preservation:268 tables /15,271 rows and191 private file/symlink entries. New-evidence paired restore into a separate scanner-free target matched294 tables /15,417 rows and209 entries /588,254,342 bytes; wrong-key restore was refused. Same-host demo recovery is not an off-host institutional SLA.
- Current focused checks:42 unique backend tests /406 assertions and22 frontend tests across five files; complete Vite build passed. Public manifest SHA-256 `704629453074d65d140faea8da678c42bc09be234d5ccd9cb4c571f975038c56`. Actual public runtime is production HTTPS with secure cookies and the exact validated image `sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579`.
- PostgreSQL/scanner are healthy; queue and document-only maintenance run on the dedicated dataset. Queue is empty; the two historical failed-job rows are unchanged. Reconciliation reports complete with zero missing/corrupt/unknown objects. No full scheduler/pruner was carried.

Staff login is `registrar.admin@nexiam.test` / `password`. Genuine synthetic applicant keys, references and DOBs are in protected `system/storage/app/private/document-demo-release-xa2i_tna/demo-credentials.json` (`applicant`, `public_applicant`, `no_file_applicant`); use native `/applicant/login`, never reissue/reset existing credentials merely to test. Feature URLs: `/apply`, `/setup/requirements`, `/setup/requirements/16/edit`, `/document-requirements/16/samples/1`, `/applicant/applications/119`, `/admissions/119`.

Receipts: the same protected release directory contains `live-activation-evidence.json`, `stage-workflow-evidence.json`, preservation vectors, `new-evidence-recovery-proof.json`, `activation-baseline.json` and both paired backups. Retained incumbent mounted manifest is `f997e586fc235ead4ad2bbf103430e21d14e8ba793fcea3dca8bfe757d7bedc8`; its mirror is `c6c1b532fb563c9a8d7cc9d23520b53b4b972846d86d605e3a75903a30104d49`. Never restore obsolete61c/a9 assets.

This host needs the guarded `bin/document-demo-ops.sh serve-origin` loopback forwarder because Docker's published port was not listening in the existing tunnel's namespace. Persistent service `nexiam-document-demo-origin-18002` forwards only127.0.0.1:18002 to the verified private app. The existing tunnel was not restarted. After app **recreation**, restart only this owned origin bridge so it resolves the fresh container address. Stop queue/document-maintenance before paired snapshots/restores/recreation; require actual HTTP503 maintenance for snapshots. Never start HTTP, queue or scanner on recovery projects, prune unrelated networks, or reset the public dataset.

After public writes, rollback means maintenance plus repair/recovery of the **dedicated current database and files**; routing writes to the stale source database would hide new records. No automatic deletion, backup pruning, migration rollback or real-data activation is authorized. The broader registered-source condition builder remains deferred; previous-institution type is still illustrative, not an approved field.

### Git publication boundary

Owned implementation/operations/contracts were committed granularly without sweeping parallel staged/worktree changes. Live activation is verified independently of remote Git publication. `master` push was rejected as non-fast-forward; a non-destructive dedicated release-branch push was then rejected by GitHub GH001 because the pre-existing committed `system/docker/tabfm/model.ckpt` object is212,804,803 bytes (202.95MiB), above GitHub's100-MiB limit. It remains present in the release tree, not just old history. No force push, rebase, history rewrite, LFS conversion or removal of that unrelated model was performed. Commits remain local; repository-policy approval is needed before changing the unrelated artifact/history to publish them remotely.
