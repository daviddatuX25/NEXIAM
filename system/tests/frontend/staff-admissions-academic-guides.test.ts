// @vitest-environment jsdom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';
import {
    buildApplicantAdmissionSupportGuide,
    buildNotificationsIndexGuide,
    buildProgramHeadApplicantShowGuide,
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
} from '../../resources/js/lib/walkthrough/tours/admissions-staff-guides';
import { buildEnrollmentEligibilityTour } from '../../resources/js/lib/walkthrough/tours/enrollment-eligibility';
import { buildProgramHeadOverviewTour } from '../../resources/js/lib/walkthrough/tours/program-head-overview';
import { buildStaffOperationsTour } from '../../resources/js/lib/walkthrough/tours/staff-operations-dashboard';

const ROOT = resolve(__dirname, '../..');

function readPage(relativePath: string): string {
    return readFileSync(resolve(ROOT, relativePath), 'utf8');
}

describe('admissions-staff modular guides', () => {
    it('builds state-aware ApplicantAdmissionSupport guidance without exposing PII', () => {
        const denied = buildApplicantAdmissionSupportGuide({ pageState: 'denied', role: 'guidance' });
        expect(denied.id).toBe('page:Admission/ApplicantAdmissionSupport');
        expect(denied.steps).toHaveLength(1);
        expect(denied.steps.every((step) => !step.target)).toBe(true);
        expect(denied.steps[0].text).toMatch(/Review support information and visible controls/);

        const readyGuidance = buildApplicantAdmissionSupportGuide({
            pageState: 'ready',
            role: 'guidance',
            resultReady: false,
            hasCmi: true,
            canOpenDiscussion: true,
        });
        expect(readyGuidance.steps.length).toBeGreaterThanOrEqual(3);
        expect(readyGuidance.steps[0].target).toEqual({ dataTour: 'support-workspace-tabs' });
        const guidanceCopy = readyGuidance.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(guidanceCopy).toMatch(/Review support information and visible controls/);
        expect(guidanceCopy).toMatch(/locked until this examinee’s completed individual result is ready/i);

        const readyPh = buildApplicantAdmissionSupportGuide({
            pageState: 'ready',
            role: 'program_head',
            canOpenDiscussion: false,
        });
        expect(readyPh.steps[0].target).toEqual({ dataTour: 'support-workspace-tabs' });
        expect(readyPh.steps.map((s) => s.text).join(' ')).toMatch(/departmental review/i);
    });

    it('builds Staff/Logs/Index guidance covering audit vs presence, Manila time, and scope boundaries', () => {
        const withPresence = buildStaffLogsGuide({
            canSupervise: true,
            hasPresence: true,
            activeTab: 'presence',
            viewScope: 'office',
            canExport: true,
        });
        expect(withPresence.id).toBe('page:Staff/Logs/Index');
        expect(withPresence.steps[0].target).toEqual({ dataTour: 'logs-header' });
        expect(withPresence.steps[1].target).toEqual({ dataTour: 'logs-timezone-notice' });
        expect(withPresence.steps[2].target).toEqual({ dataTour: 'logs-view-tabs' });
        const copy = withPresence.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(copy).toMatch(/Manila time \(UTC\+08:00\)/);
        expect(copy).toMatch(/polling does not count as activity/i);
        expect(copy).toMatch(/never spotlighted/i);

        const ownOnly = buildStaffLogsGuide({
            canSupervise: false,
            hasPresence: false,
            activeTab: 'audit',
            viewScope: 'own',
            canExport: false,
        });
        expect(ownOnly.steps.length).toBeGreaterThanOrEqual(3);
        expect(ownOnly.steps.map((s) => s.text).join(' ')).toMatch(/personal activity trail/i);
    });

    it('keeps Staff/Profile/Show and Staff/Personnel/{Create,Edit} strictly text-only and state-aware', () => {
        const dirtyProfile = buildStaffProfileGuide({
            pageState: 'ready',
            mfaEnrolled: true,
            mfaRequired: true,
            hasUnsavedChanges: true,
        });
        expect(dirtyProfile.id).toBe('page:Staff/Profile/Show');
        expect(dirtyProfile.steps.length).toBeGreaterThanOrEqual(3);
        expect(dirtyProfile.steps.every((step) => !step.target)).toBe(true);
        const profileCopy = dirtyProfile.steps.map((s) => s.text).join(' ');
        expect(profileCopy).toMatch(/unsaved profile edits/i);
        expect(profileCopy).toMatch(/Two-factor authentication is currently enrolled/i);

        const confirmEmail = buildStaffProfileGuide({ pageState: 'confirm_email' });
        expect(confirmEmail.steps.every((step) => !step.target)).toBe(true);
        expect(confirmEmail.steps[0].text).toMatch(/pending staff email change/i);

        const createGuide = buildStaffPersonnelCreateGuide({
            canFullHr: true,
            accountType: 'permanent',
            selectedOffice: 'program',
            hasUnsavedChanges: true,
        });
        expect(createGuide.id).toBe('page:Staff/Personnel/Create');
        expect(createGuide.steps.every((step) => !step.target)).toBe(true);
        expect(createGuide.steps.map((s) => s.text).join(' ')).toMatch(/Academic office is selected/i);

        const editGuide = buildStaffPersonnelEditGuide({
            canFullHr: false,
            isSupport: true,
            canResetPassword: false,
            selectedOffice: 'registrar',
            hasUnsavedChanges: true,
        });
        expect(editGuide.id).toBe('page:Staff/Personnel/Edit');
        expect(editGuide.steps.every((step) => !step.target)).toBe(true);
        expect(editGuide.steps.map((s) => s.text).join(' ')).toMatch(/Support staff accounts keep their natural office-bound role/i);
    });

    it('builds safe Staff/Personnel/{Index,Prepare,Rollover} guides without credential spotlights', () => {
        const indexGuide = buildStaffPersonnelIndexGuide({
            totalCount: 12,
            canManage: true,
            canFullHr: false,
            canDelegateTa: true,
            hasActiveFilters: true,
        });
        expect(indexGuide.id).toBe('page:Staff/Personnel/Index');
        expect(indexGuide.steps.map((step) => step.target?.dataTour)).toEqual([
            'personnel-filter-toolbar',
            'personnel-directory-list',
            'personnel-header-actions',
        ]);
        expect(indexGuide.steps.map((s) => s.text).join(' ')).toMatch(/12 records/i);

        const prepareGuide = buildStaffPersonnelPrepareGuide({
            coverageCount: 3,
            canCreate: true,
            canFullHr: true,
            batchMode: true,
        });
        expect(prepareGuide.id).toBe('page:Staff/Personnel/Prepare');
        expect(prepareGuide.steps[0].target).toEqual({ dataTour: 'personnel-prepare-coverage-heading' });
        expect(prepareGuide.steps.map((s) => s.text).join(' ')).toMatch(/3 coverage rows/i);

        const rolloverIncumbents = buildStaffPersonnelRolloverGuide({
            hasCycles: true,
            personnelCount: 5,
            activeTab: 'rollover',
            canFullHr: true,
            selectedCount: 2,
        });
        expect(rolloverIncumbents.steps[0].target).toEqual({ dataTour: 'personnel-rollover-heading' });
        expect(rolloverIncumbents.steps.map((s) => s.text).join(' ')).toMatch(/5 active accounts.*2 currently selected/i);

        const rolloverOnboarding = buildStaffPersonnelRolloverGuide({
            hasCycles: true,
            personnelCount: 5,
            activeTab: 'onboarding',
            canFullHr: false,
        });
        expect(rolloverOnboarding.steps[0].target).toEqual({ dataTour: 'personnel-rollover-onboarding-heading' });
    });

    it('defers Staff/ApplicantScan during active scan/lookup and separates locator from authority', () => {
        const deferred = buildStaffApplicantScanGuide({ pageState: 'ready', isScanning: true });
        expect(deferred.id).toBe('page:Staff/ApplicantScan');
        expect(deferred.steps).toHaveLength(1);
        expect(deferred.steps[0].target).toBeNull();
        expect(deferred.steps[0].text).toMatch(/Finish the active camera scan/i);

        const idle = buildStaffApplicantScanGuide({ pageState: 'ready', scanState: 'no_destination' });
        expect(idle.steps.length).toBeGreaterThanOrEqual(3);
        expect(idle.steps[1].target).toEqual({ dataTour: 'scan-reveal-heading' });
        const copy = idle.steps.map((s) => s.text).join(' ');
        expect(copy).toMatch(/verifies identity only/i);
        expect(copy).toMatch(/no authorized destination/i);
    });

    it('builds Reports/Index and Notifications/Index guides within strict safety contracts', () => {
        const reports = buildReportsIndexGuide({
            hasAnalytics: true,
            canFilterDept: true,
            cycleCount: 2,
            printQueueCount: 1,
        });
        expect(reports.id).toBe('page:Reports/Index');
        expect(reports.title).toBe('Reports Guide');
        expect(reports.steps.map((step) => step.target?.dataTour)).toEqual([
            'reports-scope-header',
            'reports-distributions',
            'reports-exports-hub',
        ]);
        const reportsCopy = reports.steps.map((s) => s.text).join(' ');
        expect(reportsCopy).toMatch(/reports and filters available to your account/i);
        expect(reportsCopy).toMatch(/aggregates remain within authorized scope/i);
        expect(reportsCopy).toMatch(/does not generate a certified export file/i);

        const staffNotifs = buildNotificationsIndexGuide({
            isApplicant: false,
            unavailable: false,
            totalCount: 4,
            unreadCount: 2,
            isQueueActive: true,
        });
        expect(staffNotifs.id).toBe('page:Notifications/Index');
        expect(staffNotifs.persona).toBe('staff-copilot');
        expect(staffNotifs.steps[0].target).toEqual({ dataTour: 'notifications-heading' });
        expect(staffNotifs.steps.map((s) => s.text).join(' ')).toMatch(/4 recent notifications \(2 unread\)/);
        expect(staffNotifs.steps.map((s) => s.text).join(' ')).toMatch(/Queued or retrying notifications/i);

        const applicantNotifs = buildNotificationsIndexGuide({
            isApplicant: true,
            unavailable: true,
        });
        expect(applicantNotifs.persona).toBe('applicant-mentor');
        expect(applicantNotifs.steps[0].target).toEqual({ dataTour: 'notifications-heading' });
    });
});

