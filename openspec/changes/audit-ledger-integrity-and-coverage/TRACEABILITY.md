# Audit remediation trace and acceptance map

Status: implementation requested after current-authority reconciliation (2026-10-19); only exercised containment checks can be marked complete. The 2026-10-18 investigation is historical defect evidence, not the current shared incident database state or successful ledger acceptance. `tasks.md` retains full scope and explicit owner/custody gates.

## Authority and legacy disposition

| Authority/evidence | Disposition in this plan |
|---|---|
| FR-035; NFR-015/016; REQ-AUD-001/002/003; REQ-UX-012 | Actor-attributed required evidence, formula-safe exports, bounded assurance, atomicity, verifiability and scoped protected access |
| GF-08 §§4/5/8/9; GF-19 audit/heads/checkpoints; GF-20; GF-21; GF-22; GF-23 | Canonical security/privacy/schema/transaction/authz/surface/recovery constraints; SEC-G5/EV-012 and institutional EV-013 remain evidence gates |
| `docs/legacy-reference/02-feature-replication-catalog.md` audit row | REWRITE trust boundary and assurance; preserve useful staff vocabulary and investigation journey |
| `legacy_codebase/application/app/Services/AuditService.php` | PRESERVE explicit semantic event vocabulary as evidence; REWRITE arbitrary snapshots/redaction and persistence policy |
| Legacy `app/Http/Controllers/Admin/AuditLogController.php` and `resources/js/Pages/Admin/Logs/Index.svelte` | PRESERVE list-first filters, actor presentation, detail and filtered-export affordances; REJECT old authorization/scope and raw-output authority |
| Completed `audit-log-explorer-modernization` change | Current greenfield route/layout baseline; preserve table/cards/five-tab inspector and distinct export capability; successor here owns repairs, not a rewrite of historical completion evidence |
| `08-e2-connected-slice-trace.md` REQ-VS-015 row | Evidence lead only: its FR-034/NFR-045 mapping is stale relative to current PRD; task 1.3 reconciles primary FR-035/NFR-016 and GF-08/19 rather than reusing stale IDs as approval |

## Stories, scope and observable proof

These are local proposed story IDs, not replacements for canonical epic identifiers. Task 1.3 maps them into the approved story catalog before implementation where required.

