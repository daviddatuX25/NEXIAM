export const brandingRegions = [
    ['header', 'Header'],
    ['footer', 'Footer'],
    ['left_sidebar', 'Left sidebar'],
    ['right_sidebar', 'Right sidebar'],
];

const gap = 4;
const verifiedPrivateImage = (component) =>
    typeof component?.props?.asset_id === 'string' &&
    /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(component.props.asset_id) &&
    typeof component?.props?.sha256 === 'string' &&
    /^[0-9a-f]{64}$/i.test(component.props.sha256) &&
    typeof component?.props?.src === 'string' &&
    /^data:image\/(?:png|jpeg);base64,[A-Za-z0-9+/=]+$/i.test(component.props.src);

const hasDynamicContent = (value) => {
    if (typeof value === 'string') return value.includes('{{');
    if (Array.isArray(value)) return value.some(hasDynamicContent);
    if (value && typeof value === 'object') return Object.values(value).some(hasDynamicContent);
    return false;
};

function isStaticBrandingContent(component) {
    return (
        ['text', 'paragraph', 'image', 'header', 'footer'].includes(component?.type) &&
        !hasDynamicContent(component.props ?? {}) &&
        (component.type !== 'image' || verifiedPrivateImage(component))
    );
}
const finitePositive = (value) => Number.isFinite(Number(value)) && Number(value) > 0;

export function canBrandComponent(component) {
    return isStaticBrandingContent(component);
}

// Coordinates are relative to the page's existing printable inset, in millimetres.
export function documentBrandingLayout(document) {
    const page = document?.page ?? {};
    const inset = Number(page.margin_mm ?? 12);
    const width = Number(page.width_mm ?? 210) - inset * 2;
    const height = Number(page.height_mm ?? 297) - inset * 2;
    const components = Array.isArray(document?.components) ? document.components : [];
    const errors = [];
    const regions = Object.fromEntries(brandingRegions.map(([key]) => [key, []]));
    const positions = {};
    if (document?.branding_layout_version !== 1) {
        return { body: { x: 0, y: 0, w: width, h: height }, regions, positions, errors };
    }
    if (document.layout_paradigm !== 'flow') errors.push('Repeating branding requires a flow layout.');
    for (const component of components) {
        const placement = component.placement ?? 'body';
        if (!finitePositive(component.w) || !finitePositive(component.h)) {
            errors.push('Every component needs a positive finite width and height.');
        }
        if (component.type === 'image' && !verifiedPrivateImage(component)) {
            errors.push('Choose a verified private PNG or JPEG image before checking this document.');
        }
        if (placement === 'body') {
            continue;
        }
        if (!(placement in regions) || !canBrandComponent(component)) {
            errors.push('Only static text, safe header/footer components, and verified private images can be template branding.');
            continue;
        }
        regions[placement].push(component);
    }
    const stackHeight = (items) => items.reduce((sum, item) => sum + Number(item.h), 0) + Math.max(0, items.length - 1) * gap;
    const maxWidth = (items) => Math.max(0, ...items.map((item) => Number(item.w)));
    const headerHeight = stackHeight(regions.header);
    const footerHeight = stackHeight(regions.footer);
    const leftWidth = maxWidth(regions.left_sidebar);
    const rightWidth = maxWidth(regions.right_sidebar);
    const top = headerHeight ? headerHeight + gap : 0;
    const bottom = footerHeight ? footerHeight + gap : 0;
    const left = leftWidth ? leftWidth + gap : 0;
    const right = rightWidth ? rightWidth + gap : 0;
    const body = { x: left, y: top, w: width - left - right, h: height - top - bottom };
    const regionBounds = {
        header: { x: 0, y: 0, w: width, h: headerHeight },
        footer: { x: 0, y: height - footerHeight, w: width, h: footerHeight },
        left_sidebar: { x: 0, y: top, w: leftWidth, h: body.h },
        right_sidebar: { x: width - rightWidth, y: top, w: rightWidth, h: body.h },
    };
    if (body.w < 20 || body.h < 20) errors.push('Branding must leave at least 20 mm of body width and height. Resize the branding.');
    for (const [key, items] of Object.entries(regions)) {
        const side = key.endsWith('_sidebar');
        const bounds = {
            x: key === 'right_sidebar' ? width - rightWidth : 0,
            y: key === 'footer' ? height - footerHeight : side ? top : 0,
            w: side ? key === 'left_sidebar' ? leftWidth : rightWidth : width,
            h: side ? body.h : key === 'header' ? headerHeight : footerHeight,
        };
        let y = bounds.y;
        for (const item of items) {
            if (Number(item.w) > bounds.w + 0.01 || y + Number(item.h) > bounds.y + bounds.h + 0.01) {
                errors.push(`Branding in ${brandingRegions.find(([region]) => region === key)[1]} does not fit. Resize or move it.`);
            }
            positions[item.id] = { ...item, x: side ? bounds.x : (width - Number(item.w)) / 2, y, w: Number(item.w), h: Number(item.h) };
            y += Number(item.h) + gap;
        }
    }
    let bodyY = body.y;
    for (const item of components.filter((component) => !component.placement || component.placement === 'body')) {
        if (item.type === 'image' && (Number(item.w) > body.w + 0.01 || Number(item.h) > body.h + 0.01)) {
            errors.push('A body image must fit on a fresh page. Resize it before checking output.');
        }
        if (item.type === 'spacer' && Number(item.h) > 0 && Number(item.h) > body.h) {
            errors.push('A body spacer is too tall to fit on a fresh page. Reduce its height before saving.');
        }
        positions[item.id] = { ...item, x: body.x, y: bodyY, w: item.type === 'image' ? Number(item.w) : Math.max(1, body.w) };
        bodyY += Number(item.h) + gap;
    }
    return { body, regions, regionBounds, positions, errors: [...new Set(errors)] };
}

