## Context

The founder's 2026-10-27 implementation handoff supersedes the older planning-only scope and contradictory three-choice guidance below. Implement the combined official ICAT application/NOA, nullable intake facts, two active preferences, private staged printing and Registrar quick-copy in `system/`. Public activation, optional-photo upload engineering, physical-policy changes and the separate Folio repair remain independently gated.

### Source evidence

- Official PDF: https://drive.google.com/file/d/1GzD4GPPazuG-68Mk3c4rWG4oVTrTcCUY/view . Download: https://tinyurl.com/iCATform . Inspected text, PDF metadata and raster on 2026-10-26: 408,290 bytes; SHA-256 `e94b8f71349ac582359c317d49f8036d695c1c416dfa88fab3457c97b8d9161d`; one Letter page, 612 × 792 pt = 215.9 × 279.4 mm. Source is already text-searchable, not a scanned form requiring OCR. Conversion to editable Word is a separate authoring job; no conversion fidelity has been proved.
- Announcement: https://www.facebook.com/61566001350719/posts/122222039204533378/ . Announces second semester AY 2026–2027, beginning October 27, 2026, across seven campuses; lists application form, Form 138/SF9 or transferee Certificate of Grades, Good Moral, PSA birth certificate and two identical passport-size white-background/name-tag photos. It does not prove every extra credential detail in existing seeds.
- Official art: Form 1a occupies the larger upper portion; Form 1b is below the cut line. Preserve uneven widths/placement and repeated letterheads/logos; do not normalize into equal halves, move a cut line, redraw simplified boxes or stretch to A4/Folio.
- Form 1b includes literal `APPLICATION NUMBER: ICAT-MC2025-` and an APPROVED statement. These are evidence of the specimen, not proof of current Tagudin numbering or acceptance.
- The existing Result Sheet source was separately investigated by PrintingBleedReviewer in this session: two repeated result slips on one Folio sheet, raw history wrapping and DejaVu substitution contribute to overflow. Isolated compatible fonts fixed only compact examples; verbose/long-name cases still overflowed. Removing spacers caused overlaps in some trials. That report is diagnostic evidence, not a universal one-page fix or permission to alter branding.

### Current reusable seams and corrections

| Existing seam | Evidence / integration consequence |
|---|---|
| `system/app/Models/Foundation/Institution.php` and `Admission/Queries/IntakeCatalogQuery.php` | Institution exposes campus identity; program query is institution-scoped and admission-offered. Derive primary campus here, not from posted text. No multi-campus engine exists by implication. |
| `Admission/Support/ApplicantReference.php` | Explicit regexes parse AY/APP/NOA legacy and numeric forms. Earlier claim that arbitrary ICAT-TC references already resolve was incorrect. Preserve canonical references until a complete numbering/lookup contract is approved. |
| `Reports/Services/AdmissionSlipPrintService.php` | Current applicant QR pass renders builder/HTML; unsupported sources return 422. A DOCX form is not made live merely by uploading a DOCX or adding a macro. Preserve the QR pass and add the official form through the registered office-document pipeline. |
| `DocumentTemplate/DocumentSurfaceRegistry.php` | Existing report surface catalog and scoped authoring. Proposed new student-grain surface `icat_application_form` joins this registry; it is not a new builder, queue or result-release type. |
| `DocumentTemplate/Services/DynamicAssetResolutionService.php` | Existing center-crop/resample/fallback helper. Not a complete applicant uploader, not an orientation/compression/face-safe guarantee; default 2-inch square is not authority for the official passport frame. |
| `Support/Media/{ImageProcessor,ImagePolicy}.php` | Bounded decode, JPEG EXIF orientation, re-encode, fit/crop primitives exist. Evidence of reusable primitives, not approval for broad file types or proof a given derivative preserves a name tag. |
| `database/seeders/IntakeRequirementSeeder.php` | Current defaults set both online controls false and valid_id_copy inactive/nonmandatory. Existing rows preserve staff choices; a rerun is not a live toggle. `AdmissionDocumentDemoSeeder` explicitly enables Form 138 for its demo and is not a production default. |
| `Setup/Actions/SetDocumentRequirementActive.php` | Version-checked GF-21 Action creates successor policy revisions. Never imitate the earlier direct Tinker update of every historical policy. Audit/repair any affected local history separately, with evidence and approval. |

No database, active template or public runtime was changed during this planning cut. Earlier local `nexiam` mutations do not prove a change to the HTTPS document-demo clone. No `AdmissionDocumentWorkflow::activeRequirements()` method was established; earlier claimed use of it must not become a dependency.

