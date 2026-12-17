## Context

Latest founder correction in this conversation supersedes the earlier homepage recent-news list, mixed office/program homepage projection, and visible ticker controls. This turn captures planning only; no implementation changes or new runtime-proof claims. Earlier code supports announcement creation/publication and canonical privacy reading, but the correction and remaining verification/handoff are not delivered.

Evidence: legacy `Admin/PrivacyPolicies/{Index,Create,Edit}.svelte`/PrivacyPolicyController show catalog-first explicit policy activation. Legacy `Admin/Courses/{Index,Create,Edit}.svelte`/CourseController show catalog → separate editor; no public description/photo fields were seen in the legacy Edit. Greenfield `Models/Foundation/Program.php` stores institution, department, code, name and activation only; `Setup/ProgramController.php` and `Setup/Programs.svelte` use institution-wide setup permission. `PublicHomeProjection` currently merges config metadata, and `AnnouncementQuery::publicHome()` currently selects all eligible issuing sources; the locally applied announcements migration has no program attachment. These are implementation gaps, not target authority.

Disposition: PRESERVE institutional theme, identity, canonical catalog/policy ownership and list→editor feel. REWRITE source/placement queries, minimal ticker and scoped profile publication. NEW program public-profile/media and program-policy placement model. REJECT program announcements on home, lower homepage news list, arbitrary stock content as approved program content, announcement-policy shared type flag, and blanket setup permission for program heads.

Trace: revised FR-088, GF-04 CAP-045/046 and public-profile scope supplement; FR-033/034/035, FR-061–063, NFR-003/005/008/010/011/024–026/037, GF-21/GF-22. COMM-BR-1 issuer is authorized; COMM-BR-2 delivery target is independently validated; COMM-BR-3 program attachment always wins placement; COMM-BR-4 policy reading never records consent. Existing campus CAP-047 is not a homepage placement privilege.

## Goals / Non-Goals

Goals: general Registrar/Guidance homepage titles only; program-local notices/policies; general policy section instead of news; bounded subject form; minimal accessible title marquee; real program-card/detail journey; program-head-owned public description/photo editing; unchanged authoritative audit/replay/publication boundaries.

Non-goals: separate or duplicate PrivacyPolicy authoring, new policy capabilities/roles or central approval. The intake owner's revision-bound receipt/action remain unchanged; policy kind and current intake designation are managed through the existing Communications/PublicPolicy workspace and the same publish authority.

## Decisions

### 1. Issuer and destination are different fields

Retain `publisher_key` as authoritative creator scope (`office:registrar`, `office:guidance`, or `program:{code}`). Add nullable `program_id` FK to the existing institution's Program. No stored redundant `placement` enum: placement derives from the attachment.

| Issuer | Program attachment | Public placement |
|---|---|---|
| Registrar or Guidance | null | Homepage ticker and general announcement directory/detail |
| Registrar or Guidance | active same-institution program | That program's ticker/detail/announcement directory only |
| Program Head/dean-owned academic program | its own active scoped program, mandatory | That program only |
| Legacy HR/campus or unmapped source | any | No implicit homepage placement; retain history and require explicit authorized reconciliation |

Registrar/Guidance institutional notice authority can target an active same-institution program; attachment grants no profile/catalog edit right. Academic publishers may attach only their own currently active program. Never infer the destination from free text, title, or program names. Publishing checks fresh actor capability, issuer scope and destination scope inside the transaction. Issuer/destination remain immutable after create; a placement correction requires reasoned withdrawal and a newly authorized notice, avoiding silent public rerouting and preserving receipt semantics.

Use forward migration: backfill `program:{code}` notices by exact same-institution active program identity, snapshot destination on existing revisions, leave general Registrar/Guidance program_id null. Unmapped/inactive/foreign program notices fail closed publicly until reviewed; do not rename a campus/HR issuer to Registrar or delete its history. Remove obsolete public source options/helpers only after inventory of affected grants/records; no compatibility fallbacks.

