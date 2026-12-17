## Context

The founder requests one reproducible pre-production release and freshly seeded demo, while preserving all Git commits, active OMP session work and current live behavior. Read-only investigation recorded separate app, queue and maintenance source roots, nested overlays, direct checkout binds and a separately transplanted frontend closure. The last observed document-demo app manifest was `895f377b768d0a02e362f6cf10d6e2f913d8e4e9562c3cb47180ad62edb10614`; it is evidence, not a deployment pin. Some deployed file contents were not found as exact blobs at their canonical paths in reachable Git history. Other sessions can publish newer changes at any time.

The selected target is the dedicated `document_submission_demo` deployment, not the separate shared/local NEXIAM runtime or any other project. Its default `foundation:reset` clears all `storage/app/private` before `migrate:fresh --seed`; it does not preserve the 11 ownership-unresolved custody objects or reproduce every benchmark, template, result and runtime state. The institution-only seed change remains incomplete. The founder selected eventual replacement of demo data but requires an exact inventory/disposition after integrated verification; this is not permission to delete unresolved objects or mounted release files.

## Goals / Non-Goals

**Goals:**

- Reconcile approved source and actual live behavior into one reviewed, identifiable source revision and one coherent frontend asset closure for all intended demo services.
- Demonstrate a fresh, explicitly described synthetic demo and its seed coverage in a private environment before any live replacement.
- Give the operator an exact data/artifact disposition and capacity report, a separately approved cutover and evidence of recovery.
- Preserve ongoing sessions and commits, retain only justified recovery material, and make obsolete-material retirement a deliberate, auditable step.

**Non-Goals:**

- No Git reset, history rewrite, force push, blanket staging/cleanup, unauthorized real-data processing, provider migration, or general production-readiness claim.
- No automatic inclusion of held Education Catalog/CMI, unfinished Xiam guides, consultation deferral, photo-print enablement, unpublished templates or other unapproved domain changes.
- No modification of GF-21 authorization, storage custody, retention, privacy or domain policy by this release change. Do not use a seed run to manufacture their approval.

## Decisions

### 1. Explicit source and service bill of materials

Freeze an observation of the intended Git commit, additional owner-approved tracked/untracked changes, actual app/queue/maintenance images and complete longest-prefix mount maps, and hashes of effective files. Inventory non-manifest workers, WASM and static dependencies, versions/lockfiles and nonsecret configuration fingerprints. Recheck immediately before publication. Classify each divergent or live-only file as preserved live behavior, approved successor, intentionally withheld, or obsolete with owner evidence. Work from an isolated integration source; never copy the dirty checkout or a single old service snapshot wholesale. An approved semantic replacement may legitimately differ bytewise from old snapshots; hash equality alone is neither necessary for new behavior nor sufficient for completeness.

### 2. Coherent isolated candidate and verification

Build one versioned source revision and frontend closure in unique, private staging with isolated cache/output, ports, database, storage, mail and scanner endpoints. App, queue and maintenance use the same release identity; service-specific runtime configuration remains explicit. Preserve OMR/TabFM connections and owner-specific service behavior. Verify asset/import closure including workers/WASM, retain currently served hashes for existing tabs, and test real application paths with synthetic data and actual compiled browser/PDF output. Test catalog, photo, Xiam, two-choice and other domains only to the extent their owning changes authorize the candidate. Preserve historical user-reported failures as evidence rather than claiming they pass.

Photo activation is a conditional ICAT-owned dependency: approved purpose disclosure, the exact current privacy assent, versioned print-use policy and sanitized-preview selection are required. An existing applicant with an older consent may use the photo only through an implemented and accepted current-revision re-assent journey that preserves the original receipt; otherwise the affected photo-use path remains truthfully unavailable. Synthetic proof does not grant real-data, provider-transfer or retention approval.

### 3. Fresh seed is a separate, explicit profile

Maintain a versioned seed bill of materials specifying exact code, target database, personnel/demo mode, approved institution/cycle inputs, template/source hashes, required model/material resources, and starting-state assertions. Separate synthetic fixtures from reference data and institution-reviewed values. Show what current demo rows, credentials, user edits, OMR/benchmark state and files will not be reproduced; do not treat new fixture IDs as historical continuity. Verify on a new uniquely named private PostgreSQL/storage pair with guardrails preventing shared/live target selection and record reproducible credentials without secrets in Git. The selected profile must satisfy the applicable domain seed authorities; `DatabaseSeeder::defaultSeeders()` and the existing `foundation:reset` are not presumed suitable.

The founder has deferred reseeding TABFM benchmarks and does not require new benchmark values as a prerequisite for a fresh demo. Do not invoke predecessor benchmark or model-activation seeders in the replacement profile, fabricate reviewed values, or remove the current TabPFN service/checkpoint as a space shortcut. Report any resulting unavailable or unrecreated benchmark/model behavior truthfully.

