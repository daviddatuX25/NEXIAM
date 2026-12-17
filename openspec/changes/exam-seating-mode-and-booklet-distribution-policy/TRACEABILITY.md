# Legacy, requirements, stories and acceptance trace

## Authority and confirmed decisions

Founder direction in this conversation on 2026-10-06: normal scheduling is simple capacity; assigned seating is deliberate per-session opt-in and no arrangement preview is shown initially; normal Booklets have their own one key, not a shared institutional key. Retain independent default-off advanced-availability settings. Preserve disabled advanced drafts with explicit conversion/re-enable paths, preserve published history, and show only a simple separately requested monitoring distribution list when a session actually uses alternate Sets. The final plan is reviewed directly by the parent assistant at the founder's request, not delegated again.

Canonical anchors: GF-05 INV-006/007/009/017, GF-06 §5, GF-21 scope/duty/audit, GF-22 states/legacy shell; FR-008–016/033–035/060–062/086, BR-018/031/093 and existing REQ-EXAM-001–010/REQ-BKL-001. This cut adds REQ-EXAM-011–013 and REQ-BKL-003 in GF-12; it supplements rather than erases existing lifecycle/scoring decisions.

Predecessors: `exam-material-routing-and-seating-patterns` EMR-S01–S04/E2-S06/E2-S08, `exam-session-publication-authority`, and `booklet-live-answer-sheet-preview`. Their completed task lists remain evidence, not the owner of this new cut. This change is the one active implementation authority for the listed work item. No competing new scoring/norm rule is introduced.

## Legacy -> disposition -> target

| Observed source/behavior | Disposition | Requirements/story | Target seam and page |
|---|---|---|---|
| `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Create.svelte`, `EditForm.svelte`, controller `Admin/ExamSessionController.php`: focused room/date/time/proctor forms and list/create/edit journey | PRESERVE journey/room capacity vocabulary; REWRITE mode selection, locking and scope; opt-in preview is a founder-authorized change | FR-008–016; REQ-EXAM-001/004/011; EXMODE-S02/S03 | Session requests -> Create/Update Actions -> session Create/Edit |
| `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Show.svelte`, `Monitoring.svelte`; Proctor controllers: session-bound roster/conduct | PRESERVE roster and duty scope; REWRITE frozen interpretation and separate Set projection | GF-21 CAP-013–015; REQ-EXAM-012/013; EXMODE-S03/S05 | Monitoring/detail/check-in Query/Actions; simple distribution list in existing monitoring |
| Incumbent `RoomController::updateSeatingPolicy`, Rooms UI and `ComputeSetupReadinessQuery`: mutable global flag/readiness | REWRITE: actual working versioned availability, not interpretation switch; preserve Rooms management layout | REQ-EXAM-011; GF-05 INV-017; EXMODE-S01 | Typed settings Request/Action -> existing Rooms settings card |
| Incumbent Booklet version policy and Set-mode Action; founder Set A decision in GF-13 §2C | PRESERVE A-only new versions, A–D completeness, confirmed draft discard and finalized pins; REWRITE UI-only institution gating | FR-086/BR-093; REQ-BKL-001/003; EXMODE-S04 | Booklet availability setting and ordinary authoring Actions -> Booklets index/editor |
| Incumbent `PublishExamSession` snapshot/seat/allocation chain and material hash | PRESERVE immutable key/submission chain; REWRITE synthetic layout/default inheritance, fallback key and explicit mode/capacity | GF-05 INV-006/007/017; REQ-EXAM-002/004/012; EXMODE-S03/S06 | Shared preflight and locked publication; OMR submission allocation resolver unchanged |
| Incumbent applicant schedule controller/page/tour and `AdmissionExaminationNoticeContext`: own appointment, current booking facts and recipient-specific current seat notice | PRESERVE own date/time/room/source and verified assigned-only personal `seat_number` notification; REWRITE coarse physical instructions and misleading “choose a seat” language; DENY other candidates' seats and all Set/key data | BR-018; GF-21 CAP-022/027; EXMODE-S07 | Applicant schedule/notice/tour/Query safe projections |
| Existing exam/consultation booking calendars and Actions | PRESERVE separate ownership/eligibility/open-close transitions, verify settings cannot leak into them | GF-06 §5.1; EXMODE-S08 | Existing booking Actions/controllers/calendars; no new booking schema |
| Existing report/print/export consumers; room-utilization catalog entry without found implementation | PRESERVE authorized readers, REWRITE any misleading mode/capacity/Set projection; catalog-only report is UNVERIFIED, not built here | GF-21 exports; REQ-EXAM-013; EXMODE-S07 | Only actual reachable Queries/surfaces discovered during caller inventory |

The legacy scheduling Create/Edit/controller were opened in this review. The earlier seating implementation trace and current monitoring code provide incumbent distribution evidence; implementation task 1.1 requires opening the listed remaining legacy equivalent roster/Show sources before changing their surface. No hidden claim of browser parity has been made.

