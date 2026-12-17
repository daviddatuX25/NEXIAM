# Search and runtime recovery — continuation checkpoint

**Recorded:** 2026-10-08. **Purpose:** preserve the founder's intent and future work across sessions; not a new implementation authority or whole-system acceptance certificate.

## Session correlation and ownership

- Linked session: `01a11704-ad9f-7743-a317-6aba19a5c003`, titled **Find Draft Sessions in Search**. Archive lookup verified its last recap: scheduling should find draft examinees; the Celia endpoint worked, but actual dropdown/roster verification was blocked by the missing Test Kit table.
- This recovery conversation reproduced that same blocker. Continue stabilization here; pause the older session's execution, **not its plan**. Do not run both against shared files. A later session should load this checkpoint and the owning OpenSpec before editing.
- Repository plans, not chat titles or reviewer claims, carry authority. Preserve Founder → roadmap/GF → owning OpenSpec → evidence order. No blanket approval for unrelated feature execution follows from this note.

## Original intent that remains in scope

1. Standardize familiar operational list layouts and behavior rather than inventing independent per-page interfaces. Preserve responsive table/cards, progressive detail, selection parity, contextual actions and scoped navigation.
2. Standardize Scheduling, Monitoring and Grading search: typing edits a draft and requests bounded protected suggestions, without silently filtering rows. Explicit Enter/free-text/session selection commits a filter; examinee selection navigates once to its authorized parent roster and focuses the matching row.
3. Find inner values, including examinee name/reference and session/room. Scheduling must include authorized draft assignments: searching `cel` must find synthetic Celia in `EX-NOTICE-PERMIT`, without broadening Monitoring's lifecycle or Grading's eligibility.
4. Preserve draft text and accepted results during pending/failed/cancelled requests; permit explicit retries; fence stale suggestions across query, cycle, principal and workspace changes. Keep search X separate from Reset, keyboard/IME/ARIA and reduced-motion behavior intact.
5. Carry the earlier intake improvements forward: concise Apply/confirmation guidance, MM-DD-YYYY display with ISO submission, PSGC addressing and searchable school/course fields. Historical session recaps describe delivery; they are not fresh acceptance of every consumer or external catalog.

## Existing plans to retain, not abandon

| Workstream | Existing planning entry | Implementation boundary / continuation rule |
|---|---|---|
| Search interaction and deep roster lookup | [Search plan](search-suggestion-dropdown-and-inner-match-plan.md), [master architecture/search handoff](master-architecture-blueprint-and-search-dropdown-handoff.md) | [instant-session-search-suggestions](../../openspec/changes/instant-session-search-suggestions/); current design supersedes older monitoring/grading-only examples. Keep tasks 2.3, 2.8, 4.6–4.8 open until their complete acceptance is evidenced. |
| Operational card/table cohesion | [Operational layout handoff](operational-card-and-table-cohesion-handoff.md), [unified deep-search/program/policy plan](unified-deep-search-program-hub-and-policy-cohesion-plan.md) | Preserve existing shared components and domain scope; identify the matching OpenSpec for each next cut rather than treating the blueprint as blanket completion. |
| Context workspaces, program governance and conversations | [Context workspace handoff](CONTEXT-WORKSPACES-HANDOFF.md), [workspace plan](context-workspaces-plan-and-handoff.md), [applicant messaging plan](applicant-messaging-alignment-plan.md) | Distinct program/department/cycle and applicant identity/attempt/thread axes, quota authority/concurrency, staff-only versus applicant-visible lanes and office inquiries remain separate owning changes. Prototype/reviewer wording is not runtime acceptance. |
| Intake presentation and inputs | [applicant-submission-guidance](../../openspec/changes/applicant-submission-guidance/), [applicant-intake-form-inputs](../../openspec/changes/applicant-intake-form-inputs/) | Do not lose earlier delivered intent; verify external catalog and browser limitations from their HANDOFFs before expanding it. |
| Canonical privacy consent | [public-intake-window-consent-authority](../../openspec/changes/public-intake-window-consent-authority/) | Immutable published privacy revision, explicit intake designation, exact receipt binding and no legacy/current-pointer substitution. No real designation or legal text was invented by recovery. |
| Test Kit bundle and scoring | [Test Kit implementation plan](versioned-test-kit-bundle-implementation-plan.md), [evidence inventory](versioned-test-kit-bundle-evidence-inventory.md) | [versioned-test-kit-bundle](../../openspec/changes/versioned-test-kit-bundle/) remains incomplete; [versioned-test-instruments-and-scoring](../../openspec/changes/versioned-test-instruments-and-scoring/) remains separate and incomplete. Browsable pages do not certify publication, raw scoring, norms, OMR acceptance or institutional qualification. |

