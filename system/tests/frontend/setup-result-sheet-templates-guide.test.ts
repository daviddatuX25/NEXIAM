import { describe, expect, it } from 'vitest';
import {
    resolveResultSheetTemplateCatalogGuide,
    resolveResultSheetTemplateFormGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-result-sheet-templates';

describe('Setup result-sheet template walkthroughs', () => {
    it.each([
        ['empty', 'no templates are configured'],
        ['populated', 'Configured templates'],
    ] as const)('describes the %s catalog without exposing template material', (state, expected) => {
        const guide = resolveResultSheetTemplateCatalogGuide({ state, enabled: true, deleteDialogOpen: false });

        expect(guide.id).toBe('page:Setup/ResultSheetTemplates/Index');
        expect(guide.steps[0].text.toLowerCase()).toContain(expected.toLowerCase());
        expect(guide.steps[0].target?.dataTour).toBe('setup-result-sheet-templates-overview');
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-result-sheet-templates-overview',
            'setup-result-sheet-templates-catalog',
            'setup-result-sheet-templates-actions',
        ]);
        expect(guide.steps.map((step) => step.text).join(' ')).not.toMatch(/grade(?:s)?\s*[:#]|applicant result\s*[:#]|template body|content|print-ready/i);
    });

    it('uses text-only guidance while a catalog confirmation dialog is open', () => {
        const guide = resolveResultSheetTemplateCatalogGuide({ state: 'populated', enabled: true, deleteDialogOpen: true });

        expect(guide.steps[0].text).toContain('dialog');
        expect(guide.steps.every((step) => step.target === undefined)).toBe(true);
    });

    it.each([
        { editing: false, hasDraft: false, changed: false, label: 'new template' },
        { editing: false, hasDraft: true, changed: false, label: 'creation draft' },
        { editing: true, hasDraft: false, changed: false, label: 'existing template' },
        { editing: true, hasDraft: true, changed: false, label: 'editing draft' },
    ])('describes an untouched $label with safe container landmarks', ({ editing, hasDraft }) => {
        const guide = resolveResultSheetTemplateFormGuide({ editing, hasDraft, changed: false, enabled: true });

        expect(guide.id).toBe('page:Setup/ResultSheetTemplates/Form');
        expect(guide.steps[0].text).toContain('untouched');
        expect(guide.steps[0].text).toContain('does not save');
        expect(guide.steps[2].text).toContain('preview');
        expect(guide.steps[2].text).toContain('does not show live applicant results');
        expect(guide.steps[2].text).toContain('print or physically issue');
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-result-sheet-form-notice',
            'setup-result-sheet-form-workspace',
            'setup-result-sheet-form-bar',
        ]);
    });

    it('protects changed or unauthorized template editors without claiming access', () => {
        const changed = resolveResultSheetTemplateFormGuide({ editing: true, hasDraft: true, changed: true, enabled: true });
        const unavailable = resolveResultSheetTemplateFormGuide({ editing: false, hasDraft: false, changed: false, enabled: false });

        expect(changed.steps[0].text).toContain('has changes');
        expect(changed.steps[0].text).toContain('does not save');
        expect(unavailable.steps[0].text.toLowerCase()).toContain('server authorization');
        expect(changed.steps.every((step) => step.target === undefined)).toBe(true);
        expect(unavailable.steps.every((step) => step.target === undefined)).toBe(true);
    });

    it('keeps preview separate from delivery and release, without physical-output targets', () => {
        const guide = resolveResultSheetTemplateFormGuide({ editing: false, hasDraft: true, changed: false, enabled: true });
        const copy = guide.steps.map((step) => step.text).join(' ');

        expect(copy.toLowerCase()).toContain('sample preview');
        expect(copy.toLowerCase()).toContain('deliver a document');
        expect(copy.toLowerCase()).toContain('release results');
        expect(copy).not.toMatch(/print now|issue now|send now/i);
        expect(guide.steps.every((step) => !/(output|print|release)/i.test(step.target?.dataTour ?? ''))).toBe(true);
    });
});
