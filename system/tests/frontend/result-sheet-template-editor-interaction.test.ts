// @vitest-environment jsdom

import { cleanup, fireEvent, render, within, type RenderResult } from '@testing-library/svelte';
import { get } from 'svelte/store';
import { tick } from 'svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { router } from '@inertiajs/svelte';
import { toasts } from '../../resources/js/lib/toast.js';
import { page } from '@inertiajs/svelte';
import ResultSheetTemplateEditor from '../../resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte';
import PrintDocumentsSlot from '../../resources/js/Components/DocumentTemplate/PrintDocumentsSlot.svelte';

beforeEach(() => {
    toasts.clear();
    vi.stubGlobal(
        'ResizeObserver',
        class {
            observe() {}
            unobserve() {}
            disconnect() {}
        },
    );
    vi.stubGlobal(
        'fetch',
        vi.fn(async () => ({
            ok: true,
            json: async () => ({ draft: { id: 1, lock_version: 1 } }),
        })),
    );
});

afterEach(() => {
    cleanup();
    window.history.replaceState({}, '', '/');
    vi.useRealTimers();
    toasts.clear();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

it('does not expose any Source & Prompt surface to staff across stages', async () => {
    const builderDocument = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [
            {
                id: 'header-1',
                type: 'header',
                x: 10,
                y: 10,
                w: 160,
                h: 24,
                locked: false,
                props: { title: 'State University' },
            },
        ],
    };
    const builderCatalog = {
        header: { label: 'Header', description: 'Institution header' },
    };
    const { getByRole, queryByText } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: {
                name: 'Clean Surface Template',
                mode: 'html',
                builder_json: builderDocument,
            },
            builderDefaults: builderDocument,
            builderCatalog,
        },
    });

    expect(queryByText(/Source & Prompt/i)).toBeNull();

    await fireEvent.click(getByRole('button', { name: /Continue to Design/ }));
    await tick();
    await tick();

    expect(queryByText(/Source & Prompt/i)).toBeNull();
    expect(queryByText(/Builder JSON/i)).toBeNull();
    expect(queryByText(/Suite Prompt/i)).toBeNull();
});

it('exposes lifecycle controls in create mode and hides them in edit mode', () => {
    const builderDocument = {
        schema_version: '1.0.0',
        page: { paper_size: 'a4', orientation: 'portrait', margin_mm: 12 },
        components: [],
    };

    const createView = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Draft Lifecycle Create', mode: 'html' },
            builderDefaults: builderDocument,
        },
    });

    const draftActions = createView.container.querySelector(
        '[data-result-sheet-draft-actions]',
    );
    expect(draftActions).not.toBeNull();
    expect(
        createView.getByRole('button', { name: 'Continue later' }),
    ).toBeTruthy();
    expect(createView.getByRole('button', { name: 'Start over' })).toBeTruthy();
    expect(
        createView.getByRole('button', { name: 'Discard draft' }),
    ).toBeTruthy();
    createView.unmount();

    const editView = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'edit',
            template: { id: 10, name: 'Existing Template', mode: 'html' },
            builderDefaults: builderDocument,
        },
    });

    expect(
        editView.container.querySelector('[data-result-sheet-draft-actions]'),
    ).toBeNull();
    expect(
        editView.queryByRole('button', { name: 'Continue later' }),
    ).toBeNull();
    expect(editView.queryByRole('button', { name: 'Start over' })).toBeNull();
    expect(
        editView.queryByRole('button', { name: 'Discard draft' }),
    ).toBeNull();
});
it('lets mobile authors start a working draft from a committed custom document', async () => {
    const builderDocument = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [],
    };
    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'edit',
            basePath: '/setup/document-templates/custom_document',
            surface: {
                title: 'Custom Office Documents',
                surface_key: 'custom_document',
            },
            template: {
                id: 10,
                name: 'Committed Custom Document',
                mode: 'html',
                is_active: false,
                source_kind: 'builder',
                builder_json: builderDocument,
                builder_schema_version: '2.0.0',
                selected_leaves: [],
                field_policy_version: 2,
                field_selection_explicit: true,
            },
            builderDefaults: builderDocument,
            builderCatalog: {
                text: { label: 'Text', description: 'Static text' },
            },
        },
    });

    await tick();
    const startDraftButton = view.getByTestId('mobile-save-as-working-draft');
    expect(view.getByTestId('mobile-draft-controls').className).toContain(
        'xl:hidden',
    );

    await fireEvent.click(startDraftButton);
    await tick();
    await tick();

    expect(view.getByText('Working Draft')).toBeTruthy();
    expect(view.getByTestId('mobile-autosave-toggle').textContent).toContain(
        'Autosave: Enabled',
    );
});

it('flushes draft save before navigating away when Continue later is selected', async () => {
    const visitSpy = vi.spyOn(router, 'visit').mockImplementation(() => {});
    const fetchMock = vi.fn(
        async (input: RequestInfo | URL, init?: RequestInit) => ({
            ok: true,
            json: async () => ({ draft: { id: 88, lock_version: 2 } }),
        }),
    );
    vi.stubGlobal('fetch', fetchMock);

    const builderDocument = {
        schema_version: '1.0.0',
        page: { paper_size: 'a4', orientation: 'portrait', margin_mm: 12 },
        components: [],
    };

    const { getByRole } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Unsaved draft template', mode: 'html' },
            builderDefaults: builderDocument,
        },
    });

    const continueLaterButton = getByRole('button', { name: 'Continue later' });
    await fireEvent.click(continueLaterButton);
    await tick();
    await tick();

    const draftCalls = fetchMock.mock.calls.filter(([input]) =>
        String(input).includes('/drafts'),
    );
    expect(draftCalls.length).toBeGreaterThanOrEqual(1);
    const [url, init] = draftCalls[0];
    expect(String(url)).toContain('/setup/result-templates/drafts');
    const body = JSON.parse(String(init?.body));
    expect(body.state.name).toBe('Unsaved draft template');

    expect(visitSpy).toHaveBeenCalledWith('/setup/result-templates');
});

it('presents a retryable visible error when preview returns neither a PDF nor a background job', async () => {
    vi.useFakeTimers();
    const fetchMock = vi.fn(async (input: RequestInfo | URL) => {
        if (String(input).includes('/preview')) {
            return {
                ok: true,
                json: async () => ({ success: true }),
            };
        }
        return {
            ok: true,
            json: async () => ({ draft: { id: 1, lock_version: 1 } }),
        };
    });
    vi.stubGlobal('fetch', fetchMock);

    const builderDocument = {
        schema_version: '1.0.0',
        page: { paper_size: 'a4', orientation: 'portrait', margin_mm: 12 },
        components: [
            {
                id: 'header-1',
                type: 'header',
                x: 10,
                y: 10,
                w: 160,
                h: 24,
                props: { title: 'State University' },
            },
        ],
    };

    const { container, getByRole } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Preview Error Template', mode: 'html' },
            draft: {
                id: 42,
                stage: 3,
                lock_version: 4,
                source_template_id: null,
                state: {
                    name: 'Preview Error Template',
                    mode: 'html',
                    source_kind: 'builder',
                    paper_size: 'a4',
                    orientation: 'portrait',
                    logical_unit: 'full',
                    content: '',
                    builder_json: builderDocument,
                    watermark_text: '',
                    is_active: false,
                },
            },
            builderDefaults: builderDocument,
        },
    });
    await vi.advanceTimersByTimeAsync(400);
    await tick();
    await tick();
    const alert = container.querySelector('[role="alert"]');
    expect(alert).not.toBeNull();
    expect(alert?.textContent).toContain(
        'Preview generation returned no PDF or background job. Try again.',
    );
    expect(getByRole('button', { name: 'Retry preview' })).toBeTruthy();
});

