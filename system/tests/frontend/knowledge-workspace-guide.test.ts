import { describe, expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

const headingTarget = 'knowledge-workspace-heading';

describe('knowledge workspace walkthrough', () => {
    it.each([
        ['/communications/faqs', 'xiam-knowledge-governance', 'FAQs'],
        ['/communications/policies/internal', 'page:Knowledge/Internal/Index', 'Internal procedures'],
    ])('resolves %s with its actual guide identity and safe catalog targets', (url, id, title) => {
        const guide = resolvePageGuide('Knowledge/Index', url, { workspace: url.endsWith('/internal') ? 'internal' : 'faqs', sources: [] });

        expect(guide?.id).toBe(id);
        expect(guide?.title).toBe(`${title} Guide`);
        expect(guide?.steps.filter((step) => step.target).map((step) => step.target?.dataTour)).toEqual([
            headingTarget,
            'knowledge-catalog-filters',
            'knowledge-catalog-list',
            'content-public-internal-tabs',
        ]);
        expect(guide?.steps.map((step) => step.text).join(' ')).toContain(title === 'FAQs' ? 'does not publish it' : 'staff-only policy and procedure sources');
    });

    it('keeps list guidance safe for empty and populated workspace states without leaking source titles', () => {
        for (const sources of [[], [{ id: 7, title: 'Restricted source' }]]) {
            const guide = resolvePageGuide('Knowledge/Index', '/communications/faqs', { workspace: 'faqs', sources });
            const listSteps = guide?.steps.slice(1);

            expect(listSteps?.length).toBeGreaterThanOrEqual(2);
            expect(listSteps?.map((step) => step.text).join(' ')).not.toContain('Restricted source');
        }
    });

    it('preserves text-only denied guidance without targeting workspace records', () => {
        const guide = resolvePageGuide('Knowledge/Index', '/communications/policies/internal', { page_state: 'denied' });

        expect(guide?.id).toBe('page:Knowledge/Internal/Index');
        expect(guide?.steps).toHaveLength(1);
        expect(guide?.steps[0].text).toContain('cannot grant access or show restricted records');
        expect(guide?.steps[0].target).toBeUndefined();
    });

    it('keeps the existing Xiam replay entry point wired to the FAQ guide', () => {
        const guide = resolvePageGuide('Knowledge/Index', '/communications/faqs', {});

        expect(guide?.id).toBe('xiam-knowledge-governance');
        expect(guide?.steps[0].target?.dataTour).toBe(headingTarget);
    });
});
