import { describe, expect, it } from 'vitest';
import { PAGE_GUIDE_COVERAGE, resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import {
    buildAdmissionsNotificationsGuide,
    buildExaminationNotificationsGuide,
    buildNotificationDocumentTemplateGuide,
    buildNotificationMessageTemplateGuide,
    buildNotificationOccurrenceGuide,
    buildNotificationOverviewGuide,
    buildNotificationTemplateInspectionGuide,
    buildResultsNotificationsGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-notifications';

function guideText(guide: { steps: { text: string }[] }): string {
    return guide.steps.map((step) => step.text).join(' ');
}

describe('setup notification walkthroughs', () => {
    it('describes channel state and filtered operational activity without implying a send', () => {
        const guide = buildNotificationOverviewGuide({
            pageState: 'ready',
            canManage: false,
            activeChannelCount: 2,
            channelCount: 3,
            visibleOccurrenceCount: 4,
            totalOccurrenceCount: 11,
        });
        const text = guideText(guide);

        expect(guide.id).toBe('page:Setup/Notifications');
        expect(text).toContain('2 of 3 system delivery channels are active');
        expect(text).toContain('4 occurrences are shown on this page out of 11 matching records');
        expect(text).toContain('This guide does not send, retry, or change notifications');
        expect(guide.steps.map((step) => step.target?.dataTour)).toEqual([
            'notification-channels-heading',
            'notification-desks-heading',
            'notification-activity-heading',
        ]);
    });

    it('explains admissions cycle and template state as separate from delivery', () => {
        const guide = buildAdmissionsNotificationsGuide({
            pageState: 'ready',
            noticeCount: 3,
            draftCount: 1,
            canManage: true,
            hasActiveCycle: false,
        });
        const text = guideText(guide);

        expect(guide.id).toBe('page:Setup/Notifications/Admissions');
        expect(text).toContain('No active academic year is available');
        expect(text).toContain('1 has a draft');
        expect(text).toContain('drafting, previewing, and saving do not deliver a notice');
        expect(text).toContain('Do not treat this guide as an instruction to send, publish, activate a notice, or change policy');
        expect(guide.steps[0].target?.dataTour).toBe('admissions-notice-families-heading');
        expect(guide.steps[1].target?.dataTour).toBe('admissions-notification-rules-heading');
    });

    it('explains examination overrides and result release governance', () => {
        const examination = buildExaminationNotificationsGuide({
            noticeCount: 2,
            draftCount: 0,
            canManage: false,
            hasActiveCycle: true,
            overrideCount: 4,
        });
        const results = buildResultsNotificationsGuide({ noticeCount: 1, canManage: true });

        expect(guideText(examination)).toContain('4 session-specific overrides are shown');
        expect(guideText(examination)).toContain('publication snapshots can take precedence');
        expect(guideText(results)).toContain('Official score release and consultation workflows govern results notices');
        expect(guideText(results)).toContain('does not release scores or invite applicants');
        expect(examination.steps[1].target?.dataTour).toBe('examination-notification-rules');
        expect(results.steps[0].target?.dataTour).toBe('results-notice-families-heading');
        expect(results.steps[1].target?.dataTour).toBe('results-notification-rules');
    });

    it('distinguishes failed resend from unconfirmed-outcome review and unavailable retry', () => {
        const failed = buildNotificationOccurrenceGuide({ canRetry: true, hasRetryableFailure: true });
        const unknown = buildNotificationOccurrenceGuide({ canRetry: true, hasUnknownOutcome: true });
        const deniedRetry = buildNotificationOccurrenceGuide({ canRetry: false, hasRetryableFailure: true });

        expect(guideText(failed)).toContain('A failed delivery may offer a resend action');
        expect(guideText(failed)).toContain('requires a reason');
        expect(guideText(unknown)).toContain('acknowledging duplicate-delivery risk');
        expect(guideText(unknown)).toContain('the original may already have arrived');
        expect(guideText(deniedRetry)).toContain('Retry controls are unavailable to this account');
        expect(guideText(deniedRetry)).not.toContain('A failed delivery may offer a resend action');
        expect(failed.steps[0].target?.dataTour).toBe('notification-occurrence-summary');
        expect(failed.steps[1].target?.dataTour).toBe('notification-recipient-deliveries-heading');
        expect(failed.steps[2].target?.dataTour).toBe('notification-history-heading');
    });

    it('distinguishes message drafts, previews, publication, and read-only historical versions', () => {
        const saved = buildNotificationMessageTemplateGuide({ status: 'saved', supportsPdf: true });
        const dirty = buildNotificationMessageTemplateGuide({ status: 'dirty' });
        const historical = buildNotificationMessageTemplateGuide({ readOnly: true, status: 'saved' });

        expect(guideText(saved)).toContain('saved draft; that draft is not the active published notice');
        expect(guideText(saved)).toContain('optional PDF document is managed separately');
        expect(guideText(saved)).toContain('test email is a real test delivery');
        expect(guideText(saved)).toContain('Do not publish or send from this walkthrough');
        expect(guideText(dirty)).toContain('unsaved message edits');
        expect(guideText(historical)).toContain('historical message version is read-only');
        expect(saved.steps.every((step) => step.target === undefined)).toBe(true);
    });
    it('distinguishes system, metadata-only, and historical template inspections', () => {
        const system = buildNotificationTemplateInspectionGuide({ authoringMode: 'builtin', activeVersion: 3, publishedVersionCount: 3 });
        const metadata = buildNotificationTemplateInspectionGuide({ authoringMode: 'custom', canEdit: false, hasDraft: true });
        const historical = buildNotificationTemplateInspectionGuide({ authoringMode: 'builtin', isHistoricalInspection: true });

        expect(system.id).toBe('page:Setup/Notifications/Templates/Studio');
        expect(guideText(system)).toContain('system-managed template preview');
        expect(guideText(system)).toContain('3 published versions are listed; active version 3');
        expect(guideText(metadata)).toContain('metadata-only view');
        expect(guideText(metadata)).toContain('retained draft is distinct');
        expect(guideText(historical)).toContain('protected historical inspection');
        expect(guideText(historical)).toContain('does not edit, publish, or send a notice');
        expect(system.steps[0].target?.dataTour).toBe('notification-template-view');
        expect(system.steps[1].target?.dataTour).toBe('notification-template-history-heading');
    });


    it('distinguishes document draft, PDF check, and ready version from message delivery', () => {
        const dirty = buildNotificationDocumentTemplateGuide({ status: 'Unsaved changes', hasDraft: true });
        const checked = buildNotificationDocumentTemplateGuide({ status: 'Saved', previewCurrent: true, hasDraft: true });
        const stale = buildNotificationDocumentTemplateGuide({ status: 'Stale' });

        expect(guideText(dirty)).toContain('unsaved changes');
        expect(guideText(dirty)).toContain('Check PDF renders and validates');
        expect(guideText(checked)).toContain('current PDF check matches the document render');
        expect(guideText(checked)).toContain('not automatically attached');
        expect(guideText(stale)).toContain('current document state is stale');
        expect(guideText(checked)).toContain('This guide does not save, publish, or send anything');
        expect(checked.steps.every((step) => step.target === undefined)).toBe(true);
    });

    it('starts every notification guide on its first valid step', () => {
        const guides = [
            buildNotificationOverviewGuide(),
            buildAdmissionsNotificationsGuide(),
            buildExaminationNotificationsGuide(),
            buildResultsNotificationsGuide(),
            buildNotificationOccurrenceGuide(),
            buildNotificationMessageTemplateGuide(),
            buildNotificationDocumentTemplateGuide(),
            buildNotificationTemplateInspectionGuide(),
        ];

        for (const guide of guides) {
            expect(guide.start).toBe(guide.steps[0]?.id);
        }
    });

    it('resolves each notification page with its live header context', () => {
        const cases: { component: string; url: string; id: string; context: Record<string, unknown>; text: string }[] = [
            { component: 'Setup/Notifications', url: '/setup/notifications', id: 'page:Setup/Notifications', context: { activeChannelCount: 2, channelCount: 3, visibleOccurrenceCount: 4, totalOccurrenceCount: 11 }, text: '2 of 3 system delivery channels are active' },
            { component: 'Setup/Notifications/Admissions', url: '/setup/notifications/admissions', id: 'page:Setup/Notifications/Admissions', context: { noticeCount: 3, draftCount: 1, canManage: true, hasActiveCycle: false }, text: 'No active academic year is available' },
            { component: 'Setup/Notifications/Examination', url: '/setup/notifications/examination', id: 'page:Setup/Notifications/Examination', context: { noticeCount: 2, overrideCount: 4 }, text: '4 session-specific overrides are shown' },
            { component: 'Setup/Notifications/Results', url: '/setup/notifications/results', id: 'page:Setup/Notifications/Results', context: { noticeCount: 1 }, text: 'Official score release and consultation workflows govern results notices' },
            { component: 'Setup/Notifications/Occurrence', url: '/setup/notifications/occurrences/42', id: 'page:Setup/Notifications/Occurrence', context: { deliveryCount: 1, canRetry: true, hasUnknownOutcome: true }, text: 'unconfirmed outcome may offer review/resend' },
            { component: 'Setup/Notifications/Templates/Message', url: '/setup/notifications/admissions/offer/message', id: 'page:Setup/Notifications/Templates/Message', context: { status: 'dirty', supportsPdf: true }, text: 'unsaved message edits' },
            { component: 'Setup/Notifications/Templates/PhysicalDocument', url: '/setup/notifications/admissions/offer/physical-document', id: 'page:Setup/Notifications/Templates/PhysicalDocument', context: { status: 'Stale', hasDraft: true }, text: 'current document state is stale' },
            { component: 'Setup/Notifications/Templates/Studio', url: '/setup/notifications/admissions/offer/studio', id: 'page:Setup/Notifications/Templates/Studio', context: { authoringMode: 'builtin', activeVersion: 3, publishedVersionCount: 3 }, text: 'system-managed template preview' },
        ];

        for (const testCase of cases) {
            const guide = resolvePageGuide(testCase.component, testCase.url, {}, testCase.context);

            expect(guide?.id).toBe(testCase.id);
            expect(guideText(guide!)).toContain(testCase.text);
        }
    });
    it('keeps every registered page guide on a valid first step', () => {
        const invalidGuides = PAGE_GUIDE_COVERAGE.flatMap((entry) => {
            const route = entry.componentName === 'Setup/EducationCatalog/Index'
                ? '/setup/education-catalogs/schools'
                : entry.componentName === 'Setup/EducationCatalog/Form'
                    ? '/setup/education-catalogs/schools/create'
                    : entry.routePatterns[0] ?? '/';
            const guide = resolvePageGuide(entry.componentName, route, {});

            return !guide || !guide.steps.some((step) => step.id === guide.start)
                ? [entry.componentName]
                : [];
        });

        expect(invalidGuides).toEqual([]);
    });

    it('returns text-only access guidance for unavailable pages', () => {
        const guide = buildNotificationOverviewGuide({ pageState: 'denied' });

        expect(guide.steps).toHaveLength(1);
        expect(guide.start).toBe('unavailable');
        expect(guide.steps[0].target).toBeUndefined();
        expect(guideText(guide)).toContain('not available under your current access');
    });
});
