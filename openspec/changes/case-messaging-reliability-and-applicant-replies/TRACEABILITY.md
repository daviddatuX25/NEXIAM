# Messaging traceability and acceptance map

**Status:** Authorized partial implementation; not complete end-to-end behavior. The task ledger records tasks 1.1, 1.2, 1.4 and isolated component/helper tasks 4.1–4.2 checked only. The founder's explicit answers authorize the alignment and narrow integration release, not production expansion. Proposal/design/spec contain the grouped applicant Messages/program-page delta and actual-stamp/clearance boundary; tasks 2.5, 3.4–3.5, 4.6, 5.3 and 6.5 remain unchecked. Parent reports final strict validation of both owning packages after the internal-open delta; this is artifact validation, not behavior or runtime acceptance.

## Current evidence boundary

The final backend union covered `CaseConversationTokenTest.php`, `RecordThreadSequenceMigrationTest.php`, `CaseThreadAuthorizationTest.php`, `CaseConversationQueryTest.php`, and `CaseConversationApiTest.php` using SQLite fixtures; it is not PostgreSQL race evidence and remains green. Vitest now passes 24 tests / 2 files without test errors, including four review regressions and unread-metadata coverage. The final Chromium mock-HTTP smoke at 390px requested `?before_sequence=501`, `?before_sequence=451`, bare latest, then `?before_sequence=951`; latest showed 50 rows from 951 and the next older page showed 100 rows from 901, with both 901 and 1000 visible. This restores 901–950 in the isolated history window only. Scoped Svelte checking reported 0 errors / 1 warning (`a11y_no_noninteractive_tabindex`).

Earlier client findings—stuck `readBusy`, expired-token refresh blocked on empty delta, and history loss beyond 500 rows—have corrective regression evidence for the isolated client slice. The earlier failed test/setup and source syntax-error attempts are superseded by the current passing result, not active failures. The pre-alignment baseline's 28 task IDs and 13 requirements remain historical mapping/validation counts. Actual-stamp exclusion, clearance/sheet non-cutoff, closed-readable behavior and practice root deferral are explicit founder decisions and normative scenarios; implementation/browser/PostgreSQL acceptance remains open. Tasks 2.5, 3.4–3.5, 4.6, 5.3 and 6.5 have not been behaviorally verified. No validation was run by this documentation worker. Common lock implementation, exact delivery consumers and runtime acceptance remain open.
**Founder-set eligibility/caller rules:** Source review found `RecordThreadService::canRead` lacked the legacy-enrollment exclusion applied by other paths. The founder resolved target behavior in this session: an actual legacy enrollment stamp on the exact attempt denies case read/list/send/replay/notices while stored data remains; clearance confirmation and enrollment-sheet issue are not cutoffs; closed roots remain readable while otherwise eligible. Align the old test expectation to this explicit direction. Practice preparation currently creates a subject-only empty internal root; the founder directed deferring creation until the first actual staff body and committing root/body together. No fake body or empty root is allowed for that practice preparation path.


## Legacy → disposition → authority

| Evidence | Observed behavior / limitation | Target disposition | Authority |
|---|---|---|---|
| `legacy_codebase/application/resources/js/Pages/Portal/AiCompanion.svelte:9–69,100–123` | Applicant AI chat has transcript, multiline input, loading/errors and keyboard submission; no evidence that it implements human case messages | PRESERVE useful transcript/input/error feel; REWRITE human pending/retry/privacy; REJECT AI history-clear as a human message-delete feature | GF-22 interface patterns; D-092 and FR-054 define human scope |
| Legacy `routes/web.php`, feature replication/crosswalk target search; existing Pages path discovery | No human case-thread route/page surfaced in bounded inspected evidence; absence is not an exhaustive legacy parity claim | NEW completion of founder-approved greenfield D-092, not a claimed legacy replacement; implementation task 1.2 verifies any subsequently discovered matching legacy page before changing shape | Master reconstruction stop rules; D-092 |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | Existing Case Threads tab, list/open dialog, bounded message pages, internal reply composer and full-page reload after send | PRESERVE tab/shell/context and program vocabulary; REWRITE delivery/retry/history/read behavior only | FR-054; GF-22; current governance owner |
| `system/resources/js/Pages/Applicant/AdmissionSupport.svelte`; `ApplicantQrController` | Own support message listing and access history, no reply or old-history controls | PRESERVE page shell/access history; COMPLETE approved replies and bounded history | D-092; FR-054/082 |
| `RecordThreadService`, `SendAdmissionSupportMessage`, `MarkAdmissionSupportMessageRead` | Current-case authorization, audit, receipts, timestamp read state; no live transport in inspected action | REUSE owner-final authorization/actions; REWRITE sequence/read/reliable delivery boundaries | GF-20/21; archived admission-support workflow; governance tasks 2.4–2.6 |
| `NotificationIntentDispatcher`, `NotificationRecipients`, `NotificationBusinessValidity`, `NotificationProjection` | Atomic durable intent/dedupe, post-commit enqueue, stable identities, existing validity seams | REUSE; integrate through shared owners, no replacement notice system | FR-082; GF-23; notification owners |

