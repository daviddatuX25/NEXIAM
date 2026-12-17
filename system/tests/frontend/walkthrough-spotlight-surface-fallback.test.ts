// @vitest-environment jsdom

import { cleanup, waitFor } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { observeSpotlight } from '../../resources/js/lib/walkthrough/spotlight';

function setVisibleBox(element: HTMLElement, rect: DOMRect): void {
    Object.defineProperty(element, 'getBoundingClientRect', {
        configurable: true,
        value: () => rect,
    });
    Object.defineProperty(element, 'getClientRects', {
        configurable: true,
        value: () => [rect],
    });
}

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
});

describe('walkthrough spotlight surface ownership', () => {
    it('highlights a unique visible target inside its registered surface', async () => {
        vi.stubGlobal('requestAnimationFrame', (callback: FrameRequestCallback) =>
            window.setTimeout(() => callback(0), 0),
        );
        vi.stubGlobal('cancelAnimationFrame', (frame: number) =>
            window.clearTimeout(frame),
        );
        vi.stubGlobal('ResizeObserver', undefined);

        const page = document.createElement('main');
        page.dataset.xiamSurface = 'page:Setup/AdmissionSupport/YukeeStudio';
        setVisibleBox(page, new DOMRect(0, 0, 400, 600));
        const target = document.createElement('h1');
        setVisibleBox(target, new DOMRect(24, 36, 120, 40));
        target.dataset.tour = 'setup-yukee-studio-heading';
        target.dataset.tourSpotlight = '';
        page.append(target);

        const panel = document.createElement('section');
        Object.defineProperty(panel, 'offsetHeight', { configurable: true, value: 100 });
        const frame = document.createElement('div');
        const ring = document.createElement('div');
        ring.hidden = true;
        setVisibleBox(frame, new DOMRect(0, 0, 400, 600));
        panel.append(frame, ring);
        document.body.append(page, panel);

        const stop = observeSpotlight(
            panel,
            ring,
            frame,
            'page:Setup/AdmissionSupport/YukeeStudio',
            'setup-yukee-studio-heading',
        );

        await waitFor(() => expect(ring.hidden).toBe(false));
        expect(frame.dataset.xiamPlacement).toBe('bottom');
        expect(Number.parseFloat(ring.style.width)).toBeGreaterThan(0);
        stop();
    });
    it.each(['missing surface', 'duplicate targets', 'duplicate surfaces', 'unopted target'])('does not guess with %s', async (ambiguity) => {
        vi.stubGlobal('requestAnimationFrame', (callback: FrameRequestCallback) =>
            window.setTimeout(() => callback(0), 0),
        );
        vi.stubGlobal('cancelAnimationFrame', (frame: number) =>
            window.clearTimeout(frame),
        );
        vi.stubGlobal('ResizeObserver', undefined);

        const page = document.createElement('main');
        if (ambiguity === 'duplicate targets') {
            page.dataset.xiamSurface = 'page:Setup/AdmissionSupport/YukeeStudio';
            setVisibleBox(page, new DOMRect(0, 0, 400, 600));
        }
        const surfacePositions = ambiguity === 'unopted target' ? [24] : [24, 260];
        for (const left of surfacePositions) {
            const surface = document.createElement('section');
            if (ambiguity === 'duplicate surfaces' || ambiguity === 'unopted target') {
                surface.dataset.xiamSurface = 'page:Setup/AdmissionSupport/YukeeStudio';
                setVisibleBox(surface, new DOMRect(left, 12, 120, 200));
            }
            if (ambiguity === 'duplicate targets' || left === 24) {
                const target = document.createElement('h1');
                target.dataset.tour = 'setup-yukee-studio-heading';
                if (ambiguity !== 'unopted target') {
                    target.dataset.tourSpotlight = '';
                }
                setVisibleBox(target, new DOMRect(left, 36, 120, 40));
                surface.append(target);
            }
            page.append(surface);
        }

        const panel = document.createElement('section');
        Object.defineProperty(panel, 'offsetHeight', { configurable: true, value: 100 });
        const frame = document.createElement('div');
        const ring = document.createElement('div');
        ring.hidden = false;
        setVisibleBox(frame, new DOMRect(0, 0, 400, 600));
        panel.append(frame, ring);
        document.body.append(page, panel);

        const stop = observeSpotlight(
            panel,
            ring,
            frame,
            'page:Setup/AdmissionSupport/YukeeStudio',
            'setup-yukee-studio-heading',
        );

        await waitFor(() => expect(frame.dataset.xiamPlacement).toBe('bottom'));
        expect(ring.hidden).toBe(true);
        stop();
    });

    it('keeps highlighting a tall full-section card when it extends near or past the viewport', async () => {
        vi.stubGlobal('requestAnimationFrame', (callback: FrameRequestCallback) =>
            window.setTimeout(() => callback(0), 0),
        );
        vi.stubGlobal('cancelAnimationFrame', (frame: number) =>
            window.clearTimeout(frame),
        );
        vi.stubGlobal('ResizeObserver', undefined);

        const page = document.createElement('main');
        page.dataset.xiamSurface = 'applicant-my-application';
        setVisibleBox(page, new DOMRect(0, 0, 800, 600));
        const section = document.createElement('section');
        setVisibleBox(section, new DOMRect(24, 40, 640, 580));
        section.dataset.tour = 'my-application-details';
        section.dataset.tourSpotlight = '';
        page.append(section);

        const panel = document.createElement('section');
        Object.defineProperty(panel, 'offsetHeight', { configurable: true, value: 220 });
        const frame = document.createElement('div');
        const ring = document.createElement('div');
        ring.hidden = true;
        setVisibleBox(frame, new DOMRect(0, 0, 800, 600));
        panel.append(frame, ring);
        document.body.append(page, panel);

        const stop = observeSpotlight(
            panel,
            ring,
            frame,
            'applicant-my-application',
            'my-application-details',
        );

        await waitFor(() => expect(ring.hidden).toBe(false));
        expect(frame.dataset.xiamPlacement).toBe('bottom');
        expect(Number.parseFloat(ring.style.width)).toBe(648);
        expect(Number.parseFloat(ring.style.height)).toBe(564);
        stop();
    });

});
