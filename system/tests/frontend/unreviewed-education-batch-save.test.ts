// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import SuccessorDraftWorkspace from '../../resources/js/Components/admission-support/SuccessorDraftWorkspace.svelte';

type Revision = { draft_identity: string; revision_identity: string; version: number; content: Record<string, any> };
type Request = { method: string; path: string; body: Record<string, any> | null };

const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
const sources = [
    { id: 11, version: 3, label: 'Computer Studies', acronym: null, classification: null, source_namespace: 'SHS', source_key: 'computer-studies' },
    { id: 27, version: 4, label: 'Intro to Computing', acronym: null, classification: null, source_namespace: 'COLLEGE', source_key: 'intro-computing' },
];
const baseline = () => ({
    categories: { highly: { gwa: { from: 80, to: 100 } } },
    unreviewed_education_identities: [],
});

function mount(options: { conflict?: boolean; conflictSameSource?: boolean; uncertainFirstSave?: boolean; delayedFreshness?: boolean } = {}) {
    const state = {
        revision: { draft_identity: 'draft-1', revision_identity: 'revision-1', version: 1, content: baseline() } as Revision,
        catalog: sources.map((source) => ({ ...source })),
        freshnessResolve: null as ((response: Response) => void) | null,
    };
    const requests: Request[] = [];
    let delayedFreshnessStarted = false;
    const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const url = new URL(String(input), 'http://localhost');
        const method = init?.method ?? 'GET';
        const body = init?.body ? JSON.parse(String(init.body)) as Record<string, any> : null;
        requests.push({ method, path: url.pathname, body });
        if (url.pathname === '/draft/current') {
            if (options.delayedFreshness && requests.filter((request) => request.path === '/draft/current').length > 2 && !delayedFreshnessStarted) {
                delayedFreshnessStarted = true;
                const deferred = Promise.withResolvers<Response>();
                state.freshnessResolve = deferred.resolve;
                return deferred.promise;
            }
            const identities = state.revision.content.unreviewed_education_identities as Array<{ pathway: string; source_entry_id: number; source_entry_version: number }>;
            const freshness = identities.map((identity) => {
                const source = state.catalog.find((item) => item.id === identity.source_entry_id);
                return {
                    pathway: identity.pathway,
                    source_entry_id: identity.source_entry_id,
                    captured_version: identity.source_entry_version,
                    current_version: source?.version,
                    status: source?.version === identity.source_entry_version ? 'current' : 'stale',
                };
            });
            return json({ status: 'success', draft: { draft_identity: state.revision.draft_identity, current_version: state.revision.version, revision: state.revision, education_source_freshness: freshness } });
        }
        if (url.pathname === '/draft/history/draft-1') return json({ status: 'success', draft_identity: 'draft-1', revisions: [state.revision] });
        if (url.pathname === '/education/sources') {
            const pathway = url.searchParams.get('pathway');
            return json({ items: pathway === 'strands' ? [state.catalog[0]] : [state.catalog[1]], next_cursor: null });
        }
        if (url.pathname === '/draft/save') {
            const saves = requests.filter((request) => request.path === '/draft/save');
            if (options.uncertainFirstSave && saves.length === 1) return new Response('gateway timeout', { status: 504 });
            if ((options.conflict || options.conflictSameSource) && saves.length === 1) {
                const content: Revision['content'] = { ...baseline(), categories: { highly: { gwa: { from: 82, to: 100 } } } };
                if (options.conflictSameSource) {
                    content.unreviewed_education_identities = [{
                        pathway: 'strands', source_entry_id: 11, source_entry_version: 3,
                        snapshot: { label: 'Computer Studies', acronym: null, classification: null, crosswalk: { source_namespace: 'SHS', source_key: 'computer-studies' } },
                    }];
                }
                state.revision = { ...state.revision, revision_identity: 'revision-2', version: 2, content };
                return json({ message: 'Draft revision changed.', conflict_code: 'draft_version_changed' }, 409);
            }
            const version = state.revision.version + 1;
            const pendingIdentities = (body!.pending_education_identities as Array<{ pathway: string; source_entry_id: number; expected_entry_version: number }>).map((pendingIdentity) => {
                const source = state.catalog.find((item) => item.id === pendingIdentity.source_entry_id)!;
                return {
                    pathway: pendingIdentity.pathway,
                    source_entry_id: pendingIdentity.source_entry_id,
                    source_entry_version: pendingIdentity.expected_entry_version,
                    snapshot: {
                        label: source.label,
                        acronym: source.acronym,
                        classification: source.classification,
                        crosswalk: { source_namespace: source.source_namespace, source_key: source.source_key },
                    },
                };
            });
            const identities = [
                ...state.revision.content.unreviewed_education_identities.filter((identity: { pathway: string; source_entry_id: number }) =>
                    !pendingIdentities.some((pendingIdentity) => pendingIdentity.pathway === identity.pathway && pendingIdentity.source_entry_id === identity.source_entry_id)),
                ...pendingIdentities,
            ];
            state.revision = {
                draft_identity: 'draft-1',
                revision_identity: `revision-${version}`,
                version,
                content: {
                    ...body!.content,
                    unreviewed_education_identities: identities,
                },
            };
            return json({ status: 'success', revision: state.revision });
        }
        throw new Error(`Unexpected HTTP request: ${method} ${url.pathname}`);
    });
    vi.stubGlobal('fetch', fetchMock);
    const view = render(SuccessorDraftWorkspace, { props: {
        program: { id: 12, name: 'Education' }, cycle: { id: 24, name: '2026–2027' }, permissions: { view: true, edit: true },
        urls: { current: '/draft/current', save: '/draft/save', history: (id: string) => `/draft/history/${id}`, sources: '/education/sources' },
    } });
    return { ...view, requests, state };
}

