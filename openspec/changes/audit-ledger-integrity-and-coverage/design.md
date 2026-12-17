## Context

Status: **RECONCILING / IMPLEMENTATION REQUESTED (2026-10-19)**. Founder requested revalidation against new commits/OpenSpecs and safe implementation without collision with feature-mapping or OMR owners. Focused reader containment can execute once its contracts are reconciled; full caller migration, shared cutover and SEC-G5 promotion remain gated. Earlier measurements below are historical diagnostics, not the current shared incident database's state.

Authority: proposal references FR-035, NFR-015/016, REQ-AUD-001/002/003, REQ-UX-012, GF-08/19/20/21/22/23 and D-052. Existing domain contracts remain authoritative for business outcomes. Before implementation, reconcile the audit-only changes with active domain owners and promote any required canonical contract amendments; do not silently override those contracts from this design.

### Observed baseline and limits

The 2026-10-18 investigation found 353 application source files with direct recorder calls, not 353 certified workflows. On the current development Compose database, 254 events had 35 event types, 6 branched predecessors, 247 tips and no missing predecessors. All 254 individual row hashes reconstructed under the current encoding; this does not validate append order or authenticate history. Missing institution and command-correlation payload keys affected 250 and 252 rows respectively. Counts are dated development evidence, not production inventory or targets.

Actual recorder/projection execution on SQLite `:memory:` reproduced wrong predecessor selection under deterministic UUID order, permitted model updates/deletes, unhashed timestamp edits, nested diff redaction bypass, applicant-as-staff classification, redacted-field search membership and unredacted `contact_email`. PostgreSQL read-only queries established current development role superuser privileges and absence of user immutability triggers. No concurrent PostgreSQL, browser, production-role, restore or load acceptance was executed during investigation.

### Legacy disposition and retained journey

Opened legacy `app/Services/AuditService.php`, `app/Http/Controllers/Admin/AuditLogController.php` and `resources/js/Pages/Admin/Logs/Index.svelte` under `legacy_codebase/application/`. Preserve staff vocabulary, list-first filters, actor labels, details and filtered export. Rewrite authorization, arbitrary snapshots, unsafe fields, chain semantics and transaction boundaries. Preserve current greenfield `/staff/logs` tabs, table/cards, five-tab inspector and `/applicant/access-history`; do not copy the legacy route, policy grants or raw data exposure.

## Goals / Non-Goals

**Goals:**

- Every required event is attributable, scoped, minimized, durable and tied to its command or protected access.
- A new ledger epoch has a testable serial append order, verifiable canonical bytes and bounded tamper-evidence claims.
- Ordinary application identities cannot modify committed evidence; independent checkpoints expose covered rewrites/deletions.
- Every investigation surface enforces the same scope/field policy without private-field search or count oracles.
- Existing workflows remain operable with predictable transaction failure, replay and degraded-verification behavior.
- Whole-span coverage is established by a finite caller/event ledger, not inferred from grep totals.

**Non-Goals:**

- Replacing native recording with a package, event-sourcing domain models, Kafka, arbitrary plugin registration or separate per-domain audit engines.
- Rewriting historical hashes, inventing historical actors/times, making old branched events authentic, or deleting troublesome history.
- New Super Admin roles, general break-glass workflow, staff performance metrics, completed legal/PIA certification, or implementation of the offline proctoring engine.
- Changing admission/scoring/release business rules. Active admission ends at confirmed clearance under `08213721`; use clearance confirmation/reopening for replay proof. Retired enrollment-stamp/sheet operations are historical decoding only and must not be revived to satisfy an obsolete audit task.

## Decisions

These engineering choices guide the requested implementation; independent custody, retention policy, whole-span caller certification and shared activation remain explicit holds. Reader containment must not change the recorder contract while OMR producers are independently owned.

### 1. Keep one deep audit boundary

