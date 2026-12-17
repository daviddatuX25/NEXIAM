// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import AdmissionDocumentUploads from '../../resources/js/Components/Admission/AdmissionDocumentUploads.svelte';

type UploadRequest = {
    request: XMLHttpRequestStub;
    body: FormData;
};

type UploadResponder = (
    request: XMLHttpRequestStub,
    body: FormData,
    index: number,
) => void;

let requests: UploadRequest[];
let respondToUpload: UploadResponder;

type UploadProgressEvent = ProgressEvent<EventTarget>;

class XMLHttpRequestStub {
    upload: { onprogress: ((event: UploadProgressEvent) => void) | null } = {
        onprogress: null,
    };
    status = 0;
    responseText = '';
    headers: Record<string, string> = {};
    method = '';
    url = '';
    withCredentials = false;
    onload: ((event: UploadProgressEvent) => void) | null = null;
    onerror: ((event: UploadProgressEvent) => void) | null = null;

    open(method: string, url: string): void {
        this.method = method;
        this.url = url;
    }

    setRequestHeader(name: string, value: string): void {
        this.headers[name] = value;
    }

    send(body: FormData): void {
        requests.push({ request: this, body });
        queueMicrotask(() => respondToUpload(this, body, requests.length - 1));
    }
}

const item = (
    expected_policy_revision = 7,
    requirement_code?: string,
    label = 'Birth certificate',
) => ({
    requirement_id: 22,
    expected_policy_revision,
    ...(requirement_code ? { requirement_code } : {}),
    label,
    can_upload: true,
    upload_url: '/apply/documents/stage',
});

const props = (onHandle = vi.fn(), items = [item()], termsAccepted = true) => ({
    items,
    draftContext: { academic_cycle_id: 3, application_window_id: 8 },
    privacyPolicy: {
        id: 1,
        revision_id: 2,
        revision_number: 2,
        digest: 'policy-digest',
        content: 'Synthetic policy for optional document handling.',
    },
    termsAccepted,
    applicantType: 'new',
    declarations: { pwd_status: 'no' },
    onDraft: vi.fn(),
    onHandle,
});

