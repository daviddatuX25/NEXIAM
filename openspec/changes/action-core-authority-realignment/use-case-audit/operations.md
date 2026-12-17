# Operations use-case audit (OPS)

## Scope, authority, and inspected sources

This is a finite, source-derived inventory of the 24 assigned entries in `operations-routes.json`, plus the application-wide command/job filename inventory and scheduler. It is not a claim that source-only inspection validates every behavior. Inventory authority is `openspec/changes/action-core-authority-realignment/`; that change is planning/inventory only. GF-23 is the operational design reference, not proof of implementation readiness. No application code or data was changed and no command, job, seeder, reset, test, build, or provider was run by this audit.

Inspected sources: `system/routes/web.php:1317-1343,1364-1377`; `system/routes/console.php:1-16`; `system/compose.yaml:1-269`; `system/app/Http/Controllers/Foundation/DemoStageController.php:19-102`; `DemoGuideController.php:10-18`; `DocsStateController.php:12-71`; `StatusController.php:15-149,151-347` (catalog structure, not every roadmap entry); `GlossaryController.php:10-16`; `HealthController.php:10-73`; `system/app/Http/Middleware/EnsureDemoEnvironment.php:9-19`; `system/app/Http/Requests/Demo/WarpDemoSessionRequest.php:9-25`; `system/app/Http/Requests/Foundation/StoreDocsStateRequest.php:12-28`; `system/app/Testing/Actions/ActivateDemoStage.php:9-26`; `WarpDemoSessionTimeline.php:9-124`; `system/app/Console/Commands/Foundation/ResetCommand.php:11-65`; `SyncCapabilitiesCommand.php:10-40`; `Demo/StageCommand.php:16-287`; `Demo/SeedPipelineCommand.php:17-68`; `Demo/TouchCommand.php:9-85`; `Demo/WarpSessionCommand.php:9-64`; `Demo/PrepareNoticeBridgeReminderCommand.php:24-139`; `Examination/AutoCloseExamSessionsCommand.php:15-133`; `Assessment/RecoverStaleOmrRunsCommand.php:18-129`; `PruneResultSheetPrintJobs.php:17-147`; `system/config/filesystems.php:33-39`; framework `FilesystemServiceProvider.php:83-126`; Boost `BoostServiceProvider.php:96-139`; Inertia DevTools `DevToolsServiceProvider.php:13-75`, `Http/Authorize.php:10-35`; tests `system/tests/Feature/Testing/DemoStageControllerTest.php:11-217`, `DemoTouchAndWarpTest.php:5-66`, `FoundationHealthTest.php:36-50`, `Foundation/StatusRouteTest.php:8-28`, `Authorization/CapabilitySyncCommandTest.php:10-49`, `Architecture/FoundationBoundariesTest.php:15-69`.

The runtime directory listings establish the complete filenames under `system/app/Console/Commands/` and `system/app/Jobs/`; semantics of many specialized domain handlers were not fully inspected. See the non-HTTP inventory and explicit limits below. Other dependencies not inspected include complete stage-specific seeder/action bodies, every capability role grant source, Docs SQLite migrations/config bootstrap, `ServeFile`/`ReceiveFile` internals and `public` server configuration, full Truss/Boost endpoint handlers/configuration, full UI page implementations, and each listed specialized job/command body. Those are not presumed safe or behaviorally complete.

## Use-case cards

### UC-OPS-001 — Prepare and inspect a synthetic pipeline stage

