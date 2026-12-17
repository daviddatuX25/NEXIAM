// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import SuccessorDraftWorkspace from '../../resources/js/Components/admission-support/SuccessorDraftWorkspace.svelte';


type Revision = { draft_identity: string; revision_identity: string; version: number; content: Record<string, any> };

const makeSource = (id: number, namespace: string, key: string) => ({
    id, version: 3, label: 'Computer Studies', acronym: null, classification: null,
    source_namespace: namespace, source_key: key,
});
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });


type WorkspaceRequest = { method: string; path: string; query: string; body: Record<string, any> | null };

function mountNetworkWorkspace(options: {
    permissions?: { view: boolean; edit: boolean };
    onRequest?: (request: WorkspaceRequest, attempt: number, state: { revision: Revision }) => Promise<Response | undefined>;
} = {}) {
    const state = {
        revision: {
            draft_identity: 'draft-1',
            revision_identity: 'revision-1',
            version: 1,
            content: { categories: {}, unreviewed_education_identities: [] },
        } as Revision,
    };
    const requests: WorkspaceRequest[] = [];
    const sources = [makeSource(11, 'SHS', 'computer-studies'), makeSource(27, 'COLLEGE', 'computer-studies')];
    let saveAttempt = 0;
    const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const url = new URL(String(input), 'http://localhost');
        const method = init?.method ?? 'GET';
        const body = init?.body ? JSON.parse(String(init.body)) as Record<string, any> : null;
        const request = { method, path: url.pathname, query: url.search, body };
        requests.push(request);
        const attempt = request.path === '/draft/save' ? ++saveAttempt : 0;
        const intercepted = await options.onRequest?.(request, attempt, state);
        if (intercepted) return intercepted;

        if (request.path === '/draft/current' && method === 'GET') {
            return json({ status: 'success', draft: { draft_identity: state.revision.draft_identity, current_version: state.revision.version, revision: state.revision } });
        }
        if (request.path === '/draft/history/draft-1' && method === 'GET') {
            return json({ status: 'success', draft_identity: 'draft-1', revisions: [state.revision] });
        }
        if (request.path === '/education/sources' && method === 'GET') {
            return json({ items: sources.filter((source) => url.searchParams.get('pathway') === 'strands' ? source.id === 11 : source.id === 27), next_cursor: null });
        }
        if (request.path === '/draft/save' && method === 'POST') {
            const identities = (body?.pending_education_identities ?? []).map((pending: Record<string, any>) => {
                const source = sources.find((item) => item.id === pending.source_entry_id);
                return {
                    pathway: pending.pathway,
                    source_entry_id: pending.source_entry_id,
                    source_entry_version: pending.expected_entry_version,
                    snapshot: {
                        label: source?.label ?? '',
                        acronym: source?.acronym ?? null,
                        classification: source?.classification ?? null,
                        crosswalk: { source_namespace: source?.source_namespace ?? '', source_key: source?.source_key ?? '' },
                    },
                };
            });
            state.revision = {
                draft_identity: 'draft-1',
                revision_identity: `revision-${state.revision.version + 1}`,
                version: state.revision.version + 1,
                content: {
                    ...body?.content,
                    unreviewed_education_identities: [
                        ...(body?.content?.unreviewed_education_identities ?? []),
                        ...identities,
                    ],
                },
            };
            return json({ status: 'success', revision: state.revision });
        }
        throw new Error(`Unexpected HTTP request: ${method} ${request.path}`);
    });
    vi.stubGlobal('fetch', fetchMock);
    const view = render(SuccessorDraftWorkspace, {
        props: {
            program: { id: 12, name: 'Education' },
            cycle: { id: 24, name: '2026–2027' },
            permissions: options.permissions ?? { view: true, edit: true },
            urls: {
                current: '/draft/current',
                save: '/draft/save',
                history: (identity: string) => `/draft/history/${identity}`,
                sources: '/education/sources',
            },
        },
    });
    return { ...view, requests, fetchMock, state };
}
async function clickEnabled(button: HTMLElement): Promise<void> {
    await waitFor(() => expect(button).toHaveProperty('disabled', false));
    await fireEvent.click(button);
}


afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

describe('SuccessorDraftWorkspace capture access and concurrency', () => {
    it('preserves a concurrent source identity pool and local numeric delta after a save conflict', async () => {
        const app = mountNetworkWorkspace({
            onRequest: async (request, _attempt, state) => {
                if (request.path !== '/draft/save') return undefined;
                state.revision = {
                    draft_identity: 'draft-1',
                    revision_identity: 'revision-2',
                    version: 2,
                    content: {
                        categories: { highly: { gwa: { from: 80 } } },
                        unreviewed_education_identities: [{
                            pathway: 'strands', source_entry_id: 11, source_entry_version: 3,
                            snapshot: { label: 'Server captured pool identity', acronym: null, classification: null, crosswalk: { source_namespace: 'SHS', source_key: 'server-pool' } },
                        }],
                    },
                };
                return json({ message: 'Draft changed.', conflict_code: 'draft_version_changed' }, 409);
            },
        });
        await screen.findByText('Current revision:');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '91' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Save local numeric edit' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));

        expect((await screen.findByRole('alert')).textContent).toContain('A newer revision was saved by another editor.');
        const serverValues = await screen.findByRole('region', { name: 'Current server values for conflict review, revision 2' });
        expect(within(serverValues).getByLabelText('GWA From')).toHaveProperty('value', '80');
        expect(within(screen.getByRole('region', { name: 'Current draft ranges' })).getByLabelText('GWA From')).toHaveProperty('value', '91');
        expect(within(serverValues).getByText('Server captured pool identity')).toBeTruthy();
        expect(screen.getByText('Unsaved local edits')).toBeTruthy();
        expect(app.requests.find((request) => request.path === '/draft/save')?.body?.pending_education_identities).toEqual([]);
    });
    it('preserves a newer GWA edit made after conflict review fails and before retry succeeds', async () => {
        let failReview = true;
        mountNetworkWorkspace({
            onRequest: async (request, _attempt, state) => {
                if (request.path === '/draft/save') {
                    state.revision = {
                        draft_identity: 'draft-1', revision_identity: 'revision-2', version: 2,
                        content: { categories: { highly: { gwa: { from: 80 } } }, unreviewed_education_identities: [] },
                    };
                    return json({ message: 'Draft changed.', conflict_code: 'draft_version_changed' }, 409);
                }
                if (request.path === '/draft/current' && state.revision.version === 2 && failReview) {
                    failReview = false;
                    return json({ message: 'Review temporarily unavailable.' }, 500);
                }
                return undefined;
            },
        });
        await screen.findByText('Current revision:');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '91' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Save local numeric edit' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        await screen.findByRole('button', { name: 'Retry review' });
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '94' } });
        await clickEnabled(screen.getByRole('button', { name: 'Retry review' }));
        const serverValues = await screen.findByRole('region', { name: 'Current server values for conflict review, revision 2' });
        expect(within(serverValues).getByLabelText('GWA From')).toHaveProperty('value', '80');
        expect(within(screen.getByRole('region', { name: 'Current draft ranges' })).getByLabelText('GWA From')).toHaveProperty('value', '94');
    });

    it('restores scope A local changes after scope B fails to load', async () => {
        const app = mountNetworkWorkspace();
        await screen.findByText('Current revision:');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '93' } });
        await app.rerender({
            program: { id: 2, name: 'Education B' }, cycle: { id: 24, name: '2026–2027' },
            permissions: { view: true, edit: true },
            urls: { current: '/draft/current?scope=B', history: (identity: string) => `/draft/history/${identity}`, sources: '/education/sources' },
        });
        await screen.findByText(/could not be loaded|unavailable/i);
        await app.rerender({
            program: { id: 12, name: 'Education' }, cycle: { id: 24, name: '2026–2027' },
            permissions: { view: true, edit: true },
            urls: { current: '/draft/current', history: (identity: string) => `/draft/history/${identity}`, sources: '/education/sources' },
        });
        expect(await screen.findByText(/Local work for this scope was preserved/)).toBeTruthy();
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '93');
    });

    it('discards local edits and typed save reason and clears navigation-unsaved state', async () => {
        const app = mountNetworkWorkspace();
        await screen.findByText('Current revision:');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '92' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Do not retain this note' } });
        await clickEnabled(screen.getByRole('button', { name: 'Discard local edits' }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '');
        expect(screen.getByLabelText(/Save reason/)).toHaveProperty('value', '');
        expect(screen.queryByText('Unsaved local edits')).toBeNull();
        expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(0);
    });
    it('distinguishes edit-only denial from full view denial after a staged save', async () => {
        let denyCurrent = false;
        const editDenied = mountNetworkWorkspace({
            onRequest: async (request) => request.path === '/draft/save'
                ? json({ message: 'Write denied.' }, 403)
                : undefined,
        });
        await screen.findByText('Current revision:');
        const picker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await clickEnabled(within(picker).getByRole('button', { name: 'Load active sources' }));
        await clickEnabled(await within(picker).findByRole('button', { name: /Select .*SHS:computer-studies · catalog #11 · v3/ }));
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Stage source' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        expect(await screen.findByText('Write access was denied. Read access remains, so local edits are retained.')).toBeTruthy();
        expect(screen.getByText('Read-only view. You cannot edit, save, or restore revisions.')).toBeTruthy();
        expect(screen.getByText('Current revision:')).toBeTruthy();
        expect(within(picker).getByText(/Computer Studies/)).toBeTruthy();

        cleanup();
        vi.unstubAllGlobals();
        const fullDenied = mountNetworkWorkspace({
            onRequest: async (request) => {
                if (request.path === '/draft/save') {
                    denyCurrent = true;
                    return json({ message: 'Write denied and view revoked.' }, 403);
                }
                if (request.path === '/draft/current' && denyCurrent) return json({ message: 'View denied.' }, 403);
                return undefined;
            },
        });
        await screen.findByText('Current revision:');
        const secondPicker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await clickEnabled(within(secondPicker).getByRole('button', { name: 'Load active sources' }));
        await clickEnabled(await within(secondPicker).findByRole('button', { name: /Select .*SHS:computer-studies · catalog #11 · v3/ }));
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Stage source' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        expect(await screen.findByText('Access to this program and academic cycle is unavailable. Draft content is not shown.')).toBeTruthy();
        expect(screen.queryByText('Current revision:')).toBeNull();
        expect(screen.queryByText('Computer Studies')).toBeNull();
        expect(fullDenied.requests.filter((request) => request.path === '/draft/current')).toHaveLength(3);
        expect(editDenied.requests.filter((request) => request.path === '/draft/current')).toHaveLength(3);
    });

    it('replays an uncertain Save exactly after a 403 and restored permission', async () => {
        let denyNextRead = false;
        let committed: Revision | null = null;
        const app = mountNetworkWorkspace({
            onRequest: async (request, attempt, state) => {
                if (request.path === '/draft/current') {
                    if (denyNextRead) {
                        denyNextRead = false;
                        return json({ message: 'View temporarily revoked.' }, 403);
                    }
                    if (committed) state.revision = committed;
                    return undefined;
                }
                if (request.path === '/draft/save' && attempt === 1) {
                    committed = {
                        draft_identity: 'draft-1', revision_identity: 'revision-2', version: 2,
                        content: {
                            ...request.body?.content,
                            unreviewed_education_identities: [
                                ...(request.body?.content?.unreviewed_education_identities ?? []),
                                ...(request.body?.pending_education_identities ?? []).map((pending: Record<string, any>) => {
                                    const source = makeSource(pending.source_entry_id, 'SHS', 'computer-studies');
                                    return {
                                        pathway: pending.pathway,
                                        source_entry_id: pending.source_entry_id,
                                        source_entry_version: pending.expected_entry_version,
                                        snapshot: {
                                            label: source.label,
                                            acronym: source.acronym,
                                            classification: source.classification,
                                            crosswalk: { source_namespace: source.source_namespace, source_key: source.source_key },
                                        },
                                    };
                                }),
                            ],
                        },
                    };
                    return json({ message: 'The request may have committed.' }, 500);
                }
                if (request.path === '/draft/save' && attempt === 2) {
                    denyNextRead = true;
                    return json({ message: 'Write access temporarily revoked.' }, 403);
                }
                if (request.path === '/draft/save' && attempt === 3) {
                    state.revision = committed!;
                    return json({ status: 'success', revision: committed });
                }
                return undefined;
            },
        });
        await screen.findByText('Current revision:');
        const picker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await clickEnabled(within(picker).getByRole('button', { name: 'Load active sources' }));
        await clickEnabled(await within(picker).findByRole('button', { name: /Select .*SHS:computer-studies · catalog #11 · v3/ }));
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Stage source' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        expect((await screen.findByRole('alert')).textContent).toContain('outcome is uncertain');
        const firstSave = app.requests.find((request) => request.path === '/draft/save')!;
        await clickEnabled(screen.getByRole('button', { name: 'Retry same request' }));
        await waitFor(() => {
            expect(screen.getByRole('alert').textContent).toContain('exact request is retained until access is restored');
        });
        await waitFor(() => expect(screen.queryByText('Computer Studies')).toBeNull());
        await clickEnabled(screen.getByRole('button', { name: 'Check access and reload draft' }));
        await screen.findByRole('button', { name: 'Retry same request' });
        await clickEnabled(screen.getByRole('button', { name: 'Retry same request' }));
        expect(await screen.findByText('Revision 2 is current.')).toBeTruthy();
        const saves = app.requests.filter((request) => request.path === '/draft/save');
        expect(saves).toHaveLength(3);
        expect(saves.map((request) => request.body)).toEqual([firstSave.body, firstSave.body, firstSave.body]);
        expect(saves[0].body?.idempotency_key).toEqual(expect.any(String));
        expect(app.state.revision.version).toBe(2);
    });

    it('retains an interrupted in-flight request through a scope round trip and revoked retry', async () => {
        const originalResponse = Promise.withResolvers<Response>();
        let denyNextRead = false;
        let committed: Revision | null = null;
        const app = mountNetworkWorkspace({
            onRequest: async (request, attempt, state) => {
                if (request.path === '/draft/current' && denyNextRead) {
                    denyNextRead = false;
                    return json({ message: 'View temporarily revoked.' }, 403);
                }
                if (request.path === '/draft/save' && attempt === 1) {
                    committed = {
                        draft_identity: 'draft-1', revision_identity: 'revision-2', version: 2,
                        content: request.body!.content,
                    };
                    return originalResponse.promise;
                }
                if (request.path === '/draft/save' && attempt === 2) {
                    denyNextRead = true;
                    return json({ message: 'Write temporarily revoked.' }, 403);
                }
                if (request.path === '/draft/save' && attempt === 3) {
                    state.revision = committed!;
                    return json({ status: 'success', revision: committed });
                }
                return undefined;
            },
        });
        const scope = (id: number) => ({
            program: { id, name: `Course ${id}` }, cycle: { id: 24, name: '2026–2027' },
            permissions: { view: true, edit: true },
            urls: { current: '/draft/current', save: '/draft/save', history: () => '/draft/history/draft-1', sources: '/education/sources' },
        });
        await screen.findByText('Current revision:');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '90' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        await waitFor(() => expect(app.requests.filter(request => request.path === '/draft/save')).toHaveLength(1));
        await app.rerender(scope(2));
        await screen.findByText('Current revision:');
        await app.rerender(scope(12));
        await screen.findByRole('button', { name: 'Retry same request' });
        originalResponse.resolve(json({ message: 'Original response was lost.' }, 500));
        await clickEnabled(screen.getByRole('button', { name: 'Retry same request' }));
        await screen.findByText('Access to this program and academic cycle is unavailable. Draft content is not shown.');
        await clickEnabled(screen.getByRole('button', { name: 'Check access and reload draft' }));
        await clickEnabled(await screen.findByRole('button', { name: 'Retry same request' }));
        await screen.findByText('Revision 2 is current.');
        const saves = app.requests.filter(request => request.path === '/draft/save');
        expect(saves).toHaveLength(3);
        expect(saves[1].body).toEqual(saves[0].body);
        expect(saves[2].body).toEqual(saves[0].body);
        expect(app.state.revision.content.categories.highly.gwa.from).toBe(90);
    });

    it('does not reveal a late current-draft GET response after view permission is revoked', async () => {
        const currentGate = Promise.withResolvers<Response>();
        const app = mountNetworkWorkspace({
            onRequest: async (request) => request.path === '/draft/current' ? currentGate.promise : undefined,
        });
        await waitFor(() => expect(app.requests.some((request) => request.path === '/draft/current')).toBe(true));
        await app.rerender({
            program: { id: 12, name: 'Education' },
            cycle: { id: 24, name: '2026–2027' },
            permissions: { view: false, edit: false },
            urls: {
                current: '/draft/current', history: (identity: string) => `/draft/history/${identity}`,
                sources: '/education/sources',
            },
        });
        currentGate.resolve(json({
            status: 'success',
            draft: {
                draft_identity: 'draft-1',
                current_version: 1,
                revision: {
                    draft_identity: 'draft-1', revision_identity: 'revision-1', version: 1,
                    content: {
                        categories: {},
                        unreviewed_education_identities: [{
                            pathway: 'strands', source_entry_id: 11, source_entry_version: 3,
                            snapshot: { label: 'Late protected identity', acronym: null, classification: null, crosswalk: { source_namespace: 'SHS', source_key: 'private' } },
                        }],
                    },
                },
            },
        }));
        expect(await screen.findByText('You do not have permission to view this draft.')).toBeTruthy();
        expect(screen.queryByText('Late protected identity')).toBeNull();
        expect(app.fetchMock).toHaveBeenCalledTimes(1);
    });
});

describe('unreviewed education source staging and Save', () => {
    it('keeps duplicate labels distinct by pathway and commits staged selections with Save', async () => {
        const app = mountNetworkWorkspace();
        expect(await screen.findByText('Current revision:')).toBeTruthy();
        const strands = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        const courses = screen.getByRole('region', { name: 'Unreviewed previous college courses' });
        await clickEnabled(within(strands).getByRole('button', { name: 'Load active sources' }));
        await clickEnabled(within(courses).getByRole('button', { name: 'Load active sources' }));
        await within(strands).findByRole('button', { name: /Select .*SHS:computer-studies · catalog #11 · v3/ });
        await within(courses).findByRole('button', { name: /Select .*COLLEGE:computer-studies · catalog #27 · v3/ });
        await clickEnabled(within(strands).getByRole('button', { name: /Select .*SHS:computer-studies · catalog #11 · v3/ }));
        await clickEnabled(within(courses).getByRole('button', { name: /Select .*COLLEGE:computer-studies · catalog #27 · v3/ }));
        expect(app.requests.filter((request) => request.path === '/draft/save')).toHaveLength(0);
        expect(within(strands).getByText(/remain local until you save/i)).toBeTruthy();
        expect(within(courses).getByText(/remain local until you save/i)).toBeTruthy();
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '90' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Save ranges and sources' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        expect(await screen.findByText('Revision 2 is current.')).toBeTruthy();
        const save = app.requests.find((request) => request.path === '/draft/save');
        const identities = save?.body?.pending_education_identities;
        expect(identities).toEqual([
            expect.objectContaining({ pathway: 'strands', source_entry_id: 11, expected_entry_version: 3 }),
            expect.objectContaining({ pathway: 'previous_courses', source_entry_id: 27, expected_entry_version: 3 }),
        ]);
        expect(app.state.revision.content.unreviewed_education_identities).toEqual([
            expect.objectContaining({
                pathway: 'strands',
                source_entry_id: 11,
                source_entry_version: 3,
                snapshot: { label: 'Computer Studies', acronym: null, classification: null, crosswalk: { source_namespace: 'SHS', source_key: 'computer-studies' } },
            }),
            expect.objectContaining({
                pathway: 'previous_courses',
                source_entry_id: 27,
                source_entry_version: 3,
                snapshot: { label: 'Computer Studies', acronym: null, classification: null, crosswalk: { source_namespace: 'COLLEGE', source_key: 'computer-studies' } },
            }),
        ]);
        expect(within(strands).getByRole('heading', { name: 'Captured identities' })).toBeTruthy();
        expect(screen.queryByText(/Reviewed rating|reviewed score/i)).toBeNull();
    });
    it('does not let a delayed revoked scope A reconciliation hide scope B or its edits', async () => {
        const { promise: scopeARead, resolve: releaseScopeARead } = Promise.withResolvers<Response>();
        let currentReads = 0;
        const app = mountNetworkWorkspace({
            onRequest: (request) => {
                if (request.path !== '/draft/current') {
                    return Promise.resolve(undefined);
                }
                currentReads += 1;
                if (currentReads === 2) {
                    return scopeARead;
                }
                return Promise.resolve(undefined);
            },
        });

        await screen.findByText('Current revision:');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '90' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Save scope A' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        await waitFor(() => expect(currentReads).toBe(2));

        await app.rerender({
            program: { id: 2, name: 'Education B' }, cycle: { id: 24, name: '2026–2027' },
            permissions: { view: true, edit: true },
            urls: { current: '/draft/current?scope=B', history: (identity: string) => `/draft/history/${identity}`, sources: '/education/sources' },
        });
        expect(await screen.findByText('Current revision:')).toBeTruthy();
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '88' } });

        releaseScopeARead(json({ message: 'View revoked.' }, 403));
        await scopeARead;
        await tick();

        await waitFor(() => expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '88'));
        expect(screen.getByText('Current revision:')).toBeTruthy();
        expect(screen.queryByText('Access to this program and academic cycle is unavailable. Draft content is not shown.')).toBeNull();
    });

    it('hides protected content after Save access revocation is followed by a revoked reconciliation read', async () => {
        let currentReads = 0;
        const app = mountNetworkWorkspace({
            onRequest: async (request) => {
                if (request.path === '/draft/current' && ++currentReads === 3) return json({ message: 'View revoked.' }, 403);
                if (request.path === '/draft/save') return json({ message: 'Write denied.' }, 403);
                return undefined;
            },
        });
        expect(await screen.findByText('Current revision:')).toBeTruthy();
        const picker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });
        await clickEnabled(within(picker).getByRole('button', { name: 'Load active sources' }));
        await clickEnabled(await within(picker).findByRole('button', { name: /Select .*SHS:computer-studies · catalog #11 · v3/ }));
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Save staged identity' } });
        await clickEnabled(screen.getByRole('button', { name: 'Save draft' }));
        expect(await screen.findByText('Access to this program and academic cycle is unavailable. Draft content is not shown.')).toBeTruthy();
        expect(screen.queryByText('SHS:computer-studies · catalog #11 · v3')).toBeNull();
        expect(screen.queryByText('Computer Studies')).toBeNull();
        expect(app.requests.some((request) => request.path === '/draft/save')).toBe(true);
    });
});
