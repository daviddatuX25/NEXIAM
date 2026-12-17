import { communicationsWorkspace, resolveCommunicationsGuide } from './communications-guides';
import { buildAnnouncementsGuide } from './tours/communications-announcements';
import {
    buildSetupRoomCreateGuide,
    buildSetupRoomEditGuide,
    buildSetupRoomShowGuide,
    buildSetupRoomsGuide,
} from './tours/setup-rooms';
import {
    buildAdmissionsNotificationsGuide,
    buildExaminationNotificationsGuide,
    buildNotificationDocumentTemplateGuide,
    buildNotificationMessageTemplateGuide,
    buildNotificationOccurrenceGuide,
    buildNotificationOverviewGuide,
    buildNotificationTemplateInspectionGuide,
    buildResultsNotificationsGuide,
} from './tours/setup-notifications';
import type { TourDefinition, TourDomain, TourPersona, TourStep } from './types';
import { applicantAccessKeySafetyTour } from './tours/applicant-access-key-safety';
import { resolveApplicantAccessHistoryGuide } from './tours/applicant-access-history';
import {
    applicantApplyGuideTour,
    buildApplicantApplyTourContext,
} from './tours/applicant-apply-guide';
import { applicantConsultationTour } from './tours/applicant-consultation';
import { applicantExamScheduleTour, buildApplicantScheduleTourContext } from './tours/applicant-exam-schedule';
import { applicantMyApplicationTour } from './tours/applicant-my-application';
import { applicantPortalTour } from './tours/applicant-portal';
import { applicantProgramChoiceTour } from './tours/applicant-program-choice';
import { applicantQrTour } from './tours/applicant-qr';
import { assessmentGradingDashboardTour } from './tours/assessment-grading-dashboard';
import { assessmentOmrCameraScannerTour } from './tours/assessment-omr-camera-scanner';
import { consultationHubTour } from './tours/consultation-hub';
import { consultationSchedulingTour } from './tours/consultation-scheduling';
import { dataIngestionTour } from './tours/data-ingestion';
import { enrollmentEligibilityTour } from './tours/enrollment-eligibility';
import { examMaterialsTour } from './tours/exam-materials';
import { examMonitoringTour } from './tours/exam-monitoring';
import {
    buildExamBulkCreateGuide,
    buildExamSessionDetailGuide,
    buildExamWaitlistGuide,
} from './tours/examination-pages';
import { examSessionsTour } from './tours/exam-sessions';
import { programHeadOverviewTour } from './tours/program-head-overview';
import { releaseBatchReleasingTour } from './tours/release-batch-releasing';
import { setupReadinessHubTour } from './tours/setup-readiness-hub';
import { buildAdmissionSupportTour } from './tours/admission-support';
import { staffOperationsDashboardTour } from './tours/staff-operations-dashboard';
import { xiamKnowledgeTour } from './tours/xiam-knowledge';
import {
    buildApplicantAdmissionClearanceGuide,
    buildApplicantCorrectionGuide,
    buildApplicantExamDayGuide,
    buildApplicantExamScoringGuide,
    buildApplicantInquiriesIndexGuide,
    buildApplicantInquiryShowGuide,
    buildApplicantMessagesGuide,
    buildApplicantReleaseDayGuide,
    buildApplicantResultsGuide,
    buildDocumentReferenceSampleGuide,
    buildOpeningAlertGuide,
    type ApplicantClearanceGuideProps,
    type ApplicantCorrectionGuideProps,
    type ApplicantExamDayGuideProps,
    type ApplicantExamScoringGuideProps,
    type ApplicantInquiriesIndexGuideProps,
    type ApplicantInquiryShowGuideProps,
    type ApplicantMessagesGuideProps,
    type ApplicantReleaseDayGuideProps,
    type ApplicantResultsGuideProps,
    type OpeningAlertGuideProps,
} from './tours/applicant-outcomes';
import {
    resolveEducationCatalogFormGuide,
    resolveEducationCatalogIndexGuide,
} from './tours/setup-education-catalog';
import {
    resolveSetupDepartmentsGuide,
    resolveSetupProgramHubGuide,
    resolveSetupPublicDetailsGuide,
    resolveSetupPublicDetailsPreviewGuide,
    type SetupProgramHubTab,
} from './tours/setup-program-governance';
import { resolveProgramCatalogGuide } from './tours/program-catalog';
import {
    buildSetupReportTemplateCreateGuide,
    buildSetupReportTemplateEditGuide,
    buildSetupReportTemplateIndexGuide,
    buildSetupReportTemplateSurfaceGuide,
} from './tours/setup-report-templates';
import {
    resolveResultSheetTemplateCatalogGuide,
    resolveResultSheetTemplateFormGuide,
} from './tours/setup-result-sheet-templates';
import {
    buildSetupSeatingArrangementFormGuide,
    buildSetupSeatingArrangementsGuide,
} from './tours/setup-seating-arrangements';
import { setupTestKitLifecycleTour } from './tours/setup-test-kit-lifecycle';
import { buildSetupTestInstrumentsGuide } from './tours/setup-test-instruments';
import { setupNormPackagesTour } from './tours/setup-norm-packages';
import { buildSetupBookletsGuide } from './tours/setup-booklets';
import { resolveSetupAiCenterGuide } from './tours/setup-ai-center';
import { publicAndIdentityGuideFactories } from './tours/public-and-identity-guides';
import { resolveSetupConsultationPolicyGuide } from './tours/setup-consultation-policy';
import { resolveSetupRequirementsIndexGuide } from './tours/setup-requirements-index';
import { resolveSetupRequirementCreateGuide } from './tours/setup-requirement-create';
import { resolveSetupRequirementEditGuide } from './tours/setup-requirement-edit';
import { resolveSetupIntakeFieldsGuide } from './tours/setup-intake-fields';
import {
    resolveSetupApplicationSuggestionsGuide,
    type SuggestionGuideCategory,
} from './tours/setup-application-suggestions';
import {
    resolveSetupCyclesGuide,
    resolveSetupCycleFormGuide,
} from './tours/setup-cycles';
import { resolveSetupQuotasGuide } from './tours/setup-quotas';
import {
    resolveSetupAptitudeGuide,
    resolveSetupAptitudeScoringGuide,
} from './tours/setup-aptitude';
import {
    buildSetupOmrCanonicalCatalogGuide,
    buildSetupOmrCanonicalWorkflowGuide,
    buildSetupOmrImportGuide,
    buildSetupOmrIntakeGuide,
    buildSetupOmrReadinessGuide,
    buildSetupOmrTemplateCatalogGuide,
    buildSetupOmrTemplateDetailGuide,
} from './tours/setup-omr-authoring';
import { buildSetupInstitutionProfileGuide } from './tours/setup-institution-profile';
import {
    buildYukeeStudioGuide,
    type YukeeStudioGuideContext,
} from './tours/setup-yukee-studio';
import {
    buildAdmissionCreateGuide,
    buildAdmissionEditGuide,
    buildAdmissionIndexGuide,
    buildAdmissionShowGuide,
    buildApplicantAdmissionSupportGuide,
    buildNotificationsIndexGuide,
    buildProgramHeadApplicantShowGuide,
    buildReleasePrintBatchGuide,
    buildReleaseResultSheetBulkGuide,
    buildReleaseResultSheetGuide,
    buildReportsIndexGuide,
    buildStaffApplicantActionHubGuide,
    buildStaffApplicantScanGuide,
    buildStaffLogsGuide,
    buildStaffPersonnelCreateGuide,
    buildStaffPersonnelEditGuide,
    buildStaffPersonnelIndexGuide,
    buildStaffPersonnelPrepareGuide,
    buildStaffPersonnelRolloverGuide,
    buildStaffProfileGuide,
    type ApplicantAdmissionSupportGuideContext,
    type NotificationsIndexGuideContext,
    type ProgramHeadApplicantShowGuideContext,
    type ReportsIndexGuideContext,
    type StaffApplicantActionHubGuideContext,
    type StaffApplicantScanGuideContext,
    type StaffLogsGuideContext,
    type StaffPersonnelCreateGuideContext,
    type StaffPersonnelEditGuideContext,
    type StaffPersonnelIndexGuideContext,
    type StaffPersonnelPrepareGuideContext,
    type StaffPersonnelRolloverGuideContext,
    type StaffProfileGuideContext,
} from './tours/admissions-staff-guides';
import {
    buildAdmissionInquiryThreadGuide,
    buildCommunicationsAnnouncementFormGuide,
    buildCommunicationsHomepageGuide,
    buildCommunicationsPolicyFormGuide,
    buildConsultationOnlineEncounterGuide,
    buildConsultationSessionFormGuide,
    buildConsultationSessionShowGuide,
    buildConsultationWaitlistGuide,
    buildDirectAssessmentCreateGuide,
    buildGradingScoreInputGuide,
    buildGradingSessionGuide,
    buildImportReviewGuide,
    buildOmrCameraSensorGuide,
} from './tours/operations-lifecycle-guides';

export type PageGuideStatus = 'covered' | 'deferred' | 'excluded';
export interface PageGuideCoverageEntry {
    readonly componentName: string;
    readonly routePatterns: readonly string[];
    readonly progressKey?: string;
    readonly status: PageGuideStatus;
    readonly tourKey: string;
    readonly reason?: string;
}

type GuideInput = readonly [component: string, routes: readonly string[], key: string, title: string, domain: TourDomain, text: string, persona?: TourPersona, deferred?: string];

