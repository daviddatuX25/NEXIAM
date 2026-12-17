# Answer Sheet import review and kit-owned composition — architecture plan

Date: 2026-10-15. Status: planning, not implementation. Founder revised the earlier booklet-owned binding proposal: Answer Sheets, Booklets and Test Setup are independently authorable/versioned; **only the Test Kit joins their exact versions and owns item composition**. The current production guards remain binding until the coordinated replacement is implemented and verified.

Owning change: [`kit-owned-assessment-composition`](../../openspec/changes/kit-owned-assessment-composition/). It supersedes this document's former proposed `answer-sheet-import-review-and-booklet-binding` boundary; no separate booklet-binding change is required. The owning proposal/design/specs/tasks govern the coordinated cutover; this document preserves the import-specific rationale. Trace: preserve existing domain import-review interaction; rewrite synchronous sheet-import orchestration; preserve source/recognition semantics and exact scoring safeguards (FR-039–041/086–087; GF-05/08/19/21/22). No legacy portable-sheet import is claimed.

## Evidence and ownership

- `OmrCanonicalTemplateController::import` currently processes the entire ZIP synchronously, catches an exception as one `bundle` error and redirects to a draft. It has no durable upload/analysis/review operation.
- `ImportAnswerSheetBundle` and `OmrBundlePackage` already implement private assets, manifest checks, bounded extraction and draft materialization. Preserve those invariants, not the one-request orchestration.
- Other domains use `StageImportBatch`, `ImportController::show`, `Pages/Import/Review.svelte` and an explicit commit action: persisted status, issues, permitted actions and review before writing. Reuse that interaction convention and existing queue infrastructure, **not** cycle-scoped spreadsheet rows or Registrar approval rules for sheets.
- `ExactTestKitItemMap::build` currently requires the compiled sheet and booklet to pin the same profile and reads sheet-owned `itemMappings`. Booklet authoring, compilation, manifests, raw scoring and kit acceptance consume this. Moving ownership is a domain cutover, not hiding the profile selector.
- Existing glossary separates a physical answer-sheet mapping block from a formal instrument subtest. Keep that distinction.

## 1. Domain boundaries

| Owner | Owns | Does not establish |
|---|---|---|
| Answer Sheet version | Original/private page assets, page frames, printed groups, stable physical item identifiers, literal option tokens, bubble geometry and identity regions | Correct answers, formal subtests, raw formulas, percentile norms or production eligibility |
| Test Profile version | Formal subtests/items, supported scoring rules and measurement procedures | Where bubbles are printed |
| Booklet version | Intrinsic question/item identity, response options, order, supported forms and answer keys; independently authored without sheet or mandatory profile | Physical response locations, formal profile association or authority to alter the sheet |
| Test Kit preparation/version | Exact selected sheet, Booklet/form and profile versions; complete physical-item → Booklet-item → formal-item composition, compatibility report, paired preview and sealed acceptance identities | Automatic activation, source approval or qualification from successful import |
| Sheet import operation | Uploaded archive, analysis/recovery report, staff resolutions and one attributable materialization result | Scoring writes, mandatory profile resolution or restored historical approval |

A printed group labelled Vocabulary may contain many plotted blocks. Mapping that group to a formal subtest still requires an item-level preview; matching a label or count alone is insufficient. Practice exclusions are explicit. Recorded measures may exist in the profile without physical bubble locations.

Use separate physical geometry, intrinsic Booklet content/key, formal scoring and kit-composition identities. Changing kit mapping must not alter source pixels or pretend geometry changed; it does invalidate dependent kit/scoring acceptance. Changed sheet geometry requires a new exact sheet version and revalidation of dependent compositions. Preserve existing sealed versions, scores and qualification history; do not silently backfill/restamp them. Any historical verification/cutover prerequisite requires the explicit bounded disposition in the owning design, not an implied migration permission.

## 2. Staff journey and truthful progress

1. **Choose file:** show the actual archive limit before upload. Create a small authorized operation record first, then upload into private quarantine. PHP/proxy rejection must produce a useful size/transport message, not an endless spinner.
2. **Uploading:** browser reports real bytes transferred. Server says Awaiting file until receipt; do not portray browser progress as server processing progress.
3. **Checking backup:** a queued job validates archive structure, declared/actual sizes, hashes, source policy and authoring schema. Show observed file/page counts and current step; percentages only where a real denominator exists.
4. **Review:** show what can be restored, warnings, blockers and any proposed repairs. The operation has a stable URL; refresh/reconnect resumes its status instead of creating another import.
5. **Resolve:** staff review specific corrections or follow a permitted setup destination. New reports invalidate stale confirmations.
6. **Confirm restore:** create one editable sheet from the reviewed server-owned artifact. Show Restored, its destination, warnings and next steps. Never call it Active or Scoring ready merely because restoration succeeded.

