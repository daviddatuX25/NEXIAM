import { describe, expect, it } from 'vitest';
import {
    buildSetupReportTemplateCreateGuide,
    buildSetupReportTemplateEditGuide,
    buildSetupReportTemplateIndexGuide,
    buildSetupReportTemplateSurfaceGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-report-templates';

describe('Setup report-template walkthroughs', () => {
    it('keeps exact component, route and stable progress bindings for the resolver', () => {
        expect([
            ['Setup/ReportTemplates/Index', '/setup/report-templates', 'page:Setup/ReportTemplates/Index'],
            ['Setup/ReportTemplates/Surface', '/setup/report-templates/{surface}', 'page:Setup/ReportTemplates/Surface'],
            ['Setup/ReportTemplates/Create', '/setup/report-templates/{surface}/create', 'page:Setup/ReportTemplates/Create'],
            ['Setup/ReportTemplates/Edit', '/setup/report-templates/{surface}/{reportTemplate}/edit', 'page:Setup/ReportTemplates/Edit'],
        ]).toEqual([
            ['Setup/ReportTemplates/Index', '/setup/report-templates', buildSetupReportTemplateIndexGuide().id],
            ['Setup/ReportTemplates/Surface', '/setup/report-templates/{surface}', buildSetupReportTemplateSurfaceGuide().id],
            ['Setup/ReportTemplates/Create', '/setup/report-templates/{surface}/create', buildSetupReportTemplateCreateGuide().id],
            ['Setup/ReportTemplates/Edit', '/setup/report-templates/{surface}/{reportTemplate}/edit', buildSetupReportTemplateEditGuide().id],
        ]);
        for (const guide of [
            buildSetupReportTemplateIndexGuide(),
            buildSetupReportTemplateSurfaceGuide(),
            buildSetupReportTemplateCreateGuide(),
            buildSetupReportTemplateEditGuide(),
        ]) {
            expect(guide.revision).toBe(2);
            expect(guide.steps.length).toBeGreaterThanOrEqual(3);
        }
    });

    it('explains the hub and surface scope using only safe container landmarks without report content', () => {
        const index = buildSetupReportTemplateIndexGuide();
        const surface = buildSetupReportTemplateSurfaceGuide({ surface: { title: 'Admissions Census' }, templates: [{ id: 1 }] });
        expect(index.steps.map((s) => s.target?.dataTour)).toEqual([
            'setup-report-templates-heading',
            'setup-report-templates-tabs',
            'setup-report-templates-filters',
        ]);
        expect(index.steps[0].text).toContain('authorized desks');
        expect(surface.steps.map((s) => s.target?.dataTour)).toEqual([
            'setup-report-surface-header',
            'setup-report-surface-actions',
            'setup-report-surface-list',
        ]);
        expect(surface.steps[0].text).toContain('Admissions Census');
        expect(surface.steps[2].text).toContain('does not issue a report');
    });

    it('distinguishes a fresh create page from a restored draft without exposing payload content', () => {
        const fresh = buildSetupReportTemplateCreateGuide({ surface: { title: 'Analytics' } });
        const restored = buildSetupReportTemplateCreateGuide({ surface: { title: 'Analytics' }, draft: { id: 42 } });
        expect(fresh.steps[0].text).toContain('new template draft');
        expect(restored.steps[0].text).toContain('restored draft');
        expect(fresh.steps.map((s) => s.target?.dataTour ?? null)).toEqual([
            'setup-report-form-header',
            'setup-report-form-workspace',
            null,
        ]);
        expect(restored.steps[2].text).toContain('Saving or previewing does not publish');
    });

    it('describes committed templates, unsaved edits, and preview separately', () => {
        const committed = buildSetupReportTemplateEditGuide({ template: { name: 'Office report' } });
        const draft = buildSetupReportTemplateEditGuide({ template: { name: 'Office report' }, draft: { id: 9 } });
        expect(committed.steps[0].text).toContain('Office report');
        expect(committed.steps[0].text).toContain('committed template');
        expect(draft.steps[0].text.toLowerCase()).toContain('draft work');
        expect(committed.steps[2].text).toContain('does not issue report output');
        expect(draft.steps.map((s) => s.target?.dataTour ?? null)).toEqual([
            'setup-report-form-header',
            'setup-report-form-workspace',
            null,
        ]);
    });
});
