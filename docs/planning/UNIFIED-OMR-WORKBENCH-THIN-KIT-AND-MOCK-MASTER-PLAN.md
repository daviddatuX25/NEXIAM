# Unified Master Plan: Shared OMR Workbench, Thin Test Kit & Mock Pre-Workbench Adaptation

**Founder correction (2026-10-19):** Freeze the current production `Assessment/Omr/Capture.svelte` visual/interaction baseline and apply it to Mock. The owning OMR OpenSpec task10/design amendment supersede conflicting full-viewport/no-queue-rail and five-prop/no-snippet cutover requirements in Seam A/linked Domain1/Domain3 documents. Keep one shared acquisition module with existing real route authority callbacks and permitted domain intake/settings extensions. This correction does not change thin-Kit, scoring, source/provenance or qualification authority.

**Whole assisted-capture plan (2026-10-19):** Owning OMR design§11/tasks11 reconcile desktop-only scanner authority, camera-only phone with continuous desktop preview, printable4command cards, authorized next/redo, configurable countdown and truthful voice/visual status into one lifecycle. Founder selected default3seconds for explicit Manual/QR and fast Auto; settings remain secondary/uncluttered. Existing no-desktop-video recommendations are superseded. Plan awaits final implementation approval; pairing/UI declarations and task10 software proof do not close it.

**Date:** 2026-10-17  
**Status:** Reviewer-Verified Multi-Domain Specification (Ready for Implementation)  
**Owning OpenSpec Authorities:**
- `openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/` & `openspec/changes/omr-operational-scanner-completion/` (Domains 1 & 3)
- `openspec/changes/assessment-composition-and-session-independence/` (Domain 2)

---

## 1. Domain Specifications & Primary Sources

All four reviewer-authored specifications and primary-source research documents are persisted under `docs/planning/`:

| Document | Scope | Size |
| --- | --- | --- |
| [`DOMAIN1-OMR-WORKBENCH-SPECIFICATION.md`](DOMAIN1-OMR-WORKBENCH-SPECIFICATION.md) + [`DOMAIN1-DOMAIN3-CONTRACT-ADDENDUM.md`](DOMAIN1-DOMAIN3-CONTRACT-ADDENDUM.md) | **Domain 1 (Primary Shared OMR Workbench & Camera Engine):** Single-shell `OmrWorkbench`, `OmrCameraDeck` (`Manual \| Auto \| Batch [Auto-Steady vs Manual/QR]`), adjustable steady dwell (`150ms–800ms` + progress ring), 4-corner Crop Check, `Voice Cues`, `QR Trigger`, `CameraSource` seam (`Local` vs `Paired Phone Sensor`), `OmrRapidTriageGrid`, `OmrBatchQueueModal`, and `Capture.svelte` cutover. | 56 KB |
| [`DOMAIN2-THIN-KIT-AND-DOWNSTREAM-SPECIFICATION.md`](DOMAIN2-THIN-KIT-AND-DOWNSTREAM-SPECIFICATION.md) | **Domain 2 (Thin Test Kit, Material Status Cleanup & Downstream Domains):** Ready Answer Sheet predicate (`compiled \| active`), always-visible 3-card Test Kit UI, optional OMR attachment contract + forward PostgreSQL guard migrations (`150600`, `150610`, `020200`), `DiscardTestKitPreparation` (`state = 'discarded'`), `TK-ICAT-2026` 190-item pairing, Decision Support unit confirmation, and 6-construct crosswalk (`VERBAL`/`QUANT` $\leftrightarrow$ `PROFILE_VERBAL`/`PROFILE_QUANT`). | 27 KB |
| [`DOMAIN3-MOCK-PRE-WORKBENCH-SPECIFICATION.md`](DOMAIN3-MOCK-PRE-WORKBENCH-SPECIFICATION.md) + [`DOMAIN3-SHARED-INTERFACE-LOCK.md`](DOMAIN3-SHARED-INTERFACE-LOCK.md) + [`DOMAIN3-CAPTURE-IDENTITY-EVIDENCE.md`](DOMAIN3-CAPTURE-IDENTITY-EVIDENCE.md) + [`DOMAIN3-GUIDE-LIFECYCLE-LOCK.md`](DOMAIN3-GUIDE-LIFECYCLE-LOCK.md) | **Domain 3 (Test Kit OMR Mock Session Pre-Workbench & Shared Workbench Adaptation):** Kit-implied Mock Setup (`1 / 2 / 3` sheet instances + `Guided Mix / Perfect Set A / Blank Baseline` pattern), Stage-3-style zoomable Intentional Shading Guide, `diagnostic_purpose = 'mock_rehearsal'` launch without CLI `acceptance_plan` rows, server-owned `context.capture_target` progression, and 100% shared `<OmrWorkbench>` integration. | 53 KB |
| [`OMR-CAMERA-MODES-REMOTE-SENSOR-AND-TRIGGERS-RESEARCH.md`](OMR-CAMERA-MODES-REMOTE-SENSOR-AND-TRIGGERS-RESEARCH.md) | **Primary-Source Research:** Web APIs (`getUserMedia`, `BarcodeDetector`, `SpeechSynthesis`, `ScreenWakeLock`, SSE/polling pairing channel) and NEXIAM code citations. | 22 KB |

