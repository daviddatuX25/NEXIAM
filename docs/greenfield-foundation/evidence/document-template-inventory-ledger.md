# NEXIAM Reference Document Templates Inventory & Crosswalk Ledger

**Authority:** GF-21 Document Template Builder & Master Architecture  
**Status:** ACTIVE IMMUTABLE INVENTORY  
**Location:** `system/resources/templates/`

This ledger records the 23 physical Word (`.docx`) template files preserved in the repository as authoritative design baselines and office document packs. These physical files are permanently preserved against accidental deletion or automated overwrite.

---

## 1. Inventory Summary by Office

| Office Group | Path | Count | Role & Domain |
|---|---|:---:|---|
| **01 Registrar Office** | `system/resources/templates/01_registrar/` | 6 | Admissions, applicant census, course qualifiers, feeder schools, intake logbook, clearance roster |
| **02 Guidance & Testing** | `system/resources/templates/02_guidance_and_testing/` | 5 | Passing candidates census (ICAT), attendance & absenteeism, aptitude score distribution, counseling slips |
| **03 Academic Leadership** | `system/resources/templates/03_academic_leadership/` | 4 | College program quota summary, demand share, interview scoring rubric, executive brief |
| **04 Exam Operations** | `system/resources/templates/04_exam_operations/` | 4 | Proctor session attendance logbook, test kit custody log, material manifests, incident reports |
| **05 Institutional Admin & HR** | `system/resources/templates/05_institutional_admin_and_hr/` | 4 | Universal staff accomplishment report (OPCR/IPCR), admissions funnel, venue audit, BOR summary |
| **Total** | | **23** | |

---

## 2. Complete File-Level Crosswalk Ledger