- **Actor/scope:** authenticated staff principal holding `demo.stage.control`; local/testing only; synthetic system fixture rows. Route group adds `auth`, `EnsureDemoEnvironment`, capability middleware; the final Action and seeder guard the environment again. Setup/pipeline stages have stage-specific prerequisites; stages requiring exam fixtures require an active finalized institutional OMR booklet, not synthetic material.
- **Trigger/prerequisites:** staff opens the demo deck, or POSTs a catalogued stage number. The stage catalog exposes presentation directions and demo sessions; the deck is not a production workflow page.
- **Normal path:** GET computes finalized-booklet readiness and lists only `EX-STAGE-%` sessions; POST resolves only exact catalogued integer keys and invokes the selected seeder through `ActivateDemoStage`. A successful stage refresh returns to the deck with count summary where provided.
- **Alternate/denied/error/stale:** guest is redirected by auth middleware; authenticated actor without capability is forbidden; production is forbidden; unknown/out-of-catalog stage returns 404; prerequisite refusal returns back with error; no general rollback or cancellation guarantee was established because individual seeder bodies were not reviewed. Synthetic OMR does not satisfy the institutional readiness predicate. Retry refreshes that stage and may have stage-specific destructive effects; detailed replay safety remains unverified.
- **State/owner:** changes are synthetic fixture setup, not domain transitions owned by this controller. The selected stage seeder is final fixture writer. Exact transaction/idempotency/audit behavior is not established for every stage.
- **Evidence:** source-reviewed controller/action/middleware; `DemoStageControllerTest.php:11-161` asserts capability denial, production denial, selected stage refresh, unknown preset, and synthetic/inactive OMR blocking. Parent-supplied runtime observation (2026-10-05): authenticated `/demo` deck stages 2–6 blocked with no OMR readiness; not freshly exercised in this audit. Credentials from source were intentionally omitted.
- **Disposition:** explain with caveat; developer/operator-only, not a staff business workflow.

### UC-OPS-002 — Warp a synthetic exam-session timeline

- **Actor/scope:** same staff capability and local/testing fence as UC-OPS-001; session lookup is restricted to `EX-STAGE-%` in the HTTP adapter. POST body stage must be one of the timeline presets.
- **Normal path:** select a demo session and supported preset; action updates its `starts_at` and `effective_end_at` relative to current time and may update status according to the chosen preset; controller reports that timeline edits do not trigger notification delivery.
- **Alternate/error:** unknown/non-demo session is not found; invalid stage fails request validation without updating session. Exceptions on stale or unsuitable status are not exhaustively specified. The CLI variant can target a named session or selects among a small predefined cohort and is separately restricted to local/testing; unlike the HTTP route it does not visibly enforce the `EX-STAGE-%` prefix for an explicit supplied code. Do not generalize the HTTP scope fence to CLI.
- **State/owner:** timeline fixture timestamp/status editing, not notification sending; separate examination Action owns real transitions. No notification is emitted by this warp path.
- **Evidence:** `WarpDemoSessionTimeline.php:47-123`, `DemoStageController.php:85-101`, `WarpDemoSessionRequest.php:19-24`; `DemoStageControllerTest.php:164-217`, `DemoTouchAndWarpTest.php:26-66` assertions cover supported time windows and invalid preset.
- **Disposition:** operator-only, with scope difference between web and CLI clearly explained.

### UC-OPS-003 — Read local capstone and demo reference surfaces

- **Routes:** client brief, demo guide, glossary, status roadmap, office guide and prototype (`R0043-R0044`, `R0047-R0050`); all registered only for local/testing, without authentication. `capstone.demo-guide` has demo directions; the ordinary guest `/demo` is a separate authenticated route and redirects guests (parent-supplied runtime observation, 2026-10-05). Parent also supplied successful guest HTTP 200 observations for capstone demo guide with demo credential/class names; this audit did not reproduce or publish any secret/credential value.
- **Additional static/public boundary:** `system/public/capstone-wireframe-review.html`, `capstone-manuscript-brief.html`, and `capstone-interview-guide.html` are additional files directly under the public root, not all represented by the conditional capstone route inventory. `system/routes/web.php:120-125` also registers unauthenticated `/omr-preview` and `/original-preview` routes outside the assigned OPS snapshot. Their content and deployment exposure were not reviewed here; classify them as additional publicly reachable static surfaces requiring separate classification, not as proof of local-only isolation.
- **Alternate/gap:** page content can be stale versus approved OpenSpecs and should not be read as implementation or readiness authority. Public route means unauthenticated only in local/testing for the listed capstone routes. No copy/review/publish procedure was found in this slice.
- **Evidence:** `routes/web.php:1364-1374`; `DemoGuideController.php:10-18`; `GlossaryController.php:10-16`; `StatusController.php:15-149`; `Foundation/StatusRouteTest.php:8-28` checks guest access and specific roadmap projection labels.
- **Disposition:** research-only / explain with caveat; not operational acceptance evidence.

