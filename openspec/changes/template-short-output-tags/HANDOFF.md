# Template short-output tags — implementation handoff

## Authority and trace

Owner: `template-short-output-tags`; proposal/design/spec/tasks govern this cut. Founder explicitly requested both native/full-text versions and best-effort abbreviated versions. This supersedes earlier official-only/fail-closed research advice, not its source evidence.

Legacy disposition: preserve legacy ResultSheetTemplateService course name/code and raw strand meanings; preserve list/Create/Edit and explicit activation, Word Copy → Upload → Preview and HTML Insert/preview workflows. Add opt-in school/history tags, never `_2` tags or implicit activation. Current result provider takes course from first preference, strand from the stored history string, and legacy full history can fall back to school; the new history short tag must not use that fallback.

FR trace: FR-001/002/004 intake text → staff template-author story (choose native or compact field) → Word Copy/HTML Insert → analyzer → actual PDF/print. Acceptance: ispsc/ISPSC → ISPSC; unmatched Ilocos Sur College → ISC; known history → HUMSS; full/native strings remain unchanged; applied course remains separate from previous course.

Authorization/state: reuse current GF-21 authoring/printing capabilities, office/grain policies, source validation, draft/concurrency/activation and audit gates. No new permissions, application writes, migration, eligibility rules, scores, or shared reset/reseed. Existing rendered/frozen contexts remain historical; no recomputation into old documents.

Current active template rechecked in compiled authenticated browser before changes: `ICAT Results (Word)` / id 2, active DOCX, analyzer valid, `course_applied_code` and `strand` present. Existing HTML comparison id 1 remains inactive. No source bytes or active flags were changed by inspection. Native school text is explicitly part of this cut as selectable `last_school_enrolled`, because the founder requested native versions alongside abbreviation fields.

Supported contexts: Result Sheet Word/HTML; Registrar admission/QR and clearance slips; custom office documents only at student grain. Shared master/policy catalogs omit new student-only fields on session/cycle/staff grains. Office synchronous `DocumentPrintController`, queued `RenderDocumentPrintItem`, and direct `AdmissionSlipPrintService` obtain the same formatter fields. New surface tags are optional: original required sets remain unchanged. Notices freeze Result Sheet replacement data at their established boundary; historical frozen replacements are not retroactively filled.

## Observed verification during integration

- Actual synthetic HTML-to-PDF and Word-to-PDF renders were exercised through `ResultSheetRenderer`, not an imitation formatter. Text extraction and rasterized visual inspection showed original `Ilocos Sur College` beside `ISC / ISC`, original `Humanities and Social Sciences` beside `HUMSS / HUMSS`, and original applied-course name beside `BSIT / BSIT`.
- The initial runtime smoke exposed incorrect whitespace compaction (`ILOCOSSURCOLLEGE`); corrected before the successful renders above.
- Focused tests exposed connective-only fallback and qualification Roman-numeral handling defects; fixed while retaining the design's Unicode/case policy. A direct-pass regression also exposed omitted old reference bindings; restored `applicant_no`, `applicant_number`, and `examinee_number`.
- Picker compile initially failed because search/category state declarations were dropped during metadata insertion; restored state. Its two copy/insert/search interaction tests then passed. Scoped lint exposed a missing alias-loop key; fixed; existing style warnings are reported separately at completion.

## Implementation state

Complete and verified on 2026-10-19. Native and short tags are opt-in; no existing active template has been replaced or activated.

## Delivered fields

| Purpose | Native value | Abbreviated value |
|---|---|---|
| School | `{{last_school_enrolled}}` | `{{last_school_short}}` or `{{school_short}}` |
| Strand / previous course | Existing `{{strand}}`, `{{strand_or_prev_course}}` | `{{strand_or_prev_course_short}}` or `{{history_short}}` |
| Applied program | Existing `{{course_applied}}` | Existing `{{course_applied_code}}`, `{{course_code}}`, `{{cc}}`, `{{prog_code}}` |

`TemplateShortValue::MAP_VERSION = 1`: explicit mapping → compact acronym recognition → generated Unicode initials. Search aliases remain search aids and cannot silently change print mappings. Generated output is best-effort, not a certification of official abbreviation. The new history tag never falls back to the school. Native school text is not case-normalized or rewritten.

## Verification and operational corrections

