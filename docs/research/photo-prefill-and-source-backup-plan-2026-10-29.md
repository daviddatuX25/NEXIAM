# Photo prefill and source backup — bounded execution plan

## Founder direction

Applicants must be able to use the live application without uploading a photo now. Keep future official-form photo injection local until source ownership, photo selection/privacy policy, true physical size and frame placement are proven. Keep changes issue-owned and granularly committed before pushing source backup; do not collect other sessions' work into a blanket commit.

## Urgent live outcome — observed

A read-only 390px Chromium check of the public `/apply` page on 2026-10-29 observed:

- “Online copies are optional” and submission “without uploading files”.
- The photo file input has `required=false`.
- Physical passport-size photos remain required.

No upload, applicant submission, live policy mutation, template mutation, rebuild or restart was needed. The user separately reports that upload works. This check proves optionality, not photo-prefilled output. Optional uploading is not mandatory photo collection; hiding the optional feature would be a separate product change.

## One local owner: official-form photo integration

Owning authority: `openspec/changes/icat-official-application-form-and-intake-alignment/specs/icat-optional-photo-and-counter-assistance/spec.md`, with the official-form lifecycle spec. Storage retains `files-and-storage-foundation` custody and private-delivery authority; it does not decide photo-print policy.

The ICAT planning/HANDOFF artifacts and Apply/frontend files are already modified by concurrent OMP work. Do not edit, stage, replace or deploy them until the exact-file owner hands them off. Reuse that owner's existing implementation and geometry evidence rather than start another photo renderer.

### Ordered local acceptance

1. Owner reconciles the founder's physical-first direction in its existing OpenSpec tasks and HANDOFF. Keep optional upload distinct from required physical submission. Print-use stays off unless its separately versioned policy and explicit applicant photo selection are enabled.
2. Trace one generated synthetic raster through clean processing, immutable source revision, private authorized delivery and the existing official-template renderer. Never use the 11 preservation-only historical objects or inspect real applicant bytes.
3. Measure both official Form 1a/1b inner frames and their page coordinates in points/mm. Resolve the actual required passport dimensions from institutional authority; do not assume that the catalog's 2x2 wording authorizes an arbitrary new print size or altered source artwork.
4. Fit the same selected revision independently into both frames, centered horizontally and vertically. Preserve aspect ratio; no stretching. Do not permit vertical overflow into text, signatures or the cut line. If the required physical size cannot fit the existing frame, stop for an explicit layout decision rather than silently clipping, shrinking or moving the frame.
5. Exercise the real Word-to-PDF producer with synthetic images at relevant aspect ratios and orientations. Confirm one Letter page, measured image dimensions and both frame centers; visually inspect the actual PDF, not just metadata. Preserve the no-photo/hand-affixed route.
6. Independent read-only reviewer checks the final diff against policy, storage lineage, geometry and actual PDF evidence. Run only affected regression checks and one compiled-surface smoke; no broad suite or unrelated print jobs.
7. Only after those gates: prepare an owner-approved narrow live candidate, backup/release boundaries, explicit rollback limits and actual acceptance. Do not enable photo injection merely because file upload succeeds.

### Exercised comparison and selected layout — 2026-10-29

The founder chose **A — Preserve official frames** after reviewing two generated local DOCX→PDF proofs. The selected digital reference photo is centered/contained in the existing slots; it is not represented as a genuine 2×2-inch print. Both physical nametagged photos remain required. The prototype is isolated on branch `prototype/icat-photo-frame-comparison`, commit `306512d8`; source and generated-only primary evidence are under `system/resources/templates/01_registrar/prototype-photo-layout-comparison/` on that branch, not deployed on main.

Independent PDF inspection confirmed one 612×792 pt Letter page per variant. A retained the original slot centers within approximately 0.08 pt; its square photographic content is about 27.1 mm / 26.3 mm. B demonstrated genuine 144×144 pt / 50.8 mm square photos but relocated them to a left strip and changed artwork placement. B was not selected. The current production source/artwork/checksums remain unchanged. Physical printer output still depends on Actual size / 100%, not Fit scaling.

Original photo/ICAT WIP owner session `01a178f6-d56c-75d7-90da-b82068d3cb6f` is complete; its existing untracked processor/policy work is being adopted, not discarded. Separate local implementation owners now cover image insertion/sanitization and domain preview/selection/fingerprint/UI integration. Main retains shared route integration and serial verification. No live photo-print enablement is authorized by this selection.

### Remaining original issues — separate owned slices

