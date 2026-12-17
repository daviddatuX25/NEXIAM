## Context

The live runtime is `system/`. It already installs PHP 8.4 GD, EXIF, Sodium, Symfony Process, LibreOffice, and Poppler `pdftoppm`; the current container has no Imagick or Ghostscript. `OmrPdfPageRasterizer` is an OMR-specific 300-PPI multi-page worker that returns temporary paths, so it is not a safe thumbnail adapter. `SensitiveAssetStore` stores existing source files as `IV || AES-256-CBC ciphertext`, derives its key and plaintext HMAC from `APP_KEY`, and must keep that format readable. The OMR gallery currently projects a full-image URL into lazy-loaded cards; detailed review uses the same full-resolution evidence. Template list projections currently have no real thumbnails. Result-sheet DOCX rendering already runs in a queue pipeline.

The source map is `proposal.md`; behavior is specified in `specs/document-preview-thumbnails/spec.md` and `specs/sensitive-capture-thumbnails/spec.md`.

## Goals / Non-Goals

**Goals:**
- Add fixed, bounded first-page PDF and raster-image thumbnail primitives with no new Composer dependency.
- Keep document thumbnails on the private `local` disk and OMR derivatives on the encrypted `sensitive` disk.
- Keep expensive document conversion out of Inertia page requests; preserve OMR's full-resolution evidence route for review.
- Preserve current authorization and template/list layouts while projecting versioned thumbnail URLs.
- Make misses and failures honest, non-fatal preview states.

**Non-Goals:**
- New applicant-photo intake, generic upload/media ORM, public image CDN, client-selected transformations, or migration of all existing image endpoints.
- Changing scores, capture identity, OMR qualification, source retention policy, or the existing CBC source-asset envelope.
- Treating a successful thumbnail render as OMR evidence, verification, or score authority.

## Decisions

1. **Use native image tools behind NEXIAM modules.** `ImageThumbnailScaler` uses GD/EXIF already installed; `PdfThumbnailRasterizer` invokes `pdftoppm` through Symfony Process argument arrays. Add no Intervention, Glide, Spatie Media Library, Imagick, or Ghostscript dependency. This avoids an image-library/container rebuild without claiming Poppler or GD are vulnerability-free. Bound bytes, dimensions/pixels, output size, and process time; use private temporary paths and unconditional cleanup. Re-encode image input to WebP, which drops source metadata. Use PDF raster output as PNG.

2. **Keep transformation separate from persistence policy.** `App\Support\Media` owns stateless decoding/scaling/rasterization. `DocumentThumbnailService` owns only private template cache identity, lock, versioned path, and file lifecycle. `OmrCaptureThumbnailService` delegates scaling to the same GD primitive but obtains source plaintext only through `SensitiveAssetStore` and persists its derivative only through the store's versioned authenticated derivative seam.

3. **Preserve existing sensitive-source bytes; authenticate derivatives.** Do not reinterpret or rewrite legacy `SensitiveAssetStore::store()` / `read()` ciphertext. Add a version-1 Sodium XChaCha20-Poly1305 derivative envelope with a random nonce, purpose-separated HKDF key derived from the same `APP_KEY` root used by the current store, and AAD containing the derivative version, exact source path, and expected source HMAC. The thumbnail is a rebuildable cache, not canonical evidence; no OMR keyring claims or database migration are added. Corrupt, wrong-path, or wrong-source derivatives fail authentication and are regenerated only after the original source passes its current HMAC check. Source replacement/overwrite/delete removes the deterministic sidecar derivative.

4. **Use fixed, immutable document identities and queue generation.** `ReportTemplate` gets a deterministic source checksum over rendered inputs (surface, mode, HTML/builder/source checksum, paper/orientation, compiler/schema versions). `ResultSheetTemplate::printChecksum()` remains its content identity. Add the thumbnail transform/renderer version to a server-generated cache fingerprint and path `thumbnails/{surface}/{id}/{fingerprint}.png`; verify the fingerprint against the current model before serving or storing. Inertia projections only create URLs. Save/update dispatches a best-effort after-commit warm job; an authorized image GET cache miss may enqueue a unique job but never compiles a document itself. A stale model/checksum after render discards output. Successful writes prune older sibling fingerprints; destroy purges the template directory.