### UC-OPS-004 — Read or save local capstone documentation state

- **Actor/scope:** no auth middleware by design; routes only register under local/testing. State is `docs` connection table, separate from system DB. GET accepts only `client-brief`, defaulting to that page, and returns key/value state. POST request limits to the client-brief page, at most 200 entries, key format/length and value length; transaction upserts nonempty values and deletes entries whose value is null/empty.
- **Alternate/error/retry:** request validation errors reject invalid page/entries; repeated upsert is key-based, but no version/actor/audit/idempotency receipt is defined. Empty/null means delete. No authentication, operator attribution, or concurrent-edit conflict behavior is present in inspected code. This is a development authoring aid, not production data or the greenfield domain DB.
- **Evidence:** `DocsStateController.php:12-71`; `StoreDocsStateRequest.php:12-28`; `routes/web.php:1364-1377`; `Architecture/FoundationBoundariesTest.php:31-57` asserts routes are absent when production route registration is rebuilt and names this controller as a local exception.
- **Disposition:** research-only, development-only.

### UC-OPS-005 — Probe application dependencies

- **Routes:** authenticated, capability-gated JSON probe `R0124`; public `/health` JSON `R0170`; framework `/up` `R0526`.
- **Behavior:** capability probe returns a fixed capability label after auth+`foundation.probe`. Health executes a DB `select 1`, **writes and reads** `foundation/health.txt` on `local` storage, reports mail configuration and queue database/after-commit configuration, and returns `503 degraded` only when DB/private storage unavailable; mail/queue misconfiguration alone is reported in the body but does not change status code. `/up` is Laravel's framework health route; its internal handler was not inspected and this route is unverified here. `compose.yaml` uses `/up` for app healthcheck, distinct from richer `/health`.
- **Actor/scope and safety:** `/health` and `/up` are public diagnostics and disclose coarse readiness. Health is not a pure read due to storage write and should not be treated as harmless read-only probe or run against environments without an authorized check policy. Capability probe requires existing GF-21 capability.
- **Evidence:** `HealthController.php:10-73`; `routes/web.php:119`, capability probe `1328-1330`; `compose.yaml:50-55`; `FoundationHealthTest.php:36-50` asserts expected ok/database/storage/queue shape (test explicitly overrides queue config). No runtime health result from this audit.
- **Disposition:** explain with caveat; GF-23 operational completeness not demonstrated by this endpoint.

### UC-OPS-006 — Inspect Inertia DevTools request entries

- **Routes:** `R0003-R0004`, framework package routes enabled only when `DevTools::enabled()`. Middleware includes session web, previous-URL tracking prevention, then `Authorize`. Inertia package's authorization permits every request in local environment; outside local it requires a configured gate for authenticated user. The index endpoint filters stored entries by component/request type/offset/limit; detail lookup requires a ULID and returns 404 if not found. Do not equate middleware presence with guaranteed authentication in local mode.
- **Scope/gap:** request/prop/source diagnostic entries can contain sensitive information despite package redaction machinery; repository storage retention defaults/config and actual redaction/enablement were not inspected. Treat as privileged developer diagnostic surface, verify configuration and data redaction before use.
- **Evidence:** vendor `DevToolsServiceProvider.php:13-75`; `Http/Authorize.php:10-35`; `Http/EntriesController.php:10-58`.
- **Disposition:** operator-only; exact exposure and redaction depend on uninspected config.

### UC-OPS-007 — Submit browser logs to Boost

- **Route:** `R0002`, POST endpoint without CSRF middleware; accepts request `logs` input or decodes text/plain sendBeacon payload, then writes browser channel logs. No app auth or capability appears in route declaration. No application-level trust/scrubbing policy was inspected.
- **Risk/gap:** endpoint is an unauthenticated development tooling surface; don't send private payloads/secrets and don't expose Boost tooling beyond intended local development without an explicit gate. Exact package enablement/environment guard not inspected.
- **Evidence:** vendor `BoostServiceProvider.php:96-139`; snapshot route metadata.
- **Disposition:** operator-only / verify configuration; no behavior retested.

