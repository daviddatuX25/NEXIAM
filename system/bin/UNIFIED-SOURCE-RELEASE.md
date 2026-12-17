# Unified source-only release — runbook and execution evidence

Owner: `isolated-full-system-beta-deployment`. This cut preserves the existing
`document_submission_demo` database, named storage, credentials, runtime settings
and current behavior. Reset/reseed, custody disposal, data replacement, OMR/CMI,
other projects, cleanup and migrations other than the two explicitly pinned
nullable additions below are outside scope. This document supersedes the earlier preparation-only draft.

**R3 is now the current frontend authority; R2 remains the mounted PHP/runtime
and recovery baseline. Keep both `.cache/unified-source-release-20261101-r2` and
`-r3`, and this integration worktree.** Frontend source is
`d8e52e4080943cc6254c8eb1717ff2330a4f7364`, manifest
`1676fd731f0a13507e5bc0c65162c24ece02071a7f39ccc6bbda3af6fe7e08e4`;
PHP/runtime remains B325, with no service restart/data operation.
R2 check/rollback examples below are historical, not current authority.
Use `publish-frontend-successor.py check|rollback|recover` with the exact R3
plan/authority/base/manifest pins in the owning HANDOFF. Never replay R2 or remove
assets a new page may reference.

## Delivered source and verification boundary

- `bin/publish-unified-source-release.py`: explicit `prepare`, read-only
  `preflight`, guarded `activate`, identity-checked `rollback`, and explicit
  compatible-generation `drain-worker` recovery.
- `bin/inspect-unified-source-release.py`: optional read-only private evidence
  capture; also supplies shared inspection/hash/error-handling primitives.
- `bin/confined-unified-release-rehearsal.py`: filesystem-confined launcher for a
  parent-approved neutral driver and dedicated neutral Docker endpoint.

The published application source is
`b325af2a782523dba25edc9736c08aefea81f20f`. App, queue and maintenance use one
protected source/vendor/frontend set; the existing database, storage and
service-specific configuration remain in place. Use the matched frozen-operation
runner below for this release, not a newer publisher against an older plan.

Original feature tests and the byte-identical frontend builds remain attributed
to `67ca64391468db4010978c44d4d024b02e0013fc`; the application/frontend Git trees
are unchanged in the operations-only release revision. The final manifest is
`e554aa20bfac9c905a084d525a69f5ca531732670402338e36ec3b209b10f9d8`,
574 files/551 entries. Do not relabel those original tests as fresh runs.

Actual preparation, preflight, writer fencing, both exact migrations, startup and
public/mobile/desktop checks are recorded in HANDOFF. Thirteen neutral
orchestration outcomes and a separate cold HTTP/cache proof have explicit
synthetic/rootless limits; they are not authenticated applicant, real-photo,
desktop-Word or physical-print acceptance. The guarded pre-start completion and
permanent mountpoint repair are separately committed and reviewed.

`prepare` requires an exact full committed revision and archives that revision,
never a dirty checkout or the candidate's ignored `.env`.

## Current source-only recovery, not fresh-demo recovery

`prepare` makes **new private recovery copies of effective incumbent code bind
sources** for app, queue and document-maintenance, including their different root
snapshots, nested overlays, direct checkout files and vendor. Shadowed storage,
build, vendor and tmpfs paths are excluded from parent-root copies and handled
through their actual mounts. SQLite contents are never hashed or copied; see the
explicit in-place auxiliary-data bindings below. Copies are checked
against their preimages, file hashes/modes are pinned, and the protected tree is
fsynced. No original source or dependency is moved, chmodded, overwritten or
removed. The rollback recipes use these protected copies, not mutable checkout
binds. The actual service-specific environments, commands, resource/security
settings and original network identities are preserved in private recipes.

Both candidate and rollback build roots retain the complete old-plus-new asset
union, with distinct root manifests and checksum-addressed historical manifests.
Equal-path equal-byte assets are reusable; any differing-byte collision is a hard
refusal, not an overwrite. Files not listed in manifests, including workers/WASM,
are copied and hashed too. Rollback build roots hard-link only files in the new
owned union; no hardlinks to mutable original assets are created.

**Ordinary rollback is source/config/assets only.** It preserves the same live
DB/storage and retains both approved nullable columns and their migration ledger
entries if present.
No full database clone, storage replacement, reset, seed or data restore is
required or performed by these tools. The old fresh-demo clone/paired-backup/
ClamAV-signature formula is **not** the budget for this source-only publication.

This distinction matters: live custody currently has 11 entries, one registration
operation and zero recovery bindings. Its retained pre-registration paired backup
is not a current data-recovery point, and production custody rebind/rollback is
still prohibited by its owner. Those facts continue to block a data replacement
or cross-root emergency restore, **not a source rollback which leaves the current
DB/storage/custody identities intact**. Do not change `APP_ENV`, bypass custody
checks, drop saved rows, or invoke a data restore to recover an ordinary source
cutover. If a later operation requires data restoration, stop for the separate
storage-owner-approved paired recovery contract; this tool supplies none.

## Pre-publication target observation (2026-11-01; historical baseline)

Project `nexiam-document-demo`; database `document_submission_demo`.

