// @vitest-environment jsdom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Release/ResultSheet',
    url: '/release/print/sessions/1/applicants/10',
    props: {
        auth: { user: { id: 1, name: 'Staff Reviewer' } },
        errors: {},
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    },
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => pageMock,
        router: {
            get: vi.fn(),
            post: vi.fn(),
            put: vi.fn(),
            delete: vi.fn(),
            visit: vi.fn(),
            reload: vi.fn(),
            on: () => () => {},
        },
    };
});

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));

import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { walkthroughCoordinator, walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';
import { buildGradingDashboardTour } from '../../resources/js/lib/walkthrough/tours/assessment-grading-dashboard';
import { buildExamMonitoringTour } from '../../resources/js/lib/walkthrough/tours/exam-monitoring';
import { buildReleaseBatchReleasingTour } from '../../resources/js/lib/walkthrough/tours/release-batch-releasing';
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
    buildOmrCameraSensorGuide,
} from '../../resources/js/lib/walkthrough/tours/operations-lifecycle-guides';
import GradingScoreInput from '../../resources/js/Pages/Assessment/GradingScoreInput.svelte';
import CameraSensor from '../../resources/js/Pages/Assessment/Omr/CameraSensor.svelte';
import ResultSheet from '../../resources/js/Pages/Release/ResultSheet.svelte';
import ResultSheetBulk from '../../resources/js/Pages/Release/ResultSheetBulk.svelte';

const pageSource = (relativePath: string) =>
    readFileSync(resolve(import.meta.dirname ?? `${process.cwd()}/tests/frontend`, '../../resources/js/Pages', relativePath), 'utf8');

function combinedText(definition: ReturnType<typeof buildCommunicationsHomepageGuide>): string {
    return resolveTour(definition, {}).steps.map((step) => `${step.title} ${step.text}`).join(' ');
}

beforeEach(() => {
    walkthroughCoordinator.cancelActiveSession();
    vi.stubGlobal(
        'matchMedia',
        vi.fn(() => ({
            matches: true,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        })),
    );
});

afterEach(() => {
    cleanup();
    walkthroughCoordinator.cancelActiveSession();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
});

