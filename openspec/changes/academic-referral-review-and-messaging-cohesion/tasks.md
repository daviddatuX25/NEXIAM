## 1. Contract gates and traced ownership

- [x] 1.1 Complete the exact legacy/disposition → FR/BR/story → page/state → Action/Query → capability/scope → idempotency/audit/after-commit → acceptance crosswalk in this change's HANDOFF. Open matching legacy Program Head and messaging pages/controllers first; record missing analogues honestly. Preserve existing list/detail shape and canonical Follow-up terminology.
- [x] 1.2 Reconcile D-080 with current physical/digital issuance evidence in `ProtectedViewGuard`, `AttemptProgramFacts`, `RecordThreadService` and the release owner. Record one approved predicate or the precise missing policy; no print-only bypass, historical release fabrication or global predicate replacement. Block affected implementation until settled.
- [x] 1.3 Resolve how program-relevant case context is explicitly shared versus private counselor text, separate from `ProgramAdvisingNote` audience/history. Identify the existing mechanism or obtain the bounded classification decision before exposing any note.
- [x] 1.4 Approve exact referral recipient policy: assigned PH only, owning-Dean addition or substitute. Bind to explicit current ownership and GF-21 scope; record in-app-only staff scope and preserve unrelated historical applicant-notice requirements. Coordinate current notification/release/session integration owners before editing shared seams.

## 2. Repair canonical applicant and conversation entry

- [x] 2.1 Replace missing `consultation.applicants.show` references in the bounded academic-entry path with canonical `admission-support.show` in `ProgramHeadController` and affected link builders; migrate callers without aliases. Prove registered route generation and actual HTTP entry.
- [x] 2.2 Make `AdmissionSupportController` resolve the explicit program/year against current actor and applicant relationship before projection. Remove first-permitted-program substitution for explicit links; fail opaque on mismatch. Preserve summary/protected audit semantics.
- [x] 2.3 Fix `ApplicantAdmissionSupport.svelte` initial and same-component tab selection from validated selected-root/tab state. Preserve program/year in Back to threads and safe allowlisted origin return paths.
- [x] 2.4 Preserve exact root/attempt/program/year in Messages `case_record_url`, program conversation links, notification links and case-to-Messages links (`CaseConversationQuery`, `ApplicantOfficeInquiryController`, `NotificationProjection`). Replace `program_id`/`program_code` mismatch with one validated canonical link contract.

## 3. Restore scoped academic-review presentation

- [x] 3.1 After gates 1.2–1.3, update `ProgramHeadApplicantQueries` and the shared applicant page with this applicant's permitted released chart/table/sheet, referral reason/state, attributable advising outcome and exact-program shared context. Reuse shared read-only results; do not pass the unrestricted Guidance support object or expose other programs.
- [x] 3.2 Distinguish private counseling notes, explicitly shared case context and published program/year notes in the view model and UI. Preserve private history/audience boundaries; show truthful summary/release-blocked, unavailable/error, denied and missing-analysis states. Keep all Guidance mutation controls absent.

## 4. Make existing pending work discoverable

- [x] 4.1 Derive one effective unresolved-review count/projection shared by `ProgramHeadCandidateListsQuery`, dashboard and `OperationalQueueBadgeProvider`; use existing effective digital/paper outcome authority, active year/institution/practice and current program ownership. Count program-review cases consistently.
- [x] 4.2 Add per-program PH and owned-program Dean navigation badge keys through `NavigationBadgeProjector`/`StaffNavigationBuilder`; keep sidebar count independent of local search filters and message/notification unread state.
- [x] 4.3 Add an accessible static attention dot beside the existing Follow-up tab count in `ProgramShow.svelte`, with academic-review purpose text and no new queue, lifecycle status or perpetual animation. Clear only from effective review resolution/ineligibility, not viewing a tab or reading a message.

## 5. Emit bounded referral attention

