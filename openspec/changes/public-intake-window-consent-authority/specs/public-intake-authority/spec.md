## ADDED Requirements

### Requirement: Public intake discovery MUST use the current institution and effective period

The public apply page MUST resolve an active academic cycle belonging to the current institution whose inclusive cycle dates contain today and an associated published application window whose inclusive timestamps contain the current instant. It MUST present the existing applicant form with those IDs and current full-text policy only when an eligible intake exists; otherwise it MUST present an empty/non-submittable state. It MUST NOT select a synthetic cycle code merely because it exists.

#### Scenario: Effective published intake
- **WHEN** an active current-institution cycle is in date, has a published window covering the current instant, and its institution has an eligible designated published privacy policy revision
- **THEN** the public form presents that cycle and window for submission with the exact immutable published policy snapshot and its ID, revision identity and digest

#### Scenario: No effective intake
- **WHEN** the only published window is closed, future or expired, no active in-date current-institution cycle exists, or no eligible designated published privacy policy revision exists
- **THEN** the public page has no submittable window and does not display a ready form for that period

### Requirement: The ordinary intake Action MUST enforce final eligibility atomically

`SubmitAdmissionAttempt` MUST re-read and lock the persisted current institution, cycle and window inside the write transaction. Before any identity, attempt, access-challenge or audit write, it MUST reject a cycle belonging to another institution, an inactive/out-of-date cycle, a window belonging to another cycle, or a window that is not published and currently effective. These checks MUST apply equally to human and direct trusted callers without ambient HTTP authorization. The boundary is public rather than a staff GF-21 grant.

#### Scenario: Stale posted window
- **WHEN** a form's previously published window becomes closed or expires before submission
- **THEN** the Action rejects the attempt and produces no identity, attempt, audit or access challenge

#### Scenario: Foreign or inactive cycle/window
- **WHEN** a caller submits a cycle from another institution, an inactive cycle or a window from another cycle
- **THEN** the Action rejects the attempt even if the caller bypasses the HTTP FormRequest

#### Scenario: Valid submission
- **WHEN** the current cycle and window are eligible and the applicant accepts the current viewed policy
- **THEN** the Action records a pending cycle/window-scoped admission attempt, audit and one-time access challenge atomically, retaining duplicate identity protection

### Requirement: New consent MUST bind to the exact immutable published PublicPolicy revision

The public apply form MUST use the same-institution general `kind=privacy`, `is_designated_intake=true`, `status=published` PublicPolicy whose non-null `published_revision_id` resolves to an immutable `PublicPolicyRevision` for that policy, institution, and published state. It MUST render that revision's title and full content and submit its policy ID, revision-row ID, and SHA-256 digest of title + NUL + content. The Action MUST lock and recheck the current designated policy and pointed revision inside the final transaction before any canonical write. It MUST reject absent, foreign, program-attached, wrong-kind, unpublished, withdrawn, non-designated, stale policy/revision/digest or missing active published policy. New attempts retain `public_policy_id` and an immutable receipt in `payload`, while `privacy_policy_id` remains null; this change MUST NOT numerically remap/backfill historical rows or infer missing historical revision evidence from the current policy pointer. `PrivacyPolicy` is not a fallback for new consent. The required terms checkbox and full-text dialog MUST remain.

#### Scenario: Draft changes while a published consent revision remains current
- **WHEN** a policy editor saves a draft after publication but before publishing a successor revision
- **THEN** the public form and new submission continue to bind to the existing immutable `published_revision_id` and its exact text/digest

#### Scenario: Successor publication invalidates an old form
- **WHEN** a successor is published after the applicant loaded the form, including when the replacement has identical text but a different revision identity
- **THEN** the Action rejects the old revision identity before creating an identity, attempt, challenge, audit event, or notification

#### Scenario: No eligible designated published policy
- **WHEN** the current institution has no designated, general, published privacy PublicPolicy with a valid same-policy published revision
- **THEN** `/apply` is empty/non-submittable even if a legacy PrivacyPolicy is active

#### Scenario: Legacy consent provenance remains unchanged
- **WHEN** historical attempts retain only `privacy_policy_id`, or have a `public_policy_id` without a recorded receipt revision
- **THEN** migration and detail projection preserve the legacy FK and show the recorded source only; the unknown revision remains unknown and is never replaced by the current public pointer

#### Scenario: New PublicPolicy consent is stored distinctly
- **WHEN** an applicant accepts the exact current designated published revision
- **THEN** the new attempt stores `public_policy_id`, leaves `privacy_policy_id` null, and retains `source`, `policy_id`, `revision_id`, revision number and digest in its payload receipt
### Requirement: The developer demo MUST support the actual public intake path

