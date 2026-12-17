# Urgent applicant portal repairs — 2026-10-29

## Scope and authority

Founder-reported applicant ICAT download failure and missing campus/Registrar physical-document reminder. The official-form lifecycle and applicant-scope predicates remain authoritative. The reminder is the bounded Registrar-contact fallback under lifecycle requirement “Applicants see the next physical document hand-in step”; it does not complete configured receiving-point/Wayfinder task 11.2. Existing unrelated ICAT planning files and untracked reminder/photo work were not edited or staged.

## ICAT rendering — queue repair live

Actual existing live failed jobs 4–6 terminated at mounted `RenderDocumentPrintItem.php:116` with authorization 403. The old queue applied staff-only snapshot authorization to applicants and used generic workspace/student context. This was before DOCX conversion; changing the template or granting staff permissions would not fix the cause safely.

The reviewed correction already existed in committed source. Activated only:

- `app/Jobs/Printing/RenderDocumentPrintItem.php`
- `app/Reports/Services/IcatApplicationFormContext.php`
- `app/Reports/Services/IcatApplicationFormOutputGuard.php`
- `app/Reports/Surfaces/IcatApplicationFormSurface.php`

The dedicated applicant path verifies ownership, institution/cycle and current context fingerprints; the output guard rejects missing required bindings or residual macros. Photo injection remains off; physical-affix frames remain blank. Existing failed jobs remain history; a normal fresh applicant download request is required.

Independent `UrgentIcatRenderReviewer` approved source/dependency compatibility and the actual directory-mount adjustment. Missing-file leaf mounts cannot be created inside the read-only base; preserved copies of the two Reports directories supply the three additions, with all 18 incumbent files unchanged. The existing renderer file uses a leaf overlay. No model/registry/filler/Prepare/Assemble/photo-WIP replacement, migration, template mutation or applicant-data change occurred. Image, full environment, command, custody/storage/signatory/thumbnail/vendor/build mounts remained intact.

## Physical hand-in reminder — app repair live

Implementation owner `UrgentReminderIntegration`; independent reviewer `UrgentHandInReviewer`. Only three tracked source files changed:

- `app/Http/Controllers/Admission/ApplicantApplyController.php`: stores/clears a server-session confirmation attempt ID; matches it to the session reference and current institution; derives labels only from the internal current snapshot. No public reference lookup or internal checklist disclosure was introduced.
- `resources/js/Pages/Admission/Confirmation.svelte`: prominent reminder above the unchanged complete preparation list; duplicate labels render; removes the promise of schedule publication immediately after document verification.
- `resources/js/Pages/Applicant/MyApplication.svelte`: prominent reminder above the unchanged complete physical checklist, conditioned on a current safe snapshot and mandatory, unverified document/container items. The public set does not expose an internal ID; visibility does not require one.

Copy directs applicants who have not handed in outstanding physical requirements to visit campus and bring them to the Registrar, confirming the receiving point first. Already-handed-in applicants are told verification is not a receipt record, to follow item-specific corrections, and to contact the Registrar about receipt/another visit. No receipt event, automatic acceptance, scheduling eligibility, room, location pin or verification was invented.

Older Confirmation sessions lacking the new server-owned binding fail closed; existing applicants use My Application. Receiving-point columns/configuration remain a separate unresolved prerequisite; no migration or Room edit was performed for this fallback.

## Verification actually exercised

- Private real applicant worker handle with real LibreOffice DOCX→PDF: populated synthetic applicant, truthful pending permit, no raw macros, foreign-applicant request denied. Combined focused result: **6 tests / 112 assertions passed**. This was not merely queue acceptance.
- New permanent `tests/frontend/applicant-hand-in-visibility.test.ts`: current public snapshot without internal set ID displays the reminder; verified, optional-only and non-current states do not. Combined with existing Confirmation QR tests: **10 frontend tests passed**.
- Private actual submit→Confirmation→invalid session attempt ID→Apply restart smoke: **1 test / 23 assertions passed**; no live applicant was created.
- Scoped Pint on the one owned PHP controller passed.
- Baseline-matched production Vite build passed. Only the two page inputs differ from the prior live frontend source. Compiled synthetic My Application was visually checked at 390px and 1440px, including complete checklist retention and no horizontal overflow; compiled Confirmation displayed the reminder, duplicate labels and corrected scheduling wording.
- Public `/` and `/apply` returned 200 after activation. Actual public app entry, Confirmation and My Application asset SHA-256 values matched the release candidate. App/queue are running; the reminder app-only release did not restart the repaired queue.

Disclosed failures, not hidden or re-pinned: the older full `IcatOfficialFormLifecycleTest.php` had six incomplete education/citizenship fixtures before worker execution; the older `ApplicantSubmissionGuidanceTest.php` had two incumbent catalog-label/append-only-deletion fixture failures. The focused complete synthetic worker/route proofs above passed. No full-suite pass is claimed.

## Release and recovery boundary

Candidate and protected exact pre-release runtime/config snapshots: `system/storage/app/private/icat-applicant-urgent-20261029-3350eb21/`. Protected YAML/JSON contains secrets: do not print, commit or upload it. The queue overlay and app reminder overlay are separate. Existing app source root, all incumbent leaf mounts and runtime configuration remain preserved. Old compiled assets were retained alongside the new baseline-matched build so already-open tabs can finish loading. App private address remained `192.168.224.5`; no origin/tunnel/DNS refresh was needed for the reminder release.

No DB reset, seed, data migration, storage cleanup, historical-object read/adoption/deletion, template mutation or new live verification print job occurred. The previous paired storage backup remains retained. No post-registration restore drill is implied. The browser proof used generated local props, not an authenticated live applicant account; old protected synthetic credentials did not match the current database and were not used. A fresh live applicant download reaching READY has not been observed by this session, although the corrected live worker and exact public assets are verified.

Normal user action: refresh the applicant portal and request a fresh ICAT download. No new credentials or reset/recreate command is introduced. Preserve original form artwork, physical-photo requirements and independent Registrar acceptance/schedule-publication rules.
