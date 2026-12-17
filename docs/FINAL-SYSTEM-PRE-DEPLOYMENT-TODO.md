# NEXIAM Final System Pre-Deployment Checklist & Backlog

**Status:** ACTIVE GATING BACKLOG — Pre-Deployment Verification  
**Authority:** Derived from `docs/GREENFIELD-MASTER-REFERENCE.md`, `docs/project-context.md`, active OpenSpec changes, and stakeholder operational requirements.  
**Execution Rule:** Work is organized into seven non-overlapping domains. Discovery, specification, and implementation proceed in parallel across independent tracks under separate scoped OpenSpec changes.

---

## Executive Track Summary & Execution Order

```mermaid
graph TD
  A[Track A: Applicant Offline Pathway] --> DepPolicy[Policy Decision & Gate]
  B[Track B: Capability, RBAC & CQRS Audit] --> AccessFixes[Per-Module OpenSpecs]
  C[Track C: Google OAuth Setup] --> AuthGate[Identity Provider Approval]
  D[Track D: Xiam Production AI Endpoints] --> ProdKeys[Secure Deployment Config]
  E[Track E: Release Route & Print Reliability] --> PrintBench[Physical Print Benchmark]
  F[Track F: NFR, Middleware & Rate Limits] --> HardeningSpecs[Middleware Hardening]
  G[Track G: Audit Domain Platform Upgrade] --> AuditHead[Chain Verification & Export]
```

| Track | Domain | Dependency / Prerequisite | Parallel Independence |
|---|---|---|---|
| **A** | Applicant Offline Inclusivity Pathway | Institutional policy decision (intake vs referral) | Independent discovery; blocks offline intake code |
| **B** | Full Capability / RBAC & CQRS Audit | Action-Core inventory & CapabilityCatalog | Independent audit; gates module access changes |
| **C** | Google OAuth Project Setup | Institutional Google Cloud project & domain policy | Independent of domain logic; auth-only |
| **D** | Xiam Production Model & Settings | Production provider endpoint & secret keys | Independent of OAuth; AI gateway-only |
| **E** | `/release` Route & Print Reliability | Compose runtime & physical test printer | Independent investigation; fixes print queue |
| **F** | NFR, Middleware & Rate Limits | NFR target definitions (PRD §5.2) | Independent middleware audit |
| **G** | Audit Domain Platform Upgrade | GF-08/19/20 audit & receipt contracts | Parallel discovery; explorer/export scope and grant-event schema integrate with B |

---

## Track A: Applicant Offline Inclusivity Pathway

*Ensure applicants unable to navigate or access online web intake are supported through an explicit inclusive pathway without compromising data integrity or security.*

### Core Policy & Workflow Decision
- [ ] **Define Offline Inclusivity Model:**
  - Choose between:
    - **Option 1 (Staff-Assisted Digital Intake):** Registrar staff enters applicant information directly into NEXIAM at a designated intake counter.
    - **Option 2 (Paper-Assisted Digitization):** Physical paper forms collected, validated, and batched for staff transcription.
    - **Option 3 (External Traditional Referral):** Applicant redirected to existing legacy/paper workflow with eventual manual batch ledger reconciliation.
- [ ] **Reconcile Attempt Creation Authority:**
  - Resolve contradiction between `CAP-001` (Restricted to Applicant and Registrar Admin in `04-role-capability-and-data-scope-matrix.md`) and workflow specs permitting generic Registrar Staff / Clerks to assist applicant entry.
  - Enforce explicit intake source tracking (`intake_source = 'online_public' | 'staff_assisted_counter' | 'paper_transcription'`).

### Specification & Implementation Checklist
- [ ] **Applicant Identity & Credential Delivery:**
  - Define how offline applicants receive their `Applicant Access Key` + birthdate access credentials (printed slip vs on-the-spot receipt).
  - Verify compliance with D-085 (access key + birthdate format) and D-086 (Form 138/TOR hard-copy handoff).
- [ ] **Mandatory Document Guidance Parity:**
  - Ensure offline intake provides identical track-specific document submission checklists matching `applicant-submission-guidance`.
- [ ] **Audit Trail & Attribution:**
  - Require all staff-assisted creations to capture the performing staff member's `actor_id` while isolating the applicant's subject identity.
- [ ] **Boundary Guard:**
  - Do NOT conflate with `exam-monitoring-offline-fallback` (proctor local offline cache on exam day). This track strictly governs admission intake.

---

## Track B: Full System Capability / RBAC & CQRS Audit

**Mission and verdict (2026-10-08; planning/review only):** Separate institutional identity, capability grants and resource assignments so operational responsibilities can change without rewriting identity or creating a second authorization engine. The direction is consistent with GF-21; current source inspection is not a complete security certification or an implemented release gate. Default deny, single auth/single ordinary Action/Query core, server-filtered data, and no legacy role middleware remain binding. Existing authorized Guidance/TA and exact-session Proctor paths must not be broken while excluding PH/Dean-only authority from examination operations.