### UC-OPS-008 — Serve files from local Laravel storage

- **Routes:** `R0514` GET and `R0515` PUT are registered by Laravel for configured `local` disk because `serve: true`; disk root is `storage/app/private`, despite generic route name `storage.local`. Route has no middleware in captured snapshot, but the final handlers require relative signed URLs: GET is signed unless disk visibility is public; PUT requires `upload=true` and a valid relative signature. Path traversal is caught and mapped to 404. Responses set no-store/no-cache and a sandbox CSP for GET.
- **Gap/security boundary:** authorization is signature-based, not user authentication/capability authorization; assess signer lifetime/scope and avoid public visibility for protected data. PUT accepts raw request content without inspected app-level MIME/size/ownership validation. Production invalid signatures become 404, other environments 403. Keep explicit signed URL issuance and file ownership controls in view; do not treat `storage/{path}` as ordinary anonymous storage.
- **Evidence:** `config/filesystems.php:33-39`; framework `FilesystemServiceProvider.php:83-126`; `ServeFile.php:25-61`; `ReceiveFile.php:26-48`.
- **Disposition:** explain_with_caveat; signature gate inspected, application-specific signer/ownership policy remains unverified.

### UC-OPS-009 — Inspect Truss diagnostics

- **Routes:** `R0518-R0521` index, schema API, asset and theme. Route declarations use package `Authorize` middleware. Package controller authorization/configuration, response contents and environment enablement were not inspected. Schema endpoints can disclose implementation structure; treat as operator diagnostic, not business API.
- **Evidence:** assigned route snapshot and middleware metadata only.
- **Disposition:** operator-only, explain with caveat; unverified package behavior.

### UC-OPS-010 — View UI kit gallery

- **Route:** `R0525`, `/ui-kit`, inside auth group, no additional capability. Inertia renders `UiKit/Gallery`. Authentication is established by route group; content is a reference surface, not a domain operation.
- **Evidence:** `routes/web.php:1317-1319`; UI implementation not reviewed.
- **Disposition:** explain with caveat, authenticated staff reference.

## Complete assigned route coverage

| Route ID | Route | Classification | Use case |
|---|---|---|---|
| R0002 | POST `/_boost/browser-logs` | source_reviewed | UC-OPS-007 |
| R0003 | GET `_inertia/devtools/entries` | source_reviewed | UC-OPS-006 |
| R0004 | GET `_inertia/devtools/entries/{id}` | source_reviewed | UC-OPS-006 |
| R0043 | GET `capstone/client-brief` | source_reviewed | UC-OPS-003 |
| R0044 | GET `capstone/demo-guide` | source_reviewed | UC-OPS-003 |
| R0045 | GET `capstone/docs/state` | source_reviewed | UC-OPS-004 |
| R0046 | POST `capstone/docs/state` | source_reviewed | UC-OPS-004 |
| R0047 | GET `capstone/glossary` | source_reviewed | UC-OPS-003 |
| R0048 | GET `capstone/office-guide` | source_reviewed | UC-OPS-003 |
| R0049 | GET `capstone/prototype` | source_reviewed | UC-OPS-003 |
| R0050 | GET `capstone/status` | source_reviewed | UC-OPS-003 |
| R0088 | GET `/demo` | source_reviewed | UC-OPS-001 |
| R0089 | POST `/demo/sessions/{sessionCode}/warp` | source_reviewed | UC-OPS-002 |
| R0090 | POST `/demo/stages/{stage}/activate` | source_reviewed | UC-OPS-001 |
| R0124 | GET `foundation/capability-probe` | source_reviewed | UC-OPS-005 |
| R0170 | GET `/health` | source_reviewed | UC-OPS-005 |
| R0514 | GET `storage/{path}` | source_reviewed | UC-OPS-008 |
| R0515 | PUT `storage/{path}` | source_reviewed | UC-OPS-008 |
| R0518 | GET `truss` | unverified | UC-OPS-009 |
| R0519 | GET `truss/api/schema` | unverified | UC-OPS-009 |
| R0520 | GET `truss/assets/{file}` | unverified | UC-OPS-009 |
| R0521 | GET `truss/theme.css` | unverified | UC-OPS-009 |
| R0525 | GET `ui-kit` | source_reviewed | UC-OPS-010 |
| R0526 | GET `/up` | unverified | UC-OPS-005 |

