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

const alphaId = '11111111-1111-4111-8111-111111111111';
const betaId = '22222222-2222-4222-8222-222222222222';
const values = {
    gwa: 85,
    LOGIC: 0,
    PROFILE_VERBAL: 20,
    PROFILE_QUANT: 30,
    SPATIAL: 40,
    MEMORY: 50,
    LANGUAGE: 60,
};
const metricLabels = {
    gwa: 'GWA',
    LOGIC: 'General',
    PROFILE_VERBAL: 'Verbal',
    PROFILE_QUANT: 'Numerical',
    SPATIAL: 'Spatial',
    MEMORY: 'Perceptual',
    LANGUAGE: 'Manual',
};
const response = (body: unknown, status = 200) =>
    new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });

function workspaceProps(key: string) {
    return {
        program: {
            id: key === 'a' ? 13 : 14,
            name: `Synthetic course ${key.toUpperCase()}`,
        },
        cycle: { id: 1, name: 'Synthetic year' },
        permissions: { view: true, edit: true },
        urls: {
            current: `/${key}/current`,
            save: `/${key}/save`,
            sources: `/${key}/sources`,
            history: () => `/${key}/history`,
        },
    };
}

function mount(
    options: {
        content?: Record<string, any>;
        concurrentContent?: Record<string, any>;
        syntheticCmiEnabled?: boolean;
        educationSources?: Array<Record<string, unknown>>;
    } = {},
) {
    const revision = (
        key: string,
        version: number,
        content: Record<string, any>,
    ) => ({
        draft_identity: `draft-${key}`,
        revision_identity: `${key}-${version}`,
        version,
        content,
    });
    const state = {
        a: revision('a', 1, options.content ?? {}),
        b: revision('b', 1, {}),
    };
    const sourceChoices = {
        a: options.educationSources ?? [],
        b: [] as Array<Record<string, unknown>>,
    };
    const requests: Array<{ path: string; body: any }> = [];
    let conflictUsed = false;
    const retiredIds = new Set<string>();
    vi.stubGlobal(
        'fetch',
        vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
            const url = new URL(String(input), 'http://localhost');
            const key = url.pathname.startsWith('/b/') ? 'b' : 'a';
            const body = init?.body ? JSON.parse(String(init.body)) : null;
            requests.push({ path: url.pathname, body });
            if (url.pathname.endsWith('/current')) {
                return response({
                    status: 'success',
                    education_sources: sourceChoices[key],
                    draft: {
                        draft_identity: `draft-${key}`,
                        current_version: state[key].version,
                        revision: state[key],
                    },
                });
            }
            if (url.pathname.endsWith('/history'))
                return response({
                    status: 'success',
                    draft_identity: `draft-${key}`,
                    revisions: [state[key]],
                });
            if (url.pathname.endsWith('/save')) {
                if (options.concurrentContent && !conflictUsed) {
                    conflictUsed = true;
                    for (const id of Object.keys(
                        state[key].content.profiles ?? {},
                    )) {
                        if (
                            !Object.hasOwn(
                                options.concurrentContent.profiles ?? {},
                                id,
                            )
                        )
                            retiredIds.add(id);
                    }
                    state[key] = revision(
                        key,
                        2,
                        structuredClone(options.concurrentContent),
                    );
                    return response(
                        {
                            message: 'Newer draft',
                            conflict_code: 'draft_version_changed',
                        },
                        409,
                    );
                }
                if (
                    Object.keys(body.content.profiles ?? {}).some((id) =>
                        retiredIds.has(id),
                    )
                ) {
                    return response(
                        {
                            message: 'Profile identities cannot be resurrected',
                            conflict_code: 'retired_profile_identity',
                        },
                        409,
                    );
                }
                state[key] = revision(
                    key,
                    state[key].version + 1,
                    body.content,
                );
                return response({ status: 'success', revision: state[key] });
            }
            if (url.pathname.endsWith('/sources')) {
                const available = sourceChoices[key] ?? [];
                const search =
                    url.searchParams.get('search')?.toLowerCase() ?? '';
                const filtered = available.filter((item) =>
                    `${item.label} ${item.source_namespace} ${item.source_key}`
                        .toLowerCase()
                        .includes(search),
                );
                const after = Number(url.searchParams.get('after') ?? 0);
                const pageItems = filtered
                    .filter((item) => Number(item.id) > after)
                    .slice(0, 25);
                return response({
                    items: pageItems,
                    next_cursor:
                        filtered.length > pageItems.length
                            ? Number(pageItems.at(-1)?.id) || null
                            : null,
                    disciplines: [],
                });
            }
            throw new Error(`Unexpected request ${url.pathname}`);
        }),
    );
    return {
        ...render(SuccessorDraftWorkspace, {
            props: {
                ...workspaceProps('a'),
                syntheticCmiEnabled: options.syntheticCmiEnabled ?? false,
            },
        }),
        state,
        requests,
        sourceChoices,
    };
}

