// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Setup/OmrConfiguration/Canonical/CanonicalWorkflow',
    url: '/setup/exam-materials/answer-sheets/7/edit',
    props: {
        auth: { user: { id: 1, name: 'OMR Reviewer', email: 'omr@example.test' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    },
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, usePage: () => pageMock };
});

import CanonicalWorkflow from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/CanonicalWorkflow.svelte';
import OmrTemplateStudio from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/OmrTemplateStudio.svelte';
import ImportPage from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/Import.svelte';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';

function makeBlockersVisible(): void {
    for (const element of document.querySelectorAll<HTMLElement>(
        '[data-walkthrough-blocker="true"]',
    )) {
        Object.defineProperty(element, 'getBoundingClientRect', {
            configurable: true,
            value: () => ({
                x: 0,
                y: 0,
                top: 0,
                right: 100,
                bottom: 100,
                left: 0,
                width: 100,
                height: 100,
                toJSON: () => ({}),
            }),
        });
    }
}

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    document.body.replaceChildren();
});

describe('OMR workflow replay guards', () => {
    it('renders the Answer Sheet Studio heading beside the real Xiam replay control', async () => {
        render(CanonicalWorkflow, {
            props: {
                draft: { id: 7, name: 'Practice sheet', stage: 'draft', can_edit: true },
                marker_profiles: [],
                aptitude_areas: [],
                stages: [],
                urls: {},
            },
        });

        expect(
            screen.getByRole('heading', { name: 'Answer Sheet Studio' }).getAttribute('data-tour'),
        ).toBe('omr-canonical-workflow-overview');
        expect(await screen.findByRole('button', { name: 'Xiam Guide & Tour' })).not.toBeNull();
    });

    it('blocks replay while an import decision is visibly pending', () => {
        render(ImportPage, {
            props: {
                operation: {
                    id: 1,
                    phase: 'ready_to_restore',
                    filename: 'answer-sheet.nexiam',
                    status_url: '/imports/1',
                    progress: { done: 1, total: 1, unit: 'archive_members' },
                    can_confirm: true,
                },
            },
        });

        expect(
            screen.getByRole('heading', { name: 'Ready to restore' }).getAttribute('data-tour'),
        ).toBe('omr-import-status');
        makeBlockersVisible();
        expect(walkthroughLaunchBlocked()).toBe(true);
    });
    it('blocks replay after choosing a design mode and releases after the stage save completes', async () => {
        let resolveSave: ((response: Response) => void) | undefined;
        const savePromise = new Promise<Response>((resolve) => {
            resolveSave = resolve;
        });
        vi.stubGlobal('fetch', vi.fn(() => savePromise));

        const view = render(OmrTemplateStudio, {
            props: {
                draft: { id: 7, stage: 'draft', can_edit: true },
                marker_profiles: [],
                aptitude_areas: [],
                urls: {},
            },
        });


        await fireEvent.click(screen.getByRole('button', { name: /Start designing/ }));
        makeBlockersVisible();
        expect(walkthroughLaunchBlocked()).toBe(true);

        const stageButton = view.container.querySelector<HTMLButtonElement>(
            '[data-studio-stage-navigation] button',
        );
        expect(stageButton).not.toBeNull();
        await fireEvent.click(stageButton!);
        await waitFor(() => expect(fetch).toHaveBeenCalled());
        makeBlockersVisible();
        expect(walkthroughLaunchBlocked()).toBe(true);

        resolveSave?.({
            ok: true,
            json: async () => ({ status: 'saved', stage: 'draft', lock_version: 1 }),
        } as Response);

        await waitFor(() => {
            makeBlockersVisible();
            expect(walkthroughLaunchBlocked()).toBe(false);
        });
    });
});