- **Issue 2:** expanded paper-fill guidance is locally integrated and observed in the compiled synthetic applicant portal; it is not yet in the latest served production bundle.
- **Issue 3:** the live campus/Registrar fallback remains available. The configured same-institution service-point setting is implemented and tested locally with schema guards; no receipt event or automatic scheduling consequence is added. Its live migration and activation remain gated.
- **Issue 4:** the manual-pin/GPS correction and founder-approved destination-only Google Maps link are locally tested; the link sends no applicant or origin data. Commit `6a7e68f6`; not yet live.
- **Issue 5:** aggregated safe printed-field fit feedback and server-pinned applicant filenames are implemented and focused tests pass locally. Live cutover remains gated by current app/queue/frontend reconciliation, the schema check, a fresh paired backup and available capacity.


## Granular source backup sequence

1. Each active OMP owner enumerates exact owned tracked/untracked files, dependencies and final verification. No `git add .`, reset, clean or blanket stash.
2. Commit each complete issue slice separately; preserve another owner's WIP. Do not commit credentials, private applicant files, protected Compose/env projections, runtime storage, backups, browser captures or generated builds.
3. Current storage commits already created in this session: `dac0de21` (guarded custody and storage handoff), `b9eaad8c` (provider decision). Existing earlier issue commits remain separate.
4. After owners reconcile the shared branch, check the intended remote branch and unpublished commit set. Push with an ordinary non-force push to `origin` (`git@github.com:daviddatuX25/NEXIAM.git`); resolve divergence without overwriting others. Record the actual push result, not an assumed backup.
   The currently recorded `origin/master...master` ancestry is **2 upstream-only / 1,163 local-only commits**. A normal push is not fast-forwardable; an indiscriminate merge or force push risks publishing unrelated work. Reconcile the intended source-publication target and its dependencies separately; do not force push.
5. Git is source backup only. Retain paired database/file backup and protected key/config custody separately. The retained live storage backup is pre-custody-registration; post-registration paired backup/restore remains an explicit storage handoff gate.

## Stop boundaries

No live photo-print enablement, shared data cleanup, photo deletion, historical-object adoption, new storage provider migration or concurrent-owner file takeover is authorized by this plan. No new credentials, seed/reset commands or demo accounts are introduced.

## Concurrent-session integration checkpoint — 2026-10-30

The founder requested integration while the walkthrough and catalog sessions continue. Read-only session consultations found that the walkthrough release is live, while catalog routes remain unexposed and its delegation/revocation work remains open. These historical consultations do not establish that either session is idle or confer an exclusive publishing window.

The active app build manifest was independently measured as `6835185af9d4bddc7847dc3cf70c48f57c9be0a2b34c3bf302cbf244e95b6464`. Preserve the live walkthrough's `ApplicationRoot.svelte`, `PageHeaderBar.svelte`, and `XiamNpcDialog.svelte` changes and its CTA stylesheet. Its earlier isolated Apply/upload source predates the local photo-selection guards: neither that snapshot nor the dirty working tree can be published wholesale. Preserve catalog-owned files and current SHS/GWA intake behavior; do not expose catalog routes as part of the ICAT cut. Coordinate only actual shared-file or publication conflicts; the founder clarified that three other sessions work in isolation and need not stop merely because they exist. Recheck manifest, service identities and mounts immediately before publication, and rebase if they change.

The read-only guarded preflight failed: shared Docker/backup free space was 4,069,867,520 bytes against the independently calculated 4,722,836,330-byte requirement, a 652,968,810-byte deficit before staging margin. Swap was nearly exhausted. Queue and document-maintenance remained running, so a paired backup's writer-closure requirements were not met. No guard was changed, and no cleanup, backup, deployment, migration or restart was performed. Both app and queue currently have OMR enabled; do not restore an older queue configuration.

Independent photo review found the live photo-policy column and preview/selection receipt tables, required app/queue classes, and Registrar destination and configurable-filename columns absent. Exact approved migration allowlists and service-specific overlay integration are required after a fresh paired backup; do not run unrelated pending migrations. Live inventory metadata now reports zero unknown files and 11 registered, ownership-unresolved, preservation-only custody entries totaling 17,548 bytes. These entries are not approved for adoption, reading or deletion.

The current designated intake privacy revision covers optional document review but does not disclose reproducing the applicant's photo on Form 1a/1b. Photo print-use stays off until an approved successor discloses that purpose, an authorized versioned requirement-policy action enables it, and the applicant has assented to the exact current revision and explicitly selected a sanitized preview. Existing applicants' re-assent path remains unproven; do not rewrite historical consent or run a seeder to publish policy changes.

Focused current-source verification passed 58 frontend tests across photo upload, ICAT guidance, walkthrough and wayfinding; Vitest emitted an existing `TourTriggerGlyph.svelte` initial-value warning. The combined integrated candidate, its browser/PDF smoke and any live photo-prefilled output were not verified in this checkpoint. The earlier isolated combined-form proof and its numbering limitation remain documented in the ICAT HANDOFF. Current live services were not changed.