## Stories and Given/When/Then

### EXMODE-S01 — Configure future availability safely
As authorized setup/material staff, I can leave assigned seating and alternate Sets off, or deliberately enable them, so ordinary scheduling stays uncomplicated.

Given current scoped policy and revision, when I change either setting, then only that setting/revision/audit commits; denied/stale/invalid commands do not write. Reading or changing settings sends no booking or applicant/result notices. Existing advanced work remains attributable history.

### EXMODE-S02 — Create an ordinary exam without advanced distractions
As a Test Administrator, I can choose a room, schedule and usable Booklet without a seating arrangement or A–D controls, so I can prepare the normal exam quickly.

Given a new session even with availability on, when I choose a room with a default arrangement, then simple capacity remains selected and no seating preview appears. Given explicit assigned-seat opt-in, when I select an eligible arrangement, then its preview appears. A room change revalidates that choice; no hidden inference overrides it.

### EXMODE-S03 — Publish the exact chosen operational contract
As a Test Administrator, I can publish a valid simple or assigned-seat exam, so room capacity and material distribution cannot change afterward because of settings edits.

Given simple mode and finalized A, publication freezes exactly room capacity logical slots using A. Given assigned mode, publication freezes the chosen physical manifest and exact available required keys. Missing keys, disabled advanced completion, over-capacity, stale roster/policy/material evidence fail atomically. Later flags/room/default changes cannot relabel either snapshot.

### EXMODE-S04 — Author one key and opt into alternates explicitly
As a material editor, I can normally maintain only my Booklet's A key, so separate Booklets do not share keys or require unnecessary variants.

Given a new version, one complete A suffices. Given institution availability plus explicit version opt-in, complete A–D is required. Given toggle-off with saved B–D, keys remain and finalization/alternate writes are blocked until re-enable or confirmed conversion. Copy preserves source policy and never bypasses the gate. Finalized source keys stay immutable.

### EXMODE-S05 — Monitor normally and request the real distribution list
As scoped exam staff or an active assigned proctor, I can record attendance without Set clutter and explicitly open the alternate distribution list when that published session needs it.

Given simple/A-only, there is no seat/grid/Set/list affordance as applicable. Given assigned A-only, physical seating remains but no distribution action. Given a manifest requiring multiple codes, an explicit authorized request supplies a plain applicant/Set list with no seat label or coordinates, not keys; wrong/revoked duty and superseded revision fail. If old physical mode is unresolved, display exact stored applicant-to-Set pins without presenting a seating map. Global disable after publication does not hide required historical distribution.

### EXMODE-S06 — Preserve and classify existing exam evidence
As scoped management, I can review and resolve historical mode from real provenance without changing material truth.

Given every old snapshot revision, backfill retains byte-identical hashes/keys/pins. Ambiguous uniform/named layouts remain unknown; bounded attributed null-metadata resolution is available. Current live history must be classified before changing its projection. Direct assessment stays not applicable to seating.

### EXMODE-S07 — Receive accurate guidance and authorized reports
As an applicant or authorized reader, I get only scheduling facts appropriate to my surface and the actual session, so guides/reports cannot invent physical seats, alternate keys or booking access.

Given no/simple/unknown appointment, no physical-seat instruction or seat-number notice appears. Given a resolved assigned session, the authorized publication notice may include only that recipient's own current snapshot-bound seat label. Provider/Xiam-safe and ordinary schedule props never contain any candidate's seat, Set/key/slot/pattern data. Existing reports/exports use frozen published capacity and authorization, not live toggles; no catalog-only report proof is claimed.

### EXMODE-S08 — Keep exam and consultation booking independent
As an applicant or scheduler, I can use each domain's existing reservation policy without seating/material settings changing its meaning.

Given independent open/closed exam and consultation modes, changing either exam feature setting leaves both modes and existing assignments unchanged. Closing booking denies new reservations but retains previous ones; tours reflect eligibility and actual open sessions rather than unconditional self-booking.

## Page/state contract

| Surface | Ordinary state | Advanced/retained state | Failure/recovery |
|---|---|---|---|
| Rooms settings/list | room capacity; assigned availability off by default | switch explains future use vs published history; retained catalog remains labelled configuration | scoped denied; validation; saving; stale revision refresh; audit failure has no saved toast |
| Booklets management/editor | one A editor; no variant strip/alternate generation | explicit institution/version opt-in; retained-disabled draft notice; finalized historical truth | missing positions; stale key/mode; confirmation naming B–D; finalization blocker; re-enable/convert |
| Session Create/Edit | room/date/time/Booklet; no arrangement/preview | opt-in picker/preview only when permitted; disabled old draft summary and explicit conversion | incompatible/empty catalogs; incomplete draft; room change; dirty navigation; invalid/stale/error state |
| Session Show/Monitoring | Set-free normal roster; simple has no physical seating | frozen assigned physical layout; explicit simple distribution list only for required multiple codes | denied/revoked duty; stale snapshot/list; no snapshot; explicit unresolved history panel |
| Applicant Schedule/Xiam tour/notice | authorized own appointment; personal seat number only in verified assigned-mode publication notice | coarse snapshot-based physical instruction; no map/Set or other applicants' seats | denied/pending/full/closed/unpublished/unknown; no invented booking/seat access |
| Existing reports/print/export | scoped actual metric/payload | frozen historical mode/capacity | no unauthorized mappings; unavailable report stated unverified |

