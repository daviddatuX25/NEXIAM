# Design: Consultation Delivery, Print, and Online Cohesion

## Context

NEXIAM's consultation and result delivery pipeline currently conflates four distinct operational concepts:
1. **Document Preparation**: Generating a printable/deliverable result sheet from finalized assessment scores.
2. **Physical Printing**: Verifying that a physical paper copy was printed by authorized staff.
3. **Appointment Scheduling**: Booking an applicant for counseling (face-to-face or remote).
4. **Result Delivery (Issuance)**: Attributable disclosure/handover of the official result sheet across physical, portal, or email channels.

In the legacy application and early greenfield slices, these concepts were coupled into an overloaded `ResultRelease` record and an ambiguous `release_mode` setting:
- Staff could not print a physical result sheet without first "releasing" it.
- Online consultation was treated as a release prerequisite or required digital disclosure.
- Background document generation (`AssemblePrintJob` / `FillAndConvertJob`) stamped `result_printed_at`, treating server-side PDF compilation as proof that physical paper came out of a printer.
- The counseling decision modal was expected to collect delivery handover checkboxes, tangling clinical triage with clerical paper distribution.
- Notifications conflated appointment confirmation, sheet readiness, and score disclosure.

### Founder Decisions and Locked Architecture

1. **Preserve Ordinary F2F Counseling**: Existing daily queue, session Create/Edit, lookup, applicant workspace, and decision modal remain unchanged; no mass conversion is introduced.
2. **Online/F2F Policy Modes**: Setup edits versioned `normal_method` and `allow_online_exceptions` with `guidance.consultation.plan`. Online is the default without a saved policy (effective version zero) and for new rows. F2F permits an explicitly started online exception only when its optional checkbox is enabled; no reason, target, date, or capacity form is added. Historical exception rows are evidence only.
3. **Four Independent Axes**:
   - Medium: actual `f2f` vs explicitly started `online`; Online is the new policy preference default, not an automatic encounter producer.
   - Booking Path: `scheduled` vs `direct`.
   - Result Delivery Channel: `physical`, `portal`, `email` (can coexist for the same document).
   - Physical Print Confirmation: confirmed vs absent vs corrected.
4. **Physical Printing Decoupled from Release and Medium**: Staff can print an unreleased document, and staff can print an online candidate's document on demand without switching the consultation medium.
5. **No Release Prerequisite for Consultation**: Counselors record clinical decisions (`guidance.consultation.decide`) based on finalized assessment scores without requiring prior sheet release.
6. **No AI Mutation or Unauthenticated Media Access**: Assistant models cannot mutate consultation decisions, media controls, print receipts, or Setup exceptions. Jitsi rooms require strict signed JWTs (`allow_empty_token=false`) and server-side admission verification.

**Deployment deferral amendment:** A config-backed `ONLINE_CONSULTATION_ENABLED` override defaults false, independently of the persisted cycle policy and media health. Disabled means no new or resumed call access, not merely an unavailable button. Rollout must first ensure no old web/queue process can admit or start calls, then fence existing online encounters under the established cycle mutex and retry the existing authenticated room-close protocol until acknowledged. Recorded outcomes, cycle policies and result delivery remain intact. No switch-only claim of disconnect or automatic live rollout is permitted.

---

## Goals / Non-Goals

### Goals
- Establish `ResultDocument` as the immutable snapshot authority for printing and delivery, with current-document pointer on `AdmissionAttempt` and private artifact manifests.
- Introduce document-bound append-only physical print receipts (`result_document_print_receipts`) with staff attestation and correction tracking, decoupled from rendering jobs.
- Refactor `ResultRelease` into an attributable multi-channel delivery ledger (`physical`, `portal`, `email`), requiring current physical print confirmation and consultation decisions for physical handover.
 - Provide an explicit, scoped online encounter start for an eligible scheduled/direct applicant, with truthful media readiness and safe media closure.
- Introduce `schedule_generation` on consultation sessions and decouple appointment, paper-ready, and digital-issuance notification events.
- Decouple downstream admission/program pool gates (`SetGuidanceProgramPool`, `AttemptProgramFacts`) so unreleased consultations do not trigger transaction rollbacks.