function wordTemplateProps(
    documentAnalysis = {
        valid: true,
        found: ['{{ applicant.name }}'],
        missing: [],
        extra: [],
        unresolved: [],
        source_checksum: 'a'.repeat(64),
    },
) {
    const templateId = 77;

    return {
        mode: 'edit',
        basePath: '/setup/result-templates',
        template: {
            id: templateId,
            name: 'Word Preview Template',
            mode: 'docx',
            source_kind: 'docx',
            document_path: 'private/result-templates/word-template.docx',
            document_extension: 'docx',
        },
        documentAnalysis: {
            ...documentAnalysis,
            document_path: 'private/result-templates/word-template.docx',
            template_id: templateId,
        },
    };
}

function wordFetchMock(statusForJob: () => Promise<Response>) {
    return vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const url = String(input);
        if (url.endsWith('/preview')) {
            if (!(init?.body instanceof FormData)) {
                throw new Error('Word preview request must submit FormData.');
            }
            const body = init.body;
            expect(body.get('mode')).toBe('docx');
            expect(body.get('template_id')).toBe('77');

            return new Response(JSON.stringify({
                preview_job_id: 'word-preview-job',
                preview_url: '/printing/jobs/word-preview-job/download',
            }), { status: 200 });
        }
        if (url.includes('/printing/jobs/word-preview-job')) {
            return statusForJob();
        }
        return new Response(JSON.stringify({ draft: { id: 1, lock_version: 1 } }), { status: 200 });
    });
}

async function advanceWordEditorToPreview(view: RenderResult<typeof ResultSheetTemplateEditor>) {
    const officeDocument = Boolean(
        view.container.querySelector(
            '[data-result-sheet-workflow-stage="information"]',
        ),
    );
    const stageLabels = officeDocument
        ? ['Information', 'Build', 'Check output']
        : ['Upload', 'Preview'];

    for (const stageLabel of stageLabels) {
        await fireEvent.click(
            view.getByRole('button', { name: `Continue to ${stageLabel}` }),
        );
        await vi.advanceTimersByTimeAsync(50);
        await tick();
    }
}

it('keeps the custom-document name editable after switching to Word', async () => {
    const fetchMock = vi.fn(
        async (_input: RequestInfo | URL, _init?: RequestInit) => ({
            ok: true,
            json: async () => ({ draft: { id: 17, lock_version: 1 } }),
        }),
    );
    vi.stubGlobal('fetch', fetchMock);

    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            basePath: '/setup/document-templates/custom_document',
            surface: {
                title: 'Custom Office Documents',
                surface_key: 'custom_document',
            },
            template: { name: '', mode: 'html' },
            builderDefaults: {
                schema_version: '1.0.0',
                page: {
                    paper_size: 'a4',
                    orientation: 'portrait',
                    margin_mm: 12,
                },
                components: [],
            },
        },
    });

    await fireEvent.click(view.getByRole('button', { name: 'Word' }));

    const nameInput = view.getByTestId('template-name-input-docx');
    await fireEvent.click(
        view.getByRole('button', { name: 'Continue to Information' }),
    );
    await tick();
    expect(document.activeElement).toBe(nameInput);

    await fireEvent.input(nameInput, {
        target: { value: 'Guidance Referral Slip' },
    });
    await fireEvent.click(
        view.getByRole('button', { name: 'Continue to Information' }),
    );
    await tick();
    await tick();
    const draftRequest = fetchMock.mock.calls.find(([url]) =>
        String(url).includes('/drafts'),
    );
    expect(draftRequest).toBeDefined();
    const [, draftRequestInit] = draftRequest!;
    const draftState = JSON.parse(String(draftRequestInit?.body)).state;
    expect(draftState.name).toBe('Guidance Referral Slip');
    expect(draftState.stage_id).toBe('copy');
    expect(draftState.field_policy_version).toBe(2);

    expect(view.getByTestId('template-name-summary-docx').textContent).toBe(
        'Guidance Referral Slip',
    );
    expect(
        view.container.querySelector('[data-result-sheet-stage="copy"]'),
    ).not.toBeNull();
    const dataDetails = view.container.querySelector(
        '[data-result-sheet-active-pack]',
    ) as HTMLDetailsElement;
    const shellDetails = view.container.querySelector(
        '[data-result-sheet-word-shell-disclosure]',
    ) as HTMLDetailsElement;
    expect(dataDetails.open).toBe(false);
    expect(shellDetails.open).toBe(false);
    await fireEvent.click(view.getByText(/Data details/));
    await fireEvent.click(view.getByText('Use an institutional Word shell (optional)'));
    expect(dataDetails.open).toBe(true);
    expect(shellDetails.open).toBe(true);
    expect(
        view.getByRole('link', { name: 'Download Word Shell (.docx)' }),
    ).toBeTruthy();
    const mobileWorkflow = view.container.querySelector<HTMLElement>('[data-result-sheet-mobile-workflow]');
    if (!mobileWorkflow) {
        throw new Error('Mobile workflow container must render before navigation.');
    }
    await fireEvent.click(
        within(mobileWorkflow).getByRole('button', {
            name: 'Previous workflow stage',
        }),
    );
    await tick();
    await tick();
    expect(
        (view.getByTestId('template-name-input-docx') as HTMLInputElement)
            .value,
    ).toBe('Guidance Referral Slip');

    await fireEvent.click(view.getByRole('button', { name: 'HTML' }));
    await tick();
    expect(
        (view.getByTestId('template-name-input') as HTMLInputElement).value,
    ).toBe('Guidance Referral Slip');

    await fireEvent.click(view.getByRole('button', { name: 'Word' }));
    await tick();
    expect(
        (view.getByTestId('template-name-input-docx') as HTMLInputElement)
            .value,
    ).toBe('Guidance Referral Slip');

});
it('explains permitted fields and separates selection from layout usage', async () => {
    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            basePath: '/setup/document-templates/custom_document',
            surface: {
                title: 'Custom Office Documents',
                surface_key: 'custom_document',
            },
            template: {
                name: 'Guidance Referral',
                mode: 'html',
                selected_leaves: ['reference_code'],
                field_selection_explicit: true,
            },
            fieldPolicy: {
                allowed_leaves: [
                    'applicant_name',
                    'reference_code',
                    'qualifiers_or_clearance_roster',
                ],
                allowed_grains: ['student'],
                default_grain: 'student',
                office_key: 'registrar',
                field_policy_version: 2,
                mandatory_leaves: ['reference_code'],
            },
            masterDataCatalog: {
                schema_version: 1,
                branches: [
                    {
                        id: 'applicant_profile',
                        number: 3,
                        label: 'Applicant Profile',
                        leaves: [
                            {
                                id: 'applicant_name',
                                label: 'Applicant name',
                                kind: 'field',
                                description:
                                    'Name constructed from the linked applicant identity.',
                                example: 'Sample Applicant',
                            },
                            {
                                id: 'reference_code',
                                label: 'Reference code',
                                kind: 'field',
                                description:
                                    'Reference assigned to this admission attempt.',
                            },
                        ],
                    },
                    {
                        id: 'requirements_and_clearance',
                        number: 4,
                        label: 'Requirements & Clearance',
                        leaves: [
                            {
                                id: 'qualifiers_or_clearance_roster',
                                label: 'Qualifiers or clearance roster',
                                kind: 'repeater',
                                description:
                                    'Rows included in this document’s qualifying-applicant roster.',
                            },
                        ],
                    },
                ],
                reference_aliases: {
                    qualifiers: 'qualifiers_or_clearance_roster',
                    'qualifiers.reference_code':
                        'qualifiers_or_clearance_roster',
                    'qualifiers.applicant_name':
                        'qualifiers_or_clearance_roster',
                },
                datasets: [
                    {
                        key: 'qualifiers',
                        label: 'Qualifiers',
                        field_id: 'qualifiers_or_clearance_roster',
                        columns: [
                            {
                                key: 'reference_code',
                                label: 'Reference code',
                                example: 'AY26-00001',
                            },
                            {
                                key: 'applicant_name',
                                label: 'Applicant name',
                                example: 'Sample Applicant',
                            },
                        ],
                        example_row: {
                            reference_code: 'AY26-00001',
                            applicant_name: 'Sample Applicant',
                        },
                    },
                ],
            },
            sampleContext: {
                applicant_name: 'Sample Applicant',
                qualifiers: [
                    {
                        reference_code: 'AY26-00001',
                        applicant_name: 'Sample Applicant',
                    },
                ],
            },
            builderDefaults: {
                schema_version: '1.0.0',
                page: {
                    paper_size: 'a4',
                    orientation: 'portrait',
                    margin_mm: 12,
                },
                components: [
                    {
                        id: 'applicant-name-1',
                        type: 'field',
                        props: {
                            binding: 'applicant_name',
                            label: 'Applicant name',
                        },
                    },
                    {
                        id: 'qualifiers-1',
                        type: 'data_table',
                        props: {
                            repeat_key: 'qualifiers',
                            columns: [
                                { key: 'reference_code', label: 'Reference code' },
                                { key: 'applicant_name', label: 'Applicant name' },
                            ],
                        },
                    },
                ],
            },
        },
    });

    await fireEvent.click(
        view.getByRole('button', { name: 'Continue to Information' }),
    );
    await tick();
    await tick();
    const setupStage = view.container.querySelector(
        '[data-result-sheet-stage="information"]',
    );
    const setup = within(setupStage as HTMLElement);
    const applicantDetails = (setupStage as HTMLElement)
        .querySelector('[data-testid="field-source-applicant_name"]')
        ?.closest('details');
    expect(applicantDetails).not.toBeNull();
    await fireEvent.click(
        applicantDetails?.querySelector('summary') as HTMLElement,
    );
    expect(setup.getByTestId('field-shape-applicant_name').textContent).toContain(
        'Single value',
    );
    expect(setup.getByTestId('field-source-applicant_name').textContent).toContain(
        'Applicant Profile',
    );
    expect(setup.getByTestId('field-example-applicant_name').textContent).toContain(
        'Sample Applicant',
    );
    expect(setup.getByTestId('field-usage-applicant_name').textContent).toBe(
        'Used but not selected',
    );
    expect(
        setup.getByTestId('unselected-used-fields-alert').textContent,
    ).toContain('Applicant name');
    expect(setup.getByTestId('field-usage-reference_code').textContent).toBe(
        'Required · Not used yet',
    );
    expect(
        (setup.getByRole('checkbox', {
            name: 'Allow Reference code in this template',
        }) as HTMLInputElement).disabled,
    ).toBe(true);
    await fireEvent.click(
        setup.getByRole('button', { name: /Requirements & Clearance/ }),
    );
    const rosterDetails = (setupStage as HTMLElement)
        .querySelector(
            '[data-testid="field-source-qualifiers_or_clearance_roster"]',
        )
        ?.closest('details');
    expect(rosterDetails).not.toBeNull();
    await fireEvent.click(
        rosterDetails?.querySelector('summary') as HTMLElement,
    );
    expect(
        setup.getByTestId('field-shape-qualifiers_or_clearance_roster')
            .textContent,
    ).toContain('Repeating rows');
    expect(
        setup.getByTestId('field-usage-qualifiers_or_clearance_roster')
            .textContent,
    ).toBe('Used but not selected');
    expect(
        setup.getByText('{{qualifiers.reference_code}}'),
    ).toBeTruthy();
    expect(
        setup.getByTestId('dataset-example-qualifiers_or_clearance_roster')
            .textContent,
    ).toContain('AY26-00001 · Sample Applicant');
    expect(
        setup.queryByTestId('field-example-qualifiers_or_clearance_roster'),
    ).toBeNull();
    await fireEvent.click(
        setup.getByRole('button', {
            name: 'Enable fields used in the layout',
        }),
    );
    expect(setup.getByTestId('field-usage-applicant_name').textContent).toBe(
        'Used in document',
    );
    expect(
        setup.getByTestId('field-usage-qualifiers_or_clearance_roster')
            .textContent,
    ).toBe('Used in document');

    const applicantCheckbox = setup.getByRole('checkbox', {
        name: 'Allow Applicant name in this template',
    }) as HTMLInputElement;
    await fireEvent.click(applicantCheckbox);
    await tick();
    expect(applicantCheckbox.checked).toBe(true);
    const selectionResolution = setup.getByTestId(
        'field-selection-resolution',
    ).textContent;
    expect(selectionResolution).toContain('Applicant name');
    expect(selectionResolution).toContain('required for this surface or referenced by the layout');
    const fieldSearch = setup.getByRole('textbox', {
        name: 'Search information fields',
    });
    await fireEvent.input(fieldSearch, {
        target: { value: 'linked applicant identity' },
    });
    await tick();
    expect(
        setup.queryByTestId('field-shape-applicant_name'),
    ).not.toBeNull();
    expect(setup.queryByTestId('field-shape-reference_code')).toBeNull();
    await fireEvent.input(fieldSearch, {
        target: { value: 'no matching information' },
    });
    await tick();
    expect(setup.getByText('No information matches this search.')).toBeTruthy();
});