## Goals / Non-Goals

**Goals:** exact official-artwork fidelity, optional print/paper alternatives, native input parity, truthful permit states, Tagudin-only authority, secure optional photo binding, readable single-page Letter output, minimal authorized clearance copy assistance.

**Non-Goals:** result-sheet repair, campus tenancy, SIS integration, general form builder, relaxed acceptance or mandatory-original surrender policy, new SMS service, instant auto-assignment on Submit, express-registration validation changes, public deployment.

## Decisions

### 1. Preserve the institution's layout; isolate data and workflow

Use one code-owned form context (proposed name `IcatApplicationFormContext`) consumed by existing Word analyzer/filler/converter/office-document artifacts. It has four independently attributable inputs: saved applicant facts, actual Registrar receipt facts, current applicant-visible published schedule, and approved source-template revision. Surface bindings must be available consistently in authoring sample, analysis, preview and final generation.

Prefer an exact official-artwork background with fixed text/image overlays if a small synthetic Word proof shows stable positions, real selectable data text and no clipping through LibreOffice. Reusing actual PDF artwork preserves the awkward source geometry without a hand-redrawn approximation. Alternative: editable Word reconstruction only after a source differential proves fidelity. No HTML fallback masquerading as a Word preview; no ODT promise without separate evidence. Original PDF is immutable. Pin source/derived hashes and provenance on activation; late source replacement invalidates old preview readiness.

Create `icat_application_form` in the existing student-grain document registry rather than replacing `admission_slip`, which also serves the QR pass. The official form is application/permit output, not a result release: no `result_printed_at`, clearance completion or enrollment side effects. Reuse existing office-document jobs and private artifact endpoints; do not introduce another generic rendering framework.

### 2. Tagudin is processing scope, not a selectable promise

Display “Applying to ISPSC – Tagudin Campus” and explain programs below belong to this campus. Derive the primary campus on the server and reject contradictory forged requests. The founder-requested `campus_preference_1` column stores the trusted Tagudin snapshot; it is not an editable processing-campus authority.

Second-campus preference is nullable informational data: stable code from the verified seven-name list, excluding the primary campus, plus a label snapshot for documents. Verified names are separate `Main Campus` and `Candon`; do not merge them. Print Tagudin as 1 and the optional alternate as 2. This neither submits to that campus nor grants score-transfer, quota, schedule or office access. Keep programs within current `IntakeCatalogQuery` scope. Future operational multicampus support requires an explicit tenant/campus authorization and resource design; unlocking a dropdown alone will not implement it.

### 3. Field contract and complete native-channel parity

Use the founder-requested nullable typed columns on `admission_attempts` and `applicant_identities`: identity values represent current supplied personal facts, while each attempt preserves its application snapshot. Keep correction synchronization explicit; rendering must not fill unknown historical attempt values from a later identity record. No historical backfill. Public Submit, staff Create, correction/resubmit, authorized accepted amendment and staged imports share validation; existing locks remain.

| Source field/instruction | Planned value and safe behavior |
|---|---|
| Last / First / Middle name | Existing identity; preserve suffix correctly without squeezing it into another person's middle name. No ASCII-only normalization. |
| Age; separate DOB Month/Date/Year | Derive age at the recorded application date in Asia/Manila; never a drifting age at every reprint. Use real validated DOB; leap-day boundary test. |
| Sex Male/Female boxes | Reuse existing validated fact; map only matching explicit value; do not invent a new option or coerce unknown. |
| LRN No. | Nullable 12-digit string, preserving leading zero; format validation is not external LRN verification. No new global identity/unique constraint without evidence. |
| Place of Birth | Native text distinct from current address; never infer from permanent address. |
| Permanent Address (if not same as birthplace) | Use existing address display contract; no silent equivalence to birthplace or concatenated guessed subdivisions. |
| Email twice; Contact No. | Same verified/current saved contact projected into both email locations, no second competing email field. Missing contact stays blank; no-phone applicants not forced to invent one. |
| Citizenship / Religion | Editable Filipino prefill for a new form, reviewed by submitting; never backfill history or silently overwrite existing values. Religion remains optional, not an eligibility prerequisite. |
| Member of Cultural Minority / If yes specify | Do not assume identical semantics to native IP status. Collection/mapping policy gate; retain null/prefer-not-to-disclose, leave binary boxes unchecked rather than imply No. Group specification optional, no inferred tribe. 4Ps/PWD/solo-parent remain existing optional declarations, not extra fields printed on this form. |
| Current SHS or graduate school full name | Exact full school name; helper “Write the full official school name. Do not abbreviate.” Suggestions can help but cannot silently replace existing free text or invent an expansion. No school_short binding on this form. |
| SHS Address / Month-Year of Completion | Distinct school address and month-year, not applicant address or just graduation year; no fabricated day. School chosen does not authorize an unverified address fill. |
| High School Graduate/Transferee: School Last Attended / address / Month-Year Attended | Distinct prior-school facts, not a blind copy of SHS section. Exact branch mapping gate for graduates/transferees/ALS; blank unsupported facts with completion guidance, not falsely “100% filled.” |
| Campus choices 1/2 | Primary derived Tagudin; optional alternate metadata. |
| Course choices 1/2 | Exactly two active program codes. Preserve historical third-choice data read-only; retire third-choice writes/inputs and exclude them from current quota-demand totals. |
| Received by / Date / staff Application Number | Actual authorized receipt event if recorded; not print requester/current date, not inferred from acceptance. Missing receipt facts remain blank. |
| Applicant signature / Testing Personnel | Preserve physical signing lines. No fabricated signatures or e-signatures; printed names only from authorized recorded facts and approved layout. |
### 4. Simple two-choice validation and standard FormRequest enforcement