Evolve `RecordAuditEvent` and the existing catalog/query seams rather than install a parallel logging framework. Final public append interface accepts an event key, an explicit trusted execution context, and a schema-validated fact payload. Context resolves principal kind/ID, effective capability/relationship, scope, subject(s), command/execution identity, causation/correlation and outcome from server-owned facts, not browser/provider input. Automated workers must explicitly identify their service actor and originating human command when present; no default `'system'` for omitted caller identity.

One event catalog declares exact keys, domain, allowed scope kinds, mandatory fields, criticality, retention class, storage-safe fields, viewer/search/export/applicant field policies and target cardinality. It does not decide domain authorization. Reuse GF-21 `CapabilityAuthorizer` and any applicable existing field-policy seam; do not create another role matrix. Move/extend presentation catalog responsibilities only where needed; do not build a generic rules engine.

Inventory and migrate every affected caller, including direct controller/job/console producers. Remove old positional signatures, unused Foundation wrapper/adapters and prefix-based policy duplication after every caller has moved. No permanent compatibility overload. Historical reader support is an explicit data-version decoder, not an obsolete write API.

### 2. Serializable streams with a short final lock

Use one stream per institution per ledger epoch, plus a separately catalog-allowlisted global system stream. A missing institution is never a global event. No sharding by domain/office: one institution's event ordering remains comprehensible while independent institutions avoid an unnecessary shared hot row.

Provision a unique `audit_chain_heads` row for each stream before activation. In the same DB transaction, acquire the stream head row, assign `head.sequence + 1`, append the event, and advance the head. Unique `(stream_id, sequence)` and transactional head update enforce serialization. No dependence on random UUID/time order or locking the last event. Safe unique insertion/reselect handles first-use provisioning; no empty-table gap lock assumption.

Owner transactions acquire all domain locks in their existing deterministic order before taking audit head locks as their last new lock class. Multi-stream operations acquire heads in sorted stream-key order. Precompute validated payloads before locking; no provider calls, file I/O, export streaming or queue delivery while holding the head. Review callers that currently record mid-command and then acquire other domain locks. Domain writes, required audit, command receipt and durable outbox commit together; head advancement rolls back with them. Bounded deadlock retries retry the whole idempotent owner transaction, not only the append.

Alternative rejected: a global process mutex, UUID predecessor scan, queue-only/after-response recording or a separate DB connection for mandatory events. Those lose multi-process safety or atomicity. Single-institution write throughput is an explicit measured trade-off; partitioning is not a substitute for ordering.

### 3. Canonical authenticated envelope

New events retain UUID identity and add stream/epoch, monotonic sequence, event/schema/canonicalization version, UTC occurred-at and recorded-at, explicit actor kind/ID and effective capability, institution/office/program/cycle/session scope as applicable, subject type/ID or bounded target references, execution/correlation/idempotency references, outcome and required reason/override marker, retention class, previous digest, digest algorithm and key version. Keep the existing event hash fields available as data fields, not their old assurance semantics.

Store exact immutable canonical bytes alongside typed/queryable columns. Canonical v1 uses recursive deterministic map ordering, preserved list order, valid UTF-8 strings, explicit null/bool/integer types, finite bounded lengths and decimal strings for non-integer numeric facts; do not depend on floating-point serialization, locale, PHP insertion order or database JSON key ordering. Times use a single UTC microsecond representation. Unsupported values fail before mutation. Fixed cross-process fixtures define the format; no silent Unicode normalization or version reinterpretation.

Recommended authenticator: HMAC-SHA-256 with versioned audit-specific keys, never `APP_KEY`. The authenticated input includes stream/epoch, sequence, key/schema/canonicalization versions, both timestamps, actor/scope/subject/context, minimized facts and predecessor digest. Verify canonical bytes against typed columns as well as recomputing digest; otherwise changing a query column could mislead readers without changing the stored bytes. Genesis binds stream, epoch and cutover manifest. Old key versions remain available only to the authorized historical verifier for their retention period; no key bytes in DB, UI, logs, exports or source control.

