## Context

This is the reviewer-led plan for the founder's **smallest coherent cutover**, not implemented behavior. The reviewer integrated separate backend and UI/import inventories, the recovered archive, the six behavior specs and existing kit/scoring/OMR contracts. Research was read-only; no application tests, database queries/mutations, imports, browser runs or qualification were performed for this plan.

Current coupling is deeper than selectors:

- Sheet drafts/versions can own a formal profile and emit `omr_template_item_mappings` during compilation. `ExactTestKitItemMap` reads those rows and initially reconstructs physical position using equal area counts and profile-local numbering. Its result has no intrinsic Booklet item identity.
- Booklet sheet/profile FKs are nullable, but `BookletContractQuery`, saves, keys and finalization still consume sheet-derived areas/options. A renderable empty Booklet is not an independently usable one.
- Studio's 190 `sections[]` are guide blocks, not four Printed sections. Its derived declarations are not stable identity; undo/history and hydration do not preserve independent inventory metadata.
- The paired key-shaded preview is Booklet-owned. Current import is a synchronous upload/validate/materialize/redirect with one error, not durable status/review/retry.
- Existing kit, administration, raw evaluator, source/physical and norm/final-result authorities are reusable. Do not replace them merely because composition ownership moves.

New interface names below are proposed contracts, not claims of existing classes/tables.

## Goals / Non-Goals

**Goals:**

1. Independently useful Answer Sheets, Booklets and Test Setup, joined only by exact kit-owned composition.
2. Preserve current UI, stages, native engine/transport and every genuine recovered guide; add only the controls required by the new ownership.
3. Ship truthful durable import status/review/retry using existing validated restoration machinery.
4. Prove six changed behaviors with targeted tests and one browser journey; test concurrency only at changed transaction boundaries.

**Non-Goals:** cosmetic redesign; new wizard stages; new scoring kernel/formula DSL; broader norm/finalization/report/model/release recovery; new Advanced kit distribution; generic workflow/repair/audit frameworks; historical semantic migration or queue rescue; staff demo/seeder replacement; resetting or replotting real material. Missing official-source and physical-qualification evidence remain separate institutional holds.

## Decisions

### 1. Three independent materials; one composition owner

| Owner | Owns | Does not own |
|---|---|---|
| Answer Sheet | Private source/pages/frame, Printed sections, stable physical locations, printed numbering, literal options, recognition guides and identity | Formal profile, correct keys, scoring rules, norms or operational use |
| Booklet | Intrinsic items/groups/options/content, order, supported forms/Set occurrences and protected keys | Sheet selection, formal profile association or bubble geometry |
| Test Setup | Existing formal profile/subtests/items, raw rules/measures/constructs and separately versioned norm preparation | Physical sheet positions or Booklet identity |
| Test Kit preparation/version | Explicit exact selections, reviewed physical → Booklet/form → formal-item composition, compatibility report, paired preview and sealed binding identity | Authority to rewrite components or waive source/physical/use gates |

Keep separate `TestKitPreparation`, with one open preparation per family. Partial preparation is legitimate saved work, not an incomplete `TestKitVersion`. Sealing copies the complete map into an immutable candidate. Many kits may reuse one exact component version.

Component readiness remains editable → compiled/finalized/approved as applicable, not competing operational activation. Kit candidate rehearsal, selected software acceptance and separately authorized use remain distinct. Existing retirement, revocation, pinned-use and source/physical receipt policies remain binding.

**Norm boundary:** preparation's optional norm-authoring reference stays restricted assembly provenance. Current sealed kit/manifest does not pin a production norm version; do not add a mandatory norm assembly/activation gate. Conversion retains explicit approved applicable norm selection and its existing lineage. A production-kit norm pin would be a separate decision.

### 2. Preserve actual recovered identity; add Printed metadata

The UI inventory verified these native archive locations, not an official scoring profile:

| Printed section | Page | Native labels | Locations | Ordered literal options |
|---|---:|---|---:|---|
| Vocabulary | 1 | `VOCABULARY_Q_1`–`40` | 40 | `A-B`, `A-C`, `A-D`, `B-C`, `B-D`, `C-D` |
| Computation | 2 | `COMPUTATION_Q_1`–`30` | 30 | `A`, `B`, `C`, `D`, `E` |
| Spatial Relations | 2 | `SPATIAL_Q_1`–`20` | 20 | `A`, `B`, `C`, `D` |
| Word Comparison | 2 | `WORD_COMP_Q_1`–`100` | 100 | `S`, `D` |

