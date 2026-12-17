import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import type { TourStep } from '../../resources/js/lib/walkthrough/types';
import {
    resolveSetupDepartmentsGuide,
    resolveSetupProgramHubGuide,
    resolveSetupPublicDetailsGuide,
    resolveSetupPublicDetailsPreviewGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-program-governance';

const departmentsPage = readFileSync(new URL('../../resources/js/Pages/Setup/Departments.svelte', import.meta.url), 'utf8');
const hubPage = readFileSync(new URL('../../resources/js/Pages/Setup/Programs/Hub.svelte', import.meta.url), 'utf8');
const editorPage = readFileSync(new URL('../../resources/js/Pages/Setup/ProgramPublicDetails.svelte', import.meta.url), 'utf8');
const previewPage = readFileSync(new URL('../../resources/js/Pages/Setup/ProgramPublicDetailsPreview.svelte', import.meta.url), 'utf8');
function targets(steps: readonly TourStep[]): string[] {
    return steps.flatMap((step) => step.target?.dataTour ?? []);
}

describe('Setup program governance walkthroughs', () => {
    it('uses stable page IDs and one safe singleton target for departments', () => {
        const empty = resolveSetupDepartmentsGuide({ departmentCount: 0 });
        const populated = resolveSetupDepartmentsGuide({ departmentCount: 3 });

        expect(empty.id).toBe('page:Setup/Departments');
        expect(populated.id).toBe(empty.id);
        expect(empty.steps[0].text).toContain('No departments are listed');
        expect(populated.steps[0].text).toContain('3 departments are listed');
        expect(targets(empty.steps)).toEqual([
            'departments-heading',
            'departments-create-form',
            'departments-list',
        ]);
        expect(targets(populated.steps)).toEqual([
            'departments-heading',
            'departments-create-form',
            'departments-list',
        ]);
    });

    it('describes selected-program tabs and capability-limited governance without private discussion or decisions', () => {
        const guide = resolveSetupProgramHubGuide({
            activeTab: 'quotas',
            selectedCycle: false,
            canManageQuota: false,
            announcementCount: 0,
            policyCount: 2,
            benchmarkAvailable: false,
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.id).toBe('page:Setup/Programs/Hub');
        expect(text).toContain('selected program');
        expect(text.toLowerCase()).toContain('no authorized academic cycle selected');
        expect(text).toContain('Overview, Quota governance, Announcements, Policies, and Benchmarks / TabFM');
        expect(text).toContain('does not change quotas, grants, announcements, or policies');
        expect(text).not.toMatch(/discussion|candidate|seat|decision made/i);
        expect(targets(guide.steps)).toEqual([
            'program-governance-heading',
            'program-governance-tabs',
            'program-governance-panel',
        ]);
    });

    it('describes editor draft and publication boundaries without targeting editor content', () => {
        const guide = resolveSetupPublicDetailsGuide({ revision: 0, publishedRevision: null, canPublish: false });
        const saved = resolveSetupPublicDetailsGuide({ revision: 4, publishedRevision: 2, canPublish: true });
        const text = saved.steps.map((step) => step.text).join(' ');

        expect(guide.id).toBe('page:Setup/ProgramPublicDetails');
        expect(guide.steps.length).toBeGreaterThanOrEqual(3);
        expect(guide.steps.every((step) => step.target === undefined)).toBe(true);
        expect(guide.steps[0].text).toContain('No profile draft has been saved');
        expect(text).toContain('A saved profile draft exists at revision 4');
        expect(text).toContain('Visitors continue to see the last explicitly published revision');
        expect(text).toContain('A saved draft stays private');
        expect(text).not.toMatch(/publish (the|this) profile|click publish/i);
    });

    it('distinguishes an empty private preview from a saved preview and never presents it as publication', () => {
        const empty = resolveSetupPublicDetailsPreviewGuide({ revision: 0, publishedRevision: null });
        const saved = resolveSetupPublicDetailsPreviewGuide({ revision: 5, publishedRevision: 3 });
        const text = saved.steps.map((step) => step.text).join(' ');

        expect(empty.id).toBe('page:Setup/ProgramPublicDetailsPreview');
        expect(empty.steps[0].text).toContain('No saved draft is available');
        expect(targets(saved.steps)).toEqual([
            'program-profile-preview-heading',
            'program-profile-preview-notice',
            'program-profile-preview-actions',
        ]);
        expect(text).toContain('saved profile revision 5');
        expect(text).toContain('published revision 3');
        expect(text).toContain('Preview is private; it is not a publication');
        expect(text).not.toMatch(/published now|publication is complete/i);
    });

    it('returns text-only guidance for denied page contexts without implying a rendered denied route', () => {
        const deniedGuides = [
            resolveSetupDepartmentsGuide({ pageState: 'denied', departmentCount: 0 }),
            resolveSetupProgramHubGuide({
                pageState: 'denied',
                selectedCycle: false,
                canManageQuota: false,
                announcementCount: 0,
                policyCount: 0,
                benchmarkAvailable: false,
            }),
            resolveSetupPublicDetailsGuide({
                pageState: 'denied',
                revision: 0,
                publishedRevision: null,
                canPublish: false,
            }),
            resolveSetupPublicDetailsPreviewGuide({ pageState: 'denied', revision: 0, publishedRevision: null }),
        ];

        expect(deniedGuides.every((guide) => guide.start === 'unavailable')).toBe(true);
        expect(deniedGuides.every((guide) => guide.steps.length === 1 && guide.steps[0].target === undefined)).toBe(true);
        expect(deniedGuides.every((guide) => guide.steps[0].text.includes('not available under your current access'))).toBe(true);
    });

    it('keeps every spotlight on a singleton heading or safe preview status and scopes it to its page surface', () => {
        expect(departmentsPage).toContain('data-xiam-surface="page:Setup/Departments"');
        expect(departmentsPage).toContain('data-tour="departments-heading"');
        expect(hubPage).toContain('data-xiam-surface="page:Setup/Programs/Hub"');
        expect(hubPage).toContain('data-tour="program-governance-heading"');
        expect(editorPage).toContain('data-xiam-surface="page:Setup/ProgramPublicDetails"');
        expect(editorPage).not.toContain('data-tour=');
        expect(previewPage).toContain('data-xiam-surface="page:Setup/ProgramPublicDetailsPreview"');
        expect(previewPage).toContain('data-tour="program-profile-preview-heading"');
        expect([departmentsPage, hubPage, previewPage].join('\n')).not.toMatch(/data-tour="[^"]*(row|discussion|decision|candidate|seat|photo|content|editor)/i);
    });
});