describe('operations lifecycle guide factories', () => {
    it('builds state-aware Communications Create/Edit, Policy form, Homepage, and Inquiry Thread guides', () => {
        const createMissingPublishers = buildCommunicationsAnnouncementFormGuide({
            mode: 'create',
            hasPublishers: false,
            canSave: false,
        });
        expect(createMissingPublishers.id).toBe('page:Communications/Create');
        expect(createMissingPublishers.steps).toHaveLength(3);
        expect(createMissingPublishers.steps.map((step) => step.target?.dataTour)).toEqual([
            'announcement-content-section',
            'announcement-preview-section',
            'announcement-publication-section',
        ]);
        expect(combinedText(createMissingPublishers)).toContain('No authorized publishing sources');

        const editWithdrawn = buildCommunicationsAnnouncementFormGuide({
            mode: 'edit',
            status: 'withdrawn',
            canSave: false,
        });
        expect(editWithdrawn.id).toBe('page:Communications/Edit');
        expect(combinedText(editWithdrawn)).toContain('withdrawn and is read-only');

        const homepageStories = buildCommunicationsHomepageGuide({
            pageState: 'ready',
            activeTab: 'stories',
            previewMode: 'live',
            storiesCount: 3,
        });
        expect(homepageStories.id).toBe('page:Communications/Homepage/Index');
        expect(homepageStories.steps[0].target).toEqual({
            dataTour: 'communications-homepage-heading',
            scopeKey: 'page:Communications/Homepage/Index',
        });
        expect(combinedText(homepageStories)).toContain('3 stories');
        expect(combinedText(homepageStories)).toContain('Live Page (/)');

        const policyForm = buildCommunicationsPolicyFormGuide({
            mode: 'edit',
            canSaveAndPublish: true,
        });
        expect(policyForm.id).toBe('page:Communications/Policies/Edit');
        expect(policyForm.steps.map((step) => step.target?.dataTour)).toEqual([
            'policy-workspace-tabs',
            'policy-details-section',
            'policy-history-aside',
        ]);
        expect(combinedText(policyForm)).toContain('Publish after saving is optional');

        const inquiryThread = buildAdmissionInquiryThreadGuide({ pageState: 'ready' });
        expect(inquiryThread.id).toBe('page:Admission/Inquiries/Show');
        expect(inquiryThread.steps).toHaveLength(3);
        expect(inquiryThread.steps.map((step) => step.target?.dataTour)).toEqual([
            'messages-thread-header',
            'messages-conversation',
            'messages-inbox-pane',
        ]);
        expect(combinedText(inquiryThread)).toContain('Never share credentials');

        const deniedInquiry = buildAdmissionInquiryThreadGuide({ pageState: 'denied' });
        expect(deniedInquiry.steps).toHaveLength(1);
        expect(deniedInquiry.steps[0].target).toBeUndefined();
    });

    it('builds multi-step Consultation CRUD, Show, Waitlist, and OnlineEncounter guides with safe spotlights', () => {
        const createForm = buildConsultationSessionFormGuide({
            mode: 'create',
            bookingMode: 'staff_only',
            autoAssignEnabled: true,
        });
        expect(createForm.id).toBe('page:Consultation/ConsultationSessionCreate');
        expect(createForm.steps).toHaveLength(3);
        expect(createForm.steps.map((step) => step.target?.dataTour)).toEqual([
            'consultation-session-form-fields',
            'consultation-session-booking-mode',
            'consultation-session-preview',
        ]);
        expect(combinedText(createForm)).toContain('Auto-Assign is currently enabled');

        const editForm = buildConsultationSessionFormGuide({
            mode: 'edit',
            bookingMode: 'open_for_reservation',
            sessionCode: 'RD-09',
        });
        expect(editForm.id).toBe('page:Consultation/ConsultationSessionEdit');
        expect(combinedText(editForm)).toContain('RD-09');
        expect(combinedText(editForm)).toContain('Self-booking');

        const sessionShow = buildConsultationSessionShowGuide({
            pageState: 'ready',
            sessionCode: 'RD-12',
            status: 'draft',
            assignedCount: 4,
            capacity: 20,
            isPublishable: false,
            publishBlockReason: 'No room assigned',
        });
        expect(sessionShow.id).toBe('page:Consultation/ConsultationSessionShow');
        expect(sessionShow.steps[0].target).toEqual({
            dataTour: 'consultation-session-overview',
            scopeKey: 'page:Consultation/ConsultationSessionShow',
        });
        expect(combinedText(sessionShow)).toContain('No room assigned');

        const waitlist = buildConsultationWaitlistGuide({
            pageState: 'ready',
            totalCount: 15,
            readyCount: 10,
            notReadyCount: 5,
            canManage: true,
        });
        expect(waitlist.id).toBe('page:Consultation/Waitlist');
        expect(waitlist.steps[0].target).toEqual({
            dataTour: 'consultation-waitlist-scope',
            scopeKey: 'page:Consultation/Waitlist',
        });
        expect(combinedText(waitlist)).toContain('10 ready for Release Day and 5 not yet ready');

        const encounter = buildConsultationOnlineEncounterGuide({
            pageState: 'ready',
            canControl: true,
            hasScoreSummary: true,
        });
        expect(encounter.id).toBe('page:Consultation/OnlineEncounter');
        expect(encounter.allowAskAi).toBe(false);
        expect(encounter.steps.every((step) => step.target === undefined)).toBe(true);
        expect(combinedText(encounter)).toContain('finalized score summary');
    });

    it('builds Examination Monitoring, DirectAssessment, GradingSession, ScoreInput, CameraSensor, and Release Index guides', () => {
        const monitoringIndex = resolveTour(buildExamMonitoringTour, {
            entityKey: 'exam-monitoring',
            safetyKey: 'ready',
            freshness: 'current',
            pageState: 'ready',
            isLive: true,
            sessionsCount: 2,
            activeRoomsCount: 1,
            totalRoomsCount: 2,
            totalScheduled: 40,
            presentCount: 30,
            absentCount: 10,
            absencePercent: 25,
            absenceWarning: true,
            canManage: true,
        });
        expect(monitoringIndex.steps.map((step) => step.target).filter(Boolean)).toEqual([
            { dataTour: 'monitoring-controls', scopeKey: 'exam-monitoring' },
            { dataTour: 'monitoring-telemetry', scopeKey: 'exam-monitoring' },
            { dataTour: 'monitoring-checkin', scopeKey: 'exam-monitoring' },
        ]);
        expect(monitoringIndex.steps.map((step) => step.text).join(' ')).toContain('25%');

        const monitoringLive = resolveTour(buildExamMonitoringTour, {
            entityKey: 'exam-monitoring:1',
            safetyKey: 'ready',
            freshness: 'stale',
            pageState: 'ready',
            isLive: true,
            sessionsCount: 1,
            activeRoomsCount: 1,
            totalRoomsCount: 1,
            totalScheduled: 20,
            presentCount: 18,
            absentCount: 2,
            absencePercent: 10,
            absenceWarning: false,
            canManage: true,
            isSessionDetail: true,
            sessionCode: 'EX-101',
            sessionStatus: 'in_progress',
            isOnline: false,
        });
        expect(monitoringLive.steps.every((step) => step.target === null)).toBe(true);
        expect(monitoringLive.allowAskAi).toBe(false);
        expect(monitoringLive.steps.map((step) => step.text).join(' ')).toContain('EX-101');
        expect(monitoringLive.steps.map((step) => step.text).join(' ')).toContain('no network connection');

        const directCreate = buildDirectAssessmentCreateGuide({
            cyclesCount: 2,
            kitVersionsCount: 3,
            eligibleCount: 8,
            selectedCount: 2,
        });
        expect(directCreate.steps[0].target).toEqual({
            dataTour: 'direct-assessment-overview',
            scopeKey: 'page:Examination/DirectAssessment/Create',
        });

        const gradingSession = buildGradingSessionGuide({
            sessionCode: 'EX-20',
            isFinalOnly: true,
            scoredCount: 10,
            pendingCount: 2,
            canFinalize: false,
        });
        expect(gradingSession.steps[0].target).toEqual({
            dataTour: 'grading-session-progress',
            scopeKey: 'page:Assessment/GradingSession',
        });
        expect(combinedText(gradingSession)).toContain('Final Scores Only');

        const scoreInput = buildGradingScoreInputGuide({
            isIndividualFrozen: true,
            canWrite: false,
        });
        expect(scoreInput.allowAskAi).toBe(false);
        expect(scoreInput.steps.every((step) => step.target === undefined)).toBe(true);
        expect(combinedText(scoreInput)).toContain('individual applicant result is frozen');

        const cameraSensor = buildOmrCameraSensorGuide({ sensorState: 'ready', hasPairingId: true });
        expect(cameraSensor.persona).toBe('exam-administrator-guide');
        expect(cameraSensor.allowAskAi).toBe(false);
        expect(cameraSensor.steps.every((step) => step.target === undefined)).toBe(true);
        expect(combinedText(cameraSensor)).toContain('currently connected');

        const gradingDenied = resolveTour(buildGradingDashboardTour, {
            entityKey: 'grading',
            safetyKey: 'denied',
            freshness: 'current',
            pageState: 'denied',
        });
        expect(gradingDenied.steps).toHaveLength(1);
        expect(gradingDenied.steps[0].target).toBeNull();

        const releaseReady = resolveTour(buildReleaseBatchReleasingTour, {
            entityKey: 'release',
            safetyKey: 'ready',
            freshness: 'current',
            pageState: 'ready',
            hasActiveTemplate: true,
            activeTemplateName: 'Official Rating v2',
            canManageTemplates: true,
            sessionsCount: 4,
            totalExaminees: 120,
            totalReleased: 80,
            finalizedSessionsCount: 3,
        });
        expect(releaseReady.steps.map((step) => step.target).filter(Boolean)).toEqual([
            { dataTour: 'release-filter-toolbar', scopeKey: 'release-batch-releasing' },
            { dataTour: 'release-active-template', scopeKey: 'release-batch-releasing' },
            { dataTour: 'release-batch-sessions', scopeKey: 'release-batch-releasing' },
            { dataTour: 'release-sessions-list', scopeKey: 'release-batch-releasing' },
        ]);
        expect(releaseReady.steps.map((step) => step.text).join(' ')).toContain('Official Rating v2');
    });
});

