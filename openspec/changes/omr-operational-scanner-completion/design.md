## Context

Current production-style grading capture is entered through `/grading/sessions/{session}/omr`, so the session is already route-bound. `OmrCaptureResolver` then resolves detected Applicant Number against eligible assignments in that session, validates signed blank-instance/page provenance, follows the recorded submission to its frozen seat allocation, and selects the immutable hidden Set key. The resolver fails closed, but generic scanning cannot yet discover a session safely and the ordinary capture UI does not give each typed failure a complete recovery journey.

OMR Dry Run and real grading have accumulated separate host behavior even though recognition, evidence, review, and effective scoring must be identical. Physical qualification remains a separate evidence gate: no software path may present rehearsal or synthetic captures as production qualification.

Stakeholders are scoring staff, Test Administrators, active-duty proctors who own submission evidence, setup staff who own materials, and applicants whose Set/key data must remain redacted.

## Goals / Non-Goals

- Remove repeated manual session selection while preserving exact session authority.
- Resolve a generic scan automatically only when there is exactly one provable eligible submitted session, then adopt that scan into a production run.
- Mount one shared nested OMR workbench module from the separate production and Setup hosts while preserving the same operator rhythm.
- Give every resolver failure a plain, actionable, role-aware recovery path.
- Return missing-submission work to Exam Monitoring and resume the same immutable capture afterward.
- Use one application service chain for Dry Run and real OMR Scoring.
- Bind an immutable server `execution_kind`, expose a closed capability/command projection, and keep production and diagnostic authority adapters structurally distinct.
- Persist diagnostic evidence/reviews/outcomes only in a diagnostic namespace; expected vectors remain comparison-only.
- Preserve immutable evidence, audit, idempotency, concurrency, and fail-closed scoring.
- Consolidate ordinary scanner ownership under this change.

**Non-Goals:**

- Encoding applicant, session, Booklet Set, or answer-key identity in the QR.
- Guessing session from time, room, handwriting, name, birthdate, signature, or observed Set.
- Replacing the physical qualification corpus/gate.
- Building the proctor spatial seating/distribution workspace.
- Adding new multi-page operator behavior, per-aptitude timers, or scoring conversion rules.

## Decisions

### 1. Three session-context outcomes

The scanner context is one of:

1. `route_bound`: the operator entered from an Exam/Grading Session; that session is authoritative for the whole batch.
2. `auto_resolved`: a generic scan's detected Applicant Number has exactly one eligible assignment whose session is scannable and whose submission is recorded with a frozen allocation.
3. `selection_required`: zero or multiple eligible submitted sessions exist; the server returns bounded candidates or the responsible repair action and performs no scoring projection.

The browser never posts an authoritative session discovered on its own. A server query returns a signed/opaque resolution token or creates a server-owned draft scan context that the subsequent capture command consumes.

Alternative rejected: infer by current time/room. Schedule drift and late processing make that unsafe.

Alternative rejected: add session to the QR. It destroys reusable blank-sheet behavior and adds per-paper distribution binding.

### 2. Candidate discovery is bounded and exact

Generic discovery begins only after a valid Applicant Number proposal exists. It queries active, eligible Exam Assignments with a grading-capable session and separates candidates into:

- exactly one submitted/frozen candidate: auto-resolve;
- candidates missing submission: return `submission_missing` with Monitoring destination;
- more than one submitted candidate: return `session_ambiguous` and require explicit staff selection;
- none: return `session_unresolved`.

Candidate projections expose only the minimum authorized session label, schedule, room, and assignment reference. They do not expose Set/key identity.

### 3. Missing submission is repaired at its authority source

The scanner cannot create attendance or submission evidence. It retains the uploaded capture/evidence as an unresolved draft, returns an authorized Exam Monitoring link, and records a continuation identity. After Monitoring records submission, returning to the continuation re-runs server resolution against current state and the same immutable scan.

Alternative rejected: supervisor records submission inside the scanner. This combines conduct and scoring authority and makes the scanner a second monitoring workflow.

### 4. One recovery catalog drives API and UI

A server-owned recovery catalog maps each resolver code to:

- plain title and explanation;
- whether scoring is blocked;
- responsible role/capability;
- safe primary and secondary actions;
- whether retry, explicit match, duplicate disposition, Monitoring repair, setup repair, or quarantine is allowed;
- support code and technical detail;
- continuation behavior after successful repair.

The frontend renders the catalog. It does not maintain a second switch statement with competing rules.

Explicit applicant matching remains limited to eligible assignments. Invalid signed QR never permits display-code bypass. Duplicate disposition shows survivor and rejected capture evidence and uses the existing audited action. Missing seat/key/template defects route to their authoritative owner and cannot be manually converted into a score.

### 5. Shared nested workbench and immutable execution kind

Production and Setup remain separate route/host surfaces, but both mount one nested `OmrWorkbench` module. The module owns one operator rhythm:

```text
capture/preflight
→ session/material context
→ Applicant Number + QR resolution
→ processing
→ immutable evidence
→ review
→ recovery or terminal outcome
```

The hosts stay route-owned and provide only their authorized context, shell, and server projection:

- `/grading/sessions/{session}/omr` is the route-bound production host;
- `/setup/exam-materials/omr-test` is the Setup-owned diagnostic host;
- `/grading/omr` is the generic production intake/discovery host and adopts an exact-one resolution into a production run.

When a server creates a run it binds one immutable `execution_kind` enum: `production` or `diagnostic`. The browser cannot set, replace, or convert it through a URL, form field, or command payload. The grading route and generic adoption can create only `production`; OMR Test can create only `diagnostic`. Every status, evidence, and command projection repeats the run identity and execution kind, and the server rejects foreign or stale context.

All hosts consume the same processing orchestrator and nested presentation, but their authority adapters are structurally distinct. The production adapter reads real session, assignment, submission, frozen seat, and material-snapshot authority and may commit the existing production capture/score receipt contract. The diagnostic adapter reads explicitly test-owned aggregates and may persist only diagnostic captures, evidence, reviews, comparison results, and a diagnostic outcome. It cannot create or change production page claims/captures, scores, releases, activation, or qualification. The adapters share typed context and processing ports, not repositories or a `dryRun` boolean branch.