it('inserts selected scalar and table content only after an explicit action', async () => {
    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            basePath: '/setup/document-templates/custom_document',
            surface: { surface_key: 'custom_document', title: 'Custom Office Documents' },
            template: {
                name: 'Guidance Roster',
                mode: 'html',
                selected_leaves: ['applicant_name', 'qualifiers_or_clearance_roster'],
                field_selection_explicit: true,
            },
            fieldPolicy: {
                field_policy_version: 2,
                allowed_leaves: ['applicant_name', 'qualifiers_or_clearance_roster'],
                default_selected_leaves: [],
                mandatory_leaves: [],
                allowed_grains: ['student'],
                default_grain: 'student',
            },
            masterDataCatalog: {
                schema_version: 2,
                branches: [
                    {
                        id: 'applicant_profile',
                        number: 1,
                        label: 'Applicant Profile',
                        leaves: [
                            { id: 'applicant_name', label: 'Applicant name', kind: 'field', description: 'Applicant identity.', example: 'Sample Applicant' },
                        ],
                    },
                    {
                        id: 'requirements',
                        number: 2,
                        label: 'Requirements',
                        leaves: [
                            { id: 'qualifiers_or_clearance_roster', label: 'Qualifiers', kind: 'repeater', description: 'Qualifying applicant rows.' },
                        ],
                    },
                ],
                reference_aliases: {
                    applicant_name: 'applicant_name',
                    qualifiers: 'qualifiers_or_clearance_roster',
                    'qualifiers.applicant_name': 'qualifiers_or_clearance_roster',
                    'qualifiers.reference_code': 'qualifiers_or_clearance_roster',
                },
                datasets: [
                    {
                        key: 'qualifiers',
                        field_id: 'qualifiers_or_clearance_roster',
                        label: 'Qualifiers',
                        columns: [
                            { key: 'applicant_name', label: 'Applicant name' },
                            { key: 'reference_code', label: 'Reference code' },
                        ],
                        example_row: { applicant_name: 'Sample Applicant', reference_code: 'AY26-00001' },
                    },
                ],
            },
            sampleContext: {
                applicant_name: 'Sample Applicant',
                qualifiers: [{ applicant_name: 'Sample Applicant', reference_code: 'AY26-00001' }],
            },
            builderCatalog: {
                field: { label: 'Information field', default_w: 186, default_h: 10, default_props: {} },
                data_table: { label: 'Data table', default_w: 186, default_h: 64, default_props: {} },
            },
            builderDefaults: {
                schema_version: 1,
                layout_paradigm: 'flow',
                page: { paper_size: 'a4', orientation: 'portrait', width_mm: 210, height_mm: 297, margin_mm: 12 },
                components: [],
            },
        },
    });

    await fireEvent.click(view.getByRole('button', { name: 'Continue to Information' }));
    await tick();
    await tick();
    expect(view.container.querySelector('[data-result-sheet-component="field-1"]')).toBeNull();

    await fireEvent.click(view.getByRole('button', { name: 'Continue to Build' }));
    await tick();
    await tick();
    const insertButton = view.getByRole('button', { name: 'Insert selected information' }) as HTMLButtonElement;
    expect(insertButton.disabled).toBe(false);

    await fireEvent.click(insertButton);
    await tick();
    await tick();

    const fieldBlock = view.container.querySelector('[data-result-sheet-component="field-1"]');
    const dataTable = view.container.querySelector('[data-result-sheet-component="data_table-1"]');
    expect(fieldBlock?.textContent).toContain('Applicant name');
    expect(dataTable?.textContent).toContain('Reference code');
    expect(insertButton.disabled).toBe(true);
});