| Service | Exact pre-publication ID | Private IP | Egress IP |
| --- | --- | --- | --- |
| app | `5936eaca7df7353b16b4d306d2e080fb074fd63b79f7e8b5a94894d61f518147` | `192.168.224.5` pinned | `192.168.208.4` |
| queue | `642988b8f97655836b7cf508ae54acc97135273eaf0c4415dd08902d9ce22132` | `192.168.224.6` pinned | `192.168.208.3` |
| document-maintenance | `814ebaf3785d19df23cc1cb991909d13e0a650573b8f8f2b5181c9f813a5a695` | `192.168.224.7` currently dynamic | none |
| postgres | `0248ade9e83058e557cc22ae1990d82dcee0ab575c57602d96c2eb8c3f08b1f1` | unchanged; never recreated by this tool | none |

All three application services use image
`sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579`,
UID/GID `1001:1001`, read-only rootfs, `docker-php-entrypoint`, `/var/www/html`,
`unless-stopped`, and no published container ports. They share writable volume
`nexiam-document-demo_document_demo_app_storage`. Nonsecret DB settings agree:
`DB_HOST=postgres`, port `5432`, `DB_DATABASE=document_submission_demo`, empty
`DB_URL`; cache/queue use database. **Other environment settings may differ per
service and are not printed or collapsed into one shared environment.**

Actual networks:

- `nexiam-document-demo_document_demo_private`, ID
  `37fc24a8f19579b188993b027b982bb267fc3f94a4c4ed1e6b029bbb9c1eedf0`;
- `nexiam-document-demo_document_demo_egress`, ID
  `565a76ccf56a9365a64da747cea4f6d3b77ceb25c0977fa1a75c74731cf19bb5`.

The tool keeps existing external networks/volumes and pins **every current
address/alias**, including maintenance `.7` and app/queue egress addresses, before
starting recreated services. It checks stopped IPAM settings and running actual
network IDs/addresses. The existing incident demonstrated that dynamic queue
allocation can steal the app's ingress address; startup order alone is not a fix.

### Actual ordered Compose label stacks

Paths below are relative to the original `system/`, not the isolated candidate.
They were obtained from current Docker labels; no Sail/default checkout runtime
is substituted.

**App**, working directory `storage/app/private/qr-chooser-release-20261029`:

1. `storage/app/private/qr-chooser-release-20261029/app.release.private.json`
2. `storage/app/private/qr-chooser-release-20261029/ingress-ip.private.json`
3. `storage/app/private/bulk-create-live-20261030/compose.override.yaml`
4. `storage/app/private/icat-email-release-20261031-a6f19c/app.email-source.override.yaml`
5. `storage/app/private/icat-email-release-20261031-a6f19c/assets.email-union.override.yaml`

**Queue**, working directory `storage/app/private/strand-simplification-20261029`:

1. `storage/app/private/strand-simplification-20261029/queue.release.private.json`
2. `storage/app/private/icat-email-release-20261031-a6f19c/queue.email-source.override.yaml`

The incumbent queue profile is `incumbent-queue`.

**Maintenance**, working directory original `system/`:

1. `compose.document-demo.yaml`
2. `storage/app/private/upload-storage-release-20261029-Ui1TQC/compose.release.private.yaml`

The protected interpolation contract is
`storage/app/private/document-demo-release-xa2i_tna/deployment.env` (0600).
Preparation renders these real stacks privately, checks their declared environment
against the actual containers, and writes complete private recipes with the actual
service environment. Literal dollar signs are escaped when writing Compose JSON,
so a second interpolation cannot silently alter a secret. No recipe/raw-inspection
contents are printed. All extracted config/env files are new ignored 0600 files
under a new 0700 release directory; stdout contains only nonsecret status/pins.

### `.env` preservation

Read-only metadata checks found **no `.env` file in any of the three currently
mounted root snapshots**. Thus the current effective Docker environment plus
protected rendered configuration is the relevant incumbent configuration; the
original checkout's `.env` must not be adopted blindly as a substitute. If a root
`.env` exists at preparation, the tool binds its protected recovery copy into the
candidate per service. It never adopts an ignored candidate `.env`.

The parent-created empty ignored candidate `.env` is only a synthetic proof mount
point, not live configuration. `git archive` excludes that untracked/ignored file;
committed private `.env` files are refused. Candidate source is mounted read-only,
with service-specific original environment preserved from inspection.

### Effective source and artifact pins

App root: `staff-credentials-release-20261029-r1/app-source`; queue:
`staff-identity-release-20261029-r1/queue-source`; maintenance:
`icat-review-fixes-20261027/source` (all under original private storage).
Nested overlays and three direct checkout file mounts remain present currently;
all three bind original `system/vendor`. Read-only binds do not freeze host bytes.
The new candidate replaces these PHP/source overlays with one committed private
source root and one private vendor; rollback uses protected incumbent variants.

| Artifact | SHA-256 |
| --- | --- |
| Live app manifest | `a17d1f3d468ab004281d7fafef55afd4eb528222e9246b955b432d3444ff1029` |
| Live queue manifest | `38684072ebc317887f61b20300e168d055fb9ce4e269716bcc4b5934384abd77` |
| Live maintenance manifest | `27a9d5559ab2ddb244e11ada210ca803623f114f3c01356d19e4529f1a5260b9` |
| Final selected manifest | `e554aa20bfac9c905a084d525a69f5ca531732670402338e36ec3b209b10f9d8` |
| Existing email-only guard | `6e54bd2ec8b0b1664c424387269e2231dfae9f5e3e7730fc6a3da73a70157863` |
| Existing format-5 journal | `2c82dd88f33780b4a8308554e240f8744c38a412b5a2ef8ac43433a92822b792` |

