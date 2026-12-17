// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
    within,
} from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import SuccessorDraftWorkspace from '../../resources/js/Components/admission-support/SuccessorDraftWorkspace.svelte';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

describe('SuccessorDraftWorkspace', () => {
    it('loads current state, starts explicitly, saves, preserves edits on stale conflict, restores history, and retries an uncertain request exactly', async () => {
        const draftIdentity = 'draft-1';
        const revisions: Array<Record<string, any>> = [];
        const idempotentResults = new Map<
            string,
            { body: Record<string, any>; response: Record<string, any> }
        >();
        const requests: Array<{
            method: string;
            path: string;
            body: Record<string, any> | null;
        }> = [];
        let failNextCommittedSave = false;

        const makeRevision = (
            version: number,
            content: Record<string, any>,
            reason: string,
        ) => ({
            draft_identity: draftIdentity,
            revision_identity: `revision-${version}`,
            version,
            actor_id: 7,
            content: structuredClone(content),
            reason,
            created_at: `2026-10-${String(version).padStart(2, '0')}T12:00:00Z`,
        });
        const latest = () => revisions.at(-1) ?? null;
        const json = (body: unknown, status = 200) =>
            new Response(JSON.stringify(body), {
                status,
                headers: { 'Content-Type': 'application/json' },
            });
        const fetchMock = vi.fn(
            async (input: RequestInfo | URL, init?: RequestInit) => {
                const url = new URL(String(input), 'http://localhost');
                const method = init?.method ?? 'GET';
                const body = init?.body
                    ? (JSON.parse(String(init.body)) as Record<string, any>)
                    : null;
                requests.push({ method, path: url.pathname, body });

                if (url.pathname === '/draft/current' && method === 'GET') {
                    const current = latest();
                    return json({
                        status: 'success',
                        education_sources: [
                            {
                                id: 101,
                                version: 1,
                                pathway: 'new',
                                source_namespace: 'shs',
                                source_key: 'STEM',
                                label: 'Current STEM source',
                                classification: 'strand',
                                active: true,
                            },
                            {
                                id: 102,
                                version: 2,
                                pathway: 'new',
                                source_namespace: 'shs',
                                source_key: 'CURRENT',
                                label: 'Ordinary-load-only option',
                                classification: 'strand',
                                active: true,
                            },
                        ],
                        draft: current
                            ? {
                                  draft_identity: draftIdentity,
                                  current_version: current.version,
                                  revision: current,
                              }
                            : null,
                    });
                }
                if (url.pathname === '/draft/sources' && method === 'GET') {
                    const available = [
                        {
                            id: 101,
                            version: 1,
                            label: 'Science, Technology, Engineering and Mathematics',
                            source_namespace: 'shs',
                            source_key: 'STEM',
                            classification: 'strand',
                            aliases: [],
                        },
                        {
                            id: 102,
                            version: 2,
                            label: 'Technical-Vocational-Livelihood',
                            source_namespace: 'shs',
                            source_key: 'TVL',
                            classification: 'strand',
                            aliases: [],
                        },
                        {
                            id: 103,
                            version: 1,
                            label: 'Ordinary-load-only option',
                            source_namespace: 'shs',
                            source_key: 'CURRENT',
                            classification: 'strand',
                            aliases: [],
                        },
                    ];
                    const search =
                        url.searchParams.get('search')?.toLowerCase() ?? '';
                    const filtered = available.filter((item) =>
                        `${item.label} ${item.source_namespace} ${item.source_key}`
                            .toLowerCase()
                            .includes(search),
                    );
                    const after = Number(url.searchParams.get('after') ?? 0);
                    const pageItems = filtered
                        .filter((item) => item.id > after)
                        .slice(0, 25);
                    return json({
                        items: pageItems,
                        next_cursor:
                            filtered.length > pageItems.length
                                ? (pageItems.at(-1)?.id ?? null)
                                : null,
                        disciplines: [],
                    });
                }
                if (url.pathname === '/draft/start' && method === 'POST') {
                    if (latest())
                        return json(
                            { message: 'A draft already exists.' },
                            409,
                        );
                    const started = makeRevision(
                        1,
                        { categories: {} },
                        body?.reason ?? '',
                    );
                    revisions.push(started);
                    return json({ status: 'success', revision: started });
                }

                if (
                    url.pathname === '/draft/history/draft-1' &&
                    method === 'GET'
                ) {
                    return json({
                        status: 'success',
                        draft_identity: draftIdentity,
                        revisions: [...revisions],
                    });
                }

                if (url.pathname === '/draft/save' && method === 'POST') {
                    const key = String(body?.idempotency_key);
                    const prior = idempotentResults.get(key);
                    if (prior) {
                        expect(body).toEqual(prior.body);
                        return json(prior.response);
                    }
                    const current = latest();
                    if (
                        !current ||
                        body?.expected_version !== current.version
                    ) {
                        return json(
                            {
                                message:
                                    'The draft changed since it was loaded.',
                                conflict_code: 'draft_version_changed',
                            },
                            409,
                        );
                    }
                    const saved = makeRevision(
                        current.version + 1,
                        body?.content,
                        body?.reason ?? '',
                    );
                    revisions.push(saved);
                    const response = { status: 'success', revision: saved };
                    if (failNextCommittedSave) {
                        failNextCommittedSave = false;
                        idempotentResults.set(key, {
                            body: structuredClone(body!),
                            response,
                        });
                        return json(
                            {
                                message:
                                    'The server could not confirm the saved request.',
                            },
                            500,
                        );
                    }
                    idempotentResults.set(key, {
                        body: structuredClone(body!),
                        response,
                    });
                    return json(response);
                }

                if (
                    url.pathname === '/draft/restore/draft-1' &&
                    method === 'POST'
                ) {
                    const key = String(body?.idempotency_key);
                    const prior = idempotentResults.get(key);
                    if (prior) return json(prior.response);
                    const current = latest();
                    if (
                        !current ||
                        body?.expected_version !== current.version
                    ) {
                        return json(
                            {
                                message:
                                    'The draft changed since it was loaded.',
                            },
                            409,
                        );
                    }
                    const source = revisions.find(
                        (revision) =>
                            revision.revision_identity ===
                            body?.source_revision_identity,
                    );
                    if (!source)
                        return json(
                            {
                                message:
                                    'The selected revision is unavailable.',
                            },
                            404,
                        );
                    const restored = makeRevision(
                        current.version + 1,
                        source.content,
                        body?.reason ?? '',
                    );
                    revisions.push(restored);
                    const response = { status: 'success', revision: restored };
                    idempotentResults.set(key, {
                        body: structuredClone(body!),
                        response,
                    });
                    return json(response);
                }
                if (url.pathname === '/draft/defaults' && method === 'GET') {
                    return json({
                        version: 'unreviewed-cmi-default-proposal-v1',
                        education_sources: [
                            {
                                pathway: 'new',
                                source_namespace: 'shs',
                                source_key: 'STEM',
                                label: 'Science, Technology, Engineering and Mathematics',
                                classification: 'strand',
                                id: 101,
                                version: 1,
                                active: true,
                            },
                            {
                                pathway: 'new',
                                source_namespace: 'shs',
                                source_key: 'TVL',
                                label: 'Technical-Vocational-Livelihood',
                                classification: 'strand',
                                id: 102,
                                version: 2,
                                active: true,
                            },
                        ],
                        proposal: {
                            draft_proposal: {
                                identity: 'program-12:2026',
                                version: 1,
                                status: 'unreviewed',
                                program_code: 'EDU',
                                sources: [
                                    {
                                        url: 'https://example.test/program',
                                        title: 'Program source',
                                    },
                                ],
                                assumptions: ['Editable proposal assumption'],
                                rationale:
                                    'A test proposal for explicit local review.',
                            },
                            categories: { highly: { gwa: { from: 88 } } },
                            weights: { gwa: 0.2, LOGIC: 0.1 },
                            education_relationship_proposals: [
                                {
                                    pathway: 'new',
                                    source_namespace: 'shs',
                                    source_key: 'STEM',
                                    category: null,
                                    status: 'unreviewed',
                                    rationale: 'Unknown pending review.',
                                    sources: ['https://example.test/strand'],
                                    assumptions: ['Do not infer from name.'],
                                },
                            ],
                        },
                    });
                }

                throw new Error(
                    `Unexpected HTTP request: ${method} ${url.pathname}`,
                );
            },
        );
        vi.stubGlobal('fetch', fetchMock);

        const props = {
            program: { id: 12, name: 'Education' },
            cycle: { id: 24, name: '2026–2027' },
            permissions: { view: true, edit: true },
            urls: {
                current: '/draft/current',
                start: '/draft/start',
                save: '/draft/save',
                defaults: '/draft/defaults',
                sources: '/draft/sources',
                history: (identity: string) => `/draft/history/${identity}`,
                restore: (identity: string) => `/draft/restore/${identity}`,
            },
        };
        const view = render(SuccessorDraftWorkspace, { props });

        expect(
            await screen.findByText(
                'No successor draft exists for this program and academic cycle.',
            ),
        ).toBeTruthy();
        expect(requests[0]).toMatchObject({
            method: 'GET',
            path: '/draft/current',
            body: null,
        });
        expect(
            screen.getByRole('button', { name: 'Start draft' }),
        ).toHaveProperty('disabled', true);

        await fireEvent.input(
            screen.getByLabelText(/Reason for starting the draft/),
            {
                target: { value: '  Open reviewed benchmark work  ' },
            },
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Start draft' }),
        );
        const definitionsButton = await screen.findByRole('button', {
            name: 'Definitions',
        });
        expect(definitionsButton.getAttribute('aria-pressed')).toBe('true');
        await fireEvent.click(
            screen.getByRole('tab', { name: 'GWA' }),
        );
        expect(
            screen.getByLabelText('GWA From').closest('[hidden]'),
        ).toBeNull();
        const requestsBeforeSwitching = requests.length;
        await fireEvent.click(screen.getByRole('button', { name: 'Weights' }));
        expect(
            screen.getByRole('spinbutton', { name: 'GWA' }).closest('[hidden]'),
        ).toBeNull();
        await fireEvent.input(screen.getByRole('spinbutton', { name: 'GWA' }), {
            target: { value: '0' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '');
        await fireEvent.input(screen.getByLabelText('GWA From'), {
            target: { value: '85' },
        });
        await fireEvent.click(screen.getByRole('button', { name: 'Weights' }));
        expect(screen.getByRole('spinbutton', { name: 'GWA' })).toHaveProperty(
            'value',
            '0',
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(requests).toHaveLength(requestsBeforeSwitching);

        await fireEvent.input(screen.getByLabelText(/Save reason/), {
            target: { value: 'Reviewed first range' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 2 is current.');
        expect(
            requests.filter((request) => request.path === '/draft/save'),
        ).toHaveLength(1);
        expect(revisions[1]).toMatchObject({
            version: 2,
            reason: 'Reviewed first range',
            content: {
                categories: { highly: { gwa: { from: 85 } } },
                weights: { gwa: 0 },
            },
        });
        await fireEvent.input(screen.getByLabelText('GWA From'), {
            target: { value: '90' },
        });
        await fireEvent.input(screen.getByLabelText(/Save reason/), {
            target: { value: 'Dirty field retained' },
        });
        const requestsBeforeHistorySwitch = requests.length;
        await fireEvent.click(screen.getByRole('button', { name: 'History' }));
        expect(
            screen.getByRole('button', {
                name: 'Select revision 2 to restore',
            }),
        ).toBeTruthy();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '90');
        expect(screen.getByLabelText(/Save reason/)).toHaveProperty(
            'value',
            'Dirty field retained',
        );
        expect(requests).toHaveLength(requestsBeforeHistorySwitch);
        const concurrent = makeRevision(
            3,
            {
                ...structuredClone(revisions[1].content),
                external_note: 'Concurrent edit',
            },
            'Concurrent update',
        );
        revisions.push(concurrent);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        expect((await screen.findByRole('alert')).textContent).toContain(
            'A newer revision was saved by another editor.',
        );
        expect(
            await screen.findByText('Review current server revision 3'),
        ).toBeTruthy();
        expect(
            within(
                screen.getByRole('region', {
                    name: 'Current server values for conflict review, revision 3',
                }),
            ).getByLabelText('GWA From'),
        ).toHaveProperty('value', '85');
        expect(
            within(
                screen.getByRole('region', { name: 'Current draft ranges' }),
            ).getByLabelText('GWA From'),
        ).toHaveProperty('value', '90');
        expect(screen.getByText('Unsaved local edits')).toBeTruthy();
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Keep my local edits against version 3',
            }),
        );
        expect(
            await screen.findByText(
                'You chose to keep local edits against revision 3. Review them before saving.',
            ),
        ).toBeTruthy();
        expect(
            within(
                screen.getByRole('region', { name: 'Current draft ranges' }),
            ).getByLabelText('GWA From'),
        ).toHaveProperty('value', '90');
        await fireEvent.input(screen.getByLabelText(/Save reason/), {
            target: { value: 'Keep local edits after conflict' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 4 is current.');
        expect(revisions).toHaveLength(4);

        await screen.findByText('Revision 1');
        await fireEvent.click(screen.getByRole('button', { name: 'History' }));
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Select revision 2 to restore',
            }),
        );
        await fireEvent.input(screen.getByLabelText(/Reason for restoring/), {
            target: { value: 'Restore reviewed first range' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        await fireEvent.click(screen.getByRole('button', { name: 'History' }));
        await fireEvent.click(
            screen.getByRole('button', { name: 'Restore as new revision' }),
        );
        await screen.findByText('Revision 5 is current.');
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(revisions[4]).toMatchObject({
            version: 5,
            reason: 'Restore reviewed first range',
            content: { categories: { highly: { gwa: { from: 85 } } } },
        });
        expect(
            requests.find(
                (request) => request.path === '/draft/restore/draft-1',
            )?.body,
        ).toMatchObject({
            source_revision_identity: 'revision-2',
            expected_version: 4,
            reason: 'Restore reviewed first range',
        });

        await fireEvent.input(screen.getByLabelText('GWA From'), {
            target: { value: '92' },
        });
        await fireEvent.input(screen.getByLabelText(/Save reason/), {
            target: { value: 'Retry uncertain save' },
        });
        failNextCommittedSave = true;
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        expect((await screen.findByRole('alert')).textContent).toContain(
            'The outcome is uncertain. Retry this exact request before starting another change.',
        );
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '92');
        const attemptedSave = requests
            .filter((request) => request.path === '/draft/save')
            .at(-1);
        expect(attemptedSave?.body).toMatchObject({
            expected_version: 5,
            reason: 'Retry uncertain save',
            content: {
                categories: { highly: { gwa: { from: 92 } } },
                weights: { gwa: 0 },
            },
        });
        const attemptedKey = attemptedSave?.body?.idempotency_key;
        const requestsBeforeRetry = requests.length;
        await fireEvent.click(screen.getByRole('button', { name: 'Weights' }));
        await fireEvent.click(screen.getByRole('button', { name: 'History' }));
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(requests).toHaveLength(requestsBeforeRetry);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Retry same request' }),
        );
        await screen.findByText('Revision 6 is current.');
        const saveAttempts = requests.filter(
            (request) => request.path === '/draft/save',
        );
        expect(saveAttempts.slice(-2).map((request) => request.body)).toEqual([
            attemptedSave?.body,
            attemptedSave?.body,
        ]);
        expect(saveAttempts.at(-1)?.body?.idempotency_key).toBe(attemptedKey);
        expect(revisions).toHaveLength(6);
        expect(revisions[5]).toMatchObject({
            version: 6,
            content: {
                categories: { highly: { gwa: { from: 92 } } },
                weights: { gwa: 0 },
            },
        });
        await fireEvent.click(
            screen.getByText('Starting defaults', { selector: 'summary' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Load starting proposal' }),
        );
        expect(
            await screen.findByText(
                'A test proposal for explicit local review.',
            ),
        ).toBeTruthy();
        expect(
            within(
                screen.getByRole('region', { name: 'Current draft ranges' }),
            ).getByLabelText('GWA From'),
        ).toHaveProperty('value', '92');
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Preview / apply to local draft',
            }),
        );
        expect(
            within(
                screen.getByRole('region', { name: 'Current draft ranges' }),
            ).getByLabelText('GWA From'),
        ).toHaveProperty('value', '92');
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Confirm apply to local draft',
            }),
        );
        expect(
            within(
                screen.getByRole('region', { name: 'Current draft ranges' }),
            ).getByLabelText('GWA From'),
        ).toHaveProperty('value', '88');
        await fireEvent.click(
            screen.getByRole('tab', { name: 'Education fit' }),
        );
        await screen.findByRole('region', { name: 'Unknown alignment' });
        await fireEvent.click(
            within(
                screen.getByRole('region', { name: 'Unknown alignment' }),
            ).getByRole('button', { name: 'Add to Unknown' }),
        );
        await fireEvent.input(
            screen.getByLabelText('Search existing references'),
            { target: { value: 'TVL' } },
        );
        await fireEvent.click(
            await screen.findByRole('checkbox', {
                name: /Technical-Vocational-Livelihood/,
            }),
        );
        await fireEvent.input(
            screen.getByLabelText(/Note for selected choices/),
            { target: { value: 'Staff TVL review is pending.' } },
        );
        expect(
            screen.getByRole('button', { name: 'Save draft' }),
        ).toHaveProperty('disabled', true);
        const requestsBeforeFormSwitch = requests.length;
        await fireEvent.click(
            screen.getByRole('button', { name: 'Weights' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(
            screen.getByLabelText(/Note for selected choices/),
        ).toHaveProperty('value', 'Staff TVL review is pending.');
        expect(
            screen.getByLabelText('Search existing references'),
        ).toHaveProperty('value', 'TVL');
        expect(
            screen
                .getByRole('checkbox', {
                    name: /Technical-Vocational-Livelihood/,
                })
                .getAttribute('aria-checked'),
        ).toBe('true');
        expect(requests).toHaveLength(requestsBeforeFormSwitch);
        await fireEvent.click(
            screen.getByRole('button', { name: /^Add selected \(/ }),
        );
        const stemRow = within(
            screen.getByRole('region', { name: 'Unknown alignment' }),
        )
            .getByText(/Science, Technology, Engineering and Mathematics/)
            .closest('li')!;
        await fireEvent.click(
            within(stemRow).getByRole('button', {
                name: /Remove .* from this course/,
            }),
        );
        await fireEvent.input(screen.getByLabelText(/Save reason/), {
            target: { value: 'Save reviewed unreviewed proposal' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 7 is current.');
        expect(revisions[6].content).toMatchObject({
            draft_proposal: {
                status: 'unreviewed',
                identity: 'program-12:2026',
                sources: [{ url: 'https://example.test/program' }],
            },
            education_relationship_proposals: [
                {
                    source_namespace: 'shs',
                    source_key: 'TVL',
                    category: null,
                    status: 'unreviewed',
                    rationale: 'Staff TVL review is pending.',
                },
            ],
            weights: { gwa: 0.2, LOGIC: 0.1 },
        });
        expect(
            requests.filter((request) => request.path === '/draft/save').at(-1)
                ?.body?.education_relationship_selections,
        ).toEqual([
            {
                pathway: 'new',
                source_entry_id: 102,
                expected_entry_version: 2,
                source_namespace: 'shs',
                source_key: 'TVL',
            },
        ]);
        const defaultsLoadsBeforeReopen = requests.filter(
            (request) => request.path === '/draft/defaults',
        ).length;
        view.unmount();
        render(SuccessorDraftWorkspace, { props });
        await fireEvent.click(
            await screen.findByRole('tab', { name: 'Education fit' }),
        );
        expect(
            within(
                screen.getByRole('region', { name: 'Unknown alignment' }),
            ).getByText(/shs:TVL · source unavailable/),
        ).toBeTruthy();
        await fireEvent.click(
            within(
                screen.getByRole('region', { name: 'Unknown alignment' }),
            ).getByRole('button', { name: 'Add to Unknown' }),
        );
        await fireEvent.input(
            screen.getByLabelText('Search existing references'),
            { target: { value: 'Ordinary-load-only' } },
        );
        const guardedNavigation = new Event('beforeunload', {
            cancelable: true,
        });
        window.dispatchEvent(guardedNavigation);
        expect(guardedNavigation.defaultPrevented).toBe(true);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Weights' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        expect(
            screen.getByLabelText('Search existing references'),
        ).toHaveProperty('value', 'Ordinary-load-only');
        await fireEvent.click(
            screen.getByRole('button', { name: 'Cancel pending changes' }),
        );
        const cleanNavigation = new Event('beforeunload', { cancelable: true });
        window.dispatchEvent(cleanNavigation);
        expect(cleanNavigation.defaultPrevented).toBe(false);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Notes & sources' }),
        );
        expect(screen.getByLabelText('Staff rationale')).toHaveProperty(
            'value',
            'Staff TVL review is pending.',
        );
        await fireEvent.input(screen.getByLabelText('Staff rationale'), {
            target: { value: '' },
        });
        expect(
            screen.getByRole('button', { name: 'Save draft' }),
        ).toHaveProperty('disabled', true);
        await fireEvent.input(screen.getByLabelText('Staff rationale'), {
            target: { value: 'Corrected historical reference note.' },
        });
        await waitFor(() =>
            expect(
                screen.getByRole('button', { name: 'Save draft' }),
            ).toHaveProperty('disabled', false),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 8 is current.');
        expect(
            revisions[7].content.education_relationship_proposals[0],
        ).toMatchObject({
            source_key: 'TVL',
            category: null,
            rationale: 'Corrected historical reference note.',
        });
        await fireEvent.click(
            within(
                screen.getByRole('region', { name: 'Unknown alignment' }),
            ).getByRole('button', { name: 'Add to Unknown' }),
        );
        await fireEvent.input(
            screen.getByLabelText('Search existing references'),
            { target: { value: 'Ordinary-load-only' } },
        );
        await fireEvent.click(
            await screen.findByRole('checkbox', {
                name: /Ordinary-load-only option/,
            }),
        );
        await fireEvent.input(
            screen.getByLabelText(/Note for selected choices/),
            { target: { value: 'Review this source independently.' } },
        );
        await fireEvent.click(
            screen.getByRole('button', { name: /^Add selected \(/ }),
        );
        expect(
            within(
                screen.getByRole('region', { name: 'Unknown alignment' }),
            ).getByText(/shs:TVL · source unavailable/),
        ).toBeTruthy();
        expect(
            within(
                screen.getByRole('region', { name: 'Unknown alignment' }),
            ).getByText('Ordinary-load-only option'),
        ).toBeTruthy();
        expect(
            requests.filter((request) => request.path === '/draft/defaults'),
        ).toHaveLength(defaultsLoadsBeforeReopen);
    }, 15_000);
});