| `system/resources/js/Pages/Applicant/Inquiries/{Index,Show}.svelte`, `ApplicantOfficeInquiryAccess`, and existing inquiry Queries/Actions | Independent applicant office index/detail and office-specific cursor, current-attempt eligibility, synthetic-only marker; no cross-domain collection | PRESERVE office root/protocol and index/detail interaction; REWRITE only its independently authorized list/search/navigation integration if owner releases it. Never merge roots, cursors, notices, or synthetic boundary | Existing `applicant-office-inquiries-and-xiam-handoff` authority; do not claim institutional rollout |
| `system/resources/js/Pages/ProgramHead/ProgramShow.svelte`, `ProgramHeadController::applicantShow`, and `User::actorScope` | Operational program page is not an applicant-conversation collection; applicant-show redirects to shared record | ADD only authorized program-scoped summaries linking to same attempt/thread and preserving context; REWRITE neither record authorization nor governance Discussions | FR-054/082; GF-21/22; case projection owner |

## Stories, states and evidence

| Story | User value and acceptance | Requirements / tasks | Page/state and evidence target |
|---|---|---|---|
| CM-01 | As assigned PH/Guidance participant, discuss only the authorized case; applicant cannot see internal discussion | Current-case participant privacy; Isolated execution ownership; 1.1–1.3, 3.1–3.3, 6.1 | Existing staff Case Threads; denied/closed/read-only/revoked; `CaseThreadAuthorizationTest`, `ScopedApplicantProjectionTest`, HTTP JSON denial |
| CM-02 | As assigned PH, explicitly send applicant-visible first message; applicant sees and replies in own support case | Atomic staff-initiated applicant conversation; 2.3, 3.2, 4.4, 6.1 | Staff support dialog and applicant support page; empty/validation/pending/success/denied; atomic open/replay and two-browser smoke |
| CM-03 | As participant, retry uncertain send without duplicate or lost composition | Durable ordered message replay; Retry-safe shared composer; Validated plain-text HTTP writes; 2.2, 3.2, 4.1, 4.5, 6.1–6.3 | Composer sending/uncertain/field-error/conflict/expiry; PostgreSQL duplicate race, Vitest retry, actual lost-response browser |
| CM-04 | As participant, receive new replies and retrieve old history without losing reading position | Bounded protected conversation queries; Selected visible conversation polling; Preserved accessible conversation surfaces; 3.1, 4.2–4.3, 6.2–6.3, 7.3–7.4 | Latest/older/loading/stale/offline/reconnected/overflow; delta race, fake-clock UI tests, measured two-browser latency/query proof |
| CM-05 | As applicant/staff, see own unread replies and acknowledge only observed boundary | Observed monotonic read state; 2.4, 4.3, 6.2–6.3 | Foreground latest versus background/history; observed 10/new 11 race; expired/other-session token; no implicit GET/bell read |
| CM-06 | As recipient, receive a safe notice only for a currently permitted conversation | Durable private recipient notices; 5.1–5.3, 6.4 | Existing bell/list/deep link; pending/suppressed/recoverable; stable identity/dedupe/rollback/revocation/queue tests and runtime interruption |
| CM-07 | As existing user, keep historical messages through the new ordered protocol | Safe existing-data migration; 2.1–2.4, 6.2, 8.1 | Maintenance/backfill/reversal; nonempty PostgreSQL and existing-suite SQLite migration, caller census |
| CM-08 | As mobile/keyboard user and next developer, use a complete clickable conversation without altering counseling work | Preserved accessible conversation surfaces; Evidence-backed implementation handoff; 4.4–4.5, 7.1–7.4, 8.2 | 320/390/1440px, focus/reduced-motion, preserved decision/dock; synthetic seeder and final credentials/reproduction |