The existing email-specific guard was read, **never invoked/imported/copied**.
The old journal reports `candidate-live` and remains unchanged. The new tool uses
its own format and journal, and pins the old authority journal as a handover
precondition. It reuses the demonstrated environment-order normalization,
stop-only drain/closure gates, stopped recreation, explicit IP pinning and
journaled recovery conventions, extended to **all three** source consumers.

## Workload and source-only capacity

Read-only aggregates at inspection: jobs 0; nonterminal/claimed print jobs 0;
nonterminal/claimed print items 0; prepared transactions 0. Six historical failed
jobs remain untouched. One other DB session was observed, idle, from queue `.6`.
These observations **are not a writer fence** and are not permanent pins.

Running writable-volume consumers are the three target services; Kit-repair
`63bcab05740e4b5a18405c292b548ea83fba62fc7a23d26879d7fc90ef37bb00`
is read-only and unchanged. Storage-init is stopped and must not restart. The tool
rejects unknown running volume writers and, after stopping the three writers,
requires **zero other DB sessions** and no queued/nonterminal/claimed print work
or prepared transaction. Direct host SQL, external app/CLI, failed-job retries,
source-file edits and other publishers must be excluded by the explicit operator
window; a one-time zero count alone cannot fence future connections.

Fresh root/Docker/candidate available space was **6,023,540,736 bytes** with
**7,059,092 free inodes**. Candidate build apparent size: **15,890,898 bytes**;
vendor: **211,424,665 bytes**; live email asset union: **272,024,706 bytes**.
The three old root snapshots are approximately 437–439 MB each. `/tmp` is volatile
memory-backed storage and is not used for persistent release/recovery.

The preparer selects `system/` from the repository root (`SYSTEM.parent`) for
both Git inventory and archive extraction, and rejects an empty committed source
inventory before creating the release directory or copying any recovery trees.
It calculates the **actual source-only incremental budget** from Git object
sizes, protected incumbent bind copies, private candidate vendor and full asset
union, plus block/metadata allowance and 64 MiB operational headroom. It
streams the committed archive instead of retaining a second archive file, reuses
one protected copy per identical source path, and hard-links only owned union
files into rollback build roots. It retains the existing **2 GiB physical floor**,
checks headroom during staging and again on candidate/Docker filesystems during
preflight/publication. No full database/storage clone, paired fresh-demo backup or
new scanner-signature budget is charged to this source-only cut. No capacity pass
from new tooling is claimed until parent runs it against the final commit/layout.

## Two exact approved additive migrations — NOT RUN

Only these **two fixed paths and source hashes** are accepted. There is no CLI
migration-path input, directory migration, generic migration runner, backfill,
seed/reset or automatic `down()` operation. Preparation requires both exact files
in the final committed archive and records both path/hash pins in the reviewed
plan. Each column/ledger pair must be either wholly absent or exactly correct;
an orphaned ledger entry, wrong type/default/nullability or a column without its
ledger is a hard hold.

### 1. Report download filename

File:
`database/migrations/2026_10_28_102456_add_download_filename_template_to_report_templates_table.php`

SHA-256: `47af5c181a24582c0bc3add416ac5e7517c5750e6807fe9fb8893dff16852595`.

```sql
ALTER TABLE public.report_templates
    ADD COLUMN download_filename_template varchar(160) NULL;
```

The filename column and ledger entry were absent in the earlier live inspection.
The future exact-target guard determines their current state afresh. Missing
schema requires explicit `--apply-filename-column` before any writer is stopped.
Postconditions are `character varying`, length 160, nullable YES, default NULL,
and exactly one ledger row for that migration.

### 2. Published exam schedule interval

Owner-supplied exact file:
`database/migrations/2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table.php`

SHA-256: `d60dcc868b76e4e770bf0cc070f1a9badcbb83f993f80f9a4b5f9032a18d9aaf`.

```sql
ALTER TABLE public.exam_sessions
    ADD COLUMN published_schedule_snapshot jsonb NULL;
```

No default, backfill or data update. Missing schema requires the separate explicit
`--apply-published-schedule-column` flag before any writer is stopped.
Postconditions are PostgreSQL `jsonb`, no character length, nullable YES, default
NULL, and exactly one ledger row for this migration. This agent did not inspect
or mutate live values or run the migration.

The owner reports that the old notification-policy representation is restored
byte-for-byte. The schedule snapshot is a separate nullable column: it is **not**
an extra nested key in `notification_policy_snapshot`, which would break the
incumbents' strict policy decoders. No migration rewrites that policy. The source
owner owns the model cast, publishing behavior and cross-version acceptance.

### Fixed execution and source rollback

With all three writers stopped, managed/queue/print states quiet and all other DB
clients closed, activation runs each missing, explicitly authorized path in its
own one-shot candidate app. Existing cache/view parent preparation, preserved
service environment, private vendor and PostgreSQL lock/statement timeouts apply
to **each** operation. After each, it checks the exact schema/ledger and client
closure. Both exact pairs must pass before candidate services start.