### 2. Announcement schema and publication behavior

Logical schema (existing fields retained; proposed additions marked +):

```
announcements
  id, institution_id
  publisher_key, publisher_label       # server-derived issuer
+ program_id?                           # null=general; FK=program only
  title varchar(80)                     # Subject / short lead; single canonical field
  summary varchar(160), body text       # full reading; never in ticker
  priority normal|urgent, is_featured
  status draft|published|withdrawn
  starts_at?, ends_at?, published_at?
  revision, created_by, published_by?, withdrawn_by?, withdrawal_reason?

announcement_revisions
  announcement_id, revision, issuer, +program_id?
  full content/window/state snapshot, actor, reason, created_at

announcement_command_receipts
  actor_id + request_id UNIQUE
  operation, required_capability, target, expected_revision, payload_hash, result
```

Reuse the existing 1–80 character title limit instead of a second ticker_title/subject field; form label Subject / short title, live counter and short-phrase guidance (roughly 6–10 words, not a conflicting hard word count). Server enforces the character limit, body 1–10000 and summary 1–160. HTML-shaped content remains escaped. Add program_id to validated DTO, receipt hash, immutable snapshots and scope/public indexes; prevent mutable attachment mass assignment.

Preserve fresh CapabilityAuthorizer checks; manage for draft workspace, publish for release/correct/withdraw. Transactions lock current actor/aggregate, compare expected_revision, validate schedule/state, write revision/receipt/audit together. Identical authorized retry commits once; changed-payload/stale-version errors preserve form input; replay rechecks the recorded required capability. Withdrawal needs a reason; no hard delete. Published corrections preserve publication start when blank and prior snapshots. Public visibility is current institution + published + start reached + end not reached + allowed source/destination. General and per-program list, detail, ticker and media-policy projections must agree, including inactive program denial.

### 3. Minimal news-style ticker

Ticker is a visually separate narrow strip below the primary nav, within the same sticky header—not a nav row. Latest founder mock review supersedes the earlier metadata prohibition: retain short title links, add clear one-pixel separators, subtle Registrar/Guidance/program-code badges and a red Urgent badge only on priority=urgent. Normal notices stay visible without a severity label. Use a green theme-token strip with readable theme foregrounds; urgency is carried by the red badge, not low-contrast dark-theme red body text. No Campus updates label, View all, or visible playback buttons. Right-to-left remains default; at most three eligible featured notices for the exact page placement, no cross-program/homepage fallback, and no strip/height when empty.

Native horizontal scroll with accumulated fractional position, measured cycle width, inert/aria-hidden repeat copies and cleanup; no transform that makes original links unrecoverable. Do not animate when all titles fit. Stop on hover/focus, page hidden or reduced motion. A pointer press/hold and keyboard Escape must offer discoverable persistent stopping for the visit, without adding a visible playback button; provide accessible instructions/tooltips and manual title access. Hover-only stopping is insufficient. Do not claim WCAG 2.2 AA until pointer/keyboard stop usability is exercised. Theme colors/radii/fonts remain incumbent; no sound tied to automatic ticker motion. Sticky header height drives anchor offset so policy/program headings are not obscured.

### 4. Homepage and program page shape

```
HOME
+-----------------------------------------------------------+
| Existing institution nav                           Apply  |
+-----------------------------------------------------------+
| Registration deadline ...  ·  Examination reminder ... <<  |
+-----------------------------------------------------------+
| Existing hero / institution sections                      |
| Program cards -> actual active /programs/{code}            |
| Existing admissions / campus sections                     |
| Public policies: general approved documents only          |
|   Privacy Policy -> canonical active policy               |
+-----------------------------------------------------------+
  NO lower news/announcement list; NO program notices/policies

PROGRAM /programs/{code}
+-----------------------------------------------------------+
| Existing public nav / back to programs                    |
+-----------------------------------------------------------+
| This program's short notice titles only                << |
+-----------------------------------------------------------+
| Canonical program name / code                             |
| Published cover photo + short description                 |
| About this program: published full description            |
| Photos: accessible gallery + captions                     |
| Program announcements: full-reading links when present    |
| Program policies: this program's approved documents only  |
+-----------------------------------------------------------+
```

