import { resolveTour } from './resolver';
import type { ResolvedTour, TourContextBase, TourDefinition, TourFactory } from './types';
import { admissionSupportTour } from './tours/admission-support';
import { applicantAccessKeySafetyTour } from './tours/applicant-access-key-safety';
import { applicantApplyGuideTour } from './tours/applicant-apply-guide';
import { applicantConsultationTour } from './tours/applicant-consultation';
import { applicantExamScheduleTour } from './tours/applicant-exam-schedule';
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
import { examSessionsTour } from './tours/exam-sessions';
import { programHeadOverviewTour } from './tours/program-head-overview';
import { releaseBatchReleasingTour } from './tours/release-batch-releasing';
import { setupReadinessHubTour } from './tours/setup-readiness-hub';
import { resolveSetupAiCenterGuide } from './tours/setup-ai-center';
import { publicAndIdentityGuideFactories } from './tours/public-and-identity-guides';
import { staffOperationsDashboardTour } from './tours/staff-operations-dashboard';
import { xiamKnowledgeTour } from './tours/xiam-knowledge';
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

type RawTourEntry = TourDefinition<any> | TourFactory<any>;

const tours: Record<string, RawTourEntry> = {
    'admission-support': admissionSupportTour,
    'applicant-access-key-safety': applicantAccessKeySafetyTour,
    'applicant-apply-guide': applicantApplyGuideTour,
    'applicant-consultation': applicantConsultationTour,
    'applicant-exam-schedule': applicantExamScheduleTour,
    'applicant-my-application': applicantMyApplicationTour,
    'applicant-portal': applicantPortalTour,
    'applicant-program-choice': applicantProgramChoiceTour,
    'applicant-qr': applicantQrTour,
    'assessment-grading-dashboard': assessmentGradingDashboardTour,
    'assessment-omr-camera-scanner': assessmentOmrCameraScannerTour,
    'consultation-hub': consultationHubTour,
    'consultation-scheduling': consultationSchedulingTour,
    'data-ingestion': dataIngestionTour,
    'enrollment-eligibility': enrollmentEligibilityTour,
    'exam-materials': examMaterialsTour,
    'exam-monitoring': examMonitoringTour,
    'exam-sessions': examSessionsTour,
    'program-head-overview': programHeadOverviewTour,
    'release-batch-releasing': releaseBatchReleasingTour,
    'setup-readiness-hub': setupReadinessHubTour,
    'staff-operations-dashboard': staffOperationsDashboardTour,
    'xiam-knowledge': xiamKnowledgeTour,
    'page:Admission/ApplicantAdmissionSupport': buildApplicantAdmissionSupportGuide,
    'page:Admission/Index': buildAdmissionIndexGuide,
    'page:Admission/Show': buildAdmissionShowGuide,
    'page:Admission/Create': buildAdmissionCreateGuide,
    'page:Admission/Edit': buildAdmissionEditGuide,
    'page:Release/PrintBatch': buildReleasePrintBatchGuide,
    'page:Release/ResultSheet': buildReleaseResultSheetGuide,
    'page:Release/ResultSheetBulk': buildReleaseResultSheetBulkGuide,
    'page:Staff/Logs/Index': buildStaffLogsGuide,
    'page:Staff/Profile/Show': buildStaffProfileGuide,
    'page:Staff/Personnel/Index': buildStaffPersonnelIndexGuide,
    'page:Staff/Personnel/Prepare': buildStaffPersonnelPrepareGuide,
    'page:Staff/Personnel/Create': buildStaffPersonnelCreateGuide,
    'page:Staff/Personnel/Edit': buildStaffPersonnelEditGuide,
    'page:Staff/Personnel/Rollover': buildStaffPersonnelRolloverGuide,
    'page:Staff/ApplicantScan': buildStaffApplicantScanGuide,
    'page:Staff/ApplicantActionHub': buildStaffApplicantActionHubGuide,
    'page:ProgramHead/ApplicantShow': buildProgramHeadApplicantShowGuide,
    'page:Import/Review': buildImportReviewGuide,
    'page:Reports/Index': buildReportsIndexGuide,
    'page:Notifications/Index': buildNotificationsIndexGuide,
    'page:Setup/AiCenter': resolveSetupAiCenterGuide,
    'page:Communications/Create': () => buildCommunicationsAnnouncementFormGuide({ mode: 'create' }),
    'page:Communications/Edit': () => buildCommunicationsAnnouncementFormGuide({ mode: 'edit' }),
    'page:Communications/Homepage/Index': buildCommunicationsHomepageGuide,
    'page:Communications/Policies/Create': () => buildCommunicationsPolicyFormGuide({ mode: 'create' }),
    'page:Communications/Policies/Edit': () => buildCommunicationsPolicyFormGuide({ mode: 'edit' }),
    'page:Admission/Inquiries/Show': buildAdmissionInquiryThreadGuide,
    'page:Consultation/ConsultationSessionCreate': () => buildConsultationSessionFormGuide({ mode: 'create' }),
    'page:Consultation/ConsultationSessionEdit': () => buildConsultationSessionFormGuide({ mode: 'edit' }),
    'page:Consultation/ConsultationSessionShow': buildConsultationSessionShowGuide,
    'page:Consultation/Waitlist': buildConsultationWaitlistGuide,
    'page:Consultation/OnlineEncounter': buildConsultationOnlineEncounterGuide,
    'page:Examination/DirectAssessment/Create': buildDirectAssessmentCreateGuide,
    'page:Assessment/GradingSession': buildGradingSessionGuide,
    'page:Assessment/GradingScoreInput': buildGradingScoreInputGuide,
    'page:Assessment/Omr/CameraSensor': buildOmrCameraSensorGuide,
    ...publicAndIdentityGuideFactories,
};

export function getTour<C extends TourContextBase = TourContextBase>(
    tourKey: string,
    context?: Readonly<C>,
): ResolvedTour | null {
    const raw = tours[tourKey];
    if (!raw) return null;
    return resolveTour(raw, context);
}
export function hasTour(tourKey: string): boolean {
    return Object.prototype.hasOwnProperty.call(tours, tourKey);
}
export function listTourKeys(): string[] {
    return Object.keys(tours);
}
