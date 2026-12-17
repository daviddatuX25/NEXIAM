## Why

Staff records retain only a single free-text name, so greetings cannot address staff naturally and official name components cannot be selected reliably. Result-sheet signatory tags are separate unlinked configuration strings, while the builder permits a signature component to bind an unrelated person; the system needs structured staff identity and explicit, auditable signatory ownership.

## What Changes

- Add structured staff given, middle, family, and suffix names, plus optional professional credentials, without parsing or overwriting existing free-text names automatically.
- Use the staff given name for the staff-home greeting and preserve a composed full-name display for directory/account consumers.
- Let authorized personnel managers explicitly assign institutional signatory positions to staff accounts; preserve the position title independently from staff role helpers.
- Add role-scoped full-name-and-credentials tags and the explicit `{{full_name_and_credentials}}` primary Guidance Counselor alias. Keep `{{full_name}}` bound to the applicant.
- Make the builder distinguish applicant, institution, counselor, and institutional signatory fields; prevent signature components from binding applicant or unrelated fields and deriving a misleading role label from a tag caption.
- Keep credentials optional; when absent, composite output contains only the full name with no extra separator. Unassigned or inactive signatories render blank rather than falling back to an unverified configured name.

## Capabilities

### New Capabilities
- `structured-staff-identity`: structured staff names, optional credentials, legacy-safe preservation, and staff-facing display behavior.
- `result-sheet-signatory-integrity`: explicit staff-to-position assignments, role-correct result-sheet bindings, and optional composite name/credential tags.

### Modified Capabilities
- None. No matching canonical capability spec exists under `openspec/specs/`; these contracts are introduced in this change.

## Impact

- `system/database`: additive nullable name/credential columns and institution-scoped signatory assignments; no guessed historical name-part backfill.
- `system/app/Staffing`, staff FormRequests/controllers, staff profile and personnel create/edit/provisioning pages, directory and greeting projections.
- `system/app/ResultSheet` placeholder catalog, builder/analyzer, data provider, renderer, template picker and signature component contract.
- Focused Pest/Vitest coverage, local/testing seeds, this change’s HANDOFF/tasks, and the master-reference checkpoint.
- No dependency change, applicant identity change, active-template rewrite, historical document rewrite, or automatic promotion of signatories.