`R0518-R0521` are classified `unverified` because package handlers and the final authorization configuration were not inspected; their route metadata and handler identities are listed here rather than silently excluded.

## Non-HTTP entrypoints: global command/job filename census and ownership

This is the complete `system/app/Console/Commands/**/*.php` and `system/app/Jobs/**/*.php` filename census visible in the application tree during this audit. `owner` in the scope-limit text assigns primary domain audit ownership; Operations does not claim specialized domain state transitions. These filenames are not a complete inventory of framework/vendor entrypoints, listeners, callbacks, seeders or arbitrary CLI integrations. Specialized bodies not named above remain uninspected.

| Entry point file | Primary audit owner | Operations relevance / scope |
|---|---|---|
| `Console/Commands/Foundation/ResetCommand.php` | operations | `foundation:reset --force`; global synthetic DB/private-storage reset (UC-OPS-011). |
| `Console/Commands/Foundation/SyncCapabilitiesCommand.php` | operations / identity | Catalog reconciliation; not authz authority (UC-OPS-012). |
| `Console/Commands/Demo/StageCommand.php` | operations | Selected stage fixture refresh with guards (UC-OPS-001). |
| `Console/Commands/Demo/SeedPipelineCommand.php` | operations | Full fixture ladder, local/testing and active institutional finalized booklet gate (UC-OPS-001). |
| `Console/Commands/Demo/WarpSessionCommand.php` | operations | Timeline fixture operation, CLI scope differs from HTTP (UC-OPS-002). |
| `Console/Commands/Demo/TouchCommand.php` | operations | Updates hard-coded demo session/consultation timestamps; local/testing (UC-OPS-002). |
| `Console/Commands/Demo/PrepareNoticeBridgeReminderCommand.php` | communications | Special synthetic notice/reminder prep; reviewed template + exact fixture checks; no reminder emitted (UC-OPS-013). |
| `Console/Commands/Notifications/SendExamRemindersCommand.php` | communications | Domain owner for reminder production and scheduled invocations. |
| `Console/Commands/Notifications/RecoverNotificationDeliveriesCommand.php` | communications | Domain owner for delivery recovery and scheduler invocation. |
| `Console/Commands/Examination/AutoCloseExamSessionsCommand.php` | examination | Domain owner for exam close/cancel/reconciliation transition. |
| `Console/Commands/Assessment/RecoverStaleOmrRunsCommand.php` | grading / OMR | Domain owner for OMR processing run recovery. |
| `Console/Commands/Assessment/RunOmrPhysicalCorpusCommand.php` | grading / OMR | Domain-specific physical corpus runner; semantics not inspected. |
| `Console/Commands/Assessment/OmrCanonicalParityCommand.php` | grading / OMR | Domain-specific canonical parity check; semantics not inspected. |
| `Console/Commands/ReconcileOmrPhysicalRuns.php` | grading / OMR | Domain-specific physical-run reconciliation; semantics not inspected. |
| `Console/Commands/PruneStagedBundles.php` | grading / OMR | Domain-specific staged bundle retention/prune; semantics not inspected. |
| `Console/Commands/PruneResultSheetPrintJobs.php` | documents / printing | Domain owner for artifact retention/pruning; dry-run option exists. |
| `Console/Commands/Ai/EvaluateXiamScenariosCommand.php` | xiam-knowledge | Evaluation harness, not an operations-owned state transition. |
| `Jobs/Foundation/RunFoundationSideEffect.php` | operations + caller domain | Generic side-effect job; actual per-caller state effect is domain-owned and not exhaustively mapped. |
| `Jobs/Notifications/ProcessNotificationDelivery.php` | communications | Delivery worker domain owner. |
| `Jobs/Printing/RenderPrintJob.php` | documents / printing | Print rendering domain owner. |
| `Jobs/ResultSheet/RenderResultSheetThumbnailJob.php` | documents / printing | Result-sheet template projection/rendering. |
| `Jobs/Reports/RenderReportTemplateThumbnailJob.php` | enrollment-reports | Report-template rendering domain owner. |
| `Jobs/Assessment/RunOmrTemplateVerificationJob.php` | grading / OMR | OMR verification owner. |
| `Jobs/Assessment/RunOmrTemplateVerificationVariantJob.php` | grading / OMR | OMR variant verification owner. |
| `Jobs/Assessment/RenderOmrBlankInstanceBatchJob.php` | grading / OMR | OMR blank-instance material rendering owner. |
| `Jobs/Assessment/RenderOmrSourcePagesJob.php` | grading / OMR | OMR source-page rendering owner. |
| `Jobs/Assessment/RenderOmrMarkerCalibrationArtifactJob.php` | grading / OMR | OMR calibration artifact owner. |
| `Jobs/Assessment/AnalyzeOmrTemplateVerificationCaptureJob.php` | grading / OMR | OMR verification capture analysis owner. |
| `Jobs/Assessment/AnalyzeOmrCaptureSheetJob.php` | grading / OMR | OMR capture analysis owner. |
| `Jobs/Assessment/GenerateOmrDigitalProofJob.php` | grading / OMR | OMR digital proof owner. |
| `Jobs/Assessment/GcOmrCanonicalTempAssetsJob.php` | grading / OMR | OMR temp-asset collection; scheduled daily. |
| `Jobs/Ai/IndexKnowledgeVersionJob.php` | xiam-knowledge | Knowledge indexing job owner. |
| `Jobs/Ai/ReconcileXiamUsageJob.php` | xiam-knowledge | Xiam usage reconciliation; scheduled hourly. |
| `Jobs/Ai/ProcessXiamRunJob.php` | xiam-knowledge | Xiam run processing owner. |
| `Jobs/Ai/ExtractKnowledgeVersionJob.php` | xiam-knowledge | Knowledge extraction owner. |
| `Jobs/Ai/ReconcileKnowledgeIndexJob.php` | xiam-knowledge | Knowledge index reconciliation owner. |