Alternative: plain SHA-256 plus independently trusted checkpoints can have a bounded threat model, but does not meet the recommended keyed event authentication. No claim withstands an attacker controlling DB, runtime, active keys, checkpoint signer/storage and verifier together. A compromised app can forge new events under an active key; independent checkpointing limits which past boundary can be silently rewritten, not truthfulness of every submitted fact.

### 4. Enforce append-only outside Eloquent

Use a non-owner, non-superuser application DB role without UPDATE/DELETE/TRUNCATE or DDL rights on audit events, subjects/legacy associations and acknowledged checkpoints; prevent cascades from mutable user/domain tables. Add DB immutability enforcement and model guards as defense in depth. Runtime receives only the head-update rights needed for appending; ordinary users receive no direct database administration path. Migrator/archivist credentials are separate and not mounted in the ordinary app/queue runtime. Exercise permissions using actual connection roles, including queue/scheduler and newly provisioned tables; testing guards as DB owner is insufficient.

Verifier/checkpoint outcomes and export lifecycle history are append-only records; mutable health/export status is a projection, not replacement evidence. A privileged maintenance identity remains inside the stated threat boundary and its use is independently reviewed.

### 5. Preserve, classify and checkpoint historical evidence

Historical rows stay byte/ID/hash-preserved. Read-only preflight captures IDs, raw persisted fields, row count, digest manifest, branches/roots/tips, reconstructable-hash count, timestamp limitations and DB privileges. Preserve exact source bytes where available. Export only the digest manifest to independent custody; keep sensitive raw snapshots encrypted/access-controlled in approved evidence storage.

Use an append-only legacy association/target index for deterministically resolvable institution/subject/actor facts and a versioned decoder for known payloads. Every association records provenance, resolver version, operator and resolution time; corrections append a superseding association. Never infer scope merely from event prefix or a current viewer. The index cannot upgrade historical integrity claims. Unresolvable scope is quarantined from ordinary institution/office users; release requires an explicit authorized, audited disposition, not a broad permission bypass.

Create a new epoch bound to the legacy manifest, not to the lexically greatest historical UUID. Label the old period `legacy_unverified` with available individual-hash checks and known topology limits. Obtain independently acknowledged genesis checkpoint before verified-epoch promotion. No fabricated backfill sequence/occurred-at/effective capability.

### 6. Safe policy before derivation, search or discovery

Authorization first establishes institution and approved office/program scope through GF-21. Apply exact catalog policy and typed scope/subject predicates before counts, event suggestions, search, sorting or export. Only explicitly global catalog events can cross institution scope, and only when the viewer has approved global visibility. `getAllPermissions()` is not an independent scope authority.

For legacy unscoped events, use only proven associations; otherwise deny discovery. One policy-aware safe projection builds summaries, nested differences, metadata, JSON and CSV from approved facts, including actor identity fields. Do not derive summaries/diffs from raw payload then attempt to mask them afterward. Include `contact_email` and nested map/list cases in regression evidence. New events minimize sensitive data at append; do not store full applicant/contact/counseling snapshots just because a UI can hide them. Historical storage remains protected and is not rewritten for redaction.

Search indexes/queries use only fields visible and searchable to the current audience. A hidden field's candidate value cannot affect membership, counts, suggestions or sort. Retain authorized staff actor-name/email and reference search where policy permits. Exact catalog domain assignments also drive category filtering and event options, eliminating `admission`/`admissions`, `grading` and unknown-System mismatches. Unknown historical keys remain safely represented, not silently dropped or granted scope.

### 7. Mandatory evidence and clear failure semantics

Maintain a coverage ledger per concrete command/query/job, not just family prefix: source, event key/version, actor, scope, subject cardinality, transaction/receipt/replay behavior, allowed stored fields, failure policy, applicant visibility, acceptance proof and owning change. Every required GF-08 family and all seven operational steps map to rows, or an explicit dependency/activation hold. No missing row can be marked complete by a file-count metric.