| # | Relative Path | SHA-256 Checksum | Canonical Surface Key | Grain | Primary Mount Slot |
|---|---|---|---|---|---|
| 1 | `01_registrar/applicant-qr-pass.docx` | `233d360f95e0fe532ad02f1185c65448355ce05cab7363db5a61d9043bb15fb5` | `admission_slip` | `student` | `admissions_applicant_show`, `applicant_qr_scan_modal` |
| 2 | `01_registrar/applications-census.docx` | `f53f1c9f209fbc8f17d3c5ede0393b95bf4276dd07a7bf0a2a1e9af7cae83691` | `applications_census` | `cycle_program` | `analytics_reports_hub` |
| 3 | `01_registrar/course-quota-qualifiers.docx` | `55d0a8154ffad3728bbce8545099b2b6a8b26ec6c503ef73563a67662097f368` | `course_quota_qualifiers` | `cycle_program` | `analytics_reports_hub` |
| 4 | `01_registrar/discrepancy-and-ingestion-audit.docx` | `34d3ee22344b8baf16f03927c742ddae33340af9ca066a5f289ac13018a15797` | `daily_admissions_logbook` | `cycle_program` | `analytics_reports_hub` |
| 5 | `01_registrar/enrollment-clearance-roster.docx` | `bdb299e8ba1e616b59a444c90503ace969e6c2d432541d1b0923b452f884d46b` | `clearance_slip` | `student` | `registrar_enrollment_clearance` |
| 6 | `01_registrar/feeder-school-and-origin-census.docx` | `5b2adb93502350b3acd17cae86dbb60487ce4b60840b286c13dea50f4103ff00` | `feeder_high_school_origin` | `cycle_program` | `analytics_reports_hub` |
| 7 | `02_guidance_and_testing/career-advising-and-referral-slip.docx` | `12c67827dddb2bbcf24ea53a3d08c648ee6644a75531fe4f40fefc883646863a` | `custom_document` | `student` | `guidance_applicant_support` |
| 8 | `02_guidance_and_testing/day-of-release-throughput-tally.docx` | `12a66e5cba532b0432ea0cfe60299485c863f87574dcfab0fe951594d34a8ccb` | `exam_attendance` | `session` | `consultation_session_show` |
| 9 | `02_guidance_and_testing/exam-absenteeism-report.docx` | `427df821736f9bb4aced7d33c102fefd9516e0b56ebc7467460ffe2c43213d71` | `exam_attendance` | `session` | `exam_session_show`, `analytics_reports_hub` |
| 10 | `02_guidance_and_testing/passing-candidates-census.docx` | `099221f3ca8522dc8e8fd682fbc16659966fada12f6a85d5ab494bdeda91b1ea` | `passing_report` | `cycle_program` | `analytics_reports_hub` |
| 11 | `02_guidance_and_testing/score-and-stanine-distribution.docx` | `ed24cddc239e9c099718d985826c869d596da52df43aef6445f53a7dd846296e` | `score_distribution` | `cycle_program` | `analytics_reports_hub` |
| 12 | `03_academic_leadership/college-admission-executive-brief.docx` | `cbb7fb0c53eb1339e47434a8eabe288fdf351b681906a1bfe68f26e46353b5f2` | `college_program_quota_summary` | `cycle_program` | `program_workspace_show`, `analytics_reports_hub` |
| 13 | `03_academic_leadership/department-interview-scoring-form.docx` | `b811fc97bf55e00c8aacd5395a0f6beee6f4de26b1b2776b0b1642153206a938` | `custom_document` | `student` | `program_workspace_show` |
| 14 | `03_academic_leadership/program-quota-variance-matrix.docx` | `2b97ef8e5cf0e5efc3681b3815bd7825b4cf3e2098e3d110be412808cce4e76a` | `college_program_quota_summary` | `cycle_program` | `program_workspace_show`, `analytics_reports_hub` |
| 15 | `03_academic_leadership/student-preference-demand-share.docx` | `0a92b08bcdd6700af6a568616f3eb0734a8b50f955decce00ed8e2378309dcb7` | `college_program_quota_summary` | `cycle_program` | `program_workspace_show`, `analytics_reports_hub` |
| 16 | `04_exam_operations/examination-incident-report.docx` | `16c9671cad8db76b3074474e0764cbb77ac92bd29f8949e82a1fdcc553bb7145` | `custom_document` | `session` | `exam_session_show` |
| 17 | `04_exam_operations/exam-material-distribution-manifest.docx` | `0b046e3234d2f3aab35616ce064a13af1b235da5b8e07b809fb3fd891f10801b` | `custom_document` | `session` | `exam_session_show` |
| 18 | `04_exam_operations/proctor-assignment-and-custody-log.docx` | `600848869469f5d7ea25f4adfda34a3152b63eb822eaa7e40293894978ec67ee` | `custom_document` | `session` | `exam_session_show` |
| 19 | `04_exam_operations/room-seating-and-attendance-sheet.docx` | `1e09c6762bfa9eeacb30792684d2cb9e49b8b36f6a1cb48593d40917356dbad3` | `session_attendance_sheet` | `session` | `exam_session_show`, `analytics_reports_hub` |
| 20 | `05_institutional_admin_and_hr/board-of-regents-admissions-packet.docx` | `3af79d8191e7edd204a6f67187317e0191e107879661c35f9887930fa9a796e2` | `institutional_executive_summary` | `cycle_program` | `analytics_reports_hub` |
| 21 | `05_institutional_admin_and_hr/campus-venue-capacity-audit.docx` | `09bde4e89ddbf4701fe5d03193e35d25a19a01f97ef2dca940d1eb8d55fdd61d` | `room_utilization` | `cycle_program` | `analytics_reports_hub` |
| 22 | `05_institutional_admin_and_hr/institutional-admissions-funnel.docx` | `aa6f74e724707f0db99167c4192c6e953b06d941be39e4232b9b1b58a5572dba` | `institutional_executive_summary` | `cycle_program` | `analytics_reports_hub` |
| 23 | `05_institutional_admin_and_hr/universal-staff-accomplishment-report.docx` | `8341db6efc53eb63e0099f9a4707e6e219e854190c30865dedb31ec59e26903f` | `staff_accomplishment_report` | `cycle_program` | `analytics_reports_hub` |

---

## 3. Preservation & Operational Rules

1. **Immutable Storage:** The files in `system/resources/templates/` serve as immutable reference baselines. They must never be deleted or silently modified during seeding or compilation.
2. **Compilation Authority:** Operational reports are compiled via the unified `DocumentBlueprintCompiler` using `builder_json` schemas (Schema Version 1, `document-blueprint-1`).
3. **No Zombie Records:** Seeding commands must only register compliant builder templates with verified blueprints and valid source checksums.