The only possible Artisan paths are these two, documented for review and **not
executed here**:

```sh
php artisan migrate --force --no-interaction \
  --path=database/migrations/2026_10_28_102456_add_download_filename_template_to_report_templates_table.php
php artisan migrate --force --no-interaction \
  --path=database/migrations/2026_11_01_120000_add_published_schedule_snapshot_to_exam_sessions_table.php
```

**Source rollback retains both columns and ledger entries if present**, including
when the first addition succeeds and the second operation is interrupted or
fails. It runs neither `down()` and never restores an older database. The
incumbents ignore the extra nullable columns while their original notification
policy remains unchanged. Structural compatibility is not a claim that all
old/new print, schedule/replay and download contracts have passed: parent must
prove them using the actual source generations without rewriting historical
pins or receipts. A schema mismatch or unresolved operation remains held, never
silently repaired by blanket migration or data reset.

## Root build-link disposition, public storage, and managed-storage fence

Parent actually ran the collector and reported a refusal at the root
`node_modules` symlink. Its exact target is
`/home/user/Projects/NEXIAM/system/node_modules`; parent established that this
host-only link does not resolve inside the live app container. That observation
is accepted as ground truth, not rerun by this agent.

Only this exact **root** build-dependency link is now classified as
`host-only-build-dependency-link-not-runtime`. The observer records its own
lstat/readlink metadata under `excluded_build_artifacts_metadata_only`, without
following, opening, hashing or copying target contents. The publisher excludes
that path from protected code copies. All other unexpected source symlinks remain
refused; no global node_modules/symlink exception was introduced. Actual runtime
`vendor` stays separately copied, pinned and mounted. Reuse a new observation
output name: an earlier private partial capture is not a completed inventory and
is not overwritten or cleaned by these tools.

Git normally omits `public/storage`. The preparer now explicitly creates the
canonical **private staged-source** link
`public/storage -> /var/www/html/storage/app/public`, refuses any other existing
type/target, records it as a deployment-derived runtime link and includes it in
the frozen source hash. Recovery code copies retain their existing exact link.
No live `storage:link`, public-data dereference, public-data copy, named-volume
change or Git data addition occurs.

The idle condition now includes managed-storage states, not just queue/print/DB
sessions. Source inspection used the actual lifecycle/stage/stream migrations
`2026_10_25_080000`, `090000`, `100000`, and `ManagedAssetStore` /
`AdmissionDocumentWorkflow` transitions. These tables use string states, not a
separate PHP enum. **No live state counts or schema probes were rerun by this
agent.** Missing tables/columns, null/unknown states, and unresolved operations
fail closed when the guarded read-only SQL is run:

| Boundary | Required closed/non-writing state |
| --- | --- |
| Managed operation receipts | `receipt_state` is `available` or `failed` |
| Capacity reservations | `bound` or `released`; `writing`/`fenced`/`uncertain` and unknown states hold |
| Managed read claims | `closed` with nonnull `closed_at` |
| Destruction claims | `destroyed`/`failed` with nonnull `completed_at` |
| Reconciliation runs | `complete`/`partial`/`failed` with nonnull `completed_at` |
| Public stage receipts | `staged`/`bound`/`expired`/`superseded`/`failed`/`expunged`, `stream_active=false`, lease null |
| Portal stage receipts | `staged`/`bound`/`stale`/`failed`; `processing`/unknown hold |
| Session upload stream slots | Both slot generations and both slot lease fields null |

A completed staged file awaiting application is not an active writer and remains
staged; the tool does not force it to bind. The persistent session generation
counter is not itself a stream; only its active slot fields are checked. An
expired lease or a stopped process **does not** count as a released slot, closed
claim or failed receipt. Unresolved rows require the owning lifecycle's separately
authorized recovery; the publisher never updates, expires, clears, deletes or
retries these rows. Ordinary long-lived preservation/legal holds and references
remain unchanged; source-only publication does not release them or dispose of
held bytes.

The collector records aggregate unresolved counts privately, without owner keys,
filenames, response rows or payloads. Publication checks the combined condition
while draining, again after all writers/DB clients close, and records a fenced
zero-count checkpoint before recreation/migration. A print-worker-only drain also
requires managed-storage quiescence first: it must not masquerade as recovery for
an interrupted HTTP upload or destruction operation. These new gates remain
unexecuted by this agent and require parent review/neutral and exact-target proof.

## Review corrections and exact additional prerequisites

### Docker mount ordering is not semantic drift

Parent's actual second collector run found only nondeterministic Docker `Mounts`
array order; sorting the captured and fresh arrays by `Destination` produced
identical full entries for all three services. That observation is accepted, not
rerun by this agent. Runtime fingerprints now sort the **complete unmodified
mount entries** by unique `Destination` before hashing. Type, Source, RW,
propagation/options and every other reported field remain in the digest; duplicate
or missing destinations are refused. The publisher's mount-map conversion uses
the same uniqueness gate instead of silently overwriting duplicate destinations.
The shared fingerprint correction also applies to non-target/Kit checks and
preparation's final runtime comparison. HostConfig, environment, configuration
and network fingerprint rules are unchanged. Earlier private partial captures
remain evidence, not completed inventories; use a new output directory.

### Complete root and source provenance

