# NEXIAM User Design — Session 1 Low-Fidelity Wireframe Packet

**Purpose:** Walk the client through the current system shape before discussing visual polish. This packet is intentionally low fidelity and can be printed or shown beside the existing UI kit.

**Client-facing rule:** Talk about the work first, the screen second. Ask the client to confirm the order, labels, ownership, and exceptions before asking whether a control looks attractive.

## 1. Review sequence

1. Applicant starts and tracks an application.
2. Registrar reviews and requests correction.
3. Guidance sees the applicant workspace and plans consultation/examination.
4. The session roster records attendance and submission.
5. Guidance grades and resolves OMR/manual exceptions.
6. Program Head records program choice and quota decision.
7. Registrar prepares eligibility and releases the result.

## 2. Screen-by-screen low-fi wireframes

### WF-01 — Public home / Explore programs

```text
+--------------------------------------------------------------------------------+
| INSTITUTION NAME                         Explore | Apply | Applicant Portal    |
+--------------------------------------------------------------------------------+
|                                                                            [ ] |
|                         Welcome / mission statement                           |
|                  A short explanation of who the institution serves             |
|                                                                                |
|                 [ Explore programs ]   [ Apply ]   [ Applicant portal ]        |
+--------------------------------------------------------------------------------+
| Programs: search/filter | program name | short description | View details      |
+--------------------------------------------------------------------------------+
| Student/campus story | admissions steps | announcements | contact/visit         |
+--------------------------------------------------------------------------------+
| Footer: institution | service links | staff sign in                          |
+--------------------------------------------------------------------------------+
```

**Confirm:** Which public action should be primary? Which program facts must be official?

### WF-02 — Applicant application

```text
+--------------------------------------------------------------------------------+
| Applicant portal | Step 1 Identity | Step 2 Intake | Step 3 Documents | Review |
+--------------------------------------------------------------------------------+
| Reference: APP-000123                         Saved: just now                  |
|                                                                                |
| Applicant information                                                          |
| [ Full name________________ ] [ Birthdate________ ] [ Contact____________ ]   |
| [ Address______________________________________________________________ ]     |
|                                                                                |
| Program choice / academic details                                              |
| [ Program v ] [ School / grade / score fields ]                               |
|                                                                                |
| Documents: [ Upload ]  file.pdf  ✓ accepted   file2.pdf  ! needs review       |
|                                                                                |
| [ Save draft ]                                      [ Continue ]               |
+--------------------------------------------------------------------------------+
| Status: Draft / Submitted / Correction requested / Accepted / Dismissed        |
+--------------------------------------------------------------------------------+
```

**Confirm:** What can the applicant save as draft? Which documents are mandatory?

### WF-03 — Applicant portal status

```text
+--------------------------------------------------------------------------------+
| Applicant portal                                      Reference APP-000123     |
+--------------------------------------------------------------------------------+
| CURRENT STATUS: Correction requested                                           |
| Next action: Replace proof of grades before 15 September                       |
|                                                                                |
| Timeline                                                                       |
| ✓ Submitted  →  ! Correction requested  →  ○ Review  →  ○ Decision             |
|                                                                                |
| Required action                                                               |
| [ Open correction ]  [ Upload document ]  [ Ask a question ]                   |
|                                                                                |
| Upcoming                                                                       |
| Consultation: online · 18 Sep · Confirmed                                      |
| Examination: room / time / instructions                                       |
+--------------------------------------------------------------------------------+
```

**Confirm:** Which status words are understandable to applicants?

### WF-04 — Staff home / work queue

```text
+--------------------------------------------------------------------------------+
| NEXIAM | Home | Admissions | Consultation | Exams | Grading | Setup | User    |
+--------------------------------------------------------------------------------+
| Good morning, Guidance Office                                                  |
| [ Applications needing review ] [ Today's sessions ] [ Follow-ups due ]        |
|                                                                                |
| Work queue                                                                     |
| Priority | applicant/reference | current state | owner | next action            |
| High     | APP-000123          | correction    | Registrar | Review correction  |
| Normal   | APP-000211          | follow-up     | Guidance  | Add consultation note|
|                                                                                |
| [ Scan applicant QR ]   [ Search applicant ]   [ Open full queue ]             |
+--------------------------------------------------------------------------------+
```

**Confirm:** Which three work counts matter at the start of the day?

### WF-05 — Admissions review

```text
+--------------------------------------------------------------------------------+
| Admissions / APP-000123                                  [Correction requested]|
+--------------------------------------------------------------------------------+
| Applicant identity | Intake data | Documents | Activity timeline | Audit      |
+--------------------------------------------------------------------------------+
| Left: applicant details                  Right: status/action bar              |
| Name, reference, cycle                   Status: Submitted                      |
| Contact, birthdate                       [ Accept ] [ Dismiss ] [ Correct ]     |
| Program choices                          [ Request correction ]                |
|                                                                                |
| Correction history                                                            |
| v2  current: proof of grades changed      reason: registrar correction         |
| v1  previous: original submitted value                                       |
+--------------------------------------------------------------------------------+
```

