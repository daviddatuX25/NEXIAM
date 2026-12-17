# Implementation Contract: Consultation Delivery, Print, and Online Cohesion

**Owning OpenSpec**: `consultation-delivery-print-and-online-cohesion`  
**Target Runtime**: `system/`  
**Status**: APPROVED BASELINE — READY FOR SLICE IMPLEMENTATION

---

## 1. Architectural Scope and Authority Split

| Domain / Subsystem | Owning Capability | Responsible Slices | Prohibited Mutations |
|---|---|---|---|
| **Document Authority & Snapshot** | `guidance.results.prepare` | P1 | Live calculation during rendering; mutating finalized score rows |
| **Physical Print Receipts** | `guidance.results.release` | P1, P2 | Auto-marking on PDF download/generation; deleting historical receipts |
| **Multi-Channel Delivery** | `guidance.results.release` | P1, P3, P6 | Direct email attachments; physical delivery without confirmed print + consultation |
| **Setup Consultation Policy** | `guidance.consultation.plan` | P3, P6 | Mass-converting F2F bookings; applicant-selected medium; new exception CRUD |
| **Release Day Clinical Decisions** | `guidance.consultation.decide` | P3, §10 founder amendment | Physical handover attestation in the decision modal; confirmed F2F portal-copy issuance is an after-commit side effect |
| **Online Encounters & Media Adapter** | Pinned Counselor Duty | P3, P5 | Anonymous Jitsi joins; auto-consulting on disconnect; empty JWT tokens |
| **Notifications & Event Identity** | Workflow-owned | P4 | Emitting paper ready without print receipt; appointment notice claiming paper readiness |
| **AI Assistant Schemas (@2)** | Assistant Gateway | P7 | Model mutation of clinical decisions, media controls, print receipts, or exceptions |

---

## 2. Minimal Shared Interface Contracts

### 2.1 Document Snapshot, Pointer, and Manifest (P1 / P2)

```php
namespace App\ResultSheet\Contracts;

use App\Models\Admission\AdmissionAttempt;
use App\Models\ResultSheet\ResultDocument;
use App\Models\User;

interface ResultDocumentAuthorityInterface
{
    /**
     * Prepares an immutable snapshot of all applicant-safe result variables.
     * Updates attempt->current_result_document_id under attempt lock.
     */
    public function prepareDocumentSnapshot(
        AdmissionAttempt $attempt,
        User $actor,
        string $idempotencyKey
    ): ResultDocument;

    /**
     * Resolves the canonical readiness predicate for an attempt.
     */
    public function getResultReadiness(AdmissionAttempt $attempt): AttemptResultReadinessDto;
}
```

**`AttemptResultReadinessDto` shape**:
```php
readonly class AttemptResultReadinessDto
{
    public function __construct(
        public string $attemptId,
        public ?string $currentDocumentId,
        public int $documentVersion,
        public bool $isGradingFinalized,
        public bool $isDocumentPrepared,
        public bool $isPhysicalPrintConfirmed,
        public array $issuedChannels, // e.g. ['portal']
        public bool $isDecisionEligible,
    ) {}
}
```

**`result_documents.artifact_manifest` JSON schema**:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "properties": {
    "pdf": {
      "type": "object",
      "properties": {
        "path": { "type": "string" },
        "size": { "type": "integer" },
        "sha256": { "type": "string", "pattern": "^[a-f0-9]{64}$" },
        "status": { "type": "string", "enum": ["pending", "ready", "failed"] },
        "generated_at": { "type": "string", "format": "date-time" }
      },
      "required": ["path", "size", "sha256", "status"]
    }
  }
}
```

### 2.2 Physical Print Receipt (P1 / P2)

```php
namespace App\ResultSheet\Contracts;

use App\Models\ResultSheet\ResultDocument;
use App\Models\ResultSheet\ResultDocumentPrintReceipt;
use App\Models\User;

interface PhysicalPrintReceiptInterface
{
    public function confirmPrint(
        ResultDocument $document,
        User $actor,
        string $idempotencyKey,
        ?string $jobItemId = null
    ): ResultDocumentPrintReceipt;

    public function correctPrintConfirmation(
        ResultDocumentPrintReceipt $receipt,
        User $actor,
        string $reason,
        string $idempotencyKey
    ): ResultDocumentPrintReceipt;
}
```

### 2.3 Result Delivery Ledger (P1 / P3)

```php
namespace App\Release\Contracts;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Release\ResultRelease;
use App\Models\User;