The homepage lower #news/#announcements destination becomes #policies; migrate its internal nav callers. General public announcement listing remains reachable from full notice reading, not a View all ticker control. Program page links its own notice list and full detail; direct notice route resolves the owning placement and uses the corresponding ticker. Do not inherit the general homepage ticker into program pages or vice versa. Public policy/announcement general-directory queries exclude program attachments; program queries select exactly the active current-institution program.

Program title/code come from canonical Program identity. Missing published photos are omitted; missing published description is an honest content-unavailable state alongside real catalog title and eligible notices/policies, never invented copy. Existing synthetic config/images may remain visibly labeled developer evidence but must not masquerade as an approved published profile.

### 5. Program public profile and safe photos

Use a program-owned public profile instead of adding unrestricted public fields to generic setup CRUD. Proposed `program.public_profile.manage` and `.publish` are explicit own-program exceptions for program heads/deans; current actorScope programCodes and institution are rechecked inside Actions. Assigned profile writing does not grant setup.manage or code/name/department/activation edits. Registrar/Guidance announcement targeting does not grant public-profile editing. Policy publishing is separately gated.

Logical shape:

```
Program (existing canonical identity)
  1 -> ProgramPublicProfile
       program_id UNIQUE, revision, published_revision_id?, publication state
       current draft short_description <=240, description <=10000
  1 -> ProgramPublicProfileRevision (append-only content + ordered photo refs)
  1 -> ProgramPhoto
       program_id, private object key, actual MIME, bytes, checksum
       alt_text <=160, caption? <=240, display_order, uploader, readiness
```

Suggested bounded media contract: up to six approved JPEG/PNG/WebP photos, <=5 MiB each; validate actual MIME, size and dimensions, reject SVG/executable/polyglot payloads, require meaningful alt text, choose cover by explicit order. Existing private storage is the starting pattern, not arbitrary external URLs. Stage/validate media before a profile transaction; only ready same-program photos may enter the immutable published snapshot. Serve public photos via a read boundary that selects published eligible profile/program media. Draft/rejected/unpublished objects stay private; removed media is retired safely, never deleted while referenced by retained published/history snapshots. Resolve storage scan/readiness conventions before implementation; do not invent a successful scanner fallback.

Staff journey: existing Setup Programs/My Programs list → Edit public details for an authorized program, separate from canonical catalog edit → Description and photos form with counters/upload state/reorder/alt/caption/preview → Save draft → explicit Publish. Non-editable canonical title/code remain clearly shown. Optimistic revision, payload-bound command replay and attributable audit protect draft/save/media-order/publication; uploads are not held inside a long DB transaction. Failed image readiness/conflict preserves input and does not publish a partial profile.

### 6. Policies are not announcements

General policies: homepage Public policies and `/policies` show eligible general published documents, including the same-institution designated privacy `PublicPolicy` revision used for new intake consent. Program policies: only that program's detail/list. They do not roll through the ticker or become expiring news. Content type remains a separate versioned aggregate/read projection, not an announcement `type=policy` flag or a copy of privacy consent text.

Logical program-policy boundary: program_id + authoritative issuer, bounded title, immutable content revisions, explicit current-public revision, actor/publication attribution. New applicant consent binds to the designated published `PublicPolicyRevision` through the intake owner. The legacy `PrivacyPolicy` table/relation remains only as historical provenance for attempts already recorded against it; it is not a fallback or consent authority for new submissions. Internal admission/scoring/consultation configuration is not automatically a public policy. General policy links may be reached independently; they are not duplicated as program-specific policies.