Guide IDs are a different namespace. For example `LOGIC_P1_Q1_1` targets `VOCABULARY_Q_1`, and `VOCABULARY_P2_Q1_41` targets `COMPUTATION_Q_1`. Some Computation guides still carry `VOCABULARY` area metadata. **Do not group by stale guide prefix, aptitude code or old numeric subtest FK.** Use verified native/display labels, actual page and explicit membership, checked against the current protected snapshot.

Proposed canonical physical inventory, inside the existing authoring save contract:

- `printed_sections`: opaque UID, staff name, display order, expected physical-item UIDs, printed numbering and assigned page UIDs.
- `physical_items`: opaque UID, section/page UID, printed label, ordered literal options and optional placed guide/native-label/transport-position references.
- Existing guide/component/block IDs, native labels, coordinates and source assets remain separate and preserved. One guide targets one physical location; an expected item can be unplaced in a draft. Repeated printed numbers do not collapse identity.
- A section may span assigned pages, but changing its display metadata does not move a guide. Compiled physical inventory has exact page/native/transport identity and existing recognition/identity gates.

Validator/native `declared_inventory` becomes a derived transport projection, not a second identity owner. No new physical location requires a formal AptitudeArea/profile FK. Preserve old sealed rows and their historical fields unchanged.

**Bounded UI:** compact Printed section selector + Manage sections dialog above existing Recognition Mapping plotting controls in `StudioBubblePanel.svelte`, wired through `OmrTemplateStudio.svelte`. No new stage, canvas or layout. Uploaded visible Stage 2 currently uses internal `currentStage===3`; preserve the visible journey.

Persist metadata through `readEditorState`, `applyEditorState`, FormRequest allowlists, save response and hydration. Current derive-from-guides synchronization must not overwrite stable groups or unplaced expected items. Preserve current in-memory undo convention; no cross-reload undo-history feature.

**Destructive change:** `PreviewPrintedSectionChange` is read-only and returns draft/source revision, exact affected physical/guide IDs/pages/options, prospective dependencies and impact digest. Apply through the existing Studio writer with current revision + explicit digest confirmation. Increase count creates unplaced identities, never fake geometry. Reduction/delete/page reassignment cannot silently truncate; existing per-guide/canvas/bulk-delete paths must not orphan physical membership. Cancel/stale confirmation writes nothing. Sealed versions are unaffected.

Show `40/40 recognition guides placed` separately from invalid geometry, actual recognition-test failure, identity/physical qualification and kit mapping. A placed invalid guide remains placed; the count is not `39/40` merely because one is invalid.

### 3. Make Booklet save and finalization genuinely independent

Adapt create, intrinsic contract/workspace, content/key save, Accelerator, copy, Set generation and finalization together. Remove new-work `SelectBookletAnswerSheet` and formal item/sheet-question FK writes; do not just hide its selector.

`IntrinsicBookletInventory` contains stable item UIDs, groups/order/labels, literal option domains, question content and explicit practice/key-required intent. A supported form/Set occurrence references that exact version's intrinsic item and order. An applicable keyed occurrence has exactly one valid literal key; practice/unkeyed intent is explicit. Item UID survives permitted reorder even if row PKs are replaced.

Preserve encrypted content/keys, stored-question and answer-key-only modes, Simple A and explicit Advanced A–D authoring. Add only the item/options controls needed inside the existing workspace. No active-AptitudeArea or silent A–D fallback. Accelerator previews exact intrinsic sequence/options/revision; invalid paste, stale state or denied access cannot partially apply. Finalization checks intrinsic completeness/rights and creates immutable content/form/key hashes without sheet/profile prerequisites.

Ordinary kit composition retains its existing exact finalized Set A policy. The map must validate its occurrence → intrinsic item bijection and formal fixed/permitted-within-subtest order. Preserve any currently supported frozen assigned form/order/key hashes through existing snapshot interfaces; never substitute Set A's key for another assigned form. This change does not expand ordinary kit eligibility into Advanced distribution; unsupported different-form new use remains an explicit existing-contract hold.

### 4. Store exact applicable triple mapping on the kit

`KitCompositionContext` is resolved only from a saved current preparation or exact sealed kit. Proposed Get/Preview/Save composition interfaces carry preparation/composition revisions, exact component version/revision/hash vector, explicit rows/dispositions and idempotency key.