interface ResultDeliveryLedgerInterface
{
    /**
     * Issues an official result document via an explicit channel.
     * Channels: 'physical', 'portal', 'email'.
     */
    public function deliver(
        AdmissionAttempt $attempt,
        string $channel,
        User $actor,
        string $idempotencyKey,
        ?string $printReceiptId = null,
        ?string $consultationEncounterId = null
    ): ResultRelease;

    public function retract(
        ResultRelease $release,
        User $actor,
        string $reason,
        string $idempotencyKey
    ): ResultRelease;
}
```

### 2.4 Cycle Policy Modes and Explicit Start (P3)

Existing policy model/action remain the only Setup policy path. Persist versioned `normal_method` (Online default) and `allow_online_exceptions`. F2F allows online only with its optional flag; Online always permits explicit eligible Start subject to real media readiness. The unsaved default has version zero without GET writes. Existing bookings/F2F decisions and historical exception records remain independent.

### 2.5 Online Consultation Encounter & Jitsi Adapter (P3 / P5)

```php
namespace App\Consultation\Contracts;

use App\Models\Consultation\ConsultationEncounter;
use App\Models\User;

interface OnlineConsultationMediaAdapterInterface
{
    /**
     * Issues a signed, short-lived Jitsi JWT. allow_empty_token=false.
     */
    public function issueMediaToken(
        ConsultationEncounter $encounter,
        User $user,
        string $role // 'moderator' | 'participant'
    ): string;

    /**
     * Verifies admission request from Prosody media server.
     */
    public function verifyServiceAdmission(
        string $roomName,
        string $jwtToken
    ): ServiceAdmissionResultDto;

    /**
     * Synchronously calls Prosody/Jitsi close adapter to terminate room occupants.
     */
    public function closeRoomOccupants(
        ConsultationEncounter $encounter,
        string $requestId
    ): bool;
}
```

**`ServiceAdmissionResultDto` shape**:
```php
readonly class ServiceAdmissionResultDto
{
    public function __construct(
        public bool $admitted,
        public ?string $reason = null, // 'ok', 'encounter_closed', 'policy_off', 'generation_mismatch'
        public ?string $assignedRole = null,
    ) {}
}
```

### 2.6 Notification Event Payloads and Validity Callbacks (P4)

**Event Names**:
- `consultation.appointment_confirmed.v1`
- `consultation.appointment_changed.v1`
- `consultation.appointment_cancelled.v1`
- `consultation.reminder.v1`
- `consultation.direct_invited.v1`
- `result.paper_ready.v1`
- `result.digital_issued.v1`

**Canonical Event Payload Structure**:
```json
{
  "event": "consultation.appointment_confirmed.v1",
  "version": 1,
  "occurred_at": "2026-10-04T12:00:00Z",
  "institution_id": "9d4f7c20-...",
  "academic_cycle_id": "9d4f7c21-...",
  "attempt_id": "9d4f7c22-...",
  "recipient_identity_id": "9d4f7c23-...",
  "idempotency_key": "9d4f7c24-...",
  "data": {
    "session_id": "9d4f7c25-...",
    "assignment_id": "9d4f7c26-...",
    "schedule_generation": 2,
    "medium": "f2f",
    "scheduled_start": "2026-10-10T09:00:00Z",
    "scheduled_end": "2026-10-10T10:00:00Z",
    "venue_name": "Guidance Center Room 101"
  }
}
```

### 2.7 Online/F2F Policy and Explicit Start (revised shared interface)

Reuse existing policy model/action/controller/page. Migrate all `online_enabled` callers and drop that obsolete column only after mapping prior true to Online/false and prior false to F2F/false. Historical exception rows remain untouched and never authorize calls.

Setup GET `/setup/consultation-policy` returns:

{
  "policy": {
    "normal_method": "online",
    "allow_online_exceptions": false,
    "version": 0,
    "media_ready": false,
    "media_unavailable_reason": "Safe actionable explanation"
  }
}

Update accepts `{ "academic_cycle_id": 123, "normal_method": "online", "allow_online_exceptions": false, "expected_version": 0 }`. It uses scoped planning authority and optimistic versioning. Either mode saves while media is unavailable; mode changes create no encounter, booking-change notice, or result issuance. Online normalizes its hidden F2F-only flag to false.

Explicit Start accepts an idempotency key and freshly validates effective mode permission, actor/scope, eligible current document, and active same-cycle booking when scheduled. Direct starts use bounded TTL. Pin counselor/document/path/window and current policy version (zero for the unsaved default). Missing legacy snapshot fields remain denied; numeric zero is not interchangeable with historical null. Reply remains `{encounter_id,url,status}`. Durable invitation follows only successful commit.

Media-ready requires authenticated nonce health, actual installed admission/lobby/control hooks, and positively verified callback freshness; URL/key strings alone are insufficient. Unavailable Start returns 422 with no encounter/notice. F2F without exceptions fences new Start/token/admission and commits closure before actual room control. Disconnect remains pending until exact-room acknowledgment; no mock or unconditional ready override may certify media.
---

## 3. Global Concurrency and Locking Discipline

All write operations MUST adhere to the following lock acquisition sequence:

```text
1. AssignmentPlanningMutex::DOMAIN_CONSULTATION for academic_cycle_id
   ├── Required by: existing consultation reservation and session completion paths; no exception reconfiguration command
