## Context

Founder requested an end-to-end review and plan on 2026-10-19, after locating the existing My Program Follow-up tab. Desired outcome: notice the referral, find pending academic work, open this applicant's permitted advising context, and communicate without confusing staff-only and applicant-visible conversations or duplicate windows.

### Observed evidence

| Finding | Evidence | Consequence |
|---|---|---|
| Referral saved, attention missing | Public Compose: follow-up 1 targets BSIT/applicant 21, status open; actual `ProgramHeadCandidateListsQuery::for` returns it; zero referral/follow-up notification event rows. Both `RecordConsultationDecision` and `OpenProgramFollowUp` persist without a dispatcher. | Missing emitter, not evidence that the referral was lost. |
| No academic navigation badge | `OperationalQueueBadgeProvider` contains no program badge keys. `ProgramShow.svelte` already shows filtered Follow-up count but no attention dot. | Hidden pending work; do not confuse this with message unread counts. |
| Applicant handoff names a missing route | Public registry: `consultation.applicants.show` false; `admission-support.show` true. `ProgramHeadController::applicantShow` uses the former. | Fix canonical entry, not an alias. Authenticated public HTTP failure not reproduced by the agent. |
| Protected-view release mismatch | Public attempt 21: ready current document 5/current print receipt 5, no `result_releases`; actual `ProtectedViewGuard::tierFor` returns A. `isResultReleased` checks a current ResultRelease only. | Reconcile issuance semantics, never equate printing with handover or remove the release gate. |
| Academic review is narrower than approved content | `ProgramHeadApplicantQueries::protectedRecord`, `ApplicantAdmissionSupport.svelte:recordSection`: converted-score table, own-program summary and published program notes; no case-specific outcome/shared counselor context or sheet presentation. | Reuse shared read-only result presentation after authorization, not full Guidance props. |
| Entry state loses intent | Page initializes profile and normalizes PH to record, ignoring `tab`; `phProgramFor` picks first related scoped program instead of requested program. | Wrong tab and potential wrong program for a Dean/multi-program actor. |
| Conversation storage is already shared | `CaseConversationQuery`, `RecordThreadService`, `CaseConversation.svelte`, `record_threads`, `record_thread_messages`, `record_thread_reads`; both Messages and case detail consume them. | Two entry surfaces do not establish duplicate storage. Preserve the shared write/read authority. |
| No discussion for the reported case | Public attempt 21 has zero `record_threads`. | A referral is not automatically a conversation; do not fabricate message history. |

Browser evidence: unauthenticated public applicant entry returned Forbidden; no authenticated public-page claim. Existing local synthetic Guidance session allowed staff Dashboard/ Messages navigation inspection; record its final observed result in HANDOFF. Public and local databases are different and must not be described as one acceptance run. Review does not send messages, mark results issued, resolve referrals, reset data or change credentials.

Authority: D-080 protected program record, D-092 case messaging, FR-037/054/082/085, GF-20/21/22/23. Program advice notes are governed separately by `dean-program-head-tabfm-governance`. Existing delivery and messaging designs retain authority outside this change's named integration seams.

## Goals / Non-Goals

**Goals:** one connected academic-review workflow; exact applicant/program/year identity; visible pending work; bounded reviewer notices; readable permitted result/context; consistent same-root conversation presentation and attention across case and Messages.

**Non-Goals:** a new queue, portal, generalized chat service, duplicate inbox/store, merged audience, automatic disclosure of counselor text, cross-program recommendations, raw sheets/norm tables, new grants, email/SMS, message attachments, automatic result issuance or release backfill, changed quotas/admission decisions, unrelated office inquiries or scoring changes. No live send/reseed/reset during planning.

## Decisions

### 1. One bounded integration owner and a prerequisite contract gate

This change owns the connected fixes across existing domains, not their unrelated backlogs. Before implementation complete Legacy → disposition → FR/BR → story → page/state → Actions/Queries → acceptance mapping for the exact seams, including legacy Program Head candidate/detail and messaging pages/controllers. Preserve legacy list-to-detail shape; where no legacy analogue exists explicitly record new behavior rather than inventing a source.

