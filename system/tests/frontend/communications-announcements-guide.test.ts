import { describe, expect, it } from 'vitest';
import { buildAnnouncementsGuide } from '../../resources/js/lib/walkthrough/tours/communications-announcements';

describe('staff announcements walkthrough', () => {
    it('describes the empty authorized list without promising unavailable actions', () => {
        const guide = buildAnnouncementsGuide({
            pageState: 'ready',
            visibleCount: 0,
            totalCount: 0,
            status: 'all',
            placement: 'all',
            canManage: false,
            canPublish: false,
            hasPublishers: false,
        });

        expect(guide.id).toBe('page:Communications/Index');
        const copy = guide.steps.map((step) => step.text).join(' ');
        expect(copy).toContain('No announcements are currently shown');
        expect(copy).not.toContain('New announcement action is available');
        expect(guide.steps.some((step) => step.target?.dataTour === 'announcements-heading')).toBe(true);
    });

    it('describes a populated filtered page and scopes mutation guidance to available controls', () => {
        const guide = buildAnnouncementsGuide({
            pageState: 'ready',
            visibleCount: 2,
            totalCount: 7,
            status: 'draft',
            placement: 'program',
            canManage: true,
            canPublish: true,
            hasPublishers: true,
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(text).toContain('Draft');
        expect(text).toContain('Program placement');
        expect(text).toContain('2 announcements');
        expect(text).toContain('7 matching records');
        expect(text).toContain('available to your account');
        expect(text).not.toContain('publishes automatically');
    });

    it('does not imply create or publish authority when workspace actions are unavailable', () => {
        const guide = buildAnnouncementsGuide({
            pageState: 'ready',
            visibleCount: 1,
            totalCount: 1,
            status: 'all',
            placement: 'all',
            canManage: true,
            canPublish: true,
            hasPublishers: false,
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(text).toContain('no publisher is currently available');
        expect(text).not.toContain('New announcement button is available');
    });

    it('returns a text-only unavailable explanation for denied or missing page context', () => {
        const denied = buildAnnouncementsGuide({ pageState: 'denied' });
        const unknown = buildAnnouncementsGuide();

        expect(denied.steps).toHaveLength(1);
        expect(denied.steps[0].text).toContain('not available under your current access');
        expect(denied.steps[0].target).toBeUndefined();
        expect(unknown.steps.map((step) => step.text).join(' ')).toContain('currently shown in this workspace');
        expect(unknown.steps[0].target).toBeUndefined();
    });
});