A fresh synthetic Compose seed for the active 2026 cycle MUST leave a currently effective published intake window and active privacy policy; all direct Action seed helpers MUST supply explicit matching consent snapshots. The handoff MUST record seed/reset commands, a working public route and the fixture date boundary.

#### Scenario: Seeded demo submission
- **WHEN** a fresh 2026 seed is applied during that cycle and a visitor opens `/apply`
- **THEN** the real public form can be completed and submitted into a pending attempt without bypassing the eligibility or consent checks

### Requirement: Existing PublicPolicy workspace MUST own intake privacy designation

The existing Communications/PublicPolicy workspace MUST expose document kind `policy|privacy` on Create and unpublished Edit; omitted kind on non-UI ordinary create defaults to the existing `policy` kind. New UI MUST submit the selected kind explicitly. Kind MAY change only before the first publication or any admission reference; thereafter it is immutable and a new policy is required. New revisions record kind; older `public_policy_revisions.kind` values remain null/unknown and MUST NOT be backfilled from root metadata.

Intake designation is a separate `DesignateIntakePublicPolicy` POST, not a Save/Publish field or revision value. It MAY select only an already-published same-institution general privacy policy whose pointed revision is a valid `kind=privacy` published snapshot. The action MUST use existing `PublicPolicySourceAuthorizer` and `communications.policies.publish`, create the existing bound command receipt/audit, and compare both the selected target's `expected_revision` and nullable `expected_intake_policy_id`. It MUST NOT change policy text, kind, revision number, or published pointer. Selection replacement atomically clears only the previous same-institution designation flag and sets the new selection; content and prior attempt receipts remain intact. An institution mutex and ascending same-institution policy row locks serialize replacement, while an additive partial unique index enforces at most one designation. Multiple existing flags MUST fail migration visibly, not be silently reconciled.

Withdrawing the currently designated policy MUST retain its selection flag/identity and public revision history; new intake closes because the selected policy is not published. It MUST NOT automatically choose another policy or fall back to `PrivacyPolicy`. Retire the legacy `/setup/privacy` writer; preserve `privacy_policies`, old attempt foreign keys and history without ID mapping or backfill. No new role/grant or central approval is introduced.

#### Scenario: Draft kind changes before first publication only
- **GIVEN** an authorized publisher editing a policy that has never been published or referenced
- **WHEN** they change its kind and save
- **THEN** the new draft revision records the kind while public content and intake selection remain unchanged
- **AND** changing kind after publication or admission reference returns a field error without a new revision/receipt/audit

#### Scenario: Historical privacy snapshot requires an explicit evidence revision
- **GIVEN** a published root is already kind `privacy` but its published revision kind is unknown
- **WHEN** an authorized publisher explicitly publishes a new privacy-kind revision, even with unchanged text
- **THEN** the new immutable snapshot records privacy and advances the published pointer while any current selection identity remains unchanged
- **AND** intake stays unavailable until this action; the UI explains that no fake text edit is required and no automatic republish occurs
- **AND** prior consent receipts and historical NULL revision kinds remain unchanged

#### Scenario: Published policy kind cannot be relabeled
- **GIVEN** a published root is kind `policy`
- **WHEN** an actor attempts to change it to `privacy`
- **THEN** the save fails without content, receipt or audit mutation and requires a new privacy policy

#### Scenario: Explicit designation follows publication
- **GIVEN** a same-institution general privacy policy with a valid published privacy revision
- **WHEN** an authorized publisher uses `Use for applicant intake` with the current `expected_intake_policy_id`
- **THEN** a separate receipt/audit records the new selection without changing the policy's published pointer or revision

#### Scenario: Competing selection uses expected-current fencing
- **WHEN** two designation requests target different policies with the same stale `expected_intake_policy_id`
- **THEN** the institution lock serializes them; at most one commits and the stale request creates no designation, receipt or audit side effect
- **AND** replaying the prior successful request after a later switch/withdrawal returns its receipt without reselecting the old policy

#### Scenario: Withdrawal retains selection but closes intake
- **WHEN** the current designated privacy policy is withdrawn
- **THEN** its selection identity remains recorded, `/apply` and `/policies/privacy` are unavailable, and no alternate or legacy policy is selected

#### Scenario: Ineligible target is denied
- **WHEN** a publisher designates a draft, withdrawn, foreign, program-attached, non-privacy, or invalid-pointer policy
- **THEN** the command returns a field error and leaves all policy content, current selection and receipts unchanged
