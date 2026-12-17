## 1. Trace and source data

- [x] 1.1 Extend the E2-S02/E2-S04 applicant intake trace with legacy Apply field layout, PRESERVE/REWRITE dispositions, FR-001/002/004 and FR-005–007 links, page states, date conversion, PSGC outage, no-match, and accessibility acceptance.
- [x] 1.2 Record the verified source boundary: DepEd BEIS is a human-facing search page; the SY 2020–21 open school resource is a PDF, and data.gov.ph's metadata endpoint requires `x-api-key` without a published external contract; CHED HEIDA Region I is a public HTML directory. Use only source-backed HEIDA entries in the local sample and do not bundle/consume the undocumented PDF or API at runtime.
- [x] 1.3 Create a reviewed local suggestion dataset for the ten observed CHED HEIDA Region I HEI names, CHED program examples, current Strengthened SHS tracks/clusters, and legacy strands/TVL specializations. Include aliases plus publisher, source URL, source-as-of, retrieved/reviewed dates, and catalog version. Mark school/program coverage as limited and dated; do not claim a complete/current national catalogue or include unsupported DepEd basic-school entries.

## 2. Applicant birthdate entry

- [x] 2.1 Add a strict MM-DD-YYYY calendar parser/formatter and shared accessible applicant birthdate input; auto-insert separators for eight digit-only entries from numeric mobile keyboards, and cover valid dates, leap years, impossible dates, incomplete/reversed formats, ISO conversion, and formatted input in Vitest.
- [x] 2.2 Replace the birthdate controls in Apply, Confirmation, and Applicant Login with the shared field. Convert valid values to the existing YYYY-MM-DD form request value; preserve visible input through server validation errors and leave Laravel validation/authentication behavior unchanged.
- [x] 2.3 Add frontend/HTTP acceptance coverage proving valid date conversion on all public surfaces, invalid dates do not submit stale dates, and existing before:today/access-key checks remain effective.

## 3. Public PSGC-only address

- [x] 3.1 Add an `allowManual` option to PhilippineAddressSelector that defaults to the current manual-capable behavior; pass `allowManual={false}` only from public Apply and retain staff correction behavior.
- [x] 3.2 In restricted PSGC mode, show an explicit unavailable-data message if the local provider fails; do not enable manual address mode or make the existing optional address a submission blocker.
- [x] 3.3 Extend `philippine-address-selector.test.ts` for PSGC-only mode, staff-compatible manual mode, NCR/province cascades, unchanged address payload, and provider-load failure.

## 4. Searchable suggestions

- [x] 4.1 Add a reusable accessible applicant intake suggestion input that filters local names/aliases, limits rendered results, supports pointer and Arrow/Enter/Escape/Tab behavior, announces result state, scrolls active keyboard options into view, and never requires a catalog selection.
- [x] 4.2 Add deterministic Vitest coverage for alias matching/ranking, empty/no-match data, duplicate campus names, keyboard selection and visibility, freeform entry, and preserving entered text without catalog replacement—including Escape followed by Tab.
- [x] 4.3 Integrate suggestions with `last_school_enrolled` and the classification-dependent `strand` field in Apply. Distinguish current SSHS choices from historical strands/specializations; keep current freeform strings and program-preference selectors unchanged.
- [x] 4.4 Add component/page and Pest acceptance tests proving an unlisted school, legacy SHS choice, current SSHS cluster, and unlisted transferee course remain accepted in the existing text contract after standard surrounding-whitespace normalization.

## 5. Runtime and handoff evidence

- [x] 5.1 Exercise the public application, confirmation, and applicant login in Compose/Chromium: verify valid/invalid birthdate handling, custom school/course text, keyboard suggestions, PSGC selection, no manual mode, and 390px layout; component tests verify provider failure and staff manual mode.
- [x] 5.2 Run the focused Vitest/Pest suites, Svelte checks, formatter, production build, and strict OpenSpec validation; record observed pass/failure results and unrelated global check blockers in HANDOFF.
- [x] 5.3 Create the owning HANDOFF with source/catalog provenance and limitations, existing demo credentials/reset/recreate steps, expected state and URLs; update the master checkpoint.
