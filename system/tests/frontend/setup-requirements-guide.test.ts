// @vitest-environment jsdom
import { cleanup, render } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

const formState = vi.hoisted(() => ({ isDirty: false }));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();

    return {
        ...actual,
        Link: () => null,
        useForm: (initialData: Record<string, unknown>) => ({
            ...initialData,
            errors: {},
            processing: false,
            isDirty: formState.isDirty,
            post: vi.fn(),
            put: vi.fn(),
        }),
    };
});

import RequirementForm from '../../resources/js/Pages/Setup/Requirements/RequirementForm.svelte';
import { resolveSetupRequirementCreateGuide } from '../../resources/js/lib/walkthrough/tours/setup-requirement-create';
import { resolveSetupRequirementEditGuide } from '../../resources/js/lib/walkthrough/tours/setup-requirement-edit';
import { resolveSetupRequirementsIndexGuide } from '../../resources/js/lib/walkthrough/tours/setup-requirements-index';

afterEach(() => {
    cleanup();
    formState.isDirty = false;
});

describe('application requirements walkthrough guidance', () => {
    it('distinguishes an empty catalog from an empty filtered result and targets only its heading', () => {
        const empty = resolveSetupRequirementsIndexGuide({ pageState: 'empty', requirementCount: 0, hasFilters: false });
        const filtered = resolveSetupRequirementsIndexGuide({ pageState: 'ready', requirementCount: 0, hasFilters: true });
        const ready = resolveSetupRequirementsIndexGuide({ pageState: 'ready', requirementCount: 7, hasFilters: true });
        const emptyWithFilters = resolveSetupRequirementsIndexGuide({ pageState: 'empty', requirementCount: 0, hasFilters: true });
        expect(emptyWithFilters.steps[0].text).toContain('No document requirements are listed yet');

        expect(empty.steps[0].text).toContain('No document requirements are listed yet');
        expect(filtered.steps[0].text).toContain('No requirements match the current filters');
        expect(filtered.steps[0].text).toContain('catalog itself is not empty');
        expect(ready.steps[0].text).toContain('7 document requirements');
        expect(ready.steps[1].text).toContain('Filters are active');
        expect(ready.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-requirements-index-overview',
            'setup-requirements-index-filters',
            'setup-requirements-index-actions',
        ]);
    });

    it.each(['denied', 'unavailable'] as const)('keeps the %s catalog projection text-only and permission-neutral', (pageState) => {
        const guide = resolveSetupRequirementsIndexGuide({ pageState, requirementCount: 0, hasFilters: false });

        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([]);
        expect(guide.steps).toHaveLength(1);
        expect(guide.steps[0].text).toContain('does not grant Registrar Requirements or institution setup permissions');
    });

    it('keeps dirty and denied create/edit states text-only while spotlighting clean forms', () => {
        const cleanCreate = resolveSetupRequirementCreateGuide({ trackCount: 2, kindCount: 3 });
        const cleanEdit = resolveSetupRequirementEditGuide({ isActive: true, isMandatory: true, version: 2 });
        const create = resolveSetupRequirementCreateGuide({ trackCount: 2, kindCount: 3, isDirty: true });
        const edit = resolveSetupRequirementEditGuide({ isActive: false, isMandatory: true, version: 4, isDirty: true });
        const deniedCreate = resolveSetupRequirementCreateGuide({ trackCount: 0, kindCount: 0, pageState: 'denied' });
        const unavailableEdit = resolveSetupRequirementEditGuide({ isActive: false, isMandatory: false, version: 1, pageState: 'unavailable' });

        expect(cleanCreate.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-requirement-create-overview',
            'setup-requirement-form-details',
            'setup-requirement-form-preview',
        ]);
        expect(cleanEdit.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-requirement-edit-overview',
            'setup-requirement-form-details',
            'setup-requirement-form-preview',
        ]);
        for (const guide of [create, edit, deniedCreate, unavailableEdit]) {
            expect(guide.steps.every((step) => step.target === undefined)).toBe(true);
        }
        expect(create.steps[2].text).toContain('form has unsaved changes');
        expect(edit.steps[2].text).toContain('form has unsaved changes');
        expect(deniedCreate.steps[0].text).toContain('does not grant Registrar Requirements');
        expect(unavailableEdit.steps[0].text).toContain('does not grant Registrar Requirements');
    });

    it.each([false, true])('exposes the form dirty state to the walkthrough guard (%s)', (isDirty) => {
        formState.isDirty = isDirty;
        render(RequirementForm, { props: { tracks: ['freshman'], kinds: ['document'] } });

        expect(document.querySelector('form')?.getAttribute('data-walkthrough-dirty')).toBe(String(isDirty));
    });
});