export function moveDocumentBranding(document, ids, placement) {
    const selected = new Set(ids);
    const components = document.components ?? [];
    const groups = new Set(components.filter((component) => selected.has(component.id)).map((component) => component.branding_group).filter(Boolean));
    for (const component of components) if (groups.has(component.branding_group)) selected.add(component.id);
    const moved = components.filter((component) => selected.has(component.id));
    if (moved.some((component) => component.locked)) return { error: 'Unlock every selected component before moving it.' };
    if (placement !== 'body' && moved.some((component) => !canBrandComponent(component))) {
        return { error: 'Only static text and verified images can be template branding.' };
    }
    if (document.layout_paradigm !== 'flow') {
        return { error: 'Convert this absolute layout to flow explicitly before adding repeating branding.' };
    }
    const groupable = moved.length > 1 && moved.every((component) => ['text', 'paragraph', 'image'].includes(component.type));
    const existingGroup = moved.every((component) => ['text', 'paragraph', 'image'].includes(component.type))
        ? moved.find((component) => component.branding_group)?.branding_group
        : null;
    const group = existingGroup ?? (groupable ? `brand-${moved[0].id}` : null);
    const next = {
        ...document,
        branding_layout_version: 1,
        components: components.map((component) => selected.has(component.id)
            ? { ...component, placement, ...(group ? { branding_group: group } : {}) }
            : component),
    };
    const layout = documentBrandingLayout(next);
    return layout.errors.length ? { error: layout.errors[0] } : { document: next };
}

export function reorderDocumentFlow(document, ids, direction) {
    const selected = new Set(ids);
    const components = document.components ?? [];
    const regionItems = new Map();
    for (const item of components) {
        const placement = item.placement ?? 'body';
        if (!regionItems.has(placement)) regionItems.set(placement, []);
        regionItems.get(placement).push(item);
    }
    const ordered = new Map();
    for (const [placement, items] of regionItems) {
        const units = [];
        const groups = new Map();
        for (const item of items) {
            let unit = item.branding_group ? groups.get(item.branding_group) : null;
            if (!unit) {
                unit = { items: [], selected: false };
                units.push(unit);
                if (item.branding_group) groups.set(item.branding_group, unit);
            }
            unit.items.push(item);
            unit.selected ||= selected.has(item.id);
        }
        if (units.some((unit) => unit.selected && unit.items.some((item) => item.locked))) {
            return { error: 'Unlock every member of the selected groups before reordering.' };
        }
        if (direction < 0) {
            for (let i = 1; i < units.length; i++) {
                if (units[i].selected && !units[i - 1].selected) [units[i - 1], units[i]] = [units[i], units[i - 1]];
            }
        } else {
            for (let i = units.length - 2; i >= 0; i--) {
                if (units[i].selected && !units[i + 1].selected) [units[i], units[i + 1]] = [units[i + 1], units[i]];
            }
        }
        ordered.set(placement, units.flatMap((unit) => unit.items));
    }
    const indexes = new Map();
    return {
        document: {
            ...document,
            components: components.map((item) => {
                const placement = item.placement ?? 'body';
                const index = indexes.get(placement) ?? 0;
                indexes.set(placement, index + 1);
                return ordered.get(placement)[index];
            }),
        },
    };
}
