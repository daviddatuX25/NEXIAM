# Implementation Authority Trace

## Authority and Disposition

Founder decision in this change supersedes the room-owned seating and applicant-owned Set assumptions recorded in `docs/omr-unified-lifecycle-and-ingestion-master-plan.md`, `setup-exam-operations-reorganization`, and `simplify-secure-booklet-authoring`. Their shipped behavior remains migration evidence, not target authority.

| Behavior | Legacy / incumbent evidence | Disposition | Target authority |
|---|---|---|---|
| Room management journey | `legacy_codebase/application/app/Http/Controllers/Admin/RoomController.php`; `resources/js/Pages/Admin/Rooms/Index.svelte`, `Create.svelte`, `Edit.svelte`, `EditForm.svelte`; incumbent `system/resources/js/Pages/Setup/Rooms/**` | PRESERVE list → create/edit, search, active/inactive, explicit actions, room vocabulary; REWRITE arrangement ownership, authz, validation, concurrency | `reusable-seating-arrangements` spec |
| Exam Session setup | `legacy_codebase/application/app/Http/Controllers/Admin/ExamSessionController.php`; `resources/js/Pages/Admin/TestScheduling/Index.svelte`, `Create.svelte`, `Edit.svelte`, `EditForm.svelte`, `Show.svelte`, `Monitoring.svelte`; incumbent `system/resources/js/Pages/Examination/Sessions/**` | PRESERVE separate index/create/edit/detail, room/date/time vocabulary, capacity cues, assignment roster; REWRITE publication, material snapshot, seat allocation, duty/authz, concurrency | `reusable-seating-arrangements` spec; E2-S06/E2-S08 |
| OMR identification and review | No authoritative legacy OMR scanner page exists; `docs/legacy-reference/02-feature-replication-catalog.md` classifies OMR as proposal/manual review. Incumbent grading capture is implementation evidence only. | REWRITE identity/material resolution; PRESERVE immutable machine evidence and explicit human review; DEFER scanner/dry-run redesign | `omr-material-resolution` spec; E2-S21 |
| Answer Sheet QR | Incumbent canonical blank-instance signing/page lifecycle under `omr-canonical-template-authoring` | PRESERVE opaque signed instance/version/page and manual recovery boundary; REWRITE ownership so QR never carries applicant/Set authority | `omr-material-resolution` spec |
| Booklet Set selection | Incumbent `PublishExamSession` assignment Set pins and capture Set selection | REWRITE: hidden Set derives from immutable submitted session seat; no applicant-facing Set | both change specs |
| Multi-page scanner flow | Existing page-aware blank-instance/page schema and archived `omr-multipage-answer-sheets` evidence | DEFER operator behavior; PRESERVE page-aware identifiers and uniqueness | `omr-material-resolution` page-aware requirement |

## Requirements Trace

- **Session and seat integrity:** FR-008–016, REQ-VS-005, REQ-VS-007, E2-S06, E2-S08.
- **OMR proposal/human authority:** FR-039–041, REQ-VS-010, REQ-VS-032, E2-S21, BR-031, BR-035, BR-054, BR-060.
- **Authorization and audit:** FR-033–035, REQ-VS-015, REQ-VS-028, NFR-003–011.
- **Data isolation and hidden key:** BR-018, NFR-002, NFR-013–016.
- **UX states and accessibility:** FR-060–062, REQ-VS-018, REQ-VS-026–028, REQ-VS-031, NFR-024–026.
- **Deterministic demo and evidence:** REQ-VS-001, REQ-VS-016, NFR-037–039, NFR-049, NFR-051–054.
- **Authority order and clean rewrite:** BR-005, BR-007, BR-041, BR-044–046, NFR-033–034.

The current capability key is `guidance.exam.schedule` through `CapabilityCatalog::examSessionManagementCapabilities()` and CapabilityAuthorizer. The old E2-S06 label `exam.schedule` is vocabulary evidence, not a new permission.

## Story Refinements

### EMR-S01 — Manage reusable seating arrangements

As an authorized Test Administrator, I can maintain one seating arrangement and choose whether all compatible rooms or only selected rooms may use it, so repeated room setup cannot drift.

- **Given** the arrangement index, **when** I create or edit an arrangement, **then** name, dimensions, pattern, availability, selected rooms, active state, and version are validated and audited.
- **Given** a stale version, **when** I save, **then** no overwrite occurs and the current record is shown as a conflict.
- **Given** an incompatible room/default, **when** I save either side, **then** the command fails with the exact capacity/applicability reason.
- **Evidence:** focused Pest domain/route tests; desktop/mobile Playwright list/create/edit/conflict states.

### EMR-S02 — Publish an immutable seating and material manifest

As an authorized Test Administrator, I can publish a session whose deterministic seats and hidden Booklet variants are frozen, so later configuration edits cannot alter scoring truth.

- **Given** a valid session, **when** I publish, **then** one snapshot revision, exact ordered seats, required Set keys, and exclusive allocations commit atomically.
- **Given** a missing required Set or incompatible arrangement, **when** I publish, **then** no partial rows or session transition persist.
- **Given** an unused pre-start snapshot, **when** I unpublish and republish, **then** history is retained and one new current revision is created.
- **Given** attendance/submission/capture evidence, **when** I unpublish, **then** the command fails closed.
- **Evidence:** focused PostgreSQL/Pest publication, rollback, exclusivity, and republish tests.

### EMR-S03 — Preserve effective seat history and scoring seat

As authorized session staff, I can relocate an applicant before start while retaining history, and submission freezes the material-bearing seat, so the answer key cannot drift later.