Next: coordinate any actual shared-file or publication conflicts without pausing isolated work; provision approved persistent capacity or identify specifically approved removable material; reconstruct separate app and queue candidates from the then-current effective mounts; retain old frontend assets; run focused integrated synthetic browser/PDF checks; obtain a fresh paired backup under actual writer closure; apply only approved prerequisites; publish the independently ready non-photo slices; and address photo privacy and activation separately. Do not infer that a successful upload or an existing room authorizes photo use or destination assignment.

The founder clarified that the optional photo should be usable both during `/apply` and later on the existing applicant's application page, using the same document-requirement workflow. This does not waive explicit preview/selection or the current-privacy-assent gate. The existing-applicant re-assent journey must be traced and, if missing, implemented and verified before offering photo prefill to applicants whose earlier privacy revision lacks this purpose; do not infer consent from an earlier upload.

Read-only source tracing found that the local portal already exposes optional upload, preview and photo selection, but no existing-attempt privacy re-assent route or follow-on receipt. Its selection can appear successful even when `IcatApplicationFormContext::photoPrivacyAssentIsCurrent()` rejects the original application consent as stale. The current intake-consent contract governs initial submission, not post-submission assent. Before enabling this path, the ICAT owner must specify and implement a current-revision re-assent flow that preserves the original consent provenance and makes portal selection status agree with print eligibility. Reuse the existing designated policy and immutable revision/digest; do not overwrite or infer the original assent. No new consent behavior was implemented or published in this checkpoint.

Additive frontend seam: retain the live SHS/GWA form and add the photo-pending callback/submit guard in `Apply.svelte` together with the complete preview/selection lifecycle in `AdmissionDocumentUploads.svelte`. The existing `MyApplication.svelte` already routes its checklist through `DocumentRequirementsPanel.svelte` to `AdmissionDocumentCopyReview.svelte`; reuse its portal-only photo branch instead of introducing a second document UI or changing staff/history modes. Preserve suggestion matching, the three released walkthrough components and the independently published CTA stylesheet. Both local manifests differ from the public `6835185a…` manifest; reconcile against the effective live-equivalent source and emit a coherent additive asset closure, not either local build or a partial chunk copy.

## Founder storage and reset direction — 2026-10-30

This is a pre-production demo. The target is one unified, reproducible release and a freshly seeded demo, not indefinite retention of old builds, proof artifacts or backups. Preserve all Git commits, ongoing session work and current live behavior while reconciling the release. Verify what the seeders recreate and identify anything they do not. Once the integrated release is verified, present the exact obsolete copies and data to remove; do not retain them merely because they are historical. Do not delete currently mounted files or unresolved objects without an explicit disposition. No Git reset, history rewrite or blanket cleanup.

The founder selected replacing the live demo data, subject to the stated pre-reset inventory and seed-coverage checks. This is not a blanket disposition of preservation-only objects or approval to erase an unidentified runtime. The documented custody transition and live-release safeguards remain applicable until explicitly resolved; older preservation checkpoints above are evidence of their respective times, not an instruction to retain demonstrably obsolete artifacts indefinitely.

### Unified release and fresh demo — coverage gap

The requested one-build replacement has no developer-ready deployment change yet: `openspec/changes/isolated-full-system-beta-deployment/` contains only `.openspec.yaml`, without proposal, design, specs or tasks. `institution-only-production-seed-baseline` has a separate reviewed planning scope, but its seed-manifest and isolated acceptance tasks remain open; the existing default reset is not that manifest and clears private files before reseeding. A dependency-complete live app/queue/maintenance source reconciliation and a verified fresh-demo seed recipe must therefore be specified under the appropriate owners before a build or reset is represented as authorized and reproducible.

After the founder-approved cleanup of stopped Open Design and Org Scheduler containers and images, the root filesystem measured 4,917,960,704 free bytes. The previous guarded release measurement required 4,722,836,330 bytes before candidate staging; this leaves approximately 195 MB above that historical threshold, not the approximately 2 GiB staging envelope estimated by the independent reviewer. These are point-in-time values; rerun the exact preflight after capacity is provisioned and before release. The active app manifest was rechecked as `895f377b768d0a02e362f6cf10d6e2f913d8e4e9562c3cb47180ad62edb10614`, incorporating the later two-choice release. No new candidate, seed, reset, deployment or cleanup of NEXIAM/Serbizyu was performed in this checkpoint.

The founder subsequently approved removal of only `/home/user/Projects/StudentHub/researches/capstone/open-design/node_modules`. After verifying its canonical non-symlink path, no active overlapping container mounts and no reported open files, that directory was removed without traversing other filesystems. Its project lockfile, `.od` data directory and `open-design_open_design_data` Docker volume remain. Although `du` reported 1,449,930,752 allocated bytes for the directory, observed root free space increased only from 4,917,428,224 to 5,004,324,864 bytes, approximately 87 MB; concurrent host activity and shared storage mean the directory's `du` size was not a reclaim guarantee. The unified deployment authority, source reconciliation and seed-coverage gaps remain open.