| Story | User value and capability/scope | Given / When / Then acceptance | Spec / tasks |
|---|---|---|---|
| AUD-S1 | As an authorized office reviewer, I want complete own-office evidence without other institutions' records. Existing `audit.logs.view`, fresh GF-21 scope; no new grants. | Given own/foreign/global/unresolved events and catalog decisions, when viewing/searching/counting/discovering/exporting, then only approved scope is observable and actual admission/grading keys remain findable. | safe-explorer scope/taxonomy; 2.1, 2.3, 2.4 |
| AUD-S2 | As a record subject, I want investigation tools not to expose private data by raw JSON, derived differences or search guesses. | Given real contact-email aliases and nested private fixtures, when using every staff projection/search/export channel, then hidden values neither serialize nor influence membership/counts/suggestions/sort. | safe-explorer safe projection/search; 2.2, 2.3 |
| AUD-S3 | As a command actor, I want an attributable event and trustworthy receipt for every committed critical operation. Same domain capability/subject as the existing Action. | Given audit failure, concurrent append or lost response, when executing/retrying an Action, then mutation/evidence/receipt agree, retries return prior success and no second completion is invented. | ledger + access-evidence; 3.1–3.8, 4.1, 4.4 |
| AUD-S4 | As an investigator, I want authenticated immutable ordered evidence and a truthful historical boundary. | Given concurrent PostgreSQL writers, privileged tamper and old branched rows, when verifying, then new ordering/tamper detection holds, ordinary SQL modification is denied and old history remains unchanged and labelled limited. | ledger + operations; 3.1–3.5, 5.4–5.6 |
| AUD-S5 | As an applicant, I want accurate access history for my own record. Existing authenticated own-attempt boundary; no staff capability required. | Given a PH in persisted `program` office, cohort targets and repeated access, when filtering history, then correct approved own events/human office appear, no peer facts leak and notice deduplication does not remove access events. | access-evidence history/provenance; 2.5, 4.5 |
| AUD-S6 | As a security reviewer, I want required protected reads, denials and real lockout transitions recorded safely. | Given report/audit reads or failed authentication reaching lockout, when the boundary executes, then evidence is durable before disclosure/state change, no credential is retained and recorder outage does not authorize access. | access-evidence reads/auth; 4.2, 4.3 |
| AUD-S7 | As an export-authorized reviewer, I want a consistent selected/filtered export and an honest receipt. Existing `audit.export`; fresh execution/download scope. | Given concurrent inserts, page changes, revoked grants or interrupted jobs/streams, when exporting, then membership/count agree, no hidden selection or unauthorized artifact is released and transport unknown is not called delivered. | safe-explorer selection/export; 2.6, 5.1–5.3 |
| AUD-S8 | As an operations custodian, I want verification, checkpoint, rotation and restore failures to be visible without rewriting committed history. Privileged operational role requires approved custody, not ordinary staff grants. | Given destination outage, rotated/missing keys or backup behind checkpoint, when verifying/recovering, then status names affected range/freshness, alerts exist and stronger assurance/writer activation waits for reconciliation. | operations; 5.4–5.6, 6.5, 7.1–7.2 |
| AUD-S9 | As an authorized reviewer, I want the existing explorer to remain usable as history grows. | Given qualified synthetic workloads and supported sort/search, when opening pages/presence/export, then processing is bounded, ordering/scope remain correct and measured budgets pass on the documented host. | operations workload; 6.1, 6.2, 6.6 |
| AUD-S10 | As the lifecycle custodian, I want retention to respect holds without breaking verifiability. | Given an active hold, unapproved destructive policy or sealed archive, when evaluating/releasing/restoring, then preservation is the default, release is not deletion and authorized restored evidence matches manifests/checkpoints. | operations retention; 6.3–6.4 |
| AUD-S11 | As a domain owner, I want human, worker and Xiam evidence to share ordinary authority without duplicate command outcomes. | Given a human action, service callback or confirmed Xiam replay, when the existing owner boundary executes, then actor/origin/executor and causation remain distinct and central evidence links without raw provider data or a new audit policy engine. | access-evidence provenance/Xiam; 3.6–3.8, 4.6–4.7 |
| AUD-S12 | As an authorized staff reviewer or applicant subject, I want audit times consistently in Philippine time. Existing reader/export capabilities and own-record/office scope unchanged. | Given UTC evidence and a non-Manila device, when viewing rows/cards/inspector/presence or filtering/exporting a Manila calendar day, then display and membership agree at midnight without changing stored instants/hashes. | FR-035, NFR-015/016, GF-21/GF-22; legacy list/filter/export PRESERVE, timezone boundary REWRITE; task2.3b and `spec-audit-manila-time.md` |

## Finding-to-deliverable coverage

