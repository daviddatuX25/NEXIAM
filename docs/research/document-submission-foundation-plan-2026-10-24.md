# Document submission and private-file foundation plan

Status: founder-approved product direction with final technical planning decisions, 2026-10-24. Founder accepted the Files & Storage recommendations and requested administrator-controlled ceilings, reusable module seams and a separate bottom-of-application Documents & Attachments section. This approves planning direction, not dependency installation, schema changes, application implementation, account/seed/reset or activation. This durable decision/handoff note does not replace the owning OpenSpec specifications.

## 0. Final decision register — founder confirmation

### Three separate modules; composed applicant experience

1. **Application Form** remains the direct form-js staff-authoring workspace, with native NEXIAM question rendering and immutable published answer references. No upload question or second question editor is added.
2. **Document Requirements** retains its own list/Create/Edit, applicability, upload policy, submission/review Actions and evidence satisfaction. Existing clearance/document OpenSpec remains its implementation owner.
3. **Files & Storage** is the separately scoped reusable infrastructure/operations module: private byte containment, asset metadata, usage/reservations, authorized inventory, export/destruction execution and backup health. It does not own admission semantics. Cross-domain implementation needs a dedicated approved OpenSpec before code; no second file store inside the form builder.

Applicant composition order is existing core application sections -> Applicant declarations (when published) -> **Documents & Attachments** (document-owned projection, when relevant) -> existing privacy/consent and Submit. This preserves the existing form styling, core field order and consent authority. The same requirement/submission appears in My Application after submission. The staff builder's Preview composes the native document section via that projection; editor schema cannot create or redefine it. A navigation link may open Document Requirements, but saving/publishing questions cannot save/publish requirement policy.

This is a single composed page, not a merger of module data/permissions. Bottom-section placement is the document-side integration decision to propagate into the form-side D2/D7 and HANDOFF; those existing formal artifacts are not silently edited here.

### Supported upload formats — selected initial policy

Initial applicant evidence allowlist: **PDF (`application/pdf`), JPEG (`image/jpeg`, `.jpg`/`.jpeg`) and PNG (`image/png`)**. Each requirement may permit a narrower subset. The backend's actual-content/parser validation is authoritative; browser `accept` filters and uploader-library support are not enforcement.

Do not initially accept SVG, HTML, executable files, archives, Office documents, video, animated/multipage image formats or encrypted/password-protected PDFs. HEIC/HEIF is not silently supported: offer an actionable export-to-JPEG/PDF instruction until a bounded, isolated conversion path is explicitly approved and exercised. The reusable storage module is not permanently limited to three formats; other owning domains register separately reviewed format/processor policies, never an unrestricted 'allow any' toggle.

Keep exact original bytes private and immutable. Thumbnails/rotations are derived views with provenance; client preprocessing is not evidence authentication. Set finite deployment byte/page/pixel/file-count/time/concurrency limits and draft/attempt aggregate ceilings before enabling uploads; requirement settings cannot exceed the platform processing policy. Actual numeric deployment values require the selected-runtime resource/processor proof, not illustrative UI numbers.

### Administrator-controlled storage ceilings

An explicitly authorized administrator can view measured capacity and configure the application-managed storage ceiling, per-office budgets, warning threshold and bounded upload/temporary/export policies. Summary visibility does not imply quota-edit permission. Show measured filesystem availability/headroom, configured limit, used bytes, active reserved bytes, scope and last measurement distinctly. UI configuration does not resize a Docker volume or create physical disk space.

- Enforce all applicable institution/application/office/resource limits, plus physical safety headroom; none can be overridden by a larger lower-level setting. Preserve space for logs, DB/runtime needs and processing.
- Reserve capacity atomically before intake; reconcile actual bytes on finalization. Concurrent uploads cannot each consume the same remaining quota. Release reservations on terminal failure, cancellation or expiry through idempotent recovery; committed bytes remain accounted until actually destroyed.
- Account for quarantined and superseded originals, previews, temporary processing and exports. Reserve bounded derivative/output capacity before work. Shared assets have one accountable owner or explicit shared/system allocation, not duplicate charges.
- Lowering a ceiling below used/reserved bytes enters an explicit over-budget state and blocks new growth; it never erases existing evidence. Raising an application limit cannot bypass physical-headroom refusal.
- Audit quota changes with optimistic version and fresh scope checks; expose current blocking reason without leaking another office's confidential metadata. Ordinary office staff may view permitted budgets but cannot raise their own limits without an explicit grant.
- Storage-full refusal is distinct from optional-upload requirements. Optional file failure does not silently become an intake requirement; a genuinely mandatory file failure blocks only its approved action and preserves draft inputs. Reads, correction/recovery and safe cleanup remain available according to existing authority.

### Reusability and future APIs