The observer now inventories the **complete effective root** after longest-prefix
mount precedence, including `public/index.php`, public assets and arbitrary root
additions. Storage/vendor/build and actual tmpfs mounts are explicitly classified
rather than silently traversed as code. Directory traversal errors are fatal.
Before writing final evidence, source bytes, assets, vendor, configuration inputs
and auxiliary file metadata are rechecked. The publisher repeats the complete
root gate before and after the writer fence. Both Git inventory/archive commands
run from `SYSTEM.parent` with the `system/` path; an empty committed inventory
fails **before** release creation or recovery copying.

Preparation now also requires an **existing parent-accepted provenance receipt**,
not just an entry-manifest digest. Set `PROVENANCE` to its absolute private path
under isolated `.cache` and `PROVENANCE_SHA256` to its reviewed file SHA-256. Mode
must be 0600. Required receipt fields:

| Field | Required value |
| --- | --- |
| `format` | `unified-source-provenance-v1` |
| `source_commit` | Exact final full commit passed to `--commit` |
| `manifest_sha256` | Accepted candidate manifest SHA-256 |
| `composer_lock_sha256` | SHA-256 of that commit's `system/composer.lock` bytes |
| `package_lock_sha256` | SHA-256 of that commit's `system/package-lock.json` bytes |
| `build_tree_sha256` | Publisher `digest(tree(build))`, including every file's SHA/bytes/mode |
| `vendor_tree_sha256` | Publisher `digest(tree(vendor))` for the accepted private dependency set |
| `verification_receipts` | Nonempty list of real parent-reviewed `{path, sha256}` evidence files |

Tree digest means SHA-256 over JSON with sorted keys and compact separators,
using the actual tool's `tree()` record shape; a differently shaped aggregate is
not interchangeable. This receipt binds the **accepted** build/vendor and proof
files to the final commit and lockfiles. The tool verifies it; it never generates
a fake passing test receipt. Verification files must be absolute regular 0600
files, not SQLite databases. They are copied privately and checked, so later
cleanup of an external proof workspace does not strand rollback. The actual
publisher/observer bytes must also match their files in the final commit and are
pinned against subsequent edits. Parent must commit the corrected tooling before
preparing the release.

Every newly copied asset is now checked against its recorded source hash, and the
candidate and each rollback manifest are validated against the finished union.

### Auxiliary SQLite data: preserve the actual file, not an empty replacement

The primary connection is PostgreSQL, but `config/database.php` also defines
`tam` as SQLite. With `DB_TAM_DATABASE` absent its selector is
`/var/www/html/database/tam_evaluations.sqlite`. `TamEvaluation` uses that
connection and `ensureTableExists()` may create a missing file/table; a new source
root without the original file would therefore be an unsafe behavioral change.

For each service independently, preparation records **metadata only** for SQLite
files: exact host/runtime path, inode/device, mode/owner, size and timestamps. It
never opens, hashes, queries, copies, moves, initializes or deletes their contents.
The existing selected TAM file (and existing WAL/SHM/journal sidecars if present)
gets an explicit **read-only bind to the same original file** in BOTH candidate
and rollback recipes, preserving the incumbent read-only root semantics. Original
service-specific files are not merged. A missing selected file, nonempty
`DB_TAM_URL` or an unclassified auxiliary binding stops preparation for an exact
owner disposition; the tool does not manufacture replacement data.

The only new `.sqlite`-named files are **empty private mountpoint placeholders**
under the ignored staged roots, equivalent to the empty `.env` mountpoint used
for proof. They contain no database and are never a runtime fallback: exact
original-file overlays must be validated before startup. Their size remains
pinned to zero. No SQLite enters Git or the committed archive. The explicit
`--confirm-preserve-auxiliary-data-bindings` flag acknowledges this already
in-scope preservation, not a data migration/copy/reset permission.

`docs` is configured only when `APP_ENV=local`; current production services do
not enable it. `DB_DOCS_DATABASE` is not consumed by this inspected config.
Existing `docs.sqlite`, primary-connection-unused `database.sqlite`, TAM backups
and other inactive SQLite files are recorded separately as
`unused_retained_in_original_root`; they remain untouched at their original
locations and are not represented as active new data. **The old source directories
now remain explicit live data dependencies for TAM and may not be retired** until
a separately approved data-binding operation replaces those references.

### Cold bootstrap caches with a read-only source root

Cold package/service generation was exercised in the full candidate HTTP boot and
verified again after live startup. The inspected Laravel source paths are:
`PackageManifest::getManifest()/build()/write()`,
`ProviderRepository::load()/writeManifest()` and
`Application::getCachedPackagesPath()/getCachedServicesPath()/normalizeCachePath()`.
Missing package/service manifests are generated at the selected writable paths;
`APP_PACKAGES_CACHE` and `APP_SERVICES_CACHE` override the bootstrap defaults.

The actual incumbent contract already has bounded rw tmpfs at `/tmp` (128 MiB)
and `/var/www/html/bootstrap/cache` (32 MiB), mode 1777. Its environment selects
`/tmp/nexiam-document-demo/cache/packages.php` and `services.php`, and its startup
commands create that cache parent and the views directory. The recipes preserve
those actual HostConfig/environment/command values; they do not weaken rootfs
read-only mode or expand a shared writable source directory. Preparation refuses
an absent bounded writable cache contract. No old cache contents are copied from
shadowed bootstrap/cache, and committed derived/config/bootstrap cache files
other than `.gitignore` are refused.

