// @vitest-environment jsdom
import { afterEach, expect, it } from 'vitest';
import { WalkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';
import { PAGE_GUIDE_COVERAGE, getPageGuideCoverage, resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

const scope = { accountId: 'release-guide-actor', institutionId: 'institution-one', workspaceId: null, surface: 'staff' as const, key: 'release-guide-scope' };

afterEach(() => localStorage.clear());

it.each([
    ['Release/PrintBatch', '/release/print/sessions/12', /print-job.*physical print-confirmation/i, ['release-print-batch-toolbar', 'release-print-batch-counts', 'release-print-batch-roster']],
    ['Release/ResultSheet', '/release/print/sessions/12/applicants/45', /does not print, issue, deliver, or hand over/i, ['release-result-sheet-toolbar', 'release-result-sheet-print-actions', 'release-result-sheet-preview']],
    ['Release/ResultSheetBulk', '/release/print/sessions/12/preview', /does not submit a print job or confirm physical printing/i, ['release-bulk-sheet-toolbar', 'release-bulk-sheet-print-action', 'release-bulk-sheet-preview']],
] as const)('provides a 3-step manual replay with safe spotlight targets for %s', (component, url, expectedText, expectedTargets) => {
    const coverage = getPageGuideCoverage(component, url)!;
    const guide = resolvePageGuide(component, url, {})!;

    expect(guide.steps.length).toBeGreaterThanOrEqual(3);
    expect(guide.steps.map((step) => step.target?.dataTour)).toEqual(expectedTargets);
    expect(guide.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
    expect(guide.steps.map((step) => step.text).join(' ')).toMatch(expectedText);

    const coordinator = new WalkthroughCoordinator({ storage: localStorage });
    coordinator.configure({ scope, records: [], persistenceAvailable: false });
    const pageKey = coverage.progressKey ?? `page:${coverage.componentName}`;
    expect(coordinator.beginManual(pageKey, guide.revision, guide.id)?.kind).toBe('manual-first');
    coordinator.finish(guide.id, 'completed', 'continue-work');
    expect(coordinator.beginManual(pageKey, guide.revision, guide.id)?.kind).toBe('manual-replay');
});
it('records one canonical registry entry for both result-print route families', () => {
    const expectedRoutes: Record<string, readonly string[]> = {
        'Release/PrintBatch': [
            '/release/print/sessions/{examSession}',
            '/release/print/batches/{gradingSession}',
        ],
        'Release/ResultSheet': [
            '/release/print/sessions/{examSession}/applicants/{attempt}',
            '/release/print/batches/{gradingSession}/applicants/{attempt}',
        ],
        'Release/ResultSheetBulk': [
            '/release/print/sessions/{examSession}/preview',
            '/release/print/batches/{gradingSession}/preview',
        ],
    };

    for (const [component, routes] of Object.entries(expectedRoutes)) {
        const entries = PAGE_GUIDE_COVERAGE.filter((entry) => entry.componentName === component);

        expect(entries).toHaveLength(1);
        expect(entries[0]?.routePatterns).toEqual(routes);
    }
});