Build a Laravel modular-monolith module first, using existing Flysystem; do not create a microservice, public storage API, generic repository framework or multi-application tenancy now.

Expose a small internal interface for staging/finalizing immutable assets, authorized delivery, usage/reservation queries and lifecycle operations. Callers provide server-resolved owner/resource/scope, approved file policy, operation identity and expected revision—not filesystem paths or browser-chosen authorities. Return opaque asset/revision IDs, explicit processing state and typed failures/receipts. Admission relationship logic stays outside storage tables.

Owner integrations register allowlisted code-owned handlers for authorization, retention/holds, references and classification; untrusted administrators cannot upload executable integration definitions. Keep domain-specific schema, UI and verification in their owner. Separate transport-neutral commands/projections from HTTP/Inertia adapters so a future versioned API can invoke the same behavior rather than duplicating it.

Future external adoption requires explicit client authentication, tenant/application isolation, trusted policy ownership, rate limits, contract versioning and audit decisions. An `application_id` field or opaque file ID alone is not isolation. API extraction/package publication is later scope, not a claimed delivered capability.

### Remaining gates, not design alternatives

Module separation, workspace direction, bottom-section placement, quota-control behavior and initial format allowlist are settled for planning. Outstanding gates are institutional per-document evidence/stage rules, exact access grants, retention/hold/privacy decisions, measured numeric resource limits, dependency compatibility proof, formal owner artifact promotion and isolated acceptance. Portal-first is the recommended implementation sequence; full product scope still includes safely owned pre-application uploads. No implementation or live activation is implied.

## 1. Authority and alignment

Read together:

- Document-session direction: `/tmp/nexiam-document-submission-planning-handoff.md` (temporary local handoff; durable decisions are restated here).
- [Form-side HANDOFF](../../openspec/changes/applicant-form-builder-and-published-questions/HANDOFF.md) and [design](../../openspec/changes/applicant-form-builder-and-published-questions/design.md).
- [Existing verification specification](../../openspec/changes/admission-clearance-boundary-and-workflow-cohesion/specs/admission-requirement-verification/spec.md).
- [Library research](document-upload-storage-library-options-2026-10-24.md).

**Recommended single document owner: `admission-clearance-boundary-and-workflow-cohesion`.** Its existing `admission-requirement-verification` specification owns the checklist, catalog Index/Create/Edit, own-applicant projection, evidence, reconciliation and clearance freeze. `setup-spaces-and-intake-requirements` supplies original catalog evidence, not a competing upload queue. `system-wide-table-and-control-modernization` owns shared action/status presentation; it does not decide evidence or upload policy. The form change owns question authoring, publication and answer receipts only.

Before implementation, explicitly amend the document owner's proposal/design/spec/tasks: present applicant read-only clauses are not upload permission, and current physical-only satisfaction rules do not authorize digital-only clearance. These formal artifact revisions require review/confirmation; none is silently made by this research note. Any eventual cross-domain file-management expansion needs its own explicit promoted scope/ownership, not blanket authority from a document feature.

Session `01a16c33-dd82-7079-8c70-783aa150faa3` was read through the archive. This does not live-notify the parallel session. Handoff files are the coordination seam; serialize shared Apply/My Application/controller/route edits under one integration owner.

## 2. Existing source and non-negotiable distinctions

- [Filesystem configuration](../../system/config/filesystems.php): `local` points at `storage/app/private`; `sensitive` at `storage/app/sensitive`; `public` is separately URL-addressable. Sensitive document bytes must not use the public disk or public symlink.
- [Compose](../../system/compose.yaml): app and queue mount named `app_storage`; public runtime storage is separately identified in the [inspection handoff](../../openspec/changes/private-local-runtime-inspection/HANDOFF.md). Source checkout storage and the served runtime volume must not be confused.
- [Checklist initialization](../../system/app/Admission/Actions/EnsureAttemptRequirementChecklist.php) freezes labels/kinds/mandatory flags into an attempt set. Extend this with exact policy-source revision provenance; do not read mutable catalog policy to reinterpret old attempts. The existing constant `catalog_version = 1` is insufficient provenance for new policy revisions.
- [Requirement form](../../system/resources/js/Pages/Setup/Requirements/RequirementForm.svelte) preserves list/Create/Edit and live page-sheet preview.
- [GF-08 file intake](../greenfield-foundation/08-security-privacy-and-audit-contract.md) requires bounded content validation, private quarantine, random names/checksums and processing limits. D-UPLOAD-01 remains a decision gate.
- [GF-05 lifecycle](../greenfield-foundation/05-domain-model-and-data-lifecycle.md) and [GF-19 persistence](../greenfield-foundation/19-schema-constraint-and-migration-catalog.md) already name conditional `ApplicationDocument` scope. Reconcile that concept rather than establishing a competing generic document domain.

