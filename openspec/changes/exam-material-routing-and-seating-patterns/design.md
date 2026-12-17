## Context

The live PostgreSQL schema currently makes `room_seating_profiles` children of one room and stores mutable `rows`, `columns`, `booklet_pattern`, and default state on that row. Reusing the same arrangement across ten rooms therefore requires ten separately maintained copies.

`PublishExamSession` currently creates `exam_session_material_snapshots`, but the snapshot retains only the live seating-profile foreign key and a material hash. It does not persist the ordered desks, rows, columns, or pattern needed to reconstruct the exact published seating state after a profile changes. It also writes `seat_label` and `booklet_set_id` directly to each `exam_assignment`, conflating the applicant's scheduled assignment with a hidden material-distribution result.

OMR capture has three identities that must remain separate:

1. The shaded Applicant Number identifies the applicant/admission attempt within the selected session context.
2. The signed Answer Sheet QR identifies a system-issued blank instance, immutable Answer Sheet version, page, signature/lifecycle, and duplicate use. A photocopy reproduces the same valid QR, so QR alone cannot prove the physical paper is an original.
3. The session's frozen Booklet and the effective exam seat determine the hidden Booklet variant and answer key. The variant is not applicant-facing and candidates do not select or shade it.

The current capture path can additionally accept `admission_attempt_id`, `booklet_set_id`, and `observed_set_code`. The corrected model must prevent those independent values from disagreeing. The production scanner and planned OMR Scoring Dry Run will later consume this resolver, but their mirrored camera/gallery/review implementation is intentionally paused.

## Goals / Non-Goals

**Goals:**

- Author a seating arrangement once and make it available to every capacity-compatible room or only selected rooms.
- Preserve an optional applicable default per room without copying the arrangement.
- Freeze exact ordered session seats and hidden Booklet variants at publication.
- Keep the Booklet variant attached to the frozen session seat, not exposed as an applicant preference or portal field.
- Resolve a captured sheet through Applicant Number, selected session context, effective exam seat, frozen Booklet, hidden variant, and frozen answer key.
- Restrict the QR to sheet authenticity/provenance, page identity, lifecycle, and duplicate detection; retain audited display-code recovery.
- Preserve history for republishing before start and physical relocation after start.
- Leave page-aware identity headroom for the later two-page OMR operator cut.

**Non-Goals:**

- Mirroring or redesigning the production scanner and OMR Scoring Dry Run.
- Universal `/omr/scan`, ZIP/PDF ingestion, offline transport, camera controls, gallery, or Review All behavior.
- Adding applicant-facing Set/variant labels or asking candidates to shade a Set selector.
- Per-sheet proctor-to-applicant binding during distribution.
- Claiming that QR distinguishes an original paper from a photocopy.
- Implementing new two-page capture behavior; existing page-aware instance/page contracts are only preserved.
- Changing OMR detection thresholds, physical qualification, or the scoring conversion algorithm.

## Decisions

### 1. One reusable seating-arrangement catalog

Replace the target room-owned model with:

```text
seating_arrangements
- id
- name / normalized_name
- rows / columns
- booklet_pattern
- availability_mode: all_rooms | selected_rooms
- is_active
- lock_version
- timestamps

seating_arrangement_rooms
- seating_arrangement_id
- room_id
- unique(arrangement, room)

rooms.default_seating_arrangement_id nullable
```

`all_rooms` is eligible for every active room whose capacity can hold the arrangement. `selected_rooms` is eligible only through the pivot. A room default must be active, applicable, and capacity-compatible. Arrangement name is globally unique after normalization. Optimistic versioning prevents silent concurrent overwrites.

Alternative rejected: retain one copied profile per room. It multiplies maintenance and permits nominally identical arrangements to drift.

Alternative rejected: store a list of room IDs in JSON. It weakens referential integrity and makes applicability/default queries and deletion behavior opaque.

### 2. Existing room profiles migrate without semantic invention

A forward migration creates one reusable arrangement for each existing room profile and initially marks it `selected_rooms` with only its original room in the pivot. Existing room defaults populate `rooms.default_seating_arrangement_id`. Duplicate-looking profiles are not automatically merged because equal names or dimensions do not prove equal institutional intent.

After every caller migrates, the old room-profile write path is removed in a clean cut. Historical foreign keys remain readable until published session snapshots have explicit provenance/backfill.

### 3. Publication materializes immutable session seats

The publication transaction pins the finalized Booklet, immutable Answer Sheet, Set keys, scoring policy, arrangement identity/version, and an exact ordered seat manifest. Add session-seat rows under the current material snapshot:

```text
exam_session_seats
- id
- material_snapshot_id
- ordinal
- row_number / column_number
- seat_label
- booklet_set_id
- unique(snapshot, ordinal)
- unique(snapshot, seat_label)
```

The hidden Booklet variant belongs to `exam_session_seats.booklet_set_id`. It is derived deterministically from the frozen arrangement pattern. It is never serialized to applicant-facing pages.

The material snapshot also stores arrangement provenance plus copied rows, columns, pattern, ordered-manifest hash, and arrangement lock version. Runtime scoring never reopens the mutable arrangement to reconstruct history.

Alternative rejected: retain only `seating_profile_id` plus a hash. A hash can detect drift but cannot reconstruct the frozen desks or answer which key applied.

### 4. Seat allocation is distinct from applicant identity and Set ownership

`ExamAssignment` continues to connect one Admission Attempt to one Exam Session. A separate append-only allocation identifies the effective session seat:

```text
exam_assignment_seat_allocations
- id
- exam_assignment_id
- exam_session_seat_id
- effective_from
- effective_to nullable
- reason nullable
- assigned_by_user_id
```

PostgreSQL partial unique indexes enforce one active allocation per assignment and one active occupant per session seat. Publication creates initial allocations in a deterministic assignment order. `seat_label` and `booklet_set_id` on `exam_assignments` become migration-era projections only, then are removed after all readers use the allocation/seat relation.

Before the exam starts, an authorized relocation closes the prior allocation and creates another. Once the exam is in progress, the effective exam seat used to distribute the Booklet remains the scoring seat; an emergency physical-room relocation is recorded separately and cannot silently recalculate the Booklet variant already in use.

Alternative rejected: continue writing `booklet_set_id` directly on the applicant assignment. That makes a hidden distribution result look like an applicant attribute and permits independent seat/Set drift.

### 5. Submission freezes the effective scoring seat

For OMR-enabled sessions, `RecordExamSubmission` records the active seat allocation on `exam_submission_records`. The later scanner resolves the key from the submitted allocation, not from whichever allocation happens to be current during grading.

```text
Applicant Number
→ eligible Admission Attempt in selected session
→ Exam Assignment
→ Submission's seat allocation
→ frozen session seat
→ hidden Booklet Set
→ snapshot answer key
```

A missing submission/allocation, duplicate Applicant Number in context, or assignment outside the grading roster is an exception. It is never repaired by guessing a Set.

### 6. Applicant Number is normal identity; QR is sheet provenance

The ordinary batch-scanning context selects one Grading/Exam Session once. Each sheet then needs no per-applicant proctor binding:

```text
Shaded Applicant Number → applicant/attempt within session
Signed Answer Sheet QR  → valid sheet version/page/instance and duplicate status
Session + submitted seat → Booklet/hidden variant/key
```

The applicant-number detector remains a proposal until server matching establishes exactly one eligible attempt. Handwritten name, birthdate, signature, or room/seat image crops are never used to infer identity.

The signed QR payload retains the existing opaque instance code, page number/count, key identity, and HMAC. It gains no applicant, session, Booklet, Set, or answer-key data. Valid signature means the code was generated by NEXIAM and unchanged; it does not prove the physical sheet is not a photocopy. First accepted use claims the instance/page; repeated use raises a duplicate exception.

Alternative rejected: proctor binds every Answer Sheet during distribution. It adds a high-volume live operation and another mismatch source.

Alternative rejected: encode applicant or Set in the QR. It leaks operational identity and couples reusable blank sheets to volatile scheduling.

### 7. The session snapshot, not a candidate mark, chooses the key

One Exam Session pins one finalized Booklet version. That Booklet may contain hidden variants A–D. The submitted session seat resolves exactly one snapshot Set/key. Candidate-facing pages, notices, and normal answer-sheet instructions do not expose the variant.

No candidate Set bubble is required. If historical sheets provide `observed_set_code`, it remains observed evidence only and may trigger a mismatch; it cannot select or replace the snapshot key. New capture commands stop accepting arbitrary browser-supplied Set authority.

### 8. Republish uses versioned snapshots

A session may be unpublished only before start and before attendance/submission/capture evidence makes the snapshot operational. Unpublish supersedes rather than mutates the current snapshot and closes its active allocations. Republish creates a new snapshot revision, session seats, and allocations. A partial unique index permits one current snapshot per session while retaining prior revisions.

After start, ordinary room, arrangement, Booklet, Answer Sheet, and scoring-material changes are blocked. Emergency location records may change where people physically sit but do not rewrite the submitted scoring seat or answer key.

### 9. Mirrored scanning and two-page work are explicitly parked

This change supplies the future scanner host with one material-resolution query and typed outcomes: resolved, applicant unresolved, applicant conflict, QR invalid, QR duplicate, template mismatch, submission missing, seat missing, and key missing.

The production scanner/OMR Scoring Dry Run change later consumes that same interface with real versus simulated session data. Existing `omr_blank_instance_pages.page_no`, `page_count`, and captured-page uniqueness remain intact so the subsequent two-page operator slice extends rather than replaces the identity model.

## Risks / Trade-offs

- **Reusable arrangements can be selected for unsuitable rooms.** Mitigation: capacity/applicability validation in preview and again under locks during session save/publication.
- **Current material snapshots are incomplete.** Mitigation: forward backfill from retained profile and assignment facts, preserve ambiguous rows as legacy evidence, and never fabricate missing historical ordering.
- **Assignment ordering can change Set distribution.** Mitigation: define and persist one deterministic assignment order before materializing allocations; hash the ordered seat manifest.
- **Applicant Number can be unreadable or duplicated.** Mitigation: bounded exception review with explicit staff matching; no handwriting/birthdate inference.
- **QR can be photocopied.** Mitigation: truthful duplicate/lifecycle detection and retained physical-paper controls; do not claim anti-copy proof.
- **Seat relocation after materials are distributed can contradict the physical Booklet.** Mitigation: freeze the scoring seat at submission and prohibit silent key recalculation after start; exceptional material correction requires a separate future policy rather than an overwrite.
- **Removing assignment Set pins can break existing capture projections.** Mitigation: staged dual-read comparison, backfill, focused parity tests, then clean removal of the legacy authority.
- **Multiple active OMR OpenSpecs overlap ownership.** Mitigation: before application code begins, reconcile/park older OMR changes and make this change the sole implementation owner for seating/material resolution; retain their physical evidence as read-only input.