describe('upgraded enrollment-eligibility, program-head-overview, and staff-operations guides', () => {
    it('adapts enrollment-eligibility between search and card states without leaking applicant names', () => {
        const searchGuide = buildEnrollmentEligibilityTour({
            entityKey: 'search',
            safetyKey: 'search',
            freshness: 'current',
            pageState: 'search',
            hasQuery: true,
            resultsCount: 3,
            hasCard: false,
            candidateName: 'Secret Name',
            isEligible: false,
            missingFacts: [],
        });
        expect(searchGuide.steps[1].target).toEqual({ dataTour: 'eligibility-table' });
        expect(searchGuide.steps.map((s) => s.text).join(' ')).not.toContain('Secret Name');

        const cardGuide = buildEnrollmentEligibilityTour({
            entityKey: '44',
            safetyKey: 'card',
            freshness: 'current',
            pageState: 'card',
            hasQuery: false,
            resultsCount: 0,
            hasCard: true,
            candidateName: 'Secret Name',
            isEligible: true,
            missingFacts: [],
            isClearanceConfirmed: true,
            canReopenClearance: true,
        });
        expect(cardGuide.steps.map((s) => s.target)).toEqual([
            { dataTour: 'eligibility-card-summary' },
            { dataTour: 'pre-clearance-milestones' },
            { dataTour: 'document-requirements-panel' },
            { dataTour: 'admission-clearance-heading' },
        ]);
        const cardCopy = cardGuide.steps.map((s) => s.text).join(' ');
        expect(cardCopy).toContain('Admission Clearance is confirmed in NEXIAM');
        expect(cardCopy).not.toContain('Secret Name');
    });

    it('adapts program-head-overview cleanly across denied, index, and program detail views', () => {
        const denied = buildProgramHeadOverviewTour({
            entityKey: 'hub',
            safetyKey: 'denied',
            freshness: 'current',
            pageState: 'denied',
            programsCount: 0,
            cycle: null,
            firstProgramCode: null,
        });
        expect(denied.steps).toHaveLength(1);
        expect(denied.steps.every((s) => !s.target)).toBe(true);

        const indexGuide = buildProgramHeadOverviewTour({
            entityKey: 'hub',
            safetyKey: 'ready',
            freshness: 'current',
            pageState: 'ready',
            programsCount: 2,
            cycle: 'AY 2026-2027',
            firstProgramCode: 'BSIT',
        });
        expect(indexGuide.steps[0].target).toEqual({ dataTour: 'program-head-index-heading' });
        expect(indexGuide.steps.map((s) => s.text).join(' ')).toContain('2 programs assigned');

        const showGuide = buildProgramHeadOverviewTour({
            entityKey: 'bsit',
            safetyKey: 'show',
            freshness: 'current',
            pageState: 'ready',
            programsCount: 1,
            cycle: 'AY 2026-2027',
            firstProgramCode: 'BSIT',
            programCode: 'BSIT',
            pendingReviews: 4,
            quotaCapacity: 120,
            quotaRemaining: 30,
            quotaConfigured: true,
        });
        expect(showGuide.steps.map((s) => s.target)).toEqual([
            { dataTour: 'program-head-show-heading' },
            { dataTour: 'program-head-kpis' },
            { dataTour: 'program-head-candidate-tabs' },
            { dataTour: 'program-head-filter-toolbar' },
        ]);
        const showCopy = showGuide.steps.map((s) => s.text).join(' ');
        expect(showCopy).toContain('4 pending departmental review');
        expect(showCopy).toContain('Registrar Step 7');
        expect(showCopy).not.toMatch(/real.?time|four rosters/i);
    });

    it('enriches staff-operations-dashboard while preserving test invariants', () => {
        const tour = buildStaffOperationsTour({
            entityKey: 'staff-operations-hub',
            safetyKey: 'k',
            freshness: 'current',
            staffOffice: 'registrar',
            staffName: 'Alex',
            activeCycleName: 'AY 2026-2027',
            hasRegistrar: true,
            hasGuidance: false,
            hasProgramHead: false,
            activityCount: 3,
        });
        expect(tour.steps).toHaveLength(3);
        expect(tour.steps.every((s) => Boolean(s.target?.dataTour))).toBe(true);
        const copy = tour.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(copy).toContain('currently available to Alex');
        expect(copy).toContain('AY 2026-2027');
        expect(copy).toContain('this main section organizes KPIs, progress meters, and priority queues for Registrar operations'.replace(/^t/, 'T'));
        expect(copy).toContain('3 recent activity entries');
    });
});