Repair AI control-center owner transactions, protected report/audit reads, applicant/staff login outcomes and voucher lockout transitions. Successful protected reads durably append evidence before data/bytes are released; failure to append denies the protected response. Audit query evidence records normalized safe filters/scope, snapshot boundary, result count, execution ID and outcome; an inspector opening needs its own bounded server audit path when it exposes additional protected fields. Do not emit recursive audit reads while writing audit access evidence.

Denied protected actions record safe bounded outcomes where policy requires; invalid login attempts use system/anonymous provenance and safe keyed references, never submitted credentials or arbitrary caller-supplied identities. Persist threshold lockout transitions atomically with evidence. Avoid unbounded brute-force log amplification: bound request bodies, rate-limit and use approved per-window outcome aggregation while preserving every actual lockout/security state transition. If security evidence storage fails, keep authentication denied and emit a separate redacted operational incident; never record a false successful lockout transition.

Keep per-attempt notification/job outcomes distinct from one authoritative business completion. Same-key business retries return the stored receipt without another completion event; different-request reuse conflicts. Qualify the active `ConfirmAdmissionClearance` / `RevokeAdmissionClearance` receipt boundaries without resurrecting retired stamp/sheet commands. Preserve origin/executor distinction for service callbacks such as media-host events rather than assume that a callback itself is the human actor. Resolve principals only after the existing staff-session generation check; rejected stale-tab requests emit no domain completion under a replacement principal.

Xiam run events remain execution diagnostics. Mandatory proposal/confirm/execute/refusal/privacy/security evidence links central events to run/proposal/execution IDs at the existing owning transaction boundary; do not copy prompts or tool payloads wholesale, build an AI-only audit authority, or double-count command success. Offline replay/retention producers must be traced to existing owners: implement missing audit hooks for executable paths here; keep unimplemented upstream engines explicitly gated without claiming whole-system acceptance.

### 8. Applicant history is a separate safe projection

Resolve only server-owned attempts/targets, including cohort `attempt_ids` through normalized target references. Normalize staff office `program` to approved Program Head presentation/filter semantics without rewriting stored employment taxonomy. Distinguish applicant/staff/system/service/former or unresolved actors. Preserve provenance when staff transfer offices or accounts are deactivated: event-time actor facts are not replaced with today's office/name as historical truth; current display labels are visibly current where used. No raw payload/contact details/reasons reach applicant history. Protected PH opens remain applicant-visible with notice deduplication separate from non-deduplicated audit evidence.

Current protected paths are `ProtectedViewGuard` (`program.head_record_viewed`), `AdmissionSupportController` (`admission.support_projection_opened`) and protected PDF access through `ProgramHeadResultController`. Preserve current release/relationship gates, separate staff/applicant message audiences and independent 24-hour notice deduplication; never log message bodies or weaken a gate to obtain a populated audit fixture.

### 9. Snapshot-bound export and stable page state

Use the existing export capability, fresh authorization at execution and download, and the same safe query/projection. The retained route can start an export request; immutable membership comes from a transaction-consistent captured result set or ordered ID manifest, not `created_at <= now()` alone. For new streams a committed head boundary supports snapshots; legacy mappings, selected IDs and actor-label projections must be frozen consistently too. Count and membership are captured together before recording the export request, excluding that receipt. Iterate stable unique keys, never offsets on the live source query.

Bind acceptance to an actor/request-scoped idempotency identity and normalized request hash. Exact request retries reuse the original manifest, operation status and artifact under fresh authorization; changed-request reuse conflicts. Expired operations return an explicit expired state and require a new deliberate request, never silently recapture current history. Workers atomically claim the export operation and publish a completed artifact/checksum once; redelivery after generation recovers the existing authoritative result and does not create another snapshot or completion event. Claim expiry/crash recovery must not expose a partially generated file.