const complete = { kind: 'complete' } as const;
const staff: TourPersona = 'staff-copilot';
const applicant: TourPersona = 'applicant-mentor';
const pages: readonly GuideInput[] = [
['Applicant/Portal',['/applicant/portal'],'applicant-portal','Your Admission Home','applicant','Your Home keeps seven steps in four phase groups. Release Day Scheduling follows Exam Scoring and is separate from Release Day. Open a step for details; optional program acknowledgement is not required to continue.',applicant],
['Applicant/Schedule',['/applicant/schedule'],'applicant-exam-schedule','Exam Schedule','applicant','Review the current scheduling status. Reserve only from slots shown as available; appointment status follows the recorded assignment.',applicant],
['Applicant/ReleaseSchedule',['/applicant/release-schedule'],'applicant-consultation','Release Day Appointment','applicant','Review your recorded Release Day appointment and status. Appointment, result delivery and later clearance are separate records.',applicant],
['Applicant/ProgramChoice',['/applicant/program-choice'],'applicant-program-choice','Program Choice','applicant','Review the current selection and available alternatives. Supplemental acknowledgement is optional; a plan does not change official selection.',applicant],
['Applicant/Results',['/applicant/results'],'page:Applicant/Results','My Results','applicant','This page reports only result information currently released to your account. Decision and document delivery may have different statuses.',applicant],
['Applicant/ReleaseDay',['/applicant/release-day'],'page:Applicant/ReleaseDay','Release Day','applicant','Your recorded outcome, appointment, result availability and current instructions are separate facts. This page does not establish clearance or external enrollment.',applicant],
['Applicant/AdmissionClearance',['/applicant/admission-clearance'],'page:Applicant/AdmissionClearance','Admission Clearance','applicant','Review document checks and current clearance. Submitted documents may await review; only explicitly requested corrections need action. Clearance is not external enrollment.',applicant],
['Applicant/MyApplication',['/applicant/applications/{attempt}'],'applicant-my-application','My Application','applicant','Review submitted application, document-check status and program preferences. Follow a correction only when the Registrar explicitly requested one.',applicant],
['Applicant/Correction',['/applicant/applications/{attempt}/correct'],'page:Applicant/Correction','Application Correction','applicant','Review only the action currently shown for your application. Sensitive form fields and correction instructions are not highlighted.',applicant],
['Applicant/ExamDay',['/applicant/exam-day'],'page:Applicant/ExamDay','Exam Day','applicant','Use current exam-day information and check-in instructions shown. Guidance does not replace active staff instructions.',applicant,'Do not autoplay during check-in or examination.'],
['Applicant/ExamScoring',['/applicant/exam-scoring'],'page:Applicant/ExamScoring','Exam Scoring Status','applicant','Review scoring or result status currently available for your application. The guide does not expose unissued scores or predict release dates.',applicant],
['Applicant/AdmissionSupport',['/applicant/admission-support'],'page:Applicant/AdmissionSupport','FAQs & Office Inquiry','applicant','Browse published FAQs and office information or use visible inquiry controls. Submission is not proof of response or delivery.',applicant],
['Applicant/AccessHistory',['/applicant/access-history'],'page:Applicant/AccessHistory','Access History','applicant','This is event history available for your own account. Filters narrow displayed entries; they do not grant access to another record.',applicant],
['Applicant/MyQr',['/applicant/qr'],'applicant-qr','QR Pass','applicant','Present the pass shown for your account when requested. Printing or downloading uses only the controls currently displayed.',applicant],
['Applicant/Login',['/applicant/login'],'page:Applicant/Login','Applicant Sign In','applicant','Sign in with applicant access key and birthdate using the fields on this page. Never share the key.',applicant,'Do not autoplay while credentials are entered.'],
['Applicant/Setup',['/applicant/setup'],'page:Applicant/Setup','Applicant Account Setup','applicant','Complete initial credential setup with your issued setup token before signing in.',applicant,'Do not autoplay while credentials or tokens are entered.'],
['Applicant/Inquiries/Index',['/applicant/inquiries'],'page:Applicant/Inquiries/Index','Your Office Inquiries','applicant','Review inquiry availability and the visible list. Message content and inquiry controls are not highlighted.',applicant],
['Applicant/Inquiries/Show',['/applicant/inquiries/{inquiry}'],'page:Applicant/Inquiries/Show','Office Inquiry','applicant','Review the availability and status of this inquiry. Private messages and reply controls are not highlighted.',applicant],
['Admission/Apply',['/apply'],'applicant-apply-guide','Application Form','applicant','Complete the sections shown and review entries before submission. Confirmation provides next instructions after successful submission.',applicant],
['Admission/Confirmation',['/apply/confirmation'],'applicant-access-key-safety','Application Confirmation','applicant','This page may show a one-time access key. Keep it private and use visible print or continuation controls carefully.',applicant,'Wait until one-time credential display/printing is no longer active.'],
['Admission/OpeningAlert',['/apply/opening-alerts/{token}'],'page:Admission/OpeningAlert','Opening Alerts','applicant','Confirm or unsubscribe from application-opening emails using the controls shown on this page. Alerts are separate from submitting an application.',applicant],
['Admission/DocumentReferenceSample',['/document-requirements/{requirement}/samples/{sample}'],'page:Admission/DocumentReferenceSample','Document Reference Sample','applicant','Review this non-personal reference example to understand the expected document layout. It is not a submission or proof of verification.',applicant],
['Auth/Login',['/login'],'page:Auth/Login','Staff Sign In','setup','Enter staff credentials only on the institutional sign-in page. A walkthrough never asks for a password.',staff,'Do not autoplay on a credential-entry page.'],
['Auth/AppLaunch',['/app'],'page:Auth/AppLaunch','Choose Sign-In Portal','setup','Select Staff Sign In or Applicant Sign In to open the appropriate institutional login screen.',staff],
['Auth/TwoFactorChallenge',['/two-factor-challenge'],'page:Auth/TwoFactorChallenge','Two-Factor Challenge','setup','Complete the current verification challenge using the configured method. Never share a verification code.',staff,'Do not interrupt authentication or MFA.'],
['Staff/Home',['/staff','/admin'],'staff-operations-dashboard','Staff Workspace','admissions','This dashboard summarizes areas available to your account. Workspace access follows capabilities and assigned scope.'],
['Staff/Profile/Show',['/staff/profile'],'page:Staff/Profile/Show','Staff Profile','setup','Review profile information and account preferences. Security credentials and recovery secrets use dedicated controls.'],
['Staff/Activate',['/staff/activate'],'page:Staff/Activate','Staff Account Activation','setup','Use activation instructions supplied by your institution and continue through secure setup.',staff,'Do not autoplay while redeeming an activation voucher.'],
['Staff/AccountSetup',['/staff/account-setup'],'page:Staff/AccountSetup','Staff Account Setup','setup','Complete displayed setup steps in order. Keep verification links and authentication details private.',staff,'Do not interrupt email verification, password setup or MFA enrollment.'],
['Staff/SetupEmailConfirmation',['/staff/account-setup/email/confirm/{token}'],'page:Staff/SetupEmailConfirmation','Email Confirmation','setup','Review the email setup state and controls available for the current verification.',staff,'Defer while a one-time verification token is consumed.'],
['Staff/ApplicantScan',['/scan/applicant/{code}'],'page:Staff/ApplicantScan','Applicant QR Lookup','admissions','Use the current scan result and authorized applicant actions. A scan code does not grant additional access.',staff,'Wait until QR capture/lookup task is complete.'],
['Staff/ApplicantActionHub',['/scan/applicant/{code}'],'page:Staff/ApplicantActionHub','Applicant Action Hub','admissions','Use listed workflow destinations authorized for your role. Scanning never executes actions automatically.'],
['Staff/Logs/Index',['/staff/logs'],'page:Staff/Logs/Index','Audit History','setup','Use authorized filters to review recorded institutional activity. This page does not reveal records outside your scope.'],
['Staff/Personnel/Index',['/staff/personnel'],'page:Staff/Personnel/Index','Personnel Directory','setup','Review staff records visible to your authority. Office and rank scope remain server-controlled.'],
['Staff/Personnel/Prepare',['/staff/personnel/prepare'],'page:Staff/Personnel/Prepare','Prepare Staff Access','setup','Review readiness and personnel setup options available to you. This page does not issue credentials.'],
['Staff/Personnel/Create',['/staff/personnel/create'],'page:Staff/Personnel/Create','Create Staff Record','setup','Enter requested staff details and review office and access scope before saving.'],
['Staff/Personnel/Edit',['/staff/personnel/{staff}/edit'],'page:Staff/Personnel/Edit','Edit Staff Record','setup','Change only fields allowed by the visible form; rank and office safeguards remain in force.'],
['Staff/Personnel/Rollover',['/staff/personnel/rollover'],'page:Staff/Personnel/Rollover','Academic Cycle Rollover','setup','Review staff retention and deactivations for the target cycle. Archived accounts preserve past records while revoking current access. Incoming staff can be provisioned with single-use vouchers.'],
['Setup/Index',['/setup'],'setup-readiness-hub','Setup Readiness','setup','Review readiness areas available to your account and open a configuration page for an indicated gap.'],
['Setup/Cycles',['/setup/cycles'],'page:Setup/Cycles','Academic Cycles','setup','Review Academic Years and Semesters and use visible controls to manage cycle records.'],
['Setup/Cycles/Create',['/setup/cycles/create'],'page:Setup/Cycles/Create','Create Academic Cycle','setup','Enter requested Academic Year and Semester details, then review before saving.'],
['Setup/Cycles/Edit',['/setup/cycles/{cycle}/edit'],'page:Setup/Cycles/Edit','Edit Academic Cycle','setup','Review the selected cycle and change only currently available fields.'],
['Setup/Programs',['/setup/programs'],'page:Setup/Programs','Program Catalog','setup','Browse the institution program catalog and open a program for details.'],
['Setup/Programs/Hub',['/setup/programs/{program}/hub'],'page:Setup/Programs/Hub','Program Governance','setup','Review the selected program’s catalog and governance information.'],
['Setup/Departments',['/setup/departments'],'page:Setup/Departments','Departments','setup','Review institution departments and use the visible controls to configure an office location where available. A configured destination is shown only through the authorized location context.'],
['Setup/Quotas',['/setup/quotas'],'page:Setup/Quotas','Program Quotas','admissions','Review cycle and program quota information. Capacity is not an applicant decision.'],
['Setup/ApplicationSuggestions',['/setup/application-suggestions'],'page:Setup/ApplicationSuggestions','Application Suggestions','admissions','Review configured suggestions and their listed scope before an authorized update.'],
['Setup/AiCenter',['/setup/ai-center'],'page:Setup/AiCenter','AI Control Center','setup','Review status and controls presented for your authority. Provider availability grants no permissions.'],
['Setup/Notifications',['/setup/notifications'],'page:Setup/Notifications','Notification Setup','setup','Review notification policy and configuration sections. A configured message is not proof of delivery.'],
['Setup/Notifications/Admissions',['/setup/notifications/admissions'],'page:Setup/Notifications/Admissions','Admissions Notifications','admissions','Review admissions notification settings and recorded delivery history.'],
['Setup/Notifications/Examination',['/setup/notifications/examination'],'page:Setup/Notifications/Examination','Examination Notifications','examinations','Review examination notification settings and recorded delivery history.'],
['Setup/Notifications/Results',['/setup/notifications/results'],'page:Setup/Notifications/Results','Results Notifications','admissions','Review result notification settings; result availability is a separate record.'],
['Setup/Notifications/Occurrence',['/setup/notifications/occurrences/{occurrence}'],'page:Setup/Notifications/Occurrence','Notification Occurrence','setup','Review recorded status and authorized recipient evidence. An attempt is not confirmed delivery.'],
['Setup/Notifications/Templates/Message',['/setup/notifications/{domain}/templates/{slug}','/setup/notifications/{domain}/templates/{slug}/edit'],'page:Setup/Notifications/Templates/Message','Message Template','setup','Review the selected message template and version before editing.'],
['Setup/Notifications/Templates/Studio',['/setup/notifications/admissions/templates/{slug}','/setup/notifications/examination/templates/{slug}','/setup/notifications/results/templates/{slug}'],'page:Setup/Notifications/Templates/Studio','Notification Template Studio','setup','Review template family and preview controls. Preview does not send a message.'],
['Setup/Notifications/Templates/PhysicalDocument',['/setup/notifications/{domain}/templates/{slug}/document/edit'],'page:Setup/Notifications/Templates/PhysicalDocument','Physical Document Template','setup','Review the selected document template and version. Preview does not issue a document.'],
['Setup/OmrTest',['/setup/exam-materials/omr-test'],'page:Setup/OmrTest','OMR Readiness Check','examinations','Review readiness and Test Kit context. A readiness result is not physical qualification.'],
['Setup/BookletsIndex',['/setup/exam-materials/booklets'],'page:Setup/BookletsIndex','Booklets','setup','Browse the booklet inventory and its draft, official, and archived lifecycle counts. Content remains protected.'],
['Setup/Booklets',['/setup/exam-materials/booklets/{booklet}'],'page:Setup/Booklets','Booklet Details','setup','Review the selected booklet’s lifecycle and Test Kit context without exposing questions or answer keys.'],
['Setup/TestKits/Index',['/setup/exam-materials/test-kits'],'exam-materials','Test Kits','setup','Browse Test Kits and select one to review exact setup context.'],
['Setup/TestKits/Create',['/setup/exam-materials/test-kits/create'],'page:Setup/TestKits/Create','Create Test Kit','setup','Enter requested kit details and review selected materials before saving.'],
['Setup/TestKits/Show',['/setup/exam-materials/test-kits/{testKit}'],'page:Setup/TestKits/Show','Test Kit Details','setup','Review selected kit and version history; opening details does not activate it.'],
['Setup/TestKits/TestSetup',['/setup/exam-materials/test-kits/{testKit}/test-setup'],'page:Setup/TestKits/TestSetup','Test Setup','setup','Review selected Test Setup and paper-pair context. Save and Lock follow the visible lifecycle.'],
['Setup/TestInstruments/Index',['/setup/test-instruments'],'page:Setup/TestInstruments/Index','Test Instruments','setup','Browse instrument definitions and inspect subtests and current versions.'],
['Setup/TestInstruments/Create',['/setup/test-instruments/create'],'page:Setup/TestInstruments/Create','Create Test Instrument','setup','Enter requested instrument details; its definition is separate from a kit setup.'],
['Setup/TestInstruments/Show',['/setup/test-instruments/{instrument}'],'page:Setup/TestInstruments/Show','Test Instrument Details','setup','Review instrument version and structure; this does not establish scoring norms.'],
['Setup/TestInstruments/Edit',['/setup/test-instruments/{instrument}/edit'],'page:Setup/TestInstruments/Edit','Edit Test Instrument','setup','Review instrument version and edit only the draft shown.'],
['Setup/Aptitude',['/setup/aptitude'],'page:Setup/Aptitude','Aptitude Areas','setup','Review aptitude-area catalog and available definition controls.'],
['Setup/AptitudeScoring',['/setup/aptitude/{area}/scoring'],'page:Setup/AptitudeScoring','Aptitude Scoring Configuration','setup','Review selected area configuration; this is not an approved norm package.'],
['Setup/ConsultationPolicy',['/setup/consultation-policy'],'page:Setup/ConsultationPolicy','Release Day Policy','consultation','Review Release Day policy for the selected cycle and available controls.'],
['Setup/IntakeFields',['/setup/intake-fields'],'page:Setup/IntakeFields','Intake Fields','admissions','Review configured applicant intake fields and cycle applicability.'],
['Setup/EducationCatalog/Index',['/setup/education-catalogs/{category}'],'page:Setup/EducationCatalog/Index','Education Catalog','setup','Review the authorized schools, strands / tracks, or previous college courses catalog. Aggregate status is shown without exposing row values.'],
['Setup/EducationCatalog/Form',['/setup/education-catalogs/{category}/create','/setup/education-catalogs/{category}/{id}/edit'],'page:Setup/EducationCatalog/Form','Education Catalog Form','setup','Review category-specific fields and server validation before saving. Preview is not committed data.'],
['Setup/Requirements/Index',['/setup/requirements'],'page:Setup/Requirements/Index','Admission Requirements','admissions','Browse configured admission requirements and open one for details.'],
['Setup/Requirements/Create',['/setup/requirements/create'],'page:Setup/Requirements/Create','Create Admission Requirement','admissions','Enter requested requirement details and review track and kind before saving.'],
['Setup/Requirements/Edit',['/setup/requirements/{requirement}/edit'],'page:Setup/Requirements/Edit','Edit Admission Requirement','admissions','Review selected requirement and update fields available to your account.'],
['Setup/Rooms/Index',['/setup/rooms'],'page:Setup/Rooms/Index','Rooms and Spaces','setup','Browse configured rooms. A room is not an applicant destination without an authorized mapping.'],
['Setup/Rooms/Create',['/setup/rooms/create'],'page:Setup/Rooms/Create','Create Room','setup','Enter requested room details; location is not automatically assigned to a department.'],
['Setup/Rooms/Show',['/setup/rooms/{room}'],'page:Setup/Rooms/Show','Room Details','setup','Review configured room information and associated seating controls.'],
['Setup/Rooms/Edit',['/setup/rooms/{room}/edit'],'page:Setup/Rooms/Edit','Edit Room','setup','Review selected room details and make authorized changes.'],
['Setup/SeatingArrangements/Index',['/setup/seating-arrangements'],'page:Setup/SeatingArrangements/Index','Seating Arrangements','examinations','Browse arrangements and inspect configured layouts.'],
['Setup/SeatingArrangements/Create',['/setup/seating-arrangements/create'],'page:Setup/SeatingArrangements/Create','Create Seating Arrangement','examinations','Use form and preview to configure layout; preview is not a live assignment.'],
['Setup/SeatingArrangements/Edit',['/setup/seating-arrangements/{arrangement}/edit'],'page:Setup/SeatingArrangements/Edit','Edit Seating Arrangement','examinations','Review selected layout and preview before saving an authorized draft.'],
['Setup/AdmissionSupport/TabFmStudio',['/setup/admission-support/tabfm'],'admission-support','Admission Decision Support','setup','Review benchmark and analysis provenance. Decision support is advisory; staff review recorded evidence.'],
['Setup/AdmissionSupport/YukeeStudio',['/setup/admission-support/yukee'],'page:Setup/AdmissionSupport/YukeeStudio','Admission Support Studio','setup','Review support configuration; a model output is not an admission decision.'],
['Setup/NormPackages/Index',['/setup/norm-packages'],'setup-norm-packages','Norm Packages','setup','Browse authorized norm packages and review their version and status.'],
['Setup/NormPackages/Create',['/setup/norm-packages/create'],'setup-norm-packages','Create Norm Package','setup','Enter requested package information and review provenance before saving.'],
['Setup/NormPackages/Edit',['/setup/norm-packages/{package}/edit'],'setup-norm-packages','Edit Norm Package','setup','Review selected version and edit available draft fields.'],
['Setup/NormPackages/Show',['/setup/norm-packages/{package}'],'setup-norm-packages','Norm Package Details','setup','Review version and provenance; presence does not prove applicability to a result.'],
['Setup/ResultSheetTemplates/Index',['/setup/result-templates'],'page:Setup/ResultSheetTemplates/Index','Result Sheet Templates','setup','Browse templates and review their current versions and statuses.'],
['Setup/ResultSheetTemplates/Create',['/setup/result-templates/create'],'page:Setup/ResultSheetTemplates/Form','Create Result Sheet Template','setup','Review placeholders and template fields before saving a draft.'],
['Setup/ResultSheetTemplates/Edit',['/setup/result-templates/{resultTemplate}/edit'],'page:Setup/ResultSheetTemplates/Form','Edit Result Sheet Template','setup','Review selected template and version; editing does not issue documents.'],
['Setup/OmrConfiguration/Intake',['/setup/omr/intake'],'page:Setup/OmrConfiguration/Intake','OMR Intake Configuration','setup','Review intake settings and available configuration controls.'],
['Setup/OmrConfiguration/Templates/Index',['/setup/omr/templates'],'page:Setup/OmrConfiguration/Templates/Index','Answer Sheet Templates','setup','Browse answer-sheet templates and review selected version and state.'],
['Setup/OmrConfiguration/Templates/Show',['/setup/omr/templates/{template}'],'page:Setup/OmrConfiguration/Templates/Show','Answer Sheet Template','setup','Review selected template version, status and available actions.'],
['Setup/OmrConfiguration/Templates/Builder',['/setup/omr/templates/builder'],'page:Setup/OmrConfiguration/Templates/Builder','Answer Sheet Template Builder','setup','The legacy Builder route may redirect to the canonical Answer Sheets workspace. If an editor is reached, keep question authoring and verification task-local; preview does not establish physical qualification.',staff,'Wait until active template editing is complete.'],
['Setup/OmrConfiguration/Canonical/Index',['/setup/exam-materials/answer-sheets'],'page:Setup/OmrConfiguration/Canonical/Index','Canonical Templates','setup','Browse canonical template references and review workflow state.'],
['Setup/OmrConfiguration/Canonical/CanonicalWorkflow',['/setup/exam-materials/answer-sheets/{draft}/edit'],'page:Setup/OmrConfiguration/Canonical/CanonicalWorkflow','Canonical Template Workflow','setup','Review selected canonical workflow and version-specific actions.'],
['Setup/OmrConfiguration/Canonical/Import',['/setup/exam-materials/answer-sheets/imports/{operation}'],'page:Setup/OmrConfiguration/Canonical/Import','Canonical Template Import','setup','Review import operation and status; import does not activate or qualify a template.',staff,'Wait until import or review work finishes.'],
['Setup/ReportTemplates/Index',['/setup/report-templates'],'page:Setup/ReportTemplates/Index','Report Templates','setup','Browse available report-template surfaces and their configuration.'],
['Setup/ReportTemplates/Surface',['/setup/report-templates/{surface}'],'page:Setup/ReportTemplates/Surface','Report Template Surface','setup','Review selected report surface and templates; preview is not issuance.'],
['Setup/ReportTemplates/Create',['/setup/report-templates/{surface}/create'],'page:Setup/ReportTemplates/Create','Create Report Template','setup','Use visible field policy and form to prepare a draft.'],
['Setup/ReportTemplates/Edit',['/setup/report-templates/{surface}/{template}/edit'],'page:Setup/ReportTemplates/Edit','Edit Report Template','setup','Review selected template and field policy before authorized change.'],
['Setup/Institution/Index',['/setup/institution'],'page:Setup/Institution/Index','Institution Profile','setup','Review institution details and profile controls currently available.'],
['Communications/Index',['/communications'],'page:Communications/Index','Announcements','setup','Browse announcement records and available create, edit or publication controls. Draft is not published.'],
['Communications/Create',['/communications/create'],'page:Communications/Create','Create Announcement','setup','Enter requested content and audience, then review before saving.'],
['Communications/Edit',['/communications/{announcement}/edit'],'page:Communications/Edit','Edit Announcement','setup','Review announcement state and change only fields enabled in the form.'],
['Communications/Policies/Index',['/communications/policies/public'],'page:Communications/Policies/Index','Public Policies','setup','Browse policy records and publication states within your scope.'],
['Communications/Policies/Create',['/communications/policies/public/create'],'page:Communications/Policies/Create','Create Public Policy','setup','Enter policy content and publication details requested, then review before saving.'],
['Communications/Policies/Edit',['/communications/policies/public/{policy}/edit'],'page:Communications/Policies/Edit','Edit Public Policy','setup','Review selected policy and publication state before authorized change.'],
['Communications/Homepage/Index',['/communications/homepage'],'page:Communications/Homepage/Index','Homepage Content','setup','Review current homepage content and editing controls. Preview does not publish changes.'],
['Knowledge/Index',['/communications/faqs','/communications/policies/internal'],'xiam-knowledge','FAQs and Internal Procedures','setup','Browse only content in the selected workspace and your authorized office scope.'],
['Knowledge/Create',['/communications/faqs/create','/communications/faqs/{source}/edit','/communications/policies/internal/create'],'page:Knowledge/Create','Author Content','setup','Review content in its selected workspace. Saving does not bypass independent review or publication authority.'],
['Knowledge/Show',['/communications/faqs/{source}','/communications/policies/internal/{source}'],'page:Knowledge/Show','Content Details','setup','Review source metadata and available controls. Extracted material is not necessarily approved for every audience.'],
['Admission/Index',['/admissions'],'page:Admission/Index','Admission Review Queue','admissions','Review records and filters available within authority. Open a record for its scoped checklist and review state.'],
['Admission/Show',['/admissions/{attempt}'],'page:Admission/Show','Admission Record','admissions','Review the authorized applicant record and document checklist. Explicit Registrar instructions determine required follow-up.'],
['Admission/Create',['/admissions/create'],'page:Admission/Create','Create Admission Record','admissions','Use visible intake fields and validation feedback, then review before saving.'],
['Admission/Edit',['/admissions/{attempt}/edit'],'page:Admission/Edit','Edit Admission Record','admissions','Review selected record and change only fields enabled for your authority.'],
['Admission/ApplicantAdmissionSupport',['/admissions/support/{attempt}'],'page:Admission/ApplicantAdmissionSupport','Applicant Admission Support','admissions','Review support information and visible controls. Private notes and protected assessment details are not guide content.'],
['Admission/Inquiries/Index',['/communications/messages'],'page:Admission/Inquiries/Index','Messages','admissions','Use the collections available to your role: applicant inquiries, office coordination, academic case discussions and program governance. Each keeps separate participants and permissions. Messages do not change admission or academic decisions.'],
['Admission/Inquiries/Show',['/admission/inquiries/{inquiry}'],'page:Admission/Inquiries/Show','Office Inquiry Thread','admissions','Review authorized thread history and reply controls. Avoid credentials and unrelated sensitive data.'],
['Registrar/EnrollmentEligibility',['/registrar/enrollment-eligibility'],'enrollment-eligibility','Admission Clearance','admissions','Review prerequisites, document checks and recorded state. Confirm Admission Clearance is the final NEXIAM action; external enrollment is not tracked.'],
['ProgramHead/Index',['/staff/programs'],'program-head-overview','Assigned Programs','admissions','Review programs within assigned academic scope and open one for its authorized dashboard.'],
['ProgramHead/ProgramShow',['/staff/programs/{program}'],'program-head-overview','Program Dashboard','admissions','Review authorized applicant and quota summaries. Raw answer sheets and protected scoring material are unavailable through this guide.'],
['ProgramHead/ApplicantShow',['/staff/programs/{program}/applicants/{attempt}'],'page:ProgramHead/ApplicantShow','Program Applicant Record','admissions','Review scoped Tier A/Tier B applicant status and authorized actions. Protected scores and personal fields are not spotlighted.'],
['Import/Review',['/imports/{batch}/review'],'page:Import/Review','Import Batch Review','admissions','Review staged batch rows and approval status within your role scope without highlighting individual applicant rows.'],
['Examination/Index',['/exams/sessions'],'exam-sessions','Exam Session Planning','examinations','Review the sessions and status information returned for the current filters. Session assignments and publication follow each session’s actual state.'],
['Examination/Create',['/exams/sessions/create'],'page:Examination/Create','Create Exam Session','examinations','Enter session details and review cycle, room and seating selections before saving.'],
['Examination/Edit',['/exams/sessions/{session}/edit'],'page:Examination/Edit','Edit Exam Session','examinations','Review selected session and assignments before available edits.'],
['Examination/Show',['/exams/sessions/{session}'],'exam-session-detail','Exam Session Details','examinations','Review the selected session and current roster. Actions depend on the session’s actual state.'],
['Examination/Waitlist',['/exams/sessions/waitlist'],'exam-waitlist','Exam Waitlist','examinations','Review the current waitlist projection and filters. A listed applicant is not assigned until an authorized assignment is confirmed.'],
['Examination/BulkCreate',['/exams/sessions/bulk-create'],'exam-session-bulk-create','Bulk Create Exam Sessions','examinations','Review available cycle, room, and Test Kit inputs and the generated preview before creating sessions.'],
['Examination/MonitoringIndex',['/exams/monitoring'],'exam-monitoring','Exam Monitoring','examinations','Review displayed session activity and attendance evidence. Monitoring does not replace Test Administrator live-conduct procedure.'],
['Examination/Monitoring',['/exams/sessions/{session}/monitoring'],'exam-monitoring','Live Exam Monitoring','examinations','Use current attendance and session controls as part of active Test Administrator procedure.',staff,'Defer autoplay during live examination conduct.'],
['Examination/DirectAssessment/Create',['/exams/direct-assessment'],'page:Examination/DirectAssessment/Create','Direct Assessment Session','examinations','Review available cycle and session options and use displayed configuration controls.'],
['Assessment/Grading',['/grading'],'assessment-grading-dashboard','Scoring Dashboard','examinations','Review scoring sessions and status. Open a session to enter or review data only when authorized.'],
['Assessment/GradingSession',['/grading/sessions/{session}'],'page:Assessment/GradingSession','Scoring Session','examinations','Review session and scoring lifecycle. Finalized or frozen values remain protected by session state.'],
['Assessment/GradingScoreInput',['/grading/sessions/{gradingSession}/attempts/{attempt}','/scoring/sessions/{examSession}/attempts/{attempt}'],'page:Assessment/GradingScoreInput','Score Entry','examinations','Use visible score-entry fields and validation. Review before saving; locked values remain protected.',staff,'Defer autoplay during score entry or finalization.'],
['Assessment/Omr/Capture',['/scoring/omr/capture'],'assessment-omr-camera-scanner','OMR Capture','examinations','Follow capture and recovery instructions displayed. The guide never authorizes capture or bypasses evidence checks.',staff,'Do not autoplay during camera, capture or review.'],
['Assessment/Omr/Scanner',['/scoring/omr'],'assessment-omr-camera-scanner','OMR Scanner','examinations','Use displayed capture and recovery controls. Identity and recovery follow scanner evidence rules.',staff,'Do not autoplay during capture or recovery.'],
['Assessment/Omr/CameraSensor',['/grading/omr/sensor'],'page:Assessment/Omr/CameraSensor','Camera Pairing','examinations','Follow on-screen pairing state. Pairing codes and connection details are never repeated.',staff,'Defer while pairing or camera connection is active.'],
['Release/PrintBatch',['/release/print/sessions/{examSession}','/release/print/batches/{gradingSession}'],'page:Release/PrintBatch','Print Result Batch','admissions','Review the print-job status and each physical print-confirmation step. Generating a PDF is not proof that it was physically printed or handed over. This walkthrough will not start a print job or mark items printed.',staff,'Wait until print/receipt task completes.'],
['Release/ResultSheet',['/release/print/sessions/{examSession}/applicants/{attempt}','/release/print/batches/{gradingSession}/applicants/{attempt}'],'page:Release/ResultSheet','Result Sheet','admissions','Review the authorized result preview and issuance state. This walkthrough does not print, issue, deliver, or hand over any document.',staff,'Defer during result review or printing.'],
['Release/ResultSheetBulk',['/release/print/sessions/{examSession}/preview','/release/print/batches/{gradingSession}/preview'],'page:Release/ResultSheetBulk','Bulk Result Sheets','admissions','Review the selected batch and previews before an available print action. This walkthrough does not submit a print job or confirm physical printing.',staff,'Defer during bulk printing.'],
['Consultation/ConsultationSessions',['/consultation/sessions'],'consultation-scheduling','Release Day Scheduling','consultation','Review sessions, capacity and available scheduling controls. Appointment status follows current session record.'],
['Consultation/Dashboard',['/consultation','/day-of-release'],'consultation-hub','Consultation Hub','consultation','Review Release Day consultations, pending advising queues, and scheduled sessions available to your role.'],
['Consultation/CmiPreparation',['/consultation/sessions/{session}/cmi-preparation'],'consultation-cmi-preparation','CMI Preparation','consultation','Review student-course pairs assigned in this session and preview selections before submitting preparation work.',staff,'Wait until active preparation or review tasks finish.'],
['Import/Index',['/imports'],'data-ingestion','Data Import','admissions','Upload, validate, and review staged import files using the inline walkthrough below; batch commits remain explicitly user-driven.'],
['Consultation/ConsultationSessionCreate',['/consultation/sessions/create'],'page:Consultation/ConsultationSessionCreate','Create Release Day Session','consultation','Enter requested session details and review cycle, venue and capacity before saving.'],
['Consultation/ConsultationSessionEdit',['/consultation/sessions/{session}/edit'],'page:Consultation/ConsultationSessionEdit','Edit Release Day Session','consultation','Review selected session state and assignments before available controls.'],
['Consultation/ConsultationSessionShow',['/consultation/sessions/{session}'],'page:Consultation/ConsultationSessionShow','Release Day Session','consultation','Review session and applicant assignments visible within your authority.'],
['Consultation/Waitlist',['/consultation/sessions/waitlist'],'page:Consultation/Waitlist','Release Day Waitlist','consultation','Review eligible applicants and filters. A waitlist entry is not a confirmed appointment.'],
['Consultation/OnlineEncounter',['/consultation/encounters/{encounter}'],'page:Consultation/OnlineEncounter','Online Encounter','consultation','Follow on-screen encounter controls. This guide does not expose tokens or interrupt a consultation.',staff,'Do not autoplay during a live encounter.'],
['Release/Index',['/release'],'release-batch-releasing','Result Release Workspace','admissions','Review readiness and available result-release operations. Preparation, release and printing are distinct states.'],
['Reports/Index',['/reports'],'page:Reports/Index','Reports','setup','Review reports and filters available to your account. Aggregates remain within authorized scope.'],
['Notifications/Index',['/notifications'],'page:Notifications/Index','Notifications','setup','Review notifications addressed to your account and follow links to current pages.'],
['Home',['/'],'page:Home','Welcome to ISPSC Tagudin','applicant','Explore degree programs, admissions timelines, FAQs, and your portal path at ISPSC Tagudin Campus.'],
['Public/Faqs',['/faqs'],'page:Public/Faqs','Frequently Asked Questions','setup','Browse published answers and use category or office filters.'],
['Public/PrivacyPolicy',['/policies/privacy'],'page:Public/PrivacyPolicy','Privacy Policy','setup','Review the institution’s published privacy notice and current version details.'],
['Public/Policy',['/policies/{policy}'],'page:Public/Policy','Public Policy','setup','Review published policy content and current effective details.'],
['Public/Policies',['/policies'],'page:Public/Policies','Institution Policies','setup','Browse policies currently published for public access.'],
['Public/ProgramPolicies',['/programs/{code}/policies'],'page:Public/ProgramPolicies','Program Policies','setup','Review policies published for this program; these may differ from institution-wide policies.'],
['Public/Announcements',['/announcements','/programs/{code}/announcements'],'page:Public/Announcements','Announcements','setup','Browse published announcements and use filters or pagination.'],
['Public/Announcement',['/announcements/{announcement}'],'page:Public/Announcement','Announcement','setup','Review the published announcement and linked public information.'],
['Public/Program',['/programs/{code}'],'page:Public/Program','Program Information','setup','Review program information and public profile. Contact the listed office with questions not answered here.'],
['Foundation/DemoGuide',['/demo'],'page:Foundation/DemoGuide','Demonstration Guide','setup','Use demonstration materials for the bounded workflow; demo content is not a live admission decision.',staff,'Defer while a demo action or viewer task is active.'],
['Foundation/ResearchSessionGuide',['/demo/research','/demo/research/instruments/{role}'],'page:Foundation/ResearchSessionGuide','Research Session Guide','setup','Review selected participant instructions and stay within the named evaluation task.'],
['Foundation/ResearchFacilitatorGuide',['/demo/research/facilitator'],'page:Foundation/ResearchFacilitatorGuide','Research Facilitator Guide','setup','Review facilitator instructions and use controls shown for the research session.',staff,'Defer during active facilitation.'],
['Foundation/Glossary',['/glossary'],'page:Foundation/Glossary','Glossary','setup','Review current terminology and follow source references where available.'],
['Foundation/Status',['/status'],'page:Foundation/Status','Project Status','setup','Review displayed project status; it is not operational readiness authorization.'],
['Foundation/PracticePreparation',['/practice/preparation'],'page:Foundation/PracticePreparation','Practice Preparation','setup','Review isolated practice preparation state and visible controls.',staff,'Defer during preparation or preview.'],
['UiKit/Gallery',['/ui-kit'],'page:UiKit/Gallery','UI Kit Gallery','setup','Browse component examples and controls in this local interface gallery.'],
['Setup/ProgramPublicDetails',['/setup/programs/{program}/public-details'],'page:Setup/ProgramPublicDetails','Program Public Details','setup','Review the selected program public profile fields and edit only information available in this editor.'],
['Setup/ProgramPublicDetailsPreview',['/setup/programs/{program}/public-details/preview'],'page:Setup/ProgramPublicDetailsPreview','Program Profile Preview','setup','Review the public-facing profile preview; preview does not publish changes.'],
];