describe('Svelte page surface, tourKey, and safe spotlight bindings', () => {
    const surfaceAndTourKeyPages = [
        ['resources/js/Pages/Admission/Index.svelte', 'page:Admission/Index', 'tourKey="page:Admission/Index"'],
        ['resources/js/Pages/Admission/Show.svelte', 'page:Admission/Show', 'tourKey="page:Admission/Show"'],
        ['resources/js/Pages/Admission/Create.svelte', 'page:Admission/Create', 'tourKey="page:Admission/Create"'],
        ['resources/js/Pages/Admission/Edit.svelte', 'page:Admission/Edit', 'tourKey="page:Admission/Edit"'],
        ['resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte', 'page:Admission/ApplicantAdmissionSupport', 'tourKey="page:Admission/ApplicantAdmissionSupport"'],
        ['resources/js/Pages/Registrar/EnrollmentEligibility.svelte', 'enrollment-eligibility', 'tourKey="enrollment-eligibility"'],
        ['resources/js/Pages/ProgramHead/Index.svelte', 'program-head-overview', 'tourKey="program-head-overview"'],
        ['resources/js/Pages/ProgramHead/ProgramShow.svelte', 'program-head-overview', 'tourKey="program-head-overview"'],
        ['resources/js/Pages/Staff/Home.svelte', 'staff-operations-dashboard', 'tourKey="staff-operations-dashboard"'],
        ['resources/js/Pages/Staff/Logs/Index.svelte', 'page:Staff/Logs/Index', 'tourKey="page:Staff/Logs/Index"'],
        ['resources/js/Pages/Staff/Profile/Show.svelte', 'page:Staff/Profile/Show', 'page:Staff/Profile/Show'],
        ['resources/js/Pages/Staff/Personnel/Index.svelte', 'page:Staff/Personnel/Index', 'tourKey="page:Staff/Personnel/Index"'],
        ['resources/js/Pages/Staff/Personnel/Prepare.svelte', 'page:Staff/Personnel/Prepare', 'tourKey="page:Staff/Personnel/Prepare"'],
        ['resources/js/Pages/Staff/Personnel/Create.svelte', 'page:Staff/Personnel/Create', 'page:Staff/Personnel/Create'],
        ['resources/js/Pages/Staff/Personnel/Edit.svelte', 'page:Staff/Personnel/Edit', 'page:Staff/Personnel/Edit'],
        ['resources/js/Pages/Staff/Personnel/Rollover.svelte', 'page:Staff/Personnel/Rollover', 'tourKey="page:Staff/Personnel/Rollover"'],
        ['resources/js/Pages/Staff/ApplicantScan.svelte', 'page:Staff/ApplicantScan', 'tourKey="page:Staff/ApplicantScan"'],
        ['resources/js/Pages/Staff/ApplicantActionHub.svelte', 'page:Staff/ApplicantActionHub', 'tourKey="page:Staff/ApplicantActionHub"'],
        ['resources/js/Pages/ProgramHead/ApplicantShow.svelte', 'page:ProgramHead/ApplicantShow', 'tourKey="page:ProgramHead/ApplicantShow"'],
        ['resources/js/Pages/Reports/Index.svelte', 'page:Reports/Index', 'pageKey="page:Reports/Index"'],
        ['resources/js/Pages/Notifications/Index.svelte', 'page:Notifications/Index', 'tourKey="page:Notifications/Index"'],
    ] as const;

    it.each(surfaceAndTourKeyPages)('%s declares matching data-xiam-surface and explicit tour wiring', (file, surface, tourMarker) => {
        const source = readPage(file);
        expect(source).toContain(`data-xiam-surface="${surface}"`);
        expect(source).toContain(tourMarker);
    });

    it('builds PII-safe ApplicantActionHub and ProgramHead/ApplicantShow guides', () => {
        const hub = buildStaffApplicantActionHubGuide({
            pageState: 'ready',
            destinationsCount: 2,
            hasPrintSlot: true,
        });
        expect(hub.id).toBe('page:Staff/ApplicantActionHub');
        expect(hub.steps[0].target).toEqual({ dataTour: 'applicant-action-hub-overview' });
        expect(hub.steps[0].text).toContain('2 authorized workflow destinations');

        const phDenied = buildProgramHeadApplicantShowGuide({ pageState: 'denied' });
        expect(phDenied.steps).toHaveLength(1);
        expect(phDenied.allowAskAi).toBe(false);

        const phTierB = buildProgramHeadApplicantShowGuide({
            pageState: 'ready',
            tier: 'B',
            lifecycle: 'selection_pending_ack',
            canDecline: true,
            followUpsCount: 1,
        });
        expect(phTierB.steps.length).toBeGreaterThanOrEqual(3);
        expect(phTierB.steps.map((s) => s.target?.dataTour)).toEqual([
            'program-head-applicant-summary-card',
            'program-head-applicant-body',
            'program-head-applicant-actions',
        ]);
        expect(phTierB.steps.map((s) => s.text).join(' ')).toContain('Tier B (protected full record)');
        expect(phTierB.steps.map((s) => s.text).join(' ')).toContain('explicit reason');
    });

    it('declares matching data-tour-spotlight anchors for every spotlight target in this packet', () => {
        const expectedAnchors = [
            ['resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte', 'support-workspace-tabs'],
            ['resources/js/Pages/Registrar/EnrollmentEligibility.svelte', 'eligibility-table'],
            ['resources/js/Pages/Registrar/EnrollmentEligibility.svelte', 'pre-clearance-milestones'],
            ['resources/js/Pages/Registrar/EnrollmentEligibility.svelte', 'admission-clearance-heading'],
            ['resources/js/Pages/ProgramHead/Index.svelte', 'program-head-index-heading'],
            ['resources/js/Pages/ProgramHead/ProgramShow.svelte', 'program-head-show-heading'],
            ['resources/js/Pages/ProgramHead/ProgramShow.svelte', 'program-head-kpis'],
            ['resources/js/Pages/ProgramHead/ProgramShow.svelte', 'program-head-candidate-tabs'],
            ['resources/js/Pages/Staff/Logs/Index.svelte', 'logs-timezone-notice'],
            ['resources/js/Pages/Staff/Logs/Index.svelte', 'logs-view-tabs'],
            ['resources/js/Pages/Staff/Personnel/Index.svelte', 'personnel-filter-toolbar'],
            ['resources/js/Pages/Staff/Personnel/Prepare.svelte', 'personnel-prepare-coverage-heading'],
            ['resources/js/Pages/Staff/Personnel/Rollover.svelte', 'personnel-rollover-heading'],
            ['resources/js/Pages/Staff/Personnel/Rollover.svelte', 'personnel-rollover-onboarding-heading'],
            ['resources/js/Pages/Staff/ApplicantScan.svelte', 'scan-reveal-heading'],
            ['resources/js/Pages/Staff/ApplicantActionHub.svelte', 'applicant-action-hub-overview'],
            ['resources/js/Pages/Notifications/Index.svelte', 'notifications-heading'],
        ] as const;

        for (const [file, dataTour] of expectedAnchors) {
            const source = readPage(file);
            expect(source).toMatch(new RegExp(`data-tour="${dataTour}"[^>]*data-tour-spotlight`));
        }
    });
});