Keep validation simple, idiomatic Laravel without creating heavy or ad-hoc "gate" abstractions:

1. **Public Intake (`SubmitAdmissionRequest`):**
   * `program_preference_1`: `['required', 'string', 'exists:programs,code']`
   * `program_preference_2`: `['required', 'string', 'exists:programs,code', 'different:program_preference_1']`
   * `program_preference_3`: Removed.
   * `strand`: `['required', 'string', 'max:255']`

2. **Registrar Staff Entry (`StoreAdminAdmissionRequest`):**
   * `program_preference_1`: `['required', 'string', 'exists:programs,code']`
   * `program_preference_2`: `['required', 'string', 'exists:programs,code', 'different:program_preference_1']`
   * `program_preference_3`: Removed.
   * `strand`: `['required', 'string', 'max:255']`

3. **Registrar Acceptance (`AcceptAdmissionAttemptEvaluator`):**
   * Simple, direct check in the existing evaluator: ensure `$attempt->strand`, `$attempt->program_preference_1_code`, and `$attempt->program_preference_2_code` are non-empty before permitting acceptance. If any are missing, return a standard validation message.
   * No custom gate subsystem, no separate preflight widget engine, and no complex state machinery.

### 4. Registrar acceptance and publication are independent gates

| Current authoritative state | Early combined application copy | Schedule-complete Form 1b |
|---|---|---|
| Submitted / pending / correction requested | Own saved application facts; staff and schedule fields blank absent real facts; lower portion visibly “NOT VALID — application awaiting Registrar acceptance” | Unavailable; no apparent exam approval |
| Registrar accepted; unassigned or tentative/draft allocation | Same sheet; approval fact may be valid but lower portion clearly “Awaiting published examination schedule”; no tentative dates/rooms/times | Unavailable |
| Accepted + active own assignment + current applicant-visible published schedule | Updated combined sheet using exact published schedule | Available |
| Publication withdrawn, assignment removed, cancellation or superseded assignment | Guidance explains current state; historical downloads remain historical, not current permits | No new current permit from stale facts |
| Physical paper already issued | Portal/current institutional guidance supplies details for handwriting | No mandatory reprint |

Submission alone never accepts. Accepted applicants alone reach scheduling eligibility; document arrival may be asynchronous and Registrar decides under existing policy. Do not impose all-mandatory-clearance verification at the initial acceptance gate. Acceptance is not admission clearance, enrollment or an irrevocable physical-document commitment. No invented administrative motives or compulsory surrender instructions.

The source includes an unconditional APPROVED sentence. Therefore an early derivative MUST clearly void/mask that approval in the NOA region, not merely leave schedule boxes blank or add a tiny portal disclaimer. Recommended treatment is a prominent NOA-only invalidity annotation over the untouched source background, with annotation placement approved against the artwork. If annotation is institutionally disallowed, block early full-NOA release until an approved nonvalid rendering is chosen; do not silently release a valid-looking pending NOA or remove the promised early application-copy path.

Do not tick morning/afternoon simply from the start-hour: only exact 08:00–11:00 or 13:00–16:00 Asia/Manila intervals match the printed boxes. Nonstandard actual published times require an approved supplementary exact-time line with no contradictory standard tick; if the supplied page has no space, show exact timing in the portal and hold that template variant for layout approval, never repaginate or overwrite the printed standard without approval. Preserve the report-one-hour-before instruction; derived reporting time must use current institutional rule, not a newly hardcoded policy engine. Late-arrival sentence remains institutional text, never automatic scheduling entitlement.