### Non-Goals
- Redesigning the daily consultation queue, session list, direct lookup, applicant workspace, or five-card decision modal.
- Adding medium dropdowns or handover checkboxes to ordinary F2F forms.
- Public media hosting or unauthenticated Jitsi joins.
- Emailing raw score attachments (authenticated portal links are used).
- Automated AI consultation decisions, media controls, or exception generation.
- Treating document downloads, PDF renders, or browser print dialog triggers as physical print confirmation.

---

## Decisions

### 1. Four Independent Axes and Truthful Operational Separation

The pipeline separates medium, booking path, delivery channel, and print confirmation into orthogonal concerns:

| Fact | Meaning | Never Implies |
|---|---|---|
| **Prepared** | Immutable `ResultDocument` snapshot exists for finalized grading | Printed, delivered, scheduled, consulted |
| **Generated** | PDF/DOCX artifact produced by background queue | Physical printing or delivery |
| **Printed** | Authorized staff confirmed physical print receipt | Applicant received it; result released |
| **Delivered / Released** | Attributable issuance via specific channel (`physical`, `portal`, `email`) | Prerequisite for printing, scheduling, or counseling |
| **Scheduled** | Applicant has valid consultation session assignment | Result released, printed, or consulted |
| **Consulted** | Counselor recorded clinical outcome (`guidance.consultation.decide`) | Paper handed over; call disconnected cleanly |

### 2. Document Authority and Frozen Snapshot Lifecycle

- **Snapshot at Preparation**: When staff executes `PrepareResultDocument`, the system captures the entire applicant-safe template payload (applicant identity, score rows, converted ratings, aptitude constructs/labels, recommendation provenance, approved printable notes) along with template source content, template version, and SHA-256 digest into `ResultDocument`. Rendering reads only this frozen record, never live attempt scores.
- **Current Document Pointer**: `admission_attempts.current_result_document_id` points to the active official document. Any score revision or template update creates a successor `ResultDocument` referencing the predecessor ID and updates the pointer under the attempt root lock.
- **Artifact Manifest**: `result_documents.artifact_manifest` tracks generated assets:
  ```json
  {
    "pdf": {
      "path": "results/2026/01/attempt_123_v1.pdf",
      "size": 145020,
      "sha256": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855",
      "status": "ready",
      "generated_at": "2026-10-04T10:00:00Z"
    }
  }
  ```
  Only artifacts marked `ready` can be served. Raw HTML or uncompiled previews are rejected for delivery downloads.

### 3. Physical Print Receipts and Decoupled Manufacturing

- **Append-Only Receipts**: Physical printing creates a row in `result_document_print_receipts`:
  - `id`: UUID.
  - `admission_attempt_id`: FK.
  - `result_document_id`: FK.
  - `actor_id`: FK to staff.
  - `confirmed_at`: Timestamp.
  - `idempotency_key`: Client-supplied unique token.
  - `job_item_id`: Optional FK to manufacturing print job item.
  - `is_corrected`: Boolean (default false).
  - `correction_reason`: Nullable string.
  - `corrected_by_actor_id`: Nullable FK.
  - `corrected_at`: Nullable timestamp.
- **Manufacturing Independence**: Neither `AssemblePrintJob`, `FillAndConvertJob`, document download, nor browser print dialog triggers create print receipts.
- **Correction**: Marking a document unprinted appends correction metadata rather than deleting the receipt. A successor document automatically invalidates predecessor receipts from serving as current print evidence.

### 4. Multi-Channel Result Delivery Ledger (`ResultRelease`)