it('automatically initiates Word preview when advancing to Check output without manual Refresh click', async () => {
    vi.useFakeTimers();
    let statusCalls = 0;
    const fetchMock = wordFetchMock(async () =>
        new Response(JSON.stringify({ status: 'rendering' }), { status: 200 }),
    );
    vi.stubGlobal('fetch', fetchMock);

    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });

    await advanceWordEditorToPreview(view);

    expect(
        view.container.querySelector(
            '[data-result-sheet-stage-main="word-preview"][aria-busy="true"]',
        ),
    ).not.toBeNull();

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    expect(statusCalls).toBeGreaterThan(0);
    vi.useRealTimers();
    view.unmount();
});

it('polls a queued Word preview through rendering to a PDF and enables Save only when ready', async () => {
    vi.useFakeTimers();
    let statusIndex = 0;
    const statuses = ['queued', 'rendering', 'ready'];
    const fetchMock = wordFetchMock(async () =>
        new Response(JSON.stringify({ status: statuses[statusIndex++] }), { status: 200 }),
    );
    vi.stubGlobal('fetch', fetchMock);

    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);

    const saveButtons = view.getAllByRole('button', { name: 'Save changes' });
    expect(
        saveButtons.every((button) => (button as HTMLButtonElement).disabled),
    ).toBe(true);

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    expect(
        view.container.querySelector(
            '[role="progressbar"][aria-label="PDF preview rendering"]',
        ),
    ).not.toBeNull();
    expect(
        view.container.querySelector('iframe[title="Template PDF preview"]'),
    ).toBeNull();
    expect(
        saveButtons.every((button) => (button as HTMLButtonElement).disabled),
    ).toBe(true);

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    expect(
        view.container.querySelector(
            'iframe[src*="/printing/jobs/word-preview-job/download"]',
        ),
    ).toBeNull();
    expect(
        saveButtons.every((button) => (button as HTMLButtonElement).disabled),
    ).toBe(true);

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    expect(
        view.container.querySelector(
            'iframe[src*="/printing/jobs/word-preview-job/download"]',
        ),
    ).not.toBeNull();
    expect(
        saveButtons.every((button) => !(button as HTMLButtonElement).disabled),
    ).toBe(true);
});

it('shows the worker safe error and keeps Save disabled when a Word preview fails', async () => {
    vi.useFakeTimers();
    let pollCount = 0;
    const fetchMock = wordFetchMock(async () => {
        const payload = pollCount++ === 0
            ? { status: 'rendering' }
            : { status: 'failed', safe_error: 'document_conversion_failed' };
        return new Response(JSON.stringify(payload), { status: 200 });
    });
    vi.stubGlobal('fetch', fetchMock);
    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    await vi.advanceTimersByTimeAsync(1200);
    await tick();

    expect(
        view.container.querySelector('[role="alert"]')?.textContent,
    ).toContain('document_conversion_failed');
    expect(
        view
            .getAllByRole('button', { name: 'Save changes' })
            .every((button) => (button as HTMLButtonElement).disabled),
    ).toBe(true);
});

it('stops Word preview polling and exposes Retry after an HTTP 500 status error', async () => {
    vi.useFakeTimers();
    let statusRequestCount = 0;
    const fetchMock = wordFetchMock(async () => {
        statusRequestCount++;
        return statusRequestCount === 1
            ? new Response(JSON.stringify({ status: 'rendering' }), { status: 200 })
            : new Response(JSON.stringify({}), { status: 500 });
    });
    vi.stubGlobal('fetch', fetchMock);
    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    await vi.advanceTimersByTimeAsync(1200);
    await tick();

    expect(view.container.querySelector('[role="alert"] p')?.textContent).toBe(
        'Preview status request failed (500). Retry to start a new preview.',
    );
    expect(view.getByRole('button', { name: 'Retry preview' })).toBeTruthy();
    expect(
        view
            .getAllByRole('button', { name: 'Save changes' })
            .every((button) => (button as HTMLButtonElement).disabled),
    ).toBe(true);
    expect(
        view.container.querySelector('iframe[title="Template PDF preview"]'),
    ).toBeNull();

    const statusRequestCountAtFailure = fetchMock.mock.calls.filter(([input]) =>
        String(input).includes('/printing/jobs/word-preview-job'),
    ).length;
    expect(statusRequestCountAtFailure).toBe(2);
    await vi.advanceTimersByTimeAsync(5000);
    expect(
        fetchMock.mock.calls.filter(([input]) =>
            String(input).includes('/printing/jobs/word-preview-job'),
        ),
    ).toHaveLength(statusRequestCountAtFailure);
});

it('stops Word status requests at the overall preview deadline', async () => {
    vi.useFakeTimers();
    const fetchMock = wordFetchMock(async () =>
        new Response(JSON.stringify({ status: 'rendering' }), { status: 200 }),
    );
    vi.stubGlobal('fetch', fetchMock);
    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);

    await vi.advanceTimersByTimeAsync(120000);
    await tick();

    const statusRequestCount = fetchMock.mock.calls.filter(([input]) =>
        String(input).includes('/printing/jobs/word-preview-job'),
    ).length;
    expect(statusRequestCount).toBeGreaterThan(0);
    expect(
        view.container.querySelector('[role="alert"]')?.textContent,
    ).toContain('Preview generation timed out.');
    await vi.advanceTimersByTimeAsync(5000);
    expect(
        fetchMock.mock.calls.filter(([input]) =>
            String(input).includes('/printing/jobs/word-preview-job'),
        ),
    ).toHaveLength(statusRequestCount);
});

it('fails a pending Word status request when its ten-second abort signal fires', async () => {
    vi.useFakeTimers();
    let receivedSignal: AbortSignal | undefined;
    const fetchMock = vi.fn(
        async (input: RequestInfo | URL, init?: RequestInit) => {
            if (String(input).includes('/printing/jobs/word-preview-job')) {
                const signal = init?.signal;
                if (!signal) {
                    throw new Error('Word status request must receive an abort signal.');
                }
                receivedSignal = signal;
                const pending = Promise.withResolvers<Response>();
                signal.addEventListener('abort', () => {
                    pending.reject(new DOMException('Aborted', 'AbortError'));
                });
                return await pending.promise;
            }
            return await wordFetchMock(async () =>
                new Response(JSON.stringify({ status: 'rendering' }), { status: 200 }),
            )(input, init);
        },
    );
    vi.stubGlobal('fetch', fetchMock);
    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);

    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    await vi.advanceTimersByTimeAsync(10000);
    await tick();

    expect(receivedSignal?.aborted).toBe(true);
    expect(
        view.container.querySelector('[role="alert"]')?.textContent,
    ).toContain('Preview status request timed out.');
    expect(
        view
            .getAllByRole('button', { name: 'Save changes' })
            .every((button) => (button as HTMLButtonElement).disabled),
    ).toBe(true);
});