### 5. Numbering, private artifacts, concurrency and audit

The founder approves `ICAT-TC2026-XXXXX` on the official derivative and masking the specimen's fixed `MC2025` prefix. Reuse the existing application sequence; do not allocate another number or migrate canonical reference/QR/login identity. The original PDF remains immutable. Both printed parts use the same official number. The canonical application reference remains authoritative for lookup.

At request, resolve fresh own-attempt or authorized institution/cycle staff scope through GF-21. Never authorize by URL reference, asset ID or possession of a PDF filename. Reuse existing confirmation ownership rather than reference-only public download. A form-context fingerprint includes attempt version, accepted/receipt facts, template checksum, schedule publication/assignment identity and selected clean photo revision. Snapshot in a short read-consistent domain operation; render outside long locks. At artifact delivery recheck authorization and current eligibility/fingerprint; stale queued work cannot become a current permit. Completed historical artifacts stay immutable, separately marked historical under retention authority. Same authorized artifact request/fingerprint reuses existing receipt where supported; changed source creates a successor, not duplicate business decisions. Map exact domain audit events and safe failure codes before coding; no sensitive answers in generic logs or Xiam context.

### 6. Optional photo: reuse document ownership; do not crop away identity

The passport-photo requirement remains a physical/evidence meaning, not mandatory online upload. Production defaults for Allow online submission and Show optional upload on Apply stay false, including for a new photo-purpose binding; staff may later explicitly opt in with existing audited policy controls. No reset/reseed to change live settings. Turning controls off stops new upload affordances/actions prospectively, preserves authorized existing evidence/history and provides fallback instructions.

When enabled, use the existing same-attempt photo-document submission lineage, not a new public avatar endpoint or arbitrary local file path. Require a code-owned explicit passport-photo purpose/binding to the existing requirement; do not find it by label or bind any uploaded PDF/ID as a face. Select one current clean eligible raster revision, with explicit applicant preview; pin that revision in generated documents. Staff copy review and physical verification remain separate. No biometric analysis, face database or automated truth claim about white background/recentness/name tag.

Reuse `ImageProcessor` EXIF orientation and bounded sanitizing/resize/re-encode under storage quotas. Reuse the domain's established JPEG/PNG upload contract first; the helper's WebP ability is not permission to widen document endpoints. HEIC and oversized decoded images require an explicit codec/resource decision; do not promise unsupported conversion. Keep normal phone uploads convenient through safe automatic fitting/compression, but byte/pixel/deadline bounds remain mandatory. Set exact output dimensions/quality/byte budget only after frame measurement and runtime proof; no magic 2x2 assumption. Prefer contain-fit preserving face and name tag; optional crop must be previewed/confirmed, not silent center-crop. Strip EXIF/location in the derivative. No external image service.

An absent/failed/pending/disabled photo must never block valid Apply or the early paper route. Render original photo-affix instructions; report processing errors truthfully rather than presenting corrupt bytes as a good photo. Whether an embedded digital photo replaces the institution's two physical photo requirement is an institutional decision, not inferred by successful printing. Sensitive collection, purpose/retention/holds and public activation use existing approved policy, not another invented consent checkbox.

### 7. Surfaces and states, not a new application UI

Preserve existing Apply/Create/Edit layout and field group patterns. Add contextual helpers alongside native controls; no generic form builder (the historical `applicant-form-builder-and-published-questions` proposal is explicitly superseded). Reuse current applicant Home/My Application and exam detail; no new portal milestone. Add contextually named Download application copy / Download updated ICAT form actions and paper-fill instructions in those stages. Keep existing QR-pass/login behavior distinct.

Staff: preserve Document Templates list → Create/Edit → Copy placeholders → Upload/analyze → actual PDF preview and explicit activation. Add official form print from authorized applicant context, not a new private-data lookup by number. Clearance review adds a bounded details/copy affordance in its existing page/dialog grammar, not an independent SIS module. Allow individual full-value copy and explicit selected-row copy of existing permitted fields, in stable labeled order. Exclude IP/religion/4Ps/PWD/solo-parent, internal notes, credentials and confidential scores from generic copy/export. Clipboard denial gives a selectable text fallback and honest feedback; no silent clipboard write on open.

Each path needs loading/queued, ready, empty/unpublished, processing failure, denied, stale/conflict, offline/download-retry states. Reuse existing credential handoff and notifications only; no SMS delivery promise. Never force a second print after schedule publication or imply free campus printing is confirmed.

### 8. Production seed and migration policy

