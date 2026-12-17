This file tracks the shared-player change only. The [site-wide implementation checklist](SITEWIDE-IMPLEMENTATION-CHECKLIST.md) tracks family sequencing, page-owner approval, and per-surface acceptance. The [audit register](SITEWIDE-AUDIT-REGISTER.md) is the evidence source.

## 1. Contract and prototype review

- [x] 1.1 Confirm optional compact page label and replace internal phase badges in both modes; no manual label fallback derived from document-title suffixes.
- [x] 1.2 Confirm reminder scope and actual replay descriptor on Exam Schedule and a reviewed staff surface; document missing, ambiguous, and collapsed-menu paths before coding.

## 2. Shared-player implementation after approval

- [x] 2.1 Reuse the existing resolved guide and trigger registration. Keep page identity, safe placement, avatar, typewriter, centered Read mode and progress intact.
- [x] 2.2 Render one static reminder for the first eligible opening. Record seen only after presentation. Keep the current opening stable and cover storage, guest, actor/workspace, and menu relocation cases.
## 3. Applicant page fixes (XW-01, XW-07; excludes Exam Schedule)

- [x] 3.1 Bind Applicant/Login’s existing question glyph to its deferred `resolvePageGuide` definition. Keep auth/QR-scan autoplay blockers and stable page identity. Verify keyboard activation, focus/credential preservation, no submit, and no autoplay.
- [x] 3.2 Remove the QR modal’s competing shared-player trigger and instance. Preserve static dialog help and provide a clear full-page guide link. Keep the full-page QR replay functional and text-only; never target QR payload or access key. Add regressions for protected modal behavior and safe full-page guide metadata.
- [x] 3.3 Verify affected frontend tests, compiled guest and applicant QR pages at desktop and compact widths, and strict OpenSpec validation. No deployment. See [candidate browser evidence](../../../system/docs/xiam-show-me-sitewide-register.md#4-observed-browser-evidence-and-remaining-gaps).

## 4. Verification and handoff

- [x] 4.1 Run focused frontend tests for scope, blocked and subsequent openings, progress equivalence, replay and accessible labels; run strict OpenSpec validation (`68` Vitest files / `598` tests passed; `openspec validate xiam-walkthrough-quiet-chrome --strict` valid).
- [x] 4.2 Verify compiled desktop and compact-phone surfaces for both modes and real manual replay, with measurements and synthetic data (`156/156` matrix nav runs clean + `122/122` Deep v4 Chromium checks passed against build `0dc8c6c39fffb0c2f6601e59e56e6be34bf6ff73e72a178f32d875bb5308cd00`).
- [x] 4.3 Return evidence and remaining gaps to the integration lead (`system/docs/xiam-show-me-sitewide-register.md`, `system/docs/xiam-show-me-completion-handoff.md`). Production release and per-family target approvals require separate authorization.
