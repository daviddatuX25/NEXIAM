# Design and acceptance contract

## Reader
Extend the existing standalone capstone research-page pattern in Read mode, using restrained existing sans typography and familiar navigation. A sidebar or mobile document selector lists the two whole-chapter reading copies and named section documents. The content area renders Markdown tables, headings, lists, code and placeholder metadata. Download controls return the selected source Markdown, not copied HTML or fabricated results. Source-format diagrams may remain clearly labeled draft code; do not claim diagram approval.

## Publication
A Node publisher under `system/bin/` reads a fixed allowlist from `manuscript/`, not paths supplied by HTTP requests. It generates Chapter 2 and Chapter 3 reading copies from the canonical sections and publishes a bundled static reader and allowlisted Markdown snapshot. Existing installed `marked`, `dompurify`, `esbuild` can be bundled for this research tool without installing/changing dependencies. Resolve allowlisted files to reject out-of-root symlinks. Do not follow arbitrary URLs or filesystem paths.

Use a random persistent share-path token stored outside the public directory and ignored by git. Publish beneath `system/public/manuscript-review/<token>/`. Keep the folder root free of source lists/tokens. Each file is an intentionally published manuscript artifact. Re-publication refreshes the same share link. There is no login: possession of link plus network access permits reading; sharing the link delegates access. Do not expose institutional runtime credentials, `.env`, model files, or unrelated docs. No automatic internet exposure.

Sanitize Markdown-derived HTML before insertion. Prevent script/event-handler/unsafe-link execution. Restrict external resource loading and set noindex/noreferrer policy. Table containers scroll on small screens rather than overflow the page. Preserve plain-text metadata and editable placeholders.

## States
Prepared: snapshot has known publication timestamp and document names. Reading: selected doc is shown and navigation is selected. Empty/invalid selection: choose the default chapter. Error: a clear document/build error is reported, never silently substituted. Download: exact UTF-8 Markdown file and descriptive filename. Refresh: browser reload shows the latest published snapshot, not a claim of live filesystem updates.

## Verification
Given the published link, a desktop and mobile browser can select a section, read a table and metadata, and download its Markdown. Compare download bytes to publication source. Test hostile Markdown against the sanitizer, and fixed-manifest path boundaries. Smoke through the actual Compose HTTP port, with no app/database changes. No full application build is required for the independent reader bundle.

## Metadata contract
Beside nine figure slots, fifteen plate slots, and four result tables, add a short block with Brief (included content), Source (known section/reference/task), and Confirm (missing approvals/records). Technical diagrams use current manuscript/reference facts only. Existing saved use-case/DFD/ERD images remain historical inputs pending full mapping. Screenshot briefs specify real synthetic/redacted captures, not image-generation prompts or fake evidence. Data-table briefs specify actual data/denominators, not simulated research results.

## Approved YuKee comparison extension

**Status:** Approved by researcher (“go”) on 2026-10-13; implemented and published. Focused reader regressions, strict OpenSpec validation, and actual Compose desktop/mobile comparison smoke passed; see HANDOFF for evidence.

### Intent and authority
Extend this change's existing read-only manuscript reader so researchers can compare their selected NEXIAM section against the original YuKee manuscript without leaving the reader. Preserve the incumbent chapter/section navigation, downloads, diagrams, and review notes. This is a research-reader extension, not an institutional application feature; legacy admission pages, capability grants, database mutations, and staff/applicant seeds are not applicable.

Original evidence is `manuscript/inspiration/yuuke_researche_pages.pdf` and its text counterpart. `pdfinfo` observed 92 A4 PDF pages, 57,978,045 bytes, no encryption, and no JavaScript. The existing extracted text has invalid UTF-8 bytes and no form-feed page boundaries; it cannot safely establish a page-to-text mapping. The opening text presents printed pages out of sequence (17 followed later by 15), so PDF position must not be represented as manuscript pagination.

### Boundaries and page organization
Publish only this explicit original reference and derived page images/text through the existing fixed-manifest publisher. Keep the original PDF unchanged and downloadable. Create a presentation index ordered by verified printed manuscript pagination, with chapter/appendix grouping where readable. Every entry retains its original PDF page position, printed-page label where verified, and extraction status.

Determine printed labels from the actual scanned pages, not OCR guesses alone. Identify verified gaps between readable labels; mark unreadable or uncertain pagination separately. Do not infer that an unlocated page was absent from the author's complete manuscript. Duplicate labels remain individually accessible. Unclassified pages stay in an explicit unclassified group.

### Reader interaction and state
Add a sidebar References group with a clickable “YuKee · Original research” control, available on mobile too. It opens an accessible comparison dialog while retaining the current NEXIAM selection underneath. Desktop shows the scanned reference and searchable extracted text with its page index; mobile stacks these without horizontal page overflow. Provide previous/next, direct page selection, zoom, original PDF download, and a labeled Close control. Escape closes the dialog and restores focus to its trigger.

Persist the selected NEXIAM section and reading position, plus the selected reference page, per published reader in browser storage. An explicit valid document URL takes precedence over stored selection. Back/Forward remains supported. Unknown stored IDs fall back to the normal default. Blocked/corrupt storage must not prevent reading. Closing or reopening the reference does not reset either reading position.

Provide visible Find controls with next/previous and match counts for manuscript text and page-mapped reference text. Ctrl/Cmd+F targets the active reading surface, with Escape returning to reading. Reference-wide search can navigate to matching pages. Clearly label extracted/OCR text as potentially inaccurate; image-only pages without usable text show an honest search-unavailable state, not “no matches.” Original scanned images remain the comparison authority.

### Implementation map
- `system/bin/publish-manuscript.mjs`: fixed-source reference publication, page inventory, derived assets, and manifest metadata; preserve out-of-root rejection.
- `system/resources/manuscript-reader.html`: sidebar reference trigger, accessible comparison dialog, and Find controls.
- `system/resources/js/manuscript-reader.js`: reference lifecycle, safe text rendering, search navigation, and resilient saved reading state.
- `system/resources/css/manuscript-reader.css`: preserve incumbent reader styling; responsive comparison layout and focus/zoom states.
- `system/tests/frontend/manuscript-reader.test.ts`: consumer-visible regression coverage for state precedence, unavailable storage, page navigation/search, and bounded reference assets.

### Acceptance and verification
- Given a selected NEXIAM section, when the reference opens and closes, then the section and reading position remain unchanged and focus returns to the trigger.
- Given reorganized reference pages, when a page is selected, then its original scan and PDF position remain traceable and uncertain/missing labels are distinguished.
- Given saved reader state, when the reader reloads, then valid saved positions restore unless an explicit document URL overrides them.
- Given extracted reference text, when Find locates a match, then the correct original page is displayed with a match count; unusable OCR is explicitly disclosed.
- Given a missing asset or failed request, when the reference is opened, then a visible retryable error appears without breaking manuscript reading.
- Run focused Vitest, the standalone publisher, and strict validation of this OpenSpec. Exercise the actual Compose-served reader at desktop and mobile sizes, including dialog keyboard interaction, image loading, search, reload restoration, and original PDF download.
- After delivery, update tasks, HANDOFF, and the master checkpoint with exercised evidence and publication/recreation instructions. No login or database reset is needed.