Fresh production baseline: valid_id_copy inactive and both upload flags off. Preserve staff-edited active settings, immutable policies, applicant evidence and history on rerun. Source current production seeder has synthetic institution/cycle codes and a stale 2025–2026 first-semester label; update a reviewed fresh-install configuration for the announced 2026–2027 second semester only after confirming window closing date/timezone and production policy prerequisites. Do not overwrite an active cycle with applicants. No fictional end date or automatic activation from this planning cut.

Earlier session used direct updates on local valid_id_copy policies. Historical policy mutation conflicts with the successor-policy contract. Before any implementation, inventory and record this known local integrity gap; any repair is a separately approved evidence-backed operation, not another bulk rewrite. This plan does not claim the public runtime was changed or historical policies repaired.

### 9. Trace and single-owner interfaces

Local story handles extend existing FR/BR contracts; they are not invented global requirement IDs.

| Story / FR-BR | Legacy disposition and sources | Current target and scope | Acceptance seam |
|---|---|---|---|
| ICAT-S01 native applicant facts; FR-001/002/004, D-086, GF-21/22 | PRESERVE native entry, three prefs and separate portal; `legacy_codebase/application/resources/js/Pages/Applications/Apply.svelte`, `Portal/ApplicationShow.svelte`, `ApplicationController.php` | Existing public/staff/correction/import Actions, requests and queries; own applicant / authorized Registrar; new typed facts, current consent | HTTP submit/read/correct/import parity; no guesses, invalid LRN/campus rejected |
| ICAT-S02 institutional form; FR-001/004, GF-05/21/22, print-quality | PRESERVE print and catalog navigation; REWRITE state/privacy; `Applications/AdmissionSlipSingle.svelte`, `AdmissionSlipBulk.svelte`, `Admin/AdmissionSlipTemplates/{Index,Create,Edit}.svelte`; official PDF controls geometry | Existing document registry, analyzer/filler/converter and private artifacts; proposed scoped `IcatApplicationFormContext` | Real produced PDF, official geometry and permission matrix |
| ICAT-S03 accepted pool/published permit; FR-008–016, GF-21/22 | PRESERVE accepted-slip concept; REWRITE release gates, no legacy role middleware | Existing Registrar accept and Guidance publication/assignment authority, applicant exam projection | pending/accepted/draft/published/stale matrix, no print-triggered mutations |
| ICAT-S04 photo; FR-003/004, BR-026, GF-05/08/19/21 | SPIKE exact derivative layout, REUSE current document lineage; no legacy photo authority inferred | Document Requirements/Files & Storage own bytes, processing, policy/review; this change owns safe form photo binding | own/foreign bytes, same revision both frames, failure optionality, no physical verification |
| ICAT-S05 clearance copy; FR-003/004, BR-026, GF-21/22 | PRESERVE current clearance workbench; no external enrollment | Existing authorized Registrar clearance projection, current fields only | copy accuracy/denial and no extra sensitive projection or enrollment side effect |
| ICAT-S06 seeds | REWRITE fresh-default config only; current seeder behavior is evidence, not authority | Existing production baseline and requirements seed, no shared writes | disposable fresh/rerun defaults and historical preservation |

Before coding, finish the exact route/named-route, request/action, event, lock/idempotency and fixture map from current source. Proposed source seam is not proof it exists. Domain owners: document uploads remain `admission-clearance-boundary-and-workflow-cohesion`; storage remains `files-and-storage-foundation`; fixed statuses remain `fixed-applicant-status-declarations`; publication remains its current examination owner; generic studio modernization remains `universal-sheet-builder-augmentation`. This change owns only this form-specific integration and its typed facts. Do not independently edit these owners' contracts or revive superseded plans.

## Risks / Trade-offs

- Fidelity versus early approved-looking NOA → a conspicuous lower-region invalidity annotation is required; unresolved institutional annotation/numbering treatment blocks activation, not source preservation or safe isolated proofs.
- Paper and active digital intake both have exactly two choices. Historical third-choice values remain read-only; current demand totals count slots 1 and 2.
- Cultural Minority wording and optional applicant-provided group detail → founder-approved for this application; retain the existing response enum for compatibility, do not rewrite historical answers or infer a group, and keep the suggestion list open to custom text.
- Exact official size versus long school names → bounded wrapping and legibility proof; paper completion is preferable to truncation or illegible text.
- Existing image helper center-crops → reuse sanitization but not unsafe framing behavior; preview face/name-tag fit with measured actual boxes.
- Published schedules can change after physical print → current portal is authoritative for subsequent changes, explain old-paper correction; no claim that PDFs can be remotely revoked.
- Existing public/local/demo runtimes differ → bind evidence to actual runtime/database/template hash; never infer deployment from local source edits.
- Future multi-campus support is more than a dropdown → defer new authorization/tenant/resource semantics, keep alternate preference inert.