**Approved minimal UI amendment:** keep the existing Test Setup editor unchanged and the independent manual/no-paper authoring/scoring lane owned by session `01a13cb4-13ab-7303-8ee2-41608426ae96`. A preparation-only `omr_enabled` intent/disclosure reveals the existing Sheet/Booklet icon cards and compact bottom Match items rows. Each printed-section row shows saved matched/expected count and one Match/Review action; a responsive dialog chooses intrinsic Booklet section and formal subtest, reviews exact item identities/options and saves against current counters. Avoid paragraphs, internal IDs/hashes or a new page/wizard. Off hides optional controls without deleting selections/maps or changing frozen paper applicability; on never authorizes a kit. Immutable kit paper pins remain required. Shared routes/controllers have one integration owner and the profile/administration/raw-result interfaces remain unchanged.

Each row records:

- Sheet version + physical UID/compiled row, page, native label and immutable transport position.
- Booklet version + exact Set A/occurrence/intrinsic item UID and order.
- Profile version + formal item/subtest, exact ordered options and scored/practice disposition.

Require same institution/provenance and exact owner/version membership, independently unique participating physical/intrinsic/formal targets, compatible options/page/order and applicable response-set equality. Counts, names and local numbers are suggestions only. `A-B` remains one opaque token; no coercion, splitting, fuzzy matching or implicit first item.

Actual printed practice items keep complete unscored identity and no fabricated key. Legitimate nonphysical practice/recorded measures follow source-approved procedures without fake bubbles/Booklet items. Staff cannot waive required response items ad hoc. Identity/calibration/write-in fields are not scored questions. Unknown dispositions block this kit, not independent sheet editing/import.

Selection changes stale prospective map/check/preview. Mapping never alters the sheet to force compatibility. Seal rechecks completeness and the exact vector under lock; map changes require a successor preparation/version, never receipt/result restamping.

Keep the existing `ExactTestKitItemMap` scalar seam for evaluator/acceptance/scoring, but source it solely from verified kit composition. `item_id` remains the formal profile item ID; do not repurpose it as Booklet identity. Remove equal-area-count/local-number inference and sheet-owned map fallback.

### 5. Keep distinct versioned hash domains

Server canonicalization preserves ordered arrays, literal tokens and supported decimal representation while sorting associative keys. Recompute and reject well-formed but wrong digests.

| Identity | Includes | Excludes |
|---|---|---|
| Geometry | Source/reference/transform/frame/pages/modes/identity, physical/native transport identity, options and coordinates | Profile, Booklet, key and score |
| Sheet component | Geometry plus declared printed inventory/metadata and artifact/software identity | Formal scoring association |
| Booklet/form/key | Intrinsic inventory/content/form order and protected key hashes | Sheet/profile FKs |
| Formal scoring | Exact profile/subtests/items/rules/metric graph/procedure/source | Physical geometry; norm-authoring reference remains separately restricted |
| Composition | Exact component vector, complete triples/dispositions | Mutable current/latest defaults |
| Kit material | Kit/owner/provenance, exact components/form/scoring/composition/software | Receipt as a circular input |
| Acceptance | Material/composition plus independent truth/plan/protocol/kernel/worker/current evidence vector | Permission to rewrite components |

Metadata rename/reorder need not move pixels. A remap changes composition/kit acceptance identity, not sheet geometry. Old hashes/receipts retain their original meaning.

### 6. Move paired shading, not intrinsic/recognition previews

Reuse `AnswerSheetKeyPreview.svelte` and `bookletAnswerPreviewModel.js` safeguards on the existing kit page. `TestKitPairedAnswerSheetPreviewQuery` resolves exact saved preparation/revisions or sealed kit/material/composition. No bare Booklet ID, unsaved selection or current/latest fallback.

Require complete compatible mapping and valid applicable keys before shading. Partial/missing-key/incompatible work shows unfilled structure plus actionable issues; never a guessed A. Saved complete draft keys can preview as draft, never acceptance. Practice remains unshaded.

Remove Booklet paired DTO/controller/route/widget only with the working kit replacement. Keep Booklet intrinsic content/key preview, sheet unfilled layout, recognition guides, diagnostics and private physical Shading Guide. The Booklet index currently uses a sheet raster thumbnail from the paired DTO: replace only that dependency with permitted intrinsic/unfilled content or the incumbent metadata fallback, not a hidden pair.

Require fresh kit resource scope **and** independent Booklet key/material authority; question text remains separately protected. Media context binds owner, exact component/map/key/source/page hashes, revisions, purpose and renderer/transform. Authorize before bytes or 304; private/no-store behavior and uploaded-original no-reproduction rules remain. Cache and late-response/image-load generation guards cannot reuse another kit's key or stale selection. GET never saves or selects.

