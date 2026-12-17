# Action-first domain authority — recovery plan

Status: **planning only** under `action-core-authority-realignment`. This change owns the cross-domain ledger, architecture acceptance criteria and sequencing; each business behavior fix needs its matching legacy disposition, FR/BR, story, page states and scoped domain OpenSpec before code. Xiam-specific execution, tool publication and privacy remain under `xiam-assistant-architecture-reset`; this plan is a prerequisite, not an alternate AI implementation authority. The sampled six-slice audit is retained as historical evidence in `../xiam-assistant-architecture-reset/HANDOFF.md` under “Cross-module Action/Query authority audit”, not a system-wide certification.

## Decision: universal reusable core, selective tool publication

The founder's clarification is valid: every meaningful domain behavior should have an ordinary, reusable application seam. **Action** is the write use case; **Query** is the read use case. Neither depends on Xiam, a provider, HTTP request/session state, or a page. Human controllers, jobs, imports, and approved Xiam adapters reuse that seam. An internal audit helper or worker step is not a separate user-facing domain operation just because its class name ends in `Action`.

“Every Action can be a tool” means **eligible for deliberate review**, not an automatic provider tool row. An Action is ready for *consideration* when it accepts explicit actor/system provenance and resource identity, enforces GF-21 capability plus target scope and final invariants, owns its transaction/locking/audit/outbox/recovery, has typed outcomes, and can be invoked safely without ambient HTTP state. Some remain **internal-only**, **human-only**, or **held pending policy/privacy**. Catalog presence, page relevance, mode, and user consent are additional *narrowing* gates, never grants. Tool publication is opt-in and versioned: a read tool invokes a safe Query; a mutation tool proposes an exact Action, and only an application-owned confirmation endpoint executes it with a stable execution ID. No provider receives an executable command, model name of an Action, arbitrary route, or blanket access to all Actions. Never synthesize a generic `action_name + args` tool or auto-reflect PHP classes into the catalog.

```text
Human FormRequest/controller ────────┐
Job/import with system provenance ────┼── GF-21 actor + resource scope
Xiam read/propose adapter ────────────┘        │
                                               ▼
                                 Canonical Action / Query
                         preflight → lock → final invariant → audit/outbox
                                               │
                                  authoritative typed result
                                               │
                 ┌─────────────────────────────┴────────────────────┐
                 ▼                                                  ▼
         human page projection                     field-allowlisted Xiam projection
                                         (only when explicitly approved/published)
```

The Action is **not** a universal dispatcher. Retain Laravel FormRequests, resource policies and GF-21 `CapabilityAuthorizer` on human ingress; re-evaluate resource scope and commit predicates in the Action because another caller may not have crossed that controller. Reads use Queries; a non-mutating preflight should share the Action's domain rule rather than duplicate it in a presenter or tool handler. The final locked Action rechecks the rule. Do not add a second registry of business permissions beside GF-21.

## Evidence that warrants a step back

- `system/app/Http/Controllers/Admission/ApplicantApplyController.php` accepts posted cycle/window IDs; `SubmitAdmissionAttempt` does not establish active/same-cycle/published/effective-window eligibility. A reused Action would reproduce this gap for every channel.
- `ExamSessionPresenter`, `ExamSessionProjection`, `ExamSessionPublishHandler`, and `PublishExamSession` disagree on Booklet/seating readiness; current Xiam positive fixture publishes without materials while the human page disables Publish. The approved material-routing contract expects a frozen material/seat manifest; a booklet-less policy exception has not been resolved.
- `ProposalService::confirm` claims, executes, and finalizes across separate transactions. An exam Action has no proposal execution identity to recover after a crash. Emergency stop/grant/scope/worker actor checks remain incomplete. A confirmation UI alone is not an exactly-once gate.
- `ChannelProjector` returns the authoritative result unchanged for `xiam_safe`; the `xiamExposure` projection name is metadata, not field-level privacy enforcement. The tool catalog filters `read|propose` and `xiam_safe`, but that is only one of several gates.
- `FoundationBoundariesTest` previously reported 1 failure / 2 passes because controller DB imports remain. The passing focused Xiam tests do not certify Action ownership. See `../xiam-assistant-architecture-reset/HANDOFF.md` for the sampled setup, release, ingestion, and printing evidence.

## Inventory before extending the catalog

Create a route-to-use-case ledger from active routes/jobs and the legacy-to-target trace, not from class-name enumeration alone. Every significant state transition and fact read gets **one row**, including system-only operations. For each row record: domain owner; human route/page or scheduled caller; legacy disposition and FR/BR/story; current Action/Query and all callers; GF-21 key, institution/office/owner/assignment target resolver; validation and shared non-mutating preflight; lock/order/uniqueness; audit/outbox; execution identity and replay/reversal; page states; classification and safe fields; demo fixture; focused tests; tool disposition `internal_only | human_only | candidate | published | held` and reason. A missing row or duplicate rule owner is a blocker for *that* use case, not an excuse to declare all modules unfinished.