Proposed internal states: `awaiting_file`, `queued`, `checking`, `needs_review`, `ready_to_restore`, `restoring`, `completed`, `failed`, `cancelled`. The owning design must fix the final transition contract before implementation. Keep restore outcome separate from kit composition/use readiness: an independent sheet can be successfully restored without any selected Booklet or profile.

Primary screen: StaffLayout + PageHeaderBar, filename/status, short progress/check summary, issue list and one primary next action. Technical hashes and recovery ledger belong under Details. A long-lived operation gets a page, not a nested modal.

## 3. Issue and resolution contract

Each issue records a stable code, severity, affected page/printed group/item, plain-language problem, evidence reference, allowed resolution and which boundary it blocks: restoration or later use. The server projects permitted actions after fresh authorization; the browser cannot invent repair commands.

| Situation | Staff action | Boundary |
|---|---|---|
| Missing old profile | Restore the sheet independently; any later formal-item association belongs to Test Kit matching | Does not block structurally valid sheet restoration |
| Different printed/formal names, item order or options | Review the explicit kit-owned sheet → Booklet → profile item composition; suggestions never auto-commit | Blocks that kit until the exact mapping is complete and compatible |
| Ambiguous or damaged geometry | Inspect original/proposed overlay and per-field repair evidence; accept only a supported reconstruction | Blocks restoration of those guides until resolved |
| Missing page, bad checksum or unsafe ZIP | Supply the intact backup/missing source through a new linked attempt; preserve the rejected original | Blocks full restoration; never silently drop a page |
| Duplicate archive or name | Reopen the scoped prior result or explicitly create a separate copy | Never overwrite an existing sheet implicitly |

Recovery preserves the original ZIP and creates a versioned derivative plus before/after/evidence ledger. Classify fields as exact recovery, deterministic contract reconstruction, or unresolved; never silently guess. Our v238 recovery is a regression case: 358 damaged scalar fields, including 22 reconstructed redundant bounds, and 28 genuine asset references. Native/source evidence may repair geometry; it cannot manufacture missing norms, keys or approval records.

After restoring, staff open the independent sheet immediately. An independently authorized **Prepare Test Kit** action can continue to composition later; no booklet-owned binding step is inserted into import. Old profile references remain historical provenance, not active foreign keys.

## 4. Engineering invariants

- A dedicated revisioned sheet-import operation stores institution, actor, original hash/private file, parser/recovery version, phase, issue report, resolution revision and final draft ID. Do not build a universal workflow engine.
- Stage and validate private files before materialization. Keep large extraction/recovery work outside a long material transaction. Finalize database material records and the operation result with the established lock/idempotency/audit pattern; do not expose a partial usable sheet.
- Confirmation binds exact original/derived hashes, report/resolution revision and current authority. Exact replay returns the same result; stale or changed confirmations fail without another draft. Worker retries cannot duplicate materialization or let stale callbacks advance newer evidence.
- Status GET is non-mutating and institution/actor scoped. Sheet import capability does not grant visibility into confidential keys or norms. Resolve destinations are independently authorized.
- Cancel/retry/crash recovery preserves the original and recorded report; abandoned temporary assets follow an explicit retention/cleanup policy. Never delete shared source assets or history.
- Export schema versions dispatch explicitly. Portable asset references are typed fields, not string replacement of arbitrary JSON scalars. Every live reference must resolve inside the verified package or an explicitly reviewed local binding; coincidental database IDs are never portable identity.
- Existing bounds remain: 100 MiB file, 128 MiB transport envelope, 120 MiB expanded archive, 50 members. A structural limit failure explains the remedy; increasing upload size does not waive decompression safety.

## 5. Smallest coherent cutover — owning execution plan

The founder's latest priority is the smallest coordinated ownership cut, not a new repair framework or redesign. The authoritative sequence is the owning change's [`design.md`](../../openspec/changes/kit-owned-assessment-composition/design.md) and [`tasks.md`](../../openspec/changes/kit-owned-assessment-composition/tasks.md): independent components → kit-owned composition/paired preview/actual dependent callers; durable import can run alongside those component lanes; then focused integration. Do not maintain a separate booklet-binding implementation queue here.

Minimum import recovery reuses the existing operator-reviewed derivative/ledger and validated package/materializer. Unknown corruption receives actionable issues and a linked intact/reviewed replacement attempt, not a new automatic per-field repair algorithm. Durable status/review/retry and exactly-once independent restoration ship in this cut; source/profile/Booklet matching is not an import prerequisite.

Verification focuses on190-guide preservation, independent Booklet save/finalize, exact kit mapping, paired shading, import retry/status and scoring authorization: targeted tests plus one browser journey; PostgreSQL concurrency only at changed transaction boundaries. No cosmetic work, broad audit/norm/report rewrite, global suite/matrix, reset/reseed or historical backfill. Software delivery and absent official-source/physical qualification remain separate.

## Independent UI defect lane

The Aptitude Area dialog width/scrolling repair is separately executable under the existing Test Setup UI contract. It does not implement or approve any import architecture above.
