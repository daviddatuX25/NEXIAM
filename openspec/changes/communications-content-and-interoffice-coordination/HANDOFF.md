# Communications & Support — implementation handoff

Status: implementation and controlled public asset/PHP activation completed on 2026-10-24. The incumbent-compatible r10 manifest is active. The app and dedicated public worker were targeted-restarted after the additive asset switch. The two approved additive migrations and six scoped office-role grants remain active. No public message, conversation, policy, or demo account was created. Authenticated role acceptance and researcher instrument-version disposition remain open; do not claim those gates complete.

## Approved behavior

- FAQs: `/communications/faqs`; only FAQ sources. Existing successor-draft/extraction/independent review/publication remains authoritative. Edit exposes question and answer only.
- Policies & Procedures: `/communications/policies/public` and `/communications/policies/internal`; independently authorized tabs. Internal procedures retain real create/view/extract/review/publish/revoke operations, not a fabricated editor.
- Public policy Publish after saving: explicit, default Off, source-scoped manage + publish, one atomic exact-revision command with stable root/child identities. Unknown responses lock the original command; draft recovery is unavailable until it is settled. Editing fences remain tied to the opened revision. No intake-privacy designation change.
- Messages: `/communications/messages`; separate `offices`, `coordination`, `case_threads`, `governance` collections. Existing case and governance identities/protocols are reused, not copied. Applicant-visible program-support threads retain their explicit audience label within the existing staff case lane.
- Registrar–Guidance office topics: explicit six-action capability, fresh office/institution/cycle/practice/session scope, attributable encrypted messages, monotonic observed read proof, versioned resolve/explicit reopen, retained historical read-only records. Generic in-app notifications recheck the opposite-office recipients; no external delivery or AI ingestion.
- Applicant inquiry handling: optional versioned claim/release/reclaim; closed inquiries stay closed and follow-up is a new linked inquiry. Other-office assistance uses a separately reviewed manually written summary, never an automatic transcript forward. A linked inquiry remains readable only to its independently authorized origin-office reader.
- Governance Open context uses the existing Decision Support discussion tab, carrying exact program/cycle/topic/thread and any bound revision/change. The original quota panel remains an entry point to the same thread. A discussion-only Registrar grant does not grant benchmark/configuration access. Non-offered retained programs honestly have no unavailable-original-workspace link.

## Observed verification before interruption

- New office coordination/domain/HTTP/attention/governance batch: 17 tests /179 assertions passed.
- ApplicantOfficeInquiryTest + KnowledgeFaqEditingTest: 17 tests /397 assertions passed on SQLite before the PostgreSQL-specific relation defect was found.
- SaveAndPublishPublicPolicyTest and KnowledgeContentWorkspaceTest passed in focused earlier runs.
- Four frontend suites subsequently passed 13 tests, including unknown-command identity retention, original-context hydration, same-ID refresh preservation, principal/unmount fencing and mobile same-topic focus/draft retention.
- Follow-up governance source tests: eight passed in one run; the remaining test had a callback parameter type error, then its focused rerun passed20 assertions. The original-source→Messages→exact-context test passed32 assertions. Query-scaling regression passed: unrelated programs/cycles do not amplify the shared governance unread path.
- Independent Standards and Spec source rechecks reported no remaining blocker in the reviewed source scope. These are source reviews, not runtime or deployment acceptance.
- Actual private Registrar/Guidance browser sessions created, replied, resolved and explicitly reopened one PostgreSQL conversation. Both browsers used the same UUID. Read watermarks were2 for both offices; persisted in-app deliveries were `delivered`, generic/body-free, Registrar→Guidance and Guidance→Registrar.
- Mobile same-topic return was reproduced broken, fixed and observed with retained draft and heading focus at390px. Screenshot artifacts are under `/dev/shm`, not release evidence of public activation.
- Actual FAQ page contained FAQ rows only; ordinary owner edit had exactly two editable controls (question/answer). Its real PostgreSQL PUT exposed `MAX(uuid)` from `KnowledgeSourceVersion::latestReconciliation()->latestOfMany()`. Ordered HasOne fixed it without bypassing held-version authorization. A fresh real Registrar clerk edit then saved v2; independent Registrar admin approved and published v2 while v1 remained active until that publication.
- The private source cut's isolated Vite production build passed in1m15s, including the minimal FAQ panels, Manila audit formatter, internal/public source-status wording and complete candidate modules. The whole candidate has not been published.

## Database-test targeting incident — 2026-10-24

Do not restore/reset/reseed shared `nexiam`. It was already documented as protected incident state in `docs/project-context.md:16`; that instruction remains binding.

