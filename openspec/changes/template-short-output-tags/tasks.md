## 1. Confirm current template and data seams

- [x] 1.1 Reinspect the current active Result Sheet Word source and analyzed macros, legacy `ResultSheetTemplateService` and Create/Edit workflow, and current `ResultSheetDataProvider`/placeholder/renderer paths. Record legacy disposition → FR/story → Word Copy/HTML Insert/preview/print states → this spec → acceptance scenarios in the change handoff before coding.
- [x] 1.2 Inventory advertised applicant fields and actual data construction across Result Sheet and supported office-document student contexts, including `DocumentPrintController`, `RenderDocumentPrintItem`, notices/frozen contexts where relevant, `DocumentFieldPolicy` and `MasterDataFieldCatalog`. Record supported surfaces and existing GF-21 capability/scope/transaction/audit/activation boundaries; do not expose fields on unsupported grains.

## 2. Implement deterministic short-value presentation

- [x] 2.1 Add a focused domain-owned formatter and versioned explicit mapping data in `system/app/ResultSheet` or the existing shared document support seam proven in task 1. Implement mapping → compact acronym recognition → Unicode initial derivation with the exact design rules and output basis. Include reviewed HUMSS/ABM/STEM mappings; never use mutable suggestion alias order as print authority.
- [x] 2.2 Add behavior regressions covering known mapping precedence, mixed-case mapping output, ispsc/ISPSC, dotted/spaced single letters, unmatched Ilocos Sur College, all-caps multiword names, connective-only text, blank/punctuation-only input, qualification distinctions, Unicode and conflicting normalized mappings. Verify the original applicant strings remain unchanged.
- [x] 2.3 Populate school/history short values from their own source fields in Result Sheet and all supported student document contexts, using the same formatter. Keep existing applied-program code and legacy full-text fallback meanings unchanged; no school fallback in the new history field. Preserve frozen contexts and existing output artifacts.

## 3. Register selectable tags throughout authoring and rendering

- [x] 3.1 Extend `TemplateFieldAliasCatalog`, `ResultSheetPlaceholderService` replacement/slot keys, analyzer and builder allowed bindings/sample contexts with `last_school_short`/`school_short` and `strand_or_prev_course_short`/`history_short`. Update corresponding policy/master/surface catalogs only for task-1 supported student contexts. Ensure unknown tags remain rejected.
- [x] 3.2 Update `ResultSheetTemplateController` placeholder groups and shared `PlaceholderPicker` cards to distinguish abbreviation values, full names and existing applied-course codes. Rename the misleading Short alias caption to Tag aliases; make each offered alias copyable in Word and insertable in HTML without altering unrelated binding behavior.
- [x] 3.3 Add focused rendered UI and consumer-level Word/HTML integration regressions for new canonical tags/aliases, applied vs previous course separation, missing history, escaped text and retained authorization. Do not pin incidental UI wording or test copies of the mapping table.

## 4. Exercise real output and publish evidence

- [x] 4.1 Run affected PHP/Vitest regressions, scoped PHP formatting and relevant frontend checks; build current source using normal Compose runtime conventions. Generate actual synthetic Word-to-PDF and HTML-to-PDF outputs containing known and derived short values side by side with original values; inspect actual PDF text and visual layout without modifying active templates or applicant data.
- [x] 4.2 Verify actual authorized template picker Word Copy and HTML Insert, preview/save/reopen through disposable inactive templates on desktop and 390px. Verify the normal served build and intended HTTPS durable asset snapshot rather than assuming local and HTTPS runtime state agree; retain existing hashed assets and report any unrelated check failures.
- [x] 4.3 Update this change's HANDOFF, tasks and master checkpoint with observed output, exact field/tag examples, supported surface list, source/mapping limitations, staff/applicant demo credentials (or public/no-login status as applicable), additive seed/recreate commands and starting state/URLs. No shared reset/reseed, automatic activation, dependency change or historical document rewrite.