D-080 currently requires released results. Determine which current immutable physical/digital issuance evidence satisfies that approved requirement. Reuse the established domain issuance rule if one exists and prove it; if policy cannot distinguish printed-ready from actually issued, record the precise decision needed and block protected access/thread widening. No fake ResultRelease rows, blanket `isResultReleased` replacement or access change merely to make a UI work. Similarly record an explicit safe mechanism for case-specific shared counselor context before adding it; existing unclassified free text is not presumptively shared.

### 2. Existing Follow-up queue and academic-review attention

Keep My Program and the existing **Follow-up** tab/list; clarify its academic-review purpose without renaming the canonical Targeted Follow-up Case domain or creating a new queue. Use **Pending academic reviews** for accessible unresolved-count descriptions. Include applicant reference/name, referral reason, target program, opened time/age, current review state and permitted Open applicant/Resolve actions. Preserve search/sort/filter conventions.

Count unresolved review cases using one effective targeted-outcome projection, including open and appearance-requested work while excluding effective digital/paper resolutions. Match institution, active year, practice workspace and freshly authorized program scope. Each PH program link counts that program; Dean My Programs aggregates only owned active programs with an explicit counting unit (program-specific review cases, not duplicated applicant totals). Page/search filters must not silently change global sidebar attention.

The tab gets a small accessible attention dot when unresolved work exists, alongside its visible count. A message read or opening a page does not resolve a review. Dot/count disappear only when their underlying work is resolved or no longer eligible. Use a static indication, text/screen-reader meaning and reduced-motion compatibility; no perpetual alarming animation.

Alternative rejected: a separate global referrals page, duplicating an existing operational queue.

### 3. Workflow-owned, privacy-safe referral notification

Both referral writers use one existing-domain side-effect seam: persist intent within the successful transaction, enqueue after commit, dedupe exact referral generation, and freshly validate recipient/relationship before delivery or retry. Replaying the same command emits no duplicate; genuine new/reopened review generations are distinct. Successful no-op redisplay/refresh emits none.

Proposed recipient rule for approval: current assigned target-program Head and current owning Dean when they independently have review authority for that program, deduplicated by user. No global academic/office broadcast; revoked/deactivated/foreign actors excluded. This recipient policy is a planning decision, not a new grant. The implementation gate must reconcile it with the historical matrix's named-PH wording. In-app only; applicant/email notification is excluded from this cut.

Payload contains generic academic-review-needed copy and a server-authored exact case/program route. No applicant name/contact, scores, referral text or counselor message bodies in notification previews. Old intents must not expose content or target links after recipient scope is lost. A read bell notice does not clear pending work or message unread state. Existing already-open referrals remain visible via the badge/queue; do not silently mass-backfill historical notices.

### 4. Scoped applicant review, not the TA workspace

Use the existing canonical admission-support page and shared read-only result presentation, with a server-authored academic view model for the exact applicant/program/year. Fix every stale route-name caller in this bounded path; do not add legacy aliases. Resolve the route program explicitly and validate actor scope plus attempt relationship; never substitute another permitted program. URL tab/thread parameters select presentation only after authorization.

The academic review contains, only after protected gate success: released converted results and permitted sheet, referral reason/state, attributable advising outcome, own-program rationale/benchmark context when approved and actually available, and explicit program-relevant shared counselor context. Keep unknown/unavailable analysis honest. Guidance-only decision/evidence/scoring controls stay absent. Nonreleased/summary states show a precise safe blocked reason, not an empty screen or leaked chart.

D-080 allows program-relevant counselor context, not unrelated counseling records. Distinguish (a) private applicant counseling notes, (b) explicitly shared case context, and (c) published program/year advising notes. Do not reuse one unclassified free-text column as all three. An existing shared-case mechanism is preferred; if absent, seek the bounded classification/publication decision before implementing disclosure.

### 5. Two audiences; one conversation experience

Keep two immutable audiences: **Staff discussion** (authorized Guidance ↔ assigned academic staff; applicant never sees it) and **Applicant conversation** (authorized academic staff ↔ this applicant). Guidance does not gain applicant outreach from this UI. Office inquiries remain independently scoped and are not merged into these case roots.

Reuse `CaseConversation.svelte`, current snapshot/send/read endpoints and exact root IDs on both the case page and Messages. One selector and one active transcript/composer per page. Show audience and applicant/program context persistently, especially above the composer. Selecting another audience selects another root, never retypes/copies the previous root/message. Creation is an explicit action with audience-specific wording, subject and actual first body; merely referring or opening the page creates no empty thread. Do not assume one root per audience where current subject threads legitimately allow more than one.