| CM-09 | As an applicant with independent access to one or both destinations, use a Messages home that groups Offices and Program support without merging authorization or roots; privacy/access history remains separately findable | New grouped presentation and separate authorized collections; 1.4, 3.4, 4.6, 6.5, 7.3 | `/applicant/admission-support`; group loading/empty/unavailable/denied/selected states; prove office-only actor sees no case metadata and case-only actor sees no office metadata; preserve exact office/case IDs and separate cursor/search resolvers |
| CM-10 | As an authorized program staff actor, reach the same applicant conversation from the operational program page and return to its exact case context | Program-scoped conversation summaries; 1.4, 3.5, 6.5, 7.3 | `/staff/programs/{program:code}` → same existing applicant record/thread; current exact program/cycle scope only; unrelated program/office and governance destinations expose no rows |
| CM-11 | As a staff/program/practice participant, create an internal conversation only when a real first staff body is submitted; practice preparation creates no fake or empty root | Atomic internal case-thread opening; Practice exchange does not fabricate an empty case message; tasks 2.5, 4.4, 6.1–6.2, 8.1 | Existing `program-head.threads.open` route; `SendAdmissionSupportMessage::openInternalThread`; exact replay returns one root/message/receipt; `PracticeMessageAdaptersTest` proves no root at prepare and atomic first-body creation |
| CM-12 | As a participant across domains and authentication generations, keep pending conversation content isolated; as authorized staff, identify only the exact applicant row | Opaque presentation-context keys, safe closed-readable retry and minimal staff identity DTO; 3.6, 4.5, 4.7, 6.3, 6.6 | CaseConversation and OfficeInquiryWorkspace in-memory keys; same numeric IDs, same-user new session, auth loss, closed uncertain retry, cancellable navigation warning, authorized/stamped/unaudited DTO projections |

## Complete task coverage

| Task | Story / spec responsibility |
|---|---|
| 1.1 | CM-01; founder execution authorization and coordinator release |
| 1.2 | CM-01/08; legacy/scope/layout reconciliation |
| 1.3 | CM-01/03/06/07; schema/caller/lock/notification baseline |
| 1.4 | CM-09/10/11; founder-approved applicant home/program collections, actual-stamp/clearance boundary, and atomic internal first-message/practice deferral |
| 2.1 | CM-07; safe existing-data migration |
| 2.2 | CM-03/07; durable ordered message replay |
| 2.3 | CM-02; atomic applicant support opening with authorized program-side actor |
| 2.4 | CM-05/07; observed monotonic read state |
| 2.5 | CM-11; atomic body-bearing internal opener and practice root deferral |
| 3.1 | CM-01/04/09/10; bounded case histories and independently scoped summaries |
| 3.2 | CM-01/02/03; validated plain-text HTTP writes |
| 3.3 | CM-01/08; preserved staff/applicant page projections |
| 3.4 | CM-09; independently authorized applicant collections and separate history destination |
| 3.5 | CM-10; authorized operational program summaries link to the same record/thread |
| 4.1 | CM-03; retry-safe shared composer |
| 4.2 | CM-04; selected visible conversation polling |
| 4.3 | CM-04/05; history anchoring and observed reads |
| 4.4 | CM-02/08/11; staff internal first-message and applicant support UI |
| 3.6 | CM-09/10/12; opaque session-generation/domain context keys on page props and snapshots |
| 4.6 | CM-09; grouped applicant home presentation preserves independent roots and safe states |
| 4.7 | CM-03/09/12; memory-only domain-qualified context fencing, pending retry and safe navigation |
| 5.1 | CM-06; current scoped recipients |
| 5.2 | CM-03/06; durable private notice intent and dedupe |
| 5.3 | CM-01/06; delivery/projection/deep-link actual-stamp/revocation suppression |
| 6.1 | CM-01/02/03/11; HTTP/Action scope, actual-stamp, atomic open, error and no-state-change proof |
| 6.2 | CM-03/04/05/07/11; PostgreSQL open/send order, locks, read/audit race proof |
| 6.3 | CM-03/04/05/12; retry, context partition, stale response and keyboard/state proof |
| 6.4 | CM-06; recipient/privacy/recovery proof |
| 6.5 | CM-09/10; cross-domain isolation, same-root linking, exact program context and actual-stamp rules |
| 6.6 | CM-09/10; minimal staff-only identity DTO after exact authorization/audit |
| 3.7 | CM-09/10/12; case staff identity DTO is exact display name/reference only |
| 3.8 | CM-09/12; Office staff identity DTO under independent exact inquiry gate |
| 7.1 | CM-08/11; repeatable isolated synthetic demo |
| 7.2 | CM-01–12; affected test/format/build integration evidence |
| 7.3 | CM-01–06/08/09/10/11/12; actual authenticated surfaces |
| 7.4 | CM-04/06; bounded runtime delivery/recovery evidence |
| 8.1 | CM-03/07/11; complete caller/storage/UI cutover and obsolete opener retirement |
| 8.2 | CM-01–12; evidence-backed handoff |