async function stageBothPathways(app: ReturnType<typeof mount>) {
    await screen.findByText('Current revision:');
    const pools = [
        { pathway: 'strands', label: 'Computer Studies', identity: 'SHS' },
        { pathway: 'previous_courses', label: 'Intro to Computing', identity: 'COLLEGE' },
    ];

    for (let index = 0; index < pools.length; index += 1) {
        const pool = pools[index]!;
        const region = screen.getByRole('region', { name: pool.pathway === 'strands' ? 'Unreviewed SHS strands and tracks' : 'Unreviewed previous college courses' });
        await fireEvent.click(within(region).getByRole('button', { name: 'Load active sources' }));
        const selectButton = await within(region).findByRole('button', {
            name: new RegExp(`Select ${pool.label}, ${pool.identity}`, 'i'),
        });
        await fireEvent.click(selectButton);
        expect(await within(region).findByText(new RegExp(`${pool.label}.*v`))).toBeTruthy();
    }

    await waitFor(() => {
        expect(app.requests.filter((request) => request.path === '/education/sources')).toHaveLength(2);
    });
    expect(app.requests.filter((request) => request.path === '/education/sources').map((request) => request.method)).toEqual(['GET', 'GET']);
}


afterEach(() => { cleanup(); vi.unstubAllGlobals(); vi.restoreAllMocks(); });

