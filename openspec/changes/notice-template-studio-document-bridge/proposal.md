# Proposal: Friendly Message Composition and Separate Notice Documents

## Why

The founder rejected the implemented combined email/document studio after real use. HANDOFF§16 records a blank one-page PDF marked Checked with UI Publish enabled, backwards PDF-source selection, invisible authoring images, raw Word/XML review burden and repeated cross-output checks. Passing earlier tests/builds did not establish a usable staff workflow.

The founder now approves a direct, friendly message composer separate from the familiar document/report studio, with actual PDF preview and the existing thumbnail service for document affordances. Reuse useful document tools, not a paper canvas for email.

## What Changes

 - Preserve all18 canonical mappings: Admissions5, Examination7, Results6; classify them from actual producer/channel contracts as7 configured builtins,8 email-capable/no-PDF families, and3 email-capable/PDF-eligible families.
 - Keep direct list-to-message entry and confirmed Option A. The existing composer presents four freely revisitable sections—Audience & Subject, Message Content, Action, Document & Publish—beside the live Email/Portal preview on desktop; mobile at390px uses the same sections inside Write/Preview switching. Server owns audience, trigger and channels; section changes are presentation state only.
 - Expose one Check preview action with independent Email, Portal and applicable attachment-binding digests/receipts plus a monotonically advancing interaction epoch that rejects older completions. Eligible-family explicit `none` is a current binding proof, not a PDF check; no-PDF and builtin families have no attachment gate.
 - Reuse the notice-owned `PhysicalDocument` host and standard `ResultSheetStudio` for eligible Word/designer documents. Return the exact ready immutable-version receipt to the composer; candidate browsing is pending/local, `Attach this version` explicitly changes the guarded message draft, and `Keep current attachment` restores its previous exact pin. A genuinely new message defaults to no PDF; reopening an existing explicit pin preserves it; no automatic latest/adoption/publication.
 - Keep `notice-content-3` email blueprint schema `notice-email-1` unchanged and propose explicit action-aware renderer pin `notice-message-email-2` across preview, verified-staff test mail, frozen delivery HTML/plaintext and receipts. The implementation reviewer must validate the new renderer identity and its persistence/digest/freeze/dispatch contract before code; historical `notice-email-1` output remains unchanged.
 - New optional action has an explicit enabled/disabled toggle and bounded editable label; its destination is derived only from the server-owned canonical family mapping, with no route invention where a mapping is absent. Unsupported historical rich content, action or channel-specific title retains its original safe content/history and blocks silent conversion; no flattening, merge, strip-tags fallback, blank replacement or fabricated copy.
 - Keep conflict/unknown outcomes guarded through native Back/Forward and explicit reconciliation. Message and document discard are separate. Review & publish opens an accessible confirmation only after applicable current proofs and sends no publish request until explicit `Publish message`; any intervening change invalidates that confirmation.
 - Reuse existing print formats, capabilities/scopes, independent `Gm`/`Gd`, blank-output gates and canonical released-result scorecard authority. Report/result generation and recovery, routes/grants, activation/source lifecycle, provider/cycle/office filters and CSV/Word behavior remain separately owned; no report permission grants notice content/source/PNG/PDF access.
 - Preserve immutable `notice-delivery-3` snapshots, recipient/policy/dedupe/validity authority and postcommit-only rendering/assets/provider work. Historical schemas, renderer branches/bytes, source/history and frozen delivery behavior remain unchanged.
 - No new UI prototype or founder-QA milestone is introduced. This proposal records planned contracts only; source implementation remains unchecked/not proven here and acceptance evidence remains in the active tasks/HANDOFF.

## Capabilities

### New Capabilities

These existing delta names remain the owning planning package; no competing spec or new capability file is created:

- `notice-template-studio`: compact classified family workspaces, friendly direct message composer, independent familiar document studio, actual PDF/thumbnail affordances and accessible recoverable states.
- `notice-document-authoring`: independent guarded message/document drafts and immutable versions, explicit attachment selection, bounded rich content/images and safe Word-only document sources, output-specific current checks and historical preservation.
- `notice-document-delivery`: per-recipient frozen message/document version pins, existing builtin configuration, canonical result authority and channel-isolated postcommit rendering/recovery with historical compatibility.

### Modified Capabilities

No unrelated main-spec capability, channel policy, role grants, scoring/release rules or report-template lifecycle is broadened. Reusing report tools does not mean attaching a mutable report-template row or borrowing its permissions/activate/delete semantics.

## Impact

Future code remains in `system/`, under Compose runtime. Reuse existing email schema/renderer, private asset/receipt/scope infrastructure and physical studio/compiler/thumbnail implementation. New notice-bound document persistence and projections are separate from source-asset `CommunicationTemplateDocument` and mutable `ReportTemplate` CRUD. Detailed model, routing, source/cache identity, migrations, use cases, ASCII and gates are in `design.md` and tasks§11.

## Scope and Evidence Boundary

**Approved plan; source implementation remains unchecked/not proven in this assignment.** This direction supersedes tasks10's rejected same-editor-for-email, combined mutable draft/whole-fingerprint preview and default Word-to-email mandates. HANDOFF§§10–16 preserve earlier evidence and the usability rejection. Current tasks/HANDOFF are the evidence authority for implementation status; this artifact change does not certify blank-source checks, the new composer/document lifecycles, delivery cutover, or acceptance. Issue#12 stays open. No live occurrence was published or sent for this task.

Non-goals: a new generic document framework, arbitrary email HTML/scripts/remote assets, new dependencies/providers, named alternative notice templates, delete/deactivate/channel controls, authoring scores in email, automatic latest-document adoption, full-suite/universal-client certification, or disturbing other agents' work.
