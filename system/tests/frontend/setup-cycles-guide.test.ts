import { describe, expect, it } from 'vitest';
import {
    resolveSetupCyclesGuide,
    resolveSetupCycleFormGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-cycles';

describe('setup cycles guide', () => {
    it('distinguishes empty, no-active, and active cycle projections', () => {
        const emptyGuide = resolveSetupCyclesGuide({ cycleCount: 0, activeCycleCount: 0 });
        const noActiveGuide = resolveSetupCyclesGuide({ cycleCount: 2, activeCycleCount: 0 });
        const activeGuide = resolveSetupCyclesGuide({ cycleCount: 2, activeCycleCount: 1 });

        expect(emptyGuide.steps[0].text).toContain('No academic years are listed');
        expect(emptyGuide.steps[1].text).toContain('Add academic year');
        expect(emptyGuide.steps[0].text).toContain('no archive view or archive action');
        expect(noActiveGuide.steps[0].text).toContain('none is active');
        expect(activeGuide.steps[0].text).toContain('one is active');
    });

    it('states the institution-wide lifecycle effects with real non-heading spotlights', () => {
        const guide = resolveSetupCyclesGuide({ cycleCount: 1, activeCycleCount: 1 });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(text).toContain('Activating a cycle replaces the institution’s active cycle/window');
        expect(text).toContain('deactivating it closes its published window');
        expect(text).toContain('may be unavailable or rejected for your account');
        expect(guide.steps.map((step) => step.target)).toEqual([
            { dataTour: 'setup-cycles-list', scopeKey: 'page:Setup/Cycles' },
            { dataTour: 'setup-cycles-actions', scopeKey: 'page:Setup/Cycles' },
            { dataTour: 'setup-cycles-calendar', scopeKey: 'page:Setup/Cycles' },
        ]);
        expect(text).not.toMatch(/submit|activate this cycle|deactivate this cycle/i);
    });

    it('targets create and edit sections when clean and suppresses spotlights when dirty', () => {
        for (const page of ['create', 'edit'] as const) {
            const scopeKey = `page:Setup/Cycles/${page === 'edit' ? 'Edit' : 'Create'}`;
            const clean = resolveSetupCycleFormGuide(page, { dirty: false });
            const dirty = resolveSetupCycleFormGuide(page, { dirty: true });

            expect(clean.steps).toHaveLength(3);
            expect(clean.steps[0].text).toContain('This form is clean');
            expect(clean.steps.map((s) => s.target)).toEqual([
                { dataTour: 'setup-cycle-form-fields', scopeKey },
                { dataTour: 'setup-cycle-scheduling-policy', scopeKey },
                { dataTour: 'setup-cycle-lifecycle-card', scopeKey },
            ]);
            expect(dirty.steps).toHaveLength(3);
            expect(dirty.steps[0].text).toContain('This form has unsaved changes');
            expect(dirty.steps.every((s) => s.target === undefined)).toBe(true);
        }
    });

    it('keeps creation inactive and editing separate from cycle activation controls', () => {
        const create = resolveSetupCycleFormGuide('create', { dirty: false });
        const edit = resolveSetupCycleFormGuide('edit', { dirty: false });

        expect(create.steps.map((s) => s.text).join(' ')).toContain('remains inactive until separately activated');
        expect(edit.steps.map((s) => s.text).join(' ')).toContain('activation and deactivation are separate actions');
    });

    it('dynamically explains pre-acceptance exam scheduling policy across list and create/edit forms', () => {
        const listGuide = resolveSetupCyclesGuide({
            cycleCount: 2,
            activeCycleCount: 1,
            optInSchedulingCount: 1,
        });
        expect(listGuide.steps[0].text).toContain('1 cycle currently allows exam scheduling before Registrar acceptance');

        const gateOffGuide = resolveSetupCycleFormGuide('edit', {
            dirty: false,
            allowSchedulingBeforeAcceptance: true,
        });
        expect(gateOffGuide.steps[1].text).toContain('checked ON');
        expect(gateOffGuide.steps[1].text).toContain('Auto Distribute');

        const gateOnGuide = resolveSetupCycleFormGuide('edit', {
            dirty: false,
            allowSchedulingBeforeAcceptance: false,
        });
        expect(gateOnGuide.steps[1].text).toContain('currently OFF (default)');
        expect(gateOnGuide.steps[1].text).toContain('pre-reversal sittings');
    });
});