## Migration Plan

1. Pin original source and inspect current schema, active template/callers, domain permissions, consent and local-history gap without shared writes.
2. Close form meaning/numbering/annotation/collection gates using this plan and institutional evidence; prepare a synthetic layout proof before changing intake.
3. In an isolated database, add nullable facts with no historical backfill; update every writer/reader and keep existing acceptance/clearance behavior.
4. Deliver the official-form context, registered Word surface and early/published request pipeline together, using an inactive derived template until full acceptance.
5. Integrate optional photo lineage under existing off-by-default controls, then scoped quick-copy.
6. Prove current schedule/permission/failure/geometry cases and fresh/rerun seeds; record actual synthetic demos and recreate steps.
7. Only after separate founder authorization, use reviewed additive migrations/template activation/runtime-specific delivery. Preserve old source and issued artifacts; rollback disables the new surface/activation without deleting applicant facts, evidence or history.

## Open Questions / Release Gates

| Gate | Required decision/evidence | Blocks |
|---|---|---|
| G1 numbering | Founder2026-10-27 approves ICAT-TC2026-XXXXX on the derivative using the existing sequence; original PDF and canonical lookup stay unchanged | Conversion/visual and consumer proof required before activation |
| G2 early NOA | Founder2026-10-27 approves conspicuous “Not valid as an exam permit — awaiting schedule publication.” in the lower portion, masking unconditional approval | Conversion/visual proof required before activation |
| G3 physical operations | Required paper submission/signatures/photo equivalence, campus blank-paper availability, partial-document acceptance and late-arrival practice | Institutional instructions/mandatory steps, not existing Registrar authority |
| G4 collection/semantics | Founder-approved Cultural Minority wording/group field; remaining religion/citizenship purpose, retention and institutional access/export policy | Real non-demo collection, mandatory disclosure or declaration-derived obligations remain gated |
| G5 nonstandard time | Founder2026-10-27 bounds the time-area addition to exact session interval and one-hour-before call time; no contradictory standard tick | Conversion/visual proof required for standard and nonstandard intervals |
| G6 photo limits | Measured frame fit/readability, phone formats, numeric bounds/derivative budget, print-use selection/read lease, and approved policy | Photo-to-form embedding, derivatives, non-name-tagged upload instructions and digital equivalence; physical-affix path remains |
| G7 runtime/mapping | Exact current routes/permissions/jobs/schema/fingerprints and seed gates; known local historical-policy integrity disposition | Coding affected seam or real release without evidence |

The plan is actionable for source inventory and isolated proofs; it is not blanket implementation or institutional approval. Unresolved express intake and compulsory printing are explicitly excluded rather than guessed.

## Approved conditional-intake amendment

This founder-approved amendment supersedes earlier optional new-entry school/citizenship/birthplace rules, the unresolved school-branch part of G4, and universal SHS-Strand requiredness for ALS. A later founder decision explicitly approved the Form 1a Cultural Minority wording and optional self-description suggestions; the existing enum/column is retained for compatibility, and historical answers remain unchanged. Optional online photo upload is demo-scoped and separate from form embedding, physical-photo submission and digital equivalence. It does not backfill history or authorize production activation.

- New public, Registrar and import admissions require citizenship and birthplace. Email and religion remain optional; LRN retains nullable twelve-digit-string semantics.
- `applicant_type` remains new/transferee/als. New first-year applicants additionally identify `shs_completion_status` as currently_enrolled or graduated. Both require the existing full `last_school_enrolled`, distinct `shs_school_address`, and native integer `shs_completion_month`/`shs_completion_year`. The date is expected completion for enrolled students and actual completion for graduates; both print in the upper SHS section.
- Transferees require full `last_school_enrolled`, `prior_school_address`, `prior_attended_month`/`prior_attended_year` meaning last attendance, and the existing Previous Course input (`strand`). These print only in the lower prior-school section.
- ALS applicants require `als_provider_name`, `als_provider_address`, `als_completion_month`/`als_completion_year`. SHS Strand is not required and must not be fabricated. ALS facts remain distinct; SHS-only paper sections stay blank pending a separate institutional mapping. All tracks retain exactly two distinct offered program choices.
- The eleven new education fields belong to the attempt, are nullable in storage, and have no historical backfill. Personal identity facts remain current values plus existing attempt snapshots. Month/year pairs never fabricate a day. Inactive-track facts are retained rather than silently cleared when the track changes.
- New-entry requiredness is shared across public/staff/import Actions and standard request validation. Unrelated historical corrections preserve unknowns; changing the education section validates the effective applicable group. Existing authorization, locks, version fencing, audit, consent and scores-only import behavior remain intact. No readiness subsystem or retrospective completeness gate.
- Suggestion entries may carry an explicit optional school address supplied through the authorized managed-list revision workflow. Current name-only seed sources gain no inferred addresses. Selecting an address-bearing school can prefill it, but names/addresses remain editable and unlisted schools valid.
- Bind new school addresses and formatted month/year pairs into measured native writing spans without changing official artwork or using applicant address. Remove Received by, Received Date and Testing Personnel scalar tags, retaining their printed handwriting lines. Keep code-owned pending/published permit validity rather than restoring an unqualified pending APPROVED claim.
- Reserve named empty photo shapes in both official frames, preserving physical-affix instructions when empty. The dedicated synthetic demo may accept one optional digital photo file under its explicit policy, but no path/bytes are resolved into the form; no derivative, auto-nametag, physical-equivalence claim or production opt-in is authorized.