The desired new reference inputs are the catalog owner's schools, strands/tracks and previous-college-course records, not legacy suggestion lists presented as equivalent stable identities. Preserve source-qualified collisions and the different SHS/transferee/ALS, Other, free-text and historical-channel semantics. The catalog owner has verified a guarded private PostgreSQL seed and grant-provenance/lifecycle locking, but unified source integration, approved lifecycle selections and complete release acceptance remain open; this proof does not authorize running the seeder against the live database. If catalog prerequisites are not completed, the requested catalog-aware replacement remains blocked rather than silently substituting legacy behavior.

The founder declined use of the external 3 TB drive for this cut. Plan and verify within presently available storage, without weakening reserves or deleting mounted/unresolved material. The optional external-drive contract remains applicable to any later separately authorized use.

### 4. Exact replacement and recovery gate

A successful private candidate does not itself authorize live data loss. Re-inventory target identity, database/file counts, custody and all writers under a coordinated publication window; show the exact deletion list and non-recreated state and obtain explicit founder disposition. Protect the 11 preservation-only objects and their ledger unless an independently authorized audited disposition or source-to-target custody recovery permits otherwise. Preserve OMR key requirements and dependent read-only consumers. The cutover must include a tested recovery route appropriate to the approved data scope and current paired-storage authority; avoid indefinite preservation of obsolete artifacts, but do not silently waive a required backup/restore proof. Use target-bound operations, migration allowlists and atomic manifest switching with preimage checks; fail closed on drift, insufficient capacity or writer activity.

Recovery rehearsal is distinct from the final cutover checkpoint. After writer closure, bind fresh paired recovery evidence to the exact target and final approved loss boundary, including current custody, holds, receipts and file relationships. An older recovery point cannot silently stand in for later state; any permitted earlier-point loss requires separate explicit disposition consistent with the storage owner.

The implementation must define and rehearse one exact replacement mechanism rather than assuming that a seeded proof database becomes live. Specify which database/storage pair becomes authoritative, where the accepted seed runs, how its starting state is checked, how app/queue/maintenance switch together, how custody and dependent consumers remain valid, and how the old pair is retained pending approved disposition. A failed switch follows the rehearsed recovery procedure.

### 5. Separate logical volume paths from actual capacity

Re-measure every filesystem involved before staging, backup and cutover; reserve release and write headroom without weakening configured guards. A mounted external drive is optional, not assumed available. Before use, establish stable device identity, filesystem and locking/permission semantics, available space, host/guest visibility, mount persistence, confidentiality and recovery implications. A VM host's USB drive is not available to the guest until explicitly attached or shared. Do not format, mount, relocate or expose user data without a separate approved operation. `/tmp`/`/dev/shm` are not durable recovery media.

### 6. Bounded cleanup after verification

Produce an owner-labelled manifest of exact obsolete artifacts, active mount/reference checks, recovery dependencies, expected reclaim and explicit retain/remove decisions. Apply separately approved path- or object-specific cleanup, never broad Docker prune, volume deletion, Git cleanup or age-only deletion. Recheck identities immediately before removal and report observed free-space change; apparent directory sizes can overestimate reclaimed bytes due to shared links/layers or concurrent growth.

## Risks / Trade-offs

- **Live drift or incomplete source provenance:** freeze and compare current effective mounts and asset closure; rebase on drift, retain held work separately.
- **Concurrent work loss or accidental activation:** owners disposition exact deltas; only approved behavior enters the candidate. Never stop unrelated sessions as a prerequisite.
- **Demo reset deletes unreproducible data:** classify exact live rows/files, prove chosen seeds, preserve custody and require separate disposition before any destructive action.
- **Backup requirements confused with indefinite archival:** retain only what the approved recovery boundary requires; retire exact obsolete copies only after proof and approval.
- **External filesystem incompatibility or disconnect:** validate before use and refuse operations when identity, locking, capacity or durability is uncertain.
- **Near-full disk or exhausted swap:** guard staging and cutover separately; no assumption that a nominal separate path is an independent physical device.

## Migration Plan

1. Inventory actual source, assets, services and owner-ready deltas; pin a candidate without modifying shared worktrees or histories.
2. Obtain suitable private staging capacity, assemble and verify the single candidate and a fresh synthetic seed profile in isolation.
3. Record the exact live data and artifact disposition and recovery proof; obtain the founder's explicit approval for the specific replacement and cleanup scope.
4. Fence writers for the bounded target, capture final checkpoint-bound recovery evidence, and execute the rehearsed replacement mechanism so app, queue and maintenance use the same verified fresh-seeded database/storage pair. Install approved migrations/configuration and activate the verified candidate with a guarded asset switch; stop and recover on binding or starting-state mismatch.
5. Retire approved obsolete artifacts individually after verifying current references and rollback requirements; record outcome in the owning handoffs.

Rollback restores only the approved, verified source/assets and paired data state; it must preserve custody, holds and key provenance and must not overwrite a newer concurrent release. If the required recovery evidence is absent, stop before cutover.

## Open Questions

- Which current demo state should the freshly seeded profile retain versus intentionally replace, and which synthetic applicant paths should be immediately clickable?
- What exact roster, academic cycle, template and catalog lifecycle inputs have owner approval for the intended demo? A reproducible value is not automatically an institutionally approved value.
- What retention period and recovery time/data-loss objectives does the founder approve for this pre-production demo after a verified cutover?