**Authority and discretion:** `action-core-authority-realignment` owns inventory/sequence, not blanket domain implementation. Each repair needs its matching approved OpenSpec and Legacy → disposition → FR/BR → story → page/state → authorization → transaction/audit → evidence trace. D-087 already makes institutional setup shared Registrar/Guidance authority despite the historical `registrar.setup.manage` name. Relabeling the UI is implementation discretion; moving ownership, adding a grant administrator or changing grant ceilings is a policy decision. Do not reinterpret the latest Dean/PH governance contract as aggregate-only access: it permits specific owned-program draft/quota/note operations, not exam conduct, scoring or benchmark publication by PH/Dean-only actors.

### Identity taxonomy and effective capability sources

| Independent dimension | Current representation / constraint | Review consequence |
|---|---|---|
| Institutional employment and office | Named staff account and `StaffProfile` institution/office; HR, Registrar and Guidance helper roles | Employment or office membership alone grants no unrelated operation. |
| Personnel rank and subordinate status | Support 1 < Clerk 2 < Office Lead 3 < HR 4 in `StaffRoleCeiling` | Personnel-management ceiling is not authority to grant arbitrary domain rights. |
| Academic assignment | PH assigned program codes; Dean via active `Department.dean_user_id` ownership | Department membership alone cannot widen a PH to sibling programs; multi-department Dean scope needs explicit coverage. |
| Temporary operational overlay | TA direct capability set; Proctor duty for an exact session | TA is not a base role; Proctor is not a staff-wide permission. Check activation/revocation and approved time semantics. |
| Applicant | Authenticated own-account/attempt identity | Staff grants, QR locators and assistant prompts cannot widen applicant-own scope. |
| Campus Lead / other proposed identity | No approved helper/scope mapping evidenced in this review | Decision required; do not invent rank, institutional scope or business rights. |

`CapabilityAuthorizer::decide()` checks an effective Spatie permission and only the scope supplied by its caller; it does not infer target institution, program, duty, purpose or lifecycle. `decideFresh()` reloads the persisted principal for sensitive execution/replay. Resource-owning policy/Query/Action must supply and enforce the rest. Shared capability names, navigation and page booleans are rendering conveniences, not row/field security.

**Source/revoke semantics, checked in source:** Role-inherited and direct permissions compose as grants; there is no implemented explicit-deny override. Removing a direct permission does not remove the same permission inherited through any role. Archived TA delegation deliberately preserves role-base partial operations when the full delegated TA set is revoked. The TA set excludes `guidance.ta.delegate`, preventing automatic chain-delegation. A general grant-expiry field/enforcement is not evidenced; expiry and hard-deny precedence are proposed policy work, not current guarantees. `CapabilityCatalogSeeder` creates catalog keys and `syncPermissions()` on role bundles; it does not itself clear per-user direct grants. Manual edits to seeded role bundles can be overwritten by that synchronization. The earlier investigation allegation that the reviewed capability keys were missing from `CapabilityCatalog::all()` was withdrawn after a current-source reread.

### Program Head & Dean Interface Boundaries
- [ ] **Exam Scheduling Access Check:**
  - Use the actual `/exams/sessions` route family, including index/create/edit/show/write/bulk/export and related lookup surfaces. Current route source uses `capability:guidance.exam.schedule`, not the stale `/examination/sessions` / `can:` wording.
  - Prove PH/Dean-only actors denied with no payload disclosure; permit only approved management capability/scope. A coarse gate is not the final resource policy.
- [ ] **Exam Monitoring & Proctoring Barrier:**
  - Review `/exams/monitoring`, session roster/history, attendance/submission, start/extend/close, accommodation, lookup, QR check-in and booklet distribution. No unauthorized live roster, attendance, seats or material mapping may serialize.
  - Current HTTP controllers and roster queries contain management-or-active-exact-session-duty checks; missing route-level capability middleware alone is not a demonstrated bypass. `guidance.exam.proctor.assign` grants duty-management authority, not a mandatory extra permission for an assigned Proctor's roster access.
  - Trace every direct Action/Query/job/assistant caller, duty revocation/lifecycle/time boundary, completed-session history and frozen material projection separately before declaring the barrier complete.
  - **Source-only residual fence priority:** `ExamMonitoringController::monitoring` and `StartExamSession` use an unscoped management-capability-or-exact-duty check; list paths use global active-cycle context and `AssignProctorDuty` does not visibly compare actor/session/recipient institution in its reviewed method. Contrast the fresh institution/cycle checks in `ExamBookletDistributionQuery` and `SessionSearchSuggestionQuery`. Require explicit manager institution/session fences and inspect direct attendance/submission callers; these are follow-up boundaries, not an exercised cross-institution exploit.
- [ ] **Owned-Program Scoping Audit:**
  - Audit `ProgramHeadController`, applicant/result/consultation/thread projections, TabFM draft/preview/publication/activation, quotas, public profile/policy and all exports against current D-080/D-087 and owning OpenSpecs.
  - PH preference/pool membership allows only minimal candidate fields; protected records need released results plus approved current-selection/targeted-follow-up relationship, attributable view evidence and applicant-visible access history. Exclude other-program choices, internal threads, raw sheets and confidential conversion tables.
- [ ] **Dean Supervisory Scope Audit:**
  - Confirm fresh institution and all currently owned departments/programs, including inactive/transferred assignments and multiple departments. Preserve specifically approved academic governance writes; no automatic exam scheduling/conduct, grading or cross-program applicant authority.