const existingFactories: Record<string, () => TourDefinition> = {
    ...publicAndIdentityGuideFactories,
    'applicant-access-key-safety': applicantAccessKeySafetyTour,
    'applicant-apply-guide': applicantApplyGuideTour,
    'applicant-program-choice': applicantProgramChoiceTour,
    'applicant-qr': applicantQrTour,
    'assessment-grading-dashboard': assessmentGradingDashboardTour,
    'assessment-omr-camera-scanner': assessmentOmrCameraScannerTour,
    'consultation-hub': consultationHubTour,
    'consultation-scheduling': consultationSchedulingTour,
    'data-ingestion': dataIngestionTour,
    'exam-sessions': examSessionsTour,
    'exam-session-detail': () => buildExamSessionDetailGuide({ assignedCount: 0, canPublish: false }),
    'exam-waitlist': () => buildExamWaitlistGuide({ visibleCount: 0, canManage: false }),
    'exam-session-bulk-create': () => buildExamBulkCreateGuide({ cycleCount: 0, roomCount: 0, testKitCount: 0, defaultCycleAvailable: false }),
    'release-batch-releasing': releaseBatchReleasingTour,
    'staff-operations-dashboard': staffOperationsDashboardTour,
    'xiam-knowledge': xiamKnowledgeTour,
};

const coverage: readonly PageGuideCoverageEntry[] = pages.map(([componentName, routePatterns, tourKey, _title, _domain, _text, _persona, reason]) => {
    const isPublic = componentName === 'Home' || componentName.startsWith('Public/');
    return {
        componentName,
        routePatterns,
        tourKey,
        status: isPublic ? 'excluded' : reason ? 'deferred' : 'covered',
        ...(isPublic ? { reason: 'Public visitors browse published content without automatic guides or floating launchers.' } : reason ? { reason } : {}),
    };
});

export const PAGE_GUIDE_COVERAGE = coverage;

export function getPageGuideCoverage(componentName: string, url: string): PageGuideCoverageEntry | undefined {
    const entry = coverage.find((item) => item.componentName === componentName);
    if (!entry) return undefined;
    if (componentName === 'Setup/EducationCatalog/Index' || componentName === 'Setup/EducationCatalog/Form') {
        let pathname: string;
        try {
            pathname = new URL(url, 'http://localhost').pathname;
        } catch {
            return undefined;
        }
        const segments = pathname.split('/').filter(Boolean);
        const category = segments[2];
        if (!['schools', 'strands', 'previous_courses'].includes(category ?? '')) return undefined;

        const page = componentName === 'Setup/EducationCatalog/Index'
            ? 'Index'
            : segments[3] === 'create'
                ? 'Create'
                : segments[4] === 'edit'
                    ? 'Edit'
                    : null;
        if (!page) return undefined;

        const routePattern = page === 'Index'
            ? `/setup/education-catalogs/${category}`
            : page === 'Create'
                ? `/setup/education-catalogs/${category}/create`
                : `/setup/education-catalogs/${category}/{id}/edit`;
        return {
            ...entry,
            tourKey: `page:Setup/EducationCatalog/${category}/${page}`,
            progressKey: `page:Setup/EducationCatalog/${category}/${page}`,
            routePatterns: [routePattern],
        };
    }
    const workspace = communicationsWorkspace(componentName, url);
    if (!workspace) return entry;
    if (workspace === 'faqs') return {
        ...entry,
        tourKey: componentName === 'Knowledge/Index' ? 'xiam-knowledge-governance' : `page:${componentName}`,
        routePatterns: entry.routePatterns.filter((route) => route.startsWith('/communications/faqs')),
    };
    return {
        ...entry,
        tourKey: `page:Knowledge/Internal/${componentName.split('/')[1]}`,
        progressKey: `page:Knowledge/Internal/${componentName.split('/')[1]}`,
        routePatterns: entry.routePatterns.filter((route) => route.startsWith('/communications/policies/internal')),
    };
}