## Implementation reconciliation and verification boundary (2026-10-27)

The approved conditional intake amendment above is implemented in source for the private proof runtime. This implementation is still in final verification, not a completed or public-ready release. New-field storage remains nullable regardless of requiredness on applicable new-entry branches; new-entry requirements do not create a retrospective completeness gate or historical backfill.

The conditional field mapping is now explicit: current SHS students and graduates use the upper SHS school/address and expected/actual completion month/year; transferees use prior-school/address and last-attended month/year in the lower section plus existing Previous Course/Strand; ALS uses separate provider/address/completion month/year and no invented SHS Strand. Email and religion remain optional, sensitive declaration/PNTD behavior is unchanged, and unknown historical fields remain unknown. Track switching preserves inactive-section values. School suggestion addresses are only explicit managed data and remain editable.

The template binding cut removes only three staff-entered scalar bindings (Received by, Received Date and Testing Personnel); physical handwriting rules remain, and code-owned permit validity remains. Empty named photo-fill shapes do not establish an upload or photo-resolution path. Current source checksums and historical-revision distinction are recorded in HANDOFF. No broad reset, public migration, public activation, global formatter or deployment was performed.

Task 10.1–10.5 are implementation-complete. Task 10.6 remains unchecked pending parent-owned final tests, UI/PDF verification, independent review and final acceptance accounting. Earlier partial verifier counts are historical and are not final green evidence.

## Unified email and portal repair

The unified candidate reconciles committed filename/output-guard and applicant-presentation changes with the effective live producer, queue typography, safe failure contract and scalar GWA/SHS behavior. It is not a wholesale replacement from any one mounted source root. Catalog activation, enriched Registrar destination configuration, photo print-use and the private CMI successor are excluded.

Email layout uses each original named shape independently: try 7.5pt on one line, then 7pt. Only the upper email may conditionally wrap to two measured lines at 7pt, retaining x=396.07pt, y=188.05pt, width=112.58pt and exact 8.5pt line spacing, and increasing the temporary shape height from 8.5pt to at most 18pt. Real queue PDF metrics showed 17pt insufficient: the two-line glyph bounds ended at y205.85pt, beyond the 17pt box. The 18pt box ends at y206.05pt and leaves 2pt before the original Place of Birth shape at y208.05pt; independent source/image review accepted this bounded candidate pending actual 18pt rendering. The lower email remains one line at its original width 184.58pt. Source template, original rule, other artwork and saved email remain unchanged; exact complete values and layout identity persist through producer, worker and delivery. Real rendered glyph bounds and populated-neighbor clearance gate publication. Unsupported layouts retain recoverable Email address/paper/Registrar guidance.

Applicant Home suppresses only the Application milestone date. My Application retains the complete current checklist and the committed compact student-to-school reminder with a generic Registrar contact fallback; unverified is not a receipt state. My Application exposes the combined copy, Schedule exposes the standalone permit only for the server-owned current complete published assignment, and Exam Day has no duplicate download control. Staff printing retains its existing authority. Refresh and request/render/delivery freshness are part of the same change.


### Published-interval integrity repair — isolated source, 2026-11-01

Task 15 includes the printed conduct guard, not merely a UI warning. Preserve existing scheduling/conduct journeys, GF-21 authorization, scope, locks, receipts and notification semantics. Never join the original scheduled start to a mutable conduct end.

