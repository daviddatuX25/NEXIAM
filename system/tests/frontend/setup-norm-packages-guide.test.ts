import { describe, expect, it } from 'vitest';
import { buildSetupNormPackagesTour } from '../../resources/js/lib/walkthrough/tours/setup-norm-packages';
import type { SetupNormPackagesContext } from '../../resources/js/lib/walkthrough/tours/setup-norm-packages';

function context(overrides: Partial<SetupNormPackagesContext> = {}): SetupNormPackagesContext {
    return {
        entityKey: 'setup-norm-packages',
        safetyKey: 'norm-package-provenance-v1',
        freshness: 'current',
        page: 'index',
        ...overrides,
    };
}

describe('setup norm packages guide', () => {
    it('explains the empty catalogue without treating absence as scoring guidance', () => {
        const guide = buildSetupNormPackagesTour(context({ pageState: 'empty' }));
        expect(guide.steps[0].id).toBe('provenance-and-scope');
        expect(guide.steps[0].text).toContain('No packages are currently listed');
        expect(guide.steps[2].text).toContain('never scoring authority');
    });

    it('explains available, draft, approved, retired, and successor version distinctions', () => {
        const available = buildSetupNormPackagesTour(context({ pageState: 'ready' }));
        expect(available.steps[0].text).toContain('does not by itself establish');

        const draft = buildSetupNormPackagesTour(context({ page: 'show', packageStatus: 'draft', versionStatus: 'draft' }));
        expect(draft.steps[1].text).toContain('package is draft');
        expect(draft.steps[1].text).toContain('this version is draft');

        for (const status of ['approved', 'retired'] as const) {
            const guide = buildSetupNormPackagesTour(context({ page: 'show', packageStatus: status, versionStatus: status }));
            expect(guide.steps[1].text).toContain(`this version is ${status}`);
        }

        const successor = buildSetupNormPackagesTour(context({ page: 'edit', isSuccessor: true, versionStatus: 'approved' }));
        expect(successor.steps[1].text.toLowerCase()).toContain('successor draft has its own version lifecycle');
    });

    it('uses stable guide and step IDs with only safe singleton targets', () => {
        const guide = buildSetupNormPackagesTour(context());
        expect(guide.id).toBe('setup-norm-packages');
        expect(guide.steps.map((step) => step.id)).toEqual([
            'provenance-and-scope',
            'version-state',
            'safe-use-boundary',
        ]);
        expect(guide.steps[0].target).toEqual({ dataTour: 'norm-package-provenance-note' });
        const show = buildSetupNormPackagesTour(context({ page: 'show' }));
        expect(show.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'norm-package-details',
            'norm-package-versions',
            'norm-package-actions',
        ]);
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).not.toEqual(
            expect.arrayContaining(['candidate-score', 'norm-table', 'provider-payload']),
        );
    });

    it('suppresses guide steps while editor data is dirty or a dialog is open', () => {
        for (const overrides of [{ editorDirty: true }, { dialogOpen: true }]) {
            const guide = buildSetupNormPackagesTour(context({ page: 'edit', ...overrides }));
            expect(guide.steps.every((step) => step.when?.(context({ page: 'edit', ...overrides })) === false)).toBe(true);
        }
    });

    it('marks synthetic packages as software-only', () => {
        const guide = buildSetupNormPackagesTour(context({ page: 'show', isSynthetic: true }));
        expect(guide.steps[2].title).toBe('Synthetic data boundary');
        expect(guide.steps[2].text).toContain('cannot be used for institutional assessment');
    });
});
