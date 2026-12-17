# NEXIAM system use-case audit

Date:2026-10-05. Owner: `action-core-authority-realignment`, inventory and documentation only.

**No: the system is not validated for every possible use case.** This pass supplies a traceable inventory, activity figures and explicit execution/contract gaps. It does not certify institutional acceptance, production readiness, live-model behavior, media operation or physical OMR.

## Start here

1. [Coverage register](COVERAGE-REGISTER.md):146 use-case cards, source/test pointers, state/exception detail links, route and handoff coverage.
2. [Activity diagrams](ACTIVITY-DIAGRAMS.md):38 source-derived actor-lane views and rendered SVGs.
3. [Runtime observations](RUNTIME-OBSERVATIONS.md):safe entry navigation, denials and public browse-to-form handoff, with limits.
4. [Research Appendix O](../../../../manuscript/sections/04_appendices/04_appendix_o_use_case_activity_validation.md):manuscript use and evidence boundary.
5. [Audit protocol](AUDIT-PROTOCOL.md):authority, labels, safety and publication rules.

## What was inventoried

- Fourteen domain slices, with three additional OMR subdomain workers and integration-owner corrections.
- 537 registered route entries mapped once:536 at initial capture plus R0537 added during ongoing work. Existing IDs were not renumbered.
- 146 unique use-case cards; equivalent adapters are grouped without treating routes as use cases.
- Route classifications:518 source-reviewed within declared limits,9 blocked,10 unverified. None is a fresh mutation-pass count.
- 133 entrypoint records and111 declared cross-domain handoffs. Records can overlap; they are not133 unique background jobs.
- Complete observed filename census for17 application commands and19 jobs in their standard directories; additional pipeline jobs, worker endpoints and callers are recorded in domain registers.
- Thirteen standalone public HTML files separately classified in [Operations](operations.md); these are outside the Laravel route denominator.
- Existing tests were inspected as evidence pointers/assertions; no test suite was run.
- 38 diagrams rendered in Chromium with visible nodes/actor-lane clusters, source hashes and SVG exports. Rendering is not workflow proof.

The worktree changed during this audit. [Route drift evidence](route-drift-check.json) records the added benchmark recovery endpoint, and [the snapshot](route-snapshot.json) retains initial/reconciliation times. Source statements have the limits declared in their cards; they are not a frozen release certification.

## Domain registers

| Domain | Prefix | Use cases | Route entries | Activity views | Source |
|---|---|---:|---:|---:|---|
| Identity, staff authentication, personnel, and session lifecycle | IDN | 8 | 42 | 2 | [identity.md](identity.md) / [JSON](identity.json) |
| Institutional setup and reference governance | SET | 11 | 44 | 2 | [setup.md](setup.md) / [JSON](setup.json) |
| Public admissions, registrar review, and applicant portal | ADM | 7 | 28 | 2 | [admissions.md](admissions.md) / [JSON](admissions.json) |
| Exam scheduling, reservations, monitoring, and accommodation | EXM | 14 | 37 | 3 | [examination.md](examination.md) / [JSON](examination.json) |
| Manual scoring and grading lifecycle | GRD | 8 | 36 | 2 | [grading.md](grading.md) / [JSON](grading.json) |
| OMR authoring, qualification, physical capture, and scanner lifecycle | OMR | 33 | 108 | 8 | [omr.md](omr.md) / [JSON](omr.json) |
| Result documents, printing, templates, and release | DOC | 5 | 26 | 3 | [documents.md](documents.md) / [JSON](documents.json) |
| Consultation, counselling, and departmental referrals | CON | 8 | 48 | 3 | [consultation.md](consultation.md) / [JSON](consultation.json) |
| Admission support, benchmarks, program governance, and quotas | SUP | 7 | 37 | 2 | [support.md](support.md) / [JSON](support.json) |
| Enrollment handoff, reporting, and analytics | ENR | 9 | 29 | 2 | [enrollment-reports.md](enrollment-reports.md) / [JSON](enrollment-reports.json) |
| Notifications and case messaging | COM | 10 | 37 | 3 | [communications.md](communications.md) / [JSON](communications.json) |
| Imports and interoffice ingestion | IMP | 5 | 10 | 2 | [ingestion.md](ingestion.md) / [JSON](ingestion.json) |
| Knowledge governance and Xiam assistant workflows | XIA | 8 | 31 | 2 | [xiam-knowledge.md](xiam-knowledge.md) / [JSON](xiam-knowledge.json) |
| Developer demo operations, background commands, and system maintenance | OPS | 13 | 24 | 2 | [operations.md](operations.md) / [JSON](operations.json) |

## Important findings to route, not silently repair

These are source/contract findings and evidence gaps, not demonstrated exploit reports. Open the cited cards for exact inspected branches and boundaries.