The domain change records eligibility and safe fields, **not** publication. The Xiam change owns the separate tool adapter, schema, projection, consent, confirmation, privacy and provider proof. A sensitive/destructive Action may remain `human_only` despite being modular; there is no one-tool-per-Action requirement.

## Domain sequence and independent Xiam gates

| Domain wave | Scoped ownership and changes | Exit evidence |
| --- | --- | --- |
| A. Inventory and guardrails | Reconcile audited active routes, jobs and Actions with the ledger. Fix the architecture boundary test intentionally: put real domain/controller DB transactions behind their owner; keep the local-only docs-state exception explicit only if it truly lies outside production. Add focused guard coverage for direct canonical writes, not a blanket ban on framework model access. | Every critical operation has a named owner/caller and disposition; architecture checks run green with no suppressions masking production writes. |
| B. Public intake and shared scope | Under its own admission change, put active cycle/window/relationship/time and exact viewed privacy-policy consent into the ordinary admission Action and Query; scope IDs to institution. Preserve the existing human page shape. | Stale/closed/foreign windows and changed policy fail without attempt/audit side effects; legitimate submission, retry and page state pass in Compose PostgreSQL and browser. |
| D. Exam publish domain parity | Under its own examination change, resolve the material-mode policy. Make the Action the sole final predicate; page and Query use its non-mutating preflight and typed failure. The Xiam tool must consume the same rule only after its separate execution gate. | Human/domain success and refusal for material-ready, missing-material, stale-version and changed-roster cases; immutable snapshot/seat/audit evidence; clickable seeded session. The Xiam pilot closes Cut 7 tasks 9.3–9.5 separately. |
| E. Other domain ownership | Separate scoped changes for setup active policy/cycle/window/room and policy revision; consultation/release document ownership/readiness; import batch partial retry; print scope/worker fences; knowledge lifecycle audit/outbox and readiness. Keep already-Action-owned grading/OMR paths unless evidence identifies a defect. | For each module, prove transaction+audit atomicity, scope, concurrent/retry and page parity. Avoid a mega-refactor or a second capability framework. |

Parallel independent Xiam gates: **C. Execution containment** resolves worker actor/context, TaskGrant target, emergency stop, consent/epoch, Action-compatible stable execution identity and crash/retry receipts. **F. Tool publication/privacy** owns strict read/propose schemas, safe field projections, protected-read grants, browser/provider proof, Cut 8 privacy-owner decisions and connector approval. These are tasks of `xiam-assistant-architecture-reset`, never domain implementation tasks in this change.

Dependencies: inventory and the corresponding scoped domain repair precede exposing **that** operation; Xiam execution containment precedes any new Xiam mutation; the exam pilot needs both the exam domain predicate and Xiam execution gate. Unrelated domain cuts may proceed independently after their own trace; full cross-domain completion is not a prerequisite for every AI feature. No live provider or protected data promotion before Cut 8 and connector evidence. Report each shipped cut separately in its owning `HANDOFF.md` and the master checkpoint.

## Laravel and Boost consultation

Laravel 13 documentation supports container-injected controllers/jobs, model-aware policies/FormRequests, database transactions and row locks, and after-commit queued work; these are building blocks, not substitutes for NEXIAM's GF-21 decisions or durable PostgreSQL idempotency. Consulted the installed Laravel Boost 2.5.3 application-info and version-scoped `search-docs` for Laravel 13 authorization, container injection, transactions and queued-job locks. No package upgrade is needed for this planning decision; updating `laravel/boost` is optional maintenance and must be a separate lockfile/compatibility change, not hidden inside an Action-authority cut.

Primary docs: [Laravel authorization](https://laravel.com/docs/13.x/authorization), [container](https://laravel.com/docs/13.x/container), [database transactions](https://laravel.com/docs/13.x/database#database-transactions), [queues](https://laravel.com/docs/13.x/queues).

## Explicit holds

- Booklet-less exam publication: do not infer policy from the passing fixture or the page alone. Record the product decision and update the ordinary Action before exposing a publish proposal.
- Institution privacy owner: retention/export/deletion, detector profiles and protected provider projection remain undecided in the Xiam change. Metadata labels are not approval.
- Central applicant AI exposure/booking authority and provider spend model remain unresolved under Xiam. Neither an Action nor a GF-21 helper grant creates that authority.
- Changes in this document are **planning only**. Existing OpenSpec checkbox states and historical handoff evidence remain unchanged until the corresponding implementation is proven.