The first PostgreSQL test attempts used only XML environment overrides and `NEXIAM_TEST_PIN_SQLITE=0`. A bootstrap-only read-only probe proved that inherited PHP `$_SERVER` values won over the XML: effective environment `local`, host `postgres`, database `nexiam`, while process/`$_ENV` said `nexiam_communications_test`. `RefreshDatabase` therefore ran against the protected shared target. Its subsequent observed state was301 migrations,0 users,0 admission attempts. Pre-attempt row counts were not captured; no claim is made about the incremental data loss. No restoration/reseed/recovery was attempted.

The public app resolves a DIFFERENT database, `nexiam_public_ispsc_20261016`. This identifies the test connection boundary; it is not blanket acceptance of the live UI/source rollout.

`system/tests/TestCase.php` now rejects protected `nexiam` and `nexiam_public_*` PostgreSQL targets before test traits can refresh them. Safe PostgreSQL runs must explicitly set ALL relevant Docker process variables (not XML alone). A second bootstrap-only probe confirmed effective `testing`, host `communications-proof-postgres`, database `nexiam_communications_test`, with process/`$_SERVER`/`$_ENV` agreeing. Never rerun the old incomplete command.

`system/tests/TestCase.php` rejects protected PostgreSQL tests by inspecting the effective resolved Connection before refresh. The initial guard commit is `f107c4af`; follow-up `fd33542f` hardens `DB_URL` precedence. Safe PostgreSQL runs explicitly set all Docker process vars. A bootstrap-only probe confirmed effective `testing`, host `communications-proof-postgres`, database `nexiam_communications_test`; a negative URL smoke refused `nexiam_public_guard_probe` before SQL/traits. Never rerun the old incomplete command.

## Isolated developer runtime

Compose files: `system/compose.yaml` + `system/compose.communications-proof.yaml`. Start ONLY `communications-proof-postgres` and `communications-proof-app` with the `communications-proof` profile. App binds loopback port18367; PostgreSQL has its own service/role/database, not shared `postgres/nexiam`. PostgreSQL is tmpfs-backed: stopping it loses the private scenario; recreate schema/data with `migrate` then the guarded seeder. Do not use `--remove-orphans`.

Seeder: `CommunicationsSupportDemoSeeder`, restricted to console/local-testing, PostgreSQL host `communications-proof-postgres`, database `nexiam_communications_proof`. Never run it against public/shared data.

Fresh seed:

```sh
docker compose -f system/compose.yaml -f system/compose.communications-proof.yaml --profile communications-proof up -d communications-proof-postgres communications-proof-app
docker compose -f system/compose.yaml -f system/compose.communications-proof.yaml exec -T communications-proof-app php artisan migrate --force --no-interaction
docker compose -f system/compose.yaml -f system/compose.communications-proof.yaml exec -T communications-proof-app php artisan db:seed --class=CommunicationsSupportDemoSeeder --force --no-interaction
```

Private build directory: `/dev/shm/nexiam-communications-proof/build` by default; never publish its whole dirty-workspace build. `COMMS_PROOF_BUILD_DIR` can choose another owned private directory. A complete fresh build must precede final browser proof.

### Synthetic logins and starting state

| Actor | Credential | Purpose |
|---|---|---|
| `registrar.office-inquiry-demo@nexiam.test` | `InquiryDemo!2026` | Ordinary Registrar inquiry/office-coordination participant |
| `guidance.office-inquiry-demo@nexiam.test` | `InquiryDemo!2026` | Independent Guidance inquiry/office-coordination participant |
| `registrar.clerk@nexiam.test` | `password` | FAQ/internal draft author; public-policy draft-only role |
| `registrar.admin@nexiam.test` | `password` | Independent Registrar review/publish and public-policy composite |
| `guidance.counselor@nexiam.test` | `password` | Existing academic case/governance participant |
| `bsit.head@nexiam.test` | `password` | Assigned academic participant, no office-coordination membership |
| Synthetic Communications Case applicant | access key `C7MK-7K9A`, birthdate `2004-05-15` | Applicant-visible program-support lane; must not read private staff case |

Access-key format is the existing8-character normalized D-085 format, not an invented16-character credential. Staff use `/login`; applicant uses `/applicant/login`.

Fresh scenario includes own/other-office FAQs, internal procedures, public policies, existing open/closed applicant inquiries, one open bidirectional and one resolved office topic, a BSIT governance thread, and separate private staff/applicant-visible case conversations. The retained-case fixture deliberately bootstraps only messaging eligibility (accepted synthetic attempt + targeted retained follow-up). It creates no exam, result, consultation or placement proof and must never be cited as clinical/research workflow acceptance. Re-running retains existing owned case workflow instead of resetting it.