Provide bounded synchronous CSV for small requests; larger requests run on the existing queue with private artifacts, expiry and actor-bound downloads. Default safety caps for proposal review: synchronous 1,000 rows / 5 MiB, asynchronous 100,000 rows / 100 MiB, selected IDs 100, date window at most 366 days; reject excess with an explicit narrower-range/split instruction, never truncate silently. Historical archives remain separately authorized. Confirm these defaults under the measured workload before activation; no dependency addition is assumed.

The current browser expects CSV bytes from the export entrypoint. Adapt that consumer explicitly: small exports still download directly; queued acceptance returns a durable actor-bound operation reference, and the existing staff page shows pending/generating/ready/failed/expired state with authorized status and download actions. Retain the operation reference across navigation/refresh without exposing a bearer credential in the URL. Refreshing status reauthorizes access, does not recapture the source snapshot, and preserves current filters. No toast claims delivery merely because generation is queued or complete.

Append requested/generated/failed evidence with filter digest, scope, manifest reference, count, checksum and execution ID. A generated/download-authorized event is not proof the browser received every byte; distinguish streaming started/completed-server-side and transport unknown. On failure do not issue a success receipt. Reauthorize both job and download after grants change. Formula neutralization happens only at CSV encoding and must not mutate canonical facts or generic UI payloads.

Selections are page-local: changing filters, sort, page, page size or snapshot clears them; header state is set membership, not length equality. Export submits visible selected IDs and current filter/snapshot binding. Preserve sortable created-at/actor/event columns and table/cards. Use stable composite cursor ordering with ID/sequence tie-breaker for each allowed sort, not an unbounded `page=N` offset; retain next/previous navigation in the existing page shape.

### 10. Bounded operations and visible verification state

Indexes follow authorized predicates and supported sort keys: stream/sequence uniqueness; institution/recorded-at/ID; actor/recorded-at/ID; domain/event/recorded-at/ID; and bounded subject-target lookup. Store only approved searchable tokens/fields; start with PostgreSQL-native bounded/indexed queries and EXPLAIN evidence. A substring-search index/extension requires an explicit existing-runtime compatibility/dependency decision, not a full-JSON wildcard fallback. SQL-filter presence before mapping/decryption; compute summaries via aggregates and bounded rows, loading that tab only when selected if the current page contract permits.

Verifier validates genesis, contiguous sequence, predecessor/key/schema versions, canonical bytes versus columns, every covered timestamp/context/fact digest, immutable checkpoints, trusted head/tail boundaries and epoch manifests. Detect deletion at the tail by comparing trusted checkpoint/head evidence, not merely remaining links. Verifier records checked-through sequence/checkpoint, time and explicit `verified`, `pending`, `degraded`, `failed` or `legacy_unverified`; never label uncheckpointed tail events as independently anchored. UI may show locally consistent tail separately. Status must name scope/epoch/range and freshness. A failed verifier records an out-of-band incident if the ledger itself is unavailable; it must not silently reset a chain or repair history.

Checkpoint signer/storage is independently controlled, append-only and off the application database host/credential boundary. Appends commit without waiting for external checkpoint I/O. Durable checkpoint work is recorded atomically; publishing is idempotent and separately retried. Failure raises degraded health and forbids stronger assurance claims but never rolls back already committed domain events. Reference operating defaults: checkpoint at least every 5 minutes when events exist, warning at 10 minutes, full/incremental verification scheduled within 24 hours; promote only after operational owner accepts cadence and recovery expectations. Historical keys and trusted checkpoint material must survive restore/rotation.

A checkpoint is not a complete recovery boundary for the uncheckpointed suffix. Preserve an independent committed-boundary/recovery log through the approved PostgreSQL backup/WAL recovery procedure and reconcile both domain and audit commits beyond the last checkpoint. Qualification must cover checkpoint 100, backup through 105 and later committed 106–110 before the next checkpoint: restoring 105 cannot be called complete merely because it contains checkpoint 100. Recover the missing suffix from approved recovery material; if the actual committed boundary cannot be established, hold activation with explicit unresolved-loss status. State the accepted RPO and exposure window; asynchronous checkpoints alone do not promise zero loss.

