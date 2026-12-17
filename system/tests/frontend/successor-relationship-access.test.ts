// @vitest-environment jsdom

import { cleanup, fireEvent, render, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import SuccessorDraftWorkspace from '../../resources/js/Components/admission-support/SuccessorDraftWorkspace.svelte';

const source = {
    id: 301,
    version: 1,
    pathway: 'new',
    source_namespace: 'synthetic',
    source_key: 'retained',
    label: 'Retained private strand',
    classification: 'strand',
    active: true,
};
const privateRationale = 'Previously authorized staff-only rationale';
const json = (body: unknown, status = 200) =>
    new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

it.each([401, 403, 419])(
    'hides the loaded protected draft when relationship search loses access (%i)',
    async (status) => {
        const revision = {
            draft_identity: 'draft-a',
            revision_identity: 'revision-a',
            version: 1,
            content: {
                draft_proposal: { status: 'unreviewed' },
                categories: { highly: { gwa: { from: 85, to: 100 } } },
                weights: { gwa: 1 },
                profiles: {},
                education_relationship_proposals: [
                    {
                        pathway: 'new',
                        source_namespace: source.source_namespace,
                        source_key: source.source_key,
                        category: 'good',
                        status: 'unreviewed',
                        rationale: privateRationale,
                        sources: [],
                        assumptions: ['Synthetic software fixture only.'],
                    },
                ],
            },
        };
        vi.stubGlobal(
            'fetch',
            vi.fn(async (input: RequestInfo | URL) => {
                const url = new URL(String(input), 'http://localhost');
                if (url.pathname === '/access/current') {
                    return json({
                        status: 'success',
                        education_sources: [source],
                        draft: {
                            draft_identity: revision.draft_identity,
                            current_version: revision.version,
                            revision,
                        },
                    });
                }
                if (url.pathname === '/access/sources') {
                    if (url.searchParams.get('search')) {
                        return json({ message: 'Read access denied.' }, status);
                    }
                    return json({
                        items: [source],
                        next_cursor: null,
                        disciplines: [],
                    });
                }
                if (url.pathname === '/access/history') {
                    return json({ status: 'success', revisions: [revision] });
                }
                throw new Error(`Unexpected request ${url.pathname}`);
            }),
        );
        const view = render(SuccessorDraftWorkspace, {
            props: {
                program: { id: 13, name: 'Synthetic course' },
                cycle: { id: 1, name: 'Synthetic year' },
                permissions: { view: true, edit: true },
                urls: {
                    current: '/access/current',
                    sources: '/access/sources',
                    save: '/access/save',
                    history: '/access/history',
                },
            },
        });

        await fireEvent.click(
            await view.findByRole('tab', { name: 'Education fit' }),
        );
        await view.findByText(source.label);
        await fireEvent.click(
            view.getByRole('button', { name: 'Notes & sources' }),
        );
        expect(view.getByDisplayValue(privateRationale)).not.toBeNull();
        await fireEvent.click(
            view.getByRole('button', { name: 'Add to Strong' }),
        );
        await fireEvent.input(
            await view.findByRole('textbox', {
                name: 'Search existing references',
            }),
            {
                target: { value: 'Denied lookup' },
            },
        );

        await waitFor(() => {
            expect(view.queryByDisplayValue(privateRationale)).toBeNull();
            expect(view.queryByText(source.label)).toBeNull();
            expect(
                view.queryByRole('button', { name: 'Save draft' }),
            ).toBeNull();
        });
    },
);