describe('batched staged education identities in the actual draft workspace', () => {
    it('combines unsaved numeric edits and both pathway selections in one Save without rating or reviewer fields', async () => {
        const app = mount();
        await stageBothPathways(app);
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '81' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/i), { target: { value: 'Align draft identities' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await waitFor(() => expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(1));
        const payload = app.requests.find((request) => request.path === '/draft/save')!.body!;
        expect(payload.pending_education_identities).toEqual([
            { pathway: 'strands', source_entry_id: 11, expected_entry_version: 3 },
            { pathway: 'previous_courses', source_entry_id: 27, expected_entry_version: 4 },
        ]);
        expect(payload.content.categories.highly.gwa.from).toBe(81);
        expect(app.state.revision.version).toBe(2);
        expect(app.state.revision.content.unreviewed_education_identities).toEqual([
            {
                pathway: 'strands',
                source_entry_id: 11,
                source_entry_version: 3,
                snapshot: {
                    label: 'Computer Studies',
                    acronym: null,
                    classification: null,
                    crosswalk: { source_namespace: 'SHS', source_key: 'computer-studies' },
                },
            },
            {
                pathway: 'previous_courses',
                source_entry_id: 27,
                source_entry_version: 4,
                snapshot: {
                    label: 'Intro to Computing',
                    acronym: null,
                    classification: null,
                    crosswalk: { source_namespace: 'COLLEGE', source_key: 'intro-computing' },
                },
            },
        ]);
        expect(payload.reason).toBe('Align draft identities');
        expect(payload).not.toHaveProperty('ratings');
        expect(payload).not.toHaveProperty('reviewer');
        expect(JSON.stringify(payload)).not.toMatch(/rating|reviewer/i);
        expect(app.requests.filter((request) => request.path === '/education/capture')).toHaveLength(0);
    });

    it('retries an unknown Save outcome with the exact original request and key', async () => {
        const app = mount({ uncertainFirstSave: true });
        await stageBothPathways(app);
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        const retry = await screen.findByRole('button', { name: 'Retry same request' });
        await waitFor(() => expect(retry).toHaveProperty('disabled', false));
        const first = app.requests.find((request) => request.path === '/draft/save')!.body;
        expect(first).not.toBeNull();
        await fireEvent.click(retry);
        await waitFor(() => expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(2));
        expect(app.requests.filter((request) => request.path === '/draft/save')[1]!.body).toEqual(first);
    });

    it('discards staged selections locally without making a request', async () => {
        const app = mount();
        await stageBothPathways(app);
        expect(screen.getAllByText('Selected for next Save')).toHaveLength(2);
        const saveCount = app.requests.filter((request) => request.path === '/draft/save').length;
        await fireEvent.click(screen.getByRole('button', { name: 'Discard local edits' }));
        await waitFor(() => expect(screen.queryByText('Selected for next Save')).toBeNull());
        expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(saveCount);
        expect(app.requests.filter((request) => request.method !== 'GET')).toHaveLength(0);
    });

    it('retains staged selections after a stale revision conflict', async () => {
        const app = mount({ conflict: true });
        await stageBothPathways(app);
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '81' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await screen.findByRole('heading', { name: /Review current server revision 2/i });
        expect(screen.getAllByText('Selected for next Save')).toHaveLength(2);
        expect(within(screen.getByRole('region', { name: /current draft ranges/i })).getByLabelText('GWA From')).toHaveProperty('value', '81');
        expect(within(screen.getByRole('region', { name: /Current server values/i })).getByLabelText('GWA From')).toHaveProperty('value', '82');
        expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(1);
        expect(app.requests.filter((request) => request.path === '/draft/save')[0]!.body!.pending_education_identities).toHaveLength(2);
    });
    it('replaces a staged stale source with the refreshed active version before Save', async () => {
        const app = mount();
        await screen.findByText('Current revision:');
        const region = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await fireEvent.click(within(region).getByRole('button', { name: 'Load active sources' }));
        await fireEvent.click(await within(region).findByRole('button', { name: /Select Computer Studies, SHS/i }));
        app.state.catalog[0] = { ...app.state.catalog[0]!, version: 4, label: 'Computer Studies Updated' };

        await fireEvent.click(within(region).getByRole('button', { name: 'Refresh active sources' }));
        const replace = await within(region).findByRole('button', { name: 'Replace staged v3 with current v4' });
        await fireEvent.click(replace);

        expect(within(region).getByText('Computer Studies Updated · v4')).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await waitFor(() => expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(1));
        expect(app.requests.find((request) => request.path === '/draft/save')!.body!.pending_education_identities).toEqual([
            { pathway: 'strands', source_entry_id: 11, expected_entry_version: 4 },
        ]);
        expect(app.state.revision.content.unreviewed_education_identities[0]!.source_entry_version).toBe(4);
    });

    it('keeps a remotely saved copy of the same source and omits it from the next pending save', async () => {
        const app = mount({ conflictSameSource: true });
        await screen.findByText('Current revision:');
        const region = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await fireEvent.click(within(region).getByRole('button', { name: 'Load active sources' }));
        await fireEvent.click(await within(region).findByRole('button', { name: /Select Computer Studies, SHS/i }));
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '81' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await screen.findByRole('heading', { name: /Review current server revision 2/i });

        await fireEvent.click(screen.getByRole('button', { name: 'Keep my local edits against version 2' }));
        await waitFor(() => expect(screen.queryByRole('heading', { name: /Review current server revision/i })).toBeNull());
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await waitFor(() => expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(2));

        expect(app.requests.filter((request) => request.path === '/draft/save')[1]!.body!.content.categories.highly.gwa.from).toBe(81);
        expect(app.requests.filter((request) => request.path === '/draft/save')[1]!.body!.pending_education_identities).toEqual([]);
        expect(app.state.revision.content.unreviewed_education_identities).toHaveLength(1);
        expect(app.state.revision.content.unreviewed_education_identities[0]!.source_entry_id).toBe(11);
    });

    it('does not make a draft dirty when a concurrent save already satisfied its only selection', async () => {
        mount({ conflictSameSource: true });
        await screen.findByText('Current revision:');
        const region = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await fireEvent.click(within(region).getByRole('button', { name: 'Load active sources' }));
        await fireEvent.click(await within(region).findByRole('button', { name: /Select Computer Studies, SHS/i }));
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await screen.findByRole('heading', { name: /Review current server revision 2/i });
        await fireEvent.click(screen.getByRole('button', { name: 'Keep my local edits against version 2' }));
        await waitFor(() => expect(screen.queryByRole('heading', { name: /Review current server revision/i })).toBeNull());
        expect(screen.getByRole('button', { name: 'Save draft' })).toHaveProperty('disabled', true);
    });

    it('ignores an older source-freshness response that arrives after Save', async () => {
        const app = mount({ delayedFreshness: true });
        await screen.findByText('Current revision:');
        const region = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await fireEvent.click(within(region).getByRole('button', { name: 'Load active sources' }));
        await fireEvent.click(await within(region).findByRole('button', { name: /Select Computer Studies, SHS/i }));
        await fireEvent.click(within(region).getByRole('button', { name: 'Refresh active sources' }));
        await waitFor(() => expect(app.state.freshnessResolve).toBeTypeOf('function'));

        const oldRevision = app.state.revision;
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await waitFor(() => expect(app.state.revision.version).toBe(2));
        app.state.freshnessResolve!(json({
            status: 'success',
            draft: { draft_identity: oldRevision.draft_identity, current_version: oldRevision.version, revision: oldRevision, education_source_freshness: [] },
        }));

        await waitFor(() => expect(screen.queryByRole('heading', { name: /Review current server revision/i })).toBeNull());
        expect(app.state.revision.version).toBe(2);
        expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(1);
    });
});

