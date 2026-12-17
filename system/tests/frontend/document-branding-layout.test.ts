// @vitest-environment jsdom
import { cleanup, fireEvent, render } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import ResultSheetStudio from '../../resources/js/Components/ResultSheet/ResultSheetStudio.svelte';
import { canBrandComponent, documentBrandingLayout, moveDocumentBranding, reorderDocumentFlow } from '../../resources/js/lib/documentBrandingLayout';

type Component = {
    id: string; type: string; placement: string; x: number; y: number; w: number; h: number; locked: boolean;
    props: Record<string, unknown>; branding_group?: string;
};
type DocumentFixture = {
    schema_version: number;
    branding_layout_version: number | undefined;
    layout_paradigm: 'flow';
    page: {
        paper_size: string;
        orientation: string;
        width_mm: number;
        height_mm: number;
        margin_mm: number;
    };
    components: Component[];
};
type BrandingChange = (next: DocumentFixture) => void;
function component(id: string, placement = 'body', w = 30, h = 10): Component {
    return { id, type: 'text', placement, x: 0, y: 0, w, h, locked: false, props: { text: id } };
}
function document(components: Component[] = [component('letterhead')]): DocumentFixture {
    return {
        schema_version: 1,
        branding_layout_version: 1,
        layout_paradigm: 'flow',
        page: { paper_size: 'a4', orientation: 'portrait', width_mm: 210, height_mm: 297, margin_mm: 12 },
        components,
    };
}
beforeEach(() => {
    vi.stubGlobal('ResizeObserver', class { observe() {} unobserve() {} disconnect() {} });
});
afterEach(() => { cleanup(); vi.restoreAllMocks(); vi.unstubAllGlobals(); });
async function selectComponent(
    view: { container: HTMLElement },
    id: string,
    additive = false,
): Promise<void> {
    const component = view.container.querySelector(
        `[data-result-sheet-component="${id}"]`,
    );
    if (!(component instanceof HTMLElement)) {
        throw new Error(`Missing document component ${id}`);
    }
    await fireEvent.pointerDown(component, {
        button: 0,
        pointerId: 42,
        clientX: 20,
        clientY: 20,
        shiftKey: additive,
    });
    await fireEvent.pointerUp(component, {
        button: 0,
        pointerId: 42,
        clientX: 20,
        clientY: 20,
    });
    await tick();
}


it('reserves four independent regions and keeps stacked branding away from the flowing body', () => {
    const layout = documentBrandingLayout(document([
        component('header1', 'header', 100, 15), component('header2', 'header', 100, 5),
        component('footer', 'footer', 100, 10), component('left', 'left_sidebar', 20, 50),
        component('right', 'right_sidebar', 15, 60), component('body', 'body', 186, 30),
    ]));
    expect(layout.errors).toEqual([]);
    expect(layout.body).toEqual({ x: 24, y: 28, w: 143, h: 231 });
    expect(layout.positions.header2.y).toBe(19);
    expect(layout.positions.right.x).toBe(171);
    expect(layout.positions.body).toMatchObject({ x: 24, y: 28, w: 143 });
    expect(layout.positions.footer.y).toBe(263);
});

it('moves instances as one undoable group without cloning or erasing content', () => {
    const source = document([component('logo'), component('motto')]);
    const movedResult = moveDocumentBranding(source, ['logo', 'motto'], 'header');
    const moved = movedResult.document;
    if (moved === undefined) {
        throw new Error(movedResult.error ?? 'The valid branding move was rejected.');
    }
    expect(moved.components.map((item) => item.id)).toEqual(['logo', 'motto']);
    expect(moved.components.every((item) => item.placement === 'header')).toBe(true);
    expect(moved.components[0].branding_group).toBe(moved.components[1].branding_group);
    const bodyResult = moveDocumentBranding(moved, ['logo', 'motto'], 'body');
    const body = bodyResult.document;
    if (body === undefined) {
        throw new Error(bodyResult.error ?? 'The valid return to body was rejected.');
    }
    expect(body.components.map((item) => item.props?.text)).toEqual(['logo', 'motto']);
    expect(source.components.every((item) => item.placement === 'body')).toBe(true);
});

it('rejects a move that exhausts body space and retains the original placement', () => {
    const source = document([component('left', 'left_sidebar', 80), component('right', 'body', 90)]);
    const result = moveDocumentBranding(source, ['right'], 'right_sidebar');
    expect(result.error).toContain('20 mm');
    expect(result.document).toBeUndefined();
    expect(source.components[1].placement).toBe('body');
});