The interval is persisted only in nullable JSON `exam_sessions.published_schedule_snapshot`, independently of notification policy. The exact additive migration is `system/database/migrations/2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table.php`; it adds one nullable JSONB column, with no default, data update or historical backfill. Its down operation drops only that column and is not the source-only rollback procedure. Apply only this explicitly approved migration before activating any candidate writer; retain the additive column on source rollback. Parent publication tooling owns target identity, path/hash binding, coordinated execution and evidence. The implementation agent has not executed it.

Cross-version evidence: all three effective incumbent `ExamNotificationPolicy.php` files are SHA-256 `c8d09d5852951dfb9375a2607d05c25e3b2ff30532bffa2017a88ec80a2a05ec`. Their closed decoder throws on additional JSON keys, so embedding schedule metadata in `notification_policy_snapshot` was rejected before release. Candidate policy decoder is restored to those exact incumbent bytes; notification-policy values and absence remain untouched by Start/Extend/Revert. No metadata-only decoder, recovery shim or extra-key compatibility layer remains. Incumbent code ignores the new separate column; candidate-created schedule/provenance values cannot change its notification-policy interpretation.

`PublishExamSession` captures exact scheduled start/end and session/cycle/institution/publication/revision binding under its existing transaction and locks, separately from its unchanged notification-policy snapshot. Unpublish clears both columns while withdrawing publication. Republish establishes a new interval identity even for unchanged times. An authorized unstarted scheduled-end extension revises a valid existing schedule entry in place; live expected-end extension is conduct-only. `RevertStartedExamSession` resolves before mutating conduct state and restores the exact captured end; existing guards, locks, versions and no-conduct-evidence prohibition remain.

`PublishedExamInterval` is shared by ICAT eligibility/context and applicant Schedule scheduled props. It validates scope, publication binding, revisions, exact current start, chronology and (when unstarted) end correspondence. Its identity participates in the current-output fingerprint. Request/render/delivery freshness and immutable historical pins remain enforced. Actual `started_at`, `effective_end_at` and `closed_at` remain conduct facts. A published 08–11 permit remains 08–11 after 07–10 conduct or after reversal of a different conduct duration.

Legacy limitations and cutover:
- An unstarted published row with a null schedule column may use its still-authoritative current ordered interval read-only. Before new Start can overwrite its end, the existing locked operation captures those known facts with explicit `pre_conduct_current_interval` provenance, capture time/version and current publication/scope. Unknown original publication version stays null; no original approval/history is invented.
- Already-started/completed legacy rows with no authoritative interval remain held: no end inferred from duration/current conduct, applicant permit unavailable, Guidance confirmation shown. Combined/staff copies remain printable with blank schedule and a truthful confirm-published-times invalidity statement, not awaiting publication.
- When legacy reversal uses its existing bounded operational-duration fallback, it writes a separate-column `provenance_unavailable` hold bound to current publication/scope, with no invented start/end. Clearing `started_at` cannot promote the reconstructed end to authoritative. Extend retains the hold. Only ordinary Unpublish→explicit current schedule Edit→fresh Publish establishes new authority.
- Existing authoritative or non-null malformed/unavailable metadata is never replaced by opportunistic Start capture. SQL null means absence, not a synthetic malformed-marker state. Malformed/scoped/revision-mismatched entries fail closed.

Writer audit: Publish/Start/Extend/Revert own the separate schedule column; Unpublish clears it. Draft update changes current schedule/notification overrides only in draft. Dedicated notice-bridge policy preparation no longer has access to schedule metadata; its existing fixture/generation guards remain. Practice warp leaves metadata intact and a changed start fails resolver freshness. Direct-assessment completed-session creation has no publication authority. No additional ordinary effective-end reversal writer required changes.

Focused regressions cover publication rollback and exact policy preservation, early conduct, different-duration reversal, repeated-publication freshness, known-legacy pre-conduct capture, unknown-legacy hold and fresh-publication recovery, scheduled/live extensions, and scope/chronology/malformed values. Source is isolated; parent-owned execution and compiled UI/PDF acceptance remain open. No live operation, catalog/photo/CMI activation, historical rewrite, reset or reseed is authorized. Shared release HANDOFF/master checkpoint remain parent-owned.


Interval identity is semantic, not JSON serialization order: after validation, hash an explicitly ordered field projection containing schema/state/provenance, scope, publication/schedule/capture bindings and UTC-canonical start/end instants. Ignore unknown irrelevant metadata. PostgreSQL JSONB key reordering cannot change freshness identity; real interval/revision changes do. Regressions cover reversed associative key order plus extra fields and independent end/revision negative controls for publication and pre-conduct captures. Parent execution pending.