After startup, the tool checks only metadata: package/service manifests exist,
cache parents are writable, and config/routes/events caches were not silently
introduced. The one-shot narrow migration explicitly creates the same allowed
cache/view parents **before** booting Artisan; overriding the entrypoint must not
skip the incumbent startup directory preparation. No `config:cache`, route cache,
old config.php, or secret-bearing generated configuration is copied into Git.
Parent still must rehearse the exact committed source/private vendor with **cold
empty bounded caches and the final service configuration**, then exercise `/up`;
SQLite/PHP tests' writable fixtures are not that proof.

### Crash/termination and a failed worker with pending work

Journal replacement now uses a unique mode-0600 temporary file, file fsync,
atomic replace and parent-directory fsync. An interrupted old
`.state.next.private.json` cannot block subsequent state writes or rollback; no
manual deletion of a protected journal is required. SIGINT and catchable SIGTERM
raise the guarded interruption path while the publisher lock is held. It records
confirmed/unconfirmed stops; a second catchable signal is ignored during that
short error-fence attempt. SIGKILL cannot run cleanup, so persisted intent/ID
boundaries remain the recovery authority.

A stopped/failed queue with pending work is **not** made idle by clearing rows or
blindly retrying failed jobs. Under the same reviewed plan and renewed exclusive
window, use the explicit worker-only operation only after parent/printing-owner
proof that the selected protected generation can process the pending payloads:

```sh
python3 system/bin/publish-unified-source-release.py drain-worker \
  --release "$RELEASE" --plan-sha256 "$PLAN_SHA256" \
  --confirm-exclusive-writer-publisher-window \
  --confirm-reviewed-recovery-rehearsal \
  --worker-generation "$COMPATIBLE_GENERATION" \
  --confirm-compatible-worker-generation
```

`COMPATIBLE_GENERATION` must be `candidate` or `rollback`, bound to actual
compatibility evidence, not chosen speculatively. Only that queue is recreated;
HTTP/maintenance stay stopped. Existing print claim tokens or prepared
transactions are a hard owner-recovery hold and are never cleared. The worker
uses the ordinary queue lifecycle, does not invoke `queue:retry`, drains pending
work, and is stopped again with full closure/idle checks. All three writers then
remain fenced for ordinary guarded rollback. Failure records unconfirmed stops,
including queue for this operation. No source tool repairs unresolved domain
claims or rewrites historical print receipts.

### Confined neutral harness: no access to live host paths

Do not point the activation CLI at a different Docker context and call it
isolated: it still has hard-coded host authority paths. The new launcher requires
**bubblewrap**, a standalone synthetic fixture repository, a hash-approved parent
driver/target fixture, and a **dedicated neutral Docker daemon** exposed only by
an operator-owned 0600 Unix socket under isolated `.cache`. Its daemon name must
start `nexiam-neutral-` and match an explicit daemon ID; live target IDs must be
absent. Do not provide a proxy to the live Docker daemon, a daemon with host-private
mounts, or `/var/run/docker.sock`.

The launcher uses a new filesystem/user/PID/network namespace, clears host
HOME/Docker/Git configuration, mounts only system binaries, synthetic fixtures,
the private fixture scratch and that dedicated endpoint. It requires the two
fixture tool files to be **byte-identical to the actual reviewed tooling** and
loads them read-only at their real absolute fixture paths, with no different-file
overlay or rendered-recipe rewriting. The original checkout/private paths remain
absent; only empty necessary ancestors of the specific fixture/socket paths are
created inside confinement.
It overrides every target/path/reader pin from the neutral target fixture before
handing the real function globals to the driver as `PUBLISHER` and `COLLECTOR`.
The driver's output goes to a new 0600 private log, not chat. The actual launcher
completed the recorded thirteen-outcome neutral rehearsal; its manual plans,
minimal fixture workers and rootless privileged/init adaptations remain explicit
limits, not production-equivalence proof.

Required target fixture keys are `project` (`nexiam-neutral-*`), `storage`
(project-prefixed), `database` (`neutral_*`), `pins` (app/queue/maintenance/postgres),
`kit_id`, `image`, and absolute sandbox paths `original`, `email`, `deployment_env`,
`journal` at their **actual host absolute paths below `$NEUTRAL_FIXTURE`**, plus
`journal_sha256`. Fixture-root must contain a standalone `.git` directory and
`system/bin` with byte-identical publisher/observer files. It must not be a linked
worktree reaching the original repository.

**The fixture and scratch have the same absolute paths in the client sandbox and
the neutral daemon's host namespace.** Set
`NEUTRAL_SCRATCH="$NEUTRAL_FIXTURE/system/.cache"`. The launcher binds fixture-root
read-only **to itself** and that exact scratch directory read-write **to itself**.
A private existing scratch may be retained for interrupted recovery; new unique
0600 logs and an exclusive harness lock prevent overwrite/concurrent execution.
The Unix endpoint is also mounted at its real absolute path, outside the fixture
tree, with a cleared Docker client configuration. Neither `/work` translation nor
mocked/rewritten bind-source recipes is used. The unchanged tools derive `SYSTEM`
and emit all source/vendor/build/recovery bind paths from this real fixture path;
the external rootless daemon consequently resolves the same files the client
actually wrote. A containerized neutral daemon would also need that fixture at
the exact same absolute path in its own host namespace.