---

## 2. Locked Cross-Domain Seams

### Seam A — Shared `<OmrWorkbench>` External Interface (Domain 1 $\leftrightarrow$ Domain 3)
Both `Assessment/Omr/Capture.svelte` (Production) and `Setup/OmrTest.svelte` (Mock) mount `<OmrWorkbench>` with **zero caller-injected `captureContent` / `queueContent` / `selectionContent` snippets** and **zero outer `StaffLayout` double headers**:

```ts
type OmrWorkbenchExternalProps = {
    initialProjection: OmrWorkbenchProjection;
    adapter: OmrWorkbenchRouteAdapter; // Production vs Diagnostic transport adapter
    title?: string;
    onExit?: () => void;
    onOpenGuide?: () => Promise<void>; // Resolves when Shading Guide modal closes; pauses camera while open
};
```

### Seam B — Canonical Server Capture Target (`context.capture_target`)
To prevent `Page 1` of `Instance #2` from colliding with `Page 1` of `Instance #1` in the camera latch:
- Every projection exposes `context.capture_target = { instance_id, instance_no, sheet_id, page_no, page_count, target_revision }`.
- `OmrCameraDeck` snapshots `captureTargetKey = "${instance_id ?? sheet_id}:${page_no}:${target_revision}"` **before** encoding/uploading and requires both a new target revision **and** a physical sheet-swap reset (`captured_wait_for_swap` $\rightarrow$ sustained unlock or `NEXT_SET`) before re-arming in `Auto` or `Batch (Auto-Steady)`.
- Production groups sheet pages under one `client_capture_id`; Diagnostic/Mock generates a distinct per-page `client_capture_id` (retained across transport retries) and groups pages by `instance_id` (`case_id` in `test_kit_diagnostic_page_attempts`).

### Seam C — Thin Test Kit Optional OMR Attachment vs. Scoring Source Permission (Domain 2 $\leftrightarrow$ Domain 3)
- `Show.svelte` always renders all 3 component cards (`Test Setup`, `Answer Sheet`, `Question Booklet`).
- Attaching a Ready Answer Sheet (`status IN ('compiled', 'active')`) + Finalized Booklet Set A enables `map_applicable = true`, exposing the 190-item mapping (`KitCompositionEditor`) and `KitPairedPreview` and allowing Mock Rehearsal (`diagnostic_purpose = 'mock_rehearsal'`) without mutating or blocking foundational Manual/CSV scoring.

---

## 3. Master Dependency-Ordered Execution Graph

```mermaid
flowchart TD
    subgraph Wave1["Wave 1: Parallel Foundation (Domain 1 Core + Domain 2 Kit & Downstream)"]
        D1_0["D1.0–D1.1: Shared OmrWorkbench Shell & Adapter Seam"]
        D1_2["D1.2–D1.3: Manual Crop Check & Adjustable Auto Dwell (150–800ms)"]
        D1_4["D1.4–D1.5: Batch (Auto-Steady / Manual-QR), Triage Grid & Queue Modal"]
        D1_6["D1.6–D1.7: Voice Cues, QR Command Trigger & Paired Phone Sensor"]

        D2_1["D2.1–D2.3: Ready Sheet Predicate ('compiled'|'active') & DiscardTestKitPreparation"]
        D2_4["D2.4–D2.5: 3-Card Thin Kit UI, Optional OMR Map Contract & Forward PG Triggers"]
        D2_6["D2.6–D2.8: ResultSheetDataProvider Import Fix, Decision Support Units & 6-Construct Crosswalk"]
        D2_9["D2.9: Guarded Additive TK-ICAT-2026 190-Item Pairing Sync"]

        D1_0 --> D1_2 --> D1_4 --> D1_6
        D2_1 --> D2_4 --> D2_9
        D2_1 --> D2_6
    end

    subgraph Wave2["Wave 2: Mock Pre-Workbench & Full Cutover (Domain 3 + D1.8)"]
        D3_1["D3.1–D3.3: Mock Purpose ('mock_rehearsal'), Deterministic Pattern Manifest & Start Action"]
        D3_4["D3.4–D3.5: Pre-Workbench Setup UI + Read-Only Stage-3-Style Shading Guide Viewer"]
        D3_6["D3.6–D3.7: OmrTest.svelte & Capture.svelte Full Shared Workbench Cutover + E2E Proof"]

        D1_6 --> D3_6
        D2_4 --> D3_1 --> D3_4 --> D3_6
    end
```

### Immediate P1 Pre-Flight Fix Identified by `ReviewerDomain2TestKit`
- **`system/app/ResultSheet/Data/ResultSheetDataProvider.php:5`**: Restore `use App\Models\Admission\AdmissionAttempt;` (removed in an earlier uncommitted working-tree edit) so `forAttempt(AdmissionAttempt $attempt)` does not throw a `TypeError`.
