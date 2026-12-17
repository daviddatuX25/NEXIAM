# Unified Architectural Plan: Deep Search, Card Parity, Program Hub & Policy Cohesion

**Status**: APPROVED ARCHITECTURAL SPECIFICATION & REVIEWER-CONSOLIDATED HANDOFF  
**Date**: October 7, 2026  
**Context**: NEXIAM Greenfield Application (`system/`)  
**Methodology**: Reviewer Agent ➔ 4 Parallel Deep Codebase Scouts ➔ Reviewer Consolidation  

---

## 1. Executive Summary & Scope Boundary

Retain NEXIAM’s existing **modular Laravel Action/Query architecture with server-authorized Inertia/Svelte projections**. The five founder intents are coordinated architectural improvements to existing domains:

1. **Deep / Inner-Value Search**: Search within session toolbars resolves examinee identity (`reference_code` + full name via `ExamAssignment`), provides structured suggestions, and navigates/focuses the target student in the parent monitoring or grading roster.
2. **Card View Selection Parity & Decluttered Monitoring**: Shared aggregate selection control (`Select visible` / `Deselect visible` / `Clear all`) across both table and card views; 2-tier `OperationalCard` progressive disclosure for Exam Monitoring with expansion state persisting across 15-second polling.
3. **Centralized Program Hub & Quota Governance**: Unified `Department ➔ Program Hub` with 5 lazy-loaded tabs (Overview, Quota Governance, Announcements, Policies, Benchmarks). Guidance Counselor retains operational authority to set/adjust cycle quotas; Program Head views capacity and requests adjustments.
4. **Canonical Privacy Policy Merger**: Deprecate isolated `Foundation\PrivacyPolicy`; merge privacy policies into canonical `Communications\PublicPolicy` (`kind: 'privacy'`) with explicit institutional intake consent designation.
5. **Communications Management Standardization**: Standardize `Communications/Index.svelte` and `Policies/Index.svelte` to the canonical NEXIAM layout (`PageHeaderBar` + `HeaderActions`, `FilterToolbar`, `SwitchableListView`, `ActionDropdown`, and `SimplePagination`).

---

## 2. Chunk 1: Deep / Inner-Value Search & Modular FilterToolbar

### 2.1 Scope & Domain Identification
- Examinees are identified via `AdmissionAttempt.reference_code` and full name (`ApplicantIdentity.first_name`, `middle_name`, `last_name`, `suffix`).
- Sessions link to examinees through `ExamAssignment`.
- Never search credentials, birthdates, contact info, or raw score data for this feature.

### 2.2 Suggestion DTO & Set-Based Query Contract
Define `SessionExamineeMatch` read model:
- `assignment_id`: active `ExamAssignment` ID.
- `attempt_id`: `AdmissionAttempt` ID.
- `reference_code`: formatted applicant reference code.
- `name`: examinee full name.
- `exam_session_id`, `session_code`: parent session context.
- `room_label`, `session_status`: parent room and status.
- `grading_session_id`: nullable; present if an authorized grading destination exists.
- `destination`: server-generated route URL with `focus_kind` and `focus_id`.

**Query Rules**:
- Free-text parent search and child `EXISTS` subqueries grouped inside a single `OR` clause.
- Tenant, workspace, duty, cycle, status, and date filters remain outside the OR clause.
- Use `EXISTS` on `assignments → admissionAttempt → identity` to avoid duplicate session rows or inflated aggregates.
- Suggestions bounded to 10 items max, with honest `matches_truncated` indicator.
- Exclude examinee DTO from `forXiamSafe()` projections to preserve provider safety.

### 2.3 FilterToolbar Suggestion Seam
- Add optional `searchSuggestions` snippet to `FilterToolbar.svelte`.
- Per-instance input ID generation instead of hardcoded `kit-filter-search`.
- Support combobox/listbox keyboard navigation (Arrow keys, Enter to activate, Escape to dismiss).
- Cancel pending debounced requests on teardown and fence stale responses against current query.

### 2.4 Destination Focus Contracts
- **Monitoring** (`Monitoring.svelte`): Parameter `focus_assignment_id`. Controller validates assignment belongs to authorized active roster. Svelte applies row anchor `monitoring-assignment-{id}`, switches to roster tab if needed, and applies one-shot scroll and visual highlight.
- **Grading** (`GradingSession.svelte`): Parameter `focus_attempt_id`. Highlights matching `grading-attempt-{attempt_id}` table row.