describe('packet page launcher and spotlight safety contracts', () => {
    it.each([
        ['Communications/Homepage/Index.svelte', 'page:Communications/Homepage/Index', 'communications-homepage-heading'],
        ['Communications/Policies/Index.svelte', 'page:Communications/Policies/Index', 'policies-workspace-heading'],
        ['Knowledge/Index.svelte', 'xiam-knowledge-governance', 'knowledge-workspace-heading'],
        ['Consultation/ConsultationSessionShow.svelte', 'page:Consultation/ConsultationSessionShow', 'consultation-session-overview'],
        ['Consultation/Waitlist.svelte', 'page:Consultation/Waitlist', 'consultation-waitlist-heading'],
        ['Examination/MonitoringIndex.svelte', 'exam-monitoring', 'monitoring-telemetry'],
        ['Examination/DirectAssessment/Create.svelte', 'page:Examination/DirectAssessment/Create', 'direct-assessment-overview'],
        ['Assessment/Grading.svelte', 'assessment-grading-dashboard', 'grading-sessions-list'],
        ['Assessment/GradingSession.svelte', 'page:Assessment/GradingSession', 'grading-session-progress'],
        ['Release/Index.svelte', 'release-batch-releasing', 'release-active-template'],
    ])('%s declares surface %s and singleton spotlight %s', (file, surface, spotlightTour) => {
        const source = pageSource(file);
        expect(source).toContain(surface);
        expect(source).toContain(`data-tour="${spotlightTour}"`);
        expect(source).toContain('data-tour-spotlight');
        expect(source).toMatch(/tourKey=|TourTriggerGlyph|CommunicationsGuideTrigger/);
    });

    it.each([
        'Consultation/OnlineEncounter.svelte',
        'Assessment/GradingScoreInput.svelte',
        'Assessment/Omr/Capture.svelte',
        'Assessment/Omr/Scanner.svelte',
        'Assessment/Omr/CameraSensor.svelte',
    ])('%s keeps no spotlight targets on sensitive/form/task pages', (file) => {
        const source = pageSource(file);
        expect(source).not.toContain('data-tour-spotlight');
    });

    it('renders explicit launchers and safe container spotlights on Release/ResultSheet and Release/ResultSheetBulk', async () => {
        pageMock.component = 'Release/ResultSheet';
        pageMock.url = '/release/print/sessions/1/applicants/10';
        const single = render(ResultSheet, {
            props: { applicant: { name: 'Candidate One', reference: 'APP-001', document_id: 9 } },
        });
        expect(single.container.querySelectorAll('[data-tour-spotlight]').length).toBeGreaterThanOrEqual(3);
        await fireEvent.click(screen.getByRole('button', { name: 'Result sheet guide' }));
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Close tour' }));
        single.unmount();

        pageMock.component = 'Release/ResultSheetBulk';
        pageMock.url = '/release/print/sessions/1/preview';
        const bulk = render(ResultSheetBulk, {
            props: { session: { code: 'EX-1', exam_session_id: 1 }, pdfPreviews: [] },
        });
        expect(bulk.container.querySelectorAll('[data-tour-spotlight]').length).toBeGreaterThanOrEqual(3);
        await fireEvent.click(screen.getByRole('button', { name: 'Bulk result sheets guide' }));
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        bulk.unmount();
    });

    it('renders explicit text-only launchers on CameraSensor and GradingScoreInput', async () => {
        const sensor = render(CameraSensor, {
            props: { pairCode: 'A1B2C3', endpoints: { join: '/camera/join' } },
        });
        expect(sensor.container.querySelectorAll('[data-tour-spotlight]')).toHaveLength(0);
        expect(walkthroughLaunchBlocked()).toBe(false);
        await fireEvent.click(screen.getByRole('button', { name: 'Paired OMR Camera Guide' }));
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Close tour' }));
        sensor.unmount();

        pageMock.component = 'Assessment/GradingScoreInput';
        pageMock.url = '/grading/sessions/1/attempts/10';
        const scoreInput = render(GradingScoreInput, {
            props: {
                can_write: true,
                has_scoring_profile: true,
                selected_test_kit_version_id: 3,
                grading_status: 'open',
                attempt: { id: 10, name: 'Examinee', reference_code: 'APP-010' },
                domains: [],
                urls: { update: '/scoring/sessions/1/attempts/10/scores' },
            },
        });
        expect(scoreInput.container.querySelectorAll('[data-tour-spotlight]')).toHaveLength(0);
        await fireEvent.click(screen.getByRole('button', { name: 'Score Entry Guide' }));
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        scoreInput.unmount();
    });

    it('resolves Import/Review guide safely across Registrar and Guidance modes without row spotlights', () => {
        const reg = resolvePageGuide('Import/Review', '/imports/4/review', {
            batch: { status: 'pending_approval', total_rows: 12 },
            review_mode: 'registrar_consent',
            can_approve: true,
        });
        expect(reg?.id).toBe('page:Import/Review');
        expect(reg?.allowAskAi).toBe(false);
        expect(reg?.steps[0].target).toEqual({ dataTour: 'import-review-summary' });
        expect(reg?.steps[0].text).toContain('Registrar');
        expect(reg?.steps[0].text).toContain('12 total rows');

        const guidance = resolvePageGuide('Import/Review', '/imports/4/review', {
            batch: { status: 'pending_approval', total_rows: 8 },
            review_mode: 'guidance_execution',
        });
        expect(guidance?.steps[0].text).toContain('Guidance');
        expect(guidance?.steps[2].text).toContain('waiting on Registrar approval');
    });
});