## Controlled release boundary

Public asset baseline is `system/storage/app/nexiam-public-build`, not merely `system/public/build`. Both destinations must remain manifest/hash-equal before a guarded switch. Existing served bundles contain retired staff paths, so source presence is not a coordinated release.

Release-preparation tool commit `89eb8a1f` provides fail-closed module, route, root-runtime, CSS and closure proofs. R10 stages526 versioned JavaScript assets and a1089-file SHA-256 closure; 563 incumbent closure assets remain byte-identical and zero new CSS rules were required. The candidate root body was never published. Three incumbent-only trailing root CSS slots are preserved with hashes. The candidate `date-utils` module is isolated to12 explicitly selected consumers;146 unselected consumers retain the incumbent module.

Remaining acceptance: task6.4 still needs a founder-authorized existing live staff/applicant credential for authenticated role checks; task1.1/6.5 still require researcher disposition of the conflicting instrument/task-map versions. No password reset, public demo account, questionnaire edit, or research-result change is authorized or claimed.

## Resumed verification and release authorization

- Founder explicitly selected **Approve verified public rollout**, conditional on remaining checks, validated backup, the two named additive migrations, six scoped office-coordination permissions, ownership-safe commits and selective assets. No authorization for shared recovery or public demo accounts was requested or granted.
- One broad process-pinned caller run reported88 passed/1366 assertions and8 failures: a public expired-announcement database-constraint fixture; two legacy Release Day label expectations and two unrelated result-document/clearance badge fixtures in `StaffNavigationTest`; two Xiam navigation assertions (applicant office target missing and unrelated capitalization); and an inquiry-open limit that attempted `FOR UPDATE` on `COUNT(*)`. PostgreSQL evidence led to the real cycle-row serialization fix and null absent-ID fix below. Do not claim this broad caller command was green.
- PostgreSQL logs proved `FOR UPDATE is not allowed with aggregate functions` in the guest open-limit count. The Action now locks the existing cycle row before counting, serializing admission-limit checks without inventing a guest principal or dummy applicant. The next run exposed a second real producer defect: absent notification attempt/identity IDs were encoded as empty strings and queried as bigint. Pre-application intents now retain null context; practice safety is not weakened or special-cased.
- After both pre-application fixes, process-pinned PostgreSQL coordination/inquiry/FAQ tests passed16/285. The final affected PostgreSQL regression set passed68/1077; four owned Vitest suites passed14; scoped Pint passed; the last isolated production build passed in75s. A separate guarded PostgreSQL concurrency script observed two independent lock-waiting connections for each case: ordered office-send sequences2,3; duplicate same-key policy publication created one policy/published revision/root receipt and preserved intake designation; concurrent guest inquiries accepted exactly one second open inquiry and rejected the next.
- A normal authorized Registrar admin browser observed Publish after saving unchecked, explicitly checked it and submitted once. The catalog then showed the new synthetic document Published; `/policies` displayed it. The designated intake policy remained the existing separate document. No public-runtime document was created.
- Normal private role/browser proofs: registrar.clerk FAQ successor edit → independent registrar.admin review → publication of v2 while v1 remained active until publication; registrar.admin immediate public-policy Save and publish explicitly Off by default, then selected once; registrar.clerk saw no publish toggle and retained a separate Draft. Public policy reader displayed the private-runtime published synthetic document; public consent designation did not change.
- Private internal-policy browser: distinct internal list and `Add Procedure`, no auto-publish toggle; a staff-only procedure was drafted by registrar.clerk and independently approved/published by registrar.admin. UTC-browser FAQ history displayed Manila UTC+8 creation/approval/publication times. At390px, FAQ and internal workspaces had no horizontal overflow; technical panels were collapsed and keyboard-operable; public-policy creation had default Off and no overflow.
- Actual ordinary synthetic office sessions: Registrar started UUID `01a16ca3-6ed3-7050-bbbe-23c03a9c26e7`; independently signed-in Guidance replied; Registrar observed the same persisted reply; both roles resolved then explicitly reopened the same UUID. Guidance's true offline send produced a retained `Retry send` state; reconnect/retry persisted exactly one copy. Mobile list→same UUID return retained its draft. Inquiries still used the separate applicant-support tab.
- Applicant and PH acceptance used only the private synthetic case prerequisite. Guidance-private body `PRIVATE-STAFF-ONLY-COMMS-PROOF` appeared for the assigned BSIT PH and did not appear in the applicant-visible thread/portal. The separately authored `APPLICANT-VISIBLE-COMMS-PROOF` remained visible to its applicant. Applicant inquiry6 was resolved; a normal applicant session started inquiry7 with `predecessor_inquiry_id=6`, blank new draft, and no copied transcript. Staff handled the original inquiry and sent a manually reviewed safe summary into a separate coordination topic; no automatic transcript was sent.
- Messages governance reused thread ID1 through Messages→exact Decision Support context (`program_id=13`, `cycle_id=1`, benchmark topic); Guidance's new reply appeared again through View in Messages with the identical typed ID. Existing private quota, academic, applicant and office protocols remain separate.
- FAQ technical panels are native collapsed disclosures; the duplicate four-step status display is removed. A UTC-emulated browser showed shared Manila UTC+8 version history; actual390px FAQ and internal-policy surfaces had no overflow and kept technical details collapsed until keyboard/click activation. The final isolated compiled build includes internal-only status wording.
- The immediate pre-release mounted/public baseline was byte-equal SHA-256 `e0df3af28ccce755400ae1afc620ec428bbf22c6304ba18547a824f13bc6cf47`, superseding the earlier `090a2cdd…` after the separately authorized Registrar expansion. R10 activated only after this current baseline was rechecked.
- Runtime: `nexiam-system-public-ispsc-app-1`, Compose `system/compose.yaml` + `system/docker/jitsi/compose.public-ispsc.yaml`, public DB `nexiam_public_ispsc_20261016`, ingress `https://nexiam.dxtechph.online`. The read-only source bind mount served PHP through `artisan serve --no-reload`; the app started `2026-10-24T08:49:49.799853208Z` after assets switched. Only the app container and `nexiam-system-https-test-queue-1` were restarted; protected `nexiam-system-queue-1` was not touched.
- The validated pre-migration database backup is `system/storage/app/private/communications-release-20261024/public-before.dump`, SHA-256 `04283bf0b3699003024659c45b20ea5005e39cba686af198caaa8940b4efef49`. It was fully read-validated before schema changes. Pre-DDL applicant-inquiry count3 and capability-permission count88 were captured. Only `2026_10_23_235005_add_handling_and_predecessor_to_applicant_office_inquiries` and `2026_10_23_235139_create_office_coordination_tables` ran; both completed. All3 inquiry rows remain. The four office-coordination tables are empty; no public conversation or message was created.
- Exactly six `communications.office-coordination.*` permission rows were added and granted additively to `registrar_admin`, `registrar_clerk`, `registrar_support_staff`, `guidance_counselor`, `guidance_clerk`, `guidance_support_staff`; postcondition query found0 non-target role grants. No individual user grants changed.
- Active manifest SHA-256 is `2b6076162138307f33b458c840e3577403377552567d55781f31c1bc70cb94fa` at both mounted/public destinations; activation receipt is `stage-r10/activation.json`. Baseline and staged manifests, route patch, static verification, all1089 file hashes, and guarded rollback manifests/assets remain under `system/storage/app/private/communications-release-20261024/stage-r10/`. No old assets were deleted.
- Before the targeted worker restart, pending queue count0 and failed-job count2 were observed read-only. The worker received `php artisan queue:restart` in its dedicated public-DB container and was running afterward with start time `2026-10-24T08:49:53.061817006Z`; failed jobs were not cleared. No queue is claimed as message-delivery tested from a public authenticated session.
- Granular local commits: `d2c49c0c` coordination domain/capability/migration; `04883ddb` atomic public-policy Save and publish; `6d9b92a8` inquiry handling/linked follow-ups; `a392ed0a` FAQ/internal separation; `c543f283` Messages/governance/notification integration; `dc650f14` guarded private demo Compose/seeder; `f107c4af`, `fd33542f` resolved-target database guards; `89eb8a1f` incumbent-safe release preparation. The deployment package remains private and is retained for rollback. Current public status and unresolved acceptance gates are recorded in this Handoff and the master checkpoint.
- A read-only schema/data inspection found only `walkthrough_progress.page_key` and `xiam_conversations.route_name` among persisted route-identity columns; public rows contain0 retired `knowledge.index`, `staff.inquiries.index` or mixed policy keys. Source search found0 retired staff-inquiry/knowledge route callers.21 existing inquiry notifications have historic `/staff/inquiries` action URL bytes, left immutable; the typed `admission.office_inquiry_message.v1` projection deliberately regenerates the canonical `communications.messages.show` destination from recipient type and inquiry ID. New persistences use the same canonical route; no permanent compatibility alias was retained.