### HR & Staff Management Scoping
- [ ] **Staff Hierarchy Ceilings:**
  - Review every create/update/assign/revoke/activate/deactivate/password-reset path and its direct callers. Enforce own-office strictly-lower rank for office actors; HR-only approved permanent role reassignment; no self-management elevation.
  - Establish concurrency-safe self-deactivation/last-active-HR safeguards and freshness at final execution, rather than inferring them from a helper method or hidden control.
- [ ] **Role & Capability Assignment Flexibility:**
  - Keep a code-owned catalog and scope semantics; administrator-managed bundles/grants may assign only approved keys within approved grantor ceilings. No arbitrary UI-created executable permission, wildcard, HR-implied TA/Proctor grant or implicit break-glass.
  - Trace full TA grant/revoke provenance, target eligibility, retained base grants, stale loaded relations, office/role reassignment and account deactivation. Specify expiry only after its duration/authority/behavior is approved. Audit grant/revoke and denied elevation attempts.
- [ ] **Future Registrar Setup Transfer — explicit scenario:**
  - After an approved ownership decision, remove `registrar.setup.manage` from the selected Registrar default bundles and grant the same approved capability to an eligible separate named user. Do not change the Registrar's `StaffProfile.office` to simulate loss of setup authority.
  - Reconcile all remaining role/direct/delegated sources: a Registrar with another granting helper or old direct grant still has effective access. Specify transition/reconciliation of existing assignments and seeder behavior; do not silently wipe bespoke grants.
  - Define who can grant/revoke setup, target institution/resource scope, reason/provenance, recent authentication/separation of duty and any approved expiry. HR personnel authority alone is insufficient. New setup staff do not inherit assessment catalogs, answer keys, exam/scoring/release or arbitrary institutional operations.
  - Migrate routes, server Queries/Actions, navigation/page flags, exports/jobs, Xiam read/propose/confirm and seed/handoff data together. If splitting the broad setup umbrella, inventory every consumer before changing keys; no half-cutover or permanent alias.

### Full CQRS & Action-Core Alignment
- [ ] **Complete Route & Controller Audit:**
  - Capture a finite current endpoint/command/query/job/tool manifest and reconcile it with `action-core-authority-realignment/USE-CASE-LEDGER.md` and its use-case audit. Existing sampled coverage is not whole-system certification. Include non-HTTP and exceptional/replay paths.
  - For each production domain mutation, identify FormRequest/typed input, final Action, fresh authorization/resource predicate, transaction, expected version, idempotency, audit and after-commit effects; record controller-owned writes as scoped repair handoffs.
- [ ] **Read/Write Query Separation:**
  - Filter institution/cycle/office/program/session/own relationship before loading protected collections; serialize allowlisted DTOs/fields rather than broad models filtered in the browser. Review counts, autocomplete, URLs/errors, cache keys, exports and protected-view evidence for cross-scope leakage.
- [ ] **Xiam Assistant Tool Parity:**
  - Prove every published tool uses the same authorized ordinary Action/Query and application capability as the human interface. Single session principal, server-resolved scope, exact proposal confirmation, fresh replay/job authorization and minimized provider projections remain independent gates.

### Additional Source-Traced Verification Priorities
- [ ] **Scoped quota grant consumption:** `ManageRegistrarQuotaGovernanceGrant` revokes the versioned program/cycle grant but leaves direct quota-read permission; `GovernanceAuthorizer` correctly checks the latest active ledger record. `ProgramHubController::authorizedCycles()` instead admits cycles using raw permission and `quotaProjection()` loads quota/history/commitments. [INFERENCE] Revoked or single-cycle readers may still receive a broader Program Hub projection. Trace/fix every consumer against the exact grant ledger; do not reinterpret intentional retention of a raw permission as authorization.
- [ ] **Personnel/TA lifecycle and institution:** `StaffRoleCeiling` and personnel listing compare office/rank without an actor-target institution comparison in the reviewed paths. TA target eligibility similarly omits institution, direct grants have no general expiry, and revoke rejects an ineligible target while assignment/role/deactivation paths do not visibly clear TA overlays. [INFERENCE] Cross-institution delegation or eligibility changes may retain operational grants. Specify same-institution grant/manage boundaries and a revocation path for inactive/transferred recipients; preserve intentional role-base partial permissions and approve any new expiry policy.
- [ ] **Academic assignment integrity:** Department setup's UI candidate filter is narrower than `StoreDepartmentRequest`'s existing-user validation; verify server-side active/same-institution/approved Dean assignment. `User::actorScope()` already filters derived owned programs to active same-institution rows; do not present this as a proven foreign-program access exploit. Unsupported `department_id` scope keys are not enforced by the generic authorizer, so use explicit domain predicates rather than assuming arbitrary keys deny.
- [ ] **Registrar clearance drift / direct Action scope:** Current `$registrarOps` includes clearance confirmation and is reused by Registrar Support, while GF-04 CAP-052 explicitly denies Support. The confirmation request gates the capability, but `ConfirmAdmissionClearance` does not independently authorize its actor/attempt. [INFERENCE] Support and cross-institution confirmation must be reviewed against the owning clearance change; transaction atomicity does not establish authorization correctness.
- [ ] **PH quota default grant regression:** The reviewed catalog diff removes `PROGRAM_QUOTA_MANAGE` from `program_head`; D-087/CAP-025 and the quota Action still require own-program write authority. `CapabilityCatalogSeeder::syncPermissions()` applies the helper list, and no ordinary direct-grant compensation was found in the finite search. [INFERENCE] Ordinary seeded PH users lose approved quota controls; reconcile the grant source with the founder contract before merge, without weakening institution/program/cycle fences.