- **Schema Refactoring**: `result_releases` is refactored into an attributable multi-channel ledger:
  - `channel`: Enum (`physical`, `portal`, `email`).
  - `admission_attempt_id`: FK.
  - `result_document_id`: FK.
  - `released_by_actor_id`: FK.
  - `released_at`: Timestamp.
  - `idempotency_key`: Client-supplied token.
  - `print_receipt_id`: Nullable FK (mandatory for `physical`).
  - `consultation_encounter_id`: Nullable FK (mandatory for `physical`).
  - `retracted_at`: Nullable timestamp.
  - `retraction_reason`: Nullable string.
  - `retracted_by_actor_id`: Nullable FK.
  - Partial Unique Index: `UNIQUE (admission_attempt_id, result_document_id, channel) WHERE retracted_at IS NULL`.
- **Physical Delivery Attestation**: Handover attestation is recorded on the result-sheet delivery interface (`POST /release/{attempt}/handover` or `channel=physical`), requiring:
  1. Current confirmed physical print receipt.
  2. Recorded consultation decision receipt.
  3. Explicit staff attestation.
- **Portal Delivery**: `channel=portal` enables applicant downloads via `GET /applicant/results/{document}/download/{format}`. Issuance is distinct from proof of applicant download. Retraction revokes future downloads without altering physical handover history.

### 5. Setup Consultation Modes and F2F Exception Permission

- Existing policy model/action/controller/page persist and expose `normal_method`, `allow_online_exceptions`, `version`, `media_ready`, and `media_unavailable_reason`. Effective permission is Online OR (F2F AND exceptions allowed).
- Optimistic version/scoped authorization is unchanged. Either mode may be saved while media is unavailable. Settings never create encounters, convert existing bookings, issue results, or send applicant notices.
- `ConsultationOnlineException` rows and their existing storage are retained as historical evidence only. New policy resolution, booking, start, token, and admission paths do not consult those exception rows. There is no exception authoring/revocation, target selection, reason, interval, host, or capacity UI.
- F2F schedule Create/Edit, room capacity, queue and roster remain unchanged and contain no online call CTA. Only the applicant detail has a subtle conditional online Start/Open affordance; exception mode stays secondary to ordinary Record Consultation. Reuse the existing `newIdempotencyKey` helper for LAN/non-secure browser contexts; no global crypto polyfill or mandatory reason form is introduced.

### 6. Explicit Online Starts and Media Security

- `POST /consultation/applicants/{attempt}/online/start` remains the only explicit scoped/idempotent Start. It freshly checks effective mode permission, actor, eligible current document, and same-cycle current booking when scheduled; direct starts use bounded TTL. The caller does not supply host, reason, interval, or capacity.
- The server pins the acting authorized counselor as host and snapshots policy version, document, and booking path. Its response is `{encounter_id, url, status}`. A direct online invitation notice is dispatched only after successful encounter creation; a failed start emits no invite/result notice.
- Media readiness is separate from policy. It is true only when configuration and audited admission/control prerequisites are positively verified. A non-empty URL or signing key is not proof. When unavailable, Setup exposes a safe reason, the Start action is disabled, and the server rejects start with HTTP 422. F2F remains usable.
- Signed tokens and service admission recheck live policy, encounter, participant, current window and authorization; empty/anonymous tokens are denied. A GET/render never creates encounter or token state.
- Explicit close or selecting F2F without exceptions commits access fencing first, then requests actual authenticated termination. Disconnect stays pending until positively acknowledged; disconnect alone never records an outcome.

#### Encounter lifecycle and media boundary

- Lifecycle remains `invited` -> `waiting` -> `in_progress` -> `outcome_recorded` -> `closed_with_outcome`, with `closed_without_outcome` for cancellation or ending without discussion/outcome. Media presence/disconnect never records consultation.
- The explicit start command binds the acting authorized counselor, attempt, current document, optional active same-cycle assignment/session, booking path, policy version, and bounded window. Scheduled window comes from the booking; direct TTL comes from server configuration.
- Token issuance and media admission use signed, short-lived credentials and fresh server authorization. The intended private admission/control capability must be audited as operational before `media_ready` can be true. Current media integration gaps remain blockers; nonempty config alone is not evidence.
- Closing/off policy first fences future admission and token issuance. Media-close status remains pending until actual termination is acknowledged; a missing/unavailable control service cannot be represented as disconnected.

### 7. Schedule Event Identity and Decoupled Notification Architecture