function outcomeGuide(id: string, title: string, steps: readonly TourStep[]): TourDefinition {
    return {
        id,
        revision: 1,
        title: `${title} Guide`,
        domain: 'applicant',
        persona: applicant,
        start: steps[0]?.id ?? 'overview',
        steps,
    };
}

function resolveApplicantOutcomeGuide(componentName: string, props: unknown): TourDefinition | undefined {
    if (props === null || typeof props !== 'object' || Array.isArray(props)) return undefined;
    if (componentName === 'Applicant/AccessHistory') {
        const data = props as {
            events?: { total?: number; data?: unknown[] };
            filters?: { search?: string; category?: string; actor_office?: string; sort?: string };
        };
        return resolveApplicantAccessHistoryGuide({
            hasHistory: (data.events?.total ?? 0) > 0,
            hasVisibleResults: Boolean(data.events?.data?.length),
            filters: {
                search: data.filters?.search ?? '',
                category: data.filters?.category ?? 'all',
                actor_office: data.filters?.actor_office ?? 'all',
                sort: data.filters?.sort ?? 'newest',
            },
        });
    }
    if (componentName === 'Applicant/ProgramChoice' && (!('page_state' in props) || props.page_state !== 'ready')) {
        const guide = outcomeGuide('applicant-program-choice', 'Your program plans', [{
            id: 'unavailable', title: 'Program choice unavailable',
            text: 'No program action is offered in this view. Follow the current instructions or return to Home.',
            advance: { kind: 'next', destination: complete },
        }]);
        return { ...guide, revision: 5 };
    }
    if (componentName === 'Applicant/Portal') {
        const data = props as { page_state?: string; notices?: { archived?: unknown; dismissed?: unknown }; pipeline?: unknown[] };
        const isEmpty = data.page_state === 'empty';
        const isArchived = Boolean(data.notices?.archived);
        const isDismissed = Boolean(data.notices?.dismissed);
        return applicantPortalTour({
            isEmpty, isArchived, isDismissed,
            hasJourney: !isEmpty && !isArchived && !isDismissed && Boolean(data.pipeline?.length),
            showToolDiscovery: true,
        });
    }
    if (componentName === 'Applicant/Correction') {
        return buildApplicantCorrectionGuide(props as ApplicantCorrectionGuideProps);
    }
    if (componentName === 'Applicant/Inquiries/Index') {
        return buildApplicantInquiriesIndexGuide(props as ApplicantInquiriesIndexGuideProps);
    }
    if (componentName === 'Applicant/Inquiries/Show') {
        return buildApplicantInquiryShowGuide(props as ApplicantInquiryShowGuideProps);
    }
    if (componentName === 'Applicant/AdmissionSupport') {
        return buildApplicantMessagesGuide(props as ApplicantMessagesGuideProps);
    }
    if (componentName === 'Applicant/Results') {
        return buildApplicantResultsGuide(props as ApplicantResultsGuideProps);
    }
    if (componentName === 'Applicant/ReleaseDay') {
        return buildApplicantReleaseDayGuide(props as ApplicantReleaseDayGuideProps);
    }
    if (componentName === 'Applicant/AdmissionClearance') {
        return buildApplicantAdmissionClearanceGuide(props as ApplicantClearanceGuideProps);
    }
    if (componentName === 'Applicant/ExamScoring') {
        return buildApplicantExamScoringGuide(props as ApplicantExamScoringGuideProps);
    }
    if (componentName === 'Applicant/ExamDay') {
        return buildApplicantExamDayGuide(props as ApplicantExamDayGuideProps);
    }
    if (componentName === 'Admission/OpeningAlert') {
        return buildOpeningAlertGuide(props as OpeningAlertGuideProps);
    }
    if (componentName === 'Admission/DocumentReferenceSample') {
        return buildDocumentReferenceSampleGuide();
    }

    return undefined;
}

function resolveAdmissionPageGuide(componentName: string, props: unknown): TourDefinition | undefined {
    const data = (props && typeof props === 'object' ? props : {}) as {
        page_state?: unknown;
        is_dirty?: unknown;
    };
    const pageState = typeof data.page_state === 'string' ? data.page_state : undefined;
    const isDirty = data.is_dirty === true;
    if (componentName === 'Admission/Index') return buildAdmissionIndexGuide({ pageState });
    if (componentName === 'Admission/Show') return buildAdmissionShowGuide({ pageState });
    if (componentName === 'Admission/Create') return buildAdmissionCreateGuide({ pageState, isDirty });
    if (componentName === 'Admission/Edit') return buildAdmissionEditGuide({ pageState, isDirty });
    return undefined;
}
const EDUCATION_CATALOG_CATEGORIES = ['schools', 'strands', 'previous_courses'] as const;

function resolveEducationCatalogCategory(
    componentName: string,
    url: string,
    projectedCategory: unknown,
): typeof EDUCATION_CATALOG_CATEGORIES[number] {
    const routeKey = getPageGuideCoverage(componentName, url)?.tourKey;
    const routeCategory = routeKey?.split('/')[2];

    return EDUCATION_CATALOG_CATEGORIES.find((category) => category === routeCategory)
        ?? EDUCATION_CATALOG_CATEGORIES.find((category) => category === projectedCategory)
        ?? 'schools';
}