Do not repeat earlier brainstorming as approved fact: no automatic hybrid default; `not_checked` is not Missing; upload is not inspection; `documents_view` is a projected flag, not an independently established GF-21 capability; no blanket law requiring every document's physical original was established. Determine designated PublicPolicy coverage; do not invent an extra consent checkbox. Local/private storage is not evidence of encryption at rest.

## 3. Module ownership and narrow interfaces

| Module | Owns | Must not own |
|---|---|---|
| Published questions | Stable field/choice IDs, publication, typed answer receipts/corrections | Files, requirement rules or inspection |
| Application composition | Existing public layout and placement of supplied sections | Hidden document mutations on form publish |
| Document Requirements | Applicability, upload toggle/stages/deadlines, frozen policy, submissions, review, final evidence satisfaction | Another question editor or arbitrary form-js upload question |
| File containment | Private bytes, immutable asset metadata, quarantine/processing, scoped delivery, retention execution | Admission decisions or a bypass around owner authorization |
| Later file management | Authorized inventory, export requests and destruction requests across admitted asset families | Unrestricted filesystem browser or direct generic delete |

Proposed logical seams, not existing symbols:

1. PublishedQuestionCatalog / ApplicationAnswerFacts: consume the form handoff's scoped stable identities and effective pinned answer receipts, never labels, unpublished drafts or unvalidated browser facts.
2. DocumentSubmissionProjection: input caller surface plus authorized attempt or bounded draft context; output applicability, frozen requirement/policy identity, availability/reason, required-by, permitted actions, processing/review/physical/satisfaction facts. UI does not infer deadlines or rights from status strings.
3. Initiate/finalize/replace submission Actions: server-resolved owner, exact item/policy/revision and operation receipt; no client-supplied disk/path authority.
4. Review submission and record required inspection Actions: fresh exact authority and explicit evidence basis. Review pins the exact clean revision; physical original/container evidence remains separate.
5. Deliver/export/request destruction: owner-specific authorization and lifecycle decisions before shared byte operations. Central listing never expands access.

Do not build a speculative framework of interchangeable providers. Start with the existing Laravel filesystem implementation and a narrow document-owned lifecycle; extract genuinely shared behavior only where existing asset families prove common invariants.

## 4. Requirement policy—not two overloaded flags

Define these independently before choosing exact enums/columns:

- Is online submission enabled for this requirement?
- At which stable milestone does uploading become available?
- Is an upload required, and by which real milestone?
- Which evidence basis ultimately satisfies this requirement?
- Is final satisfaction mandatory for clearance?
- Which typed published-answer conditions make it applicable?

A mandatory paper requirement can have an optional online advance copy. A folder/envelope remains a physical container. An upload required during entry is not a universal intake rule. Existing definitions preserve their behavior unless explicitly and prospectively changed.

Catalog changes apply prospectively; reviewed successor reconciliation handles existing attempts. Freeze policy and exact version provenance with the applicable set. Distinguish catalog disablement from operational suspension: stopping new uploads must not delete files, silently waive obligations or invalidate existing physical evidence.

## 5. Private storage and evidence model

Recommended shape: PostgreSQL stores ownership, immutable revision metadata, provenance, processing/review receipts and lifecycle state; durable private local storage stores original bytes and derived previews. Do not embed ordinary document files as database/base64 columns. Do not expose storage paths in applicant-facing payloads.

A document submission is one logical immutable revision with one or more child files (e.g. front/back or multiple pages). It references the frozen item and preserves supersession. Each asset records private disk/object ID, immutable byte identity/checksum, detected MIME/size, server-resolved uploader, processing version/outcome and lifecycle classification. Review/inspection receipts point at exact evidence, not 'latest file'. A checksum proves byte identity, not authenticity.

Processing: bounded authorized receipt -> private staging/quarantine -> validation and scan -> safe derivative availability -> authorized digital review. Uploading, scanning and rendering occur outside long admission DB locks. Short finalization transactions bind ownership/current revision and audit, with durable after-commit work and orphan recovery. Scanner outage/timeout remains pending/failed and non-previewable, never implicitly clean.

Require checked successful durable persistence before a received/bound asset becomes authoritative: validate write results and byte identity/readback or an equivalent integrity guarantee, with explicit failure receipts/recovery. Existing disks use `throw=false`; reuse alone does not establish this guarantee. Clearance confirmation must persist an exact evidence vector of policy/applicability/set/item/submission/review/physical-attestation revisions as relevant, not just a document-completeness boolean.

Set exact byte/file/page/pixel/time limits, replacement-history and aggregate quotas, concurrency reservations, rate limits and disk-pressure refusal before activation. Use random internal filenames and safe display filenames; do not permit arbitrary remote URL ingestion. Protect original bytes from preview transforms. No public scanner/OCR/AI disclosure by default.

### State dimensions