### Scheduled operations observed in `routes/console.php`

- Hourly `ReconcileXiamUsageJob` (xiam-knowledge).
- Every minute `omr:recover-stale-runs`, with overlap prevention (grading/OMR).
- Daily `result-sheet:prune`, overlap prevention (documents/printing).
- Daily `GcOmrCanonicalTempAssetsJob`, overlap prevention (grading/OMR).
- Daily at 06:00 72h and 24h reminder producers; every 15 minutes 2h and 1h reminder producers; overlap prevention and one-server coordination (communications).
- Every minute notification-delivery recovery, max batch argument 100, overlap prevention and one-server coordination (communications).
- Every 15 minutes `sessions:auto-close --grace=15`, overlap prevention (examination).

No schedule was found for demo commands, reset/sync, UI, docs-state, health or diagnostics in the inspected `routes/console.php`. Compose runs separate app, general queue, OMR-verification queue worker, and scheduler services with health dependencies; database-backed queue; PostgreSQL; local mail sink and optional inference services. The Compose environment is a developer topology, not evidence of production configuration or backup/restore readiness. No Sail runtime is used.

### UC-OPS-011 — Destructive greenfield fixture reset

`foundation:reset` requires explicit `--force`; outside testing it requires default DB connection `pgsql` and rejects host/database strings containing `legacy`. It cleans all of `storage/app/private`, ensures foundation storage dir, executes `migrate:fresh --seed`, then separately seeds applicant-portal demo records. This is **global** to the greenfield application database and private storage, not a scoped fixture reset; it can delete unrelated greenfield records/files. Tests connection/runtime safeguards are not proof of correct target selection in every deployment. It does not reset separate Docs SQLite or named external services in reviewed code. Use only with explicit operator authorization and disposable local synthetic state; never as a casual feature reset. No execution performed.

### UC-OPS-012 — Reconcile capability catalog