---

## 3. Chunk 2: Card Selection Parity & Decluttered Exam Monitoring Cards

### 3.1 Shared Aggregate Selection Control
- Create `system/resources/js/Components/kit/AggregateSelectionControl.svelte`.
- Inputs: `visibleCount`, `visibleSelectedCount`, `totalSelectedCount`, `disabled`, and callbacks `onSelectVisible`, `onDeselectVisible`, `onClearAll`.
- Exact semantics:
  - **Select visible**: Unions rendered items on current page into page-owned selection set.
  - **Deselect visible**: Removes only visible items; retains selections on other pages/filters.
  - **Clear all**: Empties entire selection set.
- Mount via `controls` snippet beside `ViewModeToggle` in `SwitchableListView.svelte`. Works identically in Table and Cards modes. Switching views does not reset selection.

### 3.2 Monitoring Card Composition (`OperationalCard.svelte`)
- **Glance Tier (Always Visible)**:
  - Session code and room name/code.
  - Local status: `LIVE` (for in-progress) / `STANDBY` (for published) / `COMPLETED` / `CANCELLED`.
  - Genuine turnout: `present_count / assigned_count` with progress bar.
  - Primary Action: `Open Station` (active) or `Review Roster` (history).
  - Prominent warning badge if unrecorded attendance or missing submissions exist.
- **Revealed Tier (Hidden under `[Details ▾]`)**:
  - Full scheduled date/time and `closed_at`.
  - Proctor roster attribution.
  - Absent, void, and unrecorded counts.
  - Room building and capacity allocation.
- **Keyed Expansion State**:
  - `MonitoringIndex.svelte` owns expansion state as a reactive map keyed by `session.id`.
  - Expansion persists through `usePoll(15000)` reloads, tab switches, and active-to-history transitions.

---

## 4. Chunk 3: Centralized Program Hub & Quota Governance

### 4.1 Authority Boundary Alignment
- **Guidance Counselor**: Retains write capability (`program.quota.manage`) to adjust and override cycle quotas under verified institution/program/cycle scope.
- **Program Head**: Scoped capacity/commitment read and recommendation submission. No direct quota write. (Supersedes prior D-087 / CAP-025 Program Head write entitlement).
- Updates required:
  - Remove `program.quota.manage` from Program Head role-helper in `CapabilityCatalog.php`.
  - Update `UpsertProgramQuota.php` to require Guidance authority and remove Program Head write branch.
  - Update `ProgramQuotaTest.php` to assert Program Head denial and Guidance approval.
  - Sync Xiam handler `SetupQuotaUpsertHandler.php`.

### 4.2 Concurrency & Lock Sequencing
- Preserve ascending `program_id` lock ordering in `QuotaReservation.php` and `UpsertProgramQuota.php` to prevent deadlocks.
- Handle below-commitment scenario: reject reduction below active commitments or require explicit over-capacity authorization with transaction-coupled audit trail.

### 4.3 Program Hub Composition (`Department ➔ Program Hub`)
- Route: `/setup/departments/{department}/programs/{program}` or `/setup/programs/{program}/hub`.
- 5 Lazy-Loaded Tabs:
  1. **Description**: Program overview, degree title, major codes, public profile description.
  2. **Quota Governance**: Target capacity, active commitments, remaining seats, Guidance adjustment form, Program Head request thread.
  3. **Announcements**: Announcements filtered strictly to this program (`placement = 'program'`).
  4. **Policies**: Public admission criteria and prerequisite policies scoped to this program.
  5. **Benchmarks / TabFM**: Active cutoff preview and link to TabFM studio.
- Tab-isolated queries: only load active tab data; do not hydrate all 5 tabs on initial mount.

---

## 5. Chunk 4: Canonical Privacy Policy Merger & Intake Consent