## Consumer-visible test matrix

1. Same applicant versus other identity, internal/support, assigned/unrelated PH, deactivated/reassigned program/cycle, revoked current capability and stale preloaded actor.
2. Closed-but-readable original send receipt versus denied new key; revoked original receipt denied; preference-only and actually stamped outreach denied; clearance/sheet issue alone do not trigger cutoff; forged route/payload/token boundaries.
3. Concurrent duplicate applicant/internal opens or sends persist one root/message/receipt/sequence; independent sends retain order; delayed commit cannot disappear from after cursor; audit rollback leaves no partial state.
4. Blank/4001-character/over-byte body, escaped HTML, unsupported participant/attachment fields, auth expiry, throttle, changed-payload conflict.
5. Lost response Retry uses original body/key, double submit disabled, draft edited during send not cleared, different principal/thread late response discarded; closed-readable retries replay only the captured operation.
6. >100 new messages drains bounded batches; >50 older messages and >20 summaries remain reachable; no full consultation model reload, hidden polling or overlap.
7. Observe 10 while 11 arrives leaves 11 unread; stale mark cannot regress; expired/other-session token denied; older view/background/bell doesn't mark unseen latest read.
8. Recipient identity stable across account association; sender omitted; no internal applicant notice; raw text/subject absent; actual stamp/revocation and wrong-message membership suppress case notices; rollback/replay/queue outage truthful.
9. Existing nonempty migration with tied timestamps preserves IDs/body/audit/receipt, correct counter/uniqueness, unread reset; all old readers/writers removed.
10. Cross-domain same numeric ID, wrong identity/attempt/program/cycle, foreign cursors, stale selected context, office-only/case-only principal and capability revocation produce no metadata or late-response leak.
11. An actual legacy stamp on an exact attempt denies case read/list/send/replay/notices but preserves stored history; clearance/sheet issue alone do not; closed remains readable while otherwise eligible.
12. Internal staff open uses subject + actual first body + UUID on `program-head.threads.open`; exact retry returns one receipt, changed payload conflicts, actual stamp denies, and no nested Send command or duplicate receipt namespace occurs.
13. `PreparePracticeExchange` creates no empty RecordThread; first real staff body creates root/message atomically. All supported opener fixtures include sequence-1 message/audit/receipt/notice; only explicit historical-empty-root tests may directly construct an old root.
14. Two authenticated sessions at 320/390/1440px; keyboard/reduced motion; prepend anchor/new-message indicator; original decision/modal/dock/tab behavior unchanged.
15. Principal/session-generation and attempt keys are nonempty, opaque, purpose-bound and domain-qualified; same-user reauthentication and same-ID case/office roots cannot reuse memory state; no raw session or protected text is browser-persisted.
16. A captured uncertain message retries exactly while current read is allowed, even closed; new compose requires send permission; 401/419/403/404 clear protected state; ordinary navigation warns but logout/expiry/revocation are never blocked.
17. Authorized staff summary/detail receives only exact applicant display name/reference after fresh authorization and audit; applicant/foreign/stamped/unaudited rows disclose none; no DOB/contact/score/identity search is introduced.

Permanent tests assert these boundaries/transitions, not source-text wiring, copied props or incidental wording. Browser evidence is required separately from tests. Any runtime startup/media/shared-layout failure remains with its owner; do not bypass it or narrow acceptance silently.