Messages remains the cross-case work hub; the applicant page is the contextual entry for that case. Both open the same root in-place in the current browser tab by default. Provide **Open in Messages** and **View academic review** links preserving exact attempt/program/year/thread and safe return context, not another always-open modal/window. A case page opened for general review should land on review; explicit conversation links select the requested discussion. Preserve browser Back, reload and mobile list/detail behavior. No second chat client/store, no automatic new browser window and no concurrent duplicate conversation widget within one page.

Read state remains the shared monotonic observed-message watermark for the exact actor/root. Reading via one surface reconciles its unread count in the other and Messages navigation; it does not mark a notification read or complete a review. The existing shared pulse/polling owns attention refresh; do not introduce another global loop. Preserve uncertain-send UUID/body replay, close/read-only behavior, access-loss clearing and draft navigation protection.

Additional source-backed convergence repairs:

- `ApplicantAdmissionSupport.svelte::submitNewThread` uses Inertia `router.post` for applicant-visible opening, but `CaseConversationController::openSupport` returns JSON. Consume the existing JSON receipt correctly, keep the captured opening UUID/body across uncertainty, and select the committed exact root; do not resubmit under a fresh key.
- Messages' `case_record_url` currently carries only the attempt; carry authorized exact root/program/year and validated return context. `clearSelectedThread` must not discard the academic program/year.
- `ProgramShow` receives a cursor envelope but renders only its first data page and no continuation. Consume bounded continuation or explicitly present a preview with a complete exact-scope Messages link; no false total from preview length.
- `ProgramShow` has unread conversation rows but no subscription to the existing messaging pulse. Refresh the bounded projection through that owner or replace redundant live-preview state with a scoped Messages entry.
- Founder scope amendment: office-inquiry HTML navigation and AI behavior remain unchanged. Shared Messages work applies only to academic case roots; the attempted office-only cleanup is withdrawn. The subsequent explicit request to put the qualified feature on the system authorizes controlled live integration, not an older-tree overwrite.

Alternative rejected: collapsing internal and applicant conversations into one feed. Their storage is already shared across entry surfaces; audience separation is intentional and protects private discussion.

The boundary review also found `OpenApplicantSupportConversation` falls back to an unimported identity recipient helper when its authorized recipient service returns empty; remove the bypass rather than making it callable. `CaseMessageRecipients` must honor existing eligible co-participant semantics independent of sender, excluding sender. `NotificationProjection` currently emits `program_id` while the case destination consumes `program_code`; converge exact typed link context. `CaseConversationQuery` exposes continuation after a >500-candidate denied-only scan, and `MessagingBadgeProvider` loads candidates then authorizes each root without a bound. Repair these existing privacy/query contracts with boundary-specific proof; no measured production timeout is claimed.

### 6. States, trace and proof

Every affected page/command must cover loading, empty, unavailable/error with retry, denied/opaque not-found, summary/release-blocked, closed/read-only, stale/conflict and success. Preserve draft on ordinary validation/network error, but clear protected data and pending work on account/context change or 401/419/403/404. Never replay a mutation under a replacement session.

Acceptance uses isolated synthetic staff/applicant data and actual compiled desktop/mobile browser paths. Minimum chain: refer once → correct reviewers notice/count → open exact applicant → permitted protected review → explicit staff discussion → same root in Messages → authorized reply/read reconciliation → applicant conversation → own applicant reply → no private staff content → resolve review → queue badge clears while unrelated unread messages remain. Include wrong-program/Dean/revoked/pre-release/closed/rollback/replay branches and digital/paper effective-resolution parity. No shared production mutation to construct proof.

## Risks / Trade-offs

- Printed-ready versus actual release ambiguity → block access change until evidence/policy is mapped; do not weaken privacy.
- Program-relevant context mixed with private notes → require explicit shared classification rather than automatically exposing all notes.
- Duplicate surfaces without duplicate persistence → reuse existing component and identity, improve navigation; do not rewrite the messaging backend.
- Dean recipient/count scope → current explicit ownership and GF-21 checks; no role or department-membership shortcut.
- Concurrent notification/session/release work → one integration owner, reread shared files before implementation and coordinate named interfaces.
- Review is not full live acceptance → public auth unavailable; local synthetic and public read-only observations are separate evidence. No claim of live send/reply proof in this planning cut.