**Source-reviewed anchors / limits:** `CapabilityCatalog.php`, `CapabilityAuthorizer.php`, `ActorScope.php`, `User::actorScope()`, `CapabilityCatalogSeeder`, `StaffRoleCeiling`, TA grant/revoke Actions, `EnsureCapability`, `HandleInertiaRequests`, `StaffNavigationBuilder`, `ExamMonitoringController`, `MonitoringRosterQuery`, `ExamSessionController`, `StartExamSession` and `ProctorDutyController` support the observations above. HTTP guard paths were read, not executed. Full academic datasets, personnel races, all direct callers, all routes and per-tool parity remain unchecked. No tests, linters, formatters or runtime verification were performed for this planning mission.

**Detailed finite scan:** [Domain Authorization Audit](DOMAIN-AUTHORIZATION-AUDIT.md) records actor/use-case coverage, source versus unchecked boundaries, grant/duty precedence, policy decisions, traced repair groups and explicit acceptance scenarios. This is planning/source review, not production certification or institutional RACI approval. Its §8 records the subsequent parent runtime verification separately from the earlier source-only mission.
**Operational Blueprint & RACI:** [Operational Roles, Authorization & RACI Intent](OPERATIONAL-ROLES-AND-AUTHORIZATION-INTENT.md) documents the complete settled operational truth across all 7 stages, office taxonomies, CQRS capability matrices, and the manuscript RACI matrix.


- [ ] **Management versus duty overlap:** settle the Guidance Clerk/Support default scheduling-key → all-session monitoring/conduct semantics and valid duty-only fixtures; retain current D-015/D-016 eligibility until approved changes, and preserve independently approved overlays.
- [ ] **Program Hub panel authorization:** gate quota/history against exact scoped-ledger authority and benchmark cutoffs against benchmark-view authority before serialization; retain legitimate catalog access and other active scoped grants. Reconcile deliberate PH quota code/test restriction with D-087/current owner without silently approving it.
- [ ] **Isolated authorization prerequisites:** parent sweep is red (14 failed / 14 passed / 91 assertions; session-security redirects and missing ExamSession fixtures). Repair owning auth/fixture prerequisites without disabling middleware, then exercise explicit PH/Dean-only, approved dual-overlay, cross-scope, revoke/replay and no-payload scenarios using the audit's isolated Compose invocation.

---

## Track C: Working Google OAuth Project & Identity Policy

*Establish institutional Single Sign-On (SSO) for staff with clear identity binding, domain restrictions, and account-takeover protections.*