| Dimension | Illustrative states; final enums require specification |
|---|---|
| Receipt/transport | No submission, uploading, interrupted/failed, received |
| Processing | Quarantined, clean, blocked, processing failed |
| Digital review | Not reviewed, acceptable copy, correction required |
| Existing inspection | `not_checked`, `verified`, `deficient`, `missing` |
| Final satisfaction | Derived from exact applicable policy and effective evidence |
| Clearance | Existing ready/confirmed/revoked facts; no new manual pipeline status |

Replacing A with B cannot let A's review certify B. A delayed scan for A updates only A. Replacement of an optional hybrid advance copy does not invalidate independently recorded physical inspection. A digital-only replacement's impact on effective satisfaction must be explicit. All individual/bulk/Accept & verify/walk-in/direct Action paths enforce the same rule. Confirmation and final attachment/replacement serialize on the existing attempt root; ordinary evidence changes after confirmation require approved reopening. Historical evidence is not retroactively given fabricated attestation provenance.

## 6. Application-entry ownership and My Application continuity

Full product includes both surfaces; portal-first is a sequencing recommendation requiring approval, not removal of entry upload scope.

For entry uploads before an attempt exists, specify a bounded server-issued draft owner: institution/cycle/publication/policy references, unguessable session-bound ownership, expiry, quotas and abuse protection. A reference number/name is not ownership. Correlate frontend draft recovery with the server receipt without placing sensitive files/tokens into generic local-storage drafts.

On successful application submission, atomically claim eligible staged draft attachments for the newly created exact attempt/checklist; bind only matching definitions and approved applicability. Binding does not imply security clearance or staff review, and those gates apply independently. DB writes cannot atomically commit filesystem moves: stage stable private objects, commit metadata binding and durable work, and recover failed byte operations. Avoid byte moves/copies inside retried transaction closures. Submission retry/duplicate detection must not attach one draft to another applicant or create duplicate files/applications; an existing application requires its authenticated owner's authority. Store a durable payload-bound submission receipt and provide authorized outcome lookup after an uncertain response; recover exact authorized committed retries before stale/expiry rejection, even after draft expiry. Serialize draft expiry/cleanup with finalization so successfully bound evidence cannot be deleted as abandoned. Publication/catalog/answer changes return recoverable conflicts, retain safe entered data and do not auto-consent. Expired/abandoned drafts have an explicit deletion job and short approved retention.

My Application resumes that same attempt/item/submission lineage; uploading never creates a new application. Applicant read-only answers remain read-only; grant only explicit own-document submission Actions, not all staff panel mutation rights.

### Surface/state contract

| State | Application entry | My Application | Staff |
|---|---|---|---|
| Online disabled | Physical instruction, no file input | Same instruction | Inspect physical evidence under existing rights |
| Stage not reached | Availability reason, no misleading enabled control | Stage reason | Read appropriate policy; no override invented |
| Eligible, no file | Choose file/Take photo if approved pre-attempt ownership exists | Choose file/Take photo | No digital receipt; inspection remains independent |
| Uploading | Progress/cancel with no false committed receipt | Same | No premature preview |
| Failed/interrupted | Actionable retry, preserve form values | Retry exact operation where applicable | Separate receipt/processing errors |
| Received/quarantined | Security-check pending | Same authoritative receipt | Non-previewable until safe |
| Clean/review pending | Receipt, no Verified claim | View own safe copy/replace when permitted | View copy; explicit review |
| Digital correction | Approved applicant-safe instruction | Exact request/replacement lineage | Review exact replacement; no auto physical correction |
| Physical verified | Do not infer before application exists | Separate original/item inspection fact | Existing append-only verified receipt |
| Confirmed clearance | Not applicable to a new draft | Readable, ordinary changes locked | Readable; authorized reopening only |

## 7. Conditional applicability

Document-owned rules consume stable published field/choice IDs and effective typed answer receipts, pinned to publication. Unknown/unanswered/disclosure semantics need approved truth tables; no absent answer implies a sensitive status. Reject dangling/type-incompatible references and do not join on editable labels.

An authorized answer correction that changes applicability creates reviewed checklist successor/staleness/reconciliation under the existing root; preserve earlier verified/uploaded evidence and record why obligations changed. Never silently erase a verified item, waive a mandatory obligation or reassign its bytes to a different requirement. Confirmed records require reopening. Actual condition editing/evaluation follows the form foundation seam; it is not implemented by question publication.

## 8. Cards and statuses

Preserve page-sheet/folder identity and current list/Create/Edit. Strengthen at-rest status visibility with existing shared light/dark tokens, explicit text/icon and restrained status spine; do not turn the entire card red or invent 'uninspected = missing'. `Not yet checked` should remain an explicit unchecked/attention state, distinct from recorded Missing/Deficient/Verified. Exact treatment needs compiled both-theme review.

