export const SYNTHETIC_CMI_DEFINITION = 'synthetic-cmi-onehot-v1';
export const CMI_DEFINITION = 'cmi-course-education-onehot-v1';
export const SYNTHETIC_EDUCATION_CATEGORIES = [
    { key: 'not', label: 'Low alignment' },
    { key: 'less', label: 'Moderate alignment' },
    { key: 'good', label: 'Strong alignment' },
    { key: 'highly', label: 'Very strong alignment' },
];

export function syntheticContextSelection(content, id) {
    if (content?.synthetic_context?.definition !== (content?.draft_proposal ? CMI_DEFINITION : SYNTHETIC_CMI_DEFINITION) || !id) return null;
    return content.synthetic_context.profiles?.[id] ?? null;
}

export function sameSyntheticSelection(left, right) {
    if (left === null || right === null) return left === right;
    return left.pathway === right.pathway && left.category === right.category;
}

export function withSyntheticSelection(content, id, selection) {
    const selections = { ...(content?.synthetic_context?.profiles ?? {}) };
    if (selection === null) delete selections[id];
    else selections[id] = { ...selection };
    if (!content?.synthetic_context && selection === null) return content;
    return {
        ...content,
        synthetic_context: { definition: content?.draft_proposal ? CMI_DEFINITION : SYNTHETIC_CMI_DEFINITION, profiles: selections },
    };
}

export function syntheticSelectionLabel(selection) {
    if (!selection) return 'Not included in model context';
    const pathway = { new: 'SHS', transferee: 'Previous college', als: 'ALS', unknown: 'Unknown pathway' }[selection.pathway] ?? 'Unknown pathway';
    const category = SYNTHETIC_EDUCATION_CATEGORIES.find(({ key }) => key === selection.category)?.label;
    return `${pathway} · ${selection.pathway === 'als' ? 'Not applicable' : (category ?? 'Unknown alignment')}`;
}

export function reapplySyntheticContext(base, local, latest) {
    if (local === undefined) {
        return base === undefined ? latest : undefined;
    }
    const baseSelections = base?.profiles ?? {};
    const localSelections = local.profiles ?? {};
    const selections = { ...(latest?.profiles ?? {}) };
    for (const id of new Set([...Object.keys(baseSelections), ...Object.keys(localSelections)])) {
        const baseSelection = baseSelections[id] ?? null;
        const localSelection = localSelections[id] ?? null;
        if (sameSyntheticSelection(baseSelection, localSelection)) continue;
        if (localSelection === null) delete selections[id];
        else selections[id] = { ...localSelection };
    }
    return { definition: local.definition, profiles: selections };
}