## Rollout and recovery

No broad seeder/reset or historical credential change. Prefer existing schema. If shared-context or event-generation schema is required after the prerequisite gate, use an additive migration with explicit historical disposition; never relabel private text or fabricate release history. Preserve existing roots/messages/audits/read markers. Deploy a bounded slice only with working direct links, scope checks and expected developer fixtures. On failure, disable new emitter/entry presentation without deleting stored conversations or reverting actual decisions.

Subsequent rollout authorization: the founder reported the live thread opener's missing global `route` and requested deployment of the qualified minimal cut. Stage against the latest main source; preserve newer Release Day/portal-copy behavior. Review per-file differences and reject unexpected concurrent changes before publishing. Install complete controller/view dependencies before route and DTO-link activation. Build the latest integrated frontend and publish new assets additively before switching manifests; retain previous assets. Restart queue workers gracefully. Use isolated synthetic actors for successful mutations; public route/asset/authenticated read checks must not reset credentials or manufacture protected-data evidence. Record separately whether actual authenticated public creation was available.

## Open Questions and implementation gates

1. **Release evidence:** which currently approved issuance receipt satisfies D-080 for physical and digital paths? Readiness/printing alone cannot answer this; resolve with the release owner before protected-view or thread-eligibility changes.
2. **Shared case context:** which existing explicit audience/classification mechanism safely exposes only program-relevant counselor context? If absent, a bounded founder decision is required; do not expose historical unclassified prose.
3. **Dean notice policy:** approve additional current owning-Dean recipients versus assigned-PH-only/substitution. Review access is not itself a notification-recipient decision. Historical GF-20 applicant notices remain independent, not cancelled by this staff-focused cut.

These gates are not placeholders for fake implementation. Planning can validate structurally while implementation remains blocked at the affected gate. Canonical route/receipt/context repairs can be scoped independently without weakening any gate.

## 12. Shared advising presentation inside Academic review — 2026-10-20

### Intent and disposition

Founder confirms the existing advising page, layout, Academic review / Discussion tabs, navigation and workflow controls must remain. Enrich Academic review rather than creating a new page, role portal or duplicate advising implementation. Reuse Guidance's existing assessment and TABFM visual language; stack charts and explanations vertically on mobile.

Legacy disposition remains unchanged: preserve the useful Guidance consultation presentation; academic PH/Dean review is greenfield NEW under FR-037/048/085, D-080 and GF-21/22. The earlier minimal academic text summary is not the target shared presentation. Founder approved this task-12 implementation contract and precise background allowlist at the 2026-10-20 checkpoint; implementation and verification are tracked separately in tasks §12.

### Module interface and ownership

Keep fresh actor/program/year validation and protected access in the existing academic entry. `ProgramHeadApplicantQueries::protectedRecord` remains the public academic query interface; do not introduce another authorization decision or a controller-specific analysis assembler. Deepen its internal projection to return an explicit, allowlisted academic analysis model instead of only a flat recommendation list. Reuse `ConsultationAdmissionSupportQuery` and existing analysis sources; page reads must not initiate inference, alter benchmark versions or create an analysis snapshot.

The academic model carries availability, a safe reason, model/source version, generated timestamp, freshness/applicability and only the selected program's permitted recommendation evidence. Include compatibility and band, cutoff result, explanations and benchmark radar only when the existing source actually supplies them. Preserve neural-provenance and recorded-versus-current applicability checks; a historical or fallback result must not be relabeled current validated advice.

Nested recommendation drivers, radar labels, vocational program targets and recorded-result payloads require explicit allowlists, not a top-level program filter followed by copying arbitrary nested objects. Do not serialize cross-program rankings, competitors, source requests, private evidence or provider diagnostics. Missing source facts remain unavailable, never invented.

For the background section, the founder-approved bounded disclosure is applicant type, academic strand, normalized GWA and reviewed vocational summary (Holland scores/themes and reviewed state), with any program alignment/targets restricted to the selected program. Exclude raw questionnaire responses, instrument answer sheets, private counselor prose and other program preferences/targets. This precise field allowlist does not permit forwarding `applicant_evidence` or the entire vocational object.