The fixture, private cache and original authority copies must all be synthetic.
The driver receives `NEUTRAL_ROOT` and `NEUTRAL_SCRATCH` as these actual absolute
paths; update its target fixture's authority paths accordingly. Supply a driver
that exercises real journal/Compose/start/stop and failure paths; the launcher
does not fabricate cases or passing evidence.

```sh
python3 system/bin/confined-unified-release-rehearsal.py \
  --fixture-root "$NEUTRAL_FIXTURE" \
  --targets "$NEUTRAL_TARGETS" --targets-sha256 "$NEUTRAL_TARGETS_SHA256" \
  --driver "$NEUTRAL_DRIVER" --driver-sha256 "$NEUTRAL_DRIVER_SHA256" \
  --scratch "$NEUTRAL_SCRATCH" --docker-socket "$NEUTRAL_DOCKER_SOCKET" \
  --neutral-daemon-id "$NEUTRAL_DAEMON_ID" --neutral-daemon-name "$NEUTRAL_DAEMON_NAME"
```

All host harness inputs/socket/output must be in isolated ignored `.cache`;
scratch must be exactly `$NEUTRAL_FIXTURE/system/.cache`, owned by the operator
and mode 0700. The dedicated socket must be outside the fixture tree. Missing bubblewrap, endpoint, fixtures or driver is an
**exact rehearsal prerequisite**, not permission to expose live paths or claim a
mock/no-op as proof. Parent reports rootless daemon startup is currently blocked
by missing `newuidmap`/`newgidmap` and the required interactive sudo setup; the
human setup command was already provided. This agent did not install helpers,
start a daemon, or execute a rehearsal. These remain exact external prerequisites.
The host sandbox does not replace separate real application/PDF/DB/auxiliary-data
binding and cold-start acceptance.

## Operational sequence and failure recovery

1. Parent fixes/proves all applicant failures, reviews the full source selection
   and commits it. Prepare exactly that commit and its accepted complete build.
2. `prepare` is serialized in the isolated cache, reads only live metadata/source,
   privately snapshots recovery sources/config, stages committed source/vendor and
   additive assets, and writes a digest-bound plan and `prepared` journal last.
3. Read-only `preflight` checks target IDs, non-target identities, protected
   recovery/artifact pins, recipes, source drift, capacity and workload. It does
   not stop a service or authorize publication.
4. After parent reviews the plan and neutral-harness rollback proof, obtain the
   explicit **exclusive writer/publisher/source-edit window**. Mutation acquires
   the existing email guard's `.activation-guard.lock` **and** the new release's
   `.publisher.lock`. This excludes that old cooperating publisher; an unrelated
   new lock alone would not. Other release tools/CLI writers require the same
   coordinated window, not an assumption that all publishers honor this lock.
5. Fence maintenance and HTTP, drain all existing queue/print work under current
   worker code, stop queue, require complete DB-client closure and recheck idle.
   No global maintenance marker or queue-restart signal is altered. Historical
   failed jobs are not retried or cleared. Store the fenced high-water/count
   checkpoint and journal/fsync every create/start intent and resulting ID.
6. Recreate only the named targets with `--no-start --no-deps --no-build --pull
   never --force-recreate`. Verify stopped containers' exact image, semantic
   Config/HostConfig, full mount map and pinned networking before starting any.
   Apply only the two separately flagged, fixed additive migrations as needed.
7. Start queue, maintenance and app in that order, checking exact IDs/config,
   actual network addresses, unchanged markers and dedicated app `/up`. No
   generic GET smoke is used: some domain GETs can mutate state. Parent's bounded
   authenticated applicant acceptance remains required before live use.
8. On error, journal the held phase and try to stop app/maintenance; any stop that
   cannot be confirmed is explicitly recorded in `unconfirmed_stops`. Do not
   interpret a held error as proof every process is stopped. Inspect the protected
   journal. `rollback` accepts only recorded IDs or an exact stopped generation
   at its journaled in-progress create boundary; disappearance is accepted only
   at that same create boundary. It refuses foreign/newer releases.
9. Under a renewed exclusive window, `rollback` fences/drains the current
   generation, recreates all three from the protected incumbent recipes and
   starts them with both asset generations retained. It keeps DB/storage and the
   additive column unchanged. Rollback may be retried from its journaled
   interrupted phases; a completed rollback is verified before reporting it as
   already complete. Stuck/claimed work, unknown clients or changed authority is
   a real hold, never cleared or special-cased automatically.

No automatic fallback drops tables, restores data, clears queues, removes source
copies, prunes Docker, or cleans other projects. Incumbent copies, both asset
closures, the old journals and the new recovery plan remain until separately
approved exact-path retirement.

## Preparation interface and matched recovery commands

All commands below refer to the isolated checkout. Its `system/.cache` is owned
`1001:1001`, mode **0700**. Keep it private; neither tool silently changes existing
permissions. Preparation examples describe the interface, not permission to replay
this already-published cut. A successor release needs newly reviewed target pins.

```sh
chmod 0700 system/.cache
```

Set `FINAL_COMMIT` to the parent-created full 40-character release commit, and
`RELEASE` to a **new** absolute direct-child directory under isolated
`system/.cache`. These are required operator inputs, not inferred branch HEAD.

