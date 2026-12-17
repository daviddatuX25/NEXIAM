// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
    within,
} from '@testing-library/svelte';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';

const qrActions = vi.hoisted(() => ({
    printApplicantQr: vi.fn(),
    downloadApplicantQrPdf: vi.fn(),
}));
const portalVisit = vi.hoisted(() => vi.fn());
vi.mock('@/lib/applicant-qr-print.js', () => qrActions);
vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...(await importOriginal()),
    router: { post: portalVisit },
    Link: () => null,
}));
vi.mock('@/Layouts/GuestLayout.svelte', () => ({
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

import Confirmation from '../../resources/js/Pages/Admission/Confirmation.svelte';
import QRCode from 'qrcode';

type TestDrawingContext = {
    createImageData(width: number, height: number): ImageData;
    clearRect(x: number, y: number, width: number, height: number): void;
    putImageData(image: ImageData, dx: number, dy: number): void;
};

let pixels: ImageData | undefined;
let originalGetContextDescriptor: PropertyDescriptor | undefined;

beforeEach(() => {
    pixels = undefined;
    originalGetContextDescriptor = Object.getOwnPropertyDescriptor(
        HTMLCanvasElement.prototype,
        'getContext',
    );
    if (originalGetContextDescriptor === undefined) {
        throw new Error('Canvas getContext method is unavailable.');
    }

    const drawingContext: TestDrawingContext = {
        createImageData(width, height) {
            return {
                data: new Uint8ClampedArray(width * height * 4),
                width,
                height,
                colorSpace: 'srgb',
            };
        },
        clearRect() {},
        putImageData(image) {
            pixels = image;
        },
    };

    Object.defineProperty(HTMLCanvasElement.prototype, 'getContext', {
        configurable: true,
        value: (contextId: string) => contextId === '2d' ? drawingContext : null,
        writable: true,
    });
});
afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
    if (originalGetContextDescriptor !== undefined) {
        Object.defineProperty(
            HTMLCanvasElement.prototype,
            'getContext',
            originalGetContextDescriptor,
        );
    }
});

async function expectEncodedQr(url: string): Promise<void> {
    await waitFor(() => expect(pixels?.width).toBe(176));
    const image = pixels;
    if (image === undefined) {
        throw new Error('QR image data was not rendered.');
    }
    const qr = QRCode.create(url);
    const scale = image.width / (qr.modules.size + 4);
    for (let row = 0; row < qr.modules.size; row++) {
        for (let col = 0; col < qr.modules.size; col++) {
            const x = Math.floor((col + 2.5) * scale);
            const y = Math.floor((row + 2.5) * scale);
            const offset = (y * image.width + x) * 4;
            expect(Array.from(image.data.slice(offset, offset + 4))).toEqual(
                qr.modules.get(row, col)
                    ? [0, 0, 0, 255]
                    : [255, 255, 255, 255],
            );
        }
    }
}

it('renders a sign-in QR without replaying credentials after a direct visit or reload', async () => {
    render(Confirmation);
    await fireEvent.click(
        screen.getByRole('button', { name: /Portal Sign-in QR & Applicant QR Pass/i }),
    );
    await expectEncodedQr(`${window.location.origin}/applicant/login`);
    expect(screen.getByText(/saved access key and birthdate/i)).toBeTruthy();
    expect(screen.queryByLabelText('Access Key')).toBeNull();
    await fireEvent.click(
        screen.getByRole('button', { name: /Portal Sign-in QR & Applicant QR Pass/i }),
    );
    pixels = undefined;
    await fireEvent.click(
        screen.getByRole('button', { name: /Portal Sign-in QR & Applicant QR Pass/i }),
    );
    expect(
        screen
            .getByRole('button', { name: /Portal Sign-in QR & Applicant QR Pass/i })
            .getAttribute('aria-expanded'),
    ).toBe('true');
    await expectEncodedQr(`${window.location.origin}/applicant/login`);
});

it('preserves the supplied one-time credential QR rather than replacing it with generic sign-in', async () => {
    const qrUrl =
        'https://admissions.example.test/applicant/login#v=synthetic-voucher&k=TEST-ABCD';
    render(Confirmation, {
        props: {
            access_key: 'TEST-ABCD',
            credential_handoff: {
                qr_url: qrUrl,
                voucher_token: 'synthetic-voucher',
            },
        },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: /Portal Sign-in QR & Applicant QR Pass/i }),
    );
    await expectEncodedQr(qrUrl);
    expect(screen.queryByText(/saved access key and birthdate/i)).toBeNull();
});

it('enters the portal through the session-bound action without a voucher prop or a second sign-in form', async () => {
    render(Confirmation, {
        props: {
            portal_entry_error:
                'This browser is signed in to a different account.',
        },
    });
    expect(screen.getByRole('alert').textContent).toBe(
        'This browser is signed in to a different account.',
    );
    expect(screen.queryByText('Sign in to applicant portal')).toBeNull();
    await fireEvent.click(
        screen.getByRole('button', { name: /Proceed to Applicant Portal/i }),
    );
    expect(portalVisit).toHaveBeenCalledWith(
        '/apply/confirmation/enter',
        {},
        expect.any(Object),
    );
});