### Shared presentation and workflow separation

Use `TabFmResultView.svelte` and the existing radar presentation as incumbent implementation authority. Extract reusable read-only display modules only where current Guidance action coupling prevents safe reuse. `TabFmConsultationCard.svelte` remains the Guidance workflow adapter: it owns evidence editing, add-to-advised-pool callbacks and current Guidance-specific controls. The academic adapter supplies no such callbacks and no unrestricted `available_programs`.

Shared display inputs contain already-authorized data; display modules do not fetch full applicant records, interpret role strings as authorization, or mutate admission state. Avoid a generic panel registry, role-flag matrix or a second copy of the TABFM renderer. Preserve Guidance's existing behavior and presentation while replacing duplicated display internals with the shared implementation.

In `ApplicantAdmissionSupport.svelte::recordSection`, retain this sequence: released assessment profile and existing result-sheet link; TABFM for the explicit program; relevant approved applicant background; shared referral/advising context and published program advice; existing applicable follow-up controls in their current workflow location. Keep the page shell, tabs, Discussion identity, navigation and controls unchanged. No extra tab, separate page, automatic message or model execution.

The TABFM heading and availability state remain visible for an authorized protected review even when no recommendation exists. Differentiate not evaluated, unavailable/failed, missing program result and historical/noncurrent evidence using existing authoritative status and safe mapped explanations. Do not expose raw exceptions. Before protected access succeeds, keep the existing safe blocked state without scores or protected background.

### Acceptance

- Given a released applicant with a qualifying relationship and current authorized PH or owning Dean, opening Academic review shows this program's assessment, TABFM evidence and approved background using the shared display; another program's analysis is absent from both HTTP payload and UI.
- Given unavailable analysis or an empty program recommendation, opening the review retains a labelled TABFM section with a truthful explanation; zero recommendations do not silently remove the section.
- Given recorded/noncurrent or invalid-provenance evidence, the page distinguishes history/unavailability and does not present it as current validated advice.
- Given a print-only applicant or foreign/stale program/year, opening the page retains existing blocked/opaque behavior and does not serialize protected fields.
- Given Guidance opens the same applicant, its existing analysis, evidence editing and advising actions remain functional; the academic display contains none of those mutation controls.
- Given desktop or 390px mobile, existing page/navigation/Discussion remain intact, chart and explanation are readable and mobile stacks vertically without horizontal document overflow.

### Code map and verification

Implementation touches the existing academic query, its existing controller prop adapter only if necessary, `ApplicantAdmissionSupport.svelte`, `TabFmConsultationCard.svelte`, `TabFmResultView.svelte` and narrowly extracted display modules under `system/resources/js/Components/admission-support/`. Reuse existing assessment/radar modules rather than inventing charts.

Extend `tests/Feature/Admission/ScopedApplicantProjectionTest.php` and the existing `tests/frontend/tabfm-result-view.test.ts` seams for consumer-visible status, own-program nested filtering, protected-background privacy and preserved Guidance behavior. Run focused checks once implementation is integrated, then compile and exercise real PH, Dean and Guidance paths on the existing isolated Compose runtime, including desktop/390px and unavailable/blocked cases. Record any missing real evaluated fixture or browser limitation rather than claiming unobserved success. No shared reset, seed, credential change, release fabrication, dependency change or automatic public publication.

## Suggested Review Order

**Protected data and shared evidence**