- Formatter/rendered-value regression suite: **6 passed / 22 assertions**. Direct applicant-pass binding suite after restoring all original reference fields: **2 passed / 6 assertions**. Office student/policy coverage: six tests passed in the integrated run. Provider missing-history case: **1 passed / 6 assertions**. Existing capability-denial scenario: **1 passed / 6 assertions**. These were selected runs, not a repository-wide suite.
- Rendered frontend picker/canvas tests: **4 passed**. Both native Svelte text rendering and component-template interpolation use the supplied synthetic context. The Edit page now forwards the sample context like Create; canonical macro aliases are also present in preview samples.
- Scoped Pint passed. Picker ESLint: **0 errors / 14 existing style warnings**; detector returned `[]`. Vite retains existing Svelte accessibility/state warnings and large-chunk advisories; no clean global type-check/full-suite claim.
- Live Copy exposed denied Clipboard API permission; the existing user-triggered fallback now runs on API rejection and reports failure if the browser refuses both methods. Actual clipboard reads confirmed `{{school_short}}` and `{{history_short}}`.
- Long-lived local and HTTPS queues initially retained old replacement keys. Standard `queue:restart` signals were broadcast gracefully; refreshed actual Word preview resolved native school / ISC and native history / STEM, with no unresolved new macros. No current job was force-killed.
- A minimal PHPWord-generated source was valid to LibreOffice but detected by container PHP as application/octet-stream, so normal upload rejected it. No MIME validation was relaxed. The inactive Word demo uses a recognized official DOCX package with only its document body replaced by synthetic native/short macros; native upload analysis accepted **10 used / 0 required missing / 0 unknown / 0 malformed** and actual LibreOffice preview reached PDF verified/current.
- Concurrent workspace builds briefly removed the ordinary local manifest during a designer reload. Final builds use durable staging, then copy assets before manifests into normal `public/build` and HTTPS `storage/app/nexiam-public-build`, preserving old hashes. The HTTPS runtime was exercised directly rather than inferring it from local state.

## Clickable starting state and recreation

- Staff login on each runtime: `guidance.counselor@nexiam.test` / `password`. The existing authenticated staff capability/scope remains required. Applicant login is not needed for synthetic template preview; no applicant record was created or changed.
- Main local runtime: `/setup/result-templates/3/edit` is inactive **Short tags native + abbreviated demo** (HTML); `/setup/result-templates/4/edit` is inactive **Short tags native + abbreviated Word demo**. Both were saved and reopened. Active **ICAT Results (Word)** id 2 remained active and its source unchanged.
- Intended HTTPS runtime: `/setup/result-templates/3/edit` is inactive **Native and abbreviated fields demo**. Real HTML Insert selected `history_short`, saved/reopened with that exact binding, and production PDF rendered native school plus ISC and applied program plus code. Its separate database remains separate from local `nexiam`.
- No feature migration or feature seeder is necessary; do not reset or reseed shared data. Recreate demos through New template: select HTML, add a text component containing `{{applicant_reference}}`, `{{last_school_enrolled}} / {{school_short}}`, `{{strand}} / {{history_short}}`, and `{{course_applied}} / {{cc}}`; Preview and save **inactive**. Word: copy the same macros into an ordinary DOCX, upload/analyze, preview actual PDF, and save inactive. Existing base synthetic credentials/data come from `PublicIntakeDemoSeeder`/`GradingDemoSeeder`; do not rerun them on the retained shared incident database.
- Build/redeploy from `system/`: `node --input-type=module -e 'import { build } from "vite"; await build({build:{outDir:"storage/app/short-tags-build",emptyOutDir:false}});'`; copy staging `assets/.` into both published asset directories, then copy its manifest into each. Signal `docker compose -f compose.yaml exec -T app php artisan queue:restart`; the separate HTTPS queue signal uses `-f docker/jitsi/compose.https-test.yaml exec -T https-test-app php artisan queue:restart`. Preserve existing runtime/database boundaries and hashed assets.

## Final served-state proof

- Final full Vite build passed in **1m 14s**, published asset-first/manifest-last to normal and persistent HTTPS build directories while retaining existing hashes. Actual HTTPS loaded `app-Bx0cBoqn.js`.
- Actual HTTPS HTML designer persisted alias `history_short`, saved/reopened inactive, and displayed `Ilocos Sur College / ISC`, `Humanities and Social Sciences / HUMSS`, and `BS Computer Science / BSCS` in its canvas after fixing Edit-page sample forwarding and component-template interpolation. Its production PDF was verified/current and rendered native school plus ISC, history plus its short form, applied-course name plus BSN from the separate Word/PDF sample context.
- At **390px**, the embedded Word picker originally collapsed the results area beneath Used fields. It now uses natural mobile height with a bounded minimum results area while retaining desktop height behavior. Real mobile scroll/click copied `{{history_short}}` successfully; measured `scrollWidth = innerWidth = 390`, with no page exceptions. Screenshot inspected; existing native/full tags remain available.
- Existing active Word template id 2 still analyzes valid and remains active. Saved inactive local Word demo id 4 and HTML demo id 3 remain available; separate HTTPS HTML demo id 3 remains inactive.
- Browser-managed tabs were released after verification. Throwaway execution scripts/build staging were removed; saved demo templates and normal private preview receipts were retained through their usual lifecycle. No full repository suite was run.
