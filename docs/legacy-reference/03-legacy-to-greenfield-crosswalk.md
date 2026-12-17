# 03 — Legacy-to-Greenfield Crosswalk

**Purpose:** make replication traceable from old source to target contract and future implementation

## Crosswalk

| Legacy source | Observed responsibility | Greenfield target contract | Target module/shape | Reuse/disposition |
|---|---|---|---|---|
| `legacy_codebase/application/app/Http/Controllers/ApplicationController.php` | Public/staff application request orchestration | GF-05, GF-06, GF-18, GF-20, GF-21, GF-22 | `Admissions` page adapters plus `Submit/Correct/Accept/Dismiss` commands | Reuse fields and journey evidence; extract behavior into target commands and projections |
| `legacy_codebase/application/resources/js/Pages/Applications/Apply.svelte` | Birthdate, last-school, SHS strand/previous-course, and public address inputs | E2-S02 (FR-001/002/004; REQ-VS-004/019), E2-S04 (FR-005–007; D-085), GF-22 | Public `Apply`, `Confirmation`, applicant `Login`, and `PhilippineAddressSelector` | PRESERVE fields and freeform intent; REWRITE display to `MM-DD-YYYY` with ISO transport, PSGC-only public geographic selection, and source-cited type-ahead suggestions. Keep custom school/program text valid; staff address correction retains manual mode. |
| `legacy_codebase/application/app/Services/ApplicationPipelineService.php` | Dashboard/pipeline stage composition | GF-05, GF-06, GF-18 | Rebuildable admissions projection/query | Reuse projection needs; let the target own one command-owned state machine |
| `legacy_codebase/application/app/Http/Controllers/PortalAuthController.php::buildStatusTracker`, `legacy_codebase/application/resources/js/Components/ApplicationStatusTimeline.svelte`, `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php::publish`, `legacy_codebase/application/app/Http/Controllers/Proctor/SessionRosterController.php::storeAttendance` | Legacy Home marks Scheduled complete on assignment/publication, records Attendance separately, and marks the first incomplete stage Current | FR-029; REQ-VS-026; GF-06 §§3.2, 5 and 5.2; applicant-portal-interface S22 | Read-only `GET /applicant/portal` via own-scope `ApplicantPortalProjection` | PRESERVE the done/current affordance and scheduled-vs-attended distinction; REWRITE derivation to the current own assignment/session and attendance facts. `in_progress` makes Exam Day Current, not attended or complete; no write, transaction, audit, idempotency, or recovery behavior changes. |
| `legacy_codebase/application/app/Http/Controllers/PortalAuthController.php`, `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte` | Legacy portal has a Home status tracker; no separate applicant Exam Day detail/countdown page was found in the inspected portal resources/controllers | GF-06; applicant-portal-interface S23 | Own-scope read projection `ApplicantExamDayController` and `ExamDay.svelte` | NO matching legacy detail/clock layout to mirror. Preserve shared-session timestamp authority: scheduled facts before start, actual start/effective end while live, actual start/close after completion; never infer missing actual times or change lifecycle/attendance. |
| `legacy_codebase/application/resources/js/Pages/Portal/ApplicationShow.svelte`, `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte` | Legacy My Application labels `reference_number` as Applicant No.; Home uses Ref: | Applicant Portal Interface S6/S24; `applicant-self-service-records` | Own-scope `MyApplication.svelte` and `Schedule.svelte` | PRESERVE the source-backed reference and legacy Applicant No./Ref vocabulary; REWRITE the incorrect NOA label and remove the duplicate My Application row. Do not create a separate notice number. |
| `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte:119-141`; `legacy_codebase/application/app/Notifications/ExamSessionStarted.php` | Appointment card/venue; legacy database-only start notice links to proctor session | FR-030; REQ-VS-023/026/030; GF-20/21/22; Applicant Portal S25; notification-policy design §9 | Own-scope Schedule actual/scheduled time facts; typed identity exceptional in-app notices through existing domain Actions/outbox | PRESERVE appointment-card/venue shape; REWRITE mixed original-start/live-end range and staff-only exceptional awareness. Founder approved early-start, published time/venue change, cancellation and reverted-start alerts only; no routine applicant start/attendance spam, staff-link reuse, shared reset or invented original end. Focused and browser evidence belongs to the two owning HANDOFFs. |
| `legacy_codebase/application/app/Http/Controllers/Portal/` | Applicant status, access, notifications, AI | GF-08, GF-20, GF-21, GF-22 | Applicant shell, own-data queries, credential commands, bounded assistant adapter | Preserve journey intent; rewrite auth/scope/provider boundary |
| `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php` | Session creation/edit/lifecycle | GF-06, GF-17, GF-18, GF-19, GF-20 | `Examination` commands and session read models | Rewrite locks, deadline, publication, and authority |
| `legacy_codebase/application/app/Services/ExamSchedulingService.php` | Scheduling and assignments | GF-05, GF-06, GF-18, GF-20 | Slot-plan/reservation/assignment application services | Preserve scheduling vocabulary; redesign capacity and replay |
| `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Show.svelte` | Available-applicant multi-select: row checkboxes, Select All, selected count, Clear selection, then Assign selected | GF-04/D-016, GF-06 §5.1, GF-22 §9.3 | `system/resources/js/Pages/Examination/Show.svelte` manual assignment selection state | Preserve the selection/reset affordance; server Actions remain eligibility, authorization, and concurrency authority |
| `legacy_codebase/application/app/Http/Controllers/Proctor/` | Assigned roster/attendance/session operations | GF-04, GF-06, GF-21, GF-22 | Proctor duty policy plus session commands | Reuse the contextual workflow; model Proctor as an assignment-scoped duty |
| `legacy_codebase/application/app/Http/Controllers/Grading/` | Grading session and score entry | GF-05, GF-06, GF-18, GF-19, GF-20 | `Assessment` commands, versioned scores, review/finalize states | Preserve manual workflow; rebuild state/cardinality |
| `legacy_codebase/application/app/Services/*Import*` and OMR artifacts | File import and proposed score ingestion | GF-07, GF-10, GF-18, GF-20 | Staged `ScoreImportBatch/Row`, reviewed proposal adapter | No direct model/provider write to score authority |
| `legacy_codebase/application/app/Http/Controllers/Release/` and `legacy_codebase/application/resources/js/Pages/Release/` | Result release, preparation, and printing; no legacy active-session monitor or walk-in current-print readiness projection | GF-06, GF-08, GF-18, GF-20, GF-22; E2-S13 FR-020/021/024 | `ConsultationDashboardQuery`, `ReleaseDaySessionMonitoringQuery`, current `ResultDocument`/print-receipt read model, existing scoped roster | Preserve useful result/print affordances; rewrite query/authz/scope; early roster visibility is read-only and does not mutate session lifecycle |
| `legacy_codebase/application/app/Services/PrintBatchService.php` | Bulk document generation | GF-07, GF-18, GF-20, GF-23 | Private artifact operation with checksum/version/status | Preserve layouts only after trust-boundary review |
| `legacy_codebase/application/app/Notifications/` | Notification content and event intent | GF-07, GF-20, GF-22, GF-23 | Durable notification projection/delivery jobs | Preserve content intent; make delivery truthful/idempotent |
| `legacy_codebase/application/app/Policies/` and route middleware | Authorization checks | GF-04, GF-08, GF-21 | Capability/resource/context policy pipeline | Reuse tested allow/deny scenarios; express authority through capabilities, scope, and duty context |
| `legacy_codebase/application/resources/js/Layouts/` | Staff/applicant layout shells | GF-22 | Staff/applicant/proctor/break-glass shells | Preserve affordances; target page props/state/accessibility |
| `legacy_codebase/application/resources/js/Components/NotificationDropdown.svelte`, `legacy_codebase/application/resources/js/lib/notifStore.js`, `legacy_codebase/application/resources/js/lib/notification-sound.js`, and `legacy_codebase/application/resources/js/lib/toast.js` | ID-based new-unread polling; background chime through the notification toast while the bell is closed, with a 5-second cooldown and preloaded audio | GF-22 §5.5; `notification-policy-and-delivery-cohesion` | Shared `NotificationBell` with a silent initial ID baseline and existing opt-in synthetic `Interface Sounds` cue | PRESERVE the new-unread cue/cooldown; REWRITE file audio and toast coupling; suppress initial/duplicate/read-only arrivals and retain actor-scoped delivery semantics |
| `legacy_codebase/application/resources/js/Pages/` | Page journeys and interaction states | GF-11, GF-22 | Target page contracts and Playwright flows | Reuse testable behavior and states; rebuild props/markup where the target contract requires it |
| `legacy_codebase/application/database/migrations/` | Legacy schema evolution | GF-19 | Fresh PostgreSQL migration history | Reuse fields, relationships, and constraint discoveries; establish one fresh target history |
| `legacy_codebase/application/tests/` and historical verification docs | Intended test cases | GF-11, GF-12, GF-24 | Target PHPUnit/Vitest/Playwright/evidence matrix | Reuse scenarios and fixtures after target semantics are settled |
| Legacy `Admin/PrivacyPolicies/{Index,Create,Edit}.svelte`/PrivacyPolicyController and `Admin/Courses/{Index,Create,Edit}.svelte`/CourseController; current public shell/program cards | Catalog-first editing/activation, canonical policy reading and program identity; no public description/photos seen in legacy Course Edit | FR-088; GF-04 CAP-045–051; GF-21/GF-22; `shared-public-communications` | General Registrar/Guidance ticker and policies, canonical program detail, published own-program descriptions/private sanitized photos, exact-program notices and independently versioned policies | PRESERVE list→separate editor and canonical identity/legal ownership; REWRITE source/target/grants/replay/publication boundaries; NEW scoped profile/media and policy domain; REJECT program news on home or fabricated public fallback. #14/#15/#22 actual Compose publication/read/withdrawal/media proof and regression results in the owning HANDOFF; #23 replaces the approved static runtime, without granting catalog/quota/applicant rights. |

## Required trace tuple

Every implemented target capability should eventually be traceable as:

```text
legacy source
  → observed behavior
  → disposition
  → founder decision / evidence
  → GF contract
  → OpenSpec requirement
  → target module/command/query/page
  → executable test or runtime evidence
```

## Implementation review checklist

Before recreating a legacy feature, verify:

- Is the actor authority still valid under GF-04/GF-21?
- Is the old persisted state the same as the target state, or only a display projection?
- Does the old behavior have a safe retry/idempotency/conflict story?
- Does the UI expose loading, denied, empty, conflict, degraded, offline, and queued states from GF-22?
- Does the operation create the required audit evidence?
- Is the behavior in E2, or should it be a spike/deferred capability?
- Is there a more authoritative institutional/panel/manuscript source than the code?

## E2 slice detail

Per-`REQ-VS-*` Legacy → Target Trace rows: [`08-e2-connected-slice-trace.md`](08-e2-connected-slice-trace.md).