**Resolved founder authority:** use existing `communications.policies.manage`/`.publish` (CAP-050/051). Registrar/Guidance Clerks and office leads retain own-office source scope; program heads/deans retain owned active-program scope. `kind=policy|privacy` is a draft classification on the existing PublicPolicy; it may change only before publication or any consent reference, then is immutable and requires a new policy to change. Eligible general privacy source owners may explicitly designate an already-published privacy policy through a separate `DesignateIntakePublicPolicy` POST; it uses the same existing publish capability, no new grant or central approval. Designation is current aggregate selection state, not a draft checkbox or `PublicPolicyRevision` field. The legacy `/setup/privacy` authoring path is retired with its route owner; preserve all legacy rows/attempt FKs as history.

### 7. Route / DTO deltas

Keep existing staff announcement routes and command fields; add `program_id` on create and include it in row/history DTO. Source and target selectors are distinct; office users choose General or an eligible program, academic users see their own mandatory target. Read routes: `/` general ticker + policies, `/announcements` general list, `/announcements/{id}` owning-context detail, `/programs/{code}` program detail, `/programs/{code}/announcements` exact program list, `/policies` general list and `/policies/privacy` existing active legal source. Program-policy detail route/read schema waits for the gated policy aggregate decision rather than an invented ID type.

Program detail props: institution, canonical program `{id,code,name}`, published publicProfile or honest no-public-profile state, program-scoped alerts, eligible announcement summaries and programPolicies. Home props omit recent-announcement section data and contain general-only alerts/publicPolicies. Profile editor props: canonical readonly program, versioned draft, permitted/ready media, fresh capability bits and field errors. Add proposed `/setup/programs/{program}/public-details` entry/read/write/explicit publish routes only with profile-specific scope; no generic catalog-controller permission broadening.

## Risks / Trade-offs

- The code is behind the revised plan → keep prior completed tasks historical and append unchecked correction tasks; no code delivery claim in this turn.
- Legacy mixed issuer keys need exact forward reconciliation → no silent attribution change, cross-program migration or unplaced-public fallback.
- Buttonless perpetual motion risks accessibility → require pointer and keyboard persistent stop and reduced-motion/manual access; no hover-only compliance claim.
- Policy ownership is now explicit; new policy state/transaction/read contracts still need implementation. Image readiness uses the existing decode/re-encode technique with private storage and runtime failure proof, never guessed scan success.
- Program-profile publication exposes photos publicly → author confirms publish/readiness, drafts remain private, retained revisions prevent unsafe destructive cleanup.
- Previous runtime stopped before final correction/withdrawal/ticker checks and handoff; previous production build encountered an unrelated concurrent TabFmStudio syntax error. This planning turn does not re-check that failure or mark verification complete.

## Frontend-first review cut (approved in the current conversation)

The founder explicitly permits static data for quick visual validation before authoritative backend implementation. Deliver one pinned-theme preview, not competing redesigns, at local/testing-only GET `/prototype/public-content?screen=home|program|editor` with an `empty=1` review state. It reuses the existing Home/HomeLayout/staff kit and a clearly named synthetic frontend fixture. The three screens show general-only homepage titles/policies, an exact-program photo/description/notice/policy detail, and the own-program public-profile editor.

All preview content is labeled synthetic. Descriptions, photo order/captions and selected local-image object URLs live in memory only; reload resets them. Save demo draft and Preview are honest local actions; real Publish is unavailable with an explicit backend-not-connected explanation. No POST/PUT, uploads, policy activation, record writes, fake auth/capability grants or migration/seeding. A guarded GET adapter exists only to render the Inertia preview with incumbent institutional presentation props. Production access is denied. No new third-party photos or dependency changes.

Reusable public components may adopt the approved ticker/program-detail structure, but static review does not complete §5 backend/target/public-profile/policy tasks. Remove fixtures/preview delivery only at the eventual clean authoritative cutover. Policy ownership is resolved below; private-media implementation proof remains pending.


### Mock ticker refinement after founder UI review