### 7. Preserve recognition transport; resolve physical identity server-side

Do not rewrite OMRChecker, Python or `OmrDetectedItem` wire schema for this cut. Current `detected-item.v1` carries position/area/question/region, not a physical UID; adding producer-only fields would be dropped/rejected by PHP.

Use the existing exact coverage validation against the immutable server request geometry. Store its complete version/page/transport-position → physical UID/native-label lookup. Missing/duplicate/unknown positions or wrong area/question/options fail. Resolve the validated response through that frozen physical lookup, then through kit composition. Position is only a transport address, never an inference of formal identity from profile order/count. Native transport codes remain stable independently of editable printed labels.

Only the physical projector/request construction and map-dependent review/proposal/confirmation adapters change. Preserve existing formal-item/token outputs to `AssessmentRawEvaluator`, detector blindness and observation/review lineage. If a concrete receiver cannot support this exact lookup, stop and scope its narrow two-sided interface change; do not silently accept ambiguity.

### 8. Deliver durable import status and retry without a repair engine

Reuse corrected `OmrBundlePackage::extractAndValidate`, typed asset remapping/scalar-corruption rejection and `ImportAnswerSheetBundle` materialization. Separate inspection/staging/commit only as required. Reuse existing OMR source-ingest/verification queue/status patterns and staff import-review vocabulary, not applicant `ImportBatch` consent/cycle/scoring rules.

Proposed dedicated `AnswerSheetImportOperation` contains institution/owner/actor, private original/hash/size, phase/revision/generation/lease/heartbeat, parser/schema, typed report/resolution revision, optional reviewed derivative/ledger identities, unique materialization receipt and result draft. Foundation Operation remains a short command receipt, not the queued lifecycle.

Phase contract:

- `awaiting_file` → `queued` after valid private receipt → `checking` → `ready_to_restore` when safe, or `needs_review` for actionable blockers.
- Current explicit confirmation → `restoring` → `completed`; failures are `failed`, permitted cancellation is `cancelled`.
- Retry is an explicit authorized revision/generation transition. A changed source uses linked reinspection/replacement; it never revives an old report. Invalid geometry/checksums cannot be waived through confirmation.

Browser progress means actual bytes uploaded. Server progress means observed phase/member/page counts with a real denominator, not invented percentages. Stable status/review URL survives navigation/reload. Upload/proxy/oversize/truncated failures differ from server inspection; an interrupted upload can require file reselection, not a promised chunked-resume feature. Keep 100 MiB file, 128 MiB transport, 120 MiB expanded and 50-member boundaries.

Issue report: stable code/severity, affected member/page/guide/location, cause/evidence/remedy and restoration versus recognition/composition/use boundary. Missing profile/Booklet/norm is nonblocking provenance, never local ID/code reattachment. Unsafe paths, hash/media/schema failure or unresolved geometry blocks safe full restore. Duplicate/name collisions explicitly reopen a prior scoped result or request a distinct copy; never overwrite another draft.

**Minimum recovery support:** the existing operator-reviewed v238 derivative and ledger, with original/derived identity and reconstruction uncertainty. Arbitrary uploaded ledgers do not prove source. The damaged original or unknown corruption receives an actionable review/failure and linked replacement remedy; no new generic/per-field repair algorithm/wizard. Preserve original bytes, native/source pages and ledger; no fabricated missing keys/rules/norms.

Worker claim/progress/report use phase + generation/lease compare-and-set under a short operation lock. Heavy extraction/staging stays outside the database lock. Cancel advances generation; late callbacks cannot revive cancelled/newer work. Confirm-first and cancel-first have explicit serial outcomes. Commit rechecks the stored actor's current authority and reviewed input vector, atomically writes draft/assets catalog/result receipt/audit, and uniquely binds one result to the operation. Lost-response retry returns the same result; conflicting payload rejects. Staging files remain private/unreachable until committed catalog references; failure never exposes a partial usable sheet.

After-commit dispatch and bounded recovery of queued/expired **new operation** leases prevent lost work; retries use the same input/receipt semantics. Cleanup is generation-owned and cannot remove original/derivative/ledger/shared/committed/protected material. Missing institutional retention duration does not authorize deletion. No historical queue-continuity/rescue project.

### 9. Keep permissions and scoring interfaces narrow

