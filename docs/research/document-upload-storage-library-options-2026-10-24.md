# Document upload and storage library options

**Research date:** 2026-10-24  
**Status:** Planning research only. No package was installed, no runtime configuration or application data was changed, and no library choice is implementation approval.

## Recommendation in brief

Start with Laravel's existing filesystem abstraction and a dedicated **private local disk**, with NEXIAM-owned upload metadata and lifecycle actions. Keep document submissions separate from the form-js question/answer editor and from existing clearance verification. Do not expose a file through a public disk, a raw Media Library URL, or a generic download route. A single staff-facing metadata list can be useful, but it should be a scoped projection of document-submission records authorized for the current actor/resource under GF-21—not a global `media` browser with bulk delete/export.

For the Svelte upload widget, **Uppy is the stronger candidate** if the upload experience needs resumability or richer progress/retry UX. Its official Svelte package targets Svelte 4/5 and is MIT-licensed. For small, bounded documents over ordinary multipart requests, a native NEXIAM Svelte file input may be the still-more-conservative option. FilePond is a viable UI alternative, and its core documents chunk/resume mechanics, but the official `svelte-filepond` adapter's published manifest is old (0.2.2, Svelte 3-era development dependency, no declared Svelte peer range); prove Svelte 5/Inertia lifecycle compatibility before selecting it.

**Spatie Laravel Media Library is optional, not a document-security subsystem.** Current v11.23.10 package metadata permits PHP 8.2+ and Illuminate 12 or 13, so its declared constraints match the greenfield `system/` Composer requirements. It offers media-to-Eloquent association, disk selection, conversions, and customization hooks. It does not itself provide upload authorization, malware quarantine, institutional review/evidence semantics, immutable replacement history, retention policy, or a correctly scoped NEXIAM export/deletion workflow. Prefer native Laravel storage + a small domain-owned metadata model for an initial document cut unless conversions / media-management features justify the extra dependency.

## Version and compatibility check

The relevant target is `system/`, not `legacy_codebase/application/` (which is a legacy reference/runtime with different versions).

| Manifest | Greenfield target declared | Legacy manifest differs |
|---|---|---|
| [`system/composer.json`](../../system/composer.json) | PHP `^8.4`; `laravel/framework` `^13.23`; Inertia Laravel `^3.0` | `legacy_codebase/application/composer.json`: Laravel `^12.0`, Inertia Laravel `^2.0`, Pest `^4.7` |
| [`system/package.json`](../../system/package.json) | Svelte `^5.51.3`; `@inertiajs/svelte` `^3.6.1`; Vite `^7.0.7`; TypeScript `~5.9.3` | `legacy_codebase/application/package.json`: Svelte `^5.51.3`, but Inertia Svelte `^2.3.15` |

The two target manifests were inspected directly. Neither currently declares `spatie/laravel-medialibrary`, Uppy, or FilePond. Upstream GitHub package manifests and the npm registry's `latest` metadata were checked; this is a declared-constraint review, **not** a Composer/npm solver run or compatibility test. No lockfile/package resolution, installation, Svelte component mount, or runtime proof was performed.

