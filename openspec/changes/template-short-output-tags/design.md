## Context

The founder requested short printed school, strand/previous-course and applied-course values with selectable tags in both Word and HTML authoring. The latest decision explicitly permits `ispsc` → `ISPSC` and unmatched `Ilocos Sur College` → `ISC`; it supersedes the earlier official-only print-blocking direction recorded in research §5. Source evidence remains useful but is not a completeness prerequisite for generated shorthand.

Current Result Sheet seams are `ResultSheetDataProvider`, `TemplateFieldAliasCatalog`, `ResultSheetPlaceholderService`, analyzer and builder catalogs, and the shared `PlaceholderPicker`. Applied course already provides name and code separately. The template previously inspected was ICAT Results (Word), using `course_applied_code` and raw `strand`; inspect its current state again before implementation. Office-document student contexts separately populate `strand`/`shs_strand`; do not assume registration alone makes a new field render there.

## Goals / Non-Goals

**Goals:** deterministic opt-in short output, clear picker labels, same values in actual Word/PDF and HTML/PDF, retained raw data, and known-mapping precedence over inference.

**Non-Goals:** changing autosuggestions or intake validation, new mandatory fields/tables, a school registry, changing existing macro semantics, automatic activation or rewriting saved templates, modifying scores/eligibility/release/authz, claiming generated output is official, or reviving `_2` slots.

## Decisions

### 1. Separate output values from macro aliases

Introduce canonical `last_school_short` and `strand_or_prev_course_short`; their short macro spellings are `school_short` and `history_short`. Both canonical names and aliases resolve to the same respective SHORT value. Keep existing `strand`, `strand_or_prev_course`, `shs_strand`, `course_applied`, `course_applied_code`, and aliases unchanged. Do not add a redundant applied-course formatter: `course_applied_code` remains the institution-selected code.

Picker cards: “Last school — abbreviation,” “Strand / previous course — abbreviation,” “Course applied — full name,” and “Course applied — code.” Show an example and a concise “Known abbreviation, otherwise generated initials” description for the new fields. Existing “Short:” alias chips become “Tag aliases:” to avoid implying a transformation. Word Copy and HTML Insert must offer the same canonical fields and usable aliases; choosing an alias in Insert mode inserts that alias, not an unrelated copy operation.

### 2. One pure, deterministic formatter

Use one domain-owned PHP helper for school/history presentation, not a second matching algorithm in JavaScript. Inputs: raw text, category (`school`, legacy/current academic history, or previous course), and a bounded explicit mapping catalog. Output: value and basis (`mapped`, `preserved`, `derived`, `empty`) for preview/sample diagnostics; basis need not be printed or persisted as a new audit event.

Precedence:

1. Normalize surrounding/repeated whitespace, Unicode canonical form and case for exact mapping lookup. Permit punctuation/spacing variants only when explicitly declared equivalent in the mapping. Match full labels or declared aliases, not substring/fuzzy matches. A conflicting normalized key does not select the first row; skip that mapping and use the remaining deterministic fallback.
2. Explicit mapping wins, preserving its chosen spelling (including mixed-case official forms such as `BSCpE`). Include documented mappings for familiar history labels such as Humanities and Social Sciences → HUMSS, Accountancy, Business and Management → ABM, and Science, Technology, Engineering and Mathematics → STEM. Reuse reviewed source references, but never treat an arbitrary first search alias as the display code. Maps are versioned code/data, not live staff-edited suggestion lists; no runtime network request.
3. With no mapping, recognize a compact single alphabetic token of 2–16 letters as already abbreviated and uppercase it, independent of input casing. A sequence of single-letter alphabetic tokens separated only by spaces/dots/hyphens (e.g. `I.S.P.S.C.` or `I S P S C`) is likewise compacted and uppercased. Do not infer an abbreviation merely from all-capital multiword text. Other spaced short forms need a declared mapping rather than broad space deletion. This conservative heuristic intentionally can uppercase an unknown single-word name; it is best-effort, not identity verification.
4. Otherwise derive uppercase initials from Unicode letter/number word tokens. Strip possessive apostrophes before tokenization; ignore the fixed connective words `and`, `of`, `the`, `in`, `for` when at least one substantive token remains. Do not discard substantive words, expand school abbreviations, guess spelling, or collapse distinct course titles. If every token is connective, use initials of all tokens. Qualification suffixes such as NC II remain distinguishable tokens; NC II alone is never treated as proof of a specific specialization. No tokens yields empty output. There is no full-name fallback or missing-official-code print block.

Qualification clarification: retain `NC`/`COC` and an immediately following Roman numeral as whole uppercase tokens when deriving the rest of a title; `Caregiving NC II` → `CNCII`, and `Caregiving NC III` → `CNCIII`. Ordinary word-initial derivation must not erase the qualification-level distinction.

Required examples: ispsc/ISPSC → ISPSC; Ilocos Sur College → ISC; ILOCOS SUR COLLEGE → ISC; known HUMSS full label → HUMSS; unknown multiword course → derived initials. Blank input → blank, never N/A initials. All processing is presentation-only; template fillers retain their escaping rules.

### 3. Preserve source semantics and supported surfaces

School short output uses `last_school_enrolled` only. History short output uses `strand` for either applicant type; do not use school as previous course when history is absent, even though an existing legacy full-text tag has that fallback. Do not identify a previous course using the currently applied Program.code. Applied-course code must use the same preference selection as the existing code tag.

Register the fields end-to-end in Result Sheet aliases, replacement keys, analyzer, builder bindings, samples and picker groups. In the shared office-document editor, expose them only for authorized student contexts that have school/history inputs, and wire synchronous and queued context providers consistently (`DocumentPrintController`, `RenderDocumentPrintItem`, policy/master catalogs as applicable). No advertisement on unrelated surfaces lacking the underlying data. No new capability grants: GF-21 and existing surface/grain policies remain authoritative.

### 4. Keep old output and user data intact

New fields are opt-in. No mass data normalization, seeding of shared admission attempts, implicit template migration, or automatic replacement of the active Word source. Existing rendered files and frozen delivery contexts remain unchanged. Reprinting using an existing frozen context continues to use that snapshot; a new render obtains short fields through its normal context construction. Mapping updates require explicit review and versioned changes, not live suggestion-list edits.

## Risks / Trade-offs

- Generated initials may be ambiguous or nonstandard → describe them as generated/best-effort, retain full text and prefer explicit mappings. The founder accepts this trade-off instead of strict official-only blocking.
- Unknown single words can resemble abbreviations → narrow the heuristic to the declared rule and test it; never infer identity or eligibility.
- Shared picker and multiple render contexts can drift → only advertise end-to-end supported bindings and verify actual Word/PDF and HTML/PDF with the same synthetic examples.
- Edited live suggestion aliases could alter historic output → do not consult mutable suggestion lists as print authority.

## Migration Plan

No database migration is expected. Ship helper/catalog and all context/picker consumers together; retain existing hashed assets when publishing the normal Compose build and refresh the durable HTTPS build snapshot according to its handoff. No template is activated or modified by deployment. Staff opt in by copying/inserting the new tag into their own draft and verifying it through the existing workflow. Rollback removes use of new fields from drafts before reverting code; preserve source files and rendered history.

## Open Questions

None blocking the proposal. Actual active template bytes, supported office surface/grain coverage and current frozen-context seams must be rechecked during task 1 before edits; record any newly uncovered authority gap instead of extending unrelated document workflows.