it('renders document template preview iframe and triggers print and download actions', async () => {
    const printUrl =
        '/apply/confirmation/print?reference=APP-2026-00012&hash=mockhash';
    render(Confirmation, {
        props: {
            reference_code: 'APP-2026-00012',
            print_url: printUrl,
        },
    });

    await fireEvent.click(
        screen.getByRole('button', { name: /Portal Sign-in QR & Applicant QR Pass/i }),
    );

    // Iframe preview rendered
    const iframe = screen.getByTitle(
        'Applicant QR Pass preview',
    );
    expect(iframe.getAttribute('src')).toBe(`${printUrl}&embedded=1`);

    // Print action triggers printApplicantQr
    const printBtn = screen.getByRole('button', {
        name: 'Print Applicant QR Pass',
    });
    await fireEvent.click(printBtn);
    expect(qrActions.printApplicantQr).toHaveBeenCalledWith(printUrl);

    // Download PDF triggers downloadApplicantQrPdf
    const downloadBtn = screen.getByRole('button', { name: 'Download Applicant QR Pass PDF' });
    await fireEvent.click(downloadBtn);
    expect(qrActions.downloadApplicantQrPdf).toHaveBeenCalledWith(printUrl);
});
it('displays the canonical Application Number and explains the NOA alias', () => {
    render(Confirmation, {
        props: {
            reference_code: 'AY26-00001',
        },
    });

    expect(screen.getByText('Application Number')).toBeTruthy();
    expect(screen.getByText('ICAT-TC2026-0001')).toBeTruthy();
    expect(screen.getByText(/Some official notices may call this the NOA Number/i)).toBeTruthy();
});


it('shows per-file attachment outcomes without changing the submitted application success', () => {
    render(Confirmation, {
        props: {
            reference_code: 'APP-2026-00012',
            document_file_outcomes: [
                {
                    label: 'Birth certificate',
                    status: 'Attached',
                    tone: 'success',
                    message: 'This optional copy was attached to your application. Physical verification remains separate.',
                },
                {
                    label: 'Transcript of records',
                    status: 'Still processing',
                    tone: 'pending',
                    message: 'This copy was received but is not ready for review yet. It does not count as physical verification.',
                },
                {
                    label: 'Income certification',
                    status: 'Requirements changed',
                    tone: 'warning',
                    message: 'The document requirements changed before this copy could be attached. Your application was still submitted.',
                },
            ],
        },
    });

    expect(screen.getByRole('heading', { name: 'Your Application is Submitted' })).toBeTruthy();
    expect(screen.getByRole('heading', { name: 'Optional document copies' })).toBeTruthy();
    expect(screen.getByText('Birth certificate')).toBeTruthy();
    expect(screen.getByText('Attached')).toBeTruthy();
    expect(screen.getByText('Still processing')).toBeTruthy();
    expect(screen.getByText('Requirements changed')).toBeTruthy();
    expect(screen.getByText(/does not count as physical verification/)).toBeTruthy();
});
it('shows the current registrar hand-in reminder without replacing the checklist', () => {
    render(Confirmation, {
        props: {
            registrar_hand_in_reminder: {
                outstanding_items: ['Form 138'],
                location: {
                    id: 12,
                    name: 'Registrar Counter',
                    building_name: 'Admin Building',
                    floor_level: 'Ground floor',
                    directions: 'East entrance',
                    coordinates_available: true,
                },
                contact: { phone: '555-0140', email: 'registrar@example.test' },
            },
            document_checklist: {
                status: 'current',
                items: [{
                    id: 1,
                    item_kind: 'document',
                    label: 'Form 138',
                    is_mandatory: true,
                    latest_status: 'not_checked',
                    applicant_instruction: 'Bring the original.',
                }],
            },
            intake_requirements: [{ label: 'Form 138', item_kind: 'document', is_mandatory: true }],
        },
    });

    const reminderRegion = screen.getByRole('region', {
        name: 'Next step: Registrar document verification',
    });
    const checklistRegion = screen.getByRole('region', {
        name: 'Current physical document checklist',
    });
    expect(within(reminderRegion).getByText(/not yet verified by the Registrar/i)).toBeTruthy();
    expect(within(checklistRegion).getByText('Not yet verified by the Registrar')).toBeTruthy();
    expect(within(reminderRegion).getByText('Form 138')).toBeTruthy();
    expect(within(checklistRegion).getByText('Bring the original.')).toBeTruthy();
    expect(within(reminderRegion).getByText(/Hand-in location: Registrar Counter/)).toBeTruthy();
    expect(within(reminderRegion).getByRole('button', { name: 'Open in Wayfinder' })).toBeTruthy();
});
