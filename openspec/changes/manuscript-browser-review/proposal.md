# Manuscript Browser Review

## Approved request
The researcher requests a browser reading link and Markdown downloads for the team, while manuscript work continues section by section. The same request authorizes simple accurate metadata beside visual/result placeholders. This change owns the read-only research reader and publisher only, not admission-system behavior or manuscript research conclusions.

## Trace and disposition
- Legacy evidence inspected: `legacy_codebase/application/routes/web.php`; no manuscript/capstone/Markdown viewer route matched the targeted search.
- Existing target precedent: standalone research pages in `system/public/`, including `capstone-office-field-guide.html` and `capstone-manuscript-brief.html`.
- Disposition: extend the read-only research-publication pattern; do not add operational routes or copy legacy authorization.
- Story: As a researcher or teammate, I can read the current chapter/section snapshot and download its Markdown in a browser without opening SSH/VS Code.

## Requirements
MRR-01: Fixed manuscript allowlist, chapter and section navigation, readable headings/tables/metadata, selected-document Markdown download.
MRR-02: Offline bundled renderer; sanitize Markdown HTML/links; no arbitrary repository file serving or external document fetch.
MRR-03: Publish a timestamped snapshot under an unguessable share path on the existing Compose-served public root. Anyone possessing the link and network access can read it; it is not a staff-authenticated portal. Do not create an internet tunnel or publish the whole repository.
MRR-04: Re-publication refreshes the same share link from section sources, regenerates whole-chapter reading copies, and clearly reports snapshot time. No browser edits or writes to institutional data.
MRR-05: Desktop/mobile navigation, keyboard access, clear pending-slot formatting, and actual download verification.

## Boundaries
Code only under `system/`. Reuse installed dependencies, do not change package manifests. Serve generated publication artifacts through the existing Compose runtime; keep generated artifacts/access token out of git. The authorizer remains untouched because these are explicitly published research artifacts, not access to staff/applicant records. No models, database changes, migrations, seeds, or provider calls.