GF-21 `CapabilityAuthorizer::decideFresh` remains decision authority. Kit/profile/norm authoring uses existing `GUIDANCE_ASSESSMENT_CATALOG` with persisted Guidance/institution scope; sheet/import uses `GUIDANCE_SCORING_OMR` plus ownership; Booklet manage/key and question content use their existing distinct capabilities. Navigation supplies no grant. Thin controllers and exact request/counter validation remain; status/list/audit payloads disclose no keys, norm rows, expected truth or unrestricted source paths.

Paper scoring keeps exact session → internal grading ledger → assignment → administration → kit/material/receipt pins. No applicant-wide/latest/current-profile fallback. Missing/mismatched/revoked paper eligibility blocks manual/import/OMR commits. Existing genuine no-paper exception stays approved direct-manual procedure + manual source only, with null paper/seat/Set/kit pins; import/OMR cannot impersonate it.

Keep hybrid/raw-measure/source-replacement rules and downstream conversion/final-score/result/release interfaces unchanged. Only actual ownership-dependent readers/adapters change.

### 10. Enforce structural integrity and changed-boundary transactions

Migration owner must encode the following prospective constraints against inspected current schema, without retrofitting sealed rows:

- Stable Printed/physical UID uniqueness per draft/version; same-owner section/page membership; compiled unique native labels/transport positions; nullable draft placement, complete validated compiled inventory.
- Intrinsic Booklet UID/version and occurrence/order/Set uniqueness; same-version item/Set FKs and exact option/key validation; no sheet/profile authoring prerequisite.
- Preparation map exact selected tuple with partial work allowed; sealed immutable map FKed to exact sheet row/UID, Booklet version/Set/occurrence/item and formal version/item/subtest. Independently unique targets; full set/options/order checked again at seal.
- Preserve institution/provenance/family/version, one-open-preparation, one-active-kit, Set hash tuple, receipt/admin/material pins and immutable guards.
- Replace specifically `test_kit_version_sheet_exact_fk` and `test_kit_version_booklet_exact_fk` from `2026_10_08_010050_add_test_kit_owner_tuple_constraints.php`: constrain independent owner/version tuples and explicit composition instead of sheet/profile/Booklet equality. Do not drop all integrity or copy old sheet mappings automatically.
- Import unique operation result and scoped exact-payload receipt; source/history/media/result deletion remains restricted.

Current global lock safety is **not proven**: older kit planning orders assignment before grading, while current finalization/TIS orders grading before assignment; nested Actions also claim separate receipts. Do not absorb a global scoring-lock rewrite. Maintain an edge ledger only for changed/intersecting paths, including nested receipt and implicit FK/trigger locks.

Proposed changed kit order: family → preparation → existing kit versions → owning receipt → exact profile → Booklet family/version → Set → sheet family/draft/version → map/physical/intrinsic children → writes/result receipts → audit last. Sort sibling locks and reuse already-held roots. Component-only writers lock their own root/version/receipt/children and never acquire kit after component; use vector checks rather than component-to-kit mutation fan-out. No new norm lock just to map/read.

Existing paper-ingress roots and eligibility/receipt lock remain; read immutable composition without adding mutable authoring locks then returning to scoring roots. Import order is operation → receipt → new draft/assets → result → audit. Rendering/inspection stays outside long transactions. Changed compile must stage artifacts, then publish physical rows/draft/version/receipt and final audit atomically; its current post-transaction audit is not a proven reusable atomic seam.

Changed composed commands defer nested/per-row audit until all resource locks and writes are complete. Test failure rollback and exact replay. Current `RecordAuditEvent` UUID-tail lock does not prove empty-head/global append serialization. Do not repair old audit history or build a framework here. If a changed boundary needs shared serialization, Foundation owns the minimal append lock/head/predecessor contract and relevant writer proof; hold only that dependent boundary if its existing semantics cannot be safely established. Unchanged audits and historical hashes are not restamped.

### 11. Complete actual caller cutover; preserve correct downstream interfaces