- **Given** an available session seat before start, **when** I relocate, **then** the prior allocation closes and a reasoned active allocation is created.
- **Given** an occupied seat, **when** I relocate, **then** neither allocation changes.
- **Given** one active allocation, **when** submission is recorded, **then** that allocation is frozen on the submission.
- **Given** a post-start physical relocation, **when** it is recorded, **then** the frozen scoring seat and hidden Set do not change.
- **Evidence:** focused Pest relocation, collision, submission, and audit tests.

### EMR-S04 — Resolve OMR identity without distribution binding

As authorized Guidance staff, I can scan sheets within one selected session and let the shaded Applicant Number resolve the applicant while QR validates the issued sheet, so proctors do not bind each paper during distribution.

- **Given** one eligible Applicant Number and valid unused QR page, **when** analysis resolves the sheet, **then** it proposes the unique assignment and issued Answer Sheet page.
- **Given** unknown, ambiguous, out-of-session, invalid-signature, void, duplicate, or template-mismatch evidence, **when** resolution runs, **then** it returns a typed exception and writes no score.
- **Given** an absent/undecodable QR, **when** authorized staff use display-code recovery, **then** recovery is audited; a present invalid signature cannot use that bypass.
- **Evidence:** focused Pest resolver/lifecycle/concurrency tests. Scanner UX redesign remains deferred.

### EMR-S05 — Resolve the frozen answer key without applicant Set input

As the grading system, I derive one key from the applicant's submission-frozen seat and session snapshot, so neither candidate nor browser chooses a Set.

- **Given** the complete chain, **when** scoring projects effective answers, **then** it uses submission allocation → session seat → hidden Set → frozen key.
- **Given** missing submission/seat/key or conflicting historical observed Set evidence, **when** scoring is requested, **then** it fails closed pending explicit audited resolution.
- **Given** applicant-facing session data or Answer Sheet instructions, **when** rendered, **then** Set letters and answer-key identity are absent.
- **Evidence:** focused Pest projection/confirmation tests and applicant-prop assertions.

## Page and State Contract

| Surface | Route shape | Required states and behavior |
|---|---|---|
| Seating arrangement index | `/setup/seating-arrangements` | Searchable management list; active/inactive; applicability summary; dimensions/capacity; explicit Create, Edit, Activate/Deactivate; empty, denied, loading/navigation, server error; responsive table/cards; breadcrumb Setup → Seating arrangements |
| Create arrangement | `/setup/seating-arrangements/create` | Separate focused form; all rooms/selected rooms control; selected-room compatibility; deterministic preview; validation, dirty-back, submit processing/error/success |
| Edit arrangement | `/setup/seating-arrangements/{arrangement}/edit` | Same form plus lock version; stale conflict; referenced/published facts truthful; deactivation/default blockers |
| Room detail/edit | existing `/setup/rooms/{room}` routes | Room facts plus applicable default arrangement selector; no embedded copied arrangement editor; incompatible/default conflict |
| Exam Session create/edit | existing `/exams/sessions/**` routes | Room then applicable arrangement; default preselection; inherited Answer Sheet/Booklet facts; deterministic preview; no applicant-facing Set selector; invalid/inactive/incompatible and stale states |
| Operational session seating | existing session detail/monitoring route | Frozen seats and applicant allocations; hidden variants only for capability-authorized physical distribution/reconciliation; relocation conflict/reason states |
| Applicant portal/session | existing applicant schedule surfaces | Room/date/time/seat as already authorized; no Set/key fields in server props or rendered content |
| Grading capture | existing `/grading/sessions/{session}/omr` | Compatibility-only resolver integration; scanner/gallery/review redesign deferred; typed identity/material exceptions remain visible and blocking |

All staff pages preserve the incumbent IBM Plex Sans, `--radius: 0.5rem`, layered paper/glass shell, management-list kit, server-authored breadcrumbs, and Nexi assist island. Create/edit remain separate pages. No dense inline mega-form is added to the index.

## Command, Authorization, and Recovery Contract

| Intent | Command owner | Authority | Transaction / recovery |
|---|---|---|---|
| Create/update arrangement | dedicated Examination/Setup Action + Form Request | `guidance.exam.schedule` via CapabilityAuthorizer | lock/version check; invariant + audit atomic; validation/conflict returns without partial pivot/default updates |
| Activate/deactivate arrangement | dedicated Action | same capability | lock arrangement/default rooms; block invalid defaults; audit atomic |
| Set room default | dedicated Action or room update collaborator | same capability | lock room and arrangement; applicability/capacity recheck; audit atomic |
| Publish/republish | `PublishExamSession` / `UnpublishExamSession` | existing session-management capability and scope | lock session/material/arrangement/assignments; snapshot/seats/allocations/audit atomic; retry only through command idempotency |
| Relocate seat | dedicated Action | existing session-management capability/scope | lock assignment, source/target allocations/seats; append history; typed occupied/stale conflict |
| Record submission | `RecordExamSubmission` | active proctor duty/session scope | freeze allocation with existing idempotency; fail with no active seat |
| Resolve captured material | read/domain resolver; existing capture Actions own mutations | `guidance.scoring.omr` and session scope | locks blank page on claim; typed exception; no score write until complete resolution |
| Manual exception/duplicate disposition | dedicated capture Action | `guidance.scoring.omr` | actor, prior evidence, reason, survivor/selection and audit atomic; idempotent confirmation |

No provider call executes while database locks are held. OMR workers remain proposal-only. Manual scoring remains the complete fallback.