- [x] 5.1 After gate 1.4, connect both `RecordConsultationDecision` referral create/reopen and `OpenProgramFollowUp` through one domain side-effect seam using the existing transactional notification dispatcher, approved current recipients, generic in-app template and exact review link.
- [x] 5.2 Bind dedupe to exact committed referral generation; handle command replay, rollback, reopening, revoked/foreign recipients and retry-time validity. No applicant/email broadcast, private preview text or implicit mass historical backfill.

## 6. Converge conversation creation, display and return paths

- [x] 6.1 Fix `ApplicantAdmissionSupport.svelte::submitNewThread` to consume `CaseConversationController::openSupport` JSON receipts, with captured immutable body/UUID through uncertainty and exact-root selection after success; preserve the internal opener's actual response contract. Prove no duplicate root/message on retry or re-click.
- [x] 6.2 Remove `OpenApplicantSupportConversation`'s unchecked identity fallback after `CaseMessageRecipients` returns empty; do not merely import the missing class and bypass current participant eligibility. An authorized open with no eligible notice recipient must not crash or produce an ineligible notice.
- [x] 6.3 Reconcile `CaseMessageRecipients` with the approved existing participant contract: enumerate current eligible program co-participants and applicant independently of sender, exclude sender and unauthorized Guidance/Registrar; no new membership or broad role broadcast.
- [x] 6.4 Use existing `CaseConversation.svelte` with one selected transcript/composer in case page and Messages. Make Staff discussion versus Applicant conversation explicit and persistent; remove redundant wrapper chrome, not privacy boundaries. Explicit open actions create actual first messages; navigation creates no empty roots and no second browser window.
- Deferred by founder selection: former 6.5 office-inquiry HTML convergence. Preserve baseline office routes, views, actions and AI behavior; not an acceptance item for this minimal cut.
- [x] 6.6 Consume existing program conversation continuation and messaging revision updates, or make the program card an explicitly bounded preview with exact-scope View all in Messages. Preserve search/cursor/return context; no hidden twentieth-row cutoff or stale unread badges, and no extra polling owner.

## 7. Query/read/privacy boundary qualification

- [x] 7.1 Correct denied-only pagination continuation in `CaseConversationQuery` so >500 denied candidates cannot advertise existence/continuation or skip readable roots; preserve bounded subject-only queries and exact context cursors.
- [x] 7.2 Complete the existing bounded badge-discovery contract in `MessagingBadgeProvider` without loading every root for per-row authorization/transcripts. Preserve fresh GF-21/relationship filtering; measure representative query work rather than claiming a measured slowdown from source alone.
- [x] 7.3 Prove the shared actor/root observation watermark across both surfaces, concurrent incoming N+1, closed-root exact replay versus new-send denial, access revocation/account switch clearing, and distinction between pending review, unread message and unread notice. Preserve actual-enrolled cutoff without treating clearance/sheet handoff as enrollment.

## 8. Isolated end-to-end acceptance and handoff

- [x] 8.1 Add only behavior-focused regressions at existing Pest/Vitest seams for route/context/open receipt, release/privacy, effective-count parity, notice replay/rollback/recipient scope, pagination, read propagation and denied boundaries. No wiring/source-text tests or shared production mutation.
- [x] 8.2 Exercise an isolated compiled Compose scenario: Guidance/TA referral → assigned PH/owning Dean notice and badge → exact applicant review → staff discussion → same root in Messages → reply/read reconciliation → applicant conversation and own reply → no staff-private leakage → resolution clears pending count only. Use focused regressions for multi-program, closed/revoked/pre-release, retry and bounded continuation boundaries. Office/AI cleanup is excluded by the founder's minimal-scope selection.
- [x] 8.3 Inspect actual desktop/390px and short-screen list/detail/back behavior, persistent audience and applicant/program labels, keyboard/focus/error/empty/retry states and zero horizontal overflow. Record authenticated surface limits honestly.
- [x] 8.4 Provide additive isolated clickable developer fixtures and record actual staff/applicant login method, feature URLs, expected starting state and safe recreate commands in HANDOFF; never reset/reseed protected shared data or fabricate logins.
- [x] 8.5 Run affected checks once after integration, record actual results, update traced owner/crosswalk documents and master checkpoint, remove throwaway verification artifacts, and keep this change unarchived until all required gates and acceptance are complete.