- **Schedule Generation**: `schedule_generation` integer on `consultation_sessions` and `consultation_assignments`. Incremented on schedule-altering changes (times, medium, counselor, capacity, publication).
- **Decoupled Canonical Events**:
  - `consultation.appointment_confirmed.v1`: Emitted on booking confirmation.
  - `consultation.appointment_changed.v1`: Emitted on schedule modifications.
  - `consultation.appointment_cancelled.v1`: Emitted on assignment cancellation.
  - `consultation.reminder.v1`: Emitted before scheduled session window.
  - `consultation.direct_invited.v1`: Emitted on direct consultation invitation.
  - `result.paper_ready.v1`: Emitted on first physical print confirmation of current document.
  - `result.digital_issued.v1`: Emitted on portal channel release (contains secure portal link, no email attachment).
- **Worker Business Validity**: The notification worker suppresses deliveries if target assignment was cancelled, document was superseded, print receipt was corrected, or portal release was retracted.

### 8. Nested Release Gates and Admission Boundaries

- **Gate Decoupling**: Replaces `isResultReleased` checks in `RecordConsultationDecision` and `SetGuidanceProgramPool` with:
  `is_accepted` AND `has_current_finalized_result` AND `has_latest_advised_decision`.
- **Downstream Preservation**: Portal sheet download requires `channel=portal` release. Enrollment stamping (`StampAttemptEnrolling`, `EnrollmentStampingEvaluator`) and Program Head protected projections retain their approved prerequisites.

---

## Concurrency and Locking Discipline

All write operations follow a strict global lock hierarchy to prevent deadlocks:

```text
1. AssignmentPlanningMutex::DOMAIN_CONSULTATION for academic_cycle_id
2. Participating consultation_sessions (locked in ascending ID order: lockForUpdate)
3. Participating admission_attempts (locked in ascending ID order: lockForUpdate)
4. consultation_assignments / consultation_encounters (locked in ascending ID order)
5. result_documents / print_receipts / result_releases
6. Downstream pool / quota / referral locks
```

- **Mutex Rules**:
  - `ReserveConsultationSlot` must acquire the consultation cycle mutex (REV-2.1-04).
  - Toggle updates and `CompleteConsultationSession` acquire the cycle mutex before scoped policy/session rows.
  - Attempt-only operations (direct consultation, print confirmation, handover) acquire attempt root locks in ascending order without session locks.
- **Idempotency**: All write requests require `idempotency_key` (UUID v4), bound to actor ID, target entity, and payload hash. Replays return the original receipt and HTTP 200 without side effects.

---

## Data Models, Schemas, and Migrations

### 1. `admission_attempts` (alter)
```sql
ALTER TABLE admission_attempts
  ADD COLUMN current_result_document_id UUID NULL REFERENCES result_documents(id) ON DELETE RESTRICT;
CREATE INDEX idx_admission_attempts_current_doc ON admission_attempts(current_result_document_id);
```

### 2. `result_documents` (alter / verify)
```sql
ALTER TABLE result_documents
  ADD COLUMN predecessor_document_id UUID NULL REFERENCES result_documents(id) ON DELETE SET NULL,
  ADD COLUMN template_digest VARCHAR(64) NOT NULL DEFAULT '',
  ADD COLUMN artifact_manifest JSONB NOT NULL DEFAULT '{}'::jsonb;
CREATE INDEX idx_result_documents_predecessor ON result_documents(predecessor_document_id);
```

### 3. `result_document_print_receipts` (new)
```sql
CREATE TABLE result_document_print_receipts (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  admission_attempt_id UUID NOT NULL REFERENCES admission_attempts(id) ON DELETE CASCADE,
  result_document_id UUID NOT NULL REFERENCES result_documents(id) ON DELETE RESTRICT,
  actor_id UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  confirmed_at TIMESTAMPTZ NOT NULL,
  job_item_id UUID NULL REFERENCES print_job_items(id) ON DELETE SET NULL,
  idempotency_key VARCHAR(64) NOT NULL,
  is_corrected BOOLEAN NOT NULL DEFAULT FALSE,
  correction_reason TEXT NULL,
  corrected_by_actor_id UUID NULL REFERENCES users(id) ON DELETE RESTRICT,
  corrected_at TIMESTAMPTZ NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_print_receipt_idempotency UNIQUE(actor_id, idempotency_key)
);
CREATE INDEX idx_print_receipts_attempt_doc ON result_document_print_receipts(admission_attempt_id, result_document_id);
CREATE INDEX idx_print_receipts_current_valid ON result_document_print_receipts(result_document_id) WHERE is_corrected IS FALSE;
```

