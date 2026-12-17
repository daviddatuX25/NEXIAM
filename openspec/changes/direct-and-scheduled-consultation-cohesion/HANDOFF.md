# Handoff: Direct and Scheduled Consultation Cohesion with Academic Department Referral

## Demo Credentials & Staff Logins

| Persona / Role | Email | Password | Primary Entry Route | Scope & Capabilities |
|---|---|---|---|---|
| **Guidance Counselor (Lead)** | `guidance.counselor@nexiam.test` | `password` | `http://localhost:18000/consultation` | Full Stage 6 Consultation Authority (`guidance.consultation.decide`, `guidance.consultation.plan`), Direct Walk-in Consultation modal, search/scan hub, Advisory Workspace, and Department Referral dispatch. |
| **Academic Program Head (BSN)** | `program.head.bsn@nexiam.test` | `password` | `http://localhost:18000/staff/programs/BSN` | Department Quota Management (`program.quota.manage`), Candidate Follow-up Resolution (`program.head.follow_up.resolve`), and Protected Admission Record review for Nursing. |
| **College Dean (Multi-Program)** | `program.head.bsn@nexiam.test` (with assigned codes) | `password` | `http://localhost:18000/staff/programs` | Multi-Program Quotas and Follow-up Review across all programs in their college (e.g. CAS: BSIT, BSCS, BLIS). |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | `password` | `http://localhost:18000/registrar/enrollment-eligibility` | Stage 7 Downstream Eligibility verification and enrollment stamping for cleared/advised examinees. |
| **Test Administrator (TA)** | `testadmin@nexiam.test` | `password` | `http://localhost:18000/consultation/sessions` | Stage 6a Scheduling, slot distribution, session management. |

---

## Terminology Compliance

- **No Prohibited Terms:** Scanned all modified files. Zero occurrences of the legacy terminology.
- Uses **"Consultation"**, **"Counselling"**, **"Advisory Workspace"**, and **"Department Referral"**.

---

## Recreate & Verification Steps

1. **Database Reset & Seed:**
   ```bash
   docker compose exec app php artisan migrate:fresh --seed
   ```
2. **Accessing Direct Consultation & Walk-in Advising:**
   - Log in as `guidance.counselor@nexiam.test` / `password`.
   - Navigate to `/consultation`.
   - Observe the **Examinee Lookup & Direct Walk-in Intake** card immediately above Today's Schedule.
   - Type applicant reference or name in the search input (e.g. `Pedro` or `APP-2026-00014`).
   - Observe matching candidates rendered **immediately below the search input** with live readiness badges (`Ready for Consultation`, `Needs Result Sheet Print`, `Awaiting Scores`, `Already Advised`).
   - Alternatively, use the **fixed bottom quick-action dock** (`Scan Examinee QR` or `Direct Walk-in Search`) to scan physical answer sheets or jump to search without losing sight of navigation or notifications.
   - Click **"Start Consultation"** to open the candidate's workspace at `/consultation/applicants/{attempt}`.
3. **Referring a Candidate to a Department Head / Dean:**
     - On the advisory workspace, review score profile and AI benchmark recommendations.
     - Click **"Record Consultation"** in the header.
     - For approval (`approve`, `modify`, `override`), select the **Advised Degree Program** directly from the institutional program dropdown (pre-selected to applicant preference) to atomically record decision and program endorsement.
     - For referral (`refer`), select **"Refer to Academic Department Head / Dean"**, choose the target degree program from the program dropdown, and enter the referral rationale.
     - Click **"Save Decision"**.
     - In the **Recommended Degree Programs** section, view or revise primary and alternate degree recommendations using institutional program dropdowns (replacing legacy free-text program codes).