5. **Bound rendering outside page requests.** Document thumbnail jobs use a unique key per record/fingerprint and a shared cache funnel to limit concurrent document conversions. First-page Poppler work has an explicit timeout and output cap. LibreOffice retains its existing 120-second default for other callers; the thumbnail path passes a short explicit timeout (12 seconds) and the job has a larger but bounded total timeout. A miss/timeout/conversion failure returns an intentional private `404` with `no-store`; successful template URLs carry the fingerprint and may use private immutable caching. Queue failures never fail template saves or Inertia page loads.

6. **Keep OMR dimensions and authority server-owned.** The gallery adds a fixed `?variant=thumbnail` to the existing session-scoped image route; no width/height/format inputs are accepted. The route retains capability, route-session ownership, current source-HMAC checks, and the full-image route unchanged. A per-source lock prevents duplicate work; a global cache funnel bounds simultaneous GD decodes. The encrypted sidecar uses the selected aligned image when available and raw image otherwise. The response is `image/webp`, `private, no-store`; detailed review continues using the original full-resolution URL. Thumbnail errors show the existing card placeholder and never fall back to the full-size image in the gallery.

7. **Centralize only the shared HTTP mechanics.** `MediaStreamResponder` computes ETag, supports exact `If-None-Match` 304, sets the caller-selected cache policy, `Content-Type`, `Content-Length`, `X-Content-Type-Options: nosniff`, and inline disposition. It does not authorize, choose sources, or set cache policy itself. Template routes use version-pinned policy; OMR derivatives use `private, no-store`.

8. **Preserve preview UI shape.** Existing report, result-template, and OMR catalog cards receive only a `thumbnail_url`; no raw bytes or private source paths are projected. `MaterialDocumentPreview` shows its existing CSS wireframe while the image is loading, when no URL is present, or when loading fails; a failed source is reset naturally when the URL changes. Result-sheet index remains a list-first management page; OMR full-size image review remains unchanged.

## Risks / Trade-offs

- [APP_KEY rotation] `SensitiveAssetStore` already cannot decrypt old source blobs after `APP_KEY` changes. Derivative version 1 follows that existing key root and does not add a keyring/rotation mechanism; document this limitation and never claim independent key rotation.
- [No OMR purge implementation] GF-08 calls for retention-controlled OMR purge, but no live capture-sheet purge handler was found. This change deletes deterministic derivatives whenever the source is replaced, overwritten, or deleted through `SensitiveAssetStore`; it does not invent a retention command or claim the 90-day policy is implemented.
- [Native parser attack surface] Poppler/GD remain native parsers with security advisories. Process argument arrays prevent shell injection but do not sandbox a parser exploit. Keep package patches current, bound inputs/time/output, and process PDFs only in the bounded queue path; do not describe these libraries as risk-free.
- [Cold previews] First visit to an uncached template may show the wireframe until its unique background job completes; a later image request/navigation displays the thumbnail. A failed renderer leaves a safe fallback, not a fake success.
- [Worktree] The existing branch has many unrelated user changes. Keep edits additive, preserve the modified result-template list query, OMR upload changes, route additions, and all unrelated files; never reset or mass-stage.

## Migration Plan

No schema migration or dependency change. Deploy new readers/writers first; legacy sensitive source payloads remain readable through existing methods. Document thumbnails are generated lazily/after-save; stale checksum paths are inaccessible and pruned when the new version is written. OMR derivatives are generated on demand; existing originals remain the source of truth. Rollback removes the new UI URLs/routes/jobs and deterministic sidecars without altering original source assets.

## Open Questions

- The existing OMR keyring config is not used by `SensitiveAssetStore`; this cut deliberately follows the current `APP_KEY` root. A separately managed OMR encryption keyring and source-asset re-encryption remain outside this change.
- The system currently has no concrete retention purge flow for capture-sheet sources. The derivative follows the source delete API; a future retention implementation must use that API and retain existing hold/audit semantics.