Keep status prominent; place channel/evidence instructions in metadata/content rather than adding multiple header badges. Show, for example, 'Copy received; original not yet checked' when both are true. Mandatory/track/kind are categories, not inspection outcomes.

Upload controls: visible Choose file and optional camera capture, limits before selection, thumbnail/page preview after safe processing, progress/retry and explicit replace/remove semantics. Drag-and-drop is supplementary. Staff View uploaded copy opens an accessible zoom/rotate/page viewer and never selects or verifies evidence. Selection uses checkbox semantics plus a separate visible selected outline; do not make the whole card an accidental verification or bulk-action trigger. Keep 44px management targets and the established primary-action + one overflow pattern; labels, focus and boundaries must work in light/dark, touch, keyboard and forced colors.

## 9. Central file management, export and deletion

One place to manage is an authorized metadata inventory—not one public directory and not one permission to read all files. Proposed filters: owning domain, applicant/attempt, institution/cycle, classification, processing state, current/superseded revision, retained bytes and retention/hold status. Counts, filenames and thumbnails are protected data too.

Start with documents; admit existing images/assets through explicit mappings after each owner's review. Do not mass-migrate OMR, public program photos, signed PDFs or knowledge quarantine into a package collection. Each has different privacy, immutability and purge rules.

- **Export:** scoped request with purpose, immutable selected revision manifest/checksums and limits; background job reauthorizes before materialization and download, excludes unauthorized/quarantined files, uses sanitized archive paths and approved contents, audits output, expires/deletes private export bundles. Freeze selection semantics and report unavailable files; do not silently leak or drop records. Generic report exports/Xiam do not gain document access.
- **Deletion:** distinguish remove from current submission, supersede, revoke visibility, request erasure, retention eligibility and physical destruction. Default preserves referenced history. Legal/institutional holds and clearance/evidence references must be checked. Authorized preview/dry-run lists exact consequences and scope; explicit execution is resumable/idempotent and records per-object failures. Destroy originals, previews, temporary files, derivative/export copies where policy permits; retain approved minimal tombstone/audit provenance, not sensitive file content.
- **Backups/restore:** pair metadata and byte manifests with a coherent recovery point; DB dump alone is insufficient. Protect backup media/keys separately. Define backup expiry, destruction reconciliation, restore replay of deletion/hold decisions, missing/corrupt byte handling and recovery drills. Do not promise immediate erasure from immutable backups or recoverability merely because a Docker volume persists.

No retention period, export-all grant, blanket administrator visibility or at-rest encryption claim is assumed.

### Approved product direction — Files & Storage workspace

Founder approved the institution/office workspace concept and recommendations. Use one **Files & Storage** workspace, with authorized institution overview and office-scoped views using the same underlying projections. Do not build separate office file-manager applications or a raw folder browser. Approval is product-planning direction, not application implementation or activation.

- **Location:** shared staff administration/operations destination; discovery and available scopes follow fresh GF-21 decisions. Exact navigation placement and route remain formal planning work. Applicants upload through their requirement cards, not this staff workspace.
- **Access separation:** institution usage-summary access, file metadata browsing, confidential-byte access, export, hold management and cleanup execution are distinct decisions. An office filter narrows an authorized scope; it never grants it. Academic office totals do not grant access to every program's files.
- **Ownership/accounting:** record the authoritative owning domain/resource and designated accountable office independently from uploader/current viewer. Shared assets have one charged owner or an explicit shared/system grouping; do not count them fully against multiple offices. Original/preview/temporary/export categories must be mutually exclusive for a given physical object; logical references and physical objects are separate counts.
- **Capacity display:** show measured application bytes separately from host-volume free space and any approved application/office quota. A named volume is not a 100 GB allocation. Omit percentage bars when the denominator is unknown. Report inventory coverage and last measurement; unknown/unregistered bytes are not zero.
- **Overview:** authorized per-office usage, accountable/shared-system usage, cleanup candidates, processing failures and backup health. Office view adds authorized domain categories, cycle filters and file metadata. Existing families appear only after owner-specific registration; do not imply full storage coverage on the first document-only integration.
- **Cleanup:** preview candidate objects, held/referenced exclusions and estimated reclaimable bytes, then explicitly confirm an immutable scoped cleanup operation. Reauthorize and recheck holds/references/state at execution under appropriate serialization. A stale preview cannot authorize deletion. Display actual reclaimed bytes and failures; deletion of bytes does not delete applicants, scores or audit history.
- **Accounting labels:** cleanup-eligible, retained, on-hold and unknown are explicit classifications with defined precedence. 'Protected = used - eligible' is not a valid shortcut: policy may be unresolved, references may overlap, and stored versus immediately reclaimable bytes differ.
- **Exports:** **Export storage summary** exports only authorized aggregates; **Export permitted files** uses a separate purpose/scoped manifest and private expiring output. No export right follows automatically from summary visibility.
- **Backup status:** show database backup, file backup and last verified paired restore separately, with observation time/unknown state. A successful DB dump must not make the overall badge Healthy. Ordinary office cleanup never deletes backup media or alters backup schedules.
- **Technology:** retain Laravel/Flysystem private local storage plus domain-owned metadata; use Uppy only when richer upload UX warrants it; do not make Spatie Media Library mandatory merely to obtain this workspace. Storage inventory and domain-authorized lifecycle actions, not a package's media table, supply central management.