### 5.1 Semantic Migration
- Retire `Foundation\PrivacyPolicy` and raw `privacy_policies` table.
- Extend `Communications\PublicPolicy` with `kind: 'privacy'`.
- Add explicit `designated_intake_revision_id` pointer on `public_policies` or institutional cycle policy setting.
- `AnnouncementQuery::publicPolicies()` eliminates synthetic prepended `id='privacy'` item; reads canonical `kind='privacy'` policy.
- `/policies/privacy` reads designated canonical revision.

### 5.2 Atomic Intake Consent Verification
- `ApplicantApplyController` and `CurrentIntakeQuery` provide designated revision ID, revision number, and SHA-256 digest.
- `SubmitAdmissionAttempt` atomically rechecks submitted `privacy_policy_revision_id` and content digest against the current active designation under transaction.
- If designation changed between form load and submission, fail closed without writes: prompt applicant to review updated policy.
- Store canonical revision reference and accepted digest in `AdmissionAttempt`.

### 5.3 Consumer Migration Footprint
- Update `CurrentIntakeQuery`, `ApplicantApplyController`, `SubmitAdmissionRequest`, `SubmitAdmissionAttempt`.
- Update `ComputeSetupReadinessQuery` (consent readiness means active designation, not raw row).
- Migrate seeders (`PrivacyPolicySeeder`, `DatabaseSeeder`, and demo seeders) to canonical policy creation.

---

## 6. Chunk 5: Communications Management Layout Standardization

### 6.1 Unified Layout Architecture
Align `Communications/Index.svelte` (Announcements) and `Communications/Policies/Index.svelte` (Policies):
1. **Header**: `PageHeaderBar` with `HeaderActions` (Primary "Create" button + mobile overflow).
2. **Toolbar**: `FilterToolbar` with persistent search, status-count pills, and placement selects.
3. **Collection**: `SwitchableListView bind:viewMode cardsInset={false}` with shared row DTOs.
4. **Row/Card Actions**: `ActionDropdown` with normalized dispatch:
   - GET items navigate via Inertia `router.visit`.
   - Mutation items (Publish, Withdraw) invoke page callbacks with request IDs and confirmation dialogs.
   - External links (View Public) open in new tab.
5. **Footer**: Single `SimplePagination` below the switchable list.

---

## 7. Phased Implementation Roadmap

```
Phase 0: Authority & Trace Closure
├── Record D-087 supersession in OpenSpec & ADR
├── Record D-086 privacy revision amendment
└── Complete Legacy ➔ Disposition ➔ FR/BR ➔ OpenSpec traces

Phase 1: Shared UI Seams
├── Add searchSuggestions slot to FilterToolbar.svelte
├── Create AggregateSelectionControl.svelte
├── Add controls slot to SwitchableListView.svelte
└── Fix ActionDropdown navigation & callback dispatch

Phase 2: Search & Monitoring Cuts
├── 2A: Set-based examinee EXISTS query & SessionExamineeMatch DTO
├── 2A: Focus contracts on Monitoring.svelte & GradingSession.svelte
├── 2B: Card selection parity in Examination/Index.svelte
└── 2B: OperationalCard 2-tier monitoring cards with keyed expansion

Phase 3: Quota Authority Cutover
├── Remove program.quota.manage from Program Head in CapabilityCatalog
├── Enforce Guidance-only writes in UpsertProgramQuota & Xiam
└── Update ProgramQuotaTest & documentation

Phase 4: Program Hub Shell
├── Create Program Hub route & StaffLayout shell
├── Implement lazy-loaded 5 tabs (Overview, Quotas, Announcements, Policies, Benchmarks)
└── Connect Department ➔ Program navigation links

Phase 5: Canonical Privacy Merger
├── 5A: Add kind & designation fields to PublicPolicy
├── 5A: Migrate existing privacy_policies to canonical revisions with digests
├── 5B: Update intake verification in SubmitAdmissionAttempt
└── 5B: Cut over /policies/privacy & retire old model

Phase 6: Communications Layout Standardization
├── Adopt HeaderActions & FilterToolbar in Communications/Index.svelte
├── Adopt HeaderActions & FilterToolbar in Policies/Index.svelte
└── Unify ActionDropdown & SimplePagination across both pages

Phase 7: Final Release Evidence & Handoff
├── Pest/Vitest feature tests across all 5 areas
├── Real PostgreSQL concurrency verification via Compose
└── Update HANDOFF.md with seed logins & test scenarios
```
