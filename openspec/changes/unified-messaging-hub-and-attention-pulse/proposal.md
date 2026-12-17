## Why

Messaging exists across independently authorized domains, but office inquiry access remains coupled to a demo-actor registry and messaging attention is not represented by one coherent live-update and badge contract. These seams make the Messages entry inconsistent, can hide legitimate capability-authorized office access, and encourage duplicate polling or notification logic. This change unifies presentation and attention without merging domain records or replacing GF-21 authorization.

## What Changes

- Replace runtime authorization dependence on `ApplicantOfficeInquiryDemoActor` with fresh GF-21 capability decisions for applicants and staff, retaining the environment guard for local/testing behavior where explicitly required, practice-fixture restrictions, institution/office/cycle scope and opaque denial.
- Provide one two-pane Messages experience at `/staff/inquiries` and `/applicant/admission-support`, preserving existing case-thread and office-inquiry stores, domain APIs, authorization, cursor/snapshot protocols, history and group isolation.
- Add a modular `NavigationBadgeProjector` and `MessagingBadgeProvider` that return deterministic revisioned badge state and bounded, independently scoped unread counts across `case_threads`, `program_support`, and `offices`; exclude self-sent messages and avoid exposing unauthorized group metadata.
- Add reusable `<NavBadge />` (`count` and `dot`) presentation to both authenticated layouts and Messages group tabs.
- Establish one `realtimePulse` lifecycle for notifications and messaging: coalesced lazy Inertia partial reloads of `notifications` and `navigation_badges`, visibility/online-aware 30-second polling, and focus/online reconciliation.
- Make notification projection revisioned, keep shared controller props lazy to avoid irrelevant read/audit work, and define an after-commit `UserAttentionUpdated` broadcast seam on `private-user.{userId}` with REST polling as the fallback.

## Capabilities

### New Capabilities

- `unified-messaging-hub`: Unified two-pane Messages presentation with isolated domain data, capability-scoped office inquiries, modular navigation badges and live attention reconciliation.

### Modified Capabilities

- None in the current canonical `openspec/specs/` tree. Existing case-messaging and office-inquiry change contracts remain the domain behavior authorities; this change specifies their unified presentation and shared attention integration without rewriting their underlying domain protocols.

## Impact

Implementation targets `system/` only: capability grants and `ApplicantOfficeInquiryAccess`; message and notification projections; navigation builders and Inertia shared props; the real-time pulse and reusable badge component; authenticated layouts and group tabs; focused tests and demo fixtures. No dependency addition, cross-domain inbox table, merged cursor, replacement authorization engine, or new message recipient model is authorized. Existing office/case protocols and privacy boundaries remain intact. Execution must coordinate with owners of shared routes, layouts, messaging, notification, and capability files before changing them; this proposal is implementation authority only after required ownership handoffs are recorded.