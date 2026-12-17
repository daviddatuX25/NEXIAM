# Priority-role walkthrough storyboard and clip boundaries

## Scope and authority

**Requested 2026-10-19:** derive click-level walkthrough instructions and reusable editing clips from the [coordinated flow catalogue](COORDINATED-USE-CASE-FLOWS.md) and [source-led reconciliation](USE-CASE-DOCUMENTATION-RECONCILIATION.md). Four priority perspective edits: **Guidance/Test Administrator**, **Registrar Admin**, **Applicant**, **Dean**. Later: Admin Lead, Program Head and other scoped staff.

The original request authorized storyboard/document authoring only. Later requests authorized the shared editor package and actual recordings in verified isolated synthetic runtimes, including new cases submitted through ordinary UI. They do not authorize shared/public writes, resets/reseeding, grants, app/config changes, fabricated physical/source evidence or fake success. `action-core-authority-realignment` owns this capture/documentation inventory; domain OpenSpecs retain behavior authority.

The desired outcome is reusable clips for (a) one chronological cross-role walkthrough and (b) four role-specific walkthroughs. A role edit can explain its waits/handoffs but cannot imply that the role performed another actor's work. Test Administrator and Guidance Counselor are separate capability chapters, even when legitimately performed by the same staff member. Dean and Program Head are not interchangeable principals.

