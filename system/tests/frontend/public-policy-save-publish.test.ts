// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
    submissions: [] as { method: string; url: string; data: Record<string, unknown> }[],
    outcomes: [] as ('success' | 'network' | 'forbidden')[],
}));

type MockVisitOptions = {
    onSuccess?: () => void;
    onNetworkError?: (error: Error) => boolean | void;
    onHttpException?: (response: { status: number }) => boolean | void;
};

type MockForm = Record<string, unknown> & {
    transform: (callback: (data: Record<string, unknown>) => Record<string, unknown>) => MockForm;
    post: (url: string, options?: MockVisitOptions) => void;
    put: (url: string, options?: MockVisitOptions) => void;
};

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();

    return {
        ...actual,
        Link: () => null,
        useForm(initial: Record<string, unknown>) {
            let transform = (data: Record<string, unknown>) => data;
            const form: MockForm = {
                ...initial,
                errors: {},
                processing: false,
                transform(callback: (data: Record<string, unknown>) => Record<string, unknown>) {
                    transform = callback;
                    return form;
                },
                post(url: string, options?: MockVisitOptions) {
                    mocks.submissions.push({ method: 'post', url, data: transform(form) });
                    const outcome = mocks.outcomes.shift() ?? 'success';
                    if (outcome === 'network') options?.onNetworkError?.(new TypeError('Publication response lost'));
                    else if (outcome === 'forbidden') options?.onHttpException?.({ status: 403 });
                    else options?.onSuccess?.();
                },
                put(url: string, options?: MockVisitOptions) {
                    mocks.submissions.push({ method: 'put', url, data: transform(form) });
                    options?.onSuccess?.();
                },
            };

            return form;
        },
    };
});

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (_anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(_anchor),
}));
vi.mock('@/Components/kit/PageHeaderBar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/InfoPopover.svelte', () => ({ default: () => null }));

import PolicyForm from '../../resources/js/Pages/Communications/Policies/PolicyForm.svelte';

afterEach(() => {
    cleanup();
    mocks.submissions.length = 0;
    mocks.outcomes.length = 0;
    vi.restoreAllMocks();
});

function renderCreate(canPublish = true) {
    return render(PolicyForm, {
        props: {
            policy: null,
            publishers: [{ key: 'office:guidance', label: 'Guidance Office', requires_program: false, can_publish: canPublish }],
            programs: [],
            policy_tabs: { active: 'public' },
        },
    });
}