### Google Cloud Infrastructure & Credentials
- [ ] **Institutional Google Cloud Setup:**
  - Create dedicated institutional OAuth 2.0 Client ID in Google Cloud Console.
  - Register authorized redirect URIs: `https://<domain>/auth/google/callback` and local staging equivalents.
  - Securely store `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in deployment vault (never committed to repository).
- [ ] **Domain Allowlist Configuration:**
  - Audit `system/config/ciam.php` and `system/config/services.php`.
  - Configure institutional domain restrictions (replace default `gmail.com` with approved university Google Workspace domain).

### Identity Binding & Account Takeover Protection
- [ ] **Explicit Identity Linking Enforcement:**
  - Reconcile specification in `staff-authentication-and-onboarding`:
    - Reject automatic email-only linking for unauthenticated users (prevents account takeover if third-party email is compromised).
    - Require staff member to first authenticate with local password or active invitation voucher before binding Google identity (`staff_provider_identities`).
- [ ] **First-Time Login & Provisioning Policy:**
  - Block unknown Google emails from auto-registering staff accounts.
  - Verify rejected SSO attempts render clear error messaging directing user to HR.
- [ ] **Audit & Revocation:**
  - Audit every OAuth login event in `staff_authentication_attempts`.
  - Provide staff self-service and HR administrative unbind controls.

---

## Track D: Production Xiam AI Model Endpoints & Settings

*Transition Xiam assistant from local testing stubs and mock gateways to genuine production model endpoints with resilient configuration.*

### Endpoint & Model Configuration
- [ ] **Production Model & Provider Selection:**
  - Configure production provider adapter (`system/config/xiam.php` and `system/config/ai.php`).
  - Set production model targets (e.g., `gemini-2.5-pro` / `gemini-2.5-flash` or approved institutional host).
  - Define production timeouts, max output tokens, and temperature defaults.
- [ ] **Environment vs UI Configuration Seams:**
  - Clearly separate deployment-level secrets (`GEMINI_API_KEY`, provider base URLs) from institutional runtime toggles.
  - Provide administrative interface (or clear configuration file interface) for non-secret operational parameters:
    - Assistant enabling/disabling per office.
    - Grounding retrieval limits and thinking budget caps.
    - Session inactivity lock duration (`xiam_session_lock_seconds`).
- [ ] **Connector Catalog & Secret Vault Audit:**
  - Reconcile `ConnectorCatalog.php` and `SecretVault.php` with `LaravelAiGateway.php`.
  - Ensure production execution either binds credentials through encrypted vault storage or reads verified environment variables.

### Resilience & Privacy Verification
- [ ] **Graceful Degradation:**
  - Test behavior during upstream AI API outages, rate limits (HTTP 429), or invalid tokens.
  - Confirm UI displays non-blocking error states and staff workflow continues uninterrupted without assistant.
- [ ] **Data Boundary & Grounding Privacy:**
  - Verify sensitive applicant credentials, raw hash heads, and passwords are permanently masked in `EvidenceBundle` projections.

---

## Track E: `/release` Route Bug, Batch Printing & Performance Cache

*Fix broken release navigation, battle-test PDF generation under realistic load, and implement permanent caching for rendered release sheets.*

### `/release` Navigation & Controller Fix
- [ ] **Route Name Mismatch Resolution:**
  - Investigate `Release/Index.svelte` buttons calling `route('release.batch', session.id)`.
  - Compare with registered route `route('release.print.batches.index', session.id)` in `system/routes/web.php`.
  - Verify GET `/release` loads `Release/Index` correctly with fresh `ReleaseOverviewQuery` data.

### Batch Printing & Mark Printed Pipeline
- [ ] **Bulk Print Execution:**
  - Verify `RequestResultSheetPrint` processes bulk session candidate lists without memory exhaustion.
  - Verify `MarkResultSheetsPrinted` atomically records print receipts through `ConfirmPhysicalPrintAction` with idempotency keys.
- [ ] **Print Dialog & Receipt UI:**
  - Verify `MarkPrintedDialog.svelte` accurately submits batch document IDs and transitions status without page reloads.

### Performance Benchmarks, Physical Testing & Caching
- [ ] **Render Load Testing & Benchmarking:**
  - Benchmark batch generation time for cohorts of 50, 100, and 250 examinees:
    - Measure individual `FillAndConvertJob` duration.
    - Measure `AssemblePrintJob` PDF merge duration.
  - Set strict performance thresholds (e.g., < 2.5s per individual sheet, < 30s for merged 50-sheet bundle).
- [ ] **Physical Printer & Scanner Verification:**
  - Print physical sample sheets across multiple hardware devices (laser and ink printers).
  - Verify QR code legibility, bubble contrast, margin alignment, and paper edge clearance.
- [ ] **PDF Cache & Temporary Artifact Retention:**
  - Store generated PDF artifacts in secure storage (`storage/app/private/prints/` or configured disk).
  - Implement cache-hit mechanism: if document content, template, and scores are unchanged, serve cached artifact instead of regenerating.
  - Implement automated retention and pruning policy for assembled batch ZIP/merged PDFs while preserving individual audit receipts.

---

## Track F: Non-Functional Requirements (NFR), Middleware & Rate Limiting

*Harden application ingress with comprehensive middleware, rate limiting, and request sanitization across all public and authenticated routes.*

### Rate Limiting & Throttling
- [ ] **Public Route Protection:**
  - `/apply` and intake submission: Strict per-IP and per-session throttling (prevent automated bot submissions).
  - `/applicant/login` credential checks: Enforce 3-failure lockout per key / 15-minute cool-off and 10 attempts/min per IP (`applicant-key-disambiguation-and-lockout`).
- [ ] **Authenticated Staff Protections:**
  - Session search and autocomplete endpoints: Enforce 60 requests/minute per authenticated user.
  - Document and result download routes: Limit concurrent bulk downloads to prevent worker exhaustion.
- [ ] **AI Assistant Throttling:**
  - `/xiam/chat` and `/xiam/turn`: Rate limit turns per minute per staff principal to prevent upstream quota exhaustion and runaway loops.

### Security Headers & Middleware Hardening
- [ ] **HTTP Security Headers:**
  - Verify global middleware adds `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and explicit `Content-Security-Policy`.
- [ ] **Payload Size & Upload Limits:**
  - Enforce strict request body size limits on multipart uploads (OMR scan uploads, profile photos).
  - Reject unsupported MIME types before disk storage.
- [ ] **Session & Inactivity Security:**
  - Verify staff session inactivity timeout and CSRF token refresh behavior.

---

## Track G: Audit Domain Platform Upgrade

**Mission and verdict (2026-10-08; planning/review only):** Upgrade attributable command/access evidence into a verifiable, privacy-scoped audit platform and simple accomplishment projections. This is a sound direction, not an implemented security gate. Proposed schema, route, package, cryptographic protocol, metrics and retention choices require approved scoped OpenSpecs; GF-08/GF-20/GF-21 failure and privacy boundaries remain binding. Neither a linked hash nor a future zero-error verifier alone establishes completeness or production readiness.