| Priority perspective | Primary chapter | What the edit follows |
|---|---|---|
| 1. Guidance / Test Administrator | [Guidance clips](#6-guidance--test-administrator-perspective) | Exam logistics/conduct/scoring, then results/Release Day/advising; two capability chapters |
| 2. Registrar Admin | [Registrar clips](#7-registrar-admin-perspective) | Same submitted case, separate acceptance/verification, then late-stage clearance qualification |
| 3. Applicant | [Applicant clips](#8-applicant-perspective) | Own application, appointments/status, results, explicit choice and confirmed endpoint |
| 4. Dean | [Dean clips](#9-dean-perspective) | Explicit program oversight; separate actual referral/review/conversations, not mandatory ordinary approval |

There are 68 source-led clip cards below, including alternatives, private setup boundaries and held endings—not 68 required steps or release-ready assets. [Chronological assembly](#10-chronological-master-and-role-edit-assembly) determines their interleaving. The [editor handoff](VIDEO-EDITOR-HANDOFF.md), [shared scene/cue manifest](VIDEO-CLIP-MANIFEST.csv) and JSON node attachments support both editors; actual capture observations remain separate.

## 1. Two coordinated story cases, not a forced Dean approval

- **N — straight-through admission:** public application → Registrar acceptance → exam scheduling/conduct → authorized scoring/finalization → result preparation/actual print → Release Day/advising approved → current result copy and program acknowledgement → Registrar confirmed clearance. Dean views scoped program information and eventual Ready-for-enrollment lists where authorized; no Dean endorsement/referral is invented for N.
- **R — targeted academic-review variation:** a separately identified case actually satisfies current released-result, referral, relationship and program-scope prerequisites. Guidance refers; the owning Dean reviews permitted evidence and uses separate staff/applicant conversation audiences as authorized; an explicit review outcome returns work to the proper owner. Reading or messaging does not resolve the case. Do not splice R into N as if it were one unbroken applicant journey.

Use protected capture-run metadata to correlate exact institution/cycle/actor/attempt/session/assignment/Kit/result-document/decision/selection/referral/thread IDs. On-screen chapter captions may use the nonsensitive aliases N and R. No credentials, MFA enrollment material, raw answer keys, private counseling notes or real applicant identifiers belong in publishable assets.

## 2. What constitutes one clip

**One clip = one understandable task ending at one visible, committed state.** Navigation, selecting the target and its confirmation dialog stay with the action when needed to explain it. Split a long activity at an actual saved boundary, not halfway through an unsaved form. Never cut from a submission click to an unrelated successful record.

| Field | Required value |
|---|---|
| Clip ID | Stable role-prefixed ID: `GC-*`, `RA-*`, `AP-*`, `DE-*`; variants use a separately identified case/take, not silent replacement |
| Goal and actor | User-visible task; actual principal/capability, not merely a caption naming a role |
| Story and starting state | N or R; exact target and required current checkpoint; no inferred readiness from an old screenshot |
| Start frame | Stable role/page context with target already identifiable, or the navigation step when it is part of the lesson |
| Instructions | Numbered page/menu/field/button/modal steps backed by source; conditional controls identified explicitly |
| Stop frame | Real persisted result visible, pending/error state retained if that is the actual outcome |
| Handoff | Next actor and fact they must observe; exact IDs in protected run ledger |
| Source and qualification | UI file/component/route pointer; `SOURCE` versus later `REHEARSED` and `RECORDED`; blockers remain explicit |
| Editing boundary | Suggested clean opening/closing handles, any deliberately omitted private/physical interval, and successor clip |

**Qualification legend:** `SOURCE` means the control/condition was found in UI source; `CONDITIONAL` means it appears only for the stated capability/state; `HOLD` means a prerequisite, conflict or contract prevents a proper success claim. Actual synthetic task takes now exist; per-take metadata/capture-index records what was observed. Neither a written card nor a recorded software task proves a full case, institutional acceptance or release approval.

If the actual page label, enabled state or postcondition differs, stop and update the storyboard from evidence. Do not invent a substitute button, navigate by an obsolete route, use hidden endpoints, grant extra capabilities, update status directly, or skip a failed handoff just to finish a role's edit.

### Editorial defaults — recommendations, not observed recording capabilities

1. Keep about **2 seconds before the first deliberate action and 3 seconds after the visible finish** for trimming; start the closing handle only once the real UI has settled. Do not substitute a timed delay for a readiness check.
2. **Updated capture framing:** Applicant uses mobile portrait **390×844 CSS pixels**; staff use desktop **1920×1080**. Preserve aspect ratio. A chronological master may place mobile footage in a clearly identified phone composition on its landscape canvas; never stretch or silently crop required controls. Use deliberate smooth scroll and a visible instructional pointer/tap highlight. Native frame cadence and actual output dimensions must be inspected; do not assume 30/60fps or OS cursor capture.
3. Keep the cursor, meaningful selected target and clicked confirmation visible. Any zoom, click highlight, actor caption, waiting-time compression or narration is an editing derivative, not an application modification or runtime performance measurement.
4. End on the updated list/detail/receipt state, not just a toast. Retain errors and pending jobs in raw evidence. A failed attempt is not made successful by omitting its final frames.
5. Never film password/key entry, MFA QR/recovery material or reusable QR/voucher secrets for a public edit. Begin already authenticated unless access itself is the subject; use private setup footage only with separate handling. Blurring a final MP4 does not sanitize raw recordings or traces.
6. Separate screen evidence from real-world work. Physical exam taking, review of supplied documents, actual printing and an actual F2F conversation are not proved by screen clicks. A chapter/time card may bridge their real completion; a receipt must only attest to what actually happened.
7. Use one committed take for each domain mutation. Do not repeat Accept, Publish, Finalize, Advise or Confirm Clearance merely to improve cursor movement. Retakes require an explicitly approved independent starting case/state or a read-only explanation; never reset the shared application.

### Asset identity and edit log

Suggested source asset stem: `RUN__CASE__ROLE__CLIP__TAKE__VIEWPORT`. Record the true source extension/codec; `.mp4` is an optional editing derivative, not an assumption about native capture. Keep a protected edit log with start/end checkpoint and exact target IDs, actor, observed outcome, source version, privacy review and any cuts. A source file is not generated by this document.

Publishable outputs later: one chronological N master; separate Guidance, Registrar, Applicant and Dean perspective edits; a separately captioned R academic-review variation. Shared source clips may appear in several edits without replaying their domain actions.

## 3. Cross-role coordination rules

Use separate authenticated browser contexts, not tabs sharing one cookie/session. A single coordinator advances N through the actual handoff checkpoints. Keep domain-writing actions serialized for the same case; next actor opens the actual produced record before continuing. Queue/worker completion is an independent participant, not a role's implicit click.

The spine's checkpoints remain H1 submitted, H2 accepted, H3 published exam logistics, H4 conduct reconciled, H5 exact-use results finalized, H6 current F2F print readiness, H7 latest approved advising, H8 current portal PDF available, H9 explicit program acknowledgement and H10 current clearance confirmation. They are separate facts, not one editable status. Source/spec conflicts documented in the reconciliation can block later qualification even when the storyboard has source-confirmed buttons.

Current publication is logistics-only; no Kit/material snapshot is a universal prerequisite to publish. Exact Kit/Setup binding happens at actual assessment use. Ordinary appointment switching is draft-only; monitoring accommodation is a different operation. Dean access is exact-program and released-result gated; no quota write or broad private counseling access is implied. Confirmation is the final normal NEXIAM action, not enrollment-sheet issue or external college enrollment.

## 4. Later perspectives and what they add

| Perspective | Later walkthrough scope | Reuse versus new evidence |
|---|---|---|
| Admin Lead | Institution/cycle/policy readiness, scoped personnel/setup delegation, AI governance and audit readers | Reuse approved context/introduction shots; new configuration changes require their own real prerequisites and cannot be used to bypass N/R authority |
| Program Head | Own-program dashboard, targeted review, permitted discussion/applicant audience and Ready-for-enrollment views | Reuse the conceptual handoff, not the Dean's authenticated footage or multi-program selection as if it were PH behavior |
| Assigned Proctor | Exact-session duty, actual-window attendance, QR/mismatch/correction and authorized timing controls | Separate duty-only principal; do not reuse TA accommodation authority |
| Guidance/Registrar Clerk or Support | The actual delegated daily tasks visible to that account | Do not present counselor/scoring/clearance/HR powers absent from that principal |
| HR/Staffing | Legitimate personnel creation/activation, voucher purpose and factor-unenrolled setup policy | Sensitive account setup/credentials need separate private capture or masked instructional composition |

More roles do not require duplicating every full pipeline. Each later edit explains its actual permissions, task and handoff; the master remains tied to the same proven case lineage.

## 5. Planned capture method — answering how the clips will be made

**Stack in use:** existing Playwright automation/native video for source footage and local FFmpeg for exports/assembly. Actual isolated task takes and technical pilots are linked in the [editor handoff](VIDEO-EDITOR-HANDOFF.md). `playwright-recast` remains optional research: not installed, no adapter/render qualified. No application recorder, dependency or behavior change was made.

1. Rehearse each source-grounded clip in an explicitly approved isolated Compose environment with the actual authorized principal, current UI and known case state. Promote a clip from SOURCE to REHEARSED only after its actual finish and next-role handoff are observed.
2. A later runner follows the numbered UI actions, not direct SQL, hidden endpoints or test-only status setters. It waits for actual page/request/record readiness and stops on wrong target, missing authority, disabled control, stale state or failed postcondition.
3. Keep separate authenticated contexts for the four principals, plus the anonymous intake phase. **Use a fresh recorded page per saved-task clip where the flow supports it**, within that actor's legitimate session; close the page at its finish and await native video saving. Unsaved form/dialog work remains within one page/clip. Native video is page/context-bound, not an assumed start/stop toggle on an existing page; popups/download windows must be classified separately.
4. Perform credential/MFA/login setup on a separate private, unrecorded path and transfer only legitimate protected authenticated state into the role context where needed. Account setup is not fabricated or bypassed. Applicant submission/confirmation can expose a key/QR: keep source footage restricted and plan safe framing/cropping/redaction; do not claim the raw recording is shareable.
5. One coordinator serializes the case mutations and checks producer/consumer state before the next role's clip. Persist start/stop markers, actual observed finish, target IDs and file association in a protected capture ledger. A failed clip and its diagnosis stay separate from a successful take.
6. Store the unedited page video/trace as restricted evidence. Export an inspected editing copy with role/case/chapter identity. Actual measured timing and native page associations belong to capture metadata; Recast input/output clock alignment remains unqualified.
7. Stitch the chronological master in real workflow order. Build the four role edits from the same eligible clips, using honest handoff cards or clearly labelled other-role cutaways for intervening work. Do not re-run domain actions solely to obtain another perspective.

Continuous per-role capture with marked extraction boundaries is a fallback if a specific page cannot be cleanly reopened without losing legitimate transient state. Keep that sequence intact until a true save/handoff boundary; do not invent per-clip video toggling or reset the case. The pilot chooses the smallest working capture method rather than adding an application recorder.

## 6. Guidance / Test Administrator perspective

**Edit promise:** “I organize the exam, record its actual conduct, finalize supported scores, prepare results and conduct Release Day.” Use **Test Administration** and **Guidance / Release Day** chapters only under actual authority. These are source instructions; consult capture metadata for recorded tasks and holds. Recording early logistics does not qualify later physical/scoring work.

### GC-01 — Create the exam draft

**Start frame:** staff Dashboard; approved cycle/room/schedule and an accepted case N exist.
1. Click **Exam Scheduling** → **Create session**.
2. Set **Academic year**, **Room**, **Session code**, **Date**, **Start time**, **End time**.
3. Keep the ordinary simple-capacity path. **Assign physical seats** / **Seating arrangement** is a separate conditional variant.
4. For **Test Kit**, choose the exact known version only if appropriate; **Not attached** is not a publication failure. Leave **Auto-Assign incoming applicants** off for this manually coordinated case.
5. Click **Create session**.

**End/cut:** saved **Draft** details, not an unsaved form. Carry the exact session into GC-02. No applicant is assigned by this manual clip. **Source:** [Index](../../system/resources/js/Pages/Examination/Index.svelte#L679), [Create](../../system/resources/js/Pages/Examination/Create.svelte#L260). Anchors: EXM-001, DISC-EXM-01.

### GC-02 — Assign N to that draft

**Start:** same Draft session; N accepted, eligible, unassigned and within capacity.
1. In **Available applicants**, locate and select N's checkbox.
2. Click **Assign selected (1)**; the count is conditional on actual selection.
3. Verify N under **Assigned applicants** and the updated occupancy.

**End/cut:** saved roster with N, still Draft. This is H3's tentative precursor, not published scheduling. Applicant AP-05 may now show Tentative. **Source:** [Show](../../system/resources/js/Pages/Examination/Show.svelte#L962). Anchor: EXM-003.

### GC-02B — Alternative: open applicant exam reservation

**Start:** GC-01's saved Draft/Staff only session has a valid room/schedule; N accepted and unassigned; current scheduling authority. Other applicants may exist, but N must not already be assigned.
1. On the details page click **Open reservation**. The index menu alternative is **Open Reservation**; no extra modal is present.
2. Verify same session remains **Draft**, now **Open for reservation** and its inverse control reads **Close reservation**.

**End/cut:** booking open, N still unassigned; AP-18 creates the actual reservation. This is mutually exclusive with GC-02's staff assignment **for N**, not for every other person in the session. **Source:** [Show](../../system/resources/js/Pages/Examination/Show.svelte#L495), [OpenExamSessionReservation](../../system/app/Examination/Actions/OpenExamSessionReservation.php#L89). Narration and branch rules are in the shared editor manifest.

### GC-02C — Alternative: enable incoming Auto-Assign

**Start:** separate staff-only Draft with valid same-cycle room/schedule/capacity; the intended new applicant is still Pending. Keep unrelated case assignments unchanged.
1. Open the exact session's action menu in **Exam Scheduling**.
2. Click **Enable Auto-Assign**; verify the inverse **Disable Auto-Assign** control.
3. Stop this take. Handoff to Registrar RA-01/RA-04 for that separately identified applicant.

**End/cut:** incoming auto-assignment enabled, **not an applicant allocated**. Creation source also declares **Auto-Assign incoming applicants**, but that control was absent in the captured Create UI; use the verified index action, not an invented switch. Source: [Index](../../system/resources/js/Pages/Examination/Index.svelte#L1108), [conditional Create control](../../system/resources/js/Pages/Examination/Create.svelte#L469). Catalogue anchor: UC-EXM-012.

### GC-02D — Observe the incoming allocation

**Start:** GC-02C preceded an actual new RA-04 acceptance; exact applicant/session identified. Acceptance may commit even if the follow-on allocator fails.
1. Open/reload the intended draft's **Assigned applicants**.
2. Verify the exact newly accepted applicant and occupancy after acceptance, with no manual assignment. Preserve the actual **Source** text: current code uses `staff_assigned` with a separate `continuous` origin; the roster does not expose that origin field.
3. If no assignment appeared, retain that outcome. Do not manually assign and call it automatic.

**End/cut:** actual automatic placement observed after acceptance, or explicit failed/missing allocation. Still tentative; publication is separate. Do not claim an origin UI/database read. Before accepting another branch case, coordinator uses ordinary **Disable Auto-Assign** and verifies OFF. Source: [separate source/origin fields](../../system/app/Scheduling/Actions/AutoAssignEligibleAttempt.php#L143), [Index](../../system/resources/js/Pages/Examination/Index.svelte#L1108). Catalogue anchor: UC-EXM-012.

### GC-02E — Alternative: preview and commit batch distribution

**Start:** declared separate accepted/unassigned pool; exact authorized staff-only draft targets. Do not include unrelated applicants or change main N.
1. Click **Auto-Distribute**; in **Auto-Distribute Applicants**, use **Deselect all**, then select only intended target sessions.
2. Review ordering/packing and the actual preview. Target selection changes preview automatically; **Reload Preview** refreshes it. Candidate search is display-only, not pool selection.
3. Inspect every proposed candidate and target. Stop before commit if any undeclared applicant appears. Leave **Auto-assign incoming candidates into remaining seats** OFF for one-off distribution.
4. Click **Distribute ({N})** only with the actual reviewed count.
5. Verify the distribution receipt and reload the exact roster. Current UI shows `staff_assigned`; batch origin is separate and not displayed. On stale/error output, retain failure; never claim preview as assignment.

**End/cut:** committed batch operation and matching roster; no official appointment until publication. A settled failed self-booking may enter an explicitly declared recovery pool, but its failed take remains failed. Source: [modal](../../system/resources/js/Components/scheduling/CohortAutoDistributeModal.svelte#L313), [preview/commit controls](../../system/resources/js/Components/scheduling/CohortAutoDistributeModal.svelte#L728). Catalogue anchor: UC-EXM-004.

### GC-03 — Publish the exam

**Start:** same draft and roster, active room and valid logistics.
1. Review any **Cannot publish yet: …** explanation; if present or Publish disabled, stop.
2. Click **Publish**.
3. Verify **Published** on the same session.

**End/cut:** persisted publication; next actor AP-06 sees the matching published appointment. No invented extra confirmation modal, Kit administration or notification-delivery claim. **Source:** [Show](../../system/resources/js/Pages/Examination/Show.svelte#L449), [publish Action](../../system/app/Examination/Actions/PublishExamSession.php#L142). Anchor: EXM-005; current logistics-only owner controls this step.

### GC-04A — Start actual conduct

**Start:** same published sitting; physical examination is actually beginning and the principal may start it.
1. Click **Go to monitoring**.
2. Click **Start Session**.
3. In **Start Session · {session code}**, enter the authorized **Session duration (minutes)** and review **Expected end**.
4. Click **Confirm & Start Session**.

**End/cut:** **In progress** / actual start visible. Stop before long room supervision; the software start is not footage of the physical examination. **Source:** [Monitoring](../../system/resources/js/Pages/Examination/Monitoring.svelte#L1116). Anchor: EXM-009.

### GC-04B — Record observed attendance

**Start:** same actually running sitting; N's presence has been checked; attendance controls enabled.
1. Locate N in the monitoring roster.
2. Click **Present** only for observed presence.
3. Verify N's Present state.

**End/cut:** saved attendance. Do not call it submitted or completed. The physical sitting/collection interval is outside this clip; GC-05 occurs only after actual completion. **Source:** [Monitoring](../../system/resources/js/Pages/Examination/Monitoring.svelte#L970), [attendance Action](../../system/app/Examination/Actions/RecordExamAttendance.php). Anchor: EXM-010.

### GC-05 — Close the room

**Start:** same session still running, actual examination/collection finished, every active assignment truthfully accounted for, at least one Present examinee for the normal scoring path.
1. Click **Close Room**.
2. In **Close Room & Proceed to Scoring**, review Present, Absent, Void / Incomplete and Unrecorded counts.
3. If Unrecorded is nonzero, stop and establish actual attendance. **Mark {N} Unrecorded as Absent (No-Show)** must not stand in for checking an attendee.
4. When **All examinees accounted for. Ready to seal roster and proceed to scoring** applies, click **Confirm & Close Room**.

**End/cut:** completed sitting and conditional **Proceed to Scoring**. AP-07 can now show actual Completed facts. Zero Present is a separate cancellation story, not successful scoring. **Source:** [Monitoring close dialog](../../system/resources/js/Pages/Examination/Monitoring.svelte#L1212). Anchor: EXM-009.

### GC-06A — Save permitted raw scores and actual-use binding

**Start:** same completed exam, N eligible for scoring, actual approved score source and exact active Kit/Setup/norm available; actor authorized to score.
1. Click **Proceed to Scoring**, or **Scoring** and open the exact session.
2. Click N's **Input Scores**.
3. In **Exact locked Test Kit version**, retain the already pinned exact version or select the precise version actually used. There is no separate “Use Kit” button.
4. Under **Subtest Raw Scores**, enter only permitted observed inputs; derived fields remain read-only. Use **Norm package version (optional)** only as the actual approved procedure requires.
5. Click **Save scores**.

**End/cut:** returned same-case roster, complete metric vector where actually complete. **Awaiting norms** is a truthful hold, not a finalized result. Actual-use binding occurs through this save, not exam publication. **Source:** [score input](../../system/resources/js/Pages/Assessment/GradingScoreInput.svelte#L236), [roster](../../system/resources/js/Pages/Assessment/GradingSession.svelte#L288). Anchors: GRD-002, DISC-GRD-05.

### GC-06B — External-final alternative, not an extra raw-score step

**Start:** the approved scoring mode permits external typed finals for the exact sitting and declarations/provenance are available.
1. Open N's scoring input.
2. Use **Aptitude Final Scores**; enter **External score source / provenance** and all declared final outputs.
3. Click **Save final scores** and verify the same-case complete roster state.

**End/cut:** saved external finals without invented raw/norm lineage. Choose GC-06A **or** GC-06B for N, not both as though every exam requires both. **Source:** [GradingScoreInput](../../system/resources/js/Pages/Assessment/GradingScoreInput.svelte#L399). Existing-profile typed finals do not establish new zero-subtest Setup or typed-final CSV support.

### GC-07 — Finalize the eligible scoring session

**Start:** all score-eligible roster members—not just N—are complete, correct current sitting selected, session not finalized.
1. Review the roster for incomplete inputs/conversion.
2. Click **Finalize grading** only when enabled.
3. Verify **Finalized** and **Scores are locked and can no longer be edited.**

**End/cut:** H5; results staff may prepare the exact result. This is a session-level command and not an applicant-side action. **Source:** [GradingSession](../../system/resources/js/Pages/Assessment/GradingSession.svelte#L145). Anchor: GRD-003.

### GC-08 — Prepare N's result

**Start:** finalized eligible result, active compatible result template, authorized preparer; N not yet Prepared.
1. Click **Printing of Results**.
2. On the exact exam/session, click **Batch Print**.
3. In N's row click **Prepare**.
4. Verify **Prepared**; **View** opens the applicant-specific preview when appropriate.

**End/cut:** current document prepared, not printed/issued/handed over. Continue GC-09A on this document. **Source:** [Release index](../../system/resources/js/Pages/Release/Index.svelte#L393), [PrintBatch](../../system/resources/js/Pages/Release/PrintBatch.svelte#L450). Anchor: DOC-002.

### GC-09A — Generate/download the print artifact

**Start:** same Prepared current document and authorized private destination.
1. Select only N's sheet.
2. Click **Print (1)**, with the actual selected count.
3. Keep real pending progress visible until **Ready**.
4. Click **Download PDF** and verify the protected download actually succeeds.

**End/cut:** usable PDF artifact, not print confirmation. Native browser/OS printer dialogs are not assumed part of page video. Actual authorized printing occurs between this clip and GC-09B; label that interval honestly. **Source:** [PrintBatch](../../system/resources/js/Pages/Release/PrintBatch.svelte#L277), [PrintJobCard](../../system/resources/js/Components/ResultSheet/PrintJobCard.svelte#L32). Anchors: DOC-003/004.

### GC-09B — Attest only to actual printing

**Start:** the same current PDF was physically printed and inspected; correct document still selected.
1. Return to Batch Print; click **Mark as printed**.
2. In **Mark as printed?**, review the statement about actual printing and no applicant handover.
3. Click **Mark as printed**.
4. Verify N's **Printed** state/current receipt.

**End/cut:** H6 print readiness. Do not show this as automatic printer verification or paper handover. **Source:** [MarkPrintedDialog](../../system/resources/js/Components/ResultSheet/MarkPrintedDialog.svelte#L64), [PrintBatch](../../system/resources/js/Pages/Release/PrintBatch.svelte#L450). Physical evidence is a mandatory qualification gate, not a scripted checkbox shortcut.

### GC-10 — Create Release Day draft

**Start:** eligible N, no active appointment, authorized planner and room; actual intended date known.
1. Click **Release Day Scheduling** → **Schedule Release Day**.
2. Fill **Academic year**, **Room**, **Session code**, **Scheduled date & time**. Capacity comes from room; do not invent a capacity field.
3. If exposed, keep **Booking mode → Staff-only (office assigns)**. Keep **Auto-Assign incoming examinees** off for the explicit single-case sequence.
4. Click **Save draft**.

**End/cut:** saved Release Day Draft. For the subsequent today-board clip, the date must actually be today; otherwise show the real future-session panel, not a fabricated move. **Source:** [session list](../../system/resources/js/Pages/Consultation/ConsultationSessions.svelte#L429), [create](../../system/resources/js/Pages/Consultation/ConsultationSessionCreate.svelte#L80). Anchor: CON-004.

### GC-11 — Assign N to Release Day

**Start:** same draft; N appears in **Ready pool (available applicants)** and capacity remains.
1. Select N's checkbox in that pool.
2. Click **Assign selected (1)**, or the row's **Assign**.
3. Verify N in **Assigned applicants** and updated capacity.

**End/cut:** draft assignment only. AP-09A may show Awaiting publish. **Source:** [ConsultationSessionShow](../../system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte#L585). Manual assignment and print-gated auto-distribution are different paths.

### GC-11B — Alternative: open Release Day applicant reservation

**Start:** same saved Release Day Draft, N eligible and unassigned, current planning authority and actual booking-unlocked policy/state.
1. Click the conditionally available **Open reservation** on details.
2. Verify the inverse **Close reservation** control and booking-open state; do not imply publication.

**End/cut:** open draft availability, not an appointment. AP-09B chooses/confirms an offered slot; then GC-12 publishes the actually assigned target. Do not combine with GC-11 staff assignment for N. **Source:** [reservation button](../../system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte#L460), [direct handler](../../system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte#L259). If the control is unavailable or a gate rejects it, stop; do not force booking.

### GC-12 — Publish Release Day appointment

**Start:** same assigned draft, Publish available and no actual preflight blocker.
1. Review **Cannot publish yet: …** if present; stop rather than bypass.
2. Click **Publish**.
3. Verify **Published**.

**End/cut:** appointment publication; AP-09A now sees the matching official schedule. Publication notice intent is not proven delivery. **Source:** [ConsultationSessionShow](../../system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte#L388). Anchor: CON-004.

### GC-13A — Open N from today's advising board

**Start:** today-board includes the same scheduled N; current F2F print evidence, ready result and current decision/program-selection authority.
1. Click **Release Day**.
2. In **Today’s Release Day Schedule & Hourly Breakdown**, select **All Day** or the actual session hour.
3. Confirm N's Printed/Scheduled context and click **Start Advising**. After an existing outcome the label becomes **View Decision**; do not replay a decision for a cleaner take.

**End/cut:** exact case workspace ready for the real conversation, **not an advised state**. The physical F2F conversation occurs between GC-13A and GC-13B; use an honest interval card or separately approved footage. **Source:** [Dashboard](../../system/resources/js/Pages/Consultation/Dashboard.svelte#L760).

### GC-13B — Save the completed advising outcome and options

**Start:** same case workspace after the actual conversation; no outcome already saved for this take; current decision/program-selection authority and F2F prerequisites still valid.
1. Click **Record Decision** → **Record Advising Decision**.
2. Choose **Endorse Program** and set the actual **Primary recommended program**.
3. Fill **Optional applicant choices** only for real allowed alternatives; **Add Alternate Degree Option** is available but not mandatory.
4. Click **Save Decision**.

**End/cut:** saved advising outcome and options, H7; verify actual case/queue state as well as **Advising decision recorded.** The primary matching P1 maps to approve; a different primary maps to modify. Applicant acknowledgement is **not** committed by this staff action. Portal-copy work is asynchronous; AP-11 waits for actual H8. **Source:** [advising modal](../../system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte#L1401), [decision controller](../../system/app/Http/Controllers/Consultation/ConsultationDecisionController.php#L18). Anchors: CON-005/002. Override/defer/online/OMR are not silently folded into this normal F2F/manual edition.

### GC-14 — R branch: explicit post-advice academic referral

**Start:** separate R is accepted, currently released and already advised, permitted target program relationship, no prohibited later enrollment/clearance mutation; exact owner gate qualified. **HOLD** until referral-readiness conflicts are dispositioned.
1. In R's workspace open **Referrals & Activity Logs**.
2. Under **Academic Department Referrals**, click **+ Refer to Dean / Head**.
3. In **Refer to Academic Department Head / Dean**, explicitly select **Department Degree Program**; do not accept the first available program blindly.
4. Enter **Referral Reason & Specific Request** and click **Send Referral**.

**End/cut:** same R has an actual open targeted follow-up; Dean DE-04/05 can receive/open its exact current context. **Source:** [referral modal](../../system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte#L1597), [OpenProgramFollowUp](../../system/app/Admission/Actions/OpenProgramFollowUp.php#L50). This is **not** the distinct **Refer for Academic Review** decision choice, which records a refer outcome rather than normal advising completion.

### GC-15A — R branch: open the staff-only root

**Start:** exact R/program/year relationship authorizes staff discussion; no root exists for that audience, or use the existing-root continuation instead.
1. Open **Discussion** → **Staff discussion** → **Start conversation**.
2. Keep the fixed applicant R and explicitly choose the exact **Degree program** where selectable.
3. Select **Staff discussion · Guidance and authorized academic staff only**.
4. Enter **Subject / case reason** and **First message**; click **Start conversation**.

**End/cut:** one committed staff-only root plus first message. Record its root ID privately; DE-06B continues that same root. If opening response is uncertain, use **Retry same opening**, not a second root. **Source:** [case Discussion](../../system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte#L1199), [CaseConversationStarter](../../system/resources/js/Components/Admission/CaseConversationStarter.svelte#L403). Anchor: COM-009.

### GC-15B — R branch: read and reply after the Dean

**Start:** Dean has actually sent a reply to the same staff-only root; Guidance is back in its own context.
1. Open R's **Discussion → Staff discussion** and select the existing root.
2. Read the visible latest transcript.
3. If another reply is appropriate, enter it in **Write to staff only** and click **Send message**.

**End/cut:** saved same-root Guidance reply. Do not clear the referral or imply applicant outreach; Guidance's internal composer does not grant **With applicant** authority. **Source:** [CaseConversation](../../system/resources/js/Components/Admission/CaseConversation.svelte#L1898). Review resolution remains DE-08.

## 7. Registrar Admin perspective

**Edit promise:** “I review the submitted application, make the admission decision, record actual document checks and—once every proper prerequisite is satisfied—complete clearance.” N's ordinary initial action is **Accept**, separate from verification. RA-02/03 can occur when real evidence is supplied; the master may place them at the later clearance chapter rather than implying every initial submission already includes verified paper.

### RA-01 — Find and review the exact pending N

**Start:** Registrar Dashboard, Applications view authority, N exists after AP-02A/B.
1. Click **Applications**.
2. In **Search applicants** / **Search applicants, email, or reference…**, enter N's exact approved fictional reference.
3. Click its **NOA / Reference** link; in card view the alternative is **Review**.
4. Verify exact reference, cycle, version and Pending state.

**End/cut:** opened correct detail; no acceptance implied. **Source:** [Index](../../system/resources/js/Pages/Admission/Index.svelte#L635), [Show](../../system/resources/js/Pages/Admission/Show.svelte#L375). Anchor: ADM-003.

### RA-02 — Attest one inspected requirement

**Start:** N's application detail or later clearance review with the same shared checklist component, current verification authority, actual approved document evidence inspected privately; item not yet Verified. [Clearance mounts the same panel](../../system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte#L562), so late verification need not invent a separate document form.
1. Open/scroll to **Document checklist**; use **Pending (N)** where helpful.
2. On the actually inspected item's card click **Mark complete**.
3. Verify **Verified** and correct mandatory-pending count.

**End/cut:** one saved verification, not application acceptance or automated document inspection. No upload/proof-attachment control was found on this action; the operator must not claim the click inspected paper. **Source:** [DocumentRequirementsPanel](../../system/resources/js/Components/Admission/DocumentRequirementsPanel.svelte#L1000). Anchor: DISC-ENR-01.

### RA-03 — Bulk verification alternative

**Start:** every selected item has actually been inspected; same mutable checklist and authorized actor.
1. Use **Pending (N)** and select only inspected requirements. **Select pending (N)** is safe only when all pending evidence was truly checked.
2. Click **Accept / Verify (N)** in the **checklist** action bar.
3. In **Verify document requirements**, review the item names.
4. Click **Confirm Verify (N)**, or **Cancel** for a wrong/uninspected selection.

**End/cut:** those items Verified; application decision remains separate. Do not label this checklist “Accept” wording as application acceptance. **Source:** [DocumentRequirementsPanel](../../system/resources/js/Components/Admission/DocumentRequirementsPanel.svelte#L1492).

### RA-04 — Accept N

**Start:** correct decision-eligible application and fresh acceptance authority.
1. Recheck N's reference and Pending/corrected-review state.
2. Click **Accept** in the detail action bar. **No separate confirmation modal is present for this individual action.**
3. Verify **Accepted** on N; list may show **In pipeline** with no decision actions.

**End/cut:** H2 acceptance. GC-01/02 may now schedule N; a continuous-assignment side effect is possible but not guaranteed. Ordinary Accept does not verify documents or prove notice delivery. **Source:** [Show](../../system/resources/js/Pages/Admission/Show.svelte#L405), [AdmissionActionController](../../system/app/Http/Controllers/Admission/AdmissionActionController.php#L35). Anchor: ADM-004.

### RA-05 — Combined accept-and-verify alternative

**Start:** same eligible N with unverified checklist, both accept and verify authority, **all** listed document evidence actually inspected. This replaces RA-04 plus the equivalent verification actions; do not do it afterward.
1. On detail click **Accept & verify all documents**.
2. In **Accept application and verify all documents**, inspect all listed requirements.
3. Click **Confirm Accept & Verify All Documents**, or Cancel if even one item is unsupported.

**End/cut:** inspect both Accepted status and verification results. Source accepts before invoking subsequent verification; do not promise one atomic all-or-nothing commit. List quick action lacks this detail modal; list bulk modal lists applicants, not each document. Prefer separate RA-02/03 + RA-04 for the normal instructional edit. **Source:** [Show combined dialog](../../system/resources/js/Pages/Admission/Show.svelte#L1095).

### RA-06 — Optional staff locator

**Start:** same-case synthetic locator and current resolver/destination authority; no camera claim unless device is qualified.
1. Click staff-shell **Scan Applicant QR**.
2. Use **Manual Code** for the noncamera edition.
3. Enter **Applicant Locator or Reference Code** → **Resolve Applicant**.
4. Verify **Applicant Resolved** / **Resolved** for N; choose **View application facts** only if offered.

**End/cut:** authorized destinations or returned same detail, no admission/attendance/clearance mutation. Camera Scanner is a separately qualified alternative. **Source:** [ApplicantScanModal](../../system/resources/js/Components/kit/ApplicantScanModal.svelte#L107), [ApplicantActionMenuQuery](../../system/app/Admission/Queries/ApplicantActionMenuQuery.php#L23). Anchor: ADM-006.

### RA-07A — Optional office reply

**Start:** actual Registrar-office inquiry legitimately linked to N; applicant/private identity continuity established, not inferred from a Public inquiry row.
1. Click **Messages** → **Office inquiries** if both groups exist.
2. Use **Search conversations** → **Search** if needed; open N's exact linked row.
3. Enter the approved reply in **Your message** / **Write a message…** → **Send message**.
4. Verify **Message saved.** and its transcript entry.

**End/cut:** saved office reply available to applicant AP-14 continuation; no application decision. **Source:** [OfficeInquiryWorkspace](../../system/resources/js/Components/Admission/OfficeInquiryWorkspace.svelte#L491), [CaseConversation](../../system/resources/js/Components/Admission/CaseConversation.svelte#L1898). Anchor: DISC-COM-01, not COM-009/010.

### RA-07B — Optional office resolve

**Start:** same open office inquiry is actually resolved.
1. Click **Resolve inquiry**.
2. Review **Resolve this inquiry?** → **Confirm resolve**, or **Back to inquiry**.

**End/cut:** closed inquiry. This does not accept/clear an application or grant policy exception; no ordinary inquiry-reopen control was found. **Source:** [OfficeInquiryWorkspace](../../system/resources/js/Components/Admission/OfficeInquiryWorkspace.svelte#L631).

### RA-08 — Inspect N's late-stage clearance

**Start:** same N after the actual exam/result/advice/choice work; required eligibility-read authority.
1. Click **Admission Clearance**.
2. Search the exact reference with **Search applicants** / **Search name, reference number, or email…** → **Search**.
3. Optionally filter **Ready for Clearance** or **Prerequisites Incomplete** without treating Ready as Confirmed.
4. Click N's **Review clearance**.
5. Inspect milestones, **Program choice and follow-ups**, **Document checklist** and **Outstanding prerequisites**; RA-02/03 handle only actual supported document observations.

**End/cut:** current evidence/blockers visible; no confirmation. Unresolved targeted follow-up goes back to its actual owner, not an invented Dean approval for N. **Source:** [EnrollmentEligibility](../../system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte#L319). Anchor: ENR-001 historical / DISC-ENR-01/02.

### RA-09 — Confirm clearance — HOLD for successful portrayal

**Start:** same unconfirmed N, actual confirmation authority and all contract-required current issuance, acknowledgement, document, advice, assessment and targeted-review facts. **HOLD:** current readiness/freeze contract conflicts must be dispositioned before presenting this as proper accepted end-to-end completion.
1. Independently recheck exact case/program and all required current evidence, not only the UI Ready boolean.
2. When approved to proceed, click **Confirm Admission Clearance**. **This UI has no extra confirmation dialog.**
3. Verify current confirmed status/thank-you and, with fictional data, **Confirmation details**.

**End/cut:** H10 current confirmation receipt; AP-13 and DE-09 may then show actual completion. No sheet issue or external enrollment follows. **Source:** [EnrollmentEligibility confirmation](../../system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte#L581), [AdmissionClearanceReadiness](../../system/app/Admission/Support/AdmissionClearanceReadiness.php#L20), [current endpoint contract](../../openspec/changes/admission-clearance-boundary-and-workflow-cohesion/specs/admission-clearance-endpoint/spec.md). Source lacks separate current-issuance and applicant-ack checks required by contract; earlier rendered synthetic states are not real confirmation proof.

### RA-10 — Optional legitimate reopen — HOLD

**Start:** confirmed same case; actual reopen authority; approved factual correction reason; current owner has qualified the affected freeze/reopen behavior.
1. Click **Revoke / Reopen Clearance**.
2. In **Revoke / Reopen Admission Clearance**, enter **Revocation Reason**.
3. Click **Confirm Revocation**.

**End/cut:** **Clearance reopened**, prior receipt retained, applicant no longer shown complete. No claim of reversing external enrollment or universally unfreezing every selection writer. **Source:** [EnrollmentEligibility reopen dialog](../../system/resources/js/Pages/Registrar/EnrollmentEligibility.svelte#L656), [RevokeAdmissionClearance](../../system/app/Admission/Actions/RevokeAdmissionClearance.php). This is not a retake/reset mechanism for RA-09.

## 8. Applicant perspective

**Edit promise:** “I apply, follow the actual examination and Release Day appointments, receive my official results, explicitly confirm my permitted program and see Registrar-confirmed completion.” The applicant does not accept the application, publish a session, record attendance, finalize scores, decide advice or confirm clearance.

**Privacy rule for this edition:** approved fictional form values and nonsecret fictional case references may stay visible for continuity. Never expose real personal/clinical data, access keys, QR/voucher payloads, session tokens or MFA material. Source footage containing credential sections remains restricted even if the public derivative is cropped/blurred.

### AP-01 — Public start

**Start:** guest public homepage, actual intake available.
1. Click **Start your application**.
2. Verify **Admission application** on `/apply`.

**End/cut:** form navigation only. **No admission period is currently open. Please contact the Registrar’s office for details.** is a real stop, not a successful start. **Source:** [Home](../../system/resources/js/Pages/Home.svelte#L96), [Apply](../../system/resources/js/Pages/Admission/Apply.svelte). Anchor: ADM-001.

### AP-02A — Submit one New application

**Start:** blank approved isolated-case form, active intake and exact designated published privacy policy. If a restored draft appears, establish it belongs to this case; do not discard someone else's work with Start over.
1. In **Personal information**, enter approved fictional **First name**, **Last name**, applicable **Middle name** / **Suffix**, **Email**, **Birthdate**, **Sex**, **Applicant classification → New**.
2. In **Academic background**, fill **Last school enrolled**, **SHS strand / track**, **General Weighted Average (GWA)** and applicable **Grading scale unit**. Suggestions are optional; enter allowed freeform text if appropriate.
3. In **Contact information**, fill required/current-policy fields including **Phone** as applicable; use **Region**, **Province**, **City / Municipality**, **Barangay**, optional **House No. / Street / Purok / Sitio**, and **ZIP Code** as available.
4. In **Program preferences**, select **First preference**; fill **Second preference** / **Third preference** only when applicable.
5. Click **Privacy Policy**, review its actual published text, click **I Agree & Accept Policy**, verify consent selected.
6. Click **Submit application** once.

**End/cut:** real confirmation **Application Received** / **Your Application is Submitted**, H1—not Registrar acceptance. Crop the credential area for any public ending frame; keep raw source restricted. The current form shows GWA, not an invented per-subject-grade table; actual field requiredness follows current policy. **Source:** [Apply](../../system/resources/js/Pages/Admission/Apply.svelte#L280), [address selector](../../system/resources/js/Components/PhilippineAddressSelector.svelte#L272), [Confirmation](../../system/resources/js/Pages/Admission/Confirmation.svelte#L110). Anchors: ADM-002 / V-INT-01.

### AP-02B — Transferee intake alternative

**Start:** a separate intended Transferee case/form; do not submit twice or splice it into N's New application.
1. Set **Applicant classification → Transferee**.
2. Complete applicable shared personal/contact/address/program fields.
3. In **Academic background**, use **Previous course or program** and **Recent TOR GWA**.
4. Review **Privacy Policy** → **I Agree & Accept Policy** → **Submit application**.

**End/cut:** same real confirmation, with transferee-track what-to-bring requirements. This is an alternative to AP-02A, not an exemption or verified-document receipt. **Source:** [classification-driven Apply](../../system/resources/js/Pages/Admission/Apply.svelte#L90), [track requirements query](../../system/app/Admission/Queries/IntakeRequirementsForApplicantQuery.php). Anchor: V-INT-02.

### AP-03 — Protected portal entry / safe Home opening

**Start:** actual submitted N confirmation and correct applicant identity.
1. With credential/QR area off-camera or fully redacted, click **Proceed to Applicant Portal**.
2. If handoff expired, perform ordinary **Access key** / **Birthdate** → **Sign in** privately, or the legitimate **Sign in with QR voucher** path privately.
3. Begin the public clip on applicant Home showing **Your status**.

**End/cut:** authenticated own Home, same N. Do not film Show/Copy Key/Save key/QR drawer, invent password setup or an applicant MFA step. A title card can explain the private access interval without faking a recorded login. **Source:** [Confirmation](../../system/resources/js/Pages/Admission/Confirmation.svelte#L250), [Login](../../system/resources/js/Pages/Applicant/Login.svelte#L79), [Portal](../../system/resources/js/Pages/Applicant/Portal.svelte). Anchor: ADM-005.

### AP-04 — My Application and review wait

**Start:** own Home for submitted N, before Registrar decision.
1. Click **My Application**.
2. Show **My application**, **Document checklist**, **Personal information**, **Program preferences** using only approved fictional values.
3. Stop on actual **Application pending review** where applicable.

**End/cut:** own dossier, no duplicate application/edit/resubmission. RA-01/04 produces the separate acceptance. **Registrar needs a correction**, **Fix Application**, **Edit Application**, **Locked** are conditional variants, not default extra steps. **Source:** [MyApplication](../../system/resources/js/Pages/Applicant/MyApplication.svelte#L62), [navigation](../../system/app/Applicant/Support/ApplicantNavigationBuilder.php#L26).

### AP-05 — Tentative exam assignment

**Start:** N accepted and assigned by GC-02 to the unpublished draft.
1. Click **Exam Schedule**.
2. Show **Exam appointment**, **Tentative**, date/time/venue and actual **Assigned — awaiting official publish** state.
3. Do not switch in this normal clip.

**End/cut:** tentative assignment visible. GC-03 must separately publish; an absent assignment or **Waiting for acceptance** remains an honest blocker. **Source:** [Schedule](../../system/resources/js/Pages/Applicant/Schedule.svelte#L431). Anchor: EXM-002.

### AP-06 — Official schedule and privacy-safe pass

**Start:** GC-03 has published the same appointment.
1. Open **Exam Schedule** and show actual **Schedule published** plus matching date/time/venue.
2. Use the sidebar **My QR Pass** button if demonstrating where the pass lives; keep the code/payload masked. The navigation builder's route label can instead be **My QR**, so qualify the actual mounted entry.
3. Stop on the safe pass context or return to Exam Schedule.

**End/cut:** published appointment, not attendance/completion. **Print Pass**, **Print approved copy** and **Download PDF** are conditional pass variants, not proof a printer worked. **Source:** [Schedule](../../system/resources/js/Pages/Applicant/Schedule.svelte#L661), [ApplicantLayout](../../system/resources/js/Pages/Applicant/ApplicantLayout.svelte#L300), [MyQr](../../system/resources/js/Pages/Applicant/MyQr.svelte#L90).

### AP-07 — Actual Exam Day facts

**Start:** same case after real conduct/GC-05 for the normal completed-state edition.
1. Click **Exam Day**.
2. Show **Your Exam Day**, **Exam session**, **Status**, applicable scheduled/actual timestamps and **Attendance**.
3. End on actual Completed state only if present; an in-progress edition is a separately labelled earlier-state take, not a fabricated completion.

**End/cut:** read-only actual exam facts. No applicant attendance button or online test-taking workflow is implied. **Source:** [ExamDay](../../system/resources/js/Pages/Applicant/ExamDay.svelte#L270), [ApplicantExamDayController](../../system/app/Http/Controllers/Applicant/ApplicantExamDayController.php). Anchor: EXM-010 projection.

### AP-08 — Scoring status, not score details

**Start:** exact sitting exists; GC-07 finalized for the successful-state edition.
1. Click **Exam Scoring**.
2. Show **Processing status**, applicable **Recorded scoring activity** / **Finalization**.
3. Stop on actual **Finalized**, or retain the real pending state.

**End/cut:** metadata only. The page explicitly says **Score details are not shown on this page.** Do not show results here or claim the applicant scored their exam. **Source:** [ExamScoring](../../system/resources/js/Pages/Applicant/ExamScoring.svelte#L20).

### AP-09A — Staff-assigned Release Day appointment

**Start:** GC-11/12 assigned/published N; eligible own Release Day projection.
1. Click **Release Day Scheduling**.
2. Show **Your Release Day appointment**, date/time/venue and actual publication state.
3. End on **Official schedule** / **Official schedule published**; optional **View Release Day details** continues to that page.

**End/cut:** real appointment. **Awaiting publish** / **Scheduled — awaiting official publish** is a distinct earlier frame; no booking-open state may be substituted. **Source:** [ReleaseSchedule](../../system/resources/js/Pages/Applicant/ReleaseSchedule.svelte#L345).

### AP-09B — Optional applicant booking alternative

**Start:** actual `booking_open` availability and eligible own case, no conflicting appointment.
1. In **Available Release Day appointments**, choose an offered date and non-full slot.
2. In **Confirm release appointment**, inspect it and click **Confirm reservation**.
3. Verify resulting reserved/tentative appointment.

**End/cut:** reservation, not publication. Use this instead of the staff-assignment path for that case; do not reserve a second appointment after GC-11. **Source:** [ReleaseSchedule](../../system/resources/js/Pages/Applicant/ReleaseSchedule.svelte#L500), [ReservationConfirmSheet](../../system/resources/js/Components/applicant/ReservationConfirmSheet.svelte#L10). Anchor: CON-001.

### AP-10 — Release Day completion

**Start:** GC-13B actual approved F2F outcome for N; own encounter projection current.
1. Click **Release Day**.
2. Show **Release Day appointment** and **Encounter completion**.
3. If offered, **Review My Results** continues to AP-11.

**End/cut:** actual **Your encounter is complete.** or truthful follow-up state. This applicant page does not record staff advice or F2F attendance; refer/defer is not approved advising completion. **Source:** [ReleaseDay](../../system/resources/js/Pages/Applicant/ReleaseDay.svelte#L55). Anchor: CON-005 projection.

### AP-11 — Current official result and download

**Start:** actual verified current portal PDF/receipt, H8; not merely queued work or a completed encounter.
1. Click **My Results** or conditional **Review My Results**.
2. Show **Official Entrance Examination Result**, **Your official result is available**, **Aptitude Areas** only for approved fictional/nonprivate data.
3. Click **Download Official Result Sheet (PDF)**.
4. Finish after the actual protected download succeeds, remaining on the same safe results page. Opening/printing the PDF is a separately controlled private action.

**End/cut:** real available result/download, not print/handover or program acknowledgement. **Preparing your official PDF**, **Result PDF unavailable**, **Result Prepared for Release Day** and **Scoring in Progress** are real non-success stops. **Source:** [Results](../../system/resources/js/Pages/Applicant/Results.svelte#L38), [ApplicantResultAccess](../../system/app/Applicant/Support/ApplicantResultAccess.php). Anchor: DOC-005/current access.

### AP-12 — Explicit program acknowledgement/choice

**Start:** actual permitted Guidance options and current released/advised/selection predicates satisfied for N.
1. Click **Program Choice**.
2. Inspect **Your current selection**, **Guidance Recommendation** or **Available Guidance options**.
3. For pending Guidance default, click enabled **This is my choice**.
4. Alternatively, select an actual permitted option and in **Choose program** click **Confirm choice**. This is an alternative route, not a second confirmation afterward.
5. Verify **Acknowledged by you** or **Your recorded choice**.

**End/cut:** H9 explicit applicant commitment. **Transfer program choice → Transfer choice** is a separate change, not a normal confirmation. Known selection/quota/freeze predicate conflicts need qualification. **Source:** [ProgramChoice](../../system/resources/js/Pages/Applicant/ProgramChoice.svelte#L140). Anchor: CON-002.

### AP-13 — Registrar-confirmed thank-you — depends on RA-09 HOLD

**Start:** actual current confirmed receipt from RA-09, not Ready or a synthetic-prop render.
1. Click **Admission Clearance**.
2. Show **Admission clearance confirmed** and **Thank you for completing your application. Your admission processing in NEXIAM is complete. No further clearance action is needed here.**
3. Optionally expand **Clearance details** using safe fictional receipt data.

**End/cut:** NEXIAM endpoint; no applicant-side confirm button, new sheet issue or external enrollment. **Clearance is not ready yet**, **Ready for Registrar review**, **Clearance reopened** are different states. **Source:** [AdmissionClearance](../../system/resources/js/Pages/Applicant/AdmissionClearance.svelte#L45). This ending remains qualification-held while RA-09's contract/source conflicts are unresolved.

### AP-14 — Optional office help and reply continuation

**Start:** same-device public inquiry or same authenticated applicant; current allowed office destination.
1. Desktop public entry: floating **?** titled **FAQs & Ask an Office**; mobile HomeLayout: **Help**; applicant mobile: **Help & AI → FAQs & Office Inquiry**.
2. In **Frequently Asked Questions**, optionally use **Search frequently asked questions**.
3. Click enabled **New inquiry**; for the scheduling variation choose **Entrance Exam Schedule & Slot**, verify Office Guidance and the supplied subject.
4. Enter Message; use **Read full FAQ** or **Proceed with ticket** if Helpful answer is offered.
5. Click **Review inquiry** → **Review inquiry before sending** → **Send inquiry**.
6. For a legitimate linked Registrar/Guidance reply, later use **Messages → Offices**, open the same inquiry and show the actual saved reply.

**End/cut:** initial committed inquiry and later reply are separate takes/markers, not instant office response or acceptance. Do **not** use the documented broken Apply inline help trigger; use the qualified launcher. Availability/environment restriction, empty FAQs and cached-guidance state must remain honest. **Source:** [PublicFaqInquiryModal](../../system/resources/js/Components/public/PublicFaqInquiryModal.svelte#L507), [Applicant Messages](../../system/resources/js/Pages/Applicant/AdmissionSupport.svelte#L442), [inquiry HANDOFF](../../openspec/changes/public-pre-application-inquiries-and-faq-modal/HANDOFF.md).

### AP-15 — Optional draft exam-slot switch

**Start:** own actual Tentative draft assignment plus eligible alternative; extended Phase10 acceptance remains qualification-held.
1. Choose offered date/slot or **Switch Slot**.
2. In **Switch exam slot?**, compare **Current** and **New** and **Your current appointment stays until you confirm.**
3. Click **Confirm switch**.

**End/cut:** new saved tentative appointment, original preserved on failure; no published/running switch claim. **Source:** [Schedule](../../system/resources/js/Pages/Applicant/Schedule.svelte#L822). Rejoins before GC-03, not after it.

### AP-16 — Optional draft Release Day switch

**Start:** own draft/tentative appointment with offered alternatives; not a published appointment.
1. Choose offered date/slot or **Switch Slot**.
2. In **Switch Release Day appointment?**, compare **Current Release Day appointment** and **New Release Day appointment**.
3. Click **Confirm switch**, then inspect the real resulting appointment.

**End/cut:** saved draft change, not publication. **Source:** [ReleaseSchedule](../../system/resources/js/Pages/Applicant/ReleaseSchedule.svelte#L701). Rejoins before GC-12; same Phase10 qualification hold.

### AP-17 — R branch: reply only to the applicant-visible root

**Start:** DE-07A created an authorized applicant-support root for R; applicant authenticated as R, not the Dean using the applicant's session.
1. Click **Messages** → **Program support** if group tabs are shown.
2. Open the exact subject/root created by DE-07A.
3. Read the visible latest message; enter an approved reply in its composer.
4. Click **Send message** and verify the saved same-root reply.

**End/cut:** applicant-visible reply, DE-07B continues. Internal staff-only messages must be absent. Source shared composer currently uses the literal **Write to applicant** for `applicant_support`, including this applicant binding; qualify that wording rather than inventing a different screen label or narrating self-messaging. **Source:** [Applicant Messages](../../system/resources/js/Pages/Applicant/AdmissionSupport.svelte#L510), [CaseConversation reply](../../system/resources/js/Components/Admission/CaseConversation.svelte#L1898). Anchor: COM-010, not office inquiry.

### AP-18 — Initial exam self-booking alternative

**Start:** own accepted N has no active exam assignment; same-cycle draft reservation is open with capacity. This is an initial reservation, not AP-15's switch.
1. Click **Exam Schedule**; show actual **Choose your exam slot**, **Available slots**, **Available dates**.
2. Choose an offered date; initial calendar is **Strip**, with **Month** as an optional view.
3. Click the whole available slot row—there is no invented Select/Reserve row button.
4. In **Confirm exam slot**, inspect **Session**, **Slots left** and date/time/room; click **Confirm reservation**, or **Back** to decline.
5. Verify the resulting own appointment: **Reserved by you**, **Exam appointment**, **Tentative**, matching target details.

**End/cut:** real tentative reservation, not publication/delivery. Rejoin AP-05 and GC-03 → AP-06; optional AP-15 can switch before publication. After a switch, GC-03 must publish the **current assigned session**, not blindly the originally created one. Full/no-slot/stale/foreign/failed outcomes preserve their actual state; they are not this successful scene. **Source:** [Schedule initial booking](../../system/resources/js/Pages/Applicant/Schedule.svelte#L596), [confirmation](../../system/resources/js/Pages/Applicant/Schedule.svelte#L822), [slot rows](../../system/resources/js/Components/applicant/ReservationSlotList.svelte#L20). Mutually exclusive with GC-02's staff assignment for N.

## 9. Dean perspective

**Edit promise:** “I choose an authorized program, monitor program facts and—only for actual targeted work—review a released case, converse in the right audience and record a deliberate academic outcome.” Shared `ProgramHead` page filenames do not mean the actor is a Program Head. Qualify the actual active `Department.dean_user_id` relation; a Home presentation alone is insufficient.

### DE-01 — Enter the Dean program list

**Start:** actual active Dean, permitted department/program scope and cycle, staff Dashboard.
1. Use conditional **Open My Programs (N)** if present.
2. Otherwise use **My Department → My Programs**.
3. Verify the My Programs card list, with no arbitrary program selected.

**End/cut:** Dean's scoped list. If a nonmatching principal redirects straight to one program, stop; do not film that as Dean multi-program selection. **Source:** [Staff Home](../../system/resources/js/Pages/Staff/Home.svelte#L90), [staff navigation](../../system/app/Support/Navigation/StaffNavigationBuilder.php#L67).

### DE-02 — Explicit program selection

**Start:** My Programs ready; multi-program comparison requires at least two genuinely authorized programs.
1. On the case's actual program card click **Open program**.
2. Verify exact program/cycle context.
3. An optional separate scope-change shot uses **My Programs** breadcrumb → another authorized card; return to the case's program before continuing.

**End/cut:** exact chosen program. My Programs is a card list, not an invented multi-select dropdown. **Source:** [ProgramHead Index](../../system/resources/js/Pages/ProgramHead/Index.svelte#L45), [Dean detection/controller](../../system/app/Http/Controllers/ProgramHead/ProgramHeadController.php#L40).

### DE-03 — Monitor without approving N

**Start:** selected program for N; actual scope/metrics available.
1. Show **Program demand**, **Reserved places**, **Pending reviews**.
2. Show inline **Quota**, **Capacity**, **Places remaining**, and actual **Over capacity** / **Not configured** if applicable.
3. Click **Potential (N)**, then **Upcoming (N)**; retain real empty states.

**End/cut:** oversight only, no applicant/selection/quota mutation. Potential/Upcoming have no applicant-open action in this page; do not invent one. **Source:** [ProgramShow](../../system/resources/js/Pages/ProgramHead/ProgramShow.svelte#L315). This is the ordinary Dean contribution to N, not a required approval.

### DE-03B — Optional separately qualified Quotas view

**Start:** current exact actor/program/cycle has read and **no manage** authority for this shot.
1. Click conditional **Quotas**.
2. Verify program/cycle and inspect facts; do not select rows or use a write control.

**End/cut:** read-only observation for this principal. No literal Read only label was found; do not claim the entire page is always read-only. If write controls are enabled, do not use them in this edition. **Source:** [Quotas](../../system/resources/js/Pages/Setup/Quotas.svelte#L47), [ProgramQuotaController](../../system/app/Http/Controllers/Setup/ProgramQuotaController.php#L69). Quota authoring remains outside the priority story.

### DE-04 — R referral and current notice

**Start:** GC-14 actually created an open exact-program R follow-up; actual Dean received its current notice, no historical backfill assumed.
1. Click **Follow-up (N)** and identify R; do not click Resolve yet.
2. Open **Notifications (N unread)**.
3. Click the **Academic review requested** notification **card**.

**End/cut:** exact Academic review opens; notice read/access audit may change, follow-up remains open. **Open academic review** is a payload action label, not a separately rendered button in the bell. **Source:** [ProgramShow](../../system/resources/js/Pages/ProgramHead/ProgramShow.svelte#L519), [NotificationBell](../../system/resources/js/Components/kit/NotificationBell.svelte#L307). If no current notice exists, qualified alternative is the row's **Open applicant**; do not fabricate notice receipt.

### DE-05 — Released academic evidence

**Start:** exact R/program/year, current release and eligible selection/follow-up relationship pass protected scope.
1. Confirm **Academic review** tab and program context.
2. Show **Released results**.
3. If allowed with approved fictional/nonprivate data, click **View result sheet** and return to the case.

**End/cut:** permitted released evidence and shared reason, no private counseling notes or decision/clearance. Unreleased/blocked tier is a stop, not permission to issue a result to make the scene work. **Source:** [academic page](../../system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte#L1080), [ProtectedViewGuard](../../system/app/ProgramHead/Support/ProtectedViewGuard.php#L35).

### DE-06A — Alternative Dean-origin staff conversation opening

**Start:** R/program/year and internal-audience authority; **no existing internal root**. Use this instead of GC-15A, never in addition for the same opening.
1. **Messages → Case threads → Start conversation**.
2. Under **Degree program → Select a degree program…**, explicitly select the target when the multi-program selector is offered.
3. **Find eligible applicant** → enter approved fictional name/reference → **Search applicants** → select exact R under **Eligible applicants**.
4. **Conversation audience → Staff discussion · Guidance and authorized academic staff only**.
5. Fill **Subject / case reason**, **First message** → **Start conversation**.

**End/cut:** one root and first message. Guidance GC-15B continues. A fixed one-program display is not a selector; absent discovery/start context is a stop. **Source:** [CaseConversationStarter](../../system/resources/js/Components/Admission/CaseConversationStarter.svelte#L403), [CaseConversationStartQuery](../../system/app/Admission/Queries/CaseConversationStartQuery.php).

### DE-06B — Read and reply to Guidance

**Start:** actual GC-15A first message or later Guidance reply in the same internal root; Dean in its own authenticated context.
1. Open that existing staff-discussion thread through Messages or R's Discussion.
2. Read latest visible transcript.
3. Use **Write to staff only** → **Send message**.

**End/cut:** saved Dean reply, Guidance GC-15B may react. No applicant can read this audience; a message/read watermark does not resolve Follow-up. **Source:** [CaseConversation](../../system/resources/js/Components/Admission/CaseConversation.svelte#L1898).

### DE-07A — Open the separate applicant-visible root

**Start:** eligible exact R/program/year, current applicant-audience permission, no existing applicant-support root; staff discussion remains separate.
1. **Messages → Case threads → Start conversation**.
2. Explicit **Degree program** and exact applicant discovery as in DE-06A.
3. Select **With applicant · Applicant-visible conversation**.
4. Fill **Subject / case reason**, **First message** → **Start conversation**.

**End/cut:** separate applicant-visible root; AP-17, not staff impersonation, supplies the applicant reply. If this audience is absent, stop; do not substitute a Guidance or internal audience. **Source:** [CaseConversationStarter](../../system/resources/js/Components/Admission/CaseConversationStarter.svelte#L403), [audience separation](../../system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte#L1214).

### DE-07B — Read the applicant reply and continue

**Start:** AP-17 committed a reply in the same applicant-visible root.
1. Open that exact **With applicant · Applicant-visible** conversation.
2. Read the actual reply.
3. Enter the appropriate response under **Write to applicant** → **Send message**.

**End/cut:** saved same-root Dean message. No copied staff discussion/private notes and no implied case resolution. **Source:** [CaseConversation](../../system/resources/js/Components/Admission/CaseConversation.svelte#L1898).

### DE-08 — Explicit targeted-review outcome — conditional / HOLD

**Start:** actual open R follow-up, current resolve authority, approved deliberate outcome and qualified selection/quota effects.
1. On R's Follow-up row click **Resolve**.
2. In **Record academic review outcome**, explicitly choose **Cleared by program head**, **Declined by program head**, or **Appearance requested**; do not blindly accept the default.
3. Enter **Resolution reason** where required; clear/decline require it, appearance allows it optional.
4. Click **Confirm resolution**.

**End/cut:** Cleared/Declined is terminal for the targeted follow-up; Appearance requested remains open and does not book/attest a visit. Selection/decision/commitment effects need owner qualification; “Cleared” is not Registrar clearance or external enrollment. The literal buttons still say **program head** for a Dean principal: qualify that wording rather than inventing Dean-specific controls. **Source:** [ProgramShow outcome dialog](../../system/resources/js/Pages/ProgramHead/ProgramShow.svelte#L681), [ResolveProgramFollowUp](../../system/app/Admission/Actions/ResolveProgramFollowUp.php). No Dean approval is added to normal N.

### DE-09 — Downstream Ready for enrollment

**Start:** actual RA-09 confirmation receipt pinned to N's current selected program; RA-09 HOLD applies until properly qualified.
1. **My Programs → Open program** for that exact program.
2. Click **Ready for enrollment (N)**.
3. Show safe fictional **Reference**, **Name**, **Clearance receipt**, **Confirmed** columns, or honest empty state.

**End/cut:** read-only program visibility after Registrar completion, not a Dean enrollment command. **Source:** [ProgramShow](../../system/resources/js/Pages/ProgramHead/ProgramShow.svelte#L557), [candidate query](../../system/app/ProgramHead/Queries/ProgramHeadCandidateListsQuery.php#L128).

## 10. Chronological master and role-edit assembly

### N master — real capture order, not four independent demonstrations

The master uses the role clips in the following order. Each row waits for its actual finish before its consumer starts; stage cards are editorial context, not app status. Normal staff assignment is chosen here; applicant booking and combined accept/verify are alternatives, not additional actions.

| Master chapter | Source clips / actual action order | Barrier and honest edit boundary |
|---|---|---|
| 1. Apply and enter | AP-01 → **AP-02A or AP-02B** → private AP-03 → AP-04 | H1 same submitted N. Submission is not acceptance. Keep confirmation secrets out of public footage. |
| 2. Registrar decision | RA-01 → RA-04 | H2 actual Accepted N. RA-02/03 may occur now only when evidence is supplied; no document verification is inferred from Accept. |
| 3. Draft exam | GC-01 → GC-02 → AP-05 | Same session/assignment Tentative. Do not splice another applicant's appointment. |
| 4. Official schedule | GC-03 → AP-06 | H3 publication and matching own-applicant view. Optional DE-01/02/03 cutaway is labelled Dean oversight, not approval. |
| 5. Exam begins | GC-04A → GC-04B | Actual started sitting and observed presence. Then a real physical exam/collection interval; use honest time/context card or separately approved footage. |
| 6. Exam closes | GC-05 → AP-07 | H4 reconciled completed sitting, not QR check-in as completion. |
| 7. Scores finalize | **GC-06A or GC-06B** → GC-07 → AP-08 | H5 exact sitting/Kit and finalized required vector for the eligible roster. Pending norms stops the successful chain. |
| 8. Result artifact | GC-08 → GC-09A | Prepared result and real protected PDF. Not yet physical print/receipt. |
| 9. Actual print | Actual authorized printing interval → GC-09B | H6 attributable current print. Do not replace physical output with the browser's PDF download or editor card. |
| 10. Release appointment | GC-10 → GC-11 → GC-12 → AP-09A | Same actual published appointment; date-sensitive board must reflect real intended date. |
| 11. Advising | GC-13A → real F2F conversation interval → GC-13B → AP-10 | H7 latest approved outcome. Refer/defer is a different branch. Applicant acknowledgement is not inferred. |
| 12. Results and choice | Real worker readiness → AP-11 → AP-12 | H8 verified current portal PDF and H9 explicit permitted choice. Keep Preparing/failed states honest; do not silently treat dispatch as ready. |
| 13. Clearance review | RA-08 → RA-02 **or** RA-03 if required evidence is still pending | Same mutable checklist, all proper prerequisites actually established. No invented Dean signoff for N. |
| 14. Conditional completion | **RA-09 → AP-13 → DE-09, only after qualification HOLD is cleared** | H10 actual current confirmation; Dean reads Ready for enrollment. Until qualified, the deliverable stops truthfully at review/pending, not an edited fake successful ending. |

```mermaid
flowchart TD
    A[Applicant: submit N and enter own portal] --> B[Registrar: review and accept N]
    B --> C[Guidance TA: assign and publish exam]
    C --> D[Applicant: matching official schedule]
    D --> E[TA: actual start and attendance]
    E --> F[Real examination interval, then close]
    F --> G[Scorer: exact-use scores and finalization]
    G --> H[Guidance: prepare PDF]
    H --> I[Real printing interval, then current print attestation]
    I --> J[Guidance: publish Release Day appointment]
    J --> K[Applicant: matching Release Day schedule]
    K --> L[Actual advising interval, then saved counselor outcome]
    L --> M[Actual PDF readiness and applicant program acknowledgement]
    M --> N[Registrar: document checks and clearance review]
    N --> Gate{Clearance contract and runtime qualification resolved?}
    Gate -->|Not yet| Hold[Stop at real pending/review state]
    Gate -->|Yes, actual confirmation| End[Applicant completion and Dean read-only program visibility]
```

### Four perspective-specific edits from that capture

| Edit | Included source sequence | What explains the gaps |
|---|---|---|
| Guidance / TA | GC-01–03 → GC-04A/B → GC-05 → **GC-06A or GC-06B** → GC-07 → GC-08 → GC-09A/B → GC-10–12 → GC-13A/B | Chapter cards separate Test Administration from Guidance/Release Day; real physical intervals are labelled. Applicant status/choice can be clearly labelled cutaways, not Guidance actions. R adds GC-14 and GC-15A/B only when legitimately required. |
| Registrar Admin | RA-01/04; actual RA-02/03 verification where appropriate; later RA-08 and conditional RA-09 | Explain that authorized exam/scoring/advising and applicant acknowledgement occurred between Registrar chapters. RA-05, RA-06, RA-07A/B and RA-10 are separately titled variants, not replayed acceptance/clearance. |
| Applicant | AP-01 → **AP-02A or AP-02B** → AP-03/04 → AP-05/06 → AP-07/08 → AP-09A → AP-10/11/12 → conditional AP-13 | Show waiting/published/available changes produced by other actors. Do not give the applicant staff buttons or scores on Exam Scoring. AP-09B, AP-14, AP-15, AP-16 and AP-17 are labelled optional chapters. |
| Dean | DE-01/02/03 → later conditional DE-09 for ordinary N; separate R chapter DE-04/05 and actual conversation/outcome clips | Dean monitors N, never becomes a mandatory normal approver. R's case identity, release/referral prerequisites and audience are explicit; any write/resolve uses actual current authority. |

These rows describe **edit reuse**, not instructions to repeat writes. A source asset can be reused in several videos while the underlying Accept/Finalize/Advise/Confirm action happens only once for its take.

## 11. R targeted-review assembly and message boundaries

R starts at an explicitly captioned, actually established checkpoint: accepted, advised, current result release, valid target program and no prohibited later mutation. It may be prepared by the same ordinary workflow in its own authorized case, not by borrowing N's identity, using a hidden setter or claiming a seeded checkpoint was filmed from submission.

| Branch segment | Clip order | Actual distinction |
|---|---|---|
| Create the review work | GC-14 → DE-04 → DE-05 | Guidance opens an actual targeted follow-up; Dean reads the current notice/case/released evidence. Follow-up still open. |
| Staff-only exchange, default | GC-15A → DE-06B → GC-15B | One internal root, alternating real principals. No applicant-visible transcript copied from it. |
| Dean-origin exchange alternative | DE-06A → GC-15B → DE-06B | Replaces GC-15A for a new root; never create a duplicate simply for another perspective. |
| Applicant-visible exchange, if authorized | DE-07A → AP-17 → DE-07B | A separate root and audience; each message is its own committed actor clip. Guidance's staff-only authority does not imply this audience. |
| Deliberate review outcome | Conditional DE-08 | Clear/decline may affect selection/decision/commitments; appearance requested stays open. Recompute actual next-owner state, do not automatically replay counselor advice or declare Registrar clearance. |

```mermaid
sequenceDiagram
    participant G as Guidance
    participant D as Authorized Dean
    participant A as Own applicant R
    participant S as System case records
    G->>S: GC-14 actual targeted referral
    S-->>D: DE-04 current notice and exact program case
    D->>S: DE-05 permitted released academic review
    G->>S: GC-15A staff root and first message
    D->>S: DE-06B same internal-root reply
    G->>S: GC-15B same internal-root continuation
    opt Applicant-visible audience is authorized and needed
        D->>S: DE-07A separate applicant-support root
        A->>S: AP-17 actual applicant reply
        D->>S: DE-07B same applicant-visible-root reply
    end
    D->>S: DE-08 deliberate qualified review outcome
    Note over G,S: Message read, notice read and review resolution are separate facts
```

Do not portray notification read as referral resolution, a private staff discussion as applicant outreach, an appearance request as a booked visit, or the literal “program head” outcome wording as a Dean-specific screen that does not exist.

## 12. Capture qualification and editing handoff

Before any runner or camera is authorized, a later isolated rehearsal must record:

1. Effective source/bundle version, approved environment destinations and verified actual actors/scopes. The current role labels/menus are conditional, not a permission grant.
2. A protected N/R manifest and actual starting checkpoints. Use manually created ordinary workflow records under the founder's current applicant-free seed direction; this document supplies no seed/reset instructions.
3. Exact source-confirmed controls still present/enabled in the real UI, plus the expected postcondition. If source and UI differ, update the card rather than inserting an invented click.
4. Scoring/Kit/norm/source rights, actual physical exam/print/advising/document-inspection convention, and privacy treatment for raw footage, secret setup and publishable copies.
5. Domain holds resolved or visibly retained: clearance readiness/freeze and paper method; referral/selection/quota effects; optional slot-switch expanded acceptance; result/PDF readiness; public inquiry environment/help restrictions; role/audience wording differences.
6. A representative **multi-role** capture pilot, not only a static page: proposed pilot AP submission → RA acceptance → GC draft/assignment/publication → AP matching schedule. This proves the capture/handoff mechanism only; it is not a reduced replacement for the full desired master.
7. Native page/context video finalization, clip-marker/frame timing, popup/download handling, consistent canvas and actual output format qualified by that pilot. No frame-rate, audio capture or native OS printer-dialog support is assumed.

For each later captured clip, hand the editor the source asset and an inspected derivative, stable clip/case/actor ID, actual start/end markers, observed outcome, source/current state, allowed privacy edits, honest physical/time gaps and successor clip. **SOURCE → REHEARSED → RECORDED → PRIVACY-REVIEWED → EDIT-READY** are separate statuses. All cards in this document currently remain SOURCE/CONDITIONAL/HOLD; none is already EDIT-READY footage.


## 13. Documentation verification and present status

**Initial written-pass evidence:** four read-only role investigations produced 62 unique cards (Guidance/TA20, Registrar11, Applicant19, Dean12). The later branch refinement adds GC-02B, GC-11B and AP-18: the current total is **65** (Guidance/TA22, Registrar11, Applicant20, Dean12). Counts include alternatives/private/held scenes; they are not required movie lengths or recorded clips.

The two assembly diagrams rendered successfully in isolated Chromium with visible labels and positive SVG geometry; the R audience/role sequence was visually inspected. Local file/source references and line-anchor bounds were checked, including a corrected inquiry-dialog anchor; internal chapter links and explicit clip references resolve without duplicate or unknown clip IDs. These are documentation checks, not app click/permission/postcondition verification.

**Initial writing session boundary:** no recording, runner, install, application/account/permission change, seeder/reset/restore, DB query/mutation, provider or physical-device operation was performed during that pass. Later editor/capture optimization requested isolated technical pilots; their actual files/status are documented separately in [the editor handoff](VIDEO-EDITOR-HANDOFF.md). No technical pilot is proof of clearance, referral, a completed case or final release readiness.