**Scope ownership:** document submission and its registered assets remain under the selected clearance/document owner. The institution-wide Files & Storage workspace spans OMR/media/printing/operations, so it requires a separately approved cross-domain OpenSpec scope before implementation. That change will consume existing owner decisions, not take over verification/retention authority. Its exact change identifier is not invented in this recommendation.

**Safe technical defaults:** no public evidence storage, no blanket administrator bypass, no generic delete-folder action, no automatic purge of retained evidence, no default hybrid policy and no forced mass migration. Institution-specific channels, evidence bases, access assignments, retention periods, quota allocations and backup schedules still need explicit approval.

## 10. Trace and acceptance gates

Existing target trace: FR-001/003/004 and FR-028–033 plus GF-05/08/19/21/22, existing owner TRACEABILITY and verification spec. Exact additional upload FR/BR IDs must be resolved rather than invented. Current checklist/card implementation is evidence, not authority to bypass a policy gate. Legacy paths/disposition and existing-file-family evidence are recorded in the inventory appendix below after source review.

| Story | Observable acceptance |
|---|---|
| DOC-POLICY | Editing future policy leaves an active attempt unchanged; explicit reconciliation preserves old evidence |
| DOC-ENTRY | Owned draft upload finalizes to exactly one successful attempt; duplicate/retry/stale publication cannot cross-bind |
| DOC-PORTAL | Own applicant continues same revision lineage without new application or staff inspection permission |
| DOC-REVIEW | Clean copy preview and digital review cannot set physical Verified; reviewing A cannot accept B |
| DOC-FREEZE | Confirmation vs replacement/review yields one consistent outcome; exact authorized replay returns prior receipt |
| DOC-APPLICABILITY | Corrected pinned answer stales/reconciles obligations with history, never silent deletion or auto-waiver |
| FILE-CONTAINMENT | Foreign ID, forged path, unsafe file, scanner outage, quota/disk exhaustion and revoked access fail safely |
| FILE-OPERATIONS | Export/delete honor owner scope, holds, exact manifests, partial failure recovery and backup limitations |
| DOC-UI | Entry/portal/staff show each table state, keyboard and touch actions, both themes, no upload=verified claim |

Future proof uses isolated Compose synthetic data, affected behavior tests and actual compiled browser workflows, plus malicious-file and concurrent lifecycle cases. Restore/drill exercises use a disposable store. This planning session does not run feature tests or claim runtime acceptance.

## 11. Proposed dependency order

1. Resolve institutional channel/evidence/timing/privacy/access/retention policy and formal owner amendments; approve dependencies only after compatibility proof.
2. Reconcile existing asset inventory, durable private storage/quotas/backup contract and minimal document asset/revision lifecycle. This is containment groundwork, not a fake completed upload feature.
3. Prove complete owned-submission -> quarantine -> review -> satisfaction behavior in an isolated runtime; adapt all staff verification entry points.
4. Complete My Application path and shared projection; if portal-first is approved, keep entry upload expressly gated and uncompleted.
5. Complete bounded pre-application draft lifecycle and integrate entry under serialized form/document ownership.
6. Add document-owned answer applicability after published-reference foundation, including correction/reconciliation.
7. Complete document inventory/export/destruction operations and backup/restore evidence before claiming the full requested management scope. Broader asset families join only under explicit owner approval.
8. Separate founder-authorized activation with preservation checks and observed public acceptance. No public migration/install/release is implied.

## 12. Decisions still required

- Per-document permitted evidence bases and whether any digital-only requirement is allowed.
- Upload availability and required-by milestones; whether any file truly blocks initial intake.
- Portal-first sequencing while keeping entry upload in full scope.
- Pre-attempt draft identity/expiry and privacy coverage before collection.
- Exact GF-21 inspect/review/export/destruction access and sensitive-declaration scope.
- Exact numeric byte/page/pixel/time and aggregate ceilings after selected-runtime sizing; scanner/derivative resource envelope, failure and operator ownership. Initial PDF/JPEG/PNG allowlist and per-requirement narrowing are selected in §0.
- Retention/holds/backup expiry, applicant replacement/removal rules and who approves destruction.
- Dependency/version/license acceptance after bounded Composer/frontend proof; exact workspace navigation placement and owner-specific registration of existing asset families. Workspace/module separation and administrator quota-control behavior are selected in §0.

