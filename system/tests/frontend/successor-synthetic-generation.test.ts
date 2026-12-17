// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import SuccessorDraftWorkspace from '../../resources/js/Components/admission-support/SuccessorDraftWorkspace.svelte';

const metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
const digest = 'a'.repeat(64);
const settings = { pathway: 'unknown', include_synthetic_education: false, mixed_patterns: [] };
const categories = Object.fromEntries(['not', 'less', 'good', 'highly'].map((category, i) => [category, Object.fromEntries(metrics.map((metric) => [metric, { from: i * 10, to: (i + 1) * 10 }]))]));
const weights = Object.fromEntries([...metrics, 'education_fit'].map((key) => [key, 0.125]));
const manualId = '123e4567-e89b-42d3-a456-426614174000';
const manual = { name: 'Hand entered', values: Object.fromEntries(metrics.map((key) => [key, 77])), target_y: null };
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
afterEach(() => { cleanup(); vi.unstubAllGlobals(); });

function harness(profiles: Record<string, unknown> | [] | null = { [manualId]: manual }) {
    const revisions: Array<Record<string, any>> = [];
    const requests: Array<{ method: string; path: string; body: any }> = [];
    const repeatedBodies: any[] = [];
    const receipts = new Map<string, { body: any; response: any }>();
    let denied = false, uncertain = false;
    const revision = (version: number, content: any) => ({ draft_identity: 'draft-a', revision_identity: `revision-${version}`, version, actor_id: 7, content: structuredClone(content), reason: 'Fictional fixture' });
    const candidates = Array.from({ length: 12 }, (_, index) => {
        const category = ['not', 'less', 'good', 'highly'][Math.floor(index / 3)];
        const anchor = ['lower', 'midpoint', 'upper'][index % 3];
        const value = [0, 5, 10, 10, 15, 20, 20, 25, 30, 30, 35, 40][index];
        const id = String(index + 1).padStart(64, '0');
        const values = Object.fromEntries(metrics.map((metric) => [metric, value]));
        const pattern = Object.fromEntries(metrics.map((metric) => [metric, category]));
        const generation = { generator_identity: 'synthetic-quarter-v1', candidate_id: id, source_revision_identity: 'revision-2', source_content_sha256: digest, pattern, anchor, education_scenario: { kind: 'unknown', pathway: 'unknown', category: null }, original_name: `Toy ${category} ${anchor}`, original_values: values, proposed_y: null, issues: [] };
        return { candidate_id: id, name: generation.original_name, values, target_y: null, can_add: true, generation };
    });
    const props = { program: { id: 12, name: 'Fictional program' }, cycle: { id: 24, name: 'Fictional cycle' }, permissions: { view: true, edit: true }, urls: { current: '/draft/current', start: '/draft/start', save: '/draft/save', history: () => '/draft/history/a', generationPreview: '/draft/generation-preview' } };
    const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const url = new URL(String(input), 'http://localhost'), method = init?.method ?? 'GET';
        const body = init?.body ? JSON.parse(String(init.body)) : null;
        requests.push({ method, path: url.pathname, body });
        if (url.pathname === '/other/current') return json({ status: 'success', draft: null });
        if (url.pathname.endsWith('/current')) {
            const latest = revisions.at(-1);
            return json({ status: 'success', draft: latest ? { draft_identity: latest.draft_identity, current_version: latest.version, revision: latest } : null });
        }
        if (url.pathname.endsWith('/start')) {
            const initial = revision(2, { categories, weights, ...(profiles === null ? {} : { profiles }) });
            initial.revision_identity = 'revision-2'; revisions.push(initial); return json({ status: 'success', revision: initial });
        }
        if (url.pathname.endsWith('/history/a') || url.pathname.endsWith('/history/b')) return json({ status: 'success', draft_identity: revisions.at(-1)?.draft_identity ?? 'draft-b', revisions: [...revisions] });
        if (url.pathname.endsWith('/generation-preview')) {
            if (denied) { denied = false; return json({ message: 'Forbidden' }, 403); }
            return json({ status: 'success', generator_identity: 'synthetic-quarter-v1', source: { draft_identity: 'draft-a', revision_identity: 'revision-2', version: 2, content_sha256: digest }, settings: structuredClone(body.settings), candidate_count: 12, candidates });
        }
        if (url.pathname.endsWith('/save')) {
            const prior = receipts.get(body.idempotency_key);
            if (prior) { repeatedBodies.push(structuredClone(body)); return json(prior.response); }
            const saved = revision(revisions.at(-1)!.version + 1, body.content); revisions.push(saved);
            const response = { status: 'success', revision: saved }; receipts.set(body.idempotency_key, { body: structuredClone(body), response });
            if (uncertain) { uncertain = false; return json({ message: 'Unavailable' }, 503); }
            return json(response);
        }
        throw new Error(`Unexpected request ${method} ${url.pathname}`);
    });
    vi.stubGlobal('fetch', fetchMock);
    const view = render(SuccessorDraftWorkspace, { props });
    return { view, props, revisions, requests, repeatedBodies, candidates, deny: () => { denied = true; }, uncertain: () => { uncertain = true; } };
}
async function start() {
    await screen.findByText('No successor draft exists for this program and academic cycle.');
    await fireEvent.input(screen.getByLabelText(/Reason for starting the draft/), { target: { value: 'Synthetic fixture' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Start draft' }));
    await screen.findByRole('button', { name: 'Definitions' });
    await fireEvent.click(screen.getByRole('button', { name: 'Profiles' }));
    await screen.findByRole('button', { name: 'Generate demo profiles' });
}
async function preview() {
    await fireEvent.click(screen.getByRole('button', { name: 'Generate demo profiles' }));
    await fireEvent.click(screen.getByRole('button', { name: 'Preview demo profiles' }));
    await screen.findByRole('list', { name: 'Preview candidates' });
}

describe('successor synthetic generation workspace', () => {
    it('previews without Save, stages UUID profiles, preserves manual/custom data and saves matching immutable provenance', async () => {
        const h = harness(); await start(); await preview();
        expect(h.requests.filter((r) => r.path.endsWith('/save'))).toHaveLength(0);
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Select Toy not lower' }));
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Select Toy not midpoint' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Add selected to draft (2)' }));
        expect(h.revisions.at(-1)!.content.profiles).toEqual({ [manualId]: manual });
        const selected = h.candidates.slice(0, 2);
        await fireEvent.click(screen.getByRole('button', { name: new RegExp(`^Open profile ${selected[0].name} \\(`) }));
        await fireEvent.click(screen.getByRole('button', { name: 'Edit profile' }));
        await fireEvent.input(screen.getByLabelText('Optional name'), { target: { value: 'Toy customized' } });
        await fireEvent.input(screen.getByLabelText('Optional draft target'), { target: { value: '0' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Apply to course draft' }));
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Persist fictional proposals' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Save draft' })); await screen.findByText('Revision 3 is current.');
        const body = h.requests.find((r) => r.path.endsWith('/save'))!.body;
        const ids = Object.keys(body.content.profiles).filter((id) => id !== manualId);
        expect(ids).toHaveLength(2);
        expect(body.content.synthetic_generation).toBe('synthetic-quarter-v1');
        expect(body.content.profiles[manualId]).toEqual(manual);
        expect(body.content.profiles[ids[0]]).toMatchObject({ name: 'Toy customized', target_y: 0, generation: selected[0].generation });
        expect(body.pending_profile_generations).toEqual([{ source_revision_identity: 'revision-2', settings, selections: Object.fromEntries(ids.map((id, i) => [id, selected[i].candidate_id])) }]);
    });
    it('retries committed unknown Save exactly after section switches without duplicating profiles', async () => {
        const h = harness(); await start(); await preview();
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Select Toy not lower' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Add selected to draft (1)' }));
        h.uncertain(); await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        expect(await screen.findByText(/outcome is uncertain/i)).toBeTruthy();
        const original = h.requests.filter((r) => r.path.endsWith('/save')).at(-1)!.body;
        await fireEvent.click(screen.getByRole('button', { name: 'Weights' })); await fireEvent.click(screen.getByRole('button', { name: 'Profiles' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Retry same request' })); await screen.findByText('Revision 3 is current.');
        expect(h.repeatedBodies).toEqual([original]);
        expect(Object.keys(h.revisions.at(-1)!.content.profiles)).toHaveLength(2);
    });
    it('hides protected staged content after preview denial and reloads the staged batch', async () => {
        const h = harness(); await start(); await preview();
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Select Toy not lower' })); await fireEvent.click(screen.getByRole('button', { name: 'Add selected to draft (1)' }));
        h.deny(); await fireEvent.click(screen.getByRole('button', { name: 'Generate demo profiles' })); await fireEvent.click(screen.getByRole('button', { name: 'Preview demo profiles' }));
        expect(await screen.findByText('Access to this course is unavailable. Preview content is hidden.')).toBeTruthy();
        expect(screen.queryByText('Hand entered')).toBeNull();
        await fireEvent.click(screen.getByRole('button', { name: 'Check access and reload draft' }));
        expect(await screen.findByText('Hand entered')).toBeTruthy(); expect(screen.getByText('Toy not lower')).toBeTruthy();
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Save recovered batch' } }); await fireEvent.click(screen.getByRole('button', { name: 'Save draft' }));
        await screen.findByText('Revision 3 is current.');
        expect(h.requests.filter((r) => r.path.endsWith('/save')).at(-1)!.body.pending_profile_generations).toHaveLength(1);
    });
    it.each<[null | []]>([[null], [[]]])('removes all staged generated profiles back to the saved empty representation %j', async (empty) => {
        const h = harness(empty); await start(); await preview();
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Select Toy not lower' })); await fireEvent.click(screen.getByRole('button', { name: 'Add selected to draft (1)' }));
        const name = h.candidates[0].name; await fireEvent.click(screen.getByRole('button', { name: `Remove ${name}` })); await fireEvent.click(screen.getByRole('button', { name: 'Confirm remove' }));
        await waitFor(() => expect(screen.getByRole('button', { name: 'Save draft' })).toHaveProperty('disabled', true));
        expect(h.requests.filter((r) => r.path.endsWith('/save'))).toHaveLength(0);
        await fireEvent.click(screen.getByRole('button', { name: 'Weights' })); await fireEvent.input(screen.getByRole('spinbutton', { name: 'GWA' }), { target: { value: '0.25' } });
        await fireEvent.input(screen.getByLabelText(/Save reason/), { target: { value: 'Ordinary edit' } }); await fireEvent.click(screen.getByRole('button', { name: 'Save draft' })); await screen.findByText('Revision 3 is current.');
        const body = h.requests.filter((r) => r.path.endsWith('/save')).at(-1)!.body;
        if (empty === null) expect(body.content).not.toHaveProperty('profiles');
        else expect(body.content.profiles).toEqual([]);
        expect(body.content).not.toHaveProperty('synthetic_generation'); expect(body.pending_profile_generations).toEqual([]);
    });
    it('refreshes saved source after a genuine scope roundtrip while retaining pristine settings without conflict review', async () => {
        const h = harness(); await start(); await preview();
        await fireEvent.change(screen.getByLabelText('Fictional education pathway'), { target: { value: 'transferee' } });
        const newer = { ...structuredClone(h.revisions.at(-1)!), version: 3, revision_identity: 'revision-3', content: { ...h.revisions.at(-1)!.content, remote_note: 'Synthetic remote change' } };
        h.revisions.push(newer);
        const propsB = { ...h.props, program: { id: 99, name: 'Other fiction' }, cycle: { id: 25, name: 'Other cycle' }, urls: { ...h.props.urls, current: '/other/current', start: '/other/start', save: '/other/save', generationPreview: '/other/generation-preview', history: () => '/other/history/b' } };
        await h.view.rerender(propsB);
        await screen.findByText('No successor draft exists for this program and academic cycle.');
        expect(screen.queryByText('Hand entered')).toBeNull();
        await h.view.rerender(h.props);
        await waitFor(() => expect(screen.getByText('Current revision:').nextElementSibling?.textContent).toBe('3'));
        expect(screen.getByLabelText('Fictional education pathway')).toHaveProperty('value', 'transferee');
        expect(screen.queryByText(/Review current server revision/)).toBeNull();
        expect(screen.getAllByRole('status').some((node) => /stale|fresh preview/i.test(node.textContent))).toBe(true);
    });
});