- Start at the existing authorization/audit entry before inspecting the scoped projection.
  [`ProgramHeadApplicantQueries.php:86`](../../../system/app/ProgramHead/Queries/ProgramHeadApplicantQueries.php#L86)
- Check the single persisted-evidence applicability implementation used by Guidance and academic reads.
  [`RecordedEvaluationApplicability.php:22`](../../../system/app/Consultation/Support/RecordedEvaluationApplicability.php#L22)

**Existing page and reusable presentation**

- Follow the existing Academic review tab into the shared display and approved background.
  [`ApplicantAdmissionSupport.svelte:1081`](../../../system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte#L1081)
- Compare scoped read-only presentation with preserved Guidance behavior and mobile metadata stacking.
  [`TabFmResultView.svelte:166`](../../../system/resources/js/Components/admission-support/TabFmResultView.svelte#L166)

**Behavioral proof**

- Inspect current, absent and historical analysis plus nested privacy and unreviewed-data assertions.
  [`ScopedApplicantProjectionTest.php:100`](../../../system/tests/Feature/Admission/ScopedApplicantProjectionTest.php#L100)
- Review shared-renderer behavior alongside the existing Guidance action cases.
  [`tabfm-result-view.test.ts:80`](../../../system/tests/frontend/tabfm-result-view.test.ts#L80)


## 13. Referral review independent of applicant issuance — founder-approved correction

### Authority and disposition

Founder confirmed the normal F2F encounter records the outcome and initiates applicant result delivery; a referral means academic review is outstanding, not that scored results are unavailable. The implementation request approves this bounded amendment to D-080's earlier blanket release gate and §12's preserved prerequisite. Earlier release-only statements in this change describe the previous cut and are superseded for the effective unresolved referral path only. Existing legacy list/detail and shared advising layout remain unchanged; protected academic review is the existing greenfield NEW disposition under FR-037/048/085, D-080 and GF-21/22. No new role, capability, page, schema or inference path.

### Behavior and boundaries

- Completed F2F `refer` joins approve/modify/override in the existing exact decision/encounter/document-bound after-commit portal issuance path. The worker rechecks current decision, document, actor authority, retraction and encounter eligibility; generation uses frozen data. Defer remains unchanged. Failure cannot roll back the clinical decision; queued work is not a release, print confirmation or physical handover.
- Freshly authorized target-program PH/owning Dean may review an accepted applicant's permitted current academic evidence when an effective unresolved targeted follow-up exists (open or appearance-requested and not effectively resolved by approved paper evidence). This path does not require applicant-facing issuance. The previous released-result plus qualifying relationship path remains independently valid.
- Use the existing guard/effective-outcome authority across review projection, scoped academic sheet and discussion eligibility. Do not globally weaken `AttemptProgramFacts::isResultReleased`, applicant download access, Registrar visibility, selection or clearance gates. Historical/superseded/effectively resolved referrals alone do not grant preissuance access.
- Academic review exposes available scored evidence, selected-program persisted analysis and the existing approved background/shared-context allowlists. No private counselor prose, raw answers, other-program analysis, new inference or Guidance editing controls. Missing evidence remains explicitly unavailable.
- Show truthful issuance state without blocking a valid referred review; opening a review creates only the established access audit/notice, never a result release, review resolution or clearance. Do not infer release from print evidence.
- No bulk historical release/backfill, shared reset/seed, credential change or live asset publication. Preserve concurrent work via surgical edits and isolated runtime proof.

### Acceptance and code map

1. Given an accepted, individually scored applicant with no issued result, when Guidance records a valid F2F referral, the exact referral/decision commits and eligible current-document portal preparation/issuance is queued after commit; Defer still does not autoissue.
2. Given that open referral and current exact-program authority, when PH/owning Dean opens review before the queue finishes, permitted scores/context and available saved analysis are visible; missing analysis is honest. Scoped sheet/discussion use the same access decision without exposing applicant-only issuance.
3. Given a foreign program, revoked authority, unrelated print-only case or referral resolved digitally/by effective paper evidence, when preissuance access is attempted, it is denied without protected payload; the independent valid released-result path is preserved.
4. Given delayed generation, duplicate execution, changed decision/document or retracted release, workers preserve exact-current eligibility and idempotency. Successful delivery makes the current result available to the applicant without resolving the follow-up or manufacturing physical evidence.
5. Given the compiled existing page, actual isolated Guidance → PH/Dean review → worker issuance → applicant download proves the connected path; desktop/mobile retain existing layout.

Primary files: `RecordConsultationDecision`, `ConsultationPortalCopyEligibility`, `ApplicantResultAccess` (actual decision-bound portal access, not the legacy F2F fallback), `ProtectedViewGuard`, `ProgramHeadApplicantQueries`, scoped academic result controller/view, `RecordThreadService`, `CaseConversationStartQuery` and contextual action labels. Existing regression seams: `ConsultationPortalCopyLifecycleTest`, `F2fPortalCopyNoticeTest`, `ScopedApplicantProjectionTest`, `AcademicReferralWorkflowTest`, `CaseConversationStartQueryTest`, current case-conversation authorization tests and `case-discussion-navigation.test.ts`. Parent owns serialized checks, isolation, review and handoff.