```sh
python3 system/bin/publish-unified-source-release.py prepare \
  --release "$RELEASE" --commit "$FINAL_COMMIT" \
  --build "$PWD/system/public/build" --vendor "$PWD/system/vendor" \
  --manifest-sha256 e554aa20bfac9c905a084d525a69f5ca531732670402338e36ec3b209b10f9d8 \
  --provenance "$PROVENANCE" --provenance-sha256 "$PROVENANCE_SHA256" \
  --confirm-preserve-auxiliary-data-bindings
```

The safe stdout result supplies `plan_sha256`. Review the protected plan privately;
set `PLAN_SHA256` to that exact reviewed value. **Read-only dry run:**

```sh
python3 system/bin/publish-unified-source-release.py preflight \
  --release "$RELEASE" --plan-sha256 "$PLAN_SHA256"
```

Only after review, actual rollback rehearsal, fresh capacity/preflight and the
exclusive window, the separately authorized operator may use:

```sh
python3 system/bin/publish-unified-source-release.py activate \
  --release "$RELEASE" --plan-sha256 "$PLAN_SHA256" \
  --confirm-exclusive-writer-publisher-window \
  --confirm-reviewed-recovery-rehearsal --apply-filename-column \
  --apply-published-schedule-column
```

For the current published r2 release, use its unchanged plan and frozen tools.
The runner verifies both frozen tool hashes before loading them and restores only
the validated operations namespace; it does not weaken target/lock/schema guards.
Read-only domain/runtime verification still acquires the existing lock files:

```sh
RELEASE="$PWD/system/.cache/unified-source-release-20261101-r2"
PLAN_SHA256=238b38eab4fcc211391a37ec0b10844c9279e53b7a2c7ed5c49a406cd7cddb4b
python3 system/bin/operate-frozen-unified-source-release.py check \
  --release "$RELEASE" --plan-sha256 "$PLAN_SHA256"
```

Source-only rollback requires a renewed exclusive window and preserves the same
database/storage plus both nullable columns and ledger entries:

```sh
python3 system/bin/operate-frozen-unified-source-release.py rollback \
  --release "$RELEASE" --plan-sha256 "$PLAN_SHA256" \
  --confirm-exclusive-writer-publisher-window \
  --confirm-reviewed-recovery-rehearsal
```

Never replay closed r1. If work/claims block recovery, use the matched runner's
explicit compatible-generation `drain-worker` interface only after its existing
compatibility/owner prerequisites; no queue, claim or custody row is cleared.

The rehearsal flag is an operator attestation to real parent-reviewed evidence;
it does not run or claim a rehearsal. Do not pass it until that evidence exists.
The existing email-specific script is not the rollback command for the new cut.

Historical pre-publication raw observation interface (current pins must be repinned for a successor):

```sh
python3 system/bin/inspect-unified-source-release.py \
  --output "$PWD/system/.cache/unified-release-observation-20261101"
```

Use new output names. Partial 0600 files without the final inventory/plan are not
a completed capture. Do not print private plans, environments, raw Docker
inspection, Compose output, applicant data or credentials into chat/Git.

## Verification and permanent preparation safeguards

The latest HANDOFF and private accepted receipts identify exercised checks and
remaining limits; the list below is not a blanket acceptance claim.
The client deadline is 360 seconds, beyond Docker's unchanged 300-second stop
grace. A stopped writer still must pass actual claim/managed/client closure gates.
Preparation now creates every nested candidate bind/volume/tmpfs mountpoint before
pinning/durability and records directory mode/UID/GID separately from file hashes.
Missing directories, symlinks, nonempty file replacement, metadata drift and
absolute/parent-relative suffix escapes fail closed. Focused filesystem regression:

```sh
PYTHONDONTWRITEBYTECODE=1 python3 -m unittest discover \
  -s system/tests/Unit -p test_unified_source_release_mountpoints.py -v
```


- Syntax/import without persistent bytecode; private modes; secret stdout/stderr
  sentinel (including literal dollars); duplicate environment keys; symlink/path
  refusal; no adoption of empty candidate `.env`.
- Real prepared recipes reproduce current semantic Config/HostConfig and every
  source/storage/network boundary before any service starts; current `.5/.6/.7`
  and egress IPs remain stable; only three services can be touched.
- Neutral isolated activation/rollback using the **actual tool paths**, then queue
  exit, interrupted create (including missing target), partial start, held DB
  clients/print claims, stale IDs/newer release, lock contention and source drift.
- Full old/new asset inclusion and differing-byte collision rejection; workers/
  WASM survive activation **and rollback**; candidate and rollback manifests differ
  only by intended generation selection.
- Both exact migration/ledger postconditions in a disposable DB, including each
  absent/present combination and partial success; lock timeout, no unrelated
  migration, retention of both nullable columns on source rollback; old/new
  print-job compatibility and no pinned-receipt rewriting.
- Final committed candidate's parent-owned applicant, PDF/queue/download,
  staff-flow and responsive/offline acceptance. Neither an Alpine orchestration
  harness nor `/up` proves those domain behaviors.

Parent owns the OpenSpec/HANDOFF/master checkpoint update; this agent's write
boundary excludes those files. Preserve existing credentials and developer/demo
state; no seed/recreate commands change in this source-only cut.