`capabilities:sync` clears permission cache, runs catalog seeder, clears cache again. Existing test verifies deleted permission restored, route shifts forbidden→allowed, and rerunning aligns all role helper grants. This is a reconciliation mutation, not an authorization decision authority; GF-21 `CapabilityAuthorizer` remains authority. No operator authorization prompt is visible in command. No execution performed.

### UC-OPS-013 — Prepare specific notice reminder fixture

`demo:prepare-notice-bridge-reminder --version=<n>` is local/testing-only. In a transaction, it locks expected synthetic cycle/session, checks exact fixture assignments and applicant marker, authorized published reviewed reminder template version/provenance, current policy snapshot and audit/prior-delivery state, then warps to 24h window, advances session version/policy snapshot, and audits. Replays preserve the prepared fixture; existing reminder evidence blocks rewriting. It explicitly emits no reminder; scheduled communications command is a separate owner/handoff. Unknown or mismatched state fails closed with no preparation. Credential identity is found in source, but values are omitted.

## Cross-domain handoffs and unresolved contracts

| From | To | Condition | Contract/evidence | Gap |
|---|---|---|---|---|
| UC-OPS-001 | admissions, examination, grading, consultation, enrollment-reports, documents | Demo stage seeder materializes domain fixtures for a stage | `StageCommand.php:25-168`; stage-specific seeder classes | Full stage implementations and per-stage reset/idempotency/transaction guarantees not audited here; domain owners remain authority. |
| UC-OPS-002 | examination / communications | Timeline warp adjusts a fixture session time; no reminder emitted; reminder production remains scheduler/communications operation | `WarpDemoSessionTimeline.php:47-123`; `DemoStageController.php:95-100`; `routes/console.php:11-15` | Do not infer production notification or exam-state behavior from demo timestamps. |
| UC-OPS-013 | communications | Reminder fixture prepared, then actual scheduled producer may later act | `PrepareNoticeBridgeReminderCommand.php:44-125`; `routes/console.php:11-15` | Delivery/effect and provider evidence belong to communications audit; preparation isn't a sent reminder. |
| UC-OPS-011 | all domains | Full database and private storage are cleared and reseeded | `ResetCommand.php:17-64` | No per-domain data preservation, backups, restore test, or operator approval flow in this command. |
| UC-OPS-012 | identity and all capability consumers | Capability catalog drift exists | `SyncCapabilitiesCommand.php:25-39`; `CapabilitySyncCommandTest.php:10-49` | Grants/helper roles do not replace GF-21 final authorization. |
| UC-OPS-005 | app/runtime operations | Health check reports dependency shape | `HealthController.php:12-73`; GF-23 §3, §7 | Queue liveness, failed-job count, scheduler last success, migration compatibility and storage checksum not proven by `/health`. |

## Activity diagrams

### UC-OPS-001 / UC-OPS-002 — Developer demo preparation and stage activation

```mermaid
flowchart TD
  subgraph Staff[Staff demo operator]
    A[Open demo deck]
    B[Choose catalogued fixture stage]
    C[Choose EX-STAGE session and time preset]
  end
  subgraph Web[HTTP adapters and guards]
    D{Authenticated?}
    E{demo.stage.control?}
    F{Local or testing?}
    G[Render allowlisted demo sessions and readiness]
    H{Stage is exact catalog key?}
    I[Return 404]
    J{Institutional finalized OMR required and ready?}
    K[Return error without activating stage]
    L[Call selected stage seeder]
    M{Session code matches EX-STAGE scope?}
    N[Not found]
    O{Timeline preset valid?}
    P[Validation error, no timestamp change]
    Q[Save demo-relative starts/end/status]
  end
  subgraph Fixture[Fixture state]
    R[Selected synthetic fixture state refreshed]
    S[Session timestamps changed; no reminder sent]
  end
  A --> D
  D -- no --> T[Login redirect]
  D -- yes --> E
  E -- no --> U[403 denied]
  E -- yes --> F
  F -- no --> U
  F -- yes --> G --> B --> H
  H -- no --> I
  H -- yes --> J
  J -- no --> K
  J -- yes/not required --> L --> R
  C --> M
  M -- no --> N
  M -- yes --> O
  O -- no --> P
  O -- yes --> Q --> S
```

