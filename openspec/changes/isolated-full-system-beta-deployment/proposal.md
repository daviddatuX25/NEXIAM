## Why

The pre-production demo currently runs from different app, queue and maintenance source snapshots with layered live fixes and an independently accumulated frontend build. The current checkout and default reset cannot reproduce that runtime and demo data without risking live behavior, concurrent work or protected objects.

## What Changes

- Establish an owner-reviewed release bill of materials that reconciles committed source, effective live mount contents and approved concurrent-owner changes into a single reproducible release without rewriting Git history or staging unrelated work.
- Build and verify one coherent application and frontend release in isolated resources, including app, queue, maintenance, worker/WASM assets, runtime dependencies and explicit service-specific configuration. Preserve existing live behavior while withholding feature changes whose owning authority has not approved release.
- Define a separately verified fresh pre-production demo seed manifest, its required input assets and recreated starting state. Keep synthetic fixtures, institution-approved reference data and operational/history data distinct; make missing or non-reproducible state explicit.
- The founder's requested fresh demo excludes TABFM benchmark reseeding. Its intended education reference data comes from the newer schools, strands/tracks and previous-college-course catalog work, not an unreviewed substitution of legacy suggestion lists; the catalog owner's security, identity-cutover and seed-readiness gates remain prerequisites.
- Gate any demo replacement behind exact-target validation, reviewed deletion/disposition inventory, storage-custody rules, capacity and writer fencing, explicit founder approval, and a rehearsed recovery plan. Never use blanket Git cleanup or the existing destructive reset as a substitute.
- Permit disposition of demonstrably obsolete release copies, proof artifacts and backups after the integrated release is verified and exact candidates are approved. Historical age alone neither requires indefinite retention nor establishes safe deletion.
- This cut uses presently available storage and excludes the external 3 TB drive. Any future external staging/backup facility requires a separate scope amendment and verification of identity, filesystem semantics, permissions, durability and capacity; no mount, format or provider migration is implied.

## Capabilities

### New Capabilities

- `reproducible-demo-release`: Traceable, isolated release assembly and verification, bounded fresh-demo replacement, and owner-approved artifact disposition.

### Modified Capabilities

None. Existing domain, photo/privacy, authorization, storage custody and paired-recovery requirements remain authoritative and are not relaxed by this change.

## Impact

- Affects `system/` release tooling, Compose/runtime configuration, frontend and worker asset generation, seed orchestration and focused verification only where their existing owners approve integration.
- Integrates with `files-and-storage-foundation`, `institution-only-production-seed-baseline`, ICAT, TABFM/catalog, Xiam and other domain owners; it does not authorize their held features, policy changes or migrations.
- The target is the dedicated pre-production document demo, not the separate local/shared databases, Serbizyu, other projects or production institutional data. Actual active runtime, source/asset identities, scoped data disposition and recovery must be rechecked before cutover.