it('rejects tables, live macros and locked components as branding', () => {
    for (const item of [
        { ...component('table'), type: 'data_table' },
        { ...component('live'), props: { text: '{{applicant_name}}' } },
        { ...component('locked'), locked: true },
    ]) {
        expect(moveDocumentBranding(document([item]), [item.id], 'header').document).toBeUndefined();
    }
});

it('allows only static built-in header and footer components as stationery', () => {
    expect(canBrandComponent({ type: 'header', props: { title: 'Letterhead', subtitle: 'Registrar' } })).toBe(true);
    expect(canBrandComponent({ type: 'footer', props: { text: 'Page support contact' } })).toBe(true);
    expect(canBrandComponent({ type: 'header', props: { title: '{{institution_name}}', subtitle: 'Registrar' } })).toBe(false);
});

it('requires a verified immutable image asset before body or branding output', () => {
    const result = documentBrandingLayout(document([{ ...component('logo'), type: 'image', props: { src: 'https://remote.invalid/logo.png' } }]));
    expect(result.errors).toContain('Choose a verified private PNG or JPEG image before checking this document.');
    expect(canBrandComponent({ type: 'image', props: { asset_id: 'not-uuid', sha256: '0'.repeat(64), src: 'data:image/png;base64,AAAA' } })).toBe(false);
});

it('does not reinterpret legacy header coordinates or infer branding from a type name', () => {
    const source = { ...document([{ ...component('old'), type: 'header', x: 7, y: 14 }]), branding_layout_version: undefined };
    expect(documentBrandingLayout(source).positions).toEqual({});
    expect(source.components[0]).toMatchObject({ type: 'header', x: 7, y: 14, placement: 'body' });
});

it('offers one branding toggle and moves the same selected component through all regions and back', async () => {
    const changes = vi.fn<BrandingChange>();
    const view = render(ResultSheetStudio, {
        builderDocument: document(),
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
        onChange: changes,
    });
    await tick();
    await selectComponent(view, 'letterhead');
    const toggle = view.getByRole('checkbox', { name: 'Part of the template branding' }) as HTMLInputElement;
    expect(toggle.checked).toBe(false);
    await fireEvent.click(toggle);
    for (const region of ['footer', 'left_sidebar', 'right_sidebar', 'header']) {
        await fireEvent.change(view.getByRole('combobox', { name: 'Branding region' }), { target: { value: region } });
        await tick();
        expect(changes.mock.calls.at(-1)?.[0].components[0]).toMatchObject({ id: 'letterhead', placement: region });
    }
    await fireEvent.click(toggle);
    await tick();
    expect(view.queryByRole('combobox', { name: 'Branding region' })).toBeNull();
    expect(changes.mock.calls.at(-1)?.[0].components).toHaveLength(1);
    expect(changes.mock.calls.at(-1)?.[0].components[0]).toMatchObject({ id: 'letterhead', placement: 'body' });
    expect(view.getByText('Appears once in body reading order.')).toBeTruthy();
});

it('retains previous image and rejects stale completion after image selection changes', async () => {
    const pendingUpload = Promise.withResolvers<unknown>();
    const upload = vi.fn(() => pendingUpload.promise);
    const changes = vi.fn<BrandingChange>();
    const view = render(ResultSheetStudio, {
        builderDocument: document([{ ...component('logo'), type: 'image', props: { asset_id: 'original', src: '/images/original' } }]),
        builderCatalog: { image: { label: 'Image', description: 'Private image' } },
        allowDocumentBranding: true,
        reportDocumentImageAssets: [
            { asset_id: 'original', src: '/images/original', label: 'Original' },
            { asset_id: 'newer', src: '/images/newer', label: 'Newer' },
        ],
        onReportDocumentImageUpload: upload,
        onChange: changes,
    });
    await tick();
    await selectComponent(view, 'logo');
    await fireEvent.change(view.getByLabelText('Upload image for selected document component'), {
        target: { files: [new File(['image'], 'logo.png', { type: 'image/png' })] },
    });
    // Simulates a newer authoritative edit while a delayed upload completes.
    await view.rerender({ builderDocument: document([{ ...component('logo'), type: 'image', props: { asset_id: 'newer', src: '/images/newer' } }]) });
    pendingUpload.resolve({ asset_id: 'old-upload', src: '/images/old-upload', width: 100, height: 100 });
    await tick(); await tick();
    expect(view.container.querySelector('img')?.getAttribute('src')).toContain('/images/newer');
    expect(changes.mock.calls.some(([next]) => next.components[0]?.props.asset_id === 'old-upload')).toBe(false);
});