## 9. Founder-authorized controlled system rollout

- [x] 9.1 Integrate the qualified minimal case/referral changes into a latest-main staging copy, preserving newer Release Day/portal-copy behavior and unrelated office/AI source. Compare per-file baselines before applying; install complete dependencies before activating routes and review links.
- [x] 9.2 Run focused backend/conversation checks and compile the current integrated frontend. Publish hashed assets additively and switch the correct runtime manifests; retain older assets and restart queue workers gracefully. No migration, reset, shared seed, credential change or historical notice/release backfill.
- [x] 9.3 Exercise thread opening against the exact published compiled bundle with isolated synthetic data; verify live route/asset delivery and available authenticated surfaces without protected-data writes. Record public-auth limits, affected surfaces, final runtime status and rollback evidence in HANDOFF and the master checkpoint.

## 10. Messages initiation with explicit academic-program selection

- [x] 10.1 Add a freshly authorized, bounded program/applicant discovery projection for academic case opening. Restrict current institution/year/workspace, accepted/released cases, current selection or open targeted follow-up, historical actual-enrollment cutoff and existing GF-21 capabilities. Return names/references only; deny foreign/stale program/year opaquely.
- [x] 10.2 Add Messages Start conversation using a shared opener extracted from the existing case page. Multi-program reviewers explicitly select an authorized program (or retain an exact validated program context); single-program reviewers may preselect their sole program. Select an eligible applicant and separate staff/applicant audience before writing; no first-permitted-program fallback.
- [x] 10.3 Preserve captured body/UUID, exact-root receipt/navigation, request cancellation/order, access-loss clearing and same-operation retry. Clear applicant/results/drafts on target or audience changes; disable captured fields. Keep creation in existing Actions/endpoints, one composer, no new grants or office/AI changes.
- [x] 10.4 Add behavior-focused scope/eligibility and draft/race regressions, exercise PH and multi-program Dean creation and denied contexts in the isolated compiled runtime, publish with concurrent-file/asset guards, and update developer data/HANDOFF/master.

## 11. Guidance discussion audience-navigation repair

- [x] 11.1 Trace the reported Guidance session-entry404 to the previous case/Messages navigation contract. Keep explicit academic program/year validation intact; add a year to the case return URL only when a program context exists. Preserve session, selected-root clearing and academic context.
- [x] 11.2 Prove the exact mounted-page regression fails before/passes after, retain academic and validated Guidance contexts, run focused opener/advising checks and production build, publish assets additively, and exercise the original authenticated HTTPS click plus390px opener without sending a message. Record bounded evidence and recovery in HANDOFF/master.

## 12. Shared advising display within existing Academic review

