// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import { router } from '@inertiajs/svelte';

vi.mock('@/Layouts/HomeLayout.svelte', () => ({
    default: (
        anchor: Record<string, unknown>,
        { children }: { children?: (anchor: Record<string, unknown>) => unknown },
    ) => children?.(anchor),
}));
vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/PhilippineAddressSelector.svelte', () => ({
    default: () => null,
}));

import Apply from '../../resources/js/Pages/Admission/Apply.svelte';

const requirement = {
    requirement_id: 22,
    expected_policy_revision: 7,
    label: 'Synthetic document',
    can_upload: true,
    upload_url: '/apply/documents/stage',
};

function pageProps() {
    return {
        page_state: 'ready',
        institution: { id: 1, name: 'Synthetic Institute' },
        cycle: { id: 3, name: 'Synthetic cycle' },
        window: { id: 8, name: 'Synthetic window' },
        programs: [{ code: 'BSIT', name: 'Information Technology' }],
        intake_suggestions: { schools: [], shs: [], programs: [] },
        privacy_policy: {
            id: 1,
            revision_id: 2,
            revision_number: 2,
            digest: 'synthetic-policy-digest',
            content: 'Synthetic policy for optional document handling.',
        },
        document_uploads_enabled: true,
    };
}
function requireElement<T extends Element>(element: T | null): T {
    if (element === null) {
        throw new Error('Expected test element was not rendered.');
    }

    return element;
}