it('does not commit an uploaded image after the editor has been disposed', async () => {
    const upload = Promise.withResolvers<unknown>();
    const onChange = vi.fn<BrandingChange>();
    const view = render(ResultSheetStudio, {
        builderDocument: document([{ ...component('logo'), type: 'image' }]),
        builderCatalog: { image: { label: 'Image', description: 'Private image' } },
        allowDocumentBranding: true,
        onReportDocumentImageUpload: () => upload.promise,
        onChange,
    });
    await tick();
    await selectComponent(view, 'logo');
    await fireEvent.change(view.getByLabelText('Upload image for selected document component'), {
        target: { files: [new File(['image'], 'logo.png', { type: 'image/png' })] },
    });
    view.unmount();
    upload.resolve({ asset_id: 'discarded', src: '/image/discarded', width: 100, height: 100 });
    await tick(); await tick();
    expect(onChange).not.toHaveBeenCalled();
});

it('reorders entire groups across a neighboring group without splitting either composition', () => {
    const source = document([
        { ...component('A1', 'header'), branding_group: 'A' },
        { ...component('A2', 'header'), branding_group: 'A' },
        { ...component('B1', 'header'), branding_group: 'B' },
        { ...component('B2', 'header'), branding_group: 'B' },
    ]);
    const firstReorder = reorderDocumentFlow(source, ['A1'], 1);
    const firstDocument = firstReorder.document;
    if (firstDocument === undefined) {
        throw new Error(firstReorder.error ?? 'The valid reorder was rejected.');
    }
    expect(firstDocument.components.map((item) => item.id)).toEqual(['B1', 'B2', 'A1', 'A2']);
    const withThird = { ...source, components: [...source.components, { ...component('C1', 'header'), branding_group: 'C' }, { ...component('C2', 'header'), branding_group: 'C' }] };
    const secondReorder = reorderDocumentFlow(withThird, ['A1', 'B1'], 1);
    const secondDocument = secondReorder.document;
    if (secondDocument === undefined) {
        throw new Error(secondReorder.error ?? 'The valid group reorder was rejected.');
    }
    expect(secondDocument.components.map((item) => item.id)).toEqual(['C1', 'C2', 'A1', 'A2', 'B1', 'B2']);
});

it('gives duplicate branding its own group and leaves the source group in place', async () => {
    const onChange = vi.fn<BrandingChange>();
    const view = render(ResultSheetStudio, {
        builderDocument: document([
            { ...component('text-1', 'header'), branding_group: 'original' },
            { ...component('text-2', 'header'), branding_group: 'original' },
        ]),
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
        onChange,
    });
    await tick();
    await selectComponent(view, 'text-1');
    await selectComponent(view, 'text-2', true);
    await fireEvent.click(view.getByTitle('Duplicate selected (Ctrl+D)'));
    await tick();
    expect(view.queryByRole('button', { name: 'Align bottom' })).toBeNull();
    await fireEvent.change(view.getByRole('combobox', { name: 'Branding region' }), { target: { value: 'footer' } });
    await tick();
    const lastChange = onChange.mock.calls.at(-1);
    if (lastChange === undefined) {
        throw new Error('Branding duplicate emitted no document update.');
    }
    const updatedDocument = lastChange[0];
    expect(updatedDocument).toBeDefined();
    if (!updatedDocument) {
        throw new Error('Branding duplicate update omitted its document.');
    }
    const items = updatedDocument.components;
    expect(items.filter((item) => item.branding_group === 'original').map((item) => item.placement)).toEqual(['header', 'header']);
    expect(items.filter((item) => item.branding_group !== 'original').map((item) => item.placement)).toEqual(['footer', 'footer']);
});

it('does not attach a delayed upload to a new image that reuses a deleted instance ID', async () => {
    const upload = Promise.withResolvers<unknown>();
    const onChange = vi.fn<BrandingChange>();
    const view = render(ResultSheetStudio, {
        builderDocument: document([{ ...component('image-1'), type: 'image', props: {} }]),
        builderCatalog: { image: { label: 'Image', description: 'Private image' } },
        allowDocumentBranding: true,
        onReportDocumentImageUpload: () => upload.promise,
        onChange,
    });
    await tick();
    await selectComponent(view, 'image-1');
    await fireEvent.change(view.getByLabelText('Upload image for selected document component'), {
        target: { files: [new File(['image'], 'logo.png', { type: 'image/png' })] },
    });
    await fireEvent.click(view.getByTitle('Delete component (Delete)'));
    await tick();
    await fireEvent.click(view.container.querySelector('[data-result-sheet-palette="image"]') as HTMLElement);
    upload.resolve({ asset_id: 'discarded-upload', src: '/images/discarded', width: 100, height: 100 });
    await tick(); await tick();
    expect(onChange.mock.calls.some(([next]) => next.components.some((item) => item.props?.asset_id === 'discarded-upload'))).toBe(false);
    expect(view.container.querySelector('[data-result-sheet-component=\"image-1\"]')).not.toBeNull();
});