async function openProfiles() {
    await fireEvent.click(
        await screen.findByRole('button', { name: 'Profiles' }),
    );
}

async function enterValues() {
    const form = within(
        screen.getByRole('form', { name: 'Profile draft form' }),
    );
    for (const [key, label] of Object.entries(metricLabels)) {
        await fireEvent.input(form.getByLabelText(label, { exact: true }), {
            target: { value: String(values[key as keyof typeof values]) },
        });
    }
    return form;
}

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

describe('manual profiles in the course workspace', () => {
    it('retains an unfinished profile across sections and commits zero-valued inputs with one course Save', async () => {
        const app = mount();
        await openProfiles();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Add profile' }),
        );
        const form = await enterValues();
        await fireEvent.input(form.getByLabelText('Optional name'), {
            target: { value: 'Synthetic zero profile' },
        });
        await fireEvent.input(form.getByLabelText('Optional draft target'), {
            target: { value: '0' },
        });
        expect(
            screen.getByRole('button', { name: 'Save draft' }),
        ).toHaveProperty('disabled', true);
        const requestCount = app.requests.length;
        await fireEvent.click(
            screen.getByRole('button', { name: 'Weights' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Definitions' }),
        );
        await openProfiles();
        expect(app.requests).toHaveLength(requestCount);
        expect(
            within(
                screen.getByRole('form', { name: 'Profile draft form' }),
            ).getByLabelText('General'),
        ).toHaveProperty('value', '0');
        await fireEvent.click(
            screen.getByRole('button', { name: 'Apply to course draft' }),
        );
        expect(
            app.requests.filter((request) => request.path.endsWith('/save')),
        ).toHaveLength(0);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 2 is current.');
        const [profileId] = Object.keys(app.state.a.content.profiles);
        expect(profileId).toMatch(
            /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/,
        );
        expect(app.state.a.content.profiles[profileId!]).toEqual({
            name: 'Synthetic zero profile',
            values,
            target_y: 0,
        });
        expect(
            app.requests.filter((request) => request.path.endsWith('/save')),
        ).toHaveLength(1);
    });

    it('keeps unrelated remote profiles and fields during explicit local conflict recovery', async () => {
        const alpha = { name: 'Alpha', values: { ...values }, target_y: 0.25 };
        const beta = {
            name: 'Remote beta',
            values: { ...values, gwa: 90 },
            target_y: 0.75,
        };
        const app = mount({
            content: { profiles: { [alphaId]: alpha } },
            concurrentContent: {
                profiles: {
                    [alphaId]: {
                        ...alpha,
                        name: 'Remote alpha',
                        values: { ...values, gwa: 88 },
                    },
                    [betaId]: beta,
                },
            },
        });
        await openProfiles();
        await fireEvent.click(
            screen.getByRole('button', {
                name: new RegExp(`^(Open profile|Select) Alpha.*${alphaId}`),
            }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Edit profile' }),
        );
        await fireEvent.input(
            within(
                screen.getByRole('form', { name: 'Profile draft form' }),
            ).getByLabelText('Optional draft target'),
            { target: { value: '0.4' } },
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Apply to course draft' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByRole('heading', {
            name: 'Review current server revision 2',
        });
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Keep my local edits against version 2',
            }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 3 is current.');
        expect(app.state.a.content.profiles[alphaId]).toEqual({
            name: 'Remote alpha',
            values: { ...values, gwa: 88 },
            target_y: 0.4,
        });
        expect(app.state.a.content.profiles[betaId]).toEqual(beta);
    });

    it.each([false, true])(
        'requires explicit discard of a retired profile while retaining other edits, generated=%s',
        async (generated) => {
            const generation = {
                generator_identity: 'synthetic-quarter-v1',
                candidate_id: 'a'.repeat(64),
                source_revision_identity: 'original-source',
                source_content_sha256: 'b'.repeat(64),
                pattern: Object.fromEntries(
                    Object.keys(values).map((key) => [key, 'good']),
                ),
                anchor: 'midpoint',
                education_scenario: {
                    kind: 'unknown',
                    pathway: 'unknown',
                    category: null,
                },
                original_name: 'Alpha',
                original_values: values,
                proposed_y: null,
                issues: ['unknown_education'],
            };
            const alpha = {
                name: 'Alpha',
                values: { ...values },
                target_y: 0.25,
                ...(generated ? { generation } : {}),
            };
            const beta = {
                name: 'Remote beta',
                values: { ...values, gwa: 90 },
                target_y: null,
            };
            const marker = generated
                ? { synthetic_generation: 'synthetic-quarter-v1' }
                : {};
            const app = mount({
                content: { ...marker, profiles: { [alphaId]: alpha } },
                concurrentContent: { ...marker, profiles: { [betaId]: beta } },
            });
            await openProfiles();
            await fireEvent.click(
                screen.getByRole('button', { name: /Open profile Alpha/ }),
            );
            await fireEvent.click(
                screen.getByRole('button', { name: 'Edit profile' }),
            );
            await fireEvent.input(
                within(
                    screen.getByRole('form', { name: 'Profile draft form' }),
                ).getByLabelText('Optional draft target'),
                { target: { value: '0.4' } },
            );
            await fireEvent.click(
                screen.getByRole('button', { name: 'Apply to course draft' }),
            );
            await fireEvent.click(
                screen.getByRole('button', { name: 'Weights' }),
            );
            await fireEvent.input(
                screen.getByRole('spinbutton', { name: 'GWA' }),
                { target: { value: '0.25' } },
            );
            await fireEvent.click(
                screen.getByRole('button', { name: 'Profiles' }),
            );
            await fireEvent.click(
                screen.getByRole('button', { name: 'Save draft' }),
            );
            await screen.findByRole('heading', {
                name: 'Review current server revision 2',
            });
            expect(screen.getByText('Draft target: 0.4')).toBeTruthy();
            expect(
                screen.getByRole('button', { name: /Open profile Alpha/ }),
            ).toBeTruthy();
            expect(app.state.a.content.profiles[alphaId]).toBeUndefined();
            await fireEvent.click(
                screen.getByRole('button', {
                    name: 'Keep other edits; discard changes to removed profiles',
                }),
            );
            expect(
                screen.queryByRole('button', { name: /Open profile Alpha/ }),
            ).toBeNull();
            await fireEvent.click(
                screen.getByRole('button', { name: 'Save draft' }),
            );
            await screen.findByText('Revision 3 is current.');
            expect(app.state.a.content.profiles).toEqual({ [betaId]: beta });
            expect(app.state.a.content.weights.gwa).toBe(0.25);
            expect(
                app.requests
                    .filter((request) => request.path === '/a/save')
                    .at(-1)?.body.content.profiles,
            ).not.toHaveProperty(alphaId);
        },
    );

    it('preserves a collaborator addition when an empty persisted profile map is encoded as an array', async () => {
        const beta = {
            name: 'Remote beta',
            values: { ...values },
            target_y: null,
        };
        const app = mount({
            content: { profiles: [] },
            concurrentContent: { profiles: { [betaId]: beta } },
        });
        await openProfiles();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Add profile' }),
        );
        const form = await enterValues();
        await fireEvent.input(form.getByLabelText('Optional name'), {
            target: { value: 'Local alpha' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Apply to course draft' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByRole('heading', {
            name: 'Review current server revision 2',
        });
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Keep my local edits against version 2',
            }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 3 is current.');
        expect(app.state.a.content.profiles[betaId]).toEqual(beta);
        expect(Object.values(app.state.a.content.profiles)).toContainEqual({
            name: 'Local alpha',
            values,
        });
    });

    it('restores an unfinished profile only to its own scope', async () => {
        const app = mount();
        await openProfiles();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Add profile' }),
        );
        await fireEvent.input(screen.getByLabelText('Optional name'), {
            target: { value: 'Only course A' },
        });
        await fireEvent.input(
            within(
                screen.getByRole('form', { name: 'Profile draft form' }),
            ).getByLabelText('GWA'),
            { target: { value: '42' } },
        );
        await app.rerender(workspaceProps('b'));
        await openProfiles();
        expect(
            screen.queryByRole('form', { name: 'Profile draft form' }),
        ).toBeNull();
        expect(screen.queryByDisplayValue('Only course A')).toBeNull();
        await app.rerender(workspaceProps('a'));
        const restored = within(
            await screen.findByRole('form', { name: 'Profile draft form' }),
        );
        expect(restored.getByLabelText('Optional name')).toHaveProperty(
            'value',
            'Only course A',
        );
        expect(restored.getByLabelText('GWA')).toHaveProperty('value', '42');
        expect(
            screen.getByRole('button', { name: 'Save draft' }),
        ).toHaveProperty('disabled', true);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Discard local edits' }),
        );
        expect(
            screen.queryByRole('form', { name: 'Profile draft form' }),
        ).toBeNull();
        expect(
            app.requests.filter((request) => request.path.endsWith('/save')),
        ).toHaveLength(0);
    });
});