afterEach(() => {
    cleanup();
    window.sessionStorage.clear();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

it('retains the selected opaque attachment when validation returns equivalent cycle and window props', async () => {
    window.sessionStorage.clear();
    vi.stubGlobal(
        'fetch',
        vi.fn(async (url) =>
            Response.json(
                String(url).endsWith('/requirements')
                    ? { items: [requirement] }
                    : {
                          draft_id: '11111111-1111-4111-8111-111111111111',
                          app_operation_id:
                              '22222222-2222-4222-8222-222222222222',
                      },
            ),
        ),
    );
    class UploadResponse {
        upload: {
            onprogress: ((event: ProgressEvent<EventTarget>) => void) | null;
        } = { onprogress: null };
        status = 200;
        responseText = JSON.stringify({
            handle: 'opaque-ready-attachment',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'available',
        });
        withCredentials = false;
        onload: ((event: ProgressEvent<EventTarget>) => void) | null = null;
        onerror: ((event: ProgressEvent<EventTarget>) => void) | null = null;

        open(_method: string, _url: string): void {}
        setRequestHeader(_name: string, _value: string): void {}

        send(): void {
            queueMicrotask(() => this.onload?.(new ProgressEvent('load')));
        }
    }
    vi.stubGlobal('XMLHttpRequest', UploadResponse);
    const submitted: Array<Record<string, unknown>> = [];
    vi.spyOn(router, 'post').mockImplementation((_url, data, options) => {
        submitted.push(JSON.parse(JSON.stringify(data)));
        options?.onError?.({ last_school_enrolled: 'A school is required.' });
    });
    const view = render(Apply, { props: pageProps() });
    await fireEvent.input(screen.getByLabelText(/First name/), {
        target: { value: 'Synthetic' },
    });
    await fireEvent.input(screen.getByLabelText(/Last name/), {
        target: { value: 'Applicant' },
    });
    await fireEvent.input(screen.getByLabelText(/Email/), {
        target: { value: 'synthetic@example.test' },
    });
    await fireEvent.input(screen.getByLabelText(/Birthdate/), {
        target: { value: '01-01-2001' },
    });
    await fireEvent.change(screen.getByLabelText(/Sex/), {
        target: { value: 'female' },
    });
    await fireEvent.change(screen.getByLabelText(/First preference/), {
        target: { value: 'BSIT' },
    });
    for (const field of [
        'indigenous_peoples_status',
        'pwd_status',
        'solo_parent_status',
        'four_ps_status',
    ]) {
        await fireEvent.change(
            requireElement(
                view.container.querySelector(`select[name="${field}"]`),
            ),
            {
                target: { value: 'no' },
            },
        );
    }
    expect(screen.getAllByRole('checkbox')).toHaveLength(1);
    await fireEvent.click(screen.getByRole('checkbox', { name: /I certify/ }));
    await screen.findByLabelText('Choose optional file for Synthetic document');
    await fireEvent.change(
        screen.getByLabelText('Choose optional file for Synthetic document'),
        {
            target: {
                files: [
                    new File(['synthetic'], 'synthetic.pdf', {
                        type: 'application/pdf',
                    }),
                ],
            },
        },
    );
    await screen.findByText(/Selected: synthetic.pdf/);
    await fireEvent.submit(
        requireElement<HTMLFormElement>(
            screen
                .getByRole('button', { name: 'Submit application' })
                .closest('form'),
        ),
    );
    await waitFor(() => expect(submitted).toHaveLength(1));
    await view.rerender(pageProps());
    await fireEvent.input(
        requireElement(
            view.container.querySelector<HTMLInputElement>('#last_school_enrolled'),
        ),
        { target: { value: 'Synthetic Senior High School' } },
    );
    await fireEvent.submit(
        requireElement<HTMLFormElement>(
            screen
                .getByRole('button', { name: 'Submit application' })
                .closest('form'),
        ),
    );
    await waitFor(() => expect(submitted).toHaveLength(2));

    const expected = [
        {
            requirement_id: 22,
            handle: 'opaque-ready-attachment',
            expected_policy_revision: 7,
        },
    ];
    expect(submitted[0].documents).toEqual(expected);
    expect(submitted[1].documents).toEqual(expected);
    expect(submitted[1].app_operation_id).toBe(submitted[0].app_operation_id);
});

it('submits selected education identity and native Apply fields while school remains a suggestion', async () => {
    const submitted: Array<Record<string, unknown>> = [];
    vi.spyOn(router, 'post').mockImplementation((_url, data) => {
        submitted.push(JSON.parse(JSON.stringify(data)));
    });
    const props = {
        ...pageProps(),
        programs: [
            { code: 'BSIT', name: 'Information Technology' },
            { code: 'BSED', name: 'Education' },
        ],
        intake_suggestions: {
            schools: [
                {
                    key: 'school-north',
                    label: 'North Synthetic High School',
                    aliases: ['North SHS'],
                    address: 'Recorded North address',
                },
            ],
            shs: [],
            programs: [],
        },
        document_uploads_enabled: false,
        education_catalogs: {
            enabled: true,
            schools: [],
            strands: [
                {
                    id: 42,
                    version: 3,
                    label: 'Science, Technology, Engineering and Mathematics',
                    acronym: 'STEM',
                    aliases: [],
                    classification: 'current',
                },
            ],
            previous_courses: [],
        },
    };
    const view = render(Apply, { props });
    await fireEvent.input(screen.getByLabelText(/First name/), {
        target: { value: 'Synthetic' },
    });
    await fireEvent.input(screen.getByLabelText(/Last name/), {
        target: { value: 'Applicant' },
    });
    await fireEvent.input(screen.getByLabelText(/Email/), {
        target: { value: 'synthetic@example.test' },
    });
    await fireEvent.input(screen.getByLabelText(/Birthdate/), {
        target: { value: '01-01-2001' },
    });

    const school = screen.getByRole('combobox', {
        name: /SHS school full name/,
    });
    await fireEvent.input(school, {
        target: { value: 'North Synthetic High School' },
    });
    const addressInput = requireElement(
        view.container.querySelector<HTMLInputElement>('#shs_school_address'),
    );
    expect(addressInput.value).toBe('');
    expect(addressInput.checkValidity()).toBe(true);
    await fireEvent.focus(school);
    await fireEvent.click(
        screen.getByRole('option', { name: /North Synthetic High School/ }),
    );
    const address = requireElement(
        view.container.querySelector<HTMLInputElement>('#shs_school_address'),
    );
    expect(address.value).toBe('Recorded North address');
    await fireEvent.input(address, {
        target: { value: 'Applicant-edited address' },
    });
    await fireEvent.change(
        screen.getByRole('combobox', { name: /SHS track \/ strand/ }),
        { target: { value: '42' } },
    );
    await fireEvent.change(
        requireElement(view.container.querySelector('#shs_completion_status')),
        { target: { value: 'graduated' } },
    );
    await fireEvent.change(
        requireElement(view.container.querySelector('#shs_completion_month')),
        { target: { value: '5' } },
    );
    await fireEvent.input(
        requireElement(view.container.querySelector('#shs_completion_year')),
        { target: { value: '2020' } },
    );
    await fireEvent.change(
        requireElement(view.container.querySelector('#program_preference_1')),
        { target: { value: 'BSIT' } },
    );
    await fireEvent.change(
        requireElement(view.container.querySelector('#program_preference_2')),
        { target: { value: 'BSED' } },
    );
    await fireEvent.click(screen.getByRole('checkbox', { name: /I certify/ }));
    await fireEvent.submit(
        requireElement<HTMLFormElement>(
            screen
                .getByRole('button', { name: 'Submit application' })
                .closest('form'),
        ),
    );

    await waitFor(() => expect(submitted).toHaveLength(1));
    expect(submitted[0]).toMatchObject({
        last_school_enrolled: 'North Synthetic High School',
        shs_school_address: 'Applicant-edited address',
        strand: 'STEM',
        education_catalog_entry_id: 42,
        education_catalog_entry_version: 3,
        education_catalog_choice: 'listed',
    });
    expect(submitted[0]).toMatchObject({
        shs_completion_status: 'graduated',
        shs_school_address: 'Applicant-edited address',
        program_preference_1: 'BSIT',
        program_preference_2: 'BSED',
        terms_accepted: true,
    });
    expect(Number(submitted[0].shs_completion_month)).toBe(5);
    expect(Number(submitted[0].shs_completion_year)).toBe(2020);
});