it.each([true, false])('keeps a valid upload when alternative text changes while pending (office branding: %s)', async (branding) => {
    const upload = Promise.withResolvers<unknown>();
    const onChange = vi.fn<BrandingChange>();
    const view = render(ResultSheetStudio, {
        builderDocument: document([{ ...component('image-1'), type: 'image', props: { alt: 'Original' } }]),
        builderCatalog: { image: { label: 'Image', description: 'Private image' } },
        allowDocumentBranding: branding,
        allowNoticeDocumentImages: !branding,
        onReportDocumentImageUpload: branding ? () => upload.promise : null,
        onNoticeDocumentImageUpload: branding ? null : () => upload.promise,
        onChange,
    });
    await tick();
    await selectComponent(view, 'image-1');
    await fireEvent.change(view.getByLabelText('Upload image for selected document component'), {
        target: { files: [new File(['image'], 'logo.png', { type: 'image/png' })] },
    });
    await fireEvent.input(view.getByLabelText('Alternative text'), { target: { value: 'Updated while uploading' } });
    upload.resolve({ asset_id: 'new-asset', src: '/images/new-asset', width: 100, height: 50 });
    await tick(); await tick();
    expect(onChange.mock.calls.at(-1)?.[0].components[0].props).toMatchObject({ asset_id: 'new-asset', alt: 'Updated while uploading' });
});

it('keeps flowing canvas selection keyboard-operable after a pointer selection', async () => {
    const view = render(ResultSheetStudio, {
        builderDocument: document([component('first'), component('second')]),
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
    });
    await tick();
    const first = view.container.querySelector('[data-result-sheet-component="first"]') as HTMLElement;
    await fireEvent.pointerDown(first, { button: 0 });
    expect(globalThis.document.activeElement).toBe(first);
    await fireEvent.keyDown(first, { key: 'a', ctrlKey: true });
    await tick();
    expect(view.container.querySelectorAll('[data-result-sheet-component][aria-pressed="true"]')).toHaveLength(2);
    await fireEvent.keyDown(first, { key: 'Delete' });
    await tick();
    expect(view.container.querySelector('[data-result-sheet-component]')).toBeNull();
});

it('selects a flowing component through the real Layers list', async () => {
    const view = render(ResultSheetStudio, {
        builderDocument: document([component('first'), component('second')]),
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
    });
    await tick();
    await fireEvent.click(view.getByRole('tab', { name: 'Layers (2 placed)' }));
    await tick();
    const second = view.container.querySelector('[data-result-sheet-layer="second"]') as HTMLElement;
    expect(second).not.toBeNull();
    await fireEvent.click(second);
    await tick();
    expect(view.container.querySelector('[data-result-sheet-component="second"]')?.getAttribute('aria-pressed')).toBe('true');
    expect(view.container.querySelector('[data-result-sheet-component="first"]')?.getAttribute('aria-pressed')).toBe('false');
});

it('keeps appearance settings collapsed until requested and applies the chosen typography', async () => {
    const view = render(ResultSheetStudio, {
        builderDocument: document(),
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
    });
    await selectComponent(view, 'letterhead');
    await tick();
    const summary = view.getByText('More settings');
    const details = summary.closest('details') as HTMLDetailsElement;
    expect(details.open).toBe(false);
    await fireEvent.click(summary);
    expect(details.open).toBe(true);
    await fireEvent.input(view.getByRole('spinbutton', { name: 'Font size' }), { target: { value: '14' } });
    await tick();
    expect((view.container.querySelector('[data-result-sheet-component="letterhead"]') as HTMLElement).style.fontSize).toBe('14pt');
});

it('exposes reserved region bounds on the flow canvas and leaves legacy canvas unchanged', async () => {
    const view = render(ResultSheetStudio, {
        builderDocument: document([
            component('stationery', 'header', 100, 15),
            component('body-copy', 'body', 186, 35),
        ]),
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
    });
    await tick();
    expect(view.container.querySelector('[data-document-branding-region="header"]')).not.toBeNull();
    expect(view.container.querySelector('[data-document-body-bounds]')).not.toBeNull();
    expect(view.container.querySelector('[data-document-branding-region="footer"]')).toBeNull();
    view.unmount();

    const legacy = render(ResultSheetStudio, {
        builderDocument: { ...document([component('body-copy')]), branding_layout_version: undefined },
        builderCatalog: { text: { label: 'Text', description: 'Static text' } },
        allowDocumentBranding: true,
    });
    await tick();
    expect(legacy.container.querySelector('[data-document-branding-region]')).toBeNull();
    expect(legacy.container.querySelector('[data-document-body-bounds]')).toBeNull();
});