### 4. `result_releases` (alter)
```sql
ALTER TABLE result_releases
  ADD COLUMN channel VARCHAR(32) NOT NULL DEFAULT 'physical',
  ADD COLUMN result_document_id UUID NULL REFERENCES result_documents(id) ON DELETE RESTRICT,
  ADD COLUMN print_receipt_id UUID NULL REFERENCES result_document_print_receipts(id) ON DELETE SET NULL,
  ADD COLUMN consultation_encounter_id UUID NULL REFERENCES consultation_encounters(id) ON DELETE SET NULL,
  ADD COLUMN idempotency_key VARCHAR(64) NOT NULL DEFAULT '',
  ADD COLUMN retracted_at TIMESTAMPTZ NULL,
  ADD COLUMN retraction_reason TEXT NULL,
  ADD COLUMN retracted_by_actor_id UUID NULL REFERENCES users(id) ON DELETE RESTRICT;

CREATE UNIQUE INDEX uq_result_releases_channel_active
  ON result_releases (admission_attempt_id, result_document_id, channel)
  WHERE retracted_at IS NULL;
```

### 5. Existing `ConsultationPolicy` storage
Keep policy storage/history. Add `allow_online_exceptions`; map existing enabled values to Online/false and disabled values to F2F/false, then drop obsolete `online_enabled` after migrating all callers. New database/model defaults are Online/false. Historical exception rows remain intact. No table reset, invented configured actor, or fabricated context backfill is permitted.

### 6. Existing `ConsultationOnlineException` storage (historical only)
Keep existing rows unchanged and available to historical audit/reporting. No active lookup, new CRUD, mutation, or authorization decision in this cut may rely on the table.

### 7. `consultation_encounters` (new)
```sql
CREATE TABLE consultation_encounters (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  academic_cycle_id UUID NOT NULL REFERENCES academic_cycles(id) ON DELETE CASCADE,
  admission_attempt_id UUID NOT NULL REFERENCES admission_attempts(id) ON DELETE CASCADE,
  consultation_assignment_id UUID NULL REFERENCES consultation_assignments(id) ON DELETE SET NULL,
  consultation_session_id UUID NULL REFERENCES consultation_sessions(id) ON DELETE SET NULL,
  counselor_user_id UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  medium VARCHAR(16) NOT NULL, -- 'f2f' or 'online'
  policy_version INTEGER NOT NULL,
  state VARCHAR(32) NOT NULL DEFAULT 'invited',
  jitsi_room_name VARCHAR(128) NULL,
  admitted_at TIMESTAMPTZ NULL,
  outcome_recorded_at TIMESTAMPTZ NULL,
  closed_at TIMESTAMPTZ NULL,
  close_reason VARCHAR(64) NULL,
  media_close_status VARCHAR(32) NOT NULL DEFAULT 'none', -- 'none', 'pending', 'acknowledged', 'failed'
  media_close_request_id VARCHAR(64) NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_consultation_encounters_attempt ON consultation_encounters(admission_attempt_id);
CREATE INDEX idx_consultation_encounters_session ON consultation_encounters(consultation_session_id);
```

### 8. `consultation_sessions` & `consultation_assignments` (alter)
```sql
ALTER TABLE consultation_sessions
  ADD COLUMN schedule_generation INTEGER NOT NULL DEFAULT 1;

ALTER TABLE consultation_assignments
  ADD COLUMN schedule_generation INTEGER NOT NULL DEFAULT 1;
```

---

## Action APIs and FormRequest Schemas