| Existing seam | Disposition |
|---|---|
| Studio parent/panel/history/hydration; Studio/mapping requests and save Actions | Add canonical physical metadata to same writer; remove formal prerequisites; preserve geometry/UI/auth/conflict behavior |
| `OmrMappingValidator`, `OmrTemplateGeometryProjector`, native projection and `CompileOmrCanonicalDraft` | Explicit physical inventory/transport; stop profile-map emission and number/count inference |
| Booklet create/contract/workspace/save/key/copy/generate/finalize/Accelerator | Intrinsic inventory end-to-end; remove selector/profile/sheet/fake-area ownership; preserve protected editor |
| Preparation/save/assemble/detail/check and three cards | Exact independent selections + revisioned reviewed composition; no auto-match/mega-editor |
| `ExactTestKitItemMap`, `TestKitManifestBuilder`, owner-tuple constraints | Explicit kit map/digests; preserve evaluator/eligibility scalar interface |
| Paired Query/raster route/controller/widget and Booklet thumbnail consumer | Move only paired shading to kit; retain intrinsic/unfilled fallback without hidden pairing |
| `GradingOmrReviewContextResolver`, `GradingOmrEffectiveAnswerProjector`, proposal/map-dependent adapters and `ConfirmOmrCaptureBatch` | Validated frozen transport → physical → kit map; preserve formal raw outputs/review lineage |
| Acceptance plan/start/capture/compare/receipt/current evidence | Same independent truth/kernel/evidence interface backed by kit composition; no workbench/worker redesign |
| Outside-kit `candidate_materials`, profile-sheet connection cards, kit `total_bubbles` | Remove outside-kit join; physical guide count is not formal mapping count; no new catalog |
| Publication/preflight/admin/snapshot and actual component-only issuance/stock callers | Retain outer exact kit/material/receipt interface; derive copies from kit and remove actual bypasses; preserve QR/custody/source/copy gates |
| Raw applicability and OMR adapter | Map source change only where needed; retain authorization, same-sitting, pinned-use, no-paper and hybrid guards |
| Conversion/finalization/result/documents/release/Applicant/PH/report/model/Xiam-safe readers | **Intentionally unchanged** unless a concrete moved-owner read is found; no speculative rewrite |
| OMRChecker/Python/`OmrDetectedItem`, ordinary camera/evidence/physical-guide UI | **Unchanged** through exact server transport resolution; preserve blindness and purpose |
| Old new-work pair/component activation and affected fixture callers | Remove competing operational entry points after replacement, not history rows; do not execute unsafe seed commands |

All moved-owner new-work callers switch together. No dual read/write, sheet-map fallback or compatibility alias. Retained old columns/rows exist only for their current immutable historical meaning, not new authority.

### 12. Preserve before applying; deploy without historical reinterpretation

Protect the original/derivative/ledger recorded in HANDOFF and actual current Draft 2 state. Before authorized data work, snapshot exact revision, source/proof/native/reference vectors, transforms/frames/identity, all 190 guide/component/block/native IDs, page/options/coordinate arrays and explicit group membership. Archive census is not a current transactional snapshot. Apply reviewed additive physical metadata only; stop on unexpected/concurrent changes.

Original archived write-in identity is Page 1 only. Do not conjure Page 2 geometry or claim complete per-page qualification from the 190 count. Verify actual current/printed identity under OMR authority; preserve and expose any hold.

Use prospective additive schema and one coordinated new-work switch with affected ingress closed. Old-format new-work input is held/rejected by material/context generation, not rescued through a hidden fallback. Preserve existing authorized historical readers; if safe retention needs new interpretation or ambiguous operational-record migration, hold that precise scope for explicit owner disposition. No automatic classification/backfill/restamping.

Rollback closes affected new entry/publication/ingress, cancels only scoped new-operation generations and preserves every archive, committed row, receipt and evidence artifact. Old code can return only if it cannot interpret new data through old assumptions; otherwise keep affected routes held and forward-fix. No destructive down/reset, source relabel or arbitrary worker killing.

### 13. Four slices and bounded parallel ownership

1. **Independent components:** shared identity/schema contract, then Sheet/Printed-controls owner and intrinsic-Booklet owner in parallel. Observable gate: genuine 190 guides preserved; metadata survives save/history; independent Booklet actually saves/finalizes. Existing Test Setup Actions stay.
2. **Kit composition and consumers:** exact map/seal/manifest/actual map-dependent adapters; paired-preview/media owner can work in parallel against frozen `KitCompositionContext`. Depends on slice 1; no new-work exposure until all actual dependent callers switch together.
3. **Durable import:** operation/status/review/job/retry UI can parallel slices 1–2; independent materializer requires slice 1, not kit mapping. Status/retry ships in this cut, not deferred.
4. **Focused integration:** six gates, one browser journey, changed-boundary PostgreSQL checks, preservation/cutover/rollback and truthful handoff. No independent old acceptance tasks are closed automatically.

Parent owns shared migrations/routes/interfaces and final integration. Task agents do implementation slices; reviewer is reserved for critical contract/concurrency blockers. No mid-flight formatter/build/test storms. Application changes stay under `system/`, using `system/compose.yaml`.