**Checked architecture:** `RecordAuditEvent.php:15-39` is live explicit domain evidence, not an obsolete logger. It chooses predecessor by descending UUID, then stores unkeyed SHA-256 over JSON containing ID/type/actor/payload/previous hash. The reviewed migration has UUID primary key, JSON payload, timestamps, unique hash and event-type index, but no sequence/head/checkpoint. Timestamps are unhashed; serialization is unversioned; redaction is caller-defined. The writable `AuditEvent` model supplies no immutable guard; production DB privileges remain unverified. Nested recorder transactions can share an enclosing same-connection transaction, but do not prove all caller writes are atomic with audit.

**Checked fail-closed examples and gap:** `ConfirmAdmissionClearance` and `ProtectedViewGuard` put mandatory append inside their owner transaction; protected PH record projection calls the guard before serialization. Conversely, `QualifyOmrMarkerProfile.php:18-32` calls `OmrMarkerProfileService::qualify()` whose transaction commits qualification/retirement, then appends audit separately. Its HTTP caller (`OmrCanonicalTemplateController.php:2100-2127`) has no enclosing transaction and replays an existing idempotency claim by returning the profile. An append failure can therefore leave qualification committed without its required event; this is a source-established transaction gap, not an exercised failure test or a claim about every Action. Repair belongs to the scoped OMR owner with the G transaction contract.

**Checked explorer:** Existing `/staff/logs` (`staff.logs.*`) uses `AuditLogController` / `AuditLogProjection`. View and export both require `audit.logs.view`; reads expose global raw payloads/event types and index access is not appended in the inspected controller. Export logs an attempt then reads latest 1,000 global rows without current-filter parity/minimization. Preserve the existing route/layout unless an approved traced cutover selects another canonical route; `/admin/audit` and `/system/audit` are options, not approved replacements. `audit.export` is proposed, not a registered current grant.

### Event Coverage & Schema Standardization
- [ ] **Mandatory Event Catalog Coverage:**
  - Freeze required events/receipts for all seven operational stages and security/admin/protected-view/export/job/replay/reversal paths, including grant/duty changes, audit-of-audit and verification failures. Distinguish success/denial/conflict/attempt/external delivery.
  - Specify actor type/stable ID versus subject, effective capability, target, institution/office/program/cycle/session scope, occurred/recorded time, correlation/command/idempotency/execution receipt, approved reason and allowlisted old/new fields. IP/user-agent require approved purpose/minimization, not copying arbitrary headers or narratives.
  - Redact before storage/canonical hashing and at audience projection: exclude passwords/access keys/tokens, raw keys/sheets, medical/counselling narratives and unnecessary applicant data. Complete caller/event mapping remains unchecked.
- [ ] **Fail-Closed Mutation Policy:**
  - Every critical Action owns the same-connection state/receipt/audit transaction; propagate append failure so all roll back. Include the observed OMR qualification gap and all direct/job/tool/replay callers in scoped handoffs.
  - Persist mandatory protected-view evidence before returning sensitive data. Checkpoint/notification/provider work remains after commit; failure raises incident/reconciliation, never rewritten history or fabricated success.

### Hash-Chaining & Tamper Evidence
- [ ] **Chain Verification Protocol:**
  - Specify versioned canonical bytes, covered UTC times, monotonic sequence and safely initialized `audit_chain_heads` serialization or approved equivalent. Append/advance head atomically; cover empty-chain bootstrap, competing append, rollback/retry and lock ordering.
  - Approve threat model and HMAC/key custody/rotation versus SHA-256 plus independently trusted checkpoints. DB operators can recompute unkeyed history; keys alone do not defend an attacker also controlling runtime/verifier/checkpoints. No tamper-proof or individual-signature claim.
  - Specify `audit:verify-chain` (proposed name) for canonical hashes, sequence/predecessor/head/checkpoint continuity, tamper/reorder/insertion/deletion/tail truncation, restore and unavailable key versions. Persist result/incident evidence without altering history.
  - Preserve old UUIDs/payloads/hashes and label historical assurance limitations. Approve a cutover manifest/checkpoint/successor stream; do not invent past events/sequences or rehash history as if it was always verified.
  - Migrate consumers deliberately: result-delivery replay checks, notification history, applicant access history, staff recent activity and developer notice preparation currently read audit event/payload semantics. Retention/schema changes must not silently drop these consumers.
- [ ] **Append-Only Privileges & Throughput:**
  - Separate routine append/read from deployment/migration/retention privileges; prove update/delete blocked and head/checkpoint custody controlled. Model conventions alone are insufficient.
  - Measure head-lock wait, transaction duration and event rates before sharding/partitioning. Global serialization is a potential bottleneck, not a measured outage. Short locks, consistent domain/head ordering and no provider calls under lock precede approved stream partition decisions; no after-response buffering of mandatory evidence.

### Audit Log Explorer & Export Security
- [ ] **Audit Explorer UI & Filter Performance:**
  - Start from `/staff/logs`. Define GF-21 resource/purpose read scope; office visibility does not imply global business-record/counselling access, and full audit review remains bounded break-glass policy.
  - Specify validated bounded date, actor/type, domain, entity type/authorized ID, severity/outcome and institution/cycle/office/program filters. Scope event-type lists/counts/details too; bounded stable pagination and workload-appropriate indexes replace arbitrary scans.
  - Show verification/source freshness and incomplete/degraded/incident states. Append protected query/detail evidence before payload release with bounded, nonrecursive audit-of-audit behavior.
