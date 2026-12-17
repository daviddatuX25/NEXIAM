# Domain 3 guide lifecycle lock

Refines the `onOpenGuide` entry in domain3-shared-interface-lock.md: exact type is `onOpenGuide?: () => Promise<void>`, not a fire-and-forget callback.

The Promise resolves after actual modal dismissal, rejects if opening fails, and settles exactly once for close-button, Escape, backdrop or navigation. Route teardown settles/cancels any outstanding guide request. Workbench pauses camera and remote intake BEFORE invoking/awaiting this callback; after settlement it reloads/revalidates the capture target and source lock, then follows the existing physical-page-swap/rearm gate. Its disposed/generation guard prevents camera resurrection after teardown.

The route owns the read-only guide dialog; the shared module owns capture lifecycle. No DOM-query guessing of open dialogs, secondary header, arbitrary capture snippet, or additional page-owned camera-control interface.

Acceptance: while guide is open, auto/manual/remote capture cannot submit; Escape/backdrop/button close restore focus and permit only normally rearmed fresh-target capture; opening failure does not leave capture permanently paused; navigation/unmount while open cannot restart camera, leak pending Promise, or submit a late photograph.