The static fixture now supplies optional `source_tag`, program_code and existing priority metadata. Source tags select the decorated mock presentation; current live DTOs without source_tag retain their plain styling and unchanged server selection. An academic notice shows BSN; an office notice attached to BSN shows Guidance plus BSN. Only urgent records show severity. Badge metadata is display-only and adds no database fields/authorization rules. The authoritative source/target/policy work remains deferred under §5.


### Concurrent-work-safe preview delivery

After the founder reported that the localhost-based preview still could not be viewed and warned about concurrent agents, the approved fix isolates only `/prototype/public-content`. A dedicated `public-content-preview.ts` bootstrap and `vite.public-content-preview.config.ts` build to `public/build-public-content-preview`, with their own manifest and single preview-page resolver. A dedicated Blade root clones the Vite renderer, uses that isolated directory/hot path and relative asset URLs; it does not mutate the shared renderer or consume `public/hot`. The route uses the isolated manifest digest for its Inertia version. Leaving the preview performs normal full-page navigation into the existing app entry.

Shared `vite.config.ts`, `public/hot`, the ordinary `public/build`, normal app/root view, other route behavior and running agent services remain untouched by this isolation cut. Compile only this bundle; no whole-workspace rebuild, service restart, database/migration or authentication change. The public-tunnel proof must confirm that JS/CSS are fetched from the visitor's HTTPS origin rather than that visitor's localhost:5179.


## Approved UI and next backend sequence

The founder approved the isolated static preview in this conversation and requested backend planning next. Preserve the accepted homepage/program/editor shape, separated source/program badges, urgent-only severity, theme and sound behavior; approval is visual acceptance, not proof of persistence, authorization, media safety or policy publication. Do not recreate shared public/hot or override compiled-interface review delivery.

Implementation sequence:
1. Forward announcement placement migration/backfill → fresh issuer/target authorization → canonical general/program eligibility queries. Preserve historical issuers and immutable revision/receipt/audit contracts.
2. Program public-profile draft/revision/published-pointer and photo schema → own-program manage/publish Actions → private staged media and published-image read boundary. Existing GD decode/re-encode approach in `Staffing/Actions/UpdateStaffAvatar.php` is evidence for sanitization; reuse its technique, not its square-avatar crop, public disk, destructive old-file cleanup or permission boundary.
3. Media readiness means actual MIME/dimension validation, successful GD decoding, metadata-stripping raster re-encoding and durable private write/checksum. Proposed limits: six JPEG/PNG/WebP source images, 5 MiB each, at most 4096×4096 pixels; preserve aspect ratio and meaningful alt/caption metadata. Readiness is not an antivirus certification. Decode/write failures reject publication; originals are not publicly served. Existing `sensitive` private disk is suitable pending runtime GD/format support proof before media code; no new dependency or fake scan fallback.
4. Extend the existing PublicPolicy Create/Edit/list workflow with draft policy kind, and add a separate post-Publish `Use for applicant intake` action under existing publish capabilities for general privacy sources. Saving/publishing content alone never changes the intake selection; the selection receipt/action remains with the PublicPolicy owner. Retire the legacy PrivacyPolicy authoring path, preserving its table and historical attempt links.
5. Bind accepted UI to real scoped DTOs/actions, replace fixture navigation with actual program routes, prove deny/replay/stale/publication-window/media cases and staff publish/correct/withdraw journeys.
6. After real feature acceptance, remove synthetic preview bootstrap/root/fixture/control/build delivery in a coordinated cutover. Do not delete the approved review surface before the real replacement is usable.

Founder policy decision resolved: own-scope publishing, explicitly including Registrar/Guidance Clerks. This is a separate grant from profile/announcements and does not alter existing privacy authority. Compose runtime verified GD plus JPEG/PNG/WebP decoding support; actual staged private writes/media read enforcement remain implementation acceptance checks.

## Concrete policy implementation contract (#22)

