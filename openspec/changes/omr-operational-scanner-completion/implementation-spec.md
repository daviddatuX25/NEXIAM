# OMR operational scanner completion implementation trace

## Authority

- Founder decisions: hybrid smart matching; route-bound scanning does not repeat session selection; generic scanning auto-resolves only one eligible submitted session; missing submission returns to Exam Monitoring; finish OMR before proctor map; Dry Run and real OMR Scoring use the same path.
- Legacy evidence: `docs/legacy-reference/02-feature-replication-catalog.md` classifies OMR as proposal/manual-review with manual fallback; `03-legacy-to-greenfield-crosswalk.md` forbids direct provider writes; `08-e2-connected-slice-trace.md` REQ-VS-010/021/032 requires uncertainty, human review, staged import semantics, provenance, and manual completion.
- Incumbent implementation evidence: `/grading/sessions/{session}/omr`, `Capture.svelte`, `OmrCaptureResolver`, `OmrEvidenceQuery`, append-only item review, physical rehearsal, and canonical authoring. Preserve useful interaction and evidence; rewrite session discovery/recovery ownership.
- Shared seam for this change: separate production, Setup, and generic route hosts mount one nested `OmrWorkbench`; the module owns capture → processing → evidence → review → recovery or terminal outcome.

## Shared implementation seam

`OmrWorkbench` is a nested presentation/state module, not a route replacement. Each host supplies a server-authored `OmrWorkbenchProjection` containing run identity, immutable `execution_kind`, stage/state projections, owner-grouped attention, and a closed capability/command union. The module renders the same operator rhythm and responsive evidence presentations; it does not infer authority from the URL or maintain host-specific action switches.

