import type { TourDefinition } from '../../resources/js/lib/walkthrough/types';
import { describe, expect, it } from 'vitest';
import {
    buildSetupOmrCanonicalCatalogGuide,
    buildSetupOmrCanonicalWorkflowGuide,
    buildSetupOmrImportGuide,
    buildSetupOmrIntakeGuide,
    buildSetupOmrReadinessGuide,
    buildSetupOmrTemplateCatalogGuide,
    buildSetupOmrTemplateDetailGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-omr-authoring';

const targetsUsedByPages: Record<string, true> = {
    'omr-mock-batch-setup': true,
    'omr-mock-kit-context': true,
    'omr-mock-header': true,
    'omr-kit-required': true,
    'omr-mock-kit-notice': true,
    'omr-bundle-package-files': true,
    'omr-bundle-structure': true,
    'omr-bundle-intake-header': true,
    'omr-template-catalog': true,
    'omr-template-actions': true,
    'omr-template-index-header': true,
    'omr-ready-answer-sheets': true,
    'omr-answer-sheet-drafts': true,
    'omr-canonical-studio-actions': true,
    'omr-template-version-history': true,
    'omr-template-detail-actions': true,
    'omr-template-detail-header': true,
    'omr-canonical-workflow-overview': true,
    'omr-canonical-workflow-workspace': true,
    'omr-import-status': true,
    'omr-import-actions': true,
    'omr-import-header': true,
};

function targetNames(guide: TourDefinition): string[] {
    return guide.steps.flatMap((step) => {
        const target = step.target;
        return target && typeof target !== 'function' ? [target.dataTour] : [];
    });
}

describe('OMR authoring walkthrough guides', () => {
    it('distinguishes missing Kit context, setup holds, and normal mock rehearsal preparation', () => {
        const missingKit = buildSetupOmrReadinessGuide({ hasKitContext: false });
        const held = buildSetupOmrReadinessGuide({ hasKitContext: true, hasSetupHold: true });
        const prepared = buildSetupOmrReadinessGuide({ hasKitContext: true });

        expect(missingKit.steps[0].text).toContain('Select a Test Kit first');
        expect(held.steps[0].text).toContain('currently has a Mock guide or setup hold');
        expect(prepared.steps[0].text).toContain('pinned Test Kit');
        expect(prepared.steps[0].text).toContain('does not establish physical qualification');
        expect(prepared.steps[0].text).not.toMatch(/physical qualification.*(?:establishes|proves)/i);
    });

    it('blocks spotlights while a mock task is open or setup is being changed', () => {
        const openSession = buildSetupOmrReadinessGuide({ hasKitContext: true, hasOpenSession: true });
        const dirtySetup = buildSetupOmrReadinessGuide({ hasKitContext: true, dirty: true });
        const busySetup = buildSetupOmrReadinessGuide({ hasKitContext: true, busy: true });

        expect(targetNames(openSession)).toEqual([]);
        expect(targetNames(dirtySetup)).toEqual([]);
        expect(targetNames(busySetup)).toEqual([]);
        expect(openSession.steps[0].text).toContain('open Mock session');
    });

    it('describes intake submission state without implying verification or activation', () => {
        const clean = buildSetupOmrIntakeGuide();
        const dirty = buildSetupOmrIntakeGuide({ dirty: true });
        const saving = buildSetupOmrIntakeGuide({ saving: true });
        const failed = buildSetupOmrIntakeGuide({ hasError: true });

        expect(clean.steps[0].text).toContain('submits its template');
        expect(clean.steps[0].text).toContain('does not itself establish activation');
        expect(dirty.steps[0].text).toContain('selected files');
        expect(targetNames(saving)).toEqual([]);
        expect(failed.steps[0].text).toContain('reported an error');
    });

    it('distinguishes empty templates from active and draft catalog state', () => {
        const empty = buildSetupOmrTemplateCatalogGuide({ templateCount: 0 });
        const populated = buildSetupOmrTemplateCatalogGuide({ templateCount: 2, activeVersionCount: 1, draftVersionCount: 2 });

        expect(empty.steps[0].text).toContain('No answer-sheet templates are listed');
        expect(populated.steps[0].text).toContain('1 active version');
        expect(populated.steps[0].text).toContain('2 draft versions');
        expect(populated.steps[0].text).toContain('A draft is not active');
    });

    it('distinguishes canonical catalog states and Kit-scoped read-only views', () => {
        const empty = buildSetupOmrCanonicalCatalogGuide({ readyAnswerSheetCount: 0, draftCount: 0 });
        const populated = buildSetupOmrCanonicalCatalogGuide({ readyAnswerSheetCount: 2, draftCount: 1 });
        const readOnlyKit = buildSetupOmrCanonicalCatalogGuide({ readyAnswerSheetCount: 0, draftCount: 1, kitScoped: true, readOnly: true });

        expect(empty.steps[0].text).toContain('No ready Answer Sheet versions');
        expect(populated.steps[0].text).toContain('2 ready Answer Sheet versions');
        expect(populated.steps[0].text).toContain('1 authoring draft');
        expect(readOnlyKit.steps[0].text).toContain('read-only exact Test Kit pin');
        expect(readOnlyKit.steps[0].text).not.toMatch(/edit permission is granted/i);
    });

    it('guides template detail without targeting active version actions', () => {
        const clean = buildSetupOmrTemplateDetailGuide({
            versionCount: 2,
            activeVersionCount: 1,
            draftVersionCount: 1,
        });
        const editing = buildSetupOmrTemplateDetailGuide({
            versionCount: 2,
            activeVersionCount: 1,
            draftVersionCount: 1,
            editorOpen: true,
        });

        expect(clean.id).toBe('page:Setup/OmrConfiguration/Templates/Show');
        expect(clean.steps[0].text).toContain('1 active and 1 draft');
        expect(targetNames(clean)).toEqual([
            'omr-template-version-history',
            'omr-template-detail-actions',
            'omr-template-detail-header',
        ]);
        expect(targetNames(editing)).toEqual([]);
    });

    it('keeps the canonical workflow guide aligned to stage and read-only state', () => {
        const readOnly = buildSetupOmrCanonicalWorkflowGuide({
            stage: 'map',
            kitScoped: true,
            readOnly: true,
            canEdit: false,
        });
        const busy = buildSetupOmrCanonicalWorkflowGuide({
            stage: 'compile',
            busy: true,
        });

        expect(readOnly.id).toBe('page:Setup/OmrConfiguration/Canonical/CanonicalWorkflow');
        expect(readOnly.steps[0].text).toContain('read-only exact Test Kit pin');
        expect(readOnly.steps[0].text).toContain('page mapping and overlay');
        expect(targetNames(readOnly)).toEqual([
            'omr-canonical-workflow-overview',
            'omr-canonical-workflow-workspace',
        ]);
        expect(busy.steps[0].text).toContain('operation is in progress');
        expect(targetNames(busy)).toEqual([]);
    });

    it('distinguishes pending import decisions from a completed draft restore', () => {
        const pending = buildSetupOmrImportGuide({ phase: 'ready_to_restore' });
        const completeImport = buildSetupOmrImportGuide({ phase: 'completed' });

        expect(pending.id).toBe('page:Setup/OmrConfiguration/Canonical/Import');
        expect(pending.steps[0].text).toContain('waiting for explicit confirmation');
        expect(targetNames(pending)).toEqual([]);
        expect(completeImport.steps[0].text).toContain('editable Answer Sheet draft');
        expect(targetNames(completeImport)).toEqual([
            'omr-import-status',
            'omr-import-actions',
            'omr-import-header',
        ]);
    });

    it('uses only stable summary headings as spotlight targets', () => {
        const guides = [
            buildSetupOmrReadinessGuide({ hasKitContext: true }),
            buildSetupOmrIntakeGuide(),
            buildSetupOmrTemplateCatalogGuide({ templateCount: 1 }),
            buildSetupOmrCanonicalCatalogGuide({ readyAnswerSheetCount: 1, draftCount: 1 }),
            buildSetupOmrTemplateDetailGuide({ versionCount: 2, activeVersionCount: 1, draftVersionCount: 1 }),
            buildSetupOmrCanonicalWorkflowGuide({ stage: 'map' }),
            buildSetupOmrImportGuide({ phase: 'completed' }),
        ];
        const targets = guides.flatMap(targetNames);

        expect(targets.length).toBeGreaterThan(0);
        expect(targets.every((target) => targetsUsedByPages[target] === true)).toBe(true);
        expect(targets.some((target) => /button|input|row|record|name/i.test(target))).toBe(false);
        expect(guides.every((item) => item.steps.length >= 3)).toBe(true);
        expect(guides.every((item) => item.steps.every((s) => Boolean(s.titleFil) && Boolean(s.textFil)))).toBe(true);
    });
    it('keeps each page explanation distinct from its shared task boundary', () => {
        const guides = [
            buildSetupOmrReadinessGuide({ hasKitContext: true }),
            buildSetupOmrIntakeGuide(),
            buildSetupOmrTemplateCatalogGuide({ templateCount: 1 }),
            buildSetupOmrCanonicalCatalogGuide({ readyAnswerSheetCount: 1, draftCount: 1 }),
            buildSetupOmrTemplateDetailGuide({ versionCount: 2, activeVersionCount: 1, draftVersionCount: 1 }),
            buildSetupOmrCanonicalWorkflowGuide({ stage: 'map' }),
            buildSetupOmrImportGuide({ phase: 'completed' }),
        ];

        expect(guides.every((item) => item.steps[0].text !== item.steps[1].text)).toBe(true);
    });
});