Benchmark on disposable PostgreSQL with deterministic synthetic 100,000 and 1,000,000-event datasets, hot same-stream concurrency and cross-institution streams; measure EXPLAIN, query count, rows visited, p50/p95 latency, memory, append lock waits and export throughput. Proposal acceptance budgets on a documented reference host: default 25-row page p95 <= 1 second; bounded sync export <= 10 seconds; no O(total history) PHP presence/actor processing. Record app/DB timings separately and workload/hardware. Failing budgets blocks activation or requires a reviewed revised target, not fabricated scalability claims.

### 11. Hold-aware lifecycle without ledger holes

Use existing GF-19 `retention_holds` and lifecycle/data-class contracts, not a second audit-specific legal-policy engine. Implement audit-class evaluation, hold placement/release evidence, dry-run plan and immutable archive manifests. Audit/security working default is seven years subject to institutional approval; it is not a legal mandate. Releasing a hold never deletes data. Default before approval is preservation/no destructive purge.

A covering active hold forbids archival as well as purge/destruction under GF-19. Recheck policy, subject coverage and hold state atomically at maintenance execution time, not only during dry-run approval; a newly placed hold must stop an already planned archive/purge before moving or destroying evidence. Use the existing retention controller's concurrency/locking contract rather than a separate audit-only hold bypass.

Archive sealed epoch segments to private immutable storage with sequence ranges, hashes, key/checkpoint references and restore verification; keep searchable authorized metadata/locators where permitted. Retention applies to exports, backups, historical association indexes and verifier keys as well as primary rows. No row-by-row hole punching or app-role deletion of audit evidence. Destructive archive disposal requires approved lifecycle/holds, independent authorization, proven backup treatment and destruction evidence through a separate maintenance identity. Neither the planner nor a normal application request performs it. If key destruction prevents old verification, the policy must explicitly document that loss; never report verified history afterward.

## Risks / Trade-offs

- Serialized same-institution head can increase contention or deadlocks → short final-lock section, whole-command idempotent retry, hot-stream PostgreSQL proof and measured workload gate before rollout.
- Mandatory audit failure reduces availability → deny critical writes/protected reads, retain normal public/unprotected health channels, and provide redacted independent operations alerts; no best-effort mandatory evidence.
- Quarantining ambiguous historical scope reduces visible history → reviewed deterministic associations and explicit restricted state; never loosen tenant isolation to keep a populated screen.
- Large caller migration can drift with active domain work → one integration owner, checked coverage ledger, domain-owner reconciliation and atomic writer activation. No partial old/new writer epoch.
- Checkpoint/key custody needs real infrastructure → block stronger assurance until signer/destination/restore proof exists. A local fixture is software evidence only.
- More access evidence grows the ledger → minimize facts, distinguish repeated security attempts from transitions, bound read/search/export work and measure retention needs; do not deduplicate required PH access history.
- Legacy PII remains at rest → restrict access and approved retention, redact projections and never silently rewrite preserved rows. New payloads minimize at source.

## Migration Plan