it.each([null, {}, { status: 'unexpected' }])(
    'fails closed for malformed or unknown Word job statuses (%o)',
    async (status) => {
        vi.useFakeTimers();
        const fetchMock = wordFetchMock(async () =>
            new Response(JSON.stringify(status), { status: 200 }),
        );
        vi.stubGlobal('fetch', fetchMock);
        const view = render(ResultSheetTemplateEditor, {
            props: wordTemplateProps(),
        });
        await advanceWordEditorToPreview(view);
        await vi.advanceTimersByTimeAsync(1200);
        await tick();

        expect(
            view.container.querySelector('[role="alert"]')?.textContent,
        ).toContain('Preview status was not recognized.');
        expect(
            view
                .getAllByRole('button', { name: 'Save changes' })
                .every((button) => (button as HTMLButtonElement).disabled),
        ).toBe(true);
        expect(
            fetchMock.mock.calls.filter(([input]) =>
                String(input).includes('/printing/jobs/word-preview-job'),
            ),
        ).toHaveLength(1);
    },
);

it('ignores a late Word status response after invalidation and a replacement preview', async () => {
    vi.useFakeTimers();
    let resolveOldStatus:
        | ((value: { ok: boolean; json: () => Promise<unknown> }) => void)
        | undefined;
    let previewRuns = 0;
    const fetchMock = vi.fn(
        async (input: RequestInfo | URL, init?: RequestInit) => {
            const url = String(input);
            if (url.endsWith('/preview')) {
                previewRuns += 1;
                const jobId = `word-preview-job-${previewRuns}`;
                return {
                    ok: true,
                    json: async () => ({
                        preview_job_id: jobId,
                        preview_url: `/printing/jobs/${jobId}/download`,
                    }),
                };
            }
            if (url.endsWith('/validate-document')) {
                return {
                    ok: true,
                    json: async () => wordTemplateProps().documentAnalysis,
                };
            }
            if (url.includes('/printing/jobs/word-preview-job-1')) {
                const oldStatus = Promise.withResolvers<{
                    ok: boolean;
                    json: () => Promise<unknown>;
                }>();
                resolveOldStatus = oldStatus.resolve;
                (init?.signal as AbortSignal).addEventListener('abort', () => {
                    // The server can settle an already-dispatched request after abort.
                });
                return await oldStatus.promise;
            }
            if (url.includes('/printing/jobs/word-preview-job-2')) {
                return { ok: true, json: async () => ({ status: 'ready' }) };
            }
            return {
                ok: true,
                json: async () => ({ draft: { id: 1, lock_version: 1 } }),
            };
        },
    );
    vi.stubGlobal('fetch', fetchMock);
    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);
    await vi.advanceTimersByTimeAsync(1200);
    await tick();

    await fireEvent.click(
        within(
            view.container.querySelector(
                '[data-result-sheet-mobile-workflow]',
            )!,
        ).getByRole('button', { name: 'Previous workflow stage' }),
    );
    await tick();
    await tick();
    const wordFile = new File(['docx fixture'], 'updated-template.docx', {
        type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    });
    await fireEvent.change(
        view.container.querySelector('input[type="file"]')!,
        {
            target: { files: [wordFile] },
        },
    );
    await tick();
    await tick();
    await fireEvent.click(
        within(
            view.container.querySelector(
                '[data-result-sheet-mobile-workflow]',
            )!,
        ).getByRole('button', { name: 'Continue to Preview' }),
    );
    await tick();
    await tick();
    await vi.advanceTimersByTimeAsync(50);
    await tick();
    await vi.advanceTimersByTimeAsync(1200);
    await tick();

    expect(
        view.container.querySelector(
            'iframe[src*="word-preview-job-2/download"]',
        ),
    ).not.toBeNull();
    resolveOldStatus?.({
        ok: true,
        json: async () => ({ status: 'failed', safe_error: 'stale failure' }),
    });
    await tick();
    await tick();

    expect(view.container.querySelector('[role="alert"]')).toBeNull();
    expect(
        view.container.querySelector(
            'iframe[src*="word-preview-job-2/download"]',
        ),
    ).not.toBeNull();
    expect(
        view
            .getAllByRole('button', { name: 'Save changes' })
            .every((button) => !(button as HTMLButtonElement).disabled),
    ).toBe(true);
});

it('does not render a late Word job response after the editor unmounts', async () => {
    vi.useFakeTimers();
    let resolveStatus: ((response: Response) => void) | undefined;
    const fetchMock = wordFetchMock(() => {
        const pending = Promise.withResolvers<Response>();
        resolveStatus = pending.resolve;
        return pending.promise;
    });
    vi.stubGlobal('fetch', fetchMock);
    const view = render(ResultSheetTemplateEditor, {
        props: wordTemplateProps(),
    });
    await advanceWordEditorToPreview(view);
    await vi.advanceTimersByTimeAsync(1200);
    await tick();
    view.unmount();
    resolveStatus?.(new Response(
        JSON.stringify({ status: 'failed', safe_error: 'late failure' }),
        { status: 200 },
    ));
    await tick();
    await tick();

    expect(view.container.querySelector('[role="alert"]')).toBeNull();
    expect(view.container.querySelector('iframe')).toBeNull();
});

it('renders title precedence reactively, with explicit title overriding its surface', async () => {
    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            surface: {
                title: 'Passing Report',
                surface_key: 'passing_report',
            },
        },
    });
    expect(view.getByText('Passing Report Studio').tagName).toBe('P');

    await view.rerender({
        mode: 'create',
        studioTitle: 'Custom Customizer',
        surface: {
            title: 'Passing Report',
            surface_key: 'passing_report',
        },
    });
    expect(view.getByText('Custom Customizer').tagName).toBe('P');
    view.unmount();

    const viewWithBasePath = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            basePath: '/setup/report-templates/passing_report',
        },
    });
    expect(
        viewWithBasePath.getByRole('heading', {
            name: 'Document Templating Studio',
        }).tagName,
    ).toBe('H1');
    viewWithBasePath.unmount();

    const defaultView = render(ResultSheetTemplateEditor, {
        props: { mode: 'create' },
    });
    expect(defaultView.getByText('Result Sheet Studio').tagName).toBe('P');
    defaultView.unmount();
});

it('restores a resumed Word draft at stage 3 to Upload with a truthful reselect warning', () => {
    const { container } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Resumed Word Template', mode: 'docx' },
            draft: {
                id: 99,
                stage: 3,
                lock_version: 1,
                source_template_id: null,
                state: {
                    name: 'Resumed Word Template',
                    mode: 'docx',
                    source_kind: 'docx',
                    paper_size: 'a4',
                    orientation: 'portrait',
                    logical_unit: 'full',
                    content: '',
                    watermark_text: '',
                    is_active: false,
                },
            },
        },
    });

    expect(
        container.querySelector('[data-result-sheet-stage="word-upload"]'),
    ).not.toBeNull();
    expect(
        container.querySelector('[data-result-sheet-stage="word-preview"]'),
    ).toBeNull();

    expect(get(toasts)).toEqual(
        expect.arrayContaining([
            expect.objectContaining({
                message:
                    'Draft restored. Select the Word / ODT file again before analysis or preview.',
                type: 'warning',
            }),
        ]),
    );
});

