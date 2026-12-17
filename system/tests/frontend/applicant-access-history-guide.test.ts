import { describe, expect, it } from 'vitest';
import { resolveApplicantAccessHistoryGuide } from '../../resources/js/lib/walkthrough/tours/applicant-access-history';

const filters = {
    category: 'all',
    actor_office: 'all',
    search: '',
    sort: 'newest',
};

function resultText(hasHistory: boolean, hasVisibleResults: boolean, currentFilters = filters): string {
    const guide = resolveApplicantAccessHistoryGuide({ hasHistory, hasVisibleResults, filters: currentFilters });
    return guide.steps[2].text as string;
}

describe('applicant access history guide resolver', () => {
    it('explains an empty history separately from filtered no-match results', () => {
        expect(resultText(false, false)).toContain('No activity has been recorded yet');
        expect(resultText(true, false)).toContain('no activity matching the current view');
        expect(resultText(false, false)).not.toContain('Clear filters');
    });

    it('replays the active filters and describes visible history', () => {
        const text = resultText(true, true, {
            category: 'results_release',
            actor_office: 'registrar',
            search: 'review',
            sort: 'oldest',
        });

        expect(text).toContain('a search term');
        expect(text).not.toContain('“review”');
        expect(text).toContain('results release category');
        expect(text).toContain('registrar office filter');
        expect(text).toContain('oldest-first sorting');
        expect(text).toContain('pagination may contain more entries');
    });

    it('does not target or include private event row contents', () => {
        const guide = resolveApplicantAccessHistoryGuide({ hasHistory: true, hasVisibleResults: true, filters });
        expect(guide.steps.map((step) => step.target?.dataTour)).not.toContain('access-history-row');
        expect(guide.steps.map((step) => step.text).join(' ')).not.toMatch(/event id|record id|private event details/i);
    });
});