## Actual public HTTPS acceptance — 2026-10-24

- At390px, `/faqs` rendered the public FAQ reader with11 answers and document width384px; `/policies` rendered the public policies reader with the urgent marquee visible and document width384px. Public readers remain distinct from staff-only management routes.
- HTTP GETs to `/communications/messages`, `/communications/faqs`, `/communications/policies/public`, and `/communications/policies/internal` each redirected302 to `/login`; `/applicant/admission-support?group=offices` redirected302 to `/applicant/login`. This proves the routes are mounted behind their login boundaries, not authenticated staff authorization.
- HTTPS fetches for the r10 app root, `date-utils`, both new Messages workspaces and the FAQ detail module returned200 with JavaScript content types. Browser rendering showed no application JavaScript exception. Google Fonts and Cloudflare beacon requests were blocked by the verification browser's exact-domain allowlist; treat those as test-harness exclusions, not application failures.
- No authenticated public staff/applicant session was available. No public message, thread, policy record, applicant decision, or staff/applicant account was created or reset. Previously observed anonymous redirects and public readers are not a substitute for role-specific live acceptance.

## Chat-first Messages amendment live activation — 2026-10-24

- **Granular commits:**
  - `e484b8d1` Unified Messages inbox ordering and pagination
  - `b336c5ad` Align FAQ and internal policy management with Applications
  - `eed956a8` Make Communications walkthroughs workspace aware
  - `ad2889c8` Present Messages as one reliable chat workspace
  - `85393664` fix(messages): isolate displayed read proof, paginate older history, and preserve drafts on refresh
  - `45844a22` fix(messages): preserve authorized conversation in mobile list mode and restore focus
