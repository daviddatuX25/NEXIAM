# Admission Lifecycle Four-Phase / Seven-Step Realignment Traceability

**Status:** ACTIVE — historical whole-change completion report is not reconciled with unchecked tasks; staff Applicant journey grouping amendment is separately scoped below.
**Change Directory:** `openspec/changes/admission-lifecycle-four-phase-seven-step-realignment/`
**Authority:** Reviewer Blueprint and this change's proposal/design/spec. Underlying domain behavior remains governed by its owning approved contracts. GF-21 `CapabilityAuthorizer` remains the authorization decision authority.

## 1. Canonical operational lifecycle

| Phase | Step | Required presentation | Route / boundary |
|---|---:|---|---|
| Application | 1 — Applications | Submission/intake and Registrar review. | Existing destinations; no new URI asserted. |
| Examination | 2 — Exam Scheduling | Examination session scheduling. | Existing `/exams/*`; route identity stable. |
| Examination | 3 — Exam Monitoring | Exam-day conduct and monitoring. | Existing `/exams/*`; scheduling/proctor-duty scopes remain independent. |
| Examination | 4 — Scoring & OMR | Scoring with OMR presentation. | `/grading` stable; existing domain IDs and tools unchanged. |
| Release of Results | 5 — Release Scheduling | Schedule result release. | Existing release destinations; route identity stable. |
| Release of Results | 6 — Day of Release / Encounter | Academic advising/counseling and program-pool/choice confirmation; include supporting print destination in context, not as another step. | `/consultation`, `/consultation/sessions` stable; no duplicate navigation destination. |
| Admission Clearance | 7 — Clearance & Enrollment | Admission clearance and separately evidenced physical enrollment-sheet issue. | `/registrar/enrollment-eligibility` stable; external university registration is outside NEXIAM. |

Canonical presentation IDs in the existing stages presentation contract: `application`, `exam_scheduling`, `exam_monitoring`, `scoring`, `release_scheduling`, `release_encounter`, `admission_clearance`. These identify presentation nodes only.

## 2. Source facts and state ownership

The seven current applicant projection records—submitted, review, exam, results, consultation, program choice, and admission clearance—are not the seven operational steps. Implementation must map lifecycle step IDs to existing authorized facts/details and must not claim a full realignment by relabeling those projection records. Keep result release, encounter, advice, booking, program choice, follow-up, clearance, and sheet issue as separate facts with their existing owners. Result release may occur before an advising decision; no new advice prerequisite is authorized.

| Concern | Disposition | Required target/evidence |
|---|---|---|
| Existing workflow facts | PRESERVE | Map to the appropriate presentation context; do not fabricate progress or merge state owners. |
| Existing useful tools | PRESERVE | Retain current tools and functional destinations; avoid duplicate nav entries and duplicate `href` values. |
| Release and advising ordering | PRESERVE | Release may precede advice; demonstrate separate facts and no added release gate. |
| Applicant program choice | PRESERVE | Allow counselor-endorsed choice confirmation or pool deviation under existing rules; no automatic counselor mutation or unconditional override. |

## 3. Cross-cutting invariants

| Invariant | Trace contract | Acceptance evidence target |
|---|---|---|
| Identifier stability | Preserve all existing URI paths, Laravel route names, methods, parameters, middleware assignments, capability/tool/model identifiers, Jitsi callbacks, and external configuration. Specifically retain `/consultation`, `/consultation/sessions`, `/exams/*`, `/grading`, `/registrar/enrollment-eligibility` (non-exhaustive). No aliases or identifier renames. | Route/interface registry diff or focused assertions of methods, route names, params, middleware, callbacks, and named paths. |
| GF-21 authorization | `CapabilityAuthorizer` and current server-authored scoped projections remain decision authority. Navigation/phase visibility never grants access. | Authorized/denied direct-destination and navigation projection regressions. |
| Proctor boundary | Exam Monitoring remains independently gated by existing scheduling authority or active proctor duty; duty-only access does not widen to other destinations/sessions. | Duty-only and unrelated-session denial regressions. |
| F2F result privacy | Score profiles are never serialized to the applicant before the in-person encounter; hiding them client-side is insufficient. | Server projection/serialization assertions before encounter. |
| Online release policy | Preserve existing online release policy branch unchanged. | Existing policy-on/off acceptance regressions. |
| Print support | Make supporting print destination discoverable within Release of Results without another step or duplicate link. | One intended route/link per destination; print appears in Step 6 context. |
| Governance workspace | Admin Office is a separate top-level governance workspace with Cycles, Personnel & Delegations, Policies, AI Governance, System Audits—not a fifth phase/eighth step. | Navigation hierarchy and unchanged scoped access assertions. |
| Clearance endpoint | Step 7 means document verification, admission-clearance confirmation, and separately evidenced physical enrollment-sheet issue. It excludes external course registration, enlistment, payment, and SIS matriculation. | Copy/projection checks distinguish sheet issue from external enrollment. |

## 4. Legacy and documentation disposition