### 1. Print & Delivery Actions

- **`RequestResultSheetPrint`**
  - FormRequest: `RequestResultSheetPrintRequest`
  - Body: `{ "document_ids": ["uuid", ...], "copies": 1, "idempotency_key": "uuid" }`
  - Gate: `guidance.results.release`
  - Validates document IDs exist, are current for their attempts, and have frozen snapshots. Enqueues manufacturing print job without marking physically printed.

- **`MarkResultSheetsPrinted`**
  - FormRequest: `MarkResultSheetsPrintedRequest`
  - Body: `{ "document_ids": ["uuid", ...], "operation": "confirm" | "correct", "reason": "string (mandatory if correct)", "idempotency_key": "uuid" }`
  - Gate: `guidance.results.release`
  - Replay-safe. Appends `result_document_print_receipts`. Triggers `result.paper_ready.v1` for first confirmation.

- **`DeliverResult`**
  - FormRequest: `DeliverResultRequest`
  - Body: `{ "channel": "physical" | "portal" | "email", "result_document_id": "uuid", "idempotency_key": "uuid" }`
  - Gate: `guidance.results.release`
  - If `physical`: checks current print receipt + consultation decision + staff handover attestation. Creates `ResultRelease`.
  - If `portal`: checks artifact ready in manifest. Creates `ResultRelease`, enqueues `result.digital_issued.v1`.

- **`RetractResultDelivery`**
  - FormRequest: `RetractResultDeliveryRequest`
  - Body: `{ "release_id": "uuid", "reason": "string", "idempotency_key": "uuid" }`
  - Gate: `guidance.results.release`
  - Sets `retracted_at`, preserves history, revokes portal download access.

### 2. Setup Consultation Mode and Explicit Start

- Existing policy update accepts `academic_cycle_id`, `normal_method`, `allow_online_exceptions`, and `expected_version`; increments version under scoped `guidance.consultation.plan` authority. Online mode stores the F2F-only flag as false.
- Existing `ConsultationOnlineException` rows remain historical only. No create/revoke/reconfigure command, target resolver, interval/host/capacity field, or manual reason is introduced.
- Online start is the explicit `POST /consultation/applicants/{attempt}/online/start` command specified in `IMPLEMENTATION-CONTRACT.md` §2.7. No inferred route controller/action class name is prescribed here; adapt the actual owning backend route/action.

### 3. Consultation Decisions and Online Media

- `RecordConsultationDecision` preserves the existing five-card request contract and `guidance.consultation.decide` authorization. It records normal F2F server-side; an online outcome requires the explicit encounter.
- Token/admission/close routes and implementation classes must be aligned to inspected existing route/service owners. Do not assume route/controller names from this design. Every media operation rechecks policy On, active encounter, actor/participant and bounded window.
---

## Route/API Boundary

```text
GET  /setup/consultation-policy
POST /consultation/applicants/{attempt}/online/start
```

The Setup write payload and online-start response are specified in `IMPLEMENTATION-CONTRACT.md` §2.7. Shared route definitions remain with the backend route owner. Do not add exception CRUD routes or assume new controller/action filenames. Any existing token/admission/close routes must be audited in place before changes.

---

## Risks and Trade-offs

| Risk | Mitigation |
|---|---|
| Concurrent session reconfiguration vs applicant slot booking | All booking and session edits acquire `AssignmentPlanningMutex::DOMAIN_CONSULTATION` for the cycle root. |
| Counselor disconnects mid-call; applicant left stranded | Encounter records disconnection presence but never auto-records an outcome. Reconnection returns applicant to lobby; counselor re-admits. |
| Stale PDF served after score correction | Attempt's `current_result_document_id` updates atomically under lock. Delivery queries verify pointer against document ID; mismatched IDs fail with 409 Conflict. |
| Inadvertent physical print marking | Confirmation requires explicit staff action. Accidental confirmations are reversible via print correction commands that append audited correction evidence. |
| Media server (Jitsi/Prosody) outage | Private admission endpoint fails closed. Ordinary F2F consultation continues without interruption; media outage cannot block F2F counseling. |
| Media close service unavailable | Access is fenced first; retain a truthful pending state until authenticated control acknowledgement. Never report disconnected or mark media ready from configuration alone. |