**Confirm:** Which review actions require a reason or second person?

### WF-06 — Consultation dashboard and applicant workspace

```text
+--------------------------------------------------------------------------------+
| Consultation                                                                  |
+--------------------------------------------------------------------------------+
| [ Today's schedule ] [ Search/scan applicant ] [ Follow-ups ] [ Program view ] |
+--------------------------------------------------------------------------------+
| TODAY                                                                          |
| 09:00  APP-000123  Online     Guidance owner  Confirmed                        |
| 10:30  APP-000211  Face-to-face  Guidance     Needs follow-up                  |
+--------------------------------------------------------------------------------+
| Applicant workspace: APP-000123                                               |
| Guidance | Record/Threads | Program model | Follow-ups                         |
|                                                                                |
| [ Add remark ______________________________ ] [ Open follow-up ]              |
| Mode: Online v   Decision draft: [ Save ]   Next action/date: [___________]   |
+--------------------------------------------------------------------------------+
```

**Confirm:** What must be written in a follow-up remark before a case can close?

### WF-07 — Examination scheduling and monitoring

```text
+--------------------------------------------------------------------------------+
| Examination sessions                                    [ Create session ]     |
+--------------------------------------------------------------------------------+
| Date | time | room | status | assigned | present | submitted | action           |
| 18 Sep | 09:00 | Room A | Published | 24 | 20 | 18 | [Monitor]                 |
+--------------------------------------------------------------------------------+
| Session monitor: Room A / 18 Sep                                               |
| Applicant | Attendance | Submission | Action                                   |
| APP-000123 | Present    | Not yet    | [Mark submitted]                       |
| APP-000211 | Absent     | —          | [Review]                                |
+--------------------------------------------------------------------------------+
```

**Confirm:** Who can assign, reassign, extend, close, or correct a session?

### WF-08 — Grading / OMR review

```text
+--------------------------------------------------------------------------------+
| Grading session: 18 Sep                       [Capture] [Manual score] [Finalize]|
+--------------------------------------------------------------------------------+
| Progress: 22/24 sheets analyzed | 2 need review                                |
+--------------------------------------------------------------------------------+
| Sheet | applicant | status | confidence/issue | action                          |
| 001   | APP-000123 | Ready | —                | [Open]                           |
| 002   | APP-000211 | Review | marker missing  | [Review manually]                |
+--------------------------------------------------------------------------------+
| Review panel                                                                  |
| page image / marked answers | issue reason | manual correction | [Save review]  |
+--------------------------------------------------------------------------------+
```

**Confirm:** What evidence is enough to approve a manual fallback?

### WF-09 — Program choice and quota

```text
+--------------------------------------------------------------------------------+
| Program Head: BS Example                 quota 38 / 40                         |
+--------------------------------------------------------------------------------+
| Applicant | choice | state | follow-up | action                                |
| APP-000123 | BS Example | selected | none | [Open]                            |
| APP-000211 | BS Example | follow-up | missing grade | [Resolve]               |
+--------------------------------------------------------------------------------+
| Applicant decision                                                            |
| Selected program: BS Example | quota check: pass                             |
| [ Acknowledge ] [ Transfer ] [ Decline with reason ]                          |
+--------------------------------------------------------------------------------+
```

**Confirm:** What happens when quota fills while two people are being reviewed?

### WF-10 — Enrollment eligibility and release

```text
+--------------------------------------------------------------------------------+
| Registrar / APP-000123                                                        |
+--------------------------------------------------------------------------------+
| Eligibility: Eligible        examination: Complete        records: Complete   |
|                                                                                |
| Enrollment stamps: [ Mark enrolling ] [ Mark enrolled ] [ Reverse ]           |
| Result preparation: ✓ scores finalized  ✓ review complete  ✓ approval          |
|                                                                                |
| Release                                                                       |
| [ Prepare document ] [ Preview ] [ Print ] [ Release ]                         |
| Audit: who / when / reason / version                                           |
+--------------------------------------------------------------------------------+
```

**Confirm:** What must be complete before release? Who can reverse it?

## 3. States the client must see

Every important screen should make these visible: loading, empty, incomplete, correction requested, denied, unauthorized, conflict/retry, complete, and audit history. The visual design can change later; the state vocabulary must be agreed first.

## 4. Existing UI kit review

Use the existing component gallery at **`/ui-kit`** for buttons, badges, tables, cards, dialogs, forms, navigation, and dark/light treatment. The wireframes above are the information and workflow review; the UI kit is the component and visual review.

## 5. Client photo/review checklist

- Print or display WF-01 through WF-10 in order.
- Take one photo with the client and the wireframe packet visible.
- Ask the client to circle confusing labels and mark missing steps.
- Record role, screen, correction, decision owner, and follow-up date.
- Do not change production screens during the meeting; record changes first.