- **Live Manifest & Destinations:**
  - Staged release directory: `storage/app/private/communications-chat-release-20261024-r1/`
  - Baseline manifest SHA-256: `abc4c1e548801f70232d8b96a162d1bd071c50b2b02f3b6300f1fcfa39cac3c3`
  - Activated manifest SHA-256: `858abc8f2d1940df6e8a635b498aea41c40a8db387acaf8e459788371749c608`
  - Destinations: `storage/app/nexiam-public-build` and `public/build` (both identical, verified inside `nexiam-system-public-ispsc-app-1`).
  - Assets verified: 1,088 files.
- **Runtime Verification:**
  - `nexiam-system-public-ispsc-app-1` restarted and running healthy on port 18155.
  - `nexiam-system-https-test-queue-1` restarted and running healthy.
  - Live public ingress `https://nexiam.dxtechph.online/` returned HTTP/2 200.
  - Public `/faqs` and `/policies` endpoints returned HTTP/2 200.
  - Protected `/communications/messages` redirected HTTP 302 to `/login`.
  - Frontend Vitest suite for Communications: 14 test files, 100% passing.
  - Backend Pest suite for Communications: `OfficeCoordinationTest` (7 passed, 108 assertions), `GovernanceMessagesQueryTest`, `CaseConversationQueryTest` passing.

## Conversation header and handling consolidation live activation — 2026-10-25

- **Granular commit:** `dd487b77` `feat(messages): consolidate conversation header, actions dropdown, and handling modal dialog`
- **Live Manifest & Destinations:**
  - Staged release directory: `storage/app/private/communications-chat-release-20261024-r2/`
  - Baseline manifest SHA-256: `c8c5eab939f74714a936ba2deb073bda83f88df23fb4a4f157580444724e14df`
  - Activated manifest SHA-256: `e6de5e3a441aa2f0f1dc19a34bb9274666160207194252bf9bd5249117e6d305`
  - Destinations: `storage/app/nexiam-public-build` and `public/build` (both identical, verified inside `nexiam-system-public-ispsc-app-1`).
  - Assets verified: 1,088 files.
- **Runtime Verification:**
  - Single slim header line in `Index.svelte` with integrated mobile Back control (`[‹]`).
  - Compact handling status trigger (`[Unclaimed ▾]`, `[Handled by X]`) opening persistent handling modal dialog.
  - Unified `[ ⋯ ]` conversation actions dropdown menu.
  - Redundant sub-headers and `<details>` blocks suppressed in embedded child workspaces (`headerOwner="messages"`).
  - `nexiam-system-public-ispsc-app-1` restarted and healthy on port 18155.
  - Live public ingress `https://nexiam.dxtechph.online/` returned HTTP/2 200.
  - Frontend unit & regression suites passing: `conversation-header.test.ts`, `inquiry-inbox-navigation.test.ts`, `office-coordination-workspace.test.ts`, `governance-message-workspace.test.ts`, `inquiry-handling-panel.test.ts`, `case-conversation-component.test.ts`.
  - Backend Pest regressions passing: `OfficeCoordinationTest` (7 passed, 108 assertions), `GovernanceMessagesQueryTest`.
