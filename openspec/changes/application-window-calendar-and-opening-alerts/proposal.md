## Why

Staff need a readable monthly view of the active application period and a safe way to extend its deadline. Visitors arriving while intake is closed need an optional email alert when applications actually become available, without creating an applicant account or implying a reserved place.

## What Changes

- Preserve `/setup/cycles` table/cards, separate Create/Edit pages, and Activate/Deactivate actions. Add a restrained monthly application-window calendar underneath, exact dates/status, and an explicit deadline-extension confirmation with +1, +3, +10, or custom positive calendar days.
- Add a dedicated scope-authorized, baseline-checked, idempotent extension Action; do not silently extend academic-year bounds, activate a cycle, or reopen a closed period.
- Add email-only opening-alert subscriptions to the unavailable `/apply` state and matching homepage CTA. Keep normal intake and privacy-consent submission intact; use the same effective-intake resolver for homepage, application, and alert eligibility.
- Add a small authorized subscriber count/list dialog near the calendar, not a new navigation module, applicant queue, bulk mailing tool, or CSV export.
- Extend the shared notification recipient/delivery/template lifecycle for verified anonymous subscriptions; reuse outbox and mail transport, not fabricated applicants or a second mailer. Detect immediate and scheduled availability with durable deduplication and send-time validity checks.
- Support editable email prefill on a returning browser and through a scoped opaque email-link handoff; no plaintext email in query strings and no authentication or application-consent bypass.
- Record the observed live `/apply` duplicate-key crash as an acceptance prerequisite, without authorizing unrelated catalog/data cleanup.

## Capabilities

### New Capabilities

- `application-window-calendar-and-extension`: Existing-page calendar projection and safe deadline extension with temporal, scope, concurrency and audit guarantees.
- `public-application-opening-alerts`: Closed-intake signup, ownership verification/unsubscribe, staff inspection, next-opening notification, safe prefill, and common-delivery integration.

### Modified Capabilities

None proposed as separate delta files. This prospective change owns the connected feature; existing `setup-foundation-lifecycle-authority`, `public-intake-window-consent-authority`, and `notification-policy-and-delivery-cohesion` remain upstream contracts. New requirements must explicitly preserve or narrowly amend their boundaries before implementation.

## Impact

Implementation remains exclusively in `system/`. Founder-authorized live rollout applied only the three feature migrations and two template families, enabled matching public app/queue plus an opening-alert-only scheduler, and preserved the concurrent matching asset publication. Granular feature commits and private developer fixtures are recorded in HANDOFF; no push, public demo seeding, account/grant reset or admission-date change occurred.

## Status and Approval Gate

Live and verified, 2026-10-23, under founder's explicit granular-commit/deployment request. Product policies remain mirrored-date preview, open-only quick extension, one next-opening alert and mailbox confirmation first. HANDOFF§6 records source commits, backups, exactly scoped schema/templates, current Registrar authorization, live desktop/mobile acceptance, SMTP authentication without test mail, final backend29/241 and frontend21/5files. Other agents' source/assets were retained. No full-suite, institutional certification or human-mail-receipt claim is made.