- **Lifecycle taxonomy:** Adopt the four-phase/seven-step organization and presentation IDs as specified by the Reviewer Blueprint.
- **Existing application surfaces:** PRESERVE journeys, identifiers, useful tools, and route destinations; realign grouping/context only. For each changed legacy-backed page, implementation must inspect the matching legacy page/controller and record the full trace per `docs/project-context.md` §3 before code changes.
- **Manuscript/canonical documentation:** Preserve manuscript sources, historical evidence, unadopted alternatives, RAD phases, original Figure 3.2 current-state flow, and TAM/Appendix N item codes/scales/wording. Researcher section-by-section approval remains a prerequisite for canonical prose edits; measurement wording requires formal review/pilot disposition. No canonical prose or study data change is claimed here.
- **Admin Office:** Present governance destinations separately; infer no grants, roles, or scope expansion.
- **Unverified:** This planning package does not assert runtime inspection of routes, all legacy counterparts, seeds, responsive layouts, or states. Concrete implementation trace rows must name exact sources, actor/scope, states, disposition, requirements, command/query/page, authorization, transaction/idempotency/audit, recovery, and test evidence targets before code work.

## 5. Acceptance-to-artifact mapping

| Acceptance | Proposal | Design | Spec requirement | Tasks |
|---|---|---|---|---|
| Four phases, seven ordered steps and presentation IDs | What Changes | §1 | Canonical Four-Phase / Seven-Step Lifecycle | 1.1–1.3 |
| Map existing facts; don't relabel seven current records | Why | §1, §6 | Canonical Four-Phase / Seven-Step Lifecycle | 1.2, 2.2 |
| Step 6 includes encounter, advice, choice, supporting print without duplicate link | What Changes | §3 | Step 6 Release-Day Encounter, Privacy, and Choice | 1.4, 3.2–3.3 |
| Release may precede advising; preserve choice alternatives | What Changes | §3 | Step 6 Release-Day Encounter, Privacy, and Choice | 3.2–3.3 |
| Separate Admin Office governance workspace | What Changes | §4 | Separate Admin Office Governance Workspace | 1.6, 3.5 |
| Preserve all identifiers and GF-21 authz/proctor scope | What Changes | §2 | Stable Identifiers, Routes, and GF-21 Authorization | 2.1, 3.1 |
| Preserve F2F non-serialization and online policy | What Changes | §3 | Step 6 Release-Day Encounter, Privacy, and Choice | 3.2, 4.2 |
| Step 7 handoff is not external registration | What Changes | §5 | Step 7 Clearance and Enrollment-Sheet Handoff Boundary | 1.5, 3.4, 4.3 |
| Preserve manuscript and research boundaries | What Changes | §6 | — | 2.4 |

## 6. Evidence boundary

This file defines future acceptance evidence; it does not report tests, route inspection, browser checks, implementation, or runtime acceptance as complete. Implementation owners must update this trace with exact sources and observed results before checking tasks complete.

## 7. Staff Applicant journey grouping amendment (2026-10-19)

Founder superseded the initial grouped-facts design with an approved flat journey: one **Result released** row, **Complete** when `readiness.advised` is true and **Pending** otherwise. No Release of Results subgroup or separate release/advising detail rows. `readiness.result_released` does not control this staff-facing milestone; actual result publication and advising remain independently owned domain facts.

Trace: E2-S13, FR-020/021/024, GF-22 and this change's Step 6 requirement. Legacy `legacy_codebase/application/resources/js/Pages/Release/Index.svelte` and `app/Http/Controllers/Release/ReleasePrintController.php` provide result-list/print evidence, not an equivalent greenfield journey. **PRESERVE** the existing inner-page/sidebar layout and commands; **REFINE** grouping and labels only in `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte`. Existing `ConsultationAdmissionSupportQuery.readiness.result_released` and `.advised` remain independent, server-authored facts, with unchanged Guidance institution/cycle access and GF-21 authorization. The shared page's Program Head visibility is unchanged. Missing facts remain pending; ready/empty/denied/loading/conflict behavior and document-checklist disclosure remain unchanged. No transaction, audit, idempotency, retry or after-commit behavior is added; reload recovers the existing server projection. Evidence targets: all four release/advice fact combinations in a focused consumer test and the compiled Guidance inner page at desktop/mobile widths.

## 8. Registrar and applicant Home merged release milestone (2026-10-19)

Founder extends §7 to Registrar and explicitly selects one merged Home release milestone. E2-S13, FR-020/021/024 and GF-22; preserve legacy Release list/print and Portal dashboard interaction shape, refine existing greenfield milestone presentation only. Sources: `legacy_codebase/application/resources/js/Pages/Release/Index.svelte`, `app/Http/Controllers/Release/ReleasePrintController.php`, and `resources/js/Pages/Portal/Dashboard.svelte`. Existing `AttemptConsultationStatus::isAdvised` / encounter `status=done` supplies approve/modify/override completion; latest refer/defer is not completion. Printing and `ResultRelease` publication remain distinct. No Action, transaction, idempotency, audit, route, scope or privacy change; no historic backfill. Registrar uses existing authorized facts; own-applicant Home uses the existing server pipeline. Empty/denied/error states remain unchanged; missing decision is pending; scheduling remains reachable before completion. Regression targets: Registrar frontend publication/advice combinations and Home completion/bookable/scheduled states; compiled browser desktop/mobile checks. Seven operational steps remain in the backend; Home presents six entries by merging the release pair.