### UC-OPS-011 / UC-OPS-012 — Full reset and capability reconciliation (distinct operator risks)

```mermaid
flowchart TD
  subgraph Operator[Local developer / authorized operator]
    A[Request foundation reset]
    B[Request capability catalog sync]
  end
  subgraph Reset[foundation:reset path]
    C{--force supplied?}
    D[Refuse]
    E{Default connection is PostgreSQL or test?}
    F[Refuse]
    G{Configured DB host/name contains legacy hint?}
    H[Refuse]
    I[Clean all private storage]
    J[Fresh migrate and seed greenfield DB]
    K[Seed applicant portal demo]
  end
  subgraph Sync[capabilities:sync path]
    L[Clear permission cache]
    M[Seed catalog and role helper grants]
    N[Clear permission cache]
  end
  A --> C
  C -- no --> D
  C -- yes --> E
  E -- no --> F
  E -- yes --> G
  G -- yes --> H
  G -- no --> I --> J --> K
  B --> L --> M --> N
```

## Manual disposition

- **Ready to explain with caveat:** the local/testing demo deck, route gates, scoped HTTP timeline warp, capability sync, health endpoint shape, and dev-only docs-state semantics.
- **Operator-only:** global `foundation:reset`, demo fixture mutation, Boost/DevTools, Truss and UI-kit diagnostic surfaces.
- **Research-only:** capstone prose/static pages and docs-state workspace. These are development conveniences and not requirements/contracts or proof.
- **Blocked pending security/configuration review:** Truss package authorization/response, Boost route enablement and log scrubbing, Inertia DevTools data redaction/configuration, signed-file URL issuance and ownership policy, and public-root static exposure. The Laravel storage handlers do enforce relative signatures, but signer policy and protected-file ownership were outside this audit. No production readiness, queue recovery completeness, restore ability, or full system use-case validation is asserted.

## Standalone public HTML census added during integration

The parent enumerated all thirteen `system/public/*.html` files and inspected their title and selected storage/network declarations. This is a filename/purpose census, not full branch review or proof of production access controls. Static file serving is outside the Laravel route denominator; the conditional `/capstone` route registration alone cannot establish protection for these file URLs.

| Source file | Purpose observed in source | Manual / cleanup disposition |
|---|---|---|
| `system/public/xiam-asset-studio.html:6,799-803` | Mascot/expression studio; fetches local expression manifest | Developer asset tool; not a user procedure |
| `system/public/ui-design-lab.html:6-9,8885,8936,9152,9321` | UI-kit/design studio; stores presentation preferences locally | Design reference; later cleanup candidate after approved examples are retained |
| `system/public/ui-restoration-catalog.html:6-8,691` | Persona/dashboard restoration review | Design review, not authoritative live metrics |
| `system/public/admission-benchmark-studio.html:6,546-550,664-667` | Range-based benchmark preparation; browser-local save | Data-gathering aid, not governed benchmark publication |
| `system/public/benchmark-wizard.html:6` | Guided benchmark setup prototype | Preparation aid; no domain commit proof |
| `system/public/omr-split-preview.html:6` | Split-workbench preview | Prototype, not production capture/score evidence |
| `system/public/original-preview.html:6` | Revised OMR workflow preview | Prototype, not supported operational command |
| `system/public/omr-review.html:6,950-951,1028-1029` | OMR architecture/review deck with browser-local notes | Research/developer review, not physical qualification |
| `system/public/capstone-office-field-guide.html:6` | Office presentation/interview guide | Research questions and presentation material; revalidate claims before manual reuse |
| `system/public/capstone-admission-support-prototype.html:6` | Admission support/consultation interactive prototype | Illustrative only; not evidence of authoritative writes |
| `system/public/capstone-wireframe-review.html:6` | Wireframe review packet | Design/research archive |
| `system/public/capstone-manuscript-brief.html:6` | Manuscript briefing | Research archive; no current workflow authority |
| `system/public/capstone-interview-guide.html:6` | Interview protocol | Research method, not routine staff manual |

No files were removed and no prototype controls were executed. A later cleanup must retain required research provenance and migrate approved instructional content before retiring duplicate surfaces.