## Evidence integration status

Independent reviewer consultation completed. The reviewer identified three blocking specification omissions, now explicitly addressed in §§5–6: checked durable byte writes, exact clearance evidence pinning, and serialized draft expiry/finalization with durable receipt recovery. Its final recommendation-only assessment was PASS with caveats based on the reported additions, not a second full-file reread or runtime verification. Formal owner amendments and institutional decisions remain unapproved. No formal OpenSpec artifact was edited by this note.

### Library decision recommendation

Use existing Laravel/Flysystem private-local storage and document-owned immutable metadata as the baseline. The [cited comparison](document-upload-storage-library-options-2026-10-24.md) covers:

| Candidate | Proposed disposition |
|---|---|
| Laravel filesystem/Flysystem | Reuse; existing storage abstraction, not a complete evidence lifecycle |
| Spatie Media Library 11.23.10 | Optional only if model associations/conversions justify it; MIT, declared PHP/Laravel constraints fit, but no automatic retention/authz/review guarantees |
| Uppy | Preferred richer uploader candidate; official Svelte package declares Svelte 4/5 support; use approved transport, no Tus/resumability claim without server implementation |
| FilePond | Alternative; published Svelte adapter does not establish Svelte 5 compatibility, so higher integration uncertainty |
| ClamAV | Candidate local processing dependency with signature/resource/skip/error handling to specify; no approved install or authenticity guarantee |

Parent independently retrieved the tagged Spatie manifest and npm Uppy Svelte manifest. Declared dependency compatibility is verified at metadata level only, not by solver/install/build/runtime. Exact pinning/license and processing dependencies remain acceptance gates. Native file inputs remain a valid lower-dependency option for small bounded uploads; changing the widget does not change the server evidence contract.

### Planning verification

Both research notes' final local Markdown links were checked programmatically with no missing targets (foundation note: 21; library note: 2). This is reference integrity, not feature, privacy or runtime acceptance. No application tests/builds are run for this research-only deliverable.

## Appendix A — Source-backed storage and legacy inventory

Read-only inventory found domain-specific storage, not a unified file manager or implemented applicant document-upload pipeline. File bytes are generally outside PostgreSQL; metadata and domain receipts are in PostgreSQL. Knowledge text is an exception: body text is also stored in its version row.

| Existing family | Current containment and reuse boundary |
|---|---|
| Staff avatars, institution logos, room photos | Sanitized raster bytes on public disk; domain metadata and replacement cleanup. Not suitable storage visibility for applicant evidence. |
| Homepage images | Private local bytes with `PublicHomepageMedia` metadata and publication/use-gated public delivery; not a generic applicant attachment. |
| Program photos | Private sensitive-disk bytes, metadata/checksum and published-profile gating; disk name does not itself encrypt bytes. |
| Communication-template assets | Private local DOCX/images with owning-template checks, bounded package inspection and pruning; not applicant documents. |
| OMR captures/templates | Specialized encrypted capture assets, camera expiry/history and separate template-asset versioning; do not migrate their evidence into generic media collections. |
| Generated PDFs/printing | Domain result/print metadata, manifests, authorized audited delivery, some encrypted assets; physical-print receipts remain distinct. |
| Knowledge sources | Versioned body text plus local quarantine text files; no generic binary malware-scanning subsystem. |

Concrete reuse evidence: [MediaStorageLifecycle](../../system/app/Support/Media/MediaStorageLifecycle.php) stages writes with checksum readback, DB transaction/rollback cleanup and displaced-file cleanup; [StageProgramPhoto](../../system/app/Communications/Actions/StageProgramPhoto.php) shows scoped idempotency/asset staging; [StageHomepageImage](../../system/app/Communications/Actions/StageHomepageImage.php) shows image metadata; [template asset ingestion](../../system/app/Notifications/Templates/Actions/StoreCommunicationTemplateDocument.php) supplies format-specific validation, not all-purpose upload approval. Reuse these proven patterns before adding a second convention.

[SensitiveAssetStore](../../system/app/Support/SensitiveAssetStore.php) is specialized and uses current application-key-derived encryption/HMAC, not a general lifecycle registry. Historical-key recovery/rotation must be designed before adopting that encryption pattern for durable documents. Its unchecked write result is not the checked-write pattern required in §5. Source observation is not a claim that a production write failed.

[Makefile](../../system/Makefile) `backup-db` uses `pg_dump`; it does not include the separate application storage volume. This establishes a gap in that command, not proof that no external backup exists. Verify actual selected-runtime backup arrangements before activation; the public runtime volume differs from local `app_storage`.

### Legacy → disposition → requirements → states → owner → proof

