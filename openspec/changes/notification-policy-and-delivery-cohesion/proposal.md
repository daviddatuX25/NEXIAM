## Why

The parked `notifications-delivery-outbox` design established delivery plumbing, but target behavior remains incomplete: the applicant recipient path excludes identities before first login, the inbox conflates channel deliveries, and delivery/read/surfaced timestamps are not distinct. Notification policy is also hard-coded rather than owned by the workflow that generates it. NEXIAM needs one reliable delivery core with policy controls co-located in Admissions, Exam Operations, and Release—not a global policy editor or shared cross-domain grant. A tab-free office-scoped operations hub may centralize navigation and scoped activity without centralizing policy or authority.

## What Changes

- Reconcile approved domain policy ownership with a tab-free, office-scoped `/setup/notifications` operations hub and domain desks; the hub is read-only for policy and each card/query remains independently gated by existing capabilities and resource scope.
- Define one logical operational row per immutable committed event occurrence (source event ID/version, subject type/ID, genuine source revision), with recipient/channel attempts as children; provide safe migration for historical rows without provable source identity.
- Specify paged delivery inspection and redacted recipient/audit detail, truthful user-facing status and health, and source-lifecycle revalidation for reminders and restricted/recalled results.
- Specify only selected-delivery terminal retry with idempotency, reason, preserved attempts/content, unknown-provider-outcome evidence review or explicit duplicate-risk acknowledgement; no retry-all path.
- Play a short synthetic cue when the shared bell receives newly unread in-app delivery IDs; use the existing opt-in Interface Sounds setting, deduplicate polling updates, and do not add a toast or delivery channel.

## Capabilities

### New Capabilities
- `notifications`: Durable recipient-scoped inbox, delivery lifecycle, contextual policy ownership, supported event matrix/channel behavior, and office-scoped delivery inspection with reasoned recovery contracts. Inspection/retry authority remains constrained by existing GF-21 capabilities and explicit unresolved gates; this capability name does not itself authorize access.

### Modified Capabilities
- None.

## Scope Boundaries

- Keep the supported delivery channels at `in_app` and `mail`; SMS/provider selection requires separate institutional approval and provider/consent evidence.
- Do not add personal channel preferences, a general broadcast console, or an AI notification tool. A newly unread in-app arrival cue is approved as presentation-only behavior and uses the existing Interface Sounds preference; the new-item toast remains out of scope.
- Do not route persistent break-glass, offline, degraded, or reconciliation conditions through the notification inbox; preserve their state-driven banner/operational surfaces.
- Do not let optional policy overrides suppress a communication required by an approved domain contract. Where mandatory status, recipient, or channel is not settled by existing authority, record the decision gate and do not invent it.
- Do not invent an operations/retry capability grant. Current GF-04/GF-21 catalog does not define the `OperationsFailureQuery` authority or cross-domain retry scope; keep those API paths fail-closed pending explicit catalog decision.
