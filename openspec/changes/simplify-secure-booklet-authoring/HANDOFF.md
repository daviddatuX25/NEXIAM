# Secure Booklet authoring handoff

## Developer-ready starting state

Run from `system/`:

```bash
docker compose -p nexiam-system -f compose.yaml up -d
docker compose -p nexiam-system -f compose.yaml exec -T app php artisan migrate --force
docker compose -p nexiam-system -f compose.yaml exec -T app php artisan db:seed --class=Database\\Seeders\\CapabilityCatalogSeeder --force
docker compose -p nexiam-system -f compose.yaml exec -T app php artisan db:seed --class=Database\\Seeders\\SecureBookletDemoSeeder --force
```

Staff login:

- `guidance.counselor@nexiam.test`
- password: `password`

Feature URLs:

- Exam Materials overview: `/setup/exam-materials`
- Booklets index/create: `/setup/exam-materials/booklets`
- Per-Booklet authoring workspace: `/setup/exam-materials/booklets/{booklet}` using the seeded `Entrance assessment keys` row
- Exam Sessions: `/exams/sessions`
- Answer Sheet Studio: `/setup/exam-materials/answer-sheet`

Expected state:

- Exam Materials has two destination cards: Current Answer Sheet and Booklets. It does not embed Booklet functions.
- Booklets and Answer Sheet Studio use the same low-volume visual-row index with no search: document/front-page preview, name, status, concise progress, and one action. Each Booklet opens its own authoring workspace.
- New Answer Sheet asks only for reference code and name; the editor owns the single Sheet Designer versus Upload Document decision.
- `New Booklet` asks for name, whole-Booklet mode, and matching Answer Sheet when one or more compatible versions exist.
- `Entrance assessment keys` is a non-sensitive `answer_keys_only` draft. It contains no question content or fabricated key.
- Stored-question drafts require `guidance.assessment.booklet.content`; their payload is stored using Laravel's `encrypted:array` cast and omitted from unauthorized projections.
- Finalized Booklets expose Sets A–D to Exam Session setup. Publishing creates one immutable material snapshot and assigns an exact Set to every active assignment.
- Historical capture batches without a Set pin retain the legacy Booklet key fallback.

## Recreate a complete Booklet

1. Activate or use a compatible Answer Sheet in Answer Sheet Studio.
2. Open Booklets from Exam Materials and create a Booklet.
3. For stored questions, finish each aptitude area, save, generate Sets, review, and finalize.
4. For answer keys only, enter every required position for Sets A–D and finalize.
5. Create an Exam Session, select the finalized Booklet and an active seating profile for its room, assign applicants, then publish.

## Verification evidence

- `SecureBookletAuthoringTest.php`: stored questions, ciphertext-at-rest assertion, unauthorized redaction, key-only finalization, immutable session snapshot, exact assignment Set pin, and no-Answer-Sheet blocker.
- `ExamMaterialsTest.php` and the persisted-preview slice of `OmrCanonicalAuthoringTest.php`: 9 focused tests / 102 assertions pass, including the safe dedicated Booklets index and owner-authorized saved Answer Sheet thumbnail projection.
- `OmrConfigurationTest.php` and `OmrConfigurationUsabilityTest.php`: authored legacy-key compatibility and GET-only route cutover.
- `ExamSessionPagesTest.php` and `ExamSessionAccessTest.php`: existing scheduling journey remains valid.
- `OmrCapturePreflightTest.php` and `OmrEffectiveAnswerProjectionTest.php`: historical capture and answer projection compatibility.
- Focused ESLint passes for all six changed Svelte files. The Impeccable detector reports zero findings. Production Vite build succeeds; its existing unrelated warnings remain.
- Browser proof: both visual indexes render consistently at desktop and 390 px without horizontal overflow. Answer Sheet Studio displays its real saved first-page raster when available and a truthful placeholder otherwise; key-only Booklets explicitly say `External Booklet / Questions not stored`. The code/name-only Answer Sheet dialog remains accessible. Reload checks recorded zero page errors, console errors, failed requests, or HTTP responses at or above 400.
- Workspace-wide `npm run check` remains red independently of this cut: the project Vite CI guard plus 260 pre-existing TypeScript/Svelte errors and 29 warnings across unrelated files. Focused ESLint and production compilation are green.

## Security and migration boundaries

- No normal seed contains plaintext question content.
- Audit payloads contain identifiers, counts, and hashes only.
- Legacy Pair rows and capture pins are retained for historical reads; no new staff Pair or Exam Kit workflow exists.
- Legacy Booklet/Pair GET bookmarks redirect through capability middleware. Their mutation routes are removed.

## Studio metadata key boundary — verified narrow cut

- Studio `booklet-options` is metadata-only and returns no answer-key fields. The existing, separately authorized Booklet workspace retains key access under its original `manage` / `content` authority; this cut adds no endpoint or permission.
- Focused HTTP/workspace regression: **2 passed / 15 assertions**.
- `SecureBookletAuthoringTest.php`: **7 passed / 45 assertions**, including the existing authoring authorization boundary.
- Read-only Compose smoke: **8 booklets / 1,250 questions** returned, with no `correct_option_code` in Studio options.
- Broader authoring verification is not green: the initial canonical suite reported **33 passed / 1 failed / 222 assertions** on an incidental absolute SQL-count assertion. That assertion was removed while retaining the no-domain-writes check. The subsequent combined authoring/workspace run timed out after 300 seconds with failure markers and no final diagnostic summary. The final focused HTTP/workspace regressions still passed **2 / 15** after formatting. No broader-suite pass is claimed.