The existing PublicPolicy authoring keeps the legacy catalog → separate Create/Edit → explicit list publication shape. Extend that workspace with policy kind and explicit intake designation under the existing policy capabilities. It never uses legacy PrivacyPolicy authoring or activation; applicant consent binds to the designated published immutable PublicPolicy revision via the intake owner's Action.

- `public_policies`: id, institution_id FK, immutable publisher_key/publisher_label, nullable immutable program_id FK, root `kind=policy|privacy` (draft classification only before publication/consent reference; then immutable), title/content draft, revision >=1, nullable published_revision_id FK, status/publication attribution, and `is_designated_intake` current institution-selection flag. Designation is only valid for an already published general privacy policy.
- `public_policy_revisions`: policy_id FK + revision UNIQUE, nullable immutable `kind` snapshot (`policy|privacy`; existing rows remain NULL/unknown), full issuer/target/title/content/publication-state snapshot, actor_id/name, optional reason, created_at. `is_designated_intake` is not revision data. Save records draft kind/text; explicit Publish advances content pointer/root kind but never changes selection. Existing kind history is never backfilled from the current mutable root.
- `public_policy_command_receipts`: actor_id + request_id UNIQUE, operation save|publish|withdraw|designate_intake, policy_id, required_capability, expected_revision, normalized payload_hash, immutable result snapshot, created_at. Save payload hash includes kind; designation hash includes nullable `expected_intake_policy_id`, and the target/result snapshot records the selected policy and published pointer. The designation audit records previous and new selected policy IDs plus the selected published revision ID; event mapping is explicit for `designate_intake`. Replays reauthorize the recorded operation and return their original result without reapplying old selection; changed reuse returns `request_id`, stale target/selection returns field errors, with no new history/audit.
- Actions `SavePublicPolicy`, `PublishPublicPolicy`, `WithdrawPublicPolicy`, and new `DesignateIntakePublicPolicy`; no new capability. Create `kind` is optional for existing direct ordinary-policy callers and defaults to `policy`, while the UI explicitly selects it. Privacy kind is valid only for an office-issued general document; program-attached policies cannot be classified/designated privacy. Kind changes are permitted only before publication/reference; old revision kind remains unknown. A published root already classified privacy whose historical pointed revision has NULL kind may explicitly publish a new privacy-kind snapshot of unchanged text; this advances the pointer but preserves selection and prior receipts. A published root classified policy cannot be relabeled and requires a new privacy policy. Designation has its own `DesignateIntakePublicPolicyRequest` and POST, requires existing `communications.policies.publish` plus fresh own-source authorization, and selects only a published general privacy policy with a valid same-policy published kind=privacy revision. It does not change text, kind, revision number, or published pointer.
- Common policy-write lock order: fresh actor → that actor's scoped institution → same-institution policy rows sorted by ID → command receipt. Resolve the mutation institution from the fresh actor's existing scope and scope target row lookup there; a foreign policy ID is denied without locking the foreign institution. Designation locks relevant same-institution rows in ascending ID under the institution mutex, compares target `expected_revision` and nullable current `expected_intake_policy_id`, then clears only the previous same-institution selector flag and sets the new row. It never edits/withdraws another policy's content or pointer. A partial unique index enforces at most one selector per institution on PostgreSQL and SQLite; migration fails visibly on existing duplicates instead of silently reconciling them. Withdrawal retains selection identity/flag while closing intake by policy status, with no auto-fallback.
- `SavePublicPolicyRequest`: create accepts publisher_key, nullable program_id, optional `kind` (omitted defaults to existing ordinary `policy`), UUID request_id, title/content; update requires expected_revision and prohibits issuer/target mutation. If update omits kind, preserve the locked current kind. HTTP and direct Save/Publish/Withdraw validators prohibit `is_designated_intake`; only the separate designation command may change it.
- Staff `PublicPolicyQuery`/Index expose known kind, current selected ID/status and fresh `can_designate_intake`. Selection confirmation uses the selected public published snapshot's title/version; never disclose an ineligible/foreign private draft. After Publish/Designate/Withdraw, redirects refresh current-selection context (`expected_intake_policy_id`) so a second command cannot use stale selection. Public DTO `kind` comes from the exact published revision; old NULL remains unknown. `/policies/privacy` and `/apply` share the same selected pointer/snapshot.
- HTTP regressions prove kind immutable after publication/reference, omitted-kind update retains the locked kind, forged `is_designated_intake` is denied at FormRequest and direct Action boundaries, explicit post-publication designation/replacement, stale expected-selection conflicts, one-current constraint, no content/pointer/revision bump on selection, withdrawal retaining identity but closing intake, replay after switch/withdraw without reselect, audit rollback and scope denial. Intake regressions prove exact receipts, stale forms, no legacy fallback and preserved history. Migration leaves old revision kinds unknown and fails on multiple flags; isolated PostgreSQL smoke tests concurrent designation. Local fixture uses ordinary Save/Publish/Designate only when no flag exists.