The server creates each run with one immutable `OmrExecutionKind`: `production` or `diagnostic`. It is derived from the authorized route and adapter, never from a client mode claim. The closed projected capability set is `capture`, `review`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete` as applicable. The finite projected command union is `capture_start`, `capture_retry`, `review_save`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine_capture`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete`; the route/kind projection may omit values, but the client cannot add any. There is no generic arbitrary-action dispatcher and no scattered `dryRun` boolean.

The shared `OmrProcessingOrchestrator` owns preflight, context/material resolution, Applicant Number and QR resolution, processing, evidence projection, review, and effective-answer projection. `ProductionOmrAuthorityAdapter` and `DiagnosticOmrAuthorityAdapter` are separate implementations of the typed context, evidence/review persistence, and terminal-outcome ports:

- Production reads real session, assignment, submission, frozen seat, and material-snapshot authority and may commit the existing production capture, page-claim, score, and receipt contracts.
- Diagnostic reads explicitly test-owned aggregates and may persist only immutable diagnostic capture/evidence/review/comparison records and a diagnostic outcome. Its boundary cannot create or change production captures, page claims, scores, releases, activation, assignment/submission state, or qualification state.

The diagnostic adapter may carry an expected vector only into an authorized comparison projection after effective answers exist. It cannot influence detection, geometry/transform selection, QR or Applicant Number resolution, answer-key selection, recovery, score projection, or command availability. A passing diagnostic comparison is never a production receipt or physical qualification.

| Host | Route | Adapter / execution kind | Terminal authority |
|---|---|---|---|
| Route-bound grading | `/grading/sessions/{gradingSession}/omr` | `ProductionOmrAuthorityAdapter` / `production` | revision-bound production completion and immutable receipt |
| Setup OMR Test | `/setup/exam-materials/omr-test` | `DiagnosticOmrAuthorityAdapter` / `diagnostic` | isolated diagnostic outcome and comparison evidence |
| Generic scanner | `/grading/omr` | discovery first; exact-one adoption into `ProductionOmrAuthorityAdapter` / `production` | same production workbench after server-owned adoption |

Generic discovery returns only bounded session candidates or an authority-source repair. An exact-one submitted/frozen candidate receives a server-owned adoption/continuation identity and enters the production adapter; zero, multiple, or missing-submission candidates never fall back to diagnostic execution or expose Set/key data.

## Trace

| Story | Legacy disposition and requirement | Command/query and page | Capability/scope | State and recovery | Audit/concurrency | Evidence |
|---|---|---|---|---|---|---|
| OSC-S01 Route-bound batch scanning | PRESERVE session-first grading flow; REWRITE trust boundary. FR-041, NFR-041, REQ-VS-010 | Existing grading OMR route mounts `OmrWorkbench` with server production context, `Capture.svelte` host shell | `guidance.scoring.omr`, selected session | loading, ready, denied, stale session, completed | route-bound session; client cannot replace; batch idempotency | Pest route-authority + browser batch proof |
| OSC-S02 Generic exact-one discovery and production adoption | REWRITE; no authoritative legacy generic OMR. FR-041, REQ-VS-010 | `/grading/omr` discovery → adoption token → same `OmrWorkbench` production run | `guidance.scoring.omr`; institution/session scope | Applicant Number unreadable, zero match, one auto-resolved, multiple selection required | immutable continuation; expected version on explicit selection; no diagnostic fallback | Pest zero/one/multiple/cross-session + desktop/mobile browser |
| OSC-S03 Missing submission repair | PRESERVE monitoring authority; REWRITE continuation. REQ-VS-008/009/010 | workbench recovery → `/exams/sessions/{session}/monitoring` → same scan | scoring cap to view; monitoring duty/manage cap to write | blocked, denied, repair available, repaired, still missing, expired continuation | submission action remains idempotent/audited; re-resolution reads current truth | Pest no-partial-score + browser detour/return |
| OSC-S04 Applicant exception | PRESERVE human review/manual fallback; REWRITE safe matching. FR-041 | eligible assignment query + `ResolveOmrApplicantException` + shared recovery card | `guidance.scoring.omr`; resolved session only | retry, unresolved, conflict, invalid choice, resolved, stale | append audit; expected sheet version; idempotency | Pest and keyboard/mobile UI |
| OSC-S05 QR recovery | REWRITE provenance boundary. REQ-VS-032 | signed QR resolver, display-code recovery, shared recovery card | `guidance.scoring.omr` plus blank-instance scope | absent/undecodable retry/recover; invalid signature quarantine; duplicate claim | page claim uniqueness; audit; no invalid-signature bypass | Pest absent/invalid/concurrent claim + browser |
| OSC-S06 Duplicate disposition | PRESERVE manual review; REWRITE explicit history. FR-041 | duplicate pair query + `ResolveOmrDuplicateDisposition` + shared side-by-side UI | `guidance.scoring.omr`; same batch | first/current evidence, keep/reject, reason, stale, resolved | append-only evidence; one concurrent winner | PostgreSQL race + frontend/browser |
| OSC-S07 Template/seat/key/Set failures | REWRITE fail-closed repair. FR-041, REQ-VS-010/032 | resolver + server recovery catalog + owner destination | scoring read; setup/session owner for repair | template mismatch, seat missing, key missing, observed Set conflict, quarantine/support | no manual scoring bypass; no partial score; audit repair owner actions | focused resolver/score tests + state cards |
| OSC-S08 Diagnostic parity | SPIKE/REWRITE under manual-first gate. FR-041, NFR-041 | shared `OmrProcessingOrchestrator` and `OmrWorkbench` with distinct adapters | Setup diagnostic scope vs scoring scope remain separate | same resolver/evidence/review/effective-answer outcomes; diagnostic visibly simulated | isolated diagnostic outcome; no production capture/claim/score/release/activation/qualification write | behavioral parity tests + Compose scenario |
| OSC-S09 Flexible paper lifecycle | NEW greenfield design; legacy has no OMR paper-copy authority. Preserve staged review and explicit staff action; REWRITE provenance/authz/concurrency. FR-039–041, NFR-041, REQ-VS-010/032 | Exam Materials → blank print policy; production OMR → authorized copy reconciliation | `guidance.scoring.omr`; selected template/session scope | unique claim, reusable claim, authorization open/used/exhausted/expired/void, duplicate review | print/claim/authorization idempotency; row locks; append-only audit | PostgreSQL constraints/race tests + Setup/production desktop/mobile proof |

## Page and state contract

### Shared nested workbench

- Every host renders `capture/preflight → context → processing → evidence → review → recovery or terminal outcome`.
- The server projection supplies route context, session when production, immutable `execution_kind`, revision, normalized stage, raw detail, known-unit progress, aggregate counts, safe actions, and staleness.
- The client preserves selection and dirty review state while applying only newer snapshots for the same route context/run/kind.
- `OmrDiagnosticEvidencePanel` remains the one evidence implementation, with desktop inline, focus-modal, and mobile dock presentations.

### Route-bound OMR Scoring

- Session context is shown once in the production page header.
- Staff scan many papers without selecting the session per paper.
- A blocked sheet remains in Needs attention; other sheets may continue where batch rules allow.
- `production_complete` validates the current revision, re-authorizes, commits production state, and returns an immutable receipt.

### Setup OMR Test

- The Setup host labels the run Dry Run/diagnostic and shows the selected answer-sheet/test context without pretending to be a grading session.
- The diagnostic adapter may retain immutable diagnostic evidence, reviews, comparisons, and `diagnostic_complete` outcome only.
- No diagnostic command can create or change production capture, page-claim, score, release, activation, assignment/submission, or qualification state.
- An expected vector is comparison-only and is never supplied to recognition or resolver services.

### Generic scanner

1. Capture/upload and validate the image in the generic production host.
2. Read Applicant Number and signed QR evidence.
3. Server resolves one eligible submitted session or returns a bounded decision.
4. On exact-one resolution, issue the production adoption identity and continue in the same nested workbench.
5. Show the resolved session before review; no hidden Set/key.
6. Continue through the same evidence/review/production-completion chain as route-bound scanning.

### Recovery card invariant

Every card contains a plain title, one-sentence explanation, `Scoring blocked` or `Ready`, responsible owner, one primary action, at most one secondary action, copyable support code, and collapsed technical details. Repairs return to the same immutable sheet and refresh server state. Unsupported retained codes become quarantine/support, not raw-code-only UI.

### Emergency paper reproduction

1. Authorized staff open the selected Exam Session OMR workbench.
2. They identify the valid source sheet page, enter a bounded additional quantity and reason, and authorize reproduction.
3. The photocopy retains the source QR; signature, Answer Sheet, page, session, and lifecycle validation remain mandatory.
4. Capture consumes one allowance and records an append-only authorized-copy claim.
5. Same-applicant duplicates still require the normal side-by-side survivor/rejected disposition; authorization never creates another score.

## Stop gates

- Do not implement session inference using time, room, handwriting, name, birthdate, signature, or observed Set.
- Do not add applicant/session/Set/key identity to QR payloads.
- Do not let the scanner create submission evidence.
- Do not let a client set or convert `execution_kind`, invent a command outside the closed projection, or route diagnostic output into production.
- Do not let expected vectors influence detection, transform/key selection, resolver outcomes, or recovery.
- Do not claim Dry Run, generated fixtures, diagnostic outcomes, or production score receipts physically qualify production OMR.
- Do not implement across old overlapping ordinary-scanner task lists after this ownership record.