2. consultation_sessions (locked in ascending ID order: lockForUpdate)
3. admission_attempts (locked in ascending ID order: lockForUpdate)
4. consultation_assignments / consultation_encounters (locked in ascending ID order)
5. result_documents / result_document_print_receipts / result_releases
6. Downstream program pool / quota / referral locks (via existing mutexes)
```

**Strict Invariants**:
- Never acquire `AssignmentPlanningMutex` AFTER locking an `AdmissionAttempt` or `ConsultationSession`.
- Attempt-only operations (direct consultation triage, print confirmation, handover) acquire only the attempt root lock and downstream entities in ascending ID order.
- Every mutating command requires an `idempotency_key` (UUID v4) and commits audit atomically.

---

## 4. Ordinary Face-to-Face Immutability Declaration (REV-2.1-05)

Existing F2F pages/forms/modal MUST preserve their current layout, field contract, and five-card decision behavior. Their only new affordances are a subtle Setup link and conditional explicit Start online consultation action where applicable. Do not add a routine medium selector, handover input, host picker, or media panel.

**Server-Side Resolution**:
- `RecordConsultationDecision` retains ordinary F2F behavior and does not resolve online from the policy toggle or legacy exception rows.
- It atomically creates/links the internal F2F encounter without a user-visible start/admit/end sequence.
- An online outcome may only attach to an existing encounter created by the explicit online-start command.
- Handover attestation remains exclusively on the result-delivery surface, not in the decision modal.

---

## 5. Downstream Decoupling Contract

- **`SetGuidanceProgramPool`**:
  Replace `$attempt->isResultReleased()` check with:
  `$attempt->isAccepted() && AttemptResultReadiness::isReady($attempt) && AttemptProgramFacts::isAdvised($attempt)`.
- **`OpenProgramFollowUp`**:
  Replace `$attempt->isResultReleased()` check with:
  `$attempt->isAccepted() && AttemptResultReadiness::isReady($attempt)`.
- **`ApplicantPortalProjection` & Download**:
  Applicant result softcopy download requires `ResultRelease::where('channel', 'portal')->where('result_document_id', $attempt->current_result_document_id)->exists()`.


## 6. Automatic F2F Portal Copy — Founder Amendment (2026-10-19)

After committed latest approve/modify/override/**refer** for a completed F2F encounter, enqueue exact decision/document-bound preparation and portal issuance. Refer is included by the founder-approved correction in `academic-referral-review-and-messaging-cohesion` design §13; Defer remains excluded. Use `DeliverResultAction::issuePortal` and the existing digital-issuance notice. Its receipt pins `consultation_decision_id` and `consultation_encounter_id`; mode online denotes digital access, not a change to the F2F encounter. No physical handover/print evidence is inferred. Referral review does not wait for asynchronous issuance, and successful delivery does not resolve the follow-up or grant clearance.

`App\Release\Support\ResultDocumentPdf` owns private stored-PDF readiness/integrity, exposing `isReady(ResultDocument): bool` and `read(ResultDocument): string`. `App\Applicant\Support\ApplicantResultAccess::forAttempt` owns read-only current portal access. HTTP downloads/printing and delayed digital notices reuse that boundary. Frozen payload/template generate the artifact once in the queue; live-template HTTP rendering is removed from applicant download. Pending work and errors are honest unavailable states. No GET-side issue/render, no automatic retraction revival, no mass historical backfill.

Email remains a notification channel independent of portal storage. Automatic issuance links My Results without adding raw attachments; configured online-release email functionality remains unchanged. Queue and delivery failures must not roll back the counselor's committed decision.