Private raster prerequisite observed through Compose: GD plus JPEG/PNG/WebP decode functions available; a 120×80 generated PNG successfully wrote to `sensitive`, read back with matching SHA-256, and was deleted as smoke scaffolding. Disk root `/var/www/html/storage/app/sensitive`; no public original object or profile was created. This proves filesystem/runtime primitives, not the forthcoming upload/read-boundary implementation.

## Concrete profile HTTP/editor contract (#15)

- `ProgramPublicProfileQuery` supplies canonical readonly program, initial empty draft revision 0 without GET writes, current draft/revision/photo list, saved private preview and manage/publish bits. `SaveProgramPublicProfile` creates revision 1 on first expected_revision=0 write; later saves/publishes increment the aggregate revision and append immutable content/media-order snapshots. `PublishProgramPublicProfile` advances the same-profile published pointer explicitly; unsaved editor content cannot publish. Replays return immutable recorded results after fresh required-operation authorization, not the newest unrelated state.
- Staff GET/PUT `/setup/programs/{program}/public-details`, POST `.../publish`, POST `.../photos`, GET `.../photos/{photo}` for authorized private sanitized preview. Page `Setup/ProgramPublicDetails` preserves accepted editor layout/kit/counters. Inertia save/publish redirect to the editor; ordinary JSON commands return `{profile: draft DTO}` and upload returns `{photo: {id,src,alt_text,caption}}`. Private image GET checks both current own-program manage authority and same-program ready media.
- Save payload `{request_id UUID, expected_revision >=0, short_description <=240, description 1..10000, photos:[{id,alt_text 1..160,caption <=240}]}`; ordered list is canonical and first is cover. At most six distinct ready same-program photo references. Publication payload UUID/current revision; it rechecks all private files/checksums/readiness before atomically advancing the published pointer. Neither save nor photo upload changes a public snapshot.
- Staging Action accepts one bounded actual JPEG/PNG/WebP file, strips metadata by GD raster decode/re-encode without square crop, preserves aspect ratio, and verifies durable private sensitive-disk write/checksum before ready metadata. Structural/unsafe/decode/write errors return a field error and no ready row; staging occurs outside long aggregate transactions, with fresh authorization before and after processing. Originals are not persisted or served. Photo ordering/alt/caption belong to immutable profile snapshots, not mutable public image rows.
- Guest GET `/programs/{code}/photos/{photo}` serves sanitized raster only if the current-institution active program has an eligible published profile whose current immutable snapshot references that ready same-program image. Draft, removed, unrelated and inactive media return 404; staff originals and object keys never enter public DTOs. Historical referenced sanitized objects remain private and retained after removal/supersession.
- Existing Setup Programs/My Programs gain a specific public-details link for authorized owned active programs; catalog edit/activation/quota/applicant permissions stay unchanged. Public program profile projection returns `{short_description,description,photos:[{id,src,alt_text,caption}]}` from the published revision or null. Parent integrates shared routes/catalog/navigation/public program projection to prevent sibling writes.