### 14. Six release gates; one browser journey

These are planned checks, not results:

| Gate | Minimum behavioral proof | Existing regression seams to retarget |
|---|---|---|
| G1 Guide preservation | Before/after all190 IDs/pages/native labels/options/coordinates/source unchanged; metadata rename/order/save/history; increase stays unplaced; stale/cancelled destructive impact cannot truncate | `OmrCanonicalAuthoringTest`, `OmrMappingValidatorTest`, Studio hydration/history and selected option/page cases |
| G2 Independent Booklet | Real inventory/options/key save → reopen → finalize without sheet/profile; invalid key/stale/denied apply atomic; practice and supported form guards | `BookletLifecycleTest`, `SecureBookletAuthoringTest`, `BookletOptionVarianceTest`, relevant Accelerator frontend cases |
| G3 Exact kit mapping | Same counts/wrong order, foreign/duplicate/missing/page/token mismatch reject; complete applicable triple seals exact hashes; one unchanged sheet supports distinct compatible compositions; no fake measure grid/norm gate | `TestKitManifestTest`, `AssembleTestKitVersionTest`, preparation/controller cases |
| G4 Paired shading | Correct physical native option on both pages, opaque paired tokens and S/D; incomplete has unfilled issues/no A; no cross-kit/stale-response/cache/key leak; intrinsic previews remain | Retarget `BookletAnswerSheetPreviewTest`, `booklet-answer-sheet-preview.test.ts`, kit workspace/controller cases |
| G5 Import status/retry | Real queued status survives refresh; received bytes not fake server progress; safe validation; reviewed derivative provenance; lost response/retry yields one independent draft; stale/cancelled/denied callbacks cannot revive/duplicate | `AnswerSheetBundleExportImportTest` plus only required operation/ownership/auth/generation cases |
| G6 Scoring authorization | Exact same-administration kit map reaches unchanged raw kernel; unauthorized/missing/mismatched/revoked paper paths reject; genuine manual no-paper remains, import/OMR cannot impersonate it | `TestKitProductionScoringTest`, `AssessmentRawResultsAcceptanceTest`, focused map/review/no-paper/hybrid cases |

Concurrency is restricted to changed boundaries: map-save versus seal; changed Booklet revision/finalize versus selection/seal; import confirmation/cancel/duplicate delivery/lease; changed paper commit versus revocation only if that boundary changes. Use real PostgreSQL connections/barriers and assert valid serial outcome, no duplicate/partial write/lost audit/new backward lock edge. No unchanged norm/finalizer/report race campaign.

**One parent-owned Compose/browser journey:** exercise the full software flow only in an isolated test runtime with independently specified known keys/responses, clearly nonofficial and not an OASIS staff demo, never attached to protected Draft 2. In the same journey inspect the genuine preserved sheet's pages/metadata/fingerprints and truthful identity/source holds, then independent Booklet → kit mapping/paired shading → import status/reload/retry → permitted/denied scoring using isolated test-owned material where prerequisites exist. A genuine-source hold is observed as a hold, not a claimed completed institutional workflow. Check new dialog/import/kit controls at a narrow width within this journey; preserve existing desktop Studio's mobile notice rather than promising a mobile builder. Record authentic and isolated-fixture segments distinctly. No tester-army/device/role matrix.

### 15. Authority trace and narrow supersession

Local KAC story IDs below are planning labels, not newly approved FRs. Legacy evidence in the existing TIS TRACE preserves list/create/edit and practical table/key interactions, not unsafe role/formula/state authority. The UI inventory found no matching legacy portable-sheet Studio/import/paired-preview page; preserve the current greenfield builder and founder-approved bounded controls instead of inventing legacy parity.

| Story / page-state | Upstream / disposition | Capability and acceptance |
|---|---|---|
| KAC-01 Printed inventory/recognition: declared, unplaced, invalid, saved, stale, impact review | FR-039–041/065; GF-05/08/19/21/22; preserve builder, rewrite physical ownership only | Existing sheet OMR/owner scope; G1 |
| KAC-02 Independent Booklet: empty intrinsic inventory, editing, invalid key, finalized, denied/conflict | FR-086–087; preserve protected content/key workspace; remove cross-component prerequisites | Separate Booklet manage/content; G2 |
| KAC-03 Kit matching: partial, incompatible, reviewed, candidate, accepted-with-hold | Existing KIT-01–07 and Test Setup scope; rewrite exact joining ownership | Fresh scoped catalog and independent material rights; G3 |
| KAC-04 Paired preview: complete/current, unavailable, stale, denied | FR-086–087; move paired projection, preserve intrinsic/physical previews | Kit + key/media purpose scope; G4 |
| KAC-05 Import: upload/check/review/restore/completed/failed/retry | FR-039–041/065; preserve safe package/materializer and import-review interaction, no applicant lifecycle transplant | Sheet/operation ownership; G5 |
| KAC-06 Exact paper scoring: eligible, held, denied, genuine no-paper | FR-017–019/039–041; REQ-GRD-001–006; preserve raw/norm/final-result authority | Existing OMR/manual/import/session resource gates; G6 |