4. **Program Head / Dean Review & Resolution:**
   - Sign in as `program.head.bsn@nexiam.test` / `password`.
   - Open `/staff/programs/BSN`.
   - Click the **"Follow-up"** tab. The referred candidate is listed with their score summary and referral reason.
   - Click **"Resolve"**:
     - **Clear / Approve (`cleared_by_ph`):** Confirms Program Head clearance and marks the attempt advised. In-pool clearance may append a separate selection while preserving the existing student receipt; during enrolling it does not transfer/create a second quota commitment. The candidate becomes eligible for Registrar Enrollment (`/registrar/enrollment-eligibility`) without visiting Guidance again.
     - **Decline (`declined_by_ph`):** Releases the quota reservation and places the candidate into Guidance's **Re-Advising Queue** on `/consultation`.
5. **Automated Verification:**
   ```bash
   docker compose exec app php artisan test --compact tests/Feature/Consultation/ tests/Feature/Release/
   ```

## Unified Consultation Decision Review (2026-10-03)

The unified decision modal presents primary and alternate pool options and five action cards: approve, modify, override, defer, and refer. The chosen decision and pool handling are submitted in one atomic POST. Idempotency receipts bind to the submitted payload. Consultation decisions are append-only receipts; Program Head clearance appends a separate immutable clearance receipt without replacing the referral receipt, and each operation remains replayable with its original key.

Capability gates apply at both HTTP and shared action boundaries: `consultation.decide` for decisions, `selection.manage` for pool writes, and both `selection.manage` and `follow_up.manage` for referral. Branch-scoped validation covers the active institutional program catalog, pool limits, and reason lengths. Face-to-face decisions require current attributable printed-release evidence.

When a referral's current-pool target is declined, the successor follow-up pool is derived from the current pool and the opening follow-up's original idempotency key is retained. Program Head clearance for an in-pool target may append a separate selection while preserving the prior student selection receipt; it does not replace the referral receipt. During enrolling, out-of-pool preference/standing-selection follow-up clearance transfers no selection and creates no second quota commitment; ordinary out-of-pool follow-ups preserve the existing selection and pool. Pending Guidance defaults become active while retaining actor, idempotency-key, and acknowledgement provenance; no applicant acknowledgement is fabricated. Before enrollment, an applicant may explicitly acknowledge an active-but-unacknowledged PH-cleared Guidance default in **Applicant Program Choice** without enrolling. That acknowledgement operation replays the original selection after a later transfer/enrollment; after enrollment starts, selection actions are locked and the acknowledgement action is hidden.

### Current verification evidence

- `docker compose exec app php artisan test --compact tests/Feature/Consultation/ tests/Feature/Release/` — **84 passed (655 assertions)**.
- `docker compose exec app php artisan test --compact tests/Feature/Admission/AdmissionSupportWorkflowTest.php tests/Feature/Consultation/UnifiedConsultationDecisionTest.php tests/Feature/Consultation/DepartmentReferralLifecycleTest.php` — **51 passed (453 assertions)**.
- `docker compose exec app php artisan test --compact --filter="demo:stage seeds" tests/Feature/Testing/PipelineCohortSeederTest.php` — **2 passed (17 assertions)**.
- `npm run build` — **passed**, 7,349 modules transformed; final `ProgramChoice-m5X5Ic07.js` asset generated. Existing Svelte reactive-state/accessibility warnings and a chunk-size warning remain.
- Pint passed after final PHP edits.

### Verification limits

- The full repository suite timed out after one hour with failures during evolving/concurrent work. It is not claimed passing.
- An all-relevant test+build concurrent run also timed out; the relevant scoped suites listed above passed serially.
- Authenticated browser visual acceptance was not completed: password login reached `/two-factor-challenge`, and no authorized code was available. No visual acceptance is claimed.
- LSP was unavailable.
- `openspec validate direct-and-scheduled-consultation-cohesion --strict` — **valid** after final task, handoff, and master-reference documentation updates.
- Independent final read-only reviewer outcome after the final correction: **no critical, high, or medium findings**. This was a review only; it is not test evidence.