it('resets local state without navigating when Start over is confirmed', async () => {
    const visitSpy = vi.spyOn(router, 'visit').mockImplementation(() => {});
    vi.spyOn(window, 'confirm').mockReturnValue(true);
    const fetchMock = vi.fn(async (input: RequestInfo | URL) => ({
        ok: true,
        json: async () => ({}),
    }));
    vi.stubGlobal('fetch', fetchMock);

    const builderDocument = {
        schema_version: '1.0.0',
        page: { paper_size: 'a4', orientation: 'portrait', margin_mm: 12 },
        components: [],
    };

    const { container, getByLabelText } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'To Be Reset', mode: 'html' },
            draft: {
                id: 77,
                stage: 2,
                lock_version: 1,
                source_template_id: null,
                state: { name: 'To Be Reset', mode: 'html' },
            },
            builderDefaults: builderDocument,
        },
    });
    const draftActions = container.querySelector(
        '[data-result-sheet-draft-actions]',
    );
    expect(draftActions).not.toBeNull();
    const startOverButton = within(draftActions as HTMLElement).getByRole(
        'button',
        { name: 'Start over' },
    );
    await fireEvent.click(startOverButton);
    await tick();

    expect(fetchMock).toHaveBeenCalledWith(
        expect.stringContaining('/setup/result-templates/drafts/77'),
        expect.objectContaining({ method: 'DELETE' }),
    );
    expect(visitSpy).not.toHaveBeenCalled();
    expect((getByLabelText('Template Name') as HTMLInputElement).value).toBe(
        '',
    );
});

it('restores a stage-1 Word draft to Copy with a truthful reselect warning', () => {
    const { container } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Stage 1 Word Draft', mode: 'docx' },
            draft: {
                id: 98,
                stage: 1,
                lock_version: 1,
                source_template_id: null,
                state: {
                    name: 'Stage 1 Word Draft',
                    mode: 'docx',
                    source_kind: 'docx',
                    paper_size: 'a4',
                    orientation: 'portrait',
                    logical_unit: 'full',
                    content: '',
                    watermark_text: '',
                    is_active: false,
                },
            },
        },
    });

    expect(
        container.querySelector('[data-result-sheet-stage="word-copy"]'),
    ).not.toBeNull();
    expect(
        container.querySelector('[data-result-sheet-stage="word-upload"]'),
    ).toBeNull();
    expect(get(toasts)).toEqual(
        expect.arrayContaining([
            expect.objectContaining({
                message:
                    'Draft restored. Select the Word / ODT file again before analysis or preview.',
                type: 'warning',
            }),
        ]),
    );
});

it('does not mark default create state as unsaved before an edit', () => {
    const builderDefaults = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [],
    };

    const { container } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: {},
            builderDefaults,
            builderCatalog: {},
        },
    });

    expect(
        container
            .querySelector('[data-result-sheet-save-state]')
            ?.textContent?.trim(),
    ).toBe('Draft');
});
it('uses a warning toast instead of an inline alert when Setup blocks an empty template name', async () => {
    const builderDefaults = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [],
    };

    const { container, getByRole, queryByText } = render(
        ResultSheetTemplateEditor,
        {
            props: {
                mode: 'create',
                template: {},
                builderDefaults,
                builderCatalog: {},
            },
        },
    );

    const message = 'Enter a template name in Setup before proceeding.';
    await fireEvent.click(getByRole('button', { name: /Continue to Design/ }));
    await tick();

    expect(get(toasts)).toEqual(
        expect.arrayContaining([
            expect.objectContaining({ message, type: 'warning' }),
        ]),
    );
    expect(container.querySelector('[role="alert"]')).toBeNull();
    expect(queryByText(message)).toBeNull();
    expect(
        container.querySelector('[data-result-sheet-stage="setup"]'),
    ).not.toBeNull();
});

it('reports pending and saved states during automatic draft saving', async () => {
    vi.useFakeTimers();
    const builderDefaults = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [],
    };

    const { container, getByLabelText } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: {},
            builderDefaults,
            builderCatalog: {},
        },
    });

    await fireEvent.input(getByLabelText('Template Name'), {
        target: { value: 'Autosaved template' },
    });
    expect(
        container
            .querySelector('[data-result-sheet-save-state]')
            ?.textContent?.trim(),
    ).toBe('Changes pending…');

    await vi.advanceTimersByTimeAsync(300);
    await tick();

    expect(
        container
            .querySelector('[data-result-sheet-save-state]')
            ?.textContent?.trim(),
    ).toBe('Draft saved');
    expect(window.location.search).toBe('?draft=1');
});

it('persists the current stage before leaving Setup', async () => {
    const fetchMock = vi.fn(async (_input: RequestInfo | URL, _init?: RequestInit) => new Response(
        JSON.stringify({ draft: { id: 7, lock_version: 2 } }),
        { status: 200 },
    ));
    vi.stubGlobal('fetch', fetchMock);

    const builderDocument = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [
            {
                id: 'header-1',
                type: 'header',
                x: 10,
                y: 10,
                w: 160,
                h: 24,
                locked: false,
                props: { title: 'State University' },
            },
        ],
    };

    const { getByRole } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: {
                name: 'Persist stage test',
                mode: 'html',
                builder_json: builderDocument,
            },
            builderDefaults: builderDocument,
            builderCatalog: {
                header: { label: 'Header', description: 'Institution header' },
            },
        },
    });

    await fireEvent.click(getByRole('button', { name: /Continue to Design/ }));
    await tick();
    await tick();

    const [input, init] = fetchMock.mock.calls[0];
    const body = JSON.parse(String(init?.body));
    expect(input).toBe('/setup/result-templates/drafts');
    expect(body.stage).toBe(2);
    expect(body.state.name).toBe('Persist stage test');
    expect(window.location.search).toBe('?draft=7');
    expect(
        document
            .querySelector('[data-result-sheet-save-state]')
            ?.textContent?.trim(),
    ).toBe('Draft saved');
});

it('debounces PDF preview generation after a Studio change', async () => {
    vi.useFakeTimers();
    const fetchMock = vi.fn(async (input: RequestInfo | URL) => ({
        ok: true,
        json: async () =>
            String(input).includes('/drafts')
                ? { draft: { id: 41, lock_version: 2 } }
                : { pdf_base64: 'cGRm' },
    }));
    vi.stubGlobal('fetch', fetchMock);

    const builderDocument = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [
            {
                id: 'header-1',
                type: 'header',
                x: 10,
                y: 10,
                w: 160,
                h: 24,
                locked: false,
                props: { title: 'State University' },
            },
        ],
    };
    const builderCatalog = {
        header: { label: 'Header', description: 'Institution header' },
    };
    const { container, getByRole } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: {
                name: 'Debounce Test',
                mode: 'html',
                builder_json: builderDocument,
            },
            builderDefaults: builderDocument,
            builderCatalog,
        },
    });

    await fireEvent.click(getByRole('button', { name: /Continue to Design/ }));
    const component = container.querySelector(
        '[data-result-sheet-component="header-1"]',
    );
    const editorSurface = container.querySelector('[data-editor-surface]');
    expect(component).not.toBeNull();
    await fireEvent.pointerDown(component as HTMLElement, { button: 0 });
    await fireEvent.keyDown(editorSurface as HTMLElement, {
        key: 'ArrowRight',
    });
    await fireEvent.keyDown(editorSurface as HTMLElement, {
        key: 'ArrowRight',
    });
    await tick();

    const previewCalls = () =>
        fetchMock.mock.calls.filter(([input]) =>
            String(input).includes('/preview'),
        );

    expect(previewCalls()).toHaveLength(0);
    vi.advanceTimersByTime(399);
    await tick();
    expect(previewCalls()).toHaveLength(0);

    vi.advanceTimersByTime(1);
    await tick();
    expect(previewCalls()).toHaveLength(1);
});
it('restores the persisted design stage after a page reload', async () => {
    const builderDocument = {
        schema_version: '1.0.0',
        page: {
            paper_size: 'a4',
            orientation: 'portrait',
            width_mm: 210,
            height_mm: 297,
            margin_mm: 12,
        },
        components: [
            {
                id: 'header-1',
                type: 'header',
                x: 10,
                y: 10,
                w: 160,
                h: 24,
                locked: false,
                props: { title: 'State University' },
            },
        ],
    };

    const { container } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Resumable template', mode: 'html' },
            draft: {
                id: 41,
                stage: 2,
                lock_version: 3,
                source_template_id: null,
                state: {
                    name: 'Resumable template',
                    mode: 'html',
                    source_kind: 'builder',
                    paper_size: 'a4',
                    orientation: 'portrait',
                    logical_unit: 'full',
                    content: '',
                    builder_json: builderDocument,
                    watermark_text: '',
                    is_active: false,
                },
            },
            builderDefaults: builderDocument,
            builderCatalog: {
                header: { label: 'Header', description: 'Institution header' },
            },
        },
    });
    expect(
        container.querySelector('[data-result-sheet-stage="design"]'),
    ).not.toBeNull();
    expect(
        container.querySelector('[data-result-sheet-stage="setup"]'),
    ).toBeNull();
});