| Evidence / disposition | Existing trace and proposed story | Page/state and implementation acceptance |
|---|---|---|
| [Legacy application completion](../../legacy_codebase/application/resources/js/Pages/Applications/Success.svelte) tells applicants to personally submit requirements. [Institutional ground truth](../requirements-gathering/institutional-ground-truth-ispsc-tagudin.md) describes Registrar inspection. PRESERVE physical journey; online submission is NEW scope, not recovered legacy upload behavior. | Existing FR-003/FR-004, BR-026 and CAP-054 establish review/identity/physical verification, not automatic upload authority. DOC-ENTRY / DOC-PORTAL need explicit promoted upload requirements under the selected document owner. | Entry/My Application states in §6; new tests must cover draft ownership, binding, duplicate recovery and continuity. Missing promoted upload FR/BR/authz remains a gate, not a guessed trace ID. |
| Current catalog list/Create/Edit and page-sheet cards. PRESERVE composition/vocabulary; extend policy prospectively. | Existing owner `TRACEABILITY.md` AC-S02/catalog trace and dedicated catalog spec; DOC-POLICY. | Setup conflicts/active state, old-snapshot preservation, exact policy revision and explicit reconciliation. |
| Existing shared checklist and inspection ledger. PRESERVE physical outcomes/history/freeze; add independent digital facts. | Existing verification spec, GF-21/22 and DOC-REVIEW / DOC-FREEZE. | Staff same ledger on both surfaces; every individual/bulk/walk-in verification path; replacement/review/confirmation races and exact evidence vector. |
| Existing domain assets and storage helpers. REUSE validated primitives, do not mass-migrate owners. | GF-08/09/19; REQ-SEC-002 generic upload/import security and D-UPLOAD-01 remain gates. FILE-CONTAINMENT / FILE-OPERATIONS. | Checked writes, private delivery, bounded scans/derivatives, owner-filtered inventory, export/destruction holds and DB-plus-files restore proof. |

The inventory suggested a separate document-submission owner as one architecture option. Integration chooses the existing clearance owner instead: its current specification explicitly already owns both dedicated catalog management and applicant checklist/evidence. This avoids competing catalog/checklist queues. A genuinely cross-domain asset-management expansion remains explicitly scoped rather than being silently authorized through that choice.

## Appendix B — Dependency graph and completion accounting

```mermaid
flowchart TD
    Policy[Institutional policy and formal document-owner amendment] --> Containment[Private containment and evidence lifecycle]
    Containment --> Portal[My Application submission and staff review]
    Containment --> Draft[Bounded pre-application identity and finalization]
    Draft --> Entry[Application-entry integration]
    Form[Published question and answer reference foundation] --> Conditions[Document-owned applicability and correction reconciliation]
    Policy --> Conditions
    Portal --> Operations[Scoped inventory export and hold-aware destruction]
    Containment --> Recovery[Paired metadata and byte backup restore proof]
    Entry --> Acceptance[Integrated isolated acceptance]
    Portal --> Acceptance
    Conditions --> Acceptance
    Operations --> Acceptance
    Recovery --> Acceptance
    Acceptance --> Activation[Separate founder-authorized activation]
```

Portal-first is not approved by this graph; it is a possible delivery sequence only. Full scope remains incomplete until entry, applicability, requested file operations and their acceptance gates are fulfilled. Track foundation specified, implementation verified and activation approved independently.

## Final founder correction — samples and existing printing

Staff may upload an optional **reference/sample document** in Document Requirements Create/Edit, with descriptive guidance, a safe thumbnail and **View sample**. This supplements the existing live card preview; it is not applicant-submitted proof or a generated template preview. Use blank/synthetic/redacted examples only; sample publication requires explicit reviewed visibility and approved audience, not automatic public exposure of an uploaded file. Sample assets follow checked private staging, bounded validation/processing, immutable replacement references, authorized delivery, withdrawal and retention; preserve frozen/history references. Unavailable/loading/failed/withdrawn samples do not hide the requirement's text details or block submission. Original bytes must not be exposed merely because a derivative thumbnail exists.

Guidance already has prepared result documents, active/queued print jobs, printed-state counts and job history in `system/resources/js/Pages/Release/PrintBatch.svelte` (counts458–465, current job467–475, history613–616). Preserve these as the printing authority. Files & Storage registers actual artifact identities/bytes and permitted deep links into that existing surface; it does not add print/retry/mark-printed actions or another queue. A queued/prepared row may have no finished bytes yet and must not be counted as an existing file. Active jobs, prepared/receipt-pinned artifacts and holds constrain cleanup through the printing owner.

Prospective implementation planning packages are now being created separately: `openspec/changes/files-and-storage-foundation/` owns common containment/accounting/refactor; the existing clearance owner receives document-submission companion planning. Form-side authoring remains unchanged; cross-session amendments stay explicitly enumerated, not silently applied.
