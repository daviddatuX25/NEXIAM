## Context

The public application currently has three `type="date"` birthdate fields. Their visible format is browser-locale-dependent, while Laravel validation/authentication expect a date and applicant identity matching uses `Y-m-d`. `PhilippineAddressSelector.svelte` currently permits manual or PSGC mode and is shared by public application and staff address correction. The public form stores academic history as existing text fields (`last_school_enrolled` and `strand`); no school/program catalog IDs are part of the submission contract.

Research in [`docs/research/philippine-academic-intake-reference.md`](../../../docs/research/philippine-academic-intake-reference.md) used official DepEd, CHED, and data.gov.ph sources. DepEd BEIS exposes a human-facing school-search page; CHED HEIDA exposes regional public directory pages. The DepEd school snapshot on data.gov.ph is a SY 2020–21 PDF. data.gov.ph's own SPA calls a custom JSON metadata endpoint with an `x-api-key`, but no external API contract was found; the school resource it returns is still a PDF. The CKAN-style `/api/3/action/status_show` path returned the Angular HTML shell, not JSON. Do not build an applicant-time dependency on undocumented endpoints or scraping.

## Goals / Non-Goals

**Goals:**

- Show `MM-DD-YYYY` consistently for applicant birthdate entry and convert valid values to the unchanged ISO date request contract.
- Offer PSGC geographic selection only on public `/apply`, while preserving the staff correction form's current manual fallback.
- Make school, SHS-history, and transferee-program suggestions searchable and keyboard-accessible; keep the existing text fields as the persisted value and allow custom text without requiring a catalog match.
- Keep suggestions offline, source-cited, versioned/as-of-dated, and non-authoritative. Include current Strengthened SHS labels separately from legacy strands/specializations.

**Non-Goals:**

- Changing age/date eligibility, access-key authentication, admission identity, schema, or request validation semantics.
- Requiring an applicant to select a suggested school/program, adding new reference-ID persistence, or treating suggestion data as an eligibility whitelist.
- Scraping external school directories at runtime, introducing a new third-party API, or claiming complete/current school and degree coverage absent a verified official source.
- Removing manual address entry from staff correction surfaces or changing the PSGC provider.

## Decisions

1. **Date presentation is text; transport remains ISO.** Use one reusable applicant birthdate field with a visible `MM-DD-YYYY` cue, numeric mobile keyboard, auto-inserted separators for eight-digit entry, and strict calendar parsing. On the three public applicant forms, transform only the request value to `YYYY-MM-DD`; retain invalid display text for correction. Keep Laravel's existing `date`/`before:today` rules and access-key comparison unchanged. Native `type="date"` was rejected because it cannot guarantee a cross-browser dashed display format; a numeric keyboard alone omits separator keys on common phones.
2. **Scope PSGC-only behavior to `/apply`.** Add a narrowly scoped component option that hides the mode toggle and manual geographic entry only on public application. Keep PSGC's existing location cascade and street/house/postal fields; staff correction uses the default behavior and is unchanged.
3. **Use local suggestions, never an API at applicant runtime.** Implement an accessible reusable searchable input/combobox that supports keyboard and pointer selection. A uniquely matching result is active for Tab completion; with multiple results, applicants can use arrows then Tab/Enter. Escape dismisses the list and cancels implicit Tab completion. Arrow navigation scrolls the active option into view in the bounded list. Selected entries populate the existing text value; typing and submitting an unlisted value remains valid. Keep source labels/aliases in a local dataset with publisher, source URL, source-as-of, retrieval/review date, and catalog version metadata. Leave existing request middleware normalization of surrounding whitespace unchanged; catalog matching must not replace or canonicalize entered values. Do not persist catalog IDs or modify API/database contracts in this cut.
4. **Treat every academic catalog as guidance, not a gate.** Include legacy DepEd strands and TVL specializations, current SSHS Academic/TechPro tracks and elective clusters, and commonly recognized CHED degree titles/aliases as distinct suggestion groups. Because no graduation-year/curriculum selector exists and SSHS has no strands, do not infer a curriculum or require one option. Preserve whatever text the applicant enters.
5. **Do not label the school list exhaustive/current.** The local school suggestions are ten observed HEIDA Region I higher-education names only; they exclude DepEd basic-school entries and all other regions. The Region I page reported 153 records, so these ten names are a suggestion sample, not its full directory. CHED program titles are also examples, not a complete national catalogue. Display the school coverage limit and keep all unlisted values valid; never infer that a school/program is missing because it is absent from suggestions.

## Risks / Trade-offs

- [Risk] Browser autofill may supply a birthdate in another shape → keep the format cue clear, reject ambiguous/impossible input instead of guessing, and test invalid plus leap-day cases; retain server validation.
- [Risk] PSGC data may fail to load while manual entry is disabled on `/apply` → show an explicit temporary-unavailable message, keep address optional as it is now, and never silently restore manual mode or change staff behavior.
- [Risk] Users may mistake suggestions for a mandatory or complete catalog → preserve freeform values, announce that unlisted entries are accepted, and document source/freshness.
- [Risk] DepEd school data may be stale and CHED program data incomplete → version and cite every list, include aliases, and never block submission on catalog membership.
- [Risk] Strengthened SHS removed strands while historical student records use them → present current clusters and historical strand/specialization categories distinctly; do not describe old strands as current.

## Migration Plan

No database migration or data rewrite. Keep all submitted academic values as the existing strings. Deploy the UI and local suggestion assets together; rollback restores the previous fields and selector toggle without changing stored submissions.

## Data source boundary

- Resolved 2026-10-08: the official DepEd SY 2020–21 school resource is a dated PDF, not a reviewed structured school directory. The custom data.gov.ph metadata route requires a browser `x-api-key` and has no published external contract. This cut will not bundle or query that source; it uses only the ten verified HEIDA Region I higher-education names in the local suggestions and explicitly marks that set partial. DepEd basic-school names and other regions remain accepted as freeform text.
