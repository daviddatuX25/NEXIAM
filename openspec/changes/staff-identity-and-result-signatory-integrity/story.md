# Story: Structured staff identity and result-sheet signatories

**Requirements:** FR-089, FR-090, BR-012, GF-04 CAP-029/030.  
**Legacy trace:** [`09-staff-personnel-lifecycle-trace.md`](../../../docs/legacy-reference/09-staff-personnel-lifecycle-trace.md).  
**Owning change:** `staff-identity-and-result-signatory-integrity`.

## User story

As an authorized staff manager, I need first and last names stored separately so staff greetings can use a short name and result-sheet templates can distinguish applicant names from institutional signatories. As HR, I need to record optional credentials and explicitly assign signatory positions so each printed signer name and role correspond to the selected active staff member.

## Page and state contract

- **Personnel directory:** Keep the existing list/filter/table-and-card layout. Structured accounts show composed first-middle-last-suffix names; legacy accounts retain their current display string.
- **Create and provisioning:** Require first and last name independently. Middle name and suffix are optional. Credentials are optional and HR-only across Create, preparation, batch onboarding, and fast provisioning.
- **Edit:** Preserve legacy full names until HR intentionally supplies both first and last. HR may set/clear optional credentials and explicitly assign supported signatory positions. Each position is institution-scoped, has one owner, and is transferable. Stale owner maps fail without changing the current assignment. Office-level staff managers cannot change credentials or signatory ownership.
- **Own profile:** Staff edit their own first, middle, last, and suffix fields; credentials remain HR-managed.
- **Staff Home:** Greet with structured first name; use “Colleague” for unstructured legacy profiles. Never use the full name as the greeting fallback.
- **Result-sheet picker and rendering:** `{{full_name}}` remains the applicant's name. `{{full_name_and_credentials}}` means the institution's assigned Guidance Counselor; role-specific composites mean their corresponding assigned position. Credentials are optional. Unassigned, inactive, foreign, or unstructured assignees resolve empty. Signature components accept only designated signer-name/composite bindings and derive the printed role label from that binding.

## Legacy disposition and boundaries

Preserve the legacy personnel page shape, but replace the new-record single-name input with atomic fields. Do not split, reorder, or backfill stored free-text names. Keep applicant identity untouched. Legacy static signatory strings are not proof of ownership; require HR assignment and leave missing/inactive positions blank. No template is activated or historical result document rewritten by this story.

## Acceptance scenarios

1. HR creates `Ada Lee Santos Jr.` with optional `RGC`; `users.name` stores the composed name while credentials remain separate.
2. A legacy account edited without name-part changes keeps its original `users.name`; a partial first/last update is rejected.
3. Staff Home shows `Ada`, or `Colleague` for an unstructured legacy account.
4. HR assigns an active structured same-institution staff member to Guidance Counselor; the assignment and audit event commit atomically. A stale snapshot, inactive/foreign profile, unstructured profile, or office-level credential/assignment attempt is rejected.
5. `{{full_name}}` renders the applicant; `{{full_name_and_credentials}}` renders the assigned Guidance Counselor with optional credentials; unrelated or unassigned signature bindings do not mislabel a person.