## Recovery evidence, not whole-feature completion

- Earlier dashboard freeze: server omitted computed `kpis.dismissed`; restored and verified in the dashboard owning handoff.
- Exam Sessions HTTP 500: uncommitted Test Kit preflight queried `test_kit_versions` before the schema existed. Applied only the reviewed `2026_10_08_010000_create_versioned_test_kit_tables` migration. Sessions, create and existing roster open; no kit was activated or session published.
- Policy/Setup failures: applied reviewed nullable `public_policy_id` and revision `kind`/designation-index migrations (`020000`, `024400`). Removed the redundant global `RuntimeException` import that blocked migration tests. Another concurrent worker restored the empty `PublicPolicy::designatedIntake` rejection branch; this conversation did not author that fix.
- Setup PHP parse failure: removed an extra class-closing brace from `OmrDiagnosticRun`. PHP syntax check and actual Setup rendering passed.
- Blank Release page: replaced undefined browser `route('release.batch', ...)` calls with the existing `/release/print/batches/{gradingSession}` convention. Actual rebuilt Release and Batch Print #16 opened without page errors; printing was not submitted.
- Search regressions: actual failed-year probe initially observed one aborted request and zero Enter retries. Scope fencing now blocks stale suggestion actions, not deliberate free-text retries; rebuilt smoke observed exactly one retry and accepted filtered URL. Default year option now states the active academic year rather than falsely claiming all-year rows.
- Two added search regressions failed before repair; the full `session-search-page.test.ts` file passed **14/14** afterward. Non-clearing production builds passed, preserving existing hashed assets; compiler/accessibility/chunk-size warnings remain.
- Public mobile real flow: `cel` showed Celia, selection opened `/exams/sessions/21?focus_assignment_id=3626`, and the Celia roster row carried the focus ring with no captured page errors. No synthetic applicant/session data was edited.
- Browser inventory exercised 14 staff/public destinations and 22 Setup destinations (overlapping policy index included), plus public mobile session/roster and local Release batch navigation. The 22 Setup destinations rendered HTTP 200 without captured page errors. This is page/navigation smoke, not all roles, mutations, concurrency or full workflow acceptance.

## Outstanding evidence and future sequence

1. Preserve this recovery and reconcile the search HANDOFF with the linked session; finish the remaining Scheduling/Monitoring/Grading acceptance matrix serially. The Celia path and failed-year retry are now verified slices, not automatic closure of all open search tasks.
2. Review the four remaining Test Kit migrations (`010010` applicability, `010020` ownership, `010030` production pins, `010040` diagnostic contracts) as an explicit owning-change rollout. Ownership guards would prevent updates to unclassified existing OMR drafts. Do not reset, relabel ownership, fabricate qualification or enable component-active fallbacks to make screens appear ready. Resolve the preservation/cutover boundary with the founder first.
3. Repair and rerun the independent test blockers: `PublicIntakeAuthorityTest` currently **14 passed / 3 failed / 229 assertions** (missing User import, outdated school/strand POST fixture, SQLite rollback foreign-key failure); `TestKitCurrentEvidenceTest` **4 failed before assertions** because its private-plan fixture violates current attribution/payload guards. Do not weaken guards or call these suites green.
4. Keep no-designated-privacy-policy as a truthful unavailable intake state until an authorized actor publishes/designates an institution-approved revision. Recovery migrations neither designate a policy nor rewrite old consent receipts.
5. Resume operational layout/program/workspace/messaging and wider intake plans under their respective OpenSpecs after runtime stabilization. Do not abandon them, merge their authority into search, or mark their feature tasks done from these page-opening checks.

**Next-session entry:** read the master reference, project context, this checkpoint, and the chosen owning change's design/tasks/HANDOFF; inspect intervening source changes. Do not resume from the linked session's obsolete missing-table/build-timeout checkpoint or reapply migrations blindly.