beforeEach(() => {
    requests = [];
    respondToUpload = () => {};
    vi.stubGlobal('XMLHttpRequest', XMLHttpRequestStub);
    vi.stubGlobal(
        'fetch',
        vi.fn(async () =>
            Response.json({
                draft_id: 'draft-1',
                app_operation_id: 'application-operation',
            }),
        ),
    );
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

async function chooseFile(
    file = new File(['same exact bytes'], 'birth-certificate.pdf', {
        type: 'application/pdf',
    }),
) {
    await fireEvent.change(
        screen.getByLabelText('Choose optional file for Birth certificate'),
        {
            target: { files: [file] },
        },
    );
    return file;
}

it('explains that one optional digital passport-photo upload does not replace two physical photos', () => {
    render(
        AdmissionDocumentUploads,
        {
            props: props(vi.fn(), [item(
                7,
                'passport_photos',
                'Passport-size Photos with Nametag (2 physical copies)',
            )]),
        },
    );
    const explanation = screen.getByText(/Online photo upload is optional/);
    expect(explanation.textContent).toContain('Online photo upload is optional.');
    expect(explanation.textContent).toContain('Two physical photos with nametags remain required');
    expect(explanation.textContent).toContain('does not satisfy physical submission');
});

it('never selects a processing response even when it includes an opaque handle', async () => {
    const onHandle = vi.fn();
    respondToUpload = (request) => {
        request.status = 200;
        request.responseText = JSON.stringify({
            handle: 'opaque-stage-handle',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'processing',
        });
        request.onload?.(new ProgressEvent('load'));
    };
    render(AdmissionDocumentUploads, { props: props(onHandle) });

    await chooseFile();

    expect(
        await screen.findByText(/still being checked and is not selected/i),
    ).toBeTruthy();
    expect(onHandle).not.toHaveBeenCalled();
    expect(screen.queryByText(/Selected:/)).toBeNull();
    const draftRequest = vi
        .mocked(fetch)
        .mock.calls.find(([url]) =>
            String(url).endsWith('/apply/documents/draft'),
        );
    const draftPayload = JSON.parse(String(draftRequest?.[1]?.body));
    expect(draftPayload.terms_accepted).toBe(true);
    expect(draftPayload).not.toHaveProperty('assent');
});

it('explains an unavailable secure-upload store without selecting the optional file', async () => {
    const onHandle = vi.fn();
    respondToUpload = (request) => {
        request.status = 200;
        request.responseText = JSON.stringify({
            handle: 'opaque-stage-handle',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'failed',
            reason: 'storage_unavailable',
        });
        request.onload?.(new ProgressEvent('load'));
    };
    render(AdmissionDocumentUploads, { props: props(onHandle) });

    await chooseFile(
        new File(['synthetic photo'], 'passport.jpg', { type: 'image/jpeg' }),
    );

    expect(
        await screen.findByText(/secure upload storage is currently unavailable/i),
    ).toBeTruthy();
    expect(onHandle).not.toHaveBeenCalled();
    expect(screen.queryByText(/Selected: passport.jpg/)).toBeNull();
});

it('retries an uncertain upload with the same operation id and exact File object', async () => {
    const onHandle = vi.fn();
    respondToUpload = (request, _body, index) => {
        if (index === 0) {
            request.onerror?.(new ProgressEvent('error'));
            return;
        }
        request.status = 200;
        request.responseText = JSON.stringify({
            handle: 'opaque-stage-handle',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'available',
        });
        request.onload?.(new ProgressEvent('load'));
    };
    render(AdmissionDocumentUploads, { props: props(onHandle) });

    const file = await chooseFile();
    await screen.findByRole('alert');
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Retry upload of birth-certificate.pdf',
        }),
    );
    await waitFor(() =>
        expect(
            screen.getByText(/Selected: birth-certificate.pdf · available/),
        ).toBeTruthy(),
    );

    expect(requests).toHaveLength(2);
    expect(requests[0].body.get('operation_id')).toBe(
        requests[1].body.get('operation_id'),
    );
    expect(requests[0].body.get('file')).toBe(file);
    expect(requests[1].body.get('file')).toBe(file);
    expect(onHandle).toHaveBeenCalledTimes(1);
});

it('removes an uncertain retry when the requirement policy revision changes', async () => {
    respondToUpload = (request) => request.onerror?.(new ProgressEvent('error'));
    const view = render(AdmissionDocumentUploads, { props: props() });
    await chooseFile();
    await screen.findByRole('alert');

    await view.rerender(props(vi.fn(), [item(8)]));

    await waitFor(() =>
        expect(
            screen.queryByRole('button', { name: /Retry upload/ }),
        ).toBeNull(),
    );
});

it('does not allow file selection when the published policy text is unavailable', () => {
    const policyProps = props();
    render(AdmissionDocumentUploads, {
        props: {
            ...policyProps,
            privacyPolicy: { ...policyProps.privacyPolicy, content: null },
        },
    });

    expect(
        screen.getByLabelText<HTMLInputElement>(
            'Choose optional file for Birth certificate',
        ).disabled,
    ).toBe(true);
    expect(requests).toHaveLength(0);
});