BR-005/007/018/030/035/068/071/072 and GF-21 confidentiality/evidence/trace remain binding. Post-finalization D-043 policy is not changed.

Prospective supersession is limited to:

- `versioned-test-instruments-and-scoring` / `test-instrument-profiles`: mandatory sheet/Booklet profile mapping and formal-subtest plotting prerequisite; exact scoring/confidentiality/source rules remain.
- `versioned-test-kit-bundle` / `versioned-test-kit-lifecycle`: Booklet-to-sheet/profile equality is replaced with explicit kit composition; preparation, exact Set A, acceptance/use and source/physical predicates remain.
- `omr-dual-mode-and-flexible-paper-lifecycle` / `flexible-omr-paper-lifecycle`: Booklet options no longer derive from a mandatory paired sheet; each declares intrinsic options and kit checks equality. Sheet literal tokens/modes/pages/identity/no-print rules remain.
- `booklet-live-answer-sheet-preview`: relocate combined preview to kit context, not the intrinsic previews or exact media/geometry guarantees.
- Prior import architecture document: Booklet-owned binding is superseded; durable review/recovery invariants remain under this change.

These are unarchived change contracts. The archived main-spec catalog does not contain this assessment baseline; do not claim to have modified archived capabilities. Implementation updates affected conflicting caller/spec clauses coherently; unrelated incomplete tasks stay open.

## Risks / Trade-offs

- **Not solely backend:** intrinsic Booklet inventory/options and Studio history/hydration are necessary small UI/state changes. Hiding selectors would reproduce the failure.
- **Genuine material is not institutionally ready:** archive contains no actual profile/rules/keys/norm records; original Page 2 identity/physical evidence is not established. Software delivery and independent restoration can be verified while corresponding institutional use remains held.
- **Current state can change:** Draft 2 facts are last observed recovery, not permission to overwrite today's revision. Snapshot/impact and approved additive operation precede data work.
- **Historical scope is bounded:** no semantic backfill, immutable rewrite or new reader/rescue project. Any necessary new interpretation is a precise owner hold.
- **Audit/lock proof is limited:** existing global serialization is not proven. Test only changed/intersecting boundaries; use a bounded Foundation prerequisite if required, never silently broaden the refactor.
- **Retention is policy:** protect received originals/derivatives/ledger and shared/committed assets; missing duration authorizes no deletion.
- **Advanced distribution and production norm pinning are not inferred:** preserve exact existing supported form and conversion contracts; a new policy requires a separate decision.

Planning completion requires strict OpenSpec validation and source/contract consistency. It does not mark the implementation checklist, runtime acceptance, official-source or physical gates complete.

## Migration Plan

Decision 12 is the authoritative preservation, closed-ingress deployment and rollback contract; tasks 1.1–1.2, 2.2 and 4.2–4.4 make it executable. Additive identity/schema precedes the coherent caller switch. No data operation occurs before the exact current snapshot and approved impact. No rollback may reinterpret new-format data through old assumptions.

## Open Questions

- Before touching the protected draft: what is its exact current revision/vector and approved additive impact? Resolve read-only with the operator; do not use historical snapshot IDs as permission.
- Before corresponding institutional use: obtain actual governed profile/items/keys/rules/procedure/rights and applicable conversion source, plus genuine per-page physical/identity evidence. These are external source/qualification holds, not an excuse to invent sample data or block independently safe restoration.
- Only if a changed transaction requires it: Foundation must establish minimal shared audit append predecessor/head/writer semantics without changing historical hashes. Hold the dependent boundary if that cannot be proved.
- Only if retained operational state requires a new historical interpretation: obtain a precise owner disposition; this plan authorizes none.
- Retention duration must come from actual rights/appeal/security policy. Until then, cleanup cannot delete protected originals/derivatives/ledger or committed/shared material.