The server returns a closed, route- and kind-filtered capability/command projection. The closed capability set is `capture`, `review`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete` as applicable; the closed command union is `capture_start`, `capture_retry`, `review_save`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine_capture`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete`. The browser renders only projected commands. No generic arbitrary-action dispatcher or client-maintained action switch may bypass the projection.

Diagnostic expected vectors are accepted only by the diagnostic adapter for an authorized comparison projection after detection, resolution, review, and effective-answer projection. They never influence detection, geometry/transform choice, QR or Applicant Number resolution, answer-key selection, recovery outcomes, or production scoring. A passing comparison is diagnostic evidence, not production completion or physical qualification.

The shared chain is therefore behaviorally identical at capture, processing, resolver, evidence, review, and recovery seams; only server-bound context construction, authority, persistence, and the final typed outcome differ.

### 6. Concurrency and retry

Every repair command uses route-bound resources, expected versions, idempotency keys, and transactions. One concurrent action wins; the other receives a plain stale-change response and reloads authoritative state. Retries reuse immutable input evidence and append attempts/reviews rather than overwriting them.

### 7. Ownership consolidation

This change owns ordinary scanner session resolution, recovery UX, and Dry Run/real scoring parity. `omr-canonical-template-authoring` remains evidence for authoring/artifact contracts, `omr-evidence-visual-review` remains evidence for the workbench/review store, and `omr-physical-qualification-ux` remains authority for the unavailable real-device qualification gate. Their unfinished ordinary-scanner tasks move here or are marked superseded before code changes.

### 8. Separate route surfaces, one nested workbench

`Capture.svelte` remains the production grading host shell. It shows the selected grading session, persisted capture batch, roster, recovery, evidence review, revision validation, and production completion, but it does not expose a Dry Run switch or diagnostic pseudo-sheets. Its nested `OmrWorkbench` mount receives `execution_kind=production` and the production authority adapter.

The Setup host at `/setup/exam-materials/omr-test` owns the labeled Dry Run/diagnostic journey beside answer-sheet verification. Its nested `OmrWorkbench` mount receives `execution_kind=diagnostic` and the diagnostic authority adapter. It renders the same capture → processing → evidence → review → recovery rhythm, but its terminal action records only a diagnostic outcome and comparison evidence; it cannot enter grading confirmation.

The generic `/grading/omr` host is likewise production-owned. It captures the Applicant Number, performs bounded server discovery, and on an exact-one eligible submitted/frozen match adopts the immutable capture into the production adapter/workbench. Zero, multiple, or missing-submission candidates remain typed discovery/recovery states and never become diagnostic runs.

Auto capture, manual capture, and batch upload remain intake methods inside either server-bound run, not execution kinds or mode switches.

### 9. Evidence has one implementation and three presentations

`OmrDiagnosticEvidencePanel` remains the evidence/review implementation. Production desktop embeds it in the default side-by-side workspace; the existing modal becomes an optional focus/full-screen wrapper; mobile presents the same panel in a compact/review/full-screen dock. All presentations share selection, dirty state, decisions, and recovery state.

Opening mobile review pauses new Auto acquisition but does not cancel uploads or backend processing already in flight. New issues join the queue without replacing the operator's current selection.

### 10. Run-scoped live state and independent completion gates

Every workbench mount uses one guarded status client per run. The server projects page, sheet, and batch state with route context, session when production, run identity, immutable `execution_kind`, monotonic revision, normalized stage, raw detail status, known-unit progress, aggregate counts, safe closed commands/capabilities, and stale timestamp. The client rejects another route context/run/kind and any non-newer revision.

Guarded status-URL polling is the required first transport and permanent fallback. Server-sent events may use the same snapshot/event contract later; WebSockets are unnecessary. Progress uses completed units and never invents percentages when totals are unknown.

Per-page, per-sheet, and batch readiness remain separate. `ready` means eligible for validation, never committed. Production completion is `validate current revision → fresh authorization → commit → immutable receipt`; diagnostic completion is `record diagnostic evidence/comparison → immutable diagnostic outcome`. Neither completion path changes physical qualification. Production qualification remains an independent genuine printer/device corpus, measurement, pinned-baseline, and qualification-report gate; no Dry Run, generated fixture, diagnostic outcome, or production score receipt can satisfy it.

### 11. Exam Materials has three authorities, not a global action

`/setup/exam-materials` exposes Answer Sheet, Booklets, and OMR Test. Answer Sheet owns the active version for new preparation; a finalized Booklet owns its immutable Answer Sheet pin; OMR Test owns diagnostic capture and score projection without production writes. Exam Session setup selects only the finalized Booklet and displays the inherited Answer Sheet.

The Setup landing header no longer repeats Dry Run. Pair and Exam Kit remain internal historical structures, never staff-managed authorities.

### 12. Copy policy belongs to issuance

Copy policy is pinned on the print job and resulting blank instance:

- `unique_instance` preserves the existing one-ordinary-claim rule.
- `reusable_master` renders one signed master whose QR may appear on multiple physical copies.

The QR v1 payload and signature do not change. The instance lookup supplies policy, Answer Sheet version, and lifecycle. Each accepted physical use becomes an append-only page claim; legacy captured-page columns remain a first-claim projection during additive migration.

Alternative rejected: placing policy on Answer Sheet or Booklet. Physical handling can differ without changing academic material identity.

### 13. Emergency reproduction is a scoped claim allowance

When unique reprinting is unavailable, authorized assessment staff may create a reasoned allowance for additional claims against one source page in one Exam Session. The authorization has a maximum quantity, expiry at session closure, optimistic version, and append-only audit. Capture consumes it under row locks only after signature, page, template, session, and lifecycle checks pass.

An authorization never changes the source QR or copy policy. It permits another physical claim; it does not permit another accepted score. Same-applicant duplicates still require the existing survivor/rejected disposition.

### 14. Readiness is derived

The third card reports whether an active Answer Sheet and at least one finalized compatible Booklet can enter OMR Test. Print and reproduction status derive from issued records, claims, and open authorizations. No mutable Pair, Exam Kit, or generic readiness flag is introduced.

### 15. Console remediation and diagnostic pending-evidence gate

The approved console has one fixed-height host, a 3:2 desktop camera/queue stage, and a document/item-review stage. Only the contextual rail scrolls vertically; mobile uses a gallery/review presentation. Shell chrome uses existing semantic tokens. Settings and truthful shortcut help are on demand. Review and recovery retain immutable evidence, projected commands, typed reasons, dirty-navigation protection, acknowledged saves, and diagnostic isolation. This does not authorize new scoring or physical qualification behavior.

**Implementation gate — unresolved:** QR-disabled diagnostic capture currently appends `OmrPendingCapturePage` evidence under a run-owned pending set. `OmrDiagnosticRunStatusSnapshot` reads diagnostic captures and diagnostic item evidence; it does not read pending pages as review items. The approved contracts do not define an immutable association between those namespaces or how later page retakes supersede diagnostic evidence/reviews/comparisons. Pending page IDs must not be presented as diagnostic item IDs.

Before section 9's complete-console acceptance, an explicit decision must define:

- whether ready diagnostic sets feed the existing diagnostic analysis pipeline;
- immutable run/set/page/latest-attempt/input-asset/evidence-hash linkage;
- append-only projection, idempotency identity, run revision, and audit behavior;
- which retake supersedes a page's diagnostic capture and invalidates prior review/comparison/readiness without erasing history;
- expiry and actor/template scope, plus the continued prohibition on production claims, scores, adoption, activation, or qualification.

No bridge is approved by this gap record. The console cut remains incomplete; independent existing-endpoint safety repairs do not close this gate.

## Risks / Trade-offs

- Auto-resolution may surprise staff if candidate rules are unclear. Mitigation: show the resolved session before confirmation and provide Change only through server-returned eligible candidates.
- Retaining an unresolved upload across a Monitoring detour increases lifecycle complexity. Mitigation: immutable draft state, bounded expiry, explicit continuation status, and idempotent re-resolution.
- A shared nested module could appear to make Dry Run operational or qualified. Mitigation: separate route-owned hosts, immutable server `execution_kind`, closed command projection, distinct authority adapters, diagnostic-only persistence/outcome, comparison-only expected vectors, and an independent physical gate.
- Multiple active OMR changes can conflict. Mitigation: explicit ownership clauses and one implementation task list before editing code.
- Generic discovery could leak cross-session data. Mitigation: capability/scope filtering and minimal candidate projection.