it('keeps pre-assent file choice local and stages it once only after Apply assent', async () => {
    const onHandle = vi.fn();
    respondToUpload = (request) => {
        request.status = 200;
        request.responseText = JSON.stringify({
            handle: 'opaque-stage-handle',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'available',
        });
        request.onload?.(new ProgressEvent('load'));
    };
    const view = render(AdmissionDocumentUploads, {
        props: props(onHandle, [item()], false),
    });

    expect(screen.queryByRole('checkbox')).toBeNull();
    const chooser = screen.getByLabelText<HTMLInputElement>(
        'Choose optional file for Birth certificate',
    );
    expect(chooser.disabled).toBe(false);
    await chooseFile();
    expect(
        screen.getByText(/Selected locally: birth-certificate.pdf · not uploaded/),
    ).toBeTruthy();
    expect(fetch).not.toHaveBeenCalled();
    expect(requests).toHaveLength(0);
    expect(onHandle).not.toHaveBeenCalled();
    await fireEvent.click(screen.getByRole('button', { name: 'Remove selected file' }));
    expect(screen.queryByText(/Selected locally:/)).toBeNull();
    const replacement = new File(['replacement bytes'], 'replacement.pdf', {
        type: 'application/pdf',
    });
    await chooseFile(replacement);
    expect(
        screen.getByText(/Selected locally: replacement.pdf · not uploaded/),
    ).toBeTruthy();
    expect(fetch).not.toHaveBeenCalled();

    await view.rerender(props(onHandle, [item()], true));
    await screen.findByText(/Selected: replacement.pdf · available/);
    expect(requests).toHaveLength(1);
    expect(requests[0].body.get('file')).toBe(replacement);
    expect(onHandle).toHaveBeenCalledTimes(1);

    await view.rerender(props(onHandle, [item()], true));
    expect(requests).toHaveLength(1);
    expect(onHandle).toHaveBeenCalledTimes(1);
});
it('does not send selected bytes if assent is withdrawn while draft setup is pending', async () => {
    const draft = Promise.withResolvers<Response>();
    vi.mocked(fetch).mockReturnValue(draft.promise);
    const releaseDraft = draft.resolve;
    const view = render(AdmissionDocumentUploads, { props: props() });
    await chooseFile();
    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(1));
    expect(requests).toHaveLength(0);

    await view.rerender(props(vi.fn(), [item()], false));
    releaseDraft(
        Response.json({
            draft_id: 'draft-1',
            app_operation_id: 'application-operation',
        }),
    );

    expect(
        await screen.findByText(
            /Selected locally: birth-certificate.pdf · not uploaded/,
        ),
    ).toBeTruthy();
    expect(requests).toHaveLength(0);
    expect(screen.getByText(/Agree to the Privacy Policy before staging/i)).toBeTruthy();
});

it('discards an unassented local file when application declarations change', async () => {
    respondToUpload = (request) => {
        request.status = 200;
        request.responseText = JSON.stringify({
            handle: 'current-context-handle',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'available',
        });
        request.onload?.(new ProgressEvent('load'));
    };
    const view = render(AdmissionDocumentUploads, {
        props: props(vi.fn(), [item()], false),
    });
    await chooseFile();

    const changedProps = props(vi.fn(), [item()], true);
    changedProps.declarations = { pwd_status: 'yes' };
    await view.rerender(changedProps);
    expect(screen.queryByText(/Selected locally:/)).toBeNull();
    expect(screen.getByText(/details or document policy changed/i)).toBeTruthy();
    expect(fetch).not.toHaveBeenCalled();
    expect(requests).toHaveLength(0);

    const currentFile = new File(['new context'], 'current.pdf', {
        type: 'application/pdf',
    });
    await chooseFile(currentFile);
    await screen.findByText(/Selected: current.pdf · available/);
    expect(requests).toHaveLength(1);
    expect(requests[0].body.get('file')).toBe(currentFile);
});

it('does not automatically retry a failed staged upload after a same-context rerender', async () => {
    respondToUpload = (request) => request.onerror?.(new ProgressEvent('error'));
    const view = render(AdmissionDocumentUploads, { props: props() });
    await chooseFile();
    await screen.findByRole('alert');
    expect(requests).toHaveLength(1);

    await view.rerender(props());
    expect(requests).toHaveLength(1);
    expect(screen.getByRole('button', { name: /Retry upload/ })).toBeTruthy();
});

it('preserves accepted selection and assent when validation re-renders an unchanged context', async () => {
    const onHandle = vi.fn();
    respondToUpload = (request) => {
        request.status = 200;
        request.responseText = JSON.stringify({
            handle: 'opaque-stage-handle',
            requirement_id: 22,
            expected_policy_revision: 7,
            status: 'available',
        });
        request.onload?.(new ProgressEvent('load'));
    };
    const view = render(AdmissionDocumentUploads, { props: props(onHandle) });
    await chooseFile();
    await screen.findByText(/Selected: birth-certificate.pdf/);

    await view.rerender(props(onHandle, [item()]));

    expect(screen.getByText(/Selected: birth-certificate.pdf/)).toBeTruthy();
    expect(
        screen.getByLabelText<HTMLInputElement>(
            'Choose optional file for Birth certificate',
        ).disabled,
    ).toBe(false);
});