it('defaults to draft, shows immediate publication only with fresh source permission, and keeps a draft recovery action', async () => {
    const view = renderCreate();
    const toggle = screen.getByRole('checkbox', { name: /publish after saving/i }) as HTMLInputElement;
    await fireEvent.input(screen.getByLabelText('Title'), { target: { value: 'Synthetic draft policy' } });
    await fireEvent.input(screen.getByLabelText('Policy text'), { target: { value: 'Synthetic draft-only policy content.' } });

    expect(toggle.checked).toBe(false);
    expect(screen.getByRole('button', { name: 'Save draft' })).toBeTruthy();
    await fireEvent.submit(view.container.querySelector('form')!);
    expect(mocks.submissions[0]).toMatchObject({ method: 'post', url: '/communications/policies/public' });
    expect(mocks.submissions[0].data).not.toHaveProperty('publish_after_save');

    cleanup();
    mocks.submissions.length = 0;
    const enabled = renderCreate();
    await fireEvent.input(screen.getByLabelText('Title'), { target: { value: 'Synthetic publication requiring authority' } });
    await fireEvent.input(screen.getByLabelText('Policy text'), { target: { value: 'Keep this policy text after a definitive publication denial.' } });
    await fireEvent.click(screen.getByRole('checkbox', { name: /publish after saving/i }));
    expect(screen.getByRole('button', { name: 'Save and publish' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Save draft only' })).toBeTruthy();
    mocks.outcomes.push('forbidden');
    await fireEvent.submit(enabled.container.querySelector('form')!);
    expect(mocks.submissions[0]).toMatchObject({
        method: 'post',
        url: '/communications/policies/public/save-and-publish',
    });
    expect(mocks.submissions[0].data.publish_after_save).toBe(true);
    expect((screen.getByLabelText('Policy text') as HTMLTextAreaElement).value).toBe('Keep this policy text after a definitive publication denial.');

    await fireEvent.click(screen.getByRole('button', { name: 'Save draft only' }));
    expect(mocks.submissions[1]).toMatchObject({ method: 'post', url: '/communications/policies/public' });
    expect(mocks.submissions[1].data).not.toHaveProperty('publish_after_save');
    expect(mocks.submissions[1].data.request_id).not.toBe(mocks.submissions[0].data.request_id);

    cleanup();
    renderCreate(false);
    expect(screen.queryByRole('checkbox', { name: /publish after saving/i })).toBeNull();
});

it('uses the update composite route and exact current revision for an authorized existing policy', async () => {
    const view = render(PolicyForm, {
        props: {
            policy: {
                id: 27,
                publisher_key: 'office:guidance',
                publisher_label: 'Guidance Office',
                program_id: null,
                kind: 'policy',
                title: 'Existing policy',
                content: 'Current text.',
                revision: 4,
                published_revision: 3,
                status: 'published',
                can_manage: true,
                can_publish: true,
            },
            revisions: [],
            publishers: [],
            programs: [],
            policy_tabs: { active: 'public' },
        },
    });

    await fireEvent.click(screen.getByRole('checkbox', { name: /publish after saving/i }));
    await fireEvent.submit(view.container.querySelector('form')!);

    expect(mocks.submissions[0]).toMatchObject({
        method: 'post',
        url: '/communications/policies/public/27/save-and-publish',
    });
    expect(mocks.submissions[0].data).toMatchObject({ publish_after_save: true, expected_revision: 4 });
});

it('locks an uncertain publication and retries its exact command even after a later permission denial', async () => {
    const view = renderCreate();
    await fireEvent.input(screen.getByLabelText('Title'), { target: { value: 'Uncertain synthetic publication' } });
    await fireEvent.input(screen.getByLabelText('Policy text'), { target: { value: 'The exact policy text submitted before the response was lost.' } });
    await fireEvent.click(screen.getByRole('checkbox', { name: /publish after saving/i }));
    mocks.outcomes.push('network', 'forbidden', 'success');
    await fireEvent.submit(view.container.querySelector('form')!);
    expect(screen.getByRole('alert').textContent).toContain('publication response was lost');
    expect((screen.getByLabelText('Title') as HTMLInputElement).readOnly).toBe(true);
    expect((screen.getByLabelText('Policy text') as HTMLTextAreaElement).readOnly).toBe(true);
    expect((screen.getByRole('checkbox', { name: /publish after saving/i }) as HTMLInputElement).disabled).toBe(true);
    expect((screen.getByRole('button', { name: 'Save draft only' }) as HTMLButtonElement).disabled).toBe(true);
    await fireEvent.click(screen.getByRole('button', { name: 'Retry save and publish' }));
    expect((screen.getByLabelText('Policy text') as HTMLTextAreaElement).readOnly).toBe(true);
    expect((screen.getByRole('button', { name: 'Save draft only' }) as HTMLButtonElement).disabled).toBe(true);
    await fireEvent.click(screen.getByRole('button', { name: 'Retry save and publish' }));
    expect(mocks.submissions[1].data).toEqual(mocks.submissions[0].data);
    expect(mocks.submissions[2].data).toEqual(mocks.submissions[0].data);
    expect((screen.getByLabelText('Policy text') as HTMLTextAreaElement).readOnly).toBe(false);
});

it('keeps the original editing fence when a same-policy refresh arrives over an unsaved draft', async () => {
    const policy = {
        id: 27, publisher_key: 'office:guidance', publisher_label: 'Guidance Office',
        program_id: null, kind: 'policy', title: 'Opened policy', content: 'Opened revision text.',
        revision: 4, published_revision: 3, status: 'published', can_manage: true, can_publish: true,
    };
    const view = render(PolicyForm, { props: { policy, publishers: [], programs: [], revisions: [] } });
    await fireEvent.input(screen.getByLabelText('Policy text'), { target: { value: 'Unsaved edits authored against revision four.' } });
    await view.rerender({ policy: { ...policy, revision: 5, content: 'Another editor saved revision five.' }, publishers: [], programs: [], revisions: [] });
    await fireEvent.click(screen.getByRole('checkbox', { name: /publish after saving/i }));
    await fireEvent.submit(view.container.querySelector('form')!);
    expect(mocks.submissions[0].data.expected_revision).toBe(4);
    expect(mocks.submissions[0].data.content).toBe('Unsaved edits authored against revision four.');
});