- [x] 12.1 Approve design §12's scoped background field allowlist and shared-display interface; retain D-080 release/relationship gates, exact-program/year validation, existing audit and private-note exclusion. Founder selected Approve at the implementation checkpoint on 2026-10-20.
- [x] 12.2 Deepen `system/app/ProgramHead/Queries/ProgramHeadApplicantQueries.php` with an allowlisted academic analysis/background projection using existing sources, safe availability and provenance; filter nested and recorded program evidence server-side, without new inference or unrestricted support props. Shared `RecordedEvaluationApplicability` retains one persisted-evidence freshness implementation for Guidance and academic reads.
- [x] 12.3 Reuse/extract read-only presentation from `system/resources/js/Components/admission-support/TabFmResultView.svelte` and its existing radar modules; keep Guidance actions in `TabFmConsultationCard.svelte`. Fill out `ApplicantAdmissionSupport.svelte::recordSection` in the existing layout, including visible unavailable states and vertically stacked mobile content; preserve tabs, navigation, Discussion and workflow controls.
- [x] 12.4 Extend existing `system/tests/Feature/Admission/ScopedApplicantProjectionTest.php` and `system/tests/frontend/tabfm-result-view.test.ts` seams for available/unavailable/history, nested own-program filtering, denied/release-blocked privacy and Guidance behavior; run focused checks, compiled desktop/390px PH/Dean/Guidance smoke and scoped formatting. Backend 9/376; Guidance freshness consumers 5/111; frontend 29/2 files; final build 2m4s. Populated compiled display used a labelled browser-only fixture, not real inference; genuine demo unavailable/blocked states remained intact.
- [x] 12.5 Update `HANDOFF.md` and master checkpoint with exact verification, actual isolated demo login/recreation/starting state and feature paths; disclose evaluated-fixture/browser limits. No shared reset/reseed or automatic public publication.


## 13. Referral issuance and academic-review access correction

- [x] 13.1 Record founder-approved design §13 superseding only the referral path's blanket release prerequisite; preserve legacy layout/disposition, FR/BR mapping, fresh GF-21 scope, private-note exclusion and independent issuance/resolution/clearance facts.
- [x] 13.2 Extend `RecordConsultationDecision` and `ConsultationPortalCopyEligibility` so completed F2F refer uses existing current-document after-commit portal issuance; retain Defer, retraction, worker freshness and physical-evidence boundaries. Existing lifecycle/notice regressions: 12 passed / 64 assertions in the isolated SQLite test runtime.
- [x] 13.3 Align `ProtectedViewGuard`, academic projection, scoped sheet and case discussion/discovery on effective unresolved exact-program referral access before issuance; preserve independent released relationship path, safe evidence freshness, current scope and access auditing. Existing seams cover denied/resolved/revoked privacy, exact current scores, and bounded Messages discovery; consolidated backend run35 passed /555 assertions.
- [x] 13.4 Run focused isolated regressions, scoped formatting, compiled desktop/mobile and actual Guidance referral → academic review → worker issuance → applicant download smoke; review Standards + Spec without shared data/assets publication. Consolidated35/555 plus overlapping final academic/privacy7/75, frontend6, scoped Pint and strict OpenSpec passed; bounded private build1m17s and real403→200 PDF proof recorded. Both review axes closed with no remaining findings; whole-tree/concurrent/practice-context limits remain explicit.
- [x] 13.5 Update HANDOFF/master with actual evidence, developer access, recreate commands, expected states, concurrency limits and publication status. No automatic historical issuance or unrelated commits. Private18192 logins/current issued-but-open follow-ups and no-reset recreation recorded; no live rollout by this cut.


## 14. Founder-authorized live rollout and granular commit

- [x] 14.1 Reconcile the current public manifest/source producer and concurrent staged/committed work. Commit only task13 code/tests/contracts and owned checkpoint hunks; preserve the neighboring staff commit and all unrelated WIP. Commit `09ab4582` follows staff `3c9d650d`.
- [x] 14.2 Clone the exact current published staff-login baseline, apply only task13 academic-page changes, retain its published stylesheet and unrelated modules, verify the asset closure, back up manifests and publish additively with current-manifest drift guards. Final bounded build1m25s;549assets/destination; manifest52e6b27…; no migration/reset/seed or historical release issuance.
- [x] 14.3 Gracefully reload only affected queue workers, exercise existing authorized live PH/Dean review and denied boundaries without creating clinical decisions/messages, verify served hashes/mobile-width and preservation facts, and record recovery/limitations in HANDOFF/master. Both academic sheet200/foreign404; current old-document result-set-pin gap and public mutation/mobile-visual limits explicit.