## 15. Founder-approved automatic F2F portal copy (2026-10-19)

Owner: this change §10 only; broader reopened tasks remain open. After latest approve/modify/override F2F outcome commits, provide an authenticated downloadable copy through the existing portal issuance ledger. Bind exact decision/encounter/document/counselor; use the existing release authority, after-commit queue and digital-issuance notices. Never fabricate print or physical handover. Ordinary F2F modal/layout and online media policy stay unchanged. This explicitly amends earlier “decisions never issue results” wording for the portal-copy side effect alone.

The immutable prepared payload/template and private PDF manifest remain authority. If pending, render frozen input asynchronously; do not regenerate from live applicant scores on HTTP download. Preserve current-document and latest-decision fences, actor authority, idempotency, transaction rollback and audited retraction. Serving the PDF verifies stored bytes and uses attachment for download / inline for print. Pending/error states must not say scoring is incomplete after the encounter is complete. Reads never generate or publish; historical approved records require an explicit named reconciliation action.

The existing `result.digital_issued.v1` event is the availability notice with an authenticated My Results link; mail delivery failure cannot revoke an otherwise available portal artifact. No new mail provider/path or public storage URL, no raw attachment added by this automation. Existing authored online-release mail remains independently configured and unchanged. Delayed notices use the same current-result boundary as applicant access.


## 16. Applicant Release Day Reliability and Decision Awareness (2026-10-19)

The reported 500 is a lost `ConsultationEncounter` import in `ApplicantReleaseDayController`; repair the dependency and cover every route branch rather than catch/suppress the exception. Page status must distinguish actual available PDF from navigation to a pending/unavailable status page. Appointment and approved completion remain independently derived, newest defer/refer supersedes an older approval, and expired/unready online encounters cannot produce an actionable join link. Keep the existing applicant page layout and vocabulary.

Every committed recorded decision gets a required, generic own-applicant in-app Release Day update through existing durable notifications. Pin decision/attempt/identity/institution/cycle, dedupe one occurrence per decision, write within the decision transaction and enqueue after commit using existing recovery. Latest-generation validity controls queued and projected visibility. No private notes, scores, clinical rationale or referral content in previews; link authenticated Release Day for next steps. No new email event or settings: existing portal-PDF availability mail remains separate and must not delay decision awareness. Replayed or rolled-back commands create no duplicate/phantom update. Empty/held/complete/pending/withdrawn/expired/foreign states are bounded acceptance; do not claim unrelated applicant routes are universally verified.


## 17. Honest Program Recommendation and Choice (2026-10-19)

Counselor approval, a saved Guidance program pool/default and applicant acknowledgement are different evidence. Preserve D-090: no automatic acknowledgement or invented alternatives. Existing `SetGuidanceProgramPool` and applicant selection/transfer/acknowledgement/cancel Actions retain quota and history authority; the UI must reflect their actual readiness rather than offer mutations before result release/confirmed advice or after a freeze.

One recorded option shows its recommendation/current confirmation state, without an empty Choose another program card. Multiple current effective options show actual alternatives; no-pool state explains that Guidance has not recorded a recommendation rather than inferring one from intake P1. Do not claim PH clearance from a Guidance source or say no action is needed while explicit confirmation is still pending. Existing result-publication and approved-decision gates stay distinct from actual PDF bytes; the choice guard is not silently replaced by the download gate.

Preserve the current decision modal/outcome and posted field contract. Make the existing optional alternatives control discoverable near the primary recommendation, before the long catalog/notes. Add creates an unselected row requiring deliberate staff choice; incomplete rows block save instead of silently granting an arbitrary catalog option. Reopening an existing pool retains its recorded primary/options and cannot silently wipe alternatives. Changes append through the ordinary pool Action; merely viewing/opening the modal writes nothing. Named historical gaps remain evidence and require attributable recovery, not guessed placement.