export function resolvePageGuide(componentName: string, _url: string, props: unknown, contextOverride?: unknown): TourDefinition | undefined {
    const entry = getPageGuideCoverage(componentName, _url);
    if (!entry) return undefined;
    const admissionGuide = resolveAdmissionPageGuide(componentName, props);
    if (admissionGuide) return admissionGuide;
    if (componentName === 'Admission/Apply') {
        return applicantApplyGuideTour(buildApplicantApplyTourContext(props));
    }
    if (componentName === 'Applicant/MyApplication') {
        const data = props as {
            application?: {
                needs_correction?: boolean;
                correction_href?: string;
                preferences?: unknown[];
                exam_scheduling_requires_acceptance?: boolean;
            } | null;
            document_checklist?: unknown;
        } | null;
        const application = data?.application;
        return applicantMyApplicationTour(application ? {
            needsCorrection: application.needs_correction === true,
            hasCorrectionLink: application.needs_correction === true && Boolean(application.correction_href),
            hasPreferences: Boolean(application.preferences?.length),
            hasDocumentChecklist: data?.document_checklist != null,
            examSchedulingRequiresAcceptance: application.exam_scheduling_requires_acceptance !== false,
        } : null);
    }
    if (componentName === 'Applicant/ReleaseSchedule') {
        const data = props as {
            page_state?: string;
            attempt?: { id?: number; advised?: boolean };
            assignment?: { status?: string; session?: { id?: number } | null } | null;
            sessions?: unknown[];
        } | null;
        return applicantConsultationTour(data ? {
            entityKey: String(data.attempt?.id ?? 'anonymous'),
            safetyKey: `${data.page_state ?? 'unknown'}:${data.assignment?.status ?? 'none'}`,
            freshness: 'current',
            pageState: data.page_state ?? 'unknown',
            isAdvised: data.attempt?.advised === true,
            hasAppointment: Boolean(data.assignment?.session),
            openSlotsCount: data.sessions?.length ?? 0,
        } : undefined);
    }
    if (componentName === 'Applicant/Schedule') {
        return applicantExamScheduleTour(buildApplicantScheduleTourContext(
            (props ?? {}) as Parameters<typeof buildApplicantScheduleTourContext>[0],
        ));
    }
    if (componentName === 'Setup/Index') {
        const readiness = (props as { readiness?: {
            total?: number;
            passed?: number;
            groups?: { categories?: { label?: string; checks?: { passed?: boolean }[] }[] }[];
        } } | null)?.readiness;
        const totalCount = readiness?.total;
        const passedCount = readiness?.passed;
        return setupReadinessHubTour(typeof totalCount === 'number' && typeof passedCount === 'number'
            ? {
                totalCount,
                passedCount,
                isFullyReady: totalCount > 0 && passedCount === totalCount,
                firstFailingCategoryTitle: readiness?.groups
                    ?.flatMap((group) => group.categories ?? [])
                    .find((category) => category.checks?.some((check) => check.passed === false))?.label,
            }
            : undefined);
    }
    if (componentName === 'Setup/TestKits/Index') {
        const kits = (props as { test_kits?: unknown[] } | null)?.test_kits;
        return examMaterialsTour(undefined, Array.isArray(kits) ? kits.length : undefined);
    }
    const context = contextOverride as Record<string, unknown> | undefined;
    if (componentName === 'Setup/Rooms/Index') {
        const data = (props ?? {}) as NonNullable<Parameters<typeof buildSetupRoomsGuide>[0]>;
        const pageContext = (context ?? {}) as Partial<NonNullable<Parameters<typeof buildSetupRoomsGuide>[0]>>;
        return buildSetupRoomsGuide({ ...data, ...pageContext });
    }
    if (componentName === 'Setup/Departments') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            departments?: unknown[];
        };
        return resolveSetupDepartmentsGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            departmentCount: Number(context?.departmentCount ?? data.departments?.length ?? 0),
        });
    }
    if (componentName === 'Setup/Programs') {
        const data = (props ?? {}) as { programs?: { is_active?: boolean }[] };
        return resolveProgramCatalogGuide({
            programs: Array.isArray(data.programs) ? data.programs : [],
        });
    }
    if (componentName === 'Setup/Programs/Hub') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            selected_cycle_id?: number | string | null;
            can_manage_quota?: boolean;
            announcements?: unknown[] | { data?: unknown[] };
            policies?: unknown[] | { data?: unknown[] };
            benchmarks?: { available?: boolean } | null;
        };
        let queryTab: string | null = null;
        try {
            queryTab = new URL(_url, 'http://localhost').searchParams.get('tab');
        } catch {
            queryTab = null;
        }
        const validTabs: readonly SetupProgramHubTab[] = [
            'overview',
            'quotas',
            'announcements',
            'policies',
            'benchmarks',
        ];
        const activeTab = validTabs.find((tab) => tab === context?.activeTab)
            ?? validTabs.find((tab) => tab === queryTab);
        const announcements = data.announcements;
        const policies = data.policies;
        return resolveSetupProgramHubGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            activeTab,
            selectedCycle: typeof context?.selectedCycle === 'boolean' ? context.selectedCycle : data.selected_cycle_id != null,
            canManageQuota: typeof context?.canManageQuota === 'boolean' ? context.canManageQuota : data.can_manage_quota === true,
            announcementCount: Number(context?.announcementCount ?? (Array.isArray(announcements) ? announcements.length : announcements?.data?.length ?? 0)),
            policyCount: Number(context?.policyCount ?? (Array.isArray(policies) ? policies.length : policies?.data?.length ?? 0)),
            benchmarkAvailable: typeof context?.benchmarkAvailable === 'boolean' ? context.benchmarkAvailable : data.benchmarks?.available === true,
        });
    }
    if (componentName === 'Setup/ProgramPublicDetails') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            revision?: number | string;
            published_revision?: number | string | null;
            canPublish?: boolean;
            can_publish?: boolean;
        };
        const publishedRevision = typeof context?.publishedRevision === 'number' || context?.publishedRevision === null
            ? context.publishedRevision
            : data.published_revision;
        return resolveSetupPublicDetailsGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            revision: Number(context?.revision ?? data.revision ?? 0),
            publishedRevision: publishedRevision == null ? null : Number(publishedRevision),
            canPublish: typeof context?.canPublish === 'boolean' ? context.canPublish : data.canPublish === true || data.can_publish === true,
        });
    }
    if (componentName === 'Setup/ProgramPublicDetailsPreview') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            revision?: number | string;
            published_revision?: number | string | null;
        };
        const publishedRevision = typeof context?.publishedRevision === 'number' || context?.publishedRevision === null
            ? context.publishedRevision
            : data.published_revision;
        return resolveSetupPublicDetailsPreviewGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            revision: Number(context?.revision ?? data.revision ?? 0),
            publishedRevision: publishedRevision == null ? null : Number(publishedRevision),
        });
    }
    if (componentName === 'Setup/EducationCatalog/Index') {
        const data = (props ?? {}) as {
            category?: string;
            entries?: unknown[];
            pagination?: { total?: number };
            can_manage?: boolean;
            auth?: { user?: { capabilities?: string[] } };
        };
        const category = resolveEducationCatalogCategory(componentName, _url, data.category);
        const capabilities = data.auth?.user?.capabilities;
        const enabled = typeof context?.enabled === 'boolean'
            ? context.enabled
            : typeof data.can_manage === 'boolean'
                ? data.can_manage
                : Array.isArray(capabilities)
                    ? capabilities.includes('setup.education_catalogs.manage')
                    : true;
        return resolveEducationCatalogIndexGuide({
            category,
            entryCount: Number(context?.entryCount ?? data.pagination?.total ?? data.entries?.length ?? 0),
            enabled,
            previewing: context?.previewing === true,
            importBusy: context?.importBusy === true,
            modalOpen: context?.modalOpen === true,
        });
    }
    if (componentName === 'Setup/EducationCatalog/Form') {
        const data = (props ?? {}) as {
            category?: string;
            entry?: unknown;
            can_manage?: boolean;
            auth?: { user?: { capabilities?: string[] } };
        };
        const category = resolveEducationCatalogCategory(componentName, _url, data.category);
        const capabilities = data.auth?.user?.capabilities;
        const enabled = typeof context?.enabled === 'boolean'
            ? context.enabled
            : typeof data.can_manage === 'boolean'
                ? data.can_manage
                : Array.isArray(capabilities)
                    ? capabilities.includes('setup.education_catalogs.manage')
                    : true;
        return resolveEducationCatalogFormGuide({
            category,
            editing: context?.editing === true || data.entry != null,
            changed: context?.changed === true,
            enabled,
        });
    }
    if (componentName === 'Setup/Rooms/Show') {
        return buildSetupRoomShowGuide(props as Parameters<typeof buildSetupRoomShowGuide>[0]);
    }
    if (componentName === 'Setup/Rooms/Create') {
        return buildSetupRoomCreateGuide();
    }
    if (componentName === 'Setup/Rooms/Edit') {
        return buildSetupRoomEditGuide();
    }
    if (componentName === 'Setup/SeatingArrangements/Index') {
        const data = (props ?? {}) as NonNullable<Parameters<typeof buildSetupSeatingArrangementsGuide>[0]>;
        const pageContext = (context ?? {}) as Partial<NonNullable<Parameters<typeof buildSetupSeatingArrangementsGuide>[0]>>;
        return buildSetupSeatingArrangementsGuide({ ...data, ...pageContext });
    }
    if (componentName === 'Setup/SeatingArrangements/Create' || componentName === 'Setup/SeatingArrangements/Edit') {
        return buildSetupSeatingArrangementFormGuide(
            componentName.endsWith('/Edit') ? 'edit' : 'create',
            props as Parameters<typeof buildSetupSeatingArrangementFormGuide>[1],
        );
    }
    if (componentName === 'Setup/TestKits/Create') {
        return setupTestKitLifecycleTour('create');
    }
    if (componentName === 'Setup/TestKits/Show') {
        const data = (props ?? {}) as {
            test_kit?: { code?: string };
            test_kit_version?: { version_number?: number | string; version?: number | string } | null;
        };
        return setupTestKitLifecycleTour('show', {
            kitCode: data.test_kit?.code,
            version: data.test_kit_version?.version_number ?? data.test_kit_version?.version,
        });
    }
    if (componentName === 'Setup/TestKits/TestSetup') {
        const data = (props ?? {}) as {
            test_kit?: { code?: string };
            test_setup?: { version?: number | string; version_number?: number | string } | null;
        };
        return setupTestKitLifecycleTour('test-setup', {
            kitCode: data.test_kit?.code,
            version: data.test_setup?.version ?? data.test_setup?.version_number,
        });
    }
    if (componentName.startsWith('Setup/TestInstruments/')) {
        const data = (props ?? {}) as {
            page_state?: string;
            instruments?: { status?: string }[];
            instrument?: {
                draft_version?: unknown;
                current_approved_version?: unknown;
                locked?: boolean;
            };
            version?: { locked?: boolean; status?: string };
            dirty?: boolean;
            locked?: boolean;
        };
        const page = componentName.endsWith('/Index')
            ? 'index'
            : componentName.endsWith('/Create')
                ? 'create'
                : componentName.endsWith('/Edit')
                    ? 'edit'
                    : 'show';
        return buildSetupTestInstrumentsGuide({
            page,
            instruments: data.instruments,
            pageState: data.page_state,
            hasDraft: Boolean(data.instrument?.draft_version),
            hasApprovedVersion: Boolean(data.instrument?.current_approved_version),
            dirty: context?.dirty === true || data.dirty === true,
            locked: context?.locked === true || data.locked === true || data.instrument?.locked === true || data.version?.locked === true,
        });
    }
    if (componentName.startsWith('Setup/NormPackages/')) {
        const data = (props ?? {}) as {
            page_state?: string;
            norm_packages?: { id?: number | string; status?: string }[];
            norm_package?: { id?: number | string; status?: string; is_synthetic?: boolean; is_successor?: boolean };
            package?: { id?: number | string; status?: string; is_synthetic?: boolean; is_successor?: boolean };
            version?: { status?: string; is_successor?: boolean };
            is_successor?: boolean;
            is_synthetic?: boolean;
            editor_dirty?: boolean;
            dialog_open?: boolean;
        };
        const page = componentName.endsWith('/Index')
            ? 'index'
            : componentName.endsWith('/Show')
                ? 'show'
                : componentName.endsWith('/Create')
                    ? 'create'
                    : 'edit';
        const pkg = data.norm_package ?? data.package;
        const packageStatus =
            pkg?.status === 'draft' ||
            pkg?.status === 'approved' ||
            pkg?.status === 'retired'
                ? pkg.status
                : undefined;
        const versionStatus =
            data.version?.status === 'draft' ||
            data.version?.status === 'approved' ||
            data.version?.status === 'retired'
                ? data.version.status
                : undefined;
        const state = data.page_state === 'empty' ? 'empty' : 'ready';
        return setupNormPackagesTour({
            entityKey: String(pkg?.id ?? data.norm_packages?.length ?? 'catalog'),
            safetyKey: `${page}:${pkg?.status ?? ''}:${versionStatus ?? ''}:${data.is_successor === true || data.version?.is_successor === true}`,
            freshness: data.page_state === 'loading' ? 'loading' : data.page_state === 'error' ? 'error' : 'current',
            page,
            pageState: page === 'index' ? state : undefined,
            packageStatus,
            versionStatus,
            isSuccessor: data.is_successor === true || pkg?.is_successor === true || data.version?.is_successor === true,
            isSynthetic: data.is_synthetic === true || pkg?.is_synthetic === true,
            editorDirty: context?.editorDirty === true || data.editor_dirty === true,
            dialogOpen: context?.dialogOpen === true || data.dialog_open === true,
        });
    }
    if (componentName === 'Setup/ReportTemplates/Index') {
        return buildSetupReportTemplateIndexGuide();
    }
    if (componentName === 'Setup/ReportTemplates/Surface') {
        return buildSetupReportTemplateSurfaceGuide(props as Parameters<typeof buildSetupReportTemplateSurfaceGuide>[0]);
    }
    if (componentName === 'Setup/ReportTemplates/Create') {
        return buildSetupReportTemplateCreateGuide(props as Parameters<typeof buildSetupReportTemplateCreateGuide>[0]);
    }
    if (componentName === 'Setup/ReportTemplates/Edit') {
        return buildSetupReportTemplateEditGuide(props as Parameters<typeof buildSetupReportTemplateEditGuide>[0]);
    }
    if (componentName === 'Setup/ResultSheetTemplates/Index') {
        const data = (props ?? {}) as { templates?: unknown[]; capabilities?: { assessment?: boolean }; can_manage?: boolean };
        return resolveResultSheetTemplateCatalogGuide({
            state: data.templates?.length ? 'populated' : 'empty',
            enabled: data.capabilities?.assessment ?? data.can_manage ?? true,
            deleteDialogOpen: context?.deleteDialogOpen === true,
        });
    }
    if (componentName === 'Setup/ResultSheetTemplates/Create' || componentName === 'Setup/ResultSheetTemplates/Edit') {
        const data = (props ?? {}) as { draft?: unknown; capabilities?: { assessment?: boolean }; can_manage?: boolean; changed?: boolean };
        return resolveResultSheetTemplateFormGuide({
            editing: componentName.endsWith('/Edit'),
            hasDraft: data.draft != null,
            changed: context?.changed === true || data.changed === true,
            enabled: data.capabilities?.assessment ?? data.can_manage ?? true,
        });
    }
    if (componentName === 'Setup/BookletsIndex' || componentName === 'Setup/Booklets') {
        const data = (props ?? {}) as Omit<Parameters<typeof buildSetupBookletsGuide>[0], 'page'>;
        return buildSetupBookletsGuide({
            ...data,
            page: componentName === 'Setup/BookletsIndex' ? 'index' : 'detail',
        });
    }
    if (componentName === 'Setup/AiCenter') {
        const data = (props ?? {}) as {
            is_umbrella_admin?: boolean;
            model_info?: { emergency_stop?: boolean };
            policy?: { applicant_inquiry_enabled?: boolean };
        };
        const pageContext = (context ?? {}) as Partial<Parameters<typeof resolveSetupAiCenterGuide>[0]>;
        const activeTab = (['Overview & Budgets', 'Capability Switchboard', 'Activity & Holds'] as const)
            .find((tab) => tab === pageContext.activeTab) ?? 'Overview & Budgets';

        return resolveSetupAiCenterGuide({
            isUmbrellaAdmin: typeof pageContext.isUmbrellaAdmin === 'boolean'
                ? pageContext.isUmbrellaAdmin
                : data.is_umbrella_admin === true,
            activeTab,
            emergencyStopActive: typeof pageContext.emergencyStopActive === 'boolean'
                ? pageContext.emergencyStopActive
                : data.model_info?.emergency_stop === true,
            applicantInquiryPaused: typeof pageContext.applicantInquiryPaused === 'boolean'
                ? pageContext.applicantInquiryPaused
                : data.policy?.applicant_inquiry_enabled === false,
            modalOpen: pageContext.modalOpen === true,
        });
    }
    if (componentName === 'Setup/ConsultationPolicy') {
        const data = (props ?? {}) as {
            academic_cycles?: { id?: number | string; label?: string }[];
            selected_cycle_id?: number | string | null;
            online_consultation_enabled?: boolean;
            policy?: { normal_method?: string; allow_online_exceptions?: boolean; media_ready?: boolean } | null;
        };
        const pageContext = (context ?? {}) as Partial<Parameters<typeof resolveSetupConsultationPolicyGuide>[0]>;
        const selectedCycle = (data.academic_cycles ?? []).find((cycle) => (
            String(cycle.id) === String(data.selected_cycle_id ?? '')
        ));

        return resolveSetupConsultationPolicyGuide({
            onlineEnabled: typeof pageContext.onlineEnabled === 'boolean'
                ? pageContext.onlineEnabled
                : data.online_consultation_enabled === true,
            hasCycle: typeof pageContext.hasCycle === 'boolean'
                ? pageContext.hasCycle
                : selectedCycle != null,
            cycleLabel: pageContext.cycleLabel ?? selectedCycle?.label ?? null,
            normalMethod: pageContext.normalMethod
                ?? (data.policy?.normal_method === 'f2f' ? 'f2f' : 'online'),
            allowOnlineExceptions: typeof pageContext.allowOnlineExceptions === 'boolean'
                ? pageContext.allowOnlineExceptions
                : data.policy?.allow_online_exceptions === true,
            mediaReady: typeof pageContext.mediaReady === 'boolean'
                ? pageContext.mediaReady
                : data.policy?.media_ready === true,
            dirty: pageContext.dirty === true,
            saving: pageContext.saving === true,
        });
    }
    if (componentName === 'Setup/Cycles') {
        const data = (props ?? {}) as {
            cycles?: { is_active?: boolean; exam_scheduling_requires_acceptance?: boolean }[];
        };
        const cycles = data.cycles ?? [];
        let activeCycleCount = 0;
        let optInSchedulingCount = 0;
        for (const cycle of cycles) {
            if (cycle.is_active === true) {
                activeCycleCount += 1;
            }
            if (cycle.exam_scheduling_requires_acceptance === false) {
                optInSchedulingCount += 1;
            }
        }
        return resolveSetupCyclesGuide({
            cycleCount: cycles.length,
            activeCycleCount,
            optInSchedulingCount,
        });
    }
    if (
        componentName === 'Setup/Cycles/Create' ||
        componentName === 'Setup/Cycles/Edit'
    ) {
        const data = (props ?? {}) as {
            dirty?: boolean;
            isDirty?: boolean;
            cycle?: { exam_scheduling_requires_acceptance?: boolean };
        };
        const allowSchedulingBeforeAcceptance =
            typeof context?.allowSchedulingBeforeAcceptance === 'boolean'
                ? context.allowSchedulingBeforeAcceptance
                : data.cycle?.exam_scheduling_requires_acceptance === false;
        return resolveSetupCycleFormGuide(
            componentName.endsWith('/Edit') ? 'edit' : 'create',
            {
                dirty:
                    typeof context?.dirty === 'boolean'
                        ? context.dirty
                        : data.dirty === true || data.isDirty === true,
                allowSchedulingBeforeAcceptance,
            },
        );
    }
    if (componentName === 'Setup/Requirements/Index') {
        const data = (props ?? {}) as {
            page_state?: string;
            requirements?: unknown[] | { data?: unknown[] };
            filters?: {
                search?: unknown;
                track?: unknown;
                kind?: unknown;
                mandatory?: unknown;
                status?: unknown;
            };
        };
        const paginatedRequirements = !Array.isArray(data.requirements)
            ? data.requirements
            : undefined;
        const visibleCount = Array.isArray(data.requirements)
            ? data.requirements.length
            : paginatedRequirements?.data?.length ?? 0;
        const filters = data.filters ?? {};
        return resolveSetupRequirementsIndexGuide({
            pageState:
                (context?.pageState as string | undefined) ??
                data.page_state ??
                'ready',
            requirementCount:
                typeof context?.requirementCount === 'number'
                    ? context.requirementCount
                    : visibleCount,
            hasFilters:
                typeof context?.hasFilters === 'boolean'
                    ? context.hasFilters
                    : Boolean(
                          filters.search ||
                              filters.track ||
                              filters.kind ||
                              filters.mandatory ||
                              filters.status,
                      ),
        });
    }
    if (componentName === 'Setup/Requirements/Create') {
        const data = (props ?? {}) as {
            tracks?: unknown[];
            kinds?: unknown[];
            page_state?: 'ready' | 'denied' | 'unavailable';
            isDirty?: boolean;
        };
        return resolveSetupRequirementCreateGuide({
            trackCount: data.tracks?.length ?? 0,
            kindCount: data.kinds?.length ?? 0,
            pageState:
                (context?.pageState as
                    | 'ready'
                    | 'denied'
                    | 'unavailable'
                    | undefined) ?? data.page_state,
            isDirty:
                typeof context?.isDirty === 'boolean'
                    ? context.isDirty
                    : data.isDirty === true,
        });
    }
    if (componentName === 'Setup/Requirements/Edit') {
        const data = (props ?? {}) as {
            requirement?: {
                is_active?: boolean;
                is_mandatory?: boolean;
                version?: number | string;
            };
            page_state?: 'ready' | 'denied' | 'unavailable';
            isDirty?: boolean;
        };
        return resolveSetupRequirementEditGuide({
            isActive: data.requirement?.is_active === true,
            isMandatory: data.requirement?.is_mandatory === true,
            version: Number(data.requirement?.version ?? 1),
            pageState:
                (context?.pageState as
                    | 'ready'
                    | 'denied'
                    | 'unavailable'
                    | undefined) ?? data.page_state,
            isDirty:
                typeof context?.isDirty === 'boolean'
                    ? context.isDirty
                    : data.isDirty === true,
        });
    }
    if (componentName === 'Setup/IntakeFields') {
        const data = (props ?? {}) as {
            cycles?: unknown[];
            selected_cycle_id?: number | string | null;
            grouped_policies?: Record<
                string,
                { is_mandatory_floor?: boolean }[]
            >;
            capabilities?: { requirements?: boolean };
            policy_dirty?: boolean;
        };
        let fieldCount = 0;
        let mandatoryFloorCount = 0;
        const groupedPolicies = data.grouped_policies ?? {};
        for (const groupKey in groupedPolicies) {
            if (!Object.hasOwn(groupedPolicies, groupKey)) {
                continue;
            }
            for (const item of groupedPolicies[groupKey]) {
                fieldCount += 1;
                if (item.is_mandatory_floor === true) {
                    mandatoryFloorCount += 1;
                }
            }
        }
        return resolveSetupIntakeFieldsGuide({
            cycleCount:
                typeof context?.cycleCount === 'number'
                    ? context.cycleCount
                    : data.cycles?.length ?? 0,
            selectedCycle:
                typeof context?.selectedCycle === 'boolean'
                    ? context.selectedCycle
                    : data.selected_cycle_id != null,
            fieldCount:
                typeof context?.fieldCount === 'number'
                    ? context.fieldCount
                    : fieldCount,
            mandatoryFloorCount:
                typeof context?.mandatoryFloorCount === 'number'
                    ? context.mandatoryFloorCount
                    : mandatoryFloorCount,
            policyDirty:
                typeof context?.policyDirty === 'boolean'
                    ? context.policyDirty
                    : data.policy_dirty === true,
            requirementsCapability:
                typeof context?.requirementsCapability === 'boolean'
                    ? context.requirementsCapability
                    : data.capabilities?.requirements,
        });
    }
    if (componentName === 'Setup/ApplicationSuggestions') {
        const data = (props ?? {}) as {
            suggestion_lists?: Partial<
                Record<SuggestionGuideCategory, { entries?: unknown[] }>
            >;
            education_catalogs?: { enabled?: boolean };
            editor_dirty?: boolean;
            import_busy?: boolean;
            modal_open?: boolean;
        };
        const selectedCategory = context?.selectedCategory;
        const listCounts = context?.listCounts as
            | Readonly<Record<string, number>>
            | undefined;
        return resolveSetupApplicationSuggestionsGuide({
            enabledCatalogs:
                typeof context?.enabledCatalogs === 'boolean'
                    ? context.enabledCatalogs
                    : data.education_catalogs?.enabled === true,
            selectedCategory:
                selectedCategory === 'shs' ||
                selectedCategory === 'programs' ||
                selectedCategory === 'cultural_groups'
                    ? selectedCategory
                    : 'schools',
            listCounts: {
                schools:
                    listCounts?.schools ??
                    data.suggestion_lists?.schools?.entries?.length ??
                    0,
                shs:
                    listCounts?.shs ??
                    data.suggestion_lists?.shs?.entries?.length ??
                    0,
                programs:
                    listCounts?.programs ??
                    data.suggestion_lists?.programs?.entries?.length ??
                    0,
                cultural_groups:
                    listCounts?.cultural_groups ??
                    data.suggestion_lists?.cultural_groups?.entries?.length ??
                    0,
            },
            editorDirty:
                typeof context?.editorDirty === 'boolean'
                    ? context.editorDirty
                    : data.editor_dirty === true,
            importBusy:
                typeof context?.importBusy === 'boolean'
                    ? context.importBusy
                    : data.import_busy === true,
            modalOpen:
                typeof context?.modalOpen === 'boolean'
                    ? context.modalOpen
                    : data.modal_open === true,
        });
    }
    if (componentName === 'Setup/Quotas') {
        const data = (props ?? {}) as {
            cycle?: unknown | null;
            quota_projections?: {
                quota?: unknown | null;
                over_capacity?: number;
                can_manage?: boolean;
                write_enabled?: boolean;
            }[];
        };
        const projections = data.quota_projections ?? [];
        let configuredCount = 0;
        let writableCount = 0;
        let overCapacityCount = 0;
        for (const row of projections) {
            if (row.quota != null) {
                configuredCount += 1;
            }
            if (row.can_manage === true && row.write_enabled === true) {
                writableCount += 1;
            }
            if ((row.over_capacity ?? 0) > 0) {
                overCapacityCount += 1;
            }
        }
        return resolveSetupQuotasGuide({
            hasCycle:
                typeof context?.hasCycle === 'boolean'
                    ? context.hasCycle
                    : data.cycle != null,
            programCount:
                typeof context?.programCount === 'number'
                    ? context.programCount
                    : projections.length,
            writableCount:
                typeof context?.writableCount === 'number'
                    ? context.writableCount
                    : writableCount,
            configuredCount:
                typeof context?.configuredCount === 'number'
                    ? context.configuredCount
                    : configuredCount,
            overCapacityCount:
                typeof context?.overCapacityCount === 'number'
                    ? context.overCapacityCount
                    : overCapacityCount,
        });
    }
    if (componentName === 'Setup/Aptitude') {
        const data = (props ?? {}) as {
            areas?: { max_items?: number | null }[];
            dirty?: boolean;
            saving?: boolean;
            pending_updates?: number;
        };
        const areas = data.areas ?? [];
        let configuredCount = 0;
        for (const area of areas) {
            if (area.max_items != null) {
                configuredCount += 1;
            }
        }
        return resolveSetupAptitudeGuide({
            areaCount:
                typeof context?.areaCount === 'number'
                    ? context.areaCount
                    : areas.length,
            configuredCount:
                typeof context?.configuredCount === 'number'
                    ? context.configuredCount
                    : configuredCount,
            dirty:
                typeof context?.dirty === 'boolean'
                    ? context.dirty
                    : data.dirty === true,
            saving:
                typeof context?.saving === 'boolean'
                    ? context.saving
                    : data.saving === true ||
                      (data.pending_updates ?? 0) > 0,
        });
    }
    if (componentName === 'Setup/AptitudeScoring') {
        const data = (props ?? {}) as {
            area?: {
                code?: string;
                name?: string;
                version?: number | string;
                max_items?: number | string | null;
            };
            conversion_rows?: unknown[];
            dirty?: boolean;
            saving?: boolean;
            paste_open?: boolean;
        };
        return resolveSetupAptitudeScoringGuide({
            areaLabel:
                data.area?.name ??
                data.area?.code ??
                'Selected aptitude area',
            version: Number(data.area?.version ?? 1),
            maxItems: Number(data.area?.max_items ?? 100),
            conversionRowCount: data.conversion_rows?.length ?? 0,
            dirty:
                typeof context?.dirty === 'boolean'
                    ? context.dirty
                    : data.dirty === true,
            saving:
                typeof context?.saving === 'boolean'
                    ? context.saving
                    : data.saving === true,
            pasteOpen:
                typeof context?.pasteOpen === 'boolean'
                    ? context.pasteOpen
                    : data.paste_open === true,
        });
    }
    if (componentName === 'Setup/OmrTest') {
        const data = (props ?? {}) as {
            test_kit_context?: {
                resumable_mock_run?: unknown;
                mock_guide_blocker?: unknown;
            } | null;
            mock_guide_blocker?: unknown;
            resumable_mock_run?: unknown;
            resumable_run?: unknown;
            busy?: boolean;
            dirty?: boolean;
        };
        return buildSetupOmrReadinessGuide({
            hasKitContext:
                typeof context?.hasKitContext === 'boolean'
                    ? context.hasKitContext
                    : data.test_kit_context != null,
            hasSetupHold:
                typeof context?.hasSetupHold === 'boolean'
                    ? context.hasSetupHold
                    : Boolean(
                          data.mock_guide_blocker ??
                              data.test_kit_context?.mock_guide_blocker,
                      ),
            hasOpenSession:
                typeof context?.hasOpenSession === 'boolean'
                    ? context.hasOpenSession
                    : data.resumable_mock_run != null ||
                      data.resumable_run != null ||
                      data.test_kit_context?.resumable_mock_run != null,
            busy:
                typeof context?.busy === 'boolean'
                    ? context.busy
                    : data.busy === true,
            dirty:
                typeof context?.dirty === 'boolean'
                    ? context.dirty
                    : data.dirty === true,
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Intake') {
        const data = (props ?? {}) as {
            errors?: { omr_bundle?: unknown };
            flash?: { status?: unknown };
            dirty?: boolean;
            saving?: boolean;
        };
        return buildSetupOmrIntakeGuide({
            dirty:
                typeof context?.dirty === 'boolean'
                    ? context.dirty
                    : data.dirty === true,
            saving:
                typeof context?.saving === 'boolean'
                    ? context.saving
                    : data.saving === true,
            hasError:
                typeof context?.hasError === 'boolean'
                    ? context.hasError
                    : Boolean(data.errors?.omr_bundle),
            hasStatus:
                typeof context?.hasStatus === 'boolean'
                    ? context.hasStatus
                    : Boolean(data.flash?.status),
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Templates/Index') {
        const data = (props ?? {}) as {
            templates?: {
                versions?: { status?: string }[];
            }[];
        };
        const templates = data.templates ?? [];
        let activeVersionCount = 0;
        let draftVersionCount = 0;
        for (const template of templates) {
            const versions = template.versions;
            if (!versions) {
                continue;
            }
            for (const version of versions) {
                if (version.status === 'active') {
                    activeVersionCount += 1;
                } else if (version.status === 'draft') {
                    draftVersionCount += 1;
                }
            }
        }
        return buildSetupOmrTemplateCatalogGuide({
            templateCount: templates.length,
            activeVersionCount,
            draftVersionCount,
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Canonical/Index') {
        const data = (props ?? {}) as {
            drafts?: unknown[];
            ready_answer_sheets?: unknown[];
            kit_context?: { read_only?: boolean } | null;
        };
        return buildSetupOmrCanonicalCatalogGuide({
            readyAnswerSheetCount: data.ready_answer_sheets?.length ?? 0,
            draftCount: data.drafts?.length ?? 0,
            kitScoped: data.kit_context != null,
            readOnly: data.kit_context?.read_only === true,
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Templates/Show') {
        const data = (props ?? {}) as {
            template?: { versions?: { status?: string }[] };
            dirty?: boolean;
            saving?: boolean;
            editor_open?: boolean;
            retirement_open?: boolean;
            dry_run_busy?: boolean;
        };
        const versions = data.template?.versions ?? [];
        let activeVersionCount = 0;
        let draftVersionCount = 0;
        for (const version of versions) {
            if (version.status === 'active') {
                activeVersionCount += 1;
            } else if (version.status === 'draft') {
                draftVersionCount += 1;
            }
        }
        return buildSetupOmrTemplateDetailGuide({
            versionCount: versions.length,
            activeVersionCount,
            draftVersionCount,
            dirty:
                typeof context?.dirty === 'boolean'
                    ? context.dirty
                    : data.dirty === true,
            saving:
                typeof context?.saving === 'boolean'
                    ? context.saving
                    : data.saving === true,
            editorOpen:
                typeof context?.editorOpen === 'boolean'
                    ? context.editorOpen
                    : data.editor_open === true,
            retirementOpen:
                typeof context?.retirementOpen === 'boolean'
                    ? context.retirementOpen
                    : data.retirement_open === true,
            dryRunBusy:
                typeof context?.dryRunBusy === 'boolean'
                    ? context.dryRunBusy
                    : data.dry_run_busy === true,
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Canonical/CanonicalWorkflow') {
        const data = (props ?? {}) as {
            draft?: {
                stage?: string;
                source_kind?: string;
                can_edit?: boolean;
            };
            kit_context?: { read_only?: boolean } | null;
            dirty?: boolean;
            busy?: boolean;
        };
        let stage = 'draft';
        if (typeof context?.activeStage === 'string') {
            stage = context.activeStage;
        } else if (data.draft?.stage === 'draft' && data.draft.source_kind === 'preset') {
            stage = 'map';
        } else if (data.draft?.stage === 'source_confirmed') {
            stage = 'convert_inspect';
        } else if (
            data.draft?.stage === 'page_prepared' ||
            data.draft?.stage === 'mapping_complete'
        ) {
            stage = 'map';
        } else if (data.draft?.stage === 'digital_verified') {
            stage = 'compile';
        } else if (data.draft?.stage === 'compiled') {
            stage = 'compiled';
        }
        return buildSetupOmrCanonicalWorkflowGuide({
            stage,
            kitScoped:
                typeof context?.kitScoped === 'boolean'
                    ? context.kitScoped
                    : data.kit_context != null,
            readOnly:
                typeof context?.readOnly === 'boolean'
                    ? context.readOnly
                    : data.kit_context?.read_only === true,
            canEdit:
                typeof context?.canEdit === 'boolean'
                    ? context.canEdit
                    : typeof context?.readOnly === 'boolean'
                      ? !context.readOnly
                      : data.draft?.can_edit,
            dirty:
                typeof context?.dirty === 'boolean'
                    ? context.dirty
                    : data.dirty === true,
            busy:
                typeof context?.busy === 'boolean'
                    ? context.busy
                    : data.busy === true,
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Canonical/Import') {
        const data = (props ?? {}) as {
            operation?: { phase?: string };
            busy?: boolean;
        };
        return buildSetupOmrImportGuide({
            phase:
                typeof context?.phase === 'string'
                    ? context.phase
                    : data.operation?.phase ?? 'unknown',
            busy:
                typeof context?.busy === 'boolean'
                    ? context.busy
                    : data.busy === true,
        });
    }
    if (componentName === 'Setup/Institution/Index') {
        const data = (props ?? {}) as {
            institution?: { logo_url?: string | null };
            isDirty?: boolean;
            isSaving?: boolean;
            isUploadingLogo?: boolean;
        };
        return buildSetupInstitutionProfileGuide({
            hasLogo:
                typeof context?.hasLogo === 'boolean'
                    ? context.hasLogo
                    : Boolean(data.institution?.logo_url),
            isDirty:
                typeof context?.isDirty === 'boolean'
                    ? context.isDirty
                    : data.isDirty === true,
            isSaving:
                typeof context?.isSaving === 'boolean'
                    ? context.isSaving
                    : data.isSaving === true,
            isUploadingLogo:
                typeof context?.isUploadingLogo === 'boolean'
                    ? context.isUploadingLogo
                    : data.isUploadingLogo === true,
        });
    }
    if (componentName === 'Setup/OmrConfiguration/Templates/Builder') {
        return {
            id: 'page:Setup/OmrConfiguration/Templates/Builder',
            revision: 2,
            title: 'Answer Sheet Template Builder Guide',
            domain: 'setup',
            persona: 'staff-copilot',
            allowAskAi: false,
            start: 'overview',
            steps: [
                {
                    id: 'overview',
                    phase: 'overview',
                    title: 'Legacy template builder redirect',
                    titleFil: 'Kamusta! Legacy Template Builder Route',
                    text: 'The legacy Builder route may redirect to the canonical Answer Sheets workspace where active OMR templates are maintained.',
                    textFil: 'Kamusta! Kuya Xiam here. Ang legacy Builder route na ito ay maaaring mag-redirect sa canonical Answer Sheets workspace.',
                    emotion: 'hi',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'workflow' } },
                },
                {
                    id: 'workflow',
                    phase: 'workflow',
                    title: 'Keep authoring task-local',
                    titleFil: 'Panatilihing Task-Local ang Authoring',
                    text: 'When editing inside an OMR studio session, complete active layout checks and saves before moving to another workspace.',
                    textFil: 'Kung nasa loob ng active OMR studio editor, tapusin muna ang layout checks at saving bago lumipat ng workspace.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
                },
                {
                    id: 'guidance',
                    phase: 'guidance',
                    title: 'Preview vs. physical qualification',
                    titleFil: 'Hiwalay ang Preview sa Qualification',
                    text: 'On-screen template previews check geometry and field mapping only; physical qualification requires a printed test run.',
                    textFil: 'Pang-geometry at field mapping check lang ang preview; kailangan pa rin ng actual printed test run bago ma-qualify.',
                    emotion: 'thumbs-up',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: complete },
                },
            ],
        };
    }
    if (componentName === 'Setup/AdmissionSupport/TabFmStudio') {
        return buildAdmissionSupportTour();
    }
    if (componentName === 'Setup/AdmissionSupport/YukeeStudio') {
        const data = (props ?? {}) as {
            cycle?: { id?: number | string; name?: string } | null;
            programs?: unknown[];
            aptitude_areas?: unknown[];
        };
        const pageContext = context as
            | Partial<YukeeStudioGuideContext>
            | undefined;
        const requestedTab = pageContext?.activeTab;
        const activeTab =
            requestedTab === 'clusters' ||
            requestedTab === 'alignment' ||
            requestedTab === 'artifact'
                ? requestedTab
                : 'overview';
        const cycleName =
            typeof pageContext?.cycleName === 'string' ||
            pageContext?.cycleName === null
                ? pageContext.cycleName
                : data.cycle?.name ?? null;
        return buildYukeeStudioGuide({
            entityKey: pageContext?.entityKey ?? 'yukee-studio',
            safetyKey:
                pageContext?.safetyKey ??
                `${data.cycle?.id ?? 'none'}:${activeTab}`,
            freshness: pageContext?.freshness ?? 'current',
            activeTab,
            cycleName,
            programCount:
                typeof pageContext?.programCount === 'number'
                    ? pageContext.programCount
                    : data.programs?.length ?? 0,
            aptitudeAreaCount:
                typeof pageContext?.aptitudeAreaCount === 'number'
                    ? pageContext.aptitudeAreaCount
                    : data.aptitude_areas?.length ?? 0,
        });
    }
    if (componentName === 'Setup/Notifications') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            master_controls?: { outbound_email_enabled?: boolean; portal_inbox_enabled?: boolean; staff_action_alerts_enabled?: boolean; can_manage?: boolean };
            activity?: { data?: unknown[]; total?: number };
        };
        const channels = data.master_controls
            ? [data.master_controls.outbound_email_enabled, data.master_controls.portal_inbox_enabled, data.master_controls.staff_action_alerts_enabled]
            : undefined;
        return buildNotificationOverviewGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            canManage: (context?.canManage as boolean | undefined) ?? data.master_controls?.can_manage,
            activeChannelCount: (context?.activeChannelCount as number | undefined) ?? channels?.filter(Boolean).length,
            channelCount: (context?.channelCount as number | undefined) ?? channels?.length,
            visibleOccurrenceCount: (context?.visibleOccurrenceCount as number | undefined) ?? data.activity?.data?.length,
            totalOccurrenceCount: (context?.totalOccurrenceCount as number | undefined) ?? data.activity?.total,
        });
    }
    if (componentName === 'Setup/Notifications/Admissions') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; notices?: { has_draft?: boolean }[]; capabilities?: { can_manage?: boolean }; active_cycle?: unknown };
        const notices = data.notices ?? [];
        return buildAdmissionsNotificationsGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            noticeCount: (context?.noticeCount as number | undefined) ?? notices.length,
            draftCount: (context?.draftCount as number | undefined) ?? notices.filter((notice) => notice.has_draft).length,
            canManage: (context?.canManage as boolean | undefined) ?? data.capabilities?.can_manage,
            hasActiveCycle: (context?.hasActiveCycle as boolean | undefined) ?? Boolean(data.active_cycle),
        });
    }
    if (componentName === 'Setup/Notifications/Examination') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; notices?: { has_draft?: boolean }[]; capabilities?: { can_manage?: boolean }; active_cycle?: unknown; custom_sessions?: unknown[] };
        const notices = data.notices ?? [];
        return buildExaminationNotificationsGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            noticeCount: (context?.noticeCount as number | undefined) ?? notices.length,
            draftCount: (context?.draftCount as number | undefined) ?? notices.filter((notice) => notice.has_draft).length,
            canManage: (context?.canManage as boolean | undefined) ?? data.capabilities?.can_manage,
            hasActiveCycle: (context?.hasActiveCycle as boolean | undefined) ?? Boolean(data.active_cycle),
            overrideCount: (context?.overrideCount as number | undefined) ?? data.custom_sessions?.length,
        });
    }
    if (componentName === 'Setup/Notifications/Results') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; notices?: { has_draft?: boolean }[]; capabilities?: { can_manage?: boolean } };
        const notices = data.notices ?? [];
        return buildResultsNotificationsGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            noticeCount: (context?.noticeCount as number | undefined) ?? notices.length,
            draftCount: (context?.draftCount as number | undefined) ?? notices.filter((notice) => notice.has_draft).length,
            canManage: (context?.canManage as boolean | undefined) ?? data.capabilities?.can_manage,
        });
    }
    if (componentName === 'Setup/Notifications/Occurrence') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; occurrence?: { status?: string }; deliveries?: { data?: { status?: string }[] }; can_retry?: boolean };
        const deliveries = data.deliveries?.data ?? [];
        return buildNotificationOccurrenceGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            status: (context?.status as string | undefined) ?? data.occurrence?.status,
            deliveryCount: (context?.deliveryCount as number | undefined) ?? deliveries.length,
            canRetry: (context?.canRetry as boolean | undefined) ?? data.can_retry,
            hasRetryableFailure: (context?.hasRetryableFailure as boolean | undefined) ?? deliveries.some((delivery) => ['failed', 'failed_terminal'].includes(delivery.status ?? '')),
            hasUnknownOutcome: (context?.hasUnknownOutcome as boolean | undefined) ?? deliveries.some((delivery) => delivery.status === 'outcome_unknown'),
        });
    }
    if (componentName === 'Setup/Notifications/Templates/Message') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; status?: string; snapshot?: { status?: string }; read_only?: boolean; supports_pdf?: boolean };
        return buildNotificationMessageTemplateGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            status: (context?.status as string | undefined) ?? data.snapshot?.status ?? data.status,
            readOnly: (context?.readOnly as boolean | undefined) ?? data.read_only,
            supportsPdf: (context?.supportsPdf as boolean | undefined) ?? data.supports_pdf,
        });
    }
    if (componentName === 'Setup/Notifications/Templates/PhysicalDocument') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; status?: string; previewCurrent?: boolean; hasDraft?: boolean };
        return buildNotificationDocumentTemplateGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            status: (context?.status as string | undefined) ?? data.status,
            previewCurrent: (context?.previewCurrent as boolean | undefined) ?? data.previewCurrent,
            hasDraft: (context?.hasDraft as boolean | undefined) ?? data.hasDraft,
        });
    }
    if (componentName === 'Setup/Notifications/Templates/Studio') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; authoring_mode?: string; can_edit?: boolean; draft?: unknown; family?: { active_version?: number }; versions?: unknown[]; builtin_inspection?: unknown };
        return buildNotificationTemplateInspectionGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            authoringMode: (context?.authoringMode as string | undefined) ?? data.authoring_mode,
            canEdit: (context?.canEdit as boolean | undefined) ?? data.can_edit,
            hasDraft: (context?.hasDraft as boolean | undefined) ?? Boolean(data.draft),
            activeVersion: (context?.activeVersion as number | undefined) ?? data.family?.active_version,
            publishedVersionCount: (context?.publishedVersionCount as number | undefined) ?? data.versions?.length,
            isHistoricalInspection: (context?.isHistoricalInspection as boolean | undefined) ?? Boolean(data.builtin_inspection),
        });
    }
    if (componentName === 'Communications/Index') {
        const data = props as {
            page_state?: string;
            announcements?: { data?: unknown[]; total?: number };
            filters?: { status?: string; placement?: string };
            capabilities?: { manage?: boolean; publish?: boolean };
            publishers?: unknown[];
        } | null;
        return buildAnnouncementsGuide({
            pageState: data?.page_state,
            visibleCount: Array.isArray(data?.announcements?.data) ? data.announcements.data.length : undefined,
            totalCount: data?.announcements?.total,
            status: data?.filters?.status ?? 'all',
            placement: data?.filters?.placement ?? 'all',
            canManage: data?.capabilities?.manage === true,
            canPublish: data?.capabilities?.publish === true,
            hasPublishers: Boolean(data?.publishers?.length),
        });
    }
    if (componentName === 'Communications/Create' || componentName === 'Communications/Edit') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            announcement?: { status?: string; can_edit?: boolean } | null;
            capabilities?: { manage?: boolean };
            publishers?: unknown[];
        };
        return buildCommunicationsAnnouncementFormGuide({
            mode: componentName === 'Communications/Edit' ? 'edit' : 'create',
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            status: (context?.status as string | undefined) ?? data.announcement?.status ?? null,
            canSave: typeof context?.canSave === 'boolean'
                ? context.canSave
                : componentName === 'Communications/Edit'
                    ? Boolean(data.announcement?.can_edit)
                    : Boolean(data.capabilities?.manage),
            hasPublishers: typeof context?.hasPublishers === 'boolean'
                ? context.hasPublishers
                : Boolean(data.publishers?.length),
        });
    }
    if (componentName === 'Communications/Homepage/Index') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; stories?: unknown[] };
        return buildCommunicationsHomepageGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            activeTab: context?.activeTab === 'stories' ? 'stories' : 'hero',
            previewMode: context?.previewMode === 'live' ? 'live' : 'draft',
            storiesCount: Number(context?.storiesCount ?? data.stories?.length ?? 0),
        });
    }
    if (componentName === 'Communications/Policies/Create' || componentName === 'Communications/Policies/Edit') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            policy?: { status?: string; can_manage?: boolean; can_publish?: boolean } | null;
            publishers?: { can_publish?: boolean }[];
        };
        return buildCommunicationsPolicyFormGuide({
            mode: componentName === 'Communications/Policies/Edit' ? 'edit' : 'create',
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            status: (context?.status as string | undefined) ?? data.policy?.status ?? null,
            canSave: typeof context?.canSave === 'boolean'
                ? context.canSave
                : data.policy
                    ? Boolean(data.policy.can_manage)
                    : Boolean(data.publishers?.length),
            canSaveAndPublish: typeof context?.canSaveAndPublish === 'boolean'
                ? context.canSaveAndPublish
                : data.policy
                    ? Boolean(data.policy.can_publish)
                    : Boolean(data.publishers?.some((p) => p.can_publish)),
        });
    }
    if (componentName === 'Admission/Inquiries/Show') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied' | 'empty'; selected_message?: unknown; list_mode?: boolean };
        return buildAdmissionInquiryThreadGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | 'empty' | undefined) ?? data.page_state,
            hasSelectedThread: Boolean(data.selected_message),
            listMode: Boolean(data.list_mode),
        });
    }
    if (componentName === 'Consultation/ConsultationSessionCreate' || componentName === 'Consultation/ConsultationSessionEdit') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            session?: { code?: string; booking_mode?: string; auto_assign_enabled?: boolean } | null;
        };
        return buildConsultationSessionFormGuide({
            mode: componentName === 'Consultation/ConsultationSessionEdit' ? 'edit' : 'create',
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            bookingMode: (context?.bookingMode as string | undefined) ?? data.session?.booking_mode,
            autoAssignEnabled: typeof context?.autoAssignEnabled === 'boolean'
                ? context.autoAssignEnabled
                : Boolean(data.session?.auto_assign_enabled),
            sessionCode: (context?.sessionCode as string | null | undefined) ?? data.session?.code ?? null,
        });
    }
    if (componentName === 'Consultation/ConsultationSessionShow') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            session?: { code?: string; status?: string; booking_mode?: string; room?: { capacity?: number } };
            assigned_applicants?: unknown[];
            is_publishable?: boolean;
            publish_block_reason?: string | null;
        };
        return buildConsultationSessionShowGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            sessionCode: (context?.sessionCode as string | null | undefined) ?? data.session?.code ?? null,
            status: (context?.status as string | null | undefined) ?? data.session?.status ?? null,
            bookingMode: (context?.bookingMode as string | null | undefined) ?? data.session?.booking_mode ?? null,
            assignedCount: Number(context?.assignedCount ?? data.assigned_applicants?.length ?? 0),
            capacity: (context?.capacity as number | null | undefined) ?? data.session?.room?.capacity ?? null,
            isPublishable: typeof context?.isPublishable === 'boolean' ? context.isPublishable : Boolean(data.is_publishable),
            publishBlockReason: (context?.publishBlockReason as string | null | undefined) ?? data.publish_block_reason ?? null,
        });
    }
    if (componentName === 'Consultation/Waitlist') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            waitlist?: { readiness?: string; applicants?: { total?: number; data?: unknown[] }; counts?: { ready?: number; not_ready?: number } } | null;
            can_manage?: boolean;
        };
        return buildConsultationWaitlistGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            readiness: (context?.readiness as string | null | undefined) ?? data.waitlist?.readiness ?? null,
            totalCount: (context?.totalCount as number | undefined) ?? data.waitlist?.applicants?.total,
            visibleCount: Number(context?.visibleCount ?? data.waitlist?.applicants?.data?.length ?? 0),
            readyCount: (context?.readyCount as number | undefined) ?? data.waitlist?.counts?.ready,
            notReadyCount: (context?.notReadyCount as number | undefined) ?? data.waitlist?.counts?.not_ready,
            canManage: typeof context?.canManage === 'boolean' ? context.canManage : Boolean(data.can_manage),
        });
    }
    if (componentName === 'Consultation/OnlineEncounter') {
        const data = (props ?? {}) as { page_state?: 'ready' | 'denied'; can_control?: boolean; score_summary?: { series?: unknown[] } | null };
        return buildConsultationOnlineEncounterGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            canControl: typeof context?.canControl === 'boolean' ? context.canControl : Boolean(data.can_control),
            hasScoreSummary: typeof context?.hasScoreSummary === 'boolean' ? context.hasScoreSummary : Boolean(data.score_summary?.series?.length),
        });
    }
    if (componentName === 'Examination/MonitoringIndex' || componentName === 'Examination/Monitoring') {
        const monitoringCtx = contextOverride as Parameters<typeof examMonitoringTour>[0] | undefined;
        if (monitoringCtx) return examMonitoringTour(monitoringCtx);
        const data = (props ?? {}) as { page_state?: string; session?: { code?: string; status?: string }; roster?: unknown[] };
        return examMonitoringTour({
            entityKey: 'exam-monitoring',
            safetyKey: data.page_state ?? 'ready',
            freshness: 'current',
            pageState: data.page_state ?? 'ready',
            isLive: data.session?.status === 'in_progress',
            sessionsCount: 0,
            activeRoomsCount: 0,
            totalRoomsCount: 0,
            totalScheduled: data.roster?.length ?? 0,
            presentCount: 0,
            absentCount: 0,
            absencePercent: 0,
            absenceWarning: false,
            canManage: false,
            ...(componentName === 'Examination/Monitoring' ? {
                isSessionDetail: true,
                sessionCode: data.session?.code ?? null,
                sessionStatus: data.session?.status ?? null,
            } : {}),
        });
    }
    if (componentName === 'Examination/DirectAssessment/Create') {
        const data = (props ?? {}) as { academicCycles?: unknown[]; kitVersions?: unknown[]; applicants?: unknown[] };
        return buildDirectAssessmentCreateGuide({
            cyclesCount: Number(context?.cyclesCount ?? data.academicCycles?.length ?? 0),
            kitVersionsCount: Number(context?.kitVersionsCount ?? data.kitVersions?.length ?? 0),
            eligibleCount: Number(context?.eligibleCount ?? data.applicants?.length ?? 0),
            selectedCount: Number(context?.selectedCount ?? 0),
        });
    }
    if (componentName === 'Assessment/Grading') {
        const gradingCtx = contextOverride as Parameters<typeof assessmentGradingDashboardTour>[0] | undefined;
        if (gradingCtx) return assessmentGradingDashboardTour(gradingCtx);
        const data = (props ?? {}) as { page_state?: string; can_import_scores?: boolean; sessions?: unknown[] };
        return assessmentGradingDashboardTour({
            entityKey: 'grading-dashboard',
            safetyKey: data.page_state ?? 'ready',
            freshness: 'current',
            pageState: data.page_state ?? 'ready',
            sessionsCount: Array.isArray(data.sessions) ? data.sessions.length : undefined,
            canImportScores: Boolean(data.can_import_scores),
        });
    }
    if (componentName === 'Assessment/GradingSession') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            is_final_only?: boolean;
            can_finalize?: boolean;
            session?: { exam_code?: string; status?: string; omr_url?: string };
            progress_stats?: { scored?: number; pending?: number };
        };
        return buildGradingSessionGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            sessionCode: (context?.sessionCode as string | null | undefined) ?? data.session?.exam_code ?? null,
            isFinalized: typeof context?.isFinalized === 'boolean' ? context.isFinalized : data.session?.status === 'finalized',
            isFinalOnly: typeof context?.isFinalOnly === 'boolean' ? context.isFinalOnly : Boolean(data.is_final_only),
            scoredCount: Number(context?.scoredCount ?? data.progress_stats?.scored ?? 0),
            pendingCount: Number(context?.pendingCount ?? data.progress_stats?.pending ?? 0),
            canFinalize: typeof context?.canFinalize === 'boolean' ? context.canFinalize : Boolean(data.can_finalize),
            hasOmrUrl: typeof context?.hasOmrUrl === 'boolean' ? context.hasOmrUrl : Boolean(data.session?.omr_url),
        });
    }
    if (componentName === 'Assessment/GradingScoreInput') {
        const data = (props ?? {}) as {
            page_state?: 'ready' | 'denied';
            can_write?: boolean;
            finalized?: boolean;
            grading_status?: string;
            individual_frozen?: boolean;
            is_final_only?: boolean;
            has_scoring_profile?: boolean;
        };
        return buildGradingScoreInputGuide({
            pageState: (context?.pageState as 'ready' | 'denied' | undefined) ?? data.page_state,
            canWrite: Boolean(data.can_write),
            isFinalized: Boolean(data.finalized || data.grading_status === 'finalized'),
            isIndividualFrozen: Boolean(data.individual_frozen),
            isFinalOnly: Boolean(data.is_final_only),
            hasScoringProfile: Boolean(data.has_scoring_profile),
        });
    }
    if (componentName === 'Assessment/Omr/CameraSensor') {
        const data = (props ?? {}) as { pairingId?: string | null };
        return buildOmrCameraSensorGuide({
            sensorState: (context?.sensorState as string | undefined),
            hasPairingId: Boolean(data.pairingId),
        });
    }
    if (componentName === 'Release/Index') {
        const releaseCtx = contextOverride as Parameters<typeof releaseBatchReleasingTour>[0] | undefined;
        if (releaseCtx) return releaseBatchReleasingTour(releaseCtx);
        const data = (props ?? {}) as { page_state?: string; active_template?: { name?: string } | null; can_manage_templates?: boolean };
        return releaseBatchReleasingTour({
            entityKey: 'release-index',
            safetyKey: data.page_state ?? 'ready',
            freshness: 'current',
            pageState: data.page_state ?? 'ready',
            hasActiveTemplate: Boolean(data.active_template),
            activeTemplateName: data.active_template?.name ?? null,
            canManageTemplates: Boolean(data.can_manage_templates),
            sessionsCount: 0,
            totalExaminees: 0,
            totalReleased: 0,
            finalizedSessionsCount: 0,
        });
    }
    if (componentName === 'Admission/ApplicantAdmissionSupport') {
        const data = (props ?? {}) as {
            page_state?: string;
            role?: string | null;
            support?: { readiness?: { result_ready?: boolean } } | null;
            ph_record?: { tier?: string } | null;
        };
        const pageCtx = (context ?? {}) as ApplicantAdmissionSupportGuideContext;
        return buildApplicantAdmissionSupportGuide({
            pageState: pageCtx.pageState ?? data.page_state,
            role: pageCtx.role ?? data.role,
            activeTab: pageCtx.activeTab,
            resultReady: pageCtx.resultReady ?? data.support?.readiness?.result_ready === true,
            hasCmi: pageCtx.hasCmi,
            canOpenDiscussion: pageCtx.canOpenDiscussion
                ?? (data.role === 'guidance' || (data.role === 'program_head' && data.ph_record?.tier === 'B')),
        });
    }
    if (componentName === 'Registrar/EnrollmentEligibility') {
        if (contextOverride) return enrollmentEligibilityTour(contextOverride as Parameters<typeof enrollmentEligibilityTour>[0]);
        const data = (props ?? {}) as {
            page_state?: 'search' | 'card';
            query?: string;
            results?: unknown[] | { data?: unknown[] };
            card?: { id?: number | string; eligible?: boolean; latest_clearance?: { status?: string }; clearance_readiness?: { is_ready?: boolean } } | null;
        };
        const resultsCount = Array.isArray(data.results) ? data.results.length : data.results?.data?.length ?? 0;
        const isCard = data.page_state === 'card' && Boolean(data.card);
        return enrollmentEligibilityTour({
            entityKey: isCard ? String(data.card?.id ?? 'card') : 'search',
            safetyKey: `${data.page_state ?? 'search'}:${resultsCount}`,
            freshness: 'current',
            pageState: isCard ? 'card' : 'search',
            hasQuery: Boolean(data.query?.trim()),
            resultsCount,
            hasCard: isCard,
            candidateName: null,
            isEligible: Boolean(data.card?.eligible),
            missingFacts: [],
            isClearanceReady: data.card?.clearance_readiness?.is_ready === true,
            isClearanceConfirmed: data.card?.latest_clearance?.status === 'confirmed',
        });
    }
    if (componentName === 'ProgramHead/Index' || componentName === 'ProgramHead/ProgramShow') {
        if (contextOverride) return programHeadOverviewTour(contextOverride as Parameters<typeof programHeadOverviewTour>[0]);
        const data = (props ?? {}) as {
            page_state?: string;
            programs?: { code?: string }[];
            cycle?: string | null;
            dashboard?: { program?: { code?: string }; cycle?: string | null; metrics?: { pending_review_count?: number; quota?: { capacity?: number; remaining?: number; configured?: boolean; over_capacity?: number } } } | null;
        };
        const programs = Array.isArray(data.programs) ? data.programs : [];
        return programHeadOverviewTour({
            entityKey: componentName === 'ProgramHead/Index' ? 'program-head-hub' : (data.dashboard?.program?.code ?? 'program-show'),
            safetyKey: `${data.page_state ?? 'ready'}:${programs.length}`,
            freshness: 'current',
            pageState: data.page_state ?? 'ready',
            programsCount: programs.length,
            cycle: data.cycle ?? data.dashboard?.cycle ?? null,
            firstProgramCode: programs[0]?.code ?? null,
            programCode: data.dashboard?.program?.code ?? null,
            pendingReviews: data.dashboard?.metrics?.pending_review_count ?? 0,
            quotaCapacity: data.dashboard?.metrics?.quota?.capacity ?? 0,
            quotaRemaining: data.dashboard?.metrics?.quota?.remaining ?? 0,
            quotaConfigured: Boolean(data.dashboard?.metrics?.quota?.configured),
            overCapacity: data.dashboard?.metrics?.quota?.over_capacity ?? 0,
        });
    }
    if (componentName === 'Staff/Home') {
        if (contextOverride) return staffOperationsDashboardTour(contextOverride as Parameters<typeof staffOperationsDashboardTour>[0]);
        const data = (props ?? {}) as {
            staff?: { name?: string; scope?: { office?: string } };
            dashboard?: { active_cycle?: { name?: string }; registrar?: unknown; guidance?: unknown; program_head?: unknown; my_activity?: unknown[] };
        };
        return staffOperationsDashboardTour({
            entityKey: 'staff-operations-hub',
            safetyKey: 'staff-home',
            freshness: 'current',
            staffOffice: data.staff?.scope?.office ?? 'Campus Administration',
            staffName: data.staff?.name ?? 'your account',
            activeCycleName: data.dashboard?.active_cycle?.name ?? null,
            hasRegistrar: Boolean(data.dashboard?.registrar),
            hasGuidance: Boolean(data.dashboard?.guidance),
            hasProgramHead: Boolean(data.dashboard?.program_head),
            activityCount: Array.isArray(data.dashboard?.my_activity) ? data.dashboard.my_activity.length : 0,
        });
    }
    if (componentName === 'Staff/Logs/Index') {
        const data = (props ?? {}) as { audit?: { can_supervise?: boolean; filters?: { view_scope?: string } }; presence?: unknown; can_export_audit?: boolean };
        const pageCtx = (context ?? {}) as StaffLogsGuideContext;
        return buildStaffLogsGuide({
            canSupervise: pageCtx.canSupervise ?? data.audit?.can_supervise === true,
            hasPresence: pageCtx.hasPresence ?? Boolean(data.presence),
            activeTab: pageCtx.activeTab,
            viewScope: pageCtx.viewScope ?? data.audit?.filters?.view_scope,
            canExport: pageCtx.canExport ?? data.can_export_audit === true,
        });
    }
    if (componentName === 'Staff/Profile/Show') {
        const data = (props ?? {}) as { page_state?: string; security?: { two_factor_confirmed?: boolean; mfa_status?: string; mfa_required?: boolean } | null };
        const pageCtx = (context ?? {}) as StaffProfileGuideContext;
        return buildStaffProfileGuide({
            pageState: pageCtx.pageState ?? data.page_state,
            mfaEnrolled: pageCtx.mfaEnrolled ?? (data.security?.two_factor_confirmed ?? data.security?.mfa_status === 'enrolled'),
            mfaRequired: pageCtx.mfaRequired ?? Boolean(data.security?.mfa_required),
            hasUnsavedChanges: pageCtx.hasUnsavedChanges,
        });
    }
    if (componentName === 'Staff/Personnel/Index') {
        const data = (props ?? {}) as { users?: { total?: number; data?: unknown[] }; can_manage_personnel?: boolean; can_full_hr?: boolean; can_delegate_ta?: boolean; can_delegate_setup?: boolean };
        const pageCtx = (context ?? {}) as StaffPersonnelIndexGuideContext;
        return buildStaffPersonnelIndexGuide({
            totalCount: pageCtx.totalCount ?? data.users?.total ?? data.users?.data?.length ?? 0,
            canManage: pageCtx.canManage ?? data.can_manage_personnel === true,
            canFullHr: pageCtx.canFullHr ?? data.can_full_hr === true,
            canDelegateTa: pageCtx.canDelegateTa ?? data.can_delegate_ta === true,
            canDelegateSetup: pageCtx.canDelegateSetup ?? data.can_delegate_setup === true,
            hasActiveFilters: pageCtx.hasActiveFilters,
        });
    }
    if (componentName === 'Staff/Personnel/Prepare') {
        const data = (props ?? {}) as { readiness?: { rows?: unknown[] }; can_create?: boolean; can_full_hr?: boolean };
        const pageCtx = (context ?? {}) as StaffPersonnelPrepareGuideContext;
        return buildStaffPersonnelPrepareGuide({
            coverageCount: pageCtx.coverageCount ?? data.readiness?.rows?.length ?? 0,
            canCreate: pageCtx.canCreate ?? data.can_create === true,
            canFullHr: pageCtx.canFullHr ?? data.can_full_hr === true,
            hasSelection: pageCtx.hasSelection,
            batchMode: pageCtx.batchMode,
        });
    }
    if (componentName === 'Staff/Personnel/Create') {
        const data = (props ?? {}) as { can_full_hr?: boolean };
        const pageCtx = (context ?? {}) as StaffPersonnelCreateGuideContext;
        return buildStaffPersonnelCreateGuide({
            canFullHr: pageCtx.canFullHr ?? data.can_full_hr === true,
            accountType: pageCtx.accountType,
            selectedOffice: pageCtx.selectedOffice,
            hasUnsavedChanges: pageCtx.hasUnsavedChanges,
        });
    }
    if (componentName === 'Staff/Personnel/Edit') {
        const data = (props ?? {}) as { can_full_hr?: boolean; is_support?: boolean; can_reset_password?: boolean };
        const pageCtx = (context ?? {}) as StaffPersonnelEditGuideContext;
        return buildStaffPersonnelEditGuide({
            canFullHr: pageCtx.canFullHr ?? data.can_full_hr === true,
            isSupport: pageCtx.isSupport ?? data.is_support === true,
            canResetPassword: pageCtx.canResetPassword ?? data.can_reset_password === true,
            selectedOffice: pageCtx.selectedOffice,
            hasUnsavedChanges: pageCtx.hasUnsavedChanges,
        });
    }
    if (componentName === 'Staff/Personnel/Rollover') {
        const data = (props ?? {}) as { cycles?: unknown[]; personnel?: unknown[]; can_full_hr?: boolean };
        const pageCtx = (context ?? {}) as StaffPersonnelRolloverGuideContext;
        return buildStaffPersonnelRolloverGuide({
            hasCycles: pageCtx.hasCycles ?? (data.cycles?.length ?? 0) > 0,
            personnelCount: pageCtx.personnelCount ?? data.personnel?.length ?? 0,
            activeTab: pageCtx.activeTab,
            canFullHr: pageCtx.canFullHr ?? data.can_full_hr === true,
            selectedCount: pageCtx.selectedCount,
        });
    }
    if (componentName === 'Staff/ApplicantScan') {
        const data = (props ?? {}) as { page_state?: string; scan_result?: { state?: string } | null };
        const pageCtx = (context ?? {}) as StaffApplicantScanGuideContext;
        return buildStaffApplicantScanGuide({
            pageState: pageCtx.pageState ?? data.page_state,
            isScanning: pageCtx.isScanning,
            isResolving: pageCtx.isResolving,
            hasResultDialog: pageCtx.hasResultDialog,
            scanState: pageCtx.scanState ?? data.scan_result?.state ?? null,
        });
    }
    if (componentName === 'Staff/ApplicantActionHub') {
        const data = (props ?? {}) as { page_state?: string; attempt?: { id?: number | null }; destinations?: unknown[] };
        const pageCtx = (context ?? {}) as StaffApplicantActionHubGuideContext;
        return buildStaffApplicantActionHubGuide({
            pageState: pageCtx.pageState ?? data.page_state,
            destinationsCount: pageCtx.destinationsCount ?? data.destinations?.length ?? 0,
            hasPrintSlot: pageCtx.hasPrintSlot ?? Boolean(data.attempt?.id),
        });
    }
    if (componentName === 'ProgramHead/ApplicantShow') {
        const data = (props ?? {}) as {
            page_state?: string;
            record?: {
                tier?: string;
                lifecycle?: string;
                legacy_program_mutation_blocked?: boolean;
                selection?: { selection_program?: string | null } | null;
                follow_ups?: unknown[];
            } | null;
        };
        const pageCtx = (context ?? {}) as ProgramHeadApplicantShowGuideContext;
        return buildProgramHeadApplicantShowGuide({
            pageState: pageCtx.pageState ?? data.page_state,
            tier: pageCtx.tier ?? data.record?.tier ?? null,
            lifecycle: pageCtx.lifecycle ?? data.record?.lifecycle ?? null,
            canDecline: pageCtx.canDecline ?? Boolean(
                data.record?.tier === 'B'
                && data.record?.selection?.selection_program
                && !data.record?.legacy_program_mutation_blocked,
            ),
            followUpsCount: pageCtx.followUpsCount ?? data.record?.follow_ups?.length ?? 0,
        });
    }
    if (componentName === 'Import/Review') {
        const data = (props ?? {}) as {
            batch?: { status?: string; total_rows?: number };
            rows?: unknown[] | { total?: number; data?: unknown[] };
            review_mode?: string;
            can_approve?: boolean;
            office_view_mode?: string | null;
            capabilities?: { can_approve_import?: boolean; approve?: boolean; can_resume?: boolean; can_view_scores?: boolean; can_import_scores?: boolean };
        };
        const pageCtx = context as {
            batchStatus?: string | null;
            reviewMode?: string | null;
            isRegistrar?: boolean;
            isGuidance?: boolean;
            canApprove?: boolean;
            totalRows?: number;
        } | undefined;
        const mode = pageCtx?.reviewMode ?? data.review_mode ?? 'standard';
        const isRegistrar = pageCtx?.isRegistrar ?? (
            ['registrar_consent', 'applicant_consent'].includes(mode)
            || (data.office_view_mode === 'registrar' && mode !== 'guidance_execution')
        );
        const isGuidance = pageCtx?.isGuidance ?? (
            mode === 'guidance_execution'
            || Boolean(data.capabilities?.can_resume || data.capabilities?.can_view_scores || data.capabilities?.can_import_scores)
        );
        const rawTotal = Array.isArray(data.rows) ? data.rows.length : (data.rows?.total ?? data.rows?.data?.length);
        return buildImportReviewGuide({
            batchStatus: pageCtx?.batchStatus ?? data.batch?.status ?? null,
            reviewMode: mode,
            isRegistrar,
            isGuidance,
            canApprove: pageCtx?.canApprove ?? Boolean(data.can_approve ?? data.capabilities?.can_approve_import ?? data.capabilities?.approve),
            totalRows: pageCtx?.totalRows ?? data.batch?.total_rows ?? rawTotal,
        });
    }
    if (componentName === 'Reports/Index') {
        const data = (props ?? {}) as { report?: { cycles?: unknown[]; analytics?: { academic_scope?: { can_filter_department?: boolean; can_filter_program?: boolean } } } };
        const pageCtx = (context ?? {}) as ReportsIndexGuideContext;
        return buildReportsIndexGuide({
            activeTab: pageCtx.activeTab,
            hasAnalytics: pageCtx.hasAnalytics ?? Boolean(data.report?.analytics),
            canFilterDept: pageCtx.canFilterDept ?? Boolean(data.report?.analytics?.academic_scope?.can_filter_department),
            canFilterProgram: pageCtx.canFilterProgram ?? Boolean(data.report?.analytics?.academic_scope?.can_filter_program),
            cycleCount: pageCtx.cycleCount ?? data.report?.cycles?.length ?? 0,
            printQueueCount: pageCtx.printQueueCount,
        });
    }
    if (componentName === 'Notifications/Index') {
        const data = (props ?? {}) as { auth?: { user?: { is_applicant?: boolean } }; notifications?: { unread_count?: number; recent?: unknown[]; queue_active?: boolean } | null };
        const pageCtx = (context ?? {}) as NotificationsIndexGuideContext;
        return buildNotificationsIndexGuide({
            isApplicant: pageCtx.isApplicant ?? Boolean(data.auth?.user?.is_applicant),
            unavailable: pageCtx.unavailable ?? data.notifications === null,
            totalCount: pageCtx.totalCount ?? data.notifications?.recent?.length ?? 0,
            unreadCount: pageCtx.unreadCount ?? data.notifications?.unread_count ?? 0,
            isQueueActive: pageCtx.isQueueActive ?? Boolean(data.notifications?.queue_active),
            hasProjectionError: pageCtx.hasProjectionError,
        });
    }
    const communicationsGuide = resolveCommunicationsGuide(componentName, _url, props);
    if (communicationsGuide) return communicationsGuide;
    if (componentName === 'Examination/Index') {
        const data = (props ?? {}) as {
            page_state?: string;
            selected_cycle_id?: number | string | null;
            cycles?: { id?: number | string; is_active?: boolean; exam_scheduling_requires_acceptance?: boolean }[];
            sessions?: { status?: string; booking_mode?: string; capacity?: number; assigned_count?: number }[];
        };
        const headerContext = contextOverride as Parameters<typeof examSessionsTour>[0] | undefined;
        if (headerContext) return examSessionsTour(headerContext);
        const sessions = data.sessions ?? [];
        const draftCount = sessions.filter((session) => session.status === 'draft').length;
        const publishedCount = sessions.filter((session) => session.status === 'published').length;
        const openReservationCount = sessions.filter((session) => session.booking_mode === 'open_for_reservation').length;
        const staffOnlyCount = sessions.filter((session) => session.booking_mode === 'staff_only').length;
        const selectedCycle = (data.cycles ?? []).find((cycle) => (
            data.selected_cycle_id != null
                ? String(cycle.id) === String(data.selected_cycle_id)
                : cycle.is_active === true
        ));
        const selectedCycleAllowsPendingScheduling = selectedCycle?.exam_scheduling_requires_acceptance === false;
        return examSessionsTour({
            entityKey: 'exam-sessions-hub',
            safetyKey: `${data.page_state ?? 'ready'}:${sessions.length}:${draftCount}:${publishedCount}:0:${openReservationCount}:${selectedCycleAllowsPendingScheduling}`,
            freshness: 'current',
            pageState: data.page_state ?? 'ready',
            sessionsCount: sessions.length,
            draftCount,
            publishedCount,
            openReservationCount,
            staffOnlyCount,
            selectedSessionsCount: 0,
            totalCapacity: sessions.reduce((total, session) => total + (session.capacity ?? 0), 0),
            totalAssigned: sessions.reduce((total, session) => total + (session.assigned_count ?? 0), 0),
            selectedCycleAllowsPendingScheduling,
        });
    }
    if (componentName === 'Examination/Show') {
        const data = (props ?? {}) as {
            session?: { code?: string; status?: string };
            assigned_applicants?: unknown[];
            is_publishable?: boolean;
            publish_block_reason?: string | null;
        };
        return buildExamSessionDetailGuide({
            code: data.session?.code,
            status: data.session?.status,
            assignedCount: data.assigned_applicants?.length ?? 0,
            canPublish: data.is_publishable === true,
            publishBlockReason: data.publish_block_reason,
        });
    }
    if (componentName === 'Examination/Waitlist') {
        const data = (props ?? {}) as {
            waitlist?: {
                readiness?: string;
                applicants?: { data?: unknown[]; total?: number };
                counts?: { ready?: number; not_ready?: number };
                filters?: { pool_blocker?: string; pool_program?: string };
            } | null;
            can_manage?: boolean;
        };
        return buildExamWaitlistGuide({
            readiness: data.waitlist?.readiness,
            totalCount: data.waitlist?.applicants?.total,
            visibleCount: data.waitlist?.applicants?.data?.length ?? 0,
            readyCount: data.waitlist?.counts?.ready,
            notReadyCount: data.waitlist?.counts?.not_ready,
            blocker: data.waitlist?.filters?.pool_blocker,
            program: data.waitlist?.filters?.pool_program,
            canManage: data.can_manage === true,
        });
    }
    if (componentName === 'Examination/BulkCreate') {
        const data = (props ?? {}) as {
            cycles?: { id?: number | string }[];
            rooms?: unknown[];
            test_kits?: unknown[];
            default_cycle_id?: number | string | null;
        };
        const cycles = data.cycles ?? [];
        return buildExamBulkCreateGuide({
            cycleCount: cycles.length,
            roomCount: data.rooms?.length ?? 0,
            testKitCount: data.test_kits?.length ?? 0,
            defaultCycleAvailable: data.default_cycle_id != null &&
                cycles.some((cycle) => String(cycle.id) === String(data.default_cycle_id)),
        });
    }
    if (componentName === 'Release/PrintBatch') return buildReleasePrintBatchGuide();
    if (componentName === 'Release/ResultSheet') return buildReleaseResultSheetGuide();
    if (componentName === 'Release/ResultSheetBulk') return buildReleaseResultSheetBulkGuide();
    const outcomeGuideDefinition = resolveApplicantOutcomeGuide(componentName, props);
    if (outcomeGuideDefinition) return outcomeGuideDefinition;
    const page = pages.find(([name]) => name === componentName);
    if (!page) {
        const directFactory = publicAndIdentityGuideFactories[`page:${componentName}`];
        return directFactory ? directFactory() : undefined;
    }
    const [, , key, title, domain, text, guidePersona = staff] = page;
    return existingFactories[key]?.() ?? publicAndIdentityGuideFactories[key]?.() ?? {
        id: key,
        revision: 1,
        title: `${title} Guide`,
        domain,
        persona: guidePersona,
        start: 'overview',
        steps: [{
            id: 'overview',
            phase: 'overview',
            title,
            text,
            emotion: 'hi',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: complete },
        }],
    };
}