1. **P0 Approve and trace:** review this design/test seams; complete event inventory and owner interfaces; promote needed canonical amendments; record custody, lifecycle and performance acceptance owners. No code authority until approval.
2. **P1 Contain:** repair scope/privacy/search, office/category/actor/applicant mappings, selection and misleading integrity copy on existing data. Unknown-scope history is restricted; preserve current layouts. Prove real route/UI behavior before expanding.
3. **P2 Prove the ledger:** implement additive schema, canonical format, stream locking, non-owner DB roles, verifier/checkpoint code and historical manifest/association tools in isolated databases. Migrate all recorder callers and test owner failure/replay boundaries; do not activate a mixed writer in shared runtime.
4. **P3 Close coverage and exports:** finish access/denial/lockout/report/Xiam hooks, receipt replay and consistent snapshot export; prove scope and revocation for queued/private downloads.
5. **P4 Qualify operations:** performance/load, key rotation/checkpoint outage, retention holds/dry-run/archive restore, least-privilege roles and browser acceptance. Obtain actual custody and approved non-destructive operational settings; destructive retention remains off unless separately approved.
6. **P5 Controlled activation:** back up and verify restore; pause all relevant writers (web/queues/scheduler/CLI), preserve baseline manifest, provision heads/keys, deploy all callers/roles together, verify legacy counts/digests unchanged and epoch genesis, acknowledge external checkpoint, then resume writers and smoke a complete synthetic journey. User approval is required for shared runtime writes/reset/migration; no shared reset/reseed is part of activation.
7. **Rollback boundary:** before the first new-epoch event, revert the deployment while preserving additive evidence and backups. After any new event, stop affected writers and roll forward or restore to an explicitly reconciled boundary; never resume the obsolete writer or discard post-backup committed domain events. Do not roll back by dropping audit columns/tables or restoring an old app over new domain history.
8. **Handoff:** record actual acceptance evidence, limitations, approved staff onboarding, manually created demonstration state and isolated-only fixture credentials/recreation/URLs. Never introduce applicant/pipeline records or pre-enrolled MFA into the institution baseline. Update tasks, this change's HANDOFF and the master checkpoint only with exercised results; deployment/conditional-family gates remain distinct.

## Open Questions and Decision Holds

- **Execution versus activation:** founder requested reconciled implementation on 2026-10-19; scoped reader containment uses existing real HTTP/query/browser seams. Full recorder-caller/canonical-contract reconciliation, independent custody and actual shared activation retain their separate gates. Tests assert outcomes/privacy, not mock echoes or implementation strings.
- **Custody / EV-012:** identify signer/storage operator, off-host append-only checkpoint destination, key secret injection/rotation/backup custodian and alert recipient. These are infrastructure/policy decisions; use existing tooling evidence first, then a human provisioning step only where agents cannot act. Local substitutes cannot clear independent-checkpoint assurance.
- **Retention / EV-013:** approve audit-class lifecycle/hold owner and archive/destruction procedure before any real deletion. Preservation and synthetic qualification are reachable without that approval.
- **Cross-domain coverage:** offline implementation, break-glass (if retained) and other not-yet-executable producer families must have an owning dependency and activation decision, not be silently removed from the full scope. Work here does not grant new domain behaviors.
- **Performance:** proposed numerical budgets/cadence/export caps are engineering defaults, not observed results or institutional SLOs. Accept or revise based on the measured reference environment before activation.

## Execution reconciliation and collision boundary (2026-10-19)

Reader containment is independent of the full recorder-caller census: prove its own FR-035/GF-08/GF-21 scope/field contracts and preserve the current producer API. Tasks 1.2–1.5 remain open where whole-span certification, historical manifests or custody are unavailable; they gate P2 and activation, not an already traced privacy repair. Do not describe that distinction as whole-plan completion.

Own only audit Staff/Applicant reader files and audit-specific tests/UI. OMR/Assessment/Examination producers, routes, seed paths, GLOSSARY and feature-map documents are read-only collision exclusions. Preserve the existing suggestion-list visibility delta. Unknown-scope historical rows fail closed pending proven associations; do not infer institution from today's actor membership or rewrite payloads.

The institution-only seed change supersedes baseline applicant/demo-pipeline requirements: use synthetic isolated acceptance fixtures and manually created approved demonstration journeys, never default/shared applicant seeding or pre-enrolled MFA. Shared `nexiam` is incident state and is not a verification target. Execute direct Pest only with SQLite `:memory:`, a non-existent config-cache path and invalid PostgreSQL fallback credentials/host; PostgreSQL role/concurrency/load qualification needs a separately provisioned disposable runtime, no `artisan test` fallback. Do not run shared resets, migrations or production asset publication.