| Investigation finding | Planned correction | Tasks / proof |
|---|---|---|
| UUID greatest-ID predecessor; branched stored history | Stream-head serialization, explicit genesis, preserved legacy epoch | 3.2, 3.3, 3.5; real multi-process PostgreSQL first-use/existing-head proof |
| Runtime superuser and mutable model/table | Least-privilege DB credentials, no event UPDATE/DELETE/TRUNCATE/DDL, defense-in-depth guards | 3.4; actual app/queue/scheduler-role SQL denial |
| Timestamp outside digest; missing canonical envelope | Authenticated versioned bytes and typed-column agreement | 3.1, 5.4; timestamp/context/type tamper fixtures |
| Missing verifier/checkpoints/key version/restore proof | Independent custody, verifier and health, rotation/recovery | 1.5, 5.4–5.6, 6.5; no healthy badge from hash strings |
| Missing institution admitted globally | Catalog scope, deterministic legacy associations, unresolved quarantine | 2.1; actual query/HTTP cross-scope denial, no discovery/count oracle |
| AI config persists before append | Owner mutation/receipt/audit transaction | 4.1; injected append rollback proof |
| Voucher/login failures and lockout evidence gaps | Safe bounded auth outcomes and atomic threshold events | 4.3; temporary/permanent transition and outage proof |
| Protected report/audit reads without durable evidence | Access-before-release and required denial evidence | 4.2; route-level response/evidence proof |
| `contact_email` and nested diff redaction gaps | Allowlisted projection before every derivation; minimize new storage | 2.2; real alias + synthetic nested behavior fixtures |
| Search over hidden raw JSON | Audience-approved searchable fields and bounded inputs | 2.3; hidden-value noninterference proof |
| Registrar `admissions`/actual `admission`, omitted `grading`, category drift | One exact event/domain/scope catalog | 2.4; list/filter/options/export parity |
| Applicant-as-staff; current-office rewriting; service-origin ambiguity | Explicit principal type and event-time context/origin/executor | 2.5, 3.6–3.8; real producer-path actor proof |
| Applicant PH `program_head` versus persisted `program` | Correct safe presentation/filter mapping | 2.5, 4.5; protected-open history and notice proof |
| Cohort `attempt_ids` invisible in history | Normalized bounded target matching | 2.5, 4.5; own-target cohort proof |
| Historical reversal replay finding, superseded by confirmed-clearance endpoint | Qualify active clearance/reopening receipt replay; keep retired stamp/sheet operations historical-only | 4.4; lost-response retry/conflict proof at current callable boundaries |
| Live offset export changes membership/count and includes its own receipt | Transaction-consistent frozen membership/projection, stable iteration and lifecycle evidence | 5.1–5.3; concurrent insert + revocation/interruption proof |
| Stale bulk selection exports hidden prior rows | Page-local membership and filter/snapshot binding | 2.6; actual browser select/page/filter/export proof |
| Full-JSON wildcard/count-offset work; unbounded PHP presence processing | Indexed safe queries/cursors, SQL-bounded presence, workload qualification | 6.1–6.2; EXPLAIN/memory/latency/hot-stream evidence |
| Missing execution/scope envelope, broad but uncertified producer usage | Full caller coverage ledger and explicit migration | 1.2, 3.6–3.8, 4.7; one row per actual executable contract |
| Xiam run stream not central audit proof; upstream offline/retention/break-glass uncertainty | Central linked mandatory evidence and explicit upstream gates | 4.6–4.7; no quiet scope removal or fake upstream implementation |
| Retention/destruction/archival not qualified | Existing lifecycle/holds, preservation default, sealed segments and separate maintenance | 6.3–6.5; synthetic archive/restore, no real purge before approval |

## Page, state, audit and recovery contract

- **Staff paths:** retain `/staff/logs` and its export entrypoint. Keep list-first filters, table/cards, actor/category/time sorting, presence tab and existing inspector shape. Do not invent a second admin route or merge unrelated personnel screens.
- **Applicant path:** retain `/applicant/access-history`; own-attempt server resolution, approved labels/categories and no payload serialization. Program Head access notices keep their existing independent deduplication policy.
- **States:** loading, ordinary empty, filtered empty, restricted/unresolved legacy scope, invalid query, denied/revoked, export queued/generating/generated/expired/failed/transport-unknown, verification pending/degraded/failed/verified/legacy-unverified, offline request failure and safe retry. No placeholder success for unavailable services.
- **Mutations:** domain owner transaction contains state + mandatory audit + receipt/outbox. Same-key success replays receipt. Failed transaction has no completion event; safe independent operational failure evidence must not masquerade as committed domain success.
- **Reads:** authorize scope/field policy first; capture safe snapshot; append required access evidence before response. Failed append denies protected data. Auditor-access recording must not recursively list audit records.
- **Exports:** freeze membership/count/projection before request evidence; exact filter/snapshot/selection binding; stable-key iteration; fresh job/download authorization; private expiring artifacts; formula-safe CSV. Generation/server stream progress is distinct from receipt by a browser.
- **Recovery:** preserve old evidence and committed domain results; verify against independent trusted boundaries. No chain repair by rewriting hashes or restoring obsolete writers after cutover.