| Area | Finding / evidence boundary | Register |
|---|---|---|
| Identity | Google explicit-link staff/voucher boundary differs from its contract; MFA-reset treatment of existing sessions needs a decision | UC-IDN-002,007 |
| Examination | Bulk booking bypasses single-session lifecycle/version/audit guards; Direct Assessment authority and same-cohort replay differ from its spec; accommodation scope and published-seat effects need proof | UC-EXM-003,006,007,011 |
| Admissions/Setup | Current submit source has fresh cycle/window/policy checks; older missing-intake-gate ledger findings must not be repeated as current bugs. Setup/current-institution and historical-data effects remain scoped gaps | UC-ADM-002; UC-SET-002–007 |
| Documents | Generated artifact, physical-print receipt and release are different facts; snapshot/current-pointer and legacy printed-timestamp semantics need reconciliation | UC-DOC-002–005 |
| Consultation | Dashboard scope isolation and follow-up ready-versus-released predicate need owner review; live online encounter/media remains unexercised | UC-CON-003,005,007 |
| Ingestion | Completed direct partial batches cannot retry failed rows through the interoffice resume endpoint; fingerprint sheet/map binding and approval/retry races need proof | UC-IMP-002–005 |
| Support/governance | Quota scope remains role-helper-dependent with missing version/replay/all-writer lock protocol; discussion read-marker topic authority and foreign catalog references need review | UC-SUP-005–007 |
| Reporting | Static/sample dashboard and chart values are not institutional measurements; export/filter/privacy semantics need evidence | UC-ENR-004,008,009 |
| Communications | Workflow-owned terminal retry is authorized, but unknown-outcome resends differ from review-only decision; global-switch and notice-document bridge acceptance remain scoped issues | UC-COM-003,006–008 |
| Xiam/Knowledge | Exact Inquiry/Assistant mode binding, full provider projections, lease recovery and domain receipt differences remain explicit; fake-backed tests are not live-provider proof | UC-XIA-005–007 |
| OMR | Physical qualification/activation fail closed without genuine provenance; authoring, diagnostics and reviewed score commit are separate workflows and software evidence only | UC-OMR-018,020–039; UC-GRD-006–008 |
| Operations | Guest development reference and diagnostics exposure needs containment before broad testing; stage refresh can reset pinned test work, unlike reading a manual | UC-OPS-001–010 |

## Runtime evidence actually exercised

The parent performed19 synthetic-Guidance entry navigations and9 guest entry navigations, plus one public homepage → program card → application form handoff. Guidance received403 on Admissions and Registrar eligibility; guests were redirected from `/demo` to login. Guest `/capstone/demo-guide` and `/truss` were accessible in local development.

The exam-materials request returned200 but failed to render its module during one transport observation; a later asset HEAD returned200. This is not a successful page reload or a diagnosed underlying code defect. See the log rather than counting every200 response as a pass.

No pipeline forms/mutations, fixture refreshes, resets, worker drains, provider calls, media calls or physical print/scan were intentionally executed. Session, audit, seen-state and derived-cache effects may occur on reads; an unchanged database is not claimed.

## Adoption into the proposed /demo manual

Do not expose this developer audit directly as a public manual. Its code paths and gaps are engineering evidence. A scoped manual change should:

1. Let intended authenticated readers open instructions without granting `demo.stage.control`; operational routes keep their current capability/environment/CSRF guards.
2. Separate operator-only fixture refresh, timeline warp, preparation commands and test-account distribution from ordinary reading/testing instructions.
3. Curate each approved case into actor → prerequisites → where to go → steps → expected outcome → blocked/recovery state → handoff. Use relative/current-origin links, not hard-coded localhost URLs.
4. Reuse the existing Xiam contextual tours, reviewed glossary and workflow-local import/OMR help under the same stable use-case identifiers; no competing copied procedure text.
5. Show readiness blockers instead of offering seeders or inventing complete starting state. No credentials, clinical content, answer keys, debug tools or unresolved institutional proposals in the ordinary tester view.

The active interactive-demo change owns its command deck, not this broader reader/manual access change. Manual implementation needs its own traced page/state and authorization contract. Application code, guide consolidation and module retirement are not implemented by this audit.

## Next validation gate

Use an isolated, reproducible evaluation dataset and explicit actor/resource manifest before exercising writes. For each case prove expected domain state, denied/foreign/stale alternatives, same-key and changed-payload replay, interrupted/retry behavior, transaction/audit/effect boundaries and races where applicable. Record source, automated evidence, observed workflow, live-provider/device evidence and stakeholder confirmation separately.

Missing policy authority must be decided by its owner before implementation. Genuine printer/device provenance, paired media/provider behavior and institutional sign-off cannot be manufactured by seeders or diagrams. Keep module/document cleanup separate until approved instructions and research provenance have a retained destination.

## Machine and derived artifacts

- `route-snapshot.json`, per-domain route inputs and the OMR partition snapshots preserve the audit denominator.
- Domain `.md`/`.json` files are maintained evidence records. `coverage-register.json` and `COVERAGE-REGISTER.md` are derived views.
- `activity-diagram-sources.json` and `diagram-render-results.json` bind figures to source and observed rendering. `diagrams/*.svg` are exports.
- `runtime-observations.json` and `RUNTIME-OBSERVATIONS.md` record actual limited interactions without credentials.

The original approved institutional diagrams remain unchanged. Appendix O supplements them.