it('restores Verify and regenerates a stale preview after a page reload', async () => {
    vi.useFakeTimers();
    const fetchMock = vi.fn(async (_input: RequestInfo | URL, _init?: RequestInit) => new Response(
        JSON.stringify({ pdf_base64: 'cGRm' }),
        { status: 200 },
    ));
    vi.stubGlobal('fetch', fetchMock);

    const builderDocument = {
        schema_version: '1.0.0',
        page: { paper_size: 'a4', orientation: 'portrait', margin_mm: 12 },
        components: [
            {
                id: 'header-1',
                type: 'header',
                x: 10,
                y: 10,
                w: 160,
                h: 24,
                props: { title: 'State University' },
            },
        ],
    };

    const { container } = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            template: { name: 'Verify template', mode: 'html' },
            draft: {
                id: 42,
                stage: 3,
                lock_version: 4,
                source_template_id: null,
                state: {
                    name: 'Verify template',
                    mode: 'html',
                    source_kind: 'builder',
                    paper_size: 'a4',
                    orientation: 'portrait',
                    logical_unit: 'full',
                    content: '',
                    builder_json: builderDocument,
                    watermark_text: '',
                    is_active: false,
                },
            },
            builderDefaults: builderDocument,
        },
    });

    expect(
        container.querySelector('[data-result-sheet-stage="verify"]'),
    ).not.toBeNull();
    expect(
        container.querySelector('[data-result-sheet-stage="setup"]'),
    ).toBeNull();

    vi.advanceTimersByTime(400);
    await tick();

    expect(
        fetchMock.mock.calls.filter(([input]) =>
            String(input).includes('/preview'),
        ),
    ).toHaveLength(1);
});

it('invalidates completed PDF proof when permitted information selection changes', async () => {
    vi.useFakeTimers();
    const requests: FormData[] = [];
    const secondPreview = Promise.withResolvers<unknown>();
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        if (String(input).endsWith('/preview')) {
            requests.push(init?.body as FormData);
            if (requests.length === 2) return secondPreview.promise;
            return { ok: true, json: async () => ({ pdf_base64: btoa('%PDF-initial') }) };
        }
        return { ok: true, json: async () => ({ draft: { id: 99, lock_version: 2 } }) };
    }));
    const builder = {
        schema_version: 1, layout_paradigm: 'flow',
        page: { paper_size: 'a4', orientation: 'portrait', width_mm: 210, height_mm: 297, margin_mm: 12 },
        components: [{ id: 'text-1', type: 'text', x: 0, y: 0, w: 186, h: 20, props: { text: 'Static notice' } }],
    };
    const view = render(ResultSheetTemplateEditor, { props: {
        mode: 'create',
        basePath: '/setup/document-templates/custom_document',
        surface: { surface_key: 'custom_document', title: 'Office document' },
        draft: { id: 99, stage: 4, lock_version: 1, state: {
            name: 'Static notice', mode: 'html', stage_id: 'verify', source_kind: 'builder',
            builder_json: builder, field_selection_explicit: true, field_policy_version: 2, selected_leaves: [],
        } },
        builderDefaults: builder,
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        fieldPolicy: { allowed_leaves: ['applicant_name'], allowed_grains: ['student'], default_grain: 'student', office_key: 'registrar', field_policy_version: 2 },
        masterDataCatalog: { schema_version: 2, branches: [{ id: 'institution_metadata', label: 'Identity', leaves: [{ id: 'applicant_name', label: 'Applicant name', kind: 'field' }] }] },
    } });
    await vi.advanceTimersByTimeAsync(400);
    await tick(); await tick();
    expect(view.container.querySelector('iframe[title="Template PDF preview"]')).not.toBeNull();
    const workflow = within(view.container.querySelector('[data-result-sheet-workflow]') as HTMLElement);
    await fireEvent.click(workflow.getByRole('button', { name: '2. Information' }));
    await tick(); await tick();
    await fireEvent.click(view.getByRole('checkbox', { name: 'Allow Applicant name in this template' }));
    await fireEvent.click(view.getByRole('button', { name: 'Continue to Build' }));
    await tick(); await tick();
    await fireEvent.click(view.getAllByRole('button', { name: 'Continue to Check output' }).at(-1)!);
    await tick(); await tick();
    expect(requests).toHaveLength(2);
    expect(JSON.parse(String(requests[1].get('selected_leaves')))).toEqual(['applicant_name']);
    expect(view.container.querySelector('iframe[title="Template PDF preview"]')).toBeNull();
    secondPreview.resolve({ ok: true, json: async () => ({ pdf_base64: btoa('%PDF-current') }) });
    await vi.advanceTimersByTimeAsync(0);
    await tick(); await tick();
    expect(view.container.querySelector('iframe[title="Template PDF preview"]')).not.toBeNull();
});
it('Guidance prepared pack presets select Release Day Roster and Release & Advising Slip fields', async () => {
    const leaves = [
        'institution_name', 'academic_cycle_name', 'generated_at', 'prepared_by_name',
        'release_session_code', 'release_date', 'release_time_window', 'release_room_name',
        'consultation_or_placement_roster', 'reference_code', 'applicant_name', 'program_code',
        'release_appointment_status', 'consultation_decision', 'counselor_name',
        'endorsed_program_name', 'result_readiness_status', 'result_issued_status', 'result_issued_at',
    ];
    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'create',
            basePath: '/setup/document-templates/custom_document',
            surface: { surface_key: 'custom_document', title: 'Custom Office Documents' },
            template: { name: 'Guidance Release Pack', mode: 'html' },
            fieldPolicy: {
                allowed_leaves: leaves,
                allowed_grains: ['student', 'session'],
                default_grain: 'student',
                office_key: 'guidance',
                field_policy_version: 2,
                mandatory_leaves: [],
            },
            masterDataCatalog: {
                schema_version: 2,
                branches: [{
                    id: 'release_day',
                    label: 'Release Day',
                    leaves: leaves.map((id) => ({ id, label: id, kind: 'field' })),
                }],
            },
            builderDefaults: { schema_version: '1.0.0', page: { paper_size: 'a4', orientation: 'portrait', margin_mm: 12 }, components: [] },
        },
    });
    await fireEvent.click(view.getByRole('button', { name: 'Continue to Information' }));
    await tick();
    await tick();
    const workflow = within(view.container.querySelector('[data-result-sheet-workflow]') as HTMLElement);
    await fireEvent.click(workflow.getByRole('button', { name: '2. Information' }));
    await tick();
    await tick();
    const stage = view.container.querySelector('[data-result-sheet-stage="information"]') as HTMLElement;
    const information = within(stage);
    await fireEvent.click(information.getByRole('button', { name: 'Release Day Roster' }));
    await tick();
    expect((information.getByRole('checkbox', { name: /consultation_or_placement_roster/i }) as HTMLInputElement).checked).toBe(true);
    expect((information.getByRole('checkbox', { name: /release_session_code/i }) as HTMLInputElement).checked).toBe(true);
    expect((information.getByRole('button', { name: /Session Roster/ }) as HTMLButtonElement).getAttribute('aria-pressed')).toBe('true');
    await fireEvent.click(information.getByRole('button', { name: 'Release & Advising Slip' }));
    await tick();
    expect((information.getByRole('checkbox', { name: /release_appointment_status/i }) as HTMLInputElement).checked).toBe(true);
    expect((information.getByRole('checkbox', { name: /result_issued_status/i }) as HTMLInputElement).checked).toBe(true);
    expect((information.getByRole('button', { name: /Individual Slip/ }) as HTMLButtonElement).getAttribute('aria-pressed')).toBe('true');
});