it.each(['transferee', 'als'])(
    'keeps local education selections atomic when the remote pathway becomes %s',
    async (pathway) => {
        const alpha = { name: 'Alpha', values, target_y: 0.25 };
        const beta = { name: 'Remote beta', values, target_y: 0.75 };
        const baseContext = {
            definition: 'synthetic-cmi-onehot-v1',
            profiles: { [alphaId]: { pathway: 'new', category: 'good' } },
        };
        const app = mount({
            syntheticCmiEnabled: true,
            content: {
                profiles: { [alphaId]: alpha },
                synthetic_context: baseContext,
            },
            concurrentContent: {
                profiles: { [alphaId]: alpha, [betaId]: beta },
                synthetic_context: {
                    ...baseContext,
                    profiles: {
                        [alphaId]: {
                            pathway,
                            category: pathway === 'als' ? null : 'good',
                        },
                        [betaId]: { pathway: 'transferee', category: 'less' },
                    },
                },
            },
        });
        await openProfiles();
        await fireEvent.click(
            screen.getByRole('button', { name: /Open profile Alpha/ }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Edit profile' }),
        );
        await fireEvent.change(
            screen.getByLabelText('Fictional education alignment'),
            { target: { value: 'highly' } },
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Apply to course draft' }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByRole('heading', {
            name: 'Review current server revision 2',
        });
        await fireEvent.click(
            screen.getByRole('button', {
                name: 'Keep my local edits against version 2',
            }),
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Save draft' }),
        );
        await screen.findByText('Revision 3 is current.');
        expect(app.state.a.content.synthetic_context.profiles[alphaId]).toEqual(
            { pathway: 'new', category: 'highly' },
        );
        expect(app.state.a.content.synthetic_context.profiles[betaId]).toEqual({
            pathway: 'transferee',
            category: 'less',
        });
    },
);