Preserve existing Staff/Applicant shell, breadcrumbs, list/create/edit shape and locked UI components. Keyboard labels/focus, touch targets and 390/1440px actual surfaces are acceptance requirements; do not substitute source-code tests for rendered behavior.

## Authorization, transaction, side-effect and recovery ledger

- Settings: existing scoped setup/material capability -> typed Action; institution lock/revision + same-transaction before/after audit; no notification side effects.
- Session save/publication: `guidance.exam.schedule` + institution/cycle/resource scope; explicit mode/version; shared preflight and exam mutex/policy locks; snapshot/allocation/audit atomic; existing publication notification boundary after commit only.
- Booklet mode/keys/finalization: existing BookletAuthorization/material authority + draft/version + institution gate; conditional discard only on exact confirmation; no source-history rewrite.
- Distribution: scoped manager or current exact-session duty/live lifecycle; management-only completed history; protected read evidence before private payload release; no automatic preload/AI exposure/new grant.
- Historical classification: management scope + snapshot/revision + evidence/reason; null interpretation enrichment only; no update/delete of material/seat/key pins; unresolved data stays explicit.
- Idempotency: retain confirmed Action receipts and assignment/submission replay behavior; settings current-value no-op; backfill idempotent; no silent retries for lock/schema conflict.
- Recovery: re-enable feature or explicitly convert draft; refresh stale settings/session/list; resolve unknown interpretation with evidence; existing cancellation/republish/reassignment guards unchanged.

## Acceptance seams and evidence targets

Use authenticated HTTP/Inertia tests and existing Action/factory helpers, not a new testing architecture. Prior art: `SpaceKindAndIntakeRequirementsTest`, `ExamSessionPagesTest`, `ExamSessionPublishAuthorityTest`, `ExamSlotReservationFlowTest`, `ExamMaterialRoutingAndSeatingBehaviorTest`, `ExamMonitoringTest`, `SecureBookletSingleSetTest`, and existing consultation reservation/AI tour suites discovered by filenames before running.

Consumer-visible regressions: default preview absence; forged server input denial; preserved populated keys; blocked completion with zero partial writes; smaller room default and missing-A traps; off-after-publish/on-after-simple behavior; frozen capacity accommodation; field absence; wrong/revoked duty; full-manifest vs occupied-code visibility; all-history hash/pin preservation; unknown classification; stale confirmation/receipt replay; independent booking; truthful applicant guidance.

Runtime evidence at shipment: Compose-backed create one-key Booklet -> simple exam -> accepted assignment -> publish -> attendance/submission -> unchanged frozen scoring-key resolution; assigned A-only and multi-Set journeys after explicit opt-in; actual settings/monitoring/tour browser at 390/1440px. Complete these before marking implementation tasks done. Planning CLI validation is not application runtime proof.

## EXMODE-S09 — Start with an unused editable session code (2026-10-19)

Founder request extends FR-008–016/REQ-EXAM-001 and the existing GF-22 duplicate-code recovery to both exam and Release Day creation. Legacy `Admin/TestScheduling/Create.svelte` and `Admin/ExamSessionController.php`, plus the legacy consultation scheduling equivalent, remain evidence for the separate list → Create/Edit shape: PRESERVE layout and editable staff vocabulary; REWRITE only the fixed/empty initial code into a scoped read-only suggestion.

As authorized scheduling staff, I receive the next numbered code for the selected academic year without manually checking existing names. Given occupied numbered codes, when Create opens, then the suggested suffix exceeds the highest retained matching suffix, independently for exams and Release Day. Given an untouched suggested value, changing year follows that year's sequence; given a manual edit or clear, it remains unchanged. Given another actor saves the same suggestion first, existing save-time validation rejects the collision without renaming or partial writes.

Target: shared Scheduling query → existing authorized exam/consultation Create adapters → unchanged Session code fields. Current GF-21 management/planning capability and actor institution restrict suggestions to offered cycles. Reads reserve nothing and create no business/audit mutation; existing save Actions retain locking, validation, atomic audit and recovery. No new idempotency or assignment behavior. Acceptance covers retained cancelled/practice names, gaps, numeric width, cross-domain/year/institution isolation and manual-edit preservation, followed by compiled desktop/mobile smoke.