it('PrintDocumentsSlot disables printing and displays reason when session is not published', () => {
    Object.assign(page, {
        url: '/consultation/sessions/1',
        props: {
            mounted_document_slots: {
                consultation_session_show: [{ id: 1, name: 'Release Day Roster', grain: 'session' }],
            },
        },
    });
    const reason = 'Publish the Release Day session schedule before printing official rosters.';
    const view = render(PrintDocumentsSlot, {
        props: {
            slotKey: 'consultation_session_show',
            disabled: true,
            disabledReason: reason,
        },
    });
    expect((view.getByRole('button', { name: 'Release Day Roster' }) as HTMLButtonElement).disabled).toBe(true);
    expect(view.getByRole('status').textContent).toBe(reason);
});
it('shows only the approved filename tokens on the ICAT student template builder', async () => {
    const defaultPattern = '{{application_number}} - ICAT Application Form';
    const icatProps = {
        mode: 'create',
        basePath: '/setup/report-templates/icat_application_form',
        surface: { surface_key: 'icat_application_form', title: 'ICAT Form 1a / 1b' },
        activePack: { grain: 'student', default_mounted_slots: [] },
        fieldPolicy: {
            default_grain: 'student',
            allowed_grains: ['student'],
            field_policy_version: 2,
            allowed_leaves: [],
            default_selected_leaves: [],
            mandatory_leaves: [],
        },
        downloadFilenameDefault: defaultPattern,
        downloadFilenameTokens: [
            { name: 'application_number', label: 'Application Number', optional: false },
            { name: 'applicant_name', label: 'Applicant Name', optional: true },
        ],
    };
    const icatView = render(ResultSheetTemplateEditor, { props: icatProps });
    const filenameInput = icatView.getByLabelText('PDF filename pattern') as HTMLInputElement;

    expect(filenameInput.value).toBe(defaultPattern);
    expect(icatView.getByText(/Applicant names may appear in device download history/)).toBeTruthy();
    expect(icatView.getAllByRole('button', { name: /^Insert / })).toHaveLength(2);
    await fireEvent.click(icatView.getByRole('button', { name: 'Insert Applicant Name' }));
    await tick();
    expect(filenameInput.value).toContain('{{applicant_name}}');

    cleanup();
    const otherSurfaceView = render(ResultSheetTemplateEditor, {
        props: {
            ...icatProps,
            basePath: '/setup/report-templates/passing_report',
            surface: { surface_key: 'passing_report', title: 'Passing Report' },
            downloadFilenameDefault: null,
            downloadFilenameTokens: [],
        },
    });

    expect(otherSurfaceView.queryByLabelText('PDF filename pattern')).toBeNull();
});
it('persists and restores the ICAT filename pattern through the template draft', async () => {
    vi.useFakeTimers();
    const pattern = '{{application_number}} - {{applicant_name}} - ICAT Form 1a';
    const props = {
        mode: 'create',
        basePath: '/setup/report-templates/icat_application_form',
        surface: { surface_key: 'icat_application_form', title: 'ICAT Form 1a / 1b' },
        activePack: { grain: 'student', default_mounted_slots: [] },
        fieldPolicy: {
            default_grain: 'student',
            allowed_grains: ['student'],
            field_policy_version: 2,
            allowed_leaves: [],
            default_selected_leaves: [],
            mandatory_leaves: [],
        },
        downloadFilenameDefault: '{{application_number}} - ICAT Application Form',
        downloadFilenameTokens: [
            { name: 'application_number', label: 'Application Number', optional: false },
            { name: 'applicant_name', label: 'Applicant Name', optional: true },
        ],
    };
    const view = render(ResultSheetTemplateEditor, { props });
    const filenameInput = view.getByLabelText('PDF filename pattern');

    await fireEvent.input(filenameInput, { target: { value: pattern } });
    await vi.advanceTimersByTimeAsync(350);
    await tick();

    const draftRequest = vi.mocked(fetch).mock.calls.find(([url]) => String(url).endsWith('/drafts'));
    expect(draftRequest).toBeTruthy();
    const draftPayload = JSON.parse(String(draftRequest?.[1]?.body ?? '{}'));
    expect(draftPayload.state.download_filename_template).toBe(pattern);

    cleanup();
    const restored = render(ResultSheetTemplateEditor, {
        props: {
            ...props,
            draft: {
                id: 'icat-filename-draft',
                stage_id: 'setup',
                lock_version: 2,
                state: {
                    name: 'ICAT Form Draft',
                    mode: 'html',
                    grain: 'student',
                    selected_leaves: [],
                    field_selection_explicit: true,
                    field_policy_version: 2,
                    download_filename_template: pattern,
                },
            },
        },
    });

    expect((restored.getByLabelText('PDF filename pattern') as HTMLInputElement).value).toBe(pattern);
});
it('shows the filename pattern on the ICAT Word Basics edit screen', () => {
    const pattern = '{{application_number}} - {{applicant_name}} - ICAT Form 1a';
    const view = render(ResultSheetTemplateEditor, {
        props: {
            mode: 'edit',
            basePath: '/setup/report-templates/icat_application_form',
            surface: { surface_key: 'icat_application_form', title: 'ICAT Form 1a / 1b' },
            template: {
                id: 16,
                name: 'Official ICAT Application Form',
                mode: 'docx',
                source_kind: 'docx',
                grain: 'student',
                download_filename_template: pattern,
                document_path: 'report-templates/icat_application_form/official.docx',
            },
            activePack: { grain: 'student', default_mounted_slots: [] },
            fieldPolicy: {
                default_grain: 'student',
                allowed_grains: ['student'],
                field_policy_version: 2,
                allowed_leaves: [],
                default_selected_leaves: [],
                mandatory_leaves: [],
            },
            downloadFilenameDefault: '{{application_number}} - ICAT Application Form',
            downloadFilenameTokens: [
                { name: 'application_number', label: 'Application Number', optional: false },
                { name: 'applicant_name', label: 'Applicant Name', optional: true },
            ],
        },
    });

    expect(view.getByTestId('icat-download-filename-settings')).toBeTruthy();
    expect((view.getByTestId('download-filename-pattern-input') as HTMLInputElement).value).toBe(pattern);
});