it('refreshes education choices during scope review and clears removed-row notes without losing unrelated edits', async () => {
    const original = {
        id: 301,
        version: 1,
        pathway: 'new',
        source_namespace: 'synthetic',
        source_key: 'original',
        label: 'Synthetic original strand',
        classification: 'strand',
        active: true,
    };
    const pending = {
        ...original,
        id: 302,
        source_key: 'pending',
        label: 'Synthetic pending choice',
    };
    const newlyAvailable = {
        ...original,
        id: 303,
        version: 2,
        source_key: 'fresh',
        label: 'Synthetic newly available choice',
    };
    const content = {
        draft_proposal: { status: 'unreviewed' },
        categories: { highly: { gwa: { from: 85, to: 100 } } },
        weights: { gwa: 1 },
        education_relationship_proposals: [
            {
                pathway: 'new',
                source_namespace: 'synthetic',
                source_key: 'original',
                category: 'good',
                status: 'unreviewed',
                rationale:
                    'Fictional software fixture, not an academic rating.',
                sources: [],
                assumptions: ['Synthetic fixture only.'],
            },
        ],
    };
    const app = mount({ content, educationSources: [original, pending] });
    await fireEvent.click(
        await screen.findByRole('tab', { name: 'GWA' }),
    );
    await fireEvent.input(
        within(
            screen.getByRole('region', { name: 'Current draft ranges' }),
        ).getByLabelText('GWA From'),
        { target: { value: '86' } },
    );
    await fireEvent.click(
        screen.getByRole('tab', { name: 'Education fit' }),
    );
    await fireEvent.click(
        await screen.findByRole('button', { name: 'Notes & sources' }),
    );
    await fireEvent.input(
        screen.getByRole('textbox', { name: 'Staff rationale' }),
        { target: { value: '' } },
    );
    await fireEvent.click(
        screen.getByRole('button', { name: 'Add to Unknown' }),
    );
    await fireEvent.input(screen.getByLabelText('Search existing references'), {
        target: { value: 'Synthetic pending' },
    });
    await screen.findByRole('checkbox', { name: 'Synthetic pending choice' });
    await fireEvent.click(
        screen.getByRole('checkbox', { name: 'Synthetic pending choice' }),
    );
    await fireEvent.input(screen.getByLabelText(/Note for selected choices/), {
        target: { value: 'Retain this fictional pending batch note.' },
    });

    await app.rerender(workspaceProps('b'));
    await screen.findByText(
        'Synthetic course B · Synthetic year. Changes remain an unpublished draft.',
    );
    app.state.a = {
        ...app.state.a,
        version: 2,
        revision_identity: 'a-2',
        content: { ...content, education_relationship_proposals: [] },
    };
    app.sourceChoices.a = [newlyAvailable];
    await app.rerender(workspaceProps('a'));
    await fireEvent.click(
        await screen.findByRole('button', { name: 'Review current server revision' }),
    );
    await screen.findByRole('heading', {
        name: 'Review current server revision 2',
    });
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Keep my local edits against version 2',
        }),
    );
    expect(screen.getByLabelText('Search existing references')).toHaveProperty(
        'value',
        'Synthetic pending',
    );
    expect(screen.getByLabelText(/Note for selected choices/)).toHaveProperty(
        'value',
        'Retain this fictional pending batch note.',
    );
    expect(
        screen.queryByRole('textbox', { name: 'Staff rationale' }),
    ).toBeNull();
    await fireEvent.input(screen.getByLabelText('Search existing references'), {
        target: { value: 'Synthetic newly' },
    });
    expect(
        await screen.findByRole('checkbox', {
            name: 'Synthetic newly available choice',
        }),
    ).toBeTruthy();
    await fireEvent.click(
        screen.getByRole('button', { name: 'Cancel pending changes' }),
    );
    await waitFor(() =>
        expect(
            screen.getByRole('button', { name: 'Save draft' }),
        ).toHaveProperty('disabled', false),
    );
    await fireEvent.click(
        screen.getByRole('button', { name: 'Save draft' }),
    );
    await screen.findByText('Revision 3 is current.');
    expect(app.state.a.content.education_relationship_proposals).toEqual([]);
    expect(app.state.a.content.categories.highly.gwa.from).toBe(86);
});