- **Spatie Media Library:** the official v11.23.10 `composer.json` requires PHP `^8.2` and `illuminate/{bus,conditionable,console,database,pipeline,support}` `^12.0|^13.0`; those constraints include target PHP 8.4 / Laravel 13.23. It also requires ext-exif, ext-fileinfo, ext-json. Its requirements page says GD is needed for derived images; PDF/SVG thumbnails additionally need Imagick and Ghostscript. Do not assume conversions work in the current Compose image until those extensions/tools are checked. [Tagged composer.json](https://github.com/spatie/laravel-medialibrary/blob/11.23.10/composer.json) · [Requirements](https://spatie.be/docs/laravel-medialibrary/v11/requirements)
- **Uppy:** npm registry `latest` metadata on the research date reports `@uppy/svelte` 6.0.1, `@uppy/core` 6.3.0, `@uppy/dashboard` 6.0.2, and `@uppy/tus` 6.0.0. The Svelte package declares Svelte peer support `^4.0.0 || ^5.0.0`; its Uppy core peer is `^6.3.0`, and Dashboard's core peer is also `^6.3.0`, so those published candidates are range-compatible with the target Svelte 5 and with each other by their declared peer ranges. The Tus plugin's core peer is `^6.0.0`, also allowing core 6.3.0. These registry results are not an npm install/solver or actual Vite/Svelte compilation. Uppy is MIT licensed. [Svelte integration guide](https://uppy.io/docs/sveltekit/) · [Svelte package manifest](https://registry.npmjs.org/@uppy%2fsvelte/latest) · [Core manifest](https://registry.npmjs.org/@uppy%2fcore/latest) · [Dashboard manifest](https://registry.npmjs.org/@uppy%2fdashboard/latest) · [Tus manifest](https://registry.npmjs.org/@uppy%2ftus/latest) · [Uppy license](https://github.com/transloadit/uppy/blob/main/LICENSE)
- **FilePond:** npm registry `latest` metadata reports FilePond core 4.32.12 (MIT) and `svelte-filepond` 0.2.2 (MIT), with FilePond peer range `>=3.7.x <5.x`. The adapter has Svelte `^3.31.0` as a development dependency but no Svelte peer dependency range. That is not proof it cannot run with Svelte 5, but the published manifest does not establish compatibility with the current target; validate before selecting it. [FilePond core metadata](https://registry.npmjs.org/filepond/latest) · [Svelte adapter metadata](https://registry.npmjs.org/svelte-filepond/latest) · [Svelte installation guide](https://pqina.nl/filepond/docs/getting-started/installation/svelte/)

## Baseline: Laravel filesystem / Flysystem

Laravel 13's filesystem layer is an abstraction over Flysystem. The default `local` disk stores relative to its configured root; the Laravel 13 docs identify the default private root as `storage/app/private`. The separate `public` disk is meant for intentionally web-accessible files and can be published through `storage:link`. Use an explicitly named document-private disk/root and do not create a public symlink for applicant evidence. This keeps storage access separate from HTTP authorization; every read/download still needs a NEXIAM route/query with current actor, institution/cycle/attempt scope and GF-21 authorization.

The API offers streaming, metadata, disk abstraction, and filesystem operations. A local disk alone does **not** create database metadata, ownership binding, private download authorization, scan/quarantine lifecycle, reviewer evidence, retention, replacement history, or backup/restore policy. Temporary URL behavior is not the same as resource authorization; do not assume that a URL is safe merely because it expires. Laravel supports local and S3 temporary URLs, and their semantics/deployment exposure would need explicit review if considered later.

**Sources:** [Laravel 13 filesystem docs](https://laravel.com/docs/13.x/filesystem) (private local/public disk configuration, upload/storage APIs, streaming, temporary URLs); [Laravel 13 validation: validating files](https://laravel.com/docs/13.x/validation#validating-files). The framework's file validation is an input validation mechanism, not malware detection or document authenticity verification.

## Spatie Laravel Media Library

### What it provides

- Eloquent association of files with models, stored on configured Flysystem disks; originals can be moved or preserved.
- Named collections, allowed MIME types, disk selection, custom properties, conversion/thumbnail processing, and configurable conversion queues.
- Custom media model support by extending Spatie's base Media class, plus custom directory structure and file-removal strategy hooks.
- Download/conversion APIs and multiple-filesystem support.
- MIT license in the upstream package manifest; current v11 requirements fit declared target PHP/Laravel constraints as above.

Sources: [README/package](https://github.com/spatie/laravel-medialibrary) · [Associating files](https://spatie.be/docs/laravel-medialibrary/v11/basic-usage/associating-files) · [Collections](https://spatie.be/docs/laravel-medialibrary/v11/working-with-media-collections/defining-media-collections) · [Custom model](https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-your-own-model) · [Conversions](https://spatie.be/docs/laravel-medialibrary/v11/converting-images/defining-conversions) · [Multiple filesystems](https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/working-with-multiple-filesystems) · [Custom file removal](https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-a-custom-file-removal-strategy).

### What it does not provide

Spatie explicitly says it does not restrict file types as a security validation system; applications must validate user uploads. Its association/collection/permission APIs are not NEXIAM's GF-21 capability authority. It does not define applicant ownership, application-entry pre-submission identity, stage-based upload availability, requirement applicability, clearance obligations, document review/deficiency, physical inspection, legal sufficiency, consent, audit access, or safe export/deletion. Nor does the library promise that replacement history is immutable: the application must model each submission/version and avoid overwriting/destroying prior evidence where policy requires history. Conversions are derived files, not trusted evidence; generated paths/URLs must not bypass authorization. A custom media model extends metadata customization but does not itself add those domain controls.

The library includes deletion behavior (and customization points for file removal). Consequently, exposing generic media deletion or parent-model cascading without explicit domain-owned policy could destroy evidence; constrain mutations to deliberate NEXIAM actions and preserve domain records/history as approved. A central media-library table UI is not equivalent to a scoped metadata/review queue.

## Upload UI candidates

### Uppy (preferred richer UI candidate)

Uppy has a first-party Svelte package and documented Svelte integration. The client-side Dashboard/Status Bar provide upload interaction, while `@uppy/xhr-upload` can post multipart data to an application endpoint. `@uppy/tus` adds resumability using the open Tus protocol; Uppy explicitly requires both client and server integration. Tus is not made available just by adding the browser plugin; it requires a compatible resumable-upload server, authenticated request flow, temporary storage ownership, completion binding, cleanup, and a finalization/scanning lifecycle. Uppy also documents retries, restrictions and selected metadata controls. License: MIT.

Uppy is an uploader UI/client, **not** an application authorization, malware scanner, quarantine, retention, evidence/versioning or export subsystem. Its file restrictions are UX and must be repeated server-side. A browser-sent file metadata field must never set the owner, requirement, attempt, or review decision. Uppy documentation's SvelteKit examples are not an Inertia Svelte proof; use the component package, but test mount/unmount, state reset across applicant/requirement changes, CSRF/session behavior, and mobile behavior in the actual target.

**Sources:** [Svelte integration](https://uppy.io/docs/sveltekit/) · [HTTP upload plugin](https://uppy.io/docs/xhr-upload/) · [Tus plugin](https://uppy.io/docs/tus/) · [restrictions](https://uppy.io/docs/uppy/#restrictions) · [MIT license](https://github.com/transloadit/uppy/blob/main/LICENSE).

### FilePond (alternative)

FilePond has an official Svelte adapter and UI for upload progress, file validation plugins, and server customization. Its documented server protocol supports a temporary `process` ID, later finalization/cleanup, and optional chunk uploads. With `chunkUploads`, FilePond uses POST/PATCH/HEAD requests and maintains a transfer offset; the backend must implement that protocol safely. License: MIT for the core and adapter according to upstream manifests.

FilePond client-side type/size checks are not trust boundaries. Its temporary IDs and `revert` endpoint do not enforce NEXIAM's user/resource authorization or define server-side ownership/expiry policy. The stale/underspecified Svelte peer range is the main compatibility concern versus current Uppy manifests, not a claim of a known functional failure.

**Sources:** [Svelte install](https://pqina.nl/filepond/docs/getting-started/installation/svelte/) · [Server protocol incl. chunks/revert/restore](https://pqina.nl/filepond/docs/api/server/) · [Core manifest/license](https://github.com/pqina/filepond/blob/master/package.json) · [Svelte adapter manifest/license](https://github.com/pqina/svelte-filepond/blob/master/package.json).

### Minimal native input

For a first bounded rollout with modest file sizes and ordinary HTTP requests, native Svelte file input + Inertia/Laravel multipart upload avoids adopting a UI package and its compatibility surface. It supplies no polished queue/resume UX; if real network/device evidence shows interruption recovery is needed, Uppy is the next candidate. The server-side lifecycle remains identical regardless of widget.

## Malware scanning: optional policy/design gate, not a mandated product choice

ClamAV is an available local scanner option, not a requirement implied by this research. Its official documentation describes `clamd` as a multithreaded daemon with signature database dependency (maintained with `freshclam`). The ClamD TCP socket does not authenticate connections, so it must not be exposed to the public internet. `clamscan` is a one-shot scanner that loads the database each invocation; a long-running daemon is more natural for repeated scanning.

Important limits: ClamAV documents `--max-filesize` and `--max-scansize`; files or container content beyond scan limits may be skipped and assumed clean. Current official sample defaults are `MaxFileSize 100M` and `MaxScanSize 400M`; zero/unbounded limits can introduce resource-exhaustion/DoS concerns. A scanner verdict is not proof that a document is authentic, complete, readable, non-malicious in all cases, or institutionally sufficient. If policy requires scanning, define explicit states such as pending/clean/detected/error, fail-closed or quarantine-on-error behavior, limits, signature freshness/availability, isolation, and reviewer visibility; do not turn an unavailable scan into an accepted receipt. Avoid automatic destructive deletion of flagged objects: ClamAV warns about false positives and describes moving/copying to quarantine rather than deleting.

ClamAV's scanner does **not** provide NEXIAM upload authorization, quarantine workflow/audit, retention, content validation policy, reviewer evidence, immutable versions, or human verification. A scan result is one technical processing signal only.

**Sources:** [ClamAV scanning docs](https://docs.clamav.net/manual/Usage/Scanning.html) · [ClamAV sample `clamd.conf`](https://github.com/Cisco-Talos/clamav/blob/main/etc/clamd.conf.sample) · [ClamAV signatures/limits note](https://docs.clamav.net/manual/Signatures.html).

## One central authorized management view—without a generic file cabinet

A central staff view is reasonable if it centralizes **metadata/actions**, not authority. Use one application-owned projection over document submissions and checklist requirements, with:

1. Current staff actor's GF-21 authority and resource scope applied **before** returning rows or file metadata; filter by the exact current capabilities and institution/cycle/attempt scope, without inventing new permissions.
2. Only document-submission records and status needed for the authorized task: requirement/checklist identity and snapshot, applicant/attempt reference, receipt/review/deficiency status, timestamps, and access-safe filename/type/size. Sensitive file contents and unrelated applicants must never be returned as the cost of a shared screen.
3. Per-item actions (review, request correction, authorized view/download, and any policy-approved removal/export) dispatched through domain Actions with fresh authorization and audit—not a global selection→bulk delete/export affordance.
4. Digital receipt/review remain separate from the existing clearance owner's physical verification and final-satisfaction decision. A clear upload must not flip a requirement to Verified or satisfy clearance on its own.
5. Requirement catalog changes cannot silently alter existing checklist snapshots. Resolve applicability/requirement revisions and existing verified evidence through reviewed reconciliation, not mass migration.

This aligns with the current planning handoff's separate `DocumentSubmissionProjection`, published-question/answer stable-ID seam, GF-21 authorization and immutable checklist snapshot requirement. It is a recommendation for later domain design, not evidence that such a projection or capability currently exists.

## Conservative option comparison

| Concern | Laravel private local disk + domain metadata (recommended baseline) | Add Spatie Media Library | Uppy UI | FilePond UI |
|---|---|---|---|---|
| Core role | Storage abstraction and I/O | Eloquent media management, collections, conversions | Browser upload UI/client | Browser upload UI/client |
| Target declared compatibility | Existing framework | Composer constraints include current Laravel 13/PHP 8.4 | Svelte package peer includes Svelte 5; version resolution remains to prove | Adapter manifest lacks explicit Svelte 5 peer range |
| Security authority | Application code | Application code | Application code | Application code |
| Resumability | Requires explicit protocol/design | None by itself | Tus plugin + server integration | Chunk protocol + backend endpoints |
| Immutable evidence history | Domain design | Domain design; don't assume overwrite behavior is safe | None | None |
| Conversions | Add only if needed | Built-in conversion/queue seams | Client widget plugins don't establish trusted evidence conversions | Plugins primarily UI/image preprocessing, not trusted evidence processing |
| License | Laravel framework/Flysystem licenses per existing dependencies | MIT | MIT | MIT core + adapter |
| Recommendation | Choose first | Add only if clear feature benefit outweighs extra package/processing dependencies | Preferred UI if resumability/richer feedback is required | Alternative after compatibility proof |

## Dependency acceptance and decision gates

No new dependency is accepted by this research. Before adding any candidate, implementation planning should:

- Choose a document lifecycle owner and finish legacy disposition, requirement policy, exact GF-21 capabilities/resource scope, page states, idempotency/audit, retention/recovery, immutable revision, and checklist reconciliation contracts. Current document and form changes are separate; coordinate shared Apply/My Application surfaces serially.
- Decide upload timing at application entry vs post-submission. If pre-attempt files are in scope, specify bounded applicant/draft identity, ownership binding, duplicate/retry, expiration and cleanup; otherwise explicitly stage portal-first without deleting the entry-upload requirement from the full product.
- Decide allowed document kinds, real size/page bounds, actual-content MIME handling, archive/PDF edge behavior, and whether malware scanning is required; specify preview policy, scanned storage/quarantine, and safe error state. No institution/legal consent/retention claim is established here.
- For Spatie: resolve the exact stable Composer version against the actual lock and PHP extensions, confirm license acceptance, inspect migration/schema and collection/removal defaults, and verify private storage + authorized streaming. Add no conversions unless format/security/queue/operations prerequisites are accepted.
- For Uppy: resolve matched versions for `@uppy/core`, `@uppy/dashboard`, `@uppy/svelte`, and any transport plugin; verify exact npm license/lock and Svelte 5/Vite build/runtime in the current Inertia Svelte application. If Tus is chosen, approve server implementation, auth, expiry, storage path, completion binding, scanner hook, and cleanup first.
- For FilePond: validate exact package health/version and Svelte 5 component lifecycle. Implement and security-review its full server process/revert/restore and chunk endpoints; client IDs are opaque references, not authorization.
- Verify upload storage is private, not web-executable, appropriately permissioned and covered by actual backup/recovery; decide local disk capacity/cleanup and restore testing before production sizing. A later move to object storage may be done via Flysystem/config-backed cutover when needed; no bulk/big-bang migration is justified now.
- Decide if there is a later central document-management page, and explicitly scope non-destructive list/individual Actions. No indiscriminate export/delete, generic media browser, new blanket capability, or AI/provider file disclosure should be introduced by choosing a library.

## Incremental adoption path

1. **Plan and evidence first:** finalize document owner, legacy layout/disposition, actual existing image/file inventory, institution policies, reviewer capabilities, entry-vs-portal staging, and the full evidence/retention lifecycle. Preserve current clearance and form ownership boundaries.
2. **Containment foundation:** add only document-specific storage root and domain metadata/lifecycle; prove private storage and controlled streaming. Keep existing image/media files where they are; do not reclassify or migrate them en masse.
3. **Smallest upload flow:** add one authorized document type/path and stage, with server-side validation, duplicate-safe receipt, clear receipt state, and exact audit/retry/recovery. Bind uploads only to an established applicant/attempt unless the approved pre-submission identity contract exists.
4. **Review/verification boundary:** implement scoped staff review against checklist snapshots; preserve clean/deficient/physical verification distinctions and immutable revisions per approved policy.
5. **Central view and scale:** create authorized metadata projection as a separate, non-destructive operations surface only after common metadata semantics and capabilities are confirmed; add filtering/action scope without blanket export/delete.
6. **Optional enhancements:** add malware scanning, resumable protocol, media conversion or object-store migration only after their independent policy, runtime, operations and acceptance gates are met.

## Upstream source index

All sources below are first-party package/framework documentation or upstream source/manifests; compatibility evidence is snapshot-based on the research date.

- Laravel 13 filesystem: https://laravel.com/docs/13.x/filesystem
- Laravel 13 file validation: https://laravel.com/docs/13.x/validation#validating-files
- Spatie Media Library v11 requirements: https://spatie.be/docs/laravel-medialibrary/v11/requirements
- Spatie Media Library v11.23.10 manifest: https://github.com/spatie/laravel-medialibrary/blob/11.23.10/composer.json
- Spatie association / custom model / custom file removal: https://spatie.be/docs/laravel-medialibrary/v11/basic-usage/associating-files · https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-your-own-model · https://spatie.be/docs/laravel-medialibrary/v11/advanced-usage/using-a-custom-file-removal-strategy
- Uppy Svelte / XHR / Tus / license: https://uppy.io/docs/sveltekit/ · https://uppy.io/docs/xhr-upload/ · https://uppy.io/docs/tus/ · https://github.com/transloadit/uppy/blob/main/LICENSE
- Uppy current Svelte package manifest: https://github.com/transloadit/uppy/blob/main/packages/%40uppy/svelte/package.json
- FilePond Svelte / server API / package manifests: https://pqina.nl/filepond/docs/getting-started/installation/svelte/ · https://pqina.nl/filepond/docs/api/server/ · https://github.com/pqina/filepond/blob/master/package.json · https://github.com/pqina/svelte-filepond/blob/master/package.json
- ClamAV scanning / config sample / signatures: https://docs.clamav.net/manual/Usage/Scanning.html · https://github.com/Cisco-Talos/clamav/blob/main/etc/clamd.conf.sample · https://docs.clamav.net/manual/Signatures.html
