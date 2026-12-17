## Why

Applicant suggestions now work, but selecting a full school, strand or previous-course name makes existing text tags print that full name. Staff need optional compact output in Word and HTML templates without shortening the saved application or confusing short macro names with short printed values.

## What Changes

- Add optional `{{last_school_short}}` and `{{strand_or_prev_course_short}}` template fields, with human-readable labels and short macro aliases `{{school_short}}` and `{{history_short}}` in the same authorized Word Copy / HTML Insert picker.
- Offer native school `{{last_school_enrolled}}` alongside abbreviated school output; keep native history and applied-course name/code choices available as explicitly confirmed by the founder.
- Keep applied-course short output on existing `{{course_applied_code}}`, including its existing `{{course_code}}` / `{{cc}}` aliases; distinguish it from the full-name `{{course_applied}}` field.
- Resolve school/history short values in this order: explicit known abbreviation mapping, already-abbreviated text, deterministic initials from unmatched names. Required examples: `ispsc` and `ISPSC` → `ISPSC`; unmatched `Ilocos Sur College` → `ISC`; known Humanities and Social Sciences → `HUMSS` rather than `HSS`.
- Label existing alternate macro spellings as aliases, not abbreviated output. Show examples and best-effort status for the new short-output fields.
- Preserve raw applicant text, existing tags, active templates, stored generated documents, authorization, and freeform intake. No automatic template activation or source-file replacement.
- Founder decision supersedes the earlier official-only/fail-closed research recommendation: generated shorthand is permitted, but MUST NOT be represented as an official abbreviation or a compliance certificate.

## Capabilities

### New Capabilities

- `template-short-output`: Optional abbreviated school/academic-history output, deterministic precedence, applied-program code discoverability, and consistent Word/HTML picker and rendering behavior.

### Modified Capabilities

None. Existing full-text tags and `course_applied_code` retain their meanings; the new capability is opt-in.

## Impact

- Target implementation only in `system/`: Result Sheet data provider, alias catalog, placeholder replacement/analyzer/builder allowlists, sample context, and shared placeholder picker; equivalent office-document catalogs/resolvers only where those same student fields are supported.
- Reuse `Program.code` for applied course; add no new registry, table, mandatory application field, dependency, or runtime external lookup.
- Legacy disposition: preserve the existing template list/Create/Edit/activation shape and Word Copy → Upload → Preview / HTML binding workflows. Add optional output fields; do not revive legacy dual-applicant `_2` tags.
- Trace: applicant academic-history free-text inputs (FR-001/002/004 as traced by `simple-application-suggestion-lists`), current template authoring/printing contracts in `openspec/specs/print-quality/spec.md`, and source audit in `docs/research/philippine-academic-intake-reference.md` §5. That audit describes source evidence, not the latest fallback policy.
- This change owns abbreviation presentation only. Autosuggestion matching, eligibility, scores, releases, and template lifecycle are intentionally unchanged.