## Test seams and evidence policy

Use highest existing practical behavior seams: real domain Actions and HTTP routes for authorization, field privacy, transaction failure/replay and applicant history; actual PostgreSQL multi-process/role connections for append/immutability/restore protocol; actual queue/export delivery boundary for snapshot/revocation; compiled browser surface for selection and truthfulness. A few deterministic canonicalization/tamper fixtures cover irreducible protocol edges; avoid hundreds of mocked forwarding tests.

Prior art: `tests/Feature/Staff/AuditLogExplorerTest.php`, `tests/Feature/Applicant/ApplicantAccessHistoryTest.php`, `tests/Feature/Auth/StaffPresenceTelemetryTest.php`, current domain failure/replay tests and PostgreSQL assessment/auth acceptance patterns. Reuse conventions; verify concrete test discovery/config before commands. Do not run reset-capable acceptance against the shared database. New permanent tests must catch consumer-visible privacy, state, boundary or protocol failures rather than pin implementation text/defaults.

For implementation: run the changed scenario red before the fix when practical, then affected tests plus actual runtime smoke. UI requires built browser observation. Report only exercised checks; no full-suite, production-role, independent-custody or throughput inference. Temporary proof code is removed after evidence is recorded; required regression coverage stays.

## Blocking decisions and readiness

1. Founder requested reconciled implementation on 2026-10-19. Focused reader authority/scope traces permit independent containment; full domain/caller and canonical-contract reconciliation still precede recorder migration and activation.
2. The actual caller census expands migration waves into bounded concrete ownership tasks/linked issues before editing them; the current design is not a claim that all callers have been certified.
3. Independent checkpoint/key custody and alert ownership block stronger assurance and shared activation, not safe planning or disposable software qualification.
4. Institutional lifecycle/hold/destruction approval blocks real purge. Preservation-only behavior remains mandatory and executable without a fabricated retention approval.
5. Offline and any retained break-glass activation remain with their owning change; activated features cannot claim audit completeness while their required evidence is absent.
6. Proposed export caps, cadence and latency budgets require reference-workload measurement and owner acceptance before activation.
7. GitHub issues organize approved work; OpenSpec remains implementation authority. Validation is not acceptance, and only evidenced completed tasks can be checked; no implicit shared activation follows from artifact readiness.

## Current execution boundary (2026-10-19)

Reviewed current commits through `b4def45e`, dirty-path inventory and the clearance, academic-referral, account-switch, institution-only seed and test-incident amendments. `08213721` removes the separate sheet/stamp journey; `d546fcc9` owns scoped academic review and case messaging. Protected events and PH PDF access retain current release/relationship gates. Current suggestion-list visibility in the dirty Staff projection is preserved, not overwritten.

Audit-only implementation owns Staff audit query/catalog/controller/page, Applicant audit query and audit-specific tests. Feature-map/GLOSSARY docs, OMR/Assessment/Examination producers, routes, seeders and active release/auth changes are excluded. The recorder signature and schema stay unchanged until producer ownership/caller census and activation prerequisites are cleared; SQLite checks cannot prove PostgreSQL locking or independent checkpoint custody.

The executable first frontier is reader containment: fail-closed explicit institution scope and shared private-note filtering; safe operational-field projection before summaries and recursive diffs; safe root-field search; office/category parity; applicant PH/cohort matching; page-local selection and honest legacy integrity presentation. Historical scope associations and event-time reconstruction remain uncompleted where provenance cannot be established; never infer them from current actor membership.

Acceptance processes are disposable Compose runs with direct Pest, SQLite `:memory:`, absent config cache, empty DB_URL and invalid PostgreSQL fallback. The damaged shared `nexiam` database and public runtime are not test targets. Browser evidence uses an isolated fixture environment, not public credentials or pipeline writes. The institution baseline remains applicant/pipeline-free; no seed/reset/deployment change follows from this audit request.
