# Quiet Xiam walkthrough chrome and teach replay once

**Status: in progress.** User instruction in the current conversation explicitly authorizes implementing the sitewide Xiam walkthrough rollout under this change. No deployment, asset publication, live data changes, or authentication bypass is authorized. It follows the shared Show Me pilot at `91bbe366bf` (audit baseline `825e0862545fe9547bfbffed90713ecece9f1051`).

## Why

The shared panel repeats the assistant name, browser/document title, internal phase and step heading. On phone widths this consumes the space needed by the explanation and spotlight. Closing a guide also leaves users guessing how to reopen it, especially when the launcher moves into a responsive menu.

## What changes

- Make the step heading primary. Use an optional short, authored page label rather than a browser title, and remove internal phase labels from visible chrome. Keep the accessible guide name.
- On the first eligible shared walkthrough opening, display one static reminder naming the actual replay control and where the user will find it. Omit it when that control cannot be determined or reached. Remember presentation separately from tour progress.
- Reuse the shared Show Me/Read player. Preserve existing centered Read layout, Xiam avatar and emotions, typewriter and reveal behavior, reduced motion, navigation, spotlight safety, and existing automatic preference.
- Extend the shared player to the audited sitewide role/capability surfaces in owner-reviewed batches. Verify each surface independently; use a spotlight only for a safe, visible target, and retain text-only or embedded help where no safe target exists.

## Capabilities

### New capabilities

- `xiam-walkthrough-quiet-chrome`: Compact shared guide presentation and discoverable replay.

## Non-goals

No new general walkthrough engine, mascot redesign, cross-device reminder sync, audio changes, global help launcher, product permissions, assistant chat changes, or unreviewed bulk target enablement. No per-page Show Me preference. Applicant Exam Schedule remains unchanged and owner-deferred. Voice/Tagalog remains separately approved; no production deployment.
