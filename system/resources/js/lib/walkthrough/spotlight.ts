const gutter = 12;

function visible(element: HTMLElement): boolean {
    return element.getClientRects().length > 0
        && !element.closest('[hidden], [inert], [aria-hidden="true"]')
        && (element.checkVisibility?.({ visibilityProperty: true, opacityProperty: true })
            ?? getComputedStyle(element).visibility === 'visible');
}

function onlyVisible(root: ParentNode, selector: string): HTMLElement | null {
    let match: HTMLElement | null = null;
    for (const element of root.querySelectorAll<HTMLElement>(selector)) {
        if (!visible(element)) continue;
        if (match) return null;
        match = element;
    }
    return match;
}

export function observeSpotlight(
    panel: HTMLElement,
    ring: HTMLElement,
    frame: HTMLElement,
    surfaceKey: string,
    dataTour: string,
): () => void {
    const surfaceSelector = `[data-xiam-surface="${CSS.escape(surfaceKey)}"]`;
    const anchorSelector = `[data-tour="${CSS.escape(dataTour)}"][data-tour-spotlight]`;
    let raf = 0;
    let reveal = true;
    let observedTarget: HTMLElement | null = null;
    let observedSurface: HTMLElement | null = null;
    const spacer = document.createElement('div');
    spacer.setAttribute('aria-hidden', 'true');
    spacer.dataset.xiamSpacer = '';

    const measure = () => {
        raf = 0;
        const surface = onlyVisible(document, surfaceSelector);
        const target = surface ? onlyVisible(surface, anchorSelector) : null;
        if (observedSurface !== surface) {
            if (observedSurface) resize?.unobserve(observedSurface);
            if (surface) resize?.observe(surface);
            observedSurface = surface;
        }
        if (observedTarget !== target) {
            if (observedTarget) resize?.unobserve(observedTarget);
            if (target) resize?.observe(target);
            observedTarget = target;
        }
        if (!surface || !target) {
            ring.hidden = true;
            spacer.remove();
            frame.dataset.xiamPlacement = 'bottom';
            return;
        }

        const viewport = frame.getBoundingClientRect();
        const padding = getComputedStyle(frame);
        const top = viewport.top + parseFloat(padding.paddingTop);
        const bottom = viewport.bottom - parseFloat(padding.paddingBottom);
        let box = target.getBoundingClientRect();
        if (reveal && (box.top < top || box.bottom > bottom)) {
            target.scrollIntoView?.({
                block: box.height > bottom - top ? 'start' : 'center',
                inline: 'nearest',
                behavior: 'instant',
            });
            box = target.getBoundingClientRect();
        }
        const panelHeight = panel.offsetHeight;
        const intersectsView = () => box.bottom > top && box.top < bottom
            && box.right > viewport.left && box.left < viewport.right;
        const withinView = () => box.top >= top && box.bottom <= bottom
            && box.left >= viewport.left && box.right <= viewport.right;
        const fitsBottom = () => box.bottom + gutter <= bottom - panelHeight;
        const fitsTop = () => box.top - gutter >= top + panelHeight;
        if (spacer.isConnected) {
            spacer.style.height = `${panelHeight + gutter}px`;
        } else if (withinView() && !fitsBottom() && !fitsTop() && reveal
            && box.height + gutter < bottom - top - panelHeight) {
            spacer.style.height = `${panelHeight + gutter}px`;
            surface.append(spacer);
            // Use part of the reserved area above the target to clear ordinary sticky page headers.
            const previousMargin = target.style.scrollMarginTop;
            const availableInset = bottom - top - panelHeight - box.height - 2 * gutter;
            target.style.scrollMarginTop = `${Math.max(gutter, Math.min(96, availableInset))}px`;
            target.scrollIntoView?.({ block: 'start', inline: 'nearest', behavior: 'instant' });
            target.style.scrollMarginTop = previousMargin;
            box = target.getBoundingClientRect();
        }
        reveal = false;
        const spaceAbove = Math.max(0, box.top - top);
        const spaceBelow = Math.max(0, bottom - box.bottom);
        const side = intersectsView()
            ? (fitsBottom() ? (spacer.isConnected ? 'reserved' : 'bottom')
                : fitsTop() ? 'top'
                    : (spaceAbove > spaceBelow && spaceAbove >= panelHeight / 2 ? 'top' : 'bottom'))
            : null;
        frame.dataset.xiamPlacement = side ?? 'bottom';
        if (!side) {
            ring.hidden = true;
            return;
        }
        // Don't spotlight a clipped element or a sticky header sitting over visible edges of the target.
        if (typeof document.elementsFromPoint === 'function') {
            const leftEdge = Math.max(viewport.left, box.left);
            const rightEdge = Math.min(viewport.right, box.right);
            const x = (leftEdge + rightEdge) / 2;
            const probeYs = [
                box.top >= top && box.top <= bottom ? Math.min(bottom - 2, box.top + 2) : null,
                box.bottom >= top && box.bottom <= bottom ? Math.max(top + 2, box.bottom - 2) : null,
            ].filter((y): y is number => y !== null);
            if (probeYs.length === 0) {
                probeYs.push((Math.max(top, box.top) + Math.min(bottom, box.bottom)) / 2);
            }
            for (const y of probeYs) {
                const foremost = document.elementsFromPoint(x, y).find((element) => !frame.contains(element));
                if (foremost && foremost !== target && !target.contains(foremost)) {
                    ring.hidden = true;
                    return;
                }
            }
        }
        ring.style.left = `${Math.max(viewport.left, box.left - 4)}px`;
        ring.style.top = `${Math.max(viewport.top, box.top - 4)}px`;
        ring.style.width = `${Math.min(viewport.right, box.right + 4) - Math.max(viewport.left, box.left - 4)}px`;
        ring.style.height = `${Math.min(viewport.bottom, box.bottom + 4) - Math.max(viewport.top, box.top - 4)}px`;
        ring.hidden = false;
    };
    const queue = () => { if (!raf) raf = requestAnimationFrame(measure); };
    const resize = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(queue);
    resize?.observe(panel);
    resize?.observe(frame);
    const changes = new MutationObserver((records) => {
        if (records.some(({ target }) => !frame.contains(target) && target !== spacer)) queue();
    });
    changes.observe(document.body, {
        subtree: true, childList: true, attributes: true,
        attributeFilter: ['hidden', 'aria-hidden', 'inert', 'style', 'class', 'data-tour', 'data-tour-spotlight', 'data-xiam-surface'],
    });
    window.addEventListener('scroll', queue, { capture: true, passive: true });
    window.addEventListener('resize', queue);
    queue();
    return () => {
        cancelAnimationFrame(raf);
        resize?.disconnect();
        changes.disconnect();
        window.removeEventListener('scroll', queue, true);
        window.removeEventListener('resize', queue);
        spacer.remove();
        ring.hidden = true;
        delete frame.dataset.xiamPlacement;
    };
}