- [ ] **Export Permissions & Minimization:**
  - Separate view from export; map proposed `audit.export` or approved equivalent through catalog/grants/final Action/Query/UI/job/download. Existing `audit.logs.view` alone is not the desired export decision.
  - Bind export to identical authorized filters/snapshot/allowlisted fields, formula-neutralized CSV or safe JSON, current actor scope and row/size limits. Distinguish requested/generated/downloaded/failed receipts; an attempt event is not completed delivery.
  - If async export is justified, use private artifacts and freshly authorized actor-bound downloads; retries cannot revive revoked scope or broaden range.
- [ ] **Retention & Archival Policy:**
  - Approve data classes, retention/holds, pseudonymization and archive manifests; preserve chain anchors across archive/partition/restore. Partitioning depends on volume, not an automatic mandate. Raw evidence/report manifests may require different retention decisions.

### Primary-Source Library Comparison — Recommendation, Not Selection

| Candidate | Verified facility | Remaining decision / independent NEXIAM requirements |
|---|---|---|
| Native explicit writer | Named Actions/jobs already use command-level events and can share owner transactions. | Preliminary preferred baseline to harden, not approved package rejection. Canonical sequence, custody/checkpoints/verifier, redaction, scope/export/retention and complete fail-closed coverage remain necessary. |
| [Spatie Activitylog v5](https://spatie.be/docs/laravel-activitylog/v5/introduction) | Explicit causer/subject/properties and model history; [requirements](https://spatie.be/docs/laravel-activitylog/v5/requirements) match observed PHP 8.4/Laravel 13. | Capture/query facilities are not GF cryptographic or fail-closed guarantees. [Buffering](https://spatie.be/docs/laravel-activitylog/v5/advanced-usage/buffering) flushes after response/job completion and is unsuitable for mandatory transaction/view evidence. Pin/approve dependency; no competing authoritative ledger. |
| [OwenIt Laravel Auditing](https://laravel-auditing.com/guide/introduction.html) | Model-change/metadata capture; [installation](https://laravel-auditing.com/guide/installation), [upstream manifest](https://raw.githubusercontent.com/owen-it/laravel-auditing/master/composer.json) and [troubleshooting](https://laravel-auditing.com/guide/community/troubleshooting.html) are primary sources. | Upstream support is not proof of a released approved tag/lockfile. Builder/mass writes bypass model events; model diffs are not command completion, protected views or chain/checkpoint/export policy. |

A bounded comparison may recommend native enhancement, supplementary adapter or package-backed capture, but no installation/adoption/rejection is authorized here. Preserve one authoritative ledger. [GF-08 §8](greenfield-foundation/08-security-privacy-and-audit-contract.md#8-audit-threat-model-contract) research/design additions are proposals, not automatic contract promotion.

### Simple Accomplishment Reporting Proposal
- [ ] **Approved Event-to-Metric Catalog:**
  - Begin with a small deterministic completed-activity table by agreed period/actor/office/program/cycle. Accepted applications, verified document checks or completed examination processing are examples only until authoritative receipts/completion rules are approved; no invented KPI, staff ranking or quality/productivity inference from event volume.
  - Specify timezone/boundaries, metric version, unit/success predicate/deduplication key and corrections/reversals. Exclude views, failed attempts, retries and notification noise; show original/reversed/net outcomes.
- [ ] **Scope, Provenance & Evidence Drilldown:**
  - Project authorized domain receipts/audit events reproducibly, not manual totals or a second mutation log. Summaries and bounded authorized references cannot reveal applicant names/notes through supervisory report rights.
  - Record definition/version, filters/period/timezone, source sequence/checkpoint or explicitly unverified historical range, generation actor/time and manifest digest. Missing coverage/stale or failed integrity means incomplete evidence, not complete accomplishment.
  - Specify report-view/export capability independently of raw full-audit access, deduplicated retry behavior, audit of report access and institution-required format/sign-off/retention. No official report UI/metric is approved by this proposal.

### Integrated B/G Risk Registry — Evidence and Unresolved Hazards

| Risk / priority | Basis or prospective trigger | Required owner direction |
|---|---|---|
| R-BG-01 High: escalation / retained grant | Additive role/direct sources, quota-ledger bypass in Program Hub and unhandled TA eligibility changes are source-traced; general expiry/deny precedence unestablished. | B grant owner: exact ledger consumers, institution/ceiling/provenance/all-source transition/fresh execution and ineligible-recipient revoke. |
| R-BG-02 High: cross-program/session disclosure | Caller-supplied scopes, unscoped manager checks and incomplete direct-caller review; HTTP duty guards do exist. | B domain owners: explicit institution/resource predicates and safe DTOs for all callers/counts/threads/material/history. Source-only priority, not an exercised exploit. |
| R-BG-03 High: global raw audit leakage | Current global payload explorer/export uses same view grant and ignores export filters. | Shared B/G read owner: purpose/resource scope, minimization, separate export and view evidence. |
| R-BG-04 High: broken assurance / tamper | UUID predecessor, no reviewed sequence/head/checkpoint, unhashed timestamps/unversioned JSON/unkeyed hashes; DB privileges unverified. | G integrity/ops owners: protocol/cutover/verifier, trusted anchors and append-only custody proof. |
| R-BG-05 High: unaudited committed mutation | OMR qualification service commits before separate audit; complete caller atomicity unverified. | OMR domain owner + G: state/receipt/append transaction and full critical caller map. |
| R-BG-06 Medium: head contention/deadlock | Future shared head serialization; no measured wait/rates/lock-order proof. | G/F boundary: workload evidence/short consistent locks before approved stream partition. |
| R-BG-07 High: proposal becomes authority | Package/route/schema/visibility/metrics previously stated normatively without approval. | Orchestrator: explicit proposals/decisions; preserve active domain owners and existing routes. |
| R-BG-08 Medium: misleading totals / broken archive | Metric/event coverage/reversal/retention lineage unresolved. | G reporting/records owners: receipt deduplication, freshness/assurance labels, definitions/holds/manifests. |
| R-BG-09 High: policy/grant drift | Registrar Support inherits clearance confirmation against CAP-052; PH quota helper grant removed against D-087/CAP-025. | Clearance and quota domain owners: reconcile grants and fresh Action scope with approved contracts; source-only consequences remain unexercised. |

### Scoped Parallel Units and Prioritized Implementation Dependencies

Units start with finite discovery/specification; code requires matching approved OpenSpecs. One integration owner coordinates shared files and later gates; all checkboxes remain open.

| Unit / order | Full finite surface / deliverable | Shared contract / dependency |
|---|---|---|
| B1 / first | Current route/action/query/job/tool inventory; identity/grant-source/ceiling map; setup-transfer scenario and approval gates. | Parallel with B2/G1 research; one catalog/grant/seeder planning owner, not blanket implementation authority. |
| B2 / first | Exams/duties/materials plus PH/Dean program/record/thread/governance/export proof matrix and direct callers. | Uses B1 vocabulary; domain-specific handoffs, no alternate policy engine. |
| G1 / first | Writer/schema/all critical caller transaction map; historical cutover/threat model; primary-source library comparison. | Parallel with B1/B2; one audit-envelope/receipt proposal owner, no domain policy redefinition. |
| BG-read / next | Existing `/staff/logs` explorer/export scope/filter/payload/access-event contract. | B1/G1 decisions; one shared controller/projection owner, no competing designs. |
| G2 / next | Approved writer/sequence/head/canonicalizer/verifier/checkpoint/DB-custody design; throughput/restore/retention proof plan. | G1 approval; domain owners migrate every live writer/reader on shared interface; no rehashed legacy history or async mandatory append. |
| G3 / after definitions | Small accomplishment metric/evidence-manifest/view-export proposal. | Approved metric/capability/source-assurance definitions; design can proceed while blocked, trusted totals cannot. |
| Integration / last | Route/UI/Query/Action/job/Xiam parity; negative scope/revoke/ceiling/race/fail-audit/tamper/export/archive evidence and developer-ready handoff. | Orchestrator runs approved Compose/Pest/Vitest/Playwright/ops gates once after integration; no checks run in this assignment. |

**Shared interfaces before code:** capability keys/grantor/recipient ceilings; server actor/resource/purpose context; event version/redaction/receipt/idempotency IDs; export snapshot/filter/projection; verification/checkpoint/legacy-assurance status; metric definition/time basis/manifest; lock ordering/failure/reconciliation categories. B grant migration and G schema migration must not race through shared files.

**Blockers and discretion:** Setup ownership/grant administrator, Campus Lead identity, protected audit/report visibility, historical reconciliation, crypto/custody/checkpoint destination, production retention/holds and official metric/sign-off remain decision-required. No inferred broad grants, new canonical route or package choice. Current Dean/PH and admission-clearance OpenSpecs retain their boundaries; reports must not revive founder-retired external enrolling/enrolled outcomes. Source inspection is not whole-route certification, executed denial/failure/tamper proof, a benchmark, DB privilege proof or production clearance.

---

## Acceptance & Release Gate Matrix

Before promoting the application to production deployment:

1. [ ] **Track A Gate:** Offline admissions workflow policy signed off; no unauthenticated write loopholes.
2. [ ] **Track B Gate:** PH/Dean-only authority barred from operational exams; finite current routes plus direct Action/Query/job/tool callers covered; allowed/denied/cross-scope/revoked/ceiling and human/UI/Xiam parity proven under approved grants, including any setup transfer.
3. [ ] **Track C Gate:** Institutional Google OAuth credentials validated and verified-domain sign-in functional.
4. [ ] **Track D Gate:** Real production Gemini endpoint operational; secret keys stored in deployment environment.
5. [ ] **Track E Gate:** `/release` and batch printing tested on physical printers; PDF caching operational.
6. [ ] **Track F Gate:** All public, auth, and AI rate limits active and verified in feature tests.
7. [ ] **Track G Gate:** Approved canonical chain/cutover/verifier and trusted checkpoint consistent; complete required-event/owner-transaction coverage, fail-closed reads/mutations, append-only privilege/custody, scoped minimized audited explorer/export, restore/retention and any approved accomplishment-report provenance proven. A zero-error verifier alone is insufficient.
