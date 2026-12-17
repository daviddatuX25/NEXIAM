// Display names only: immutable benchmark/input keys and recorded values stay unchanged.
export const CMI_APTITUDES = [
    { key: 'PROFILE_VERBAL', label: 'Verbal' },
    { key: 'PROFILE_QUANT', label: 'Numerical' },
    { key: 'LOGIC', label: 'General' },
    { key: 'SPATIAL', label: 'Spatial' },
    { key: 'MEMORY', label: 'Perceptual' },
    { key: 'LANGUAGE', label: 'Manual' },
];

export const CMI_APTITUDE_LABELS = Object.fromEntries(CMI_APTITUDES.map(({ key, label }) => [key, label]));

const aliases = {
    VERBAL: 'PROFILE_VERBAL', VOCABULARY_RAW: 'PROFILE_VERBAL',
    QUANT: 'PROFILE_QUANT', COMPUTATION_RAW: 'PROFILE_QUANT',
    GENERAL_ABILITY_RAW: 'LOGIC', SPATIAL_RAW: 'SPATIAL',
    WORD_COMP_RAW: 'MEMORY', MANUAL_DEXTERITY_RAW: 'LANGUAGE',
};

export function canonicalCmiAptitudeKey(value) {
    const code = String(value ?? '').trim().toUpperCase();
    return aliases[code] ?? code;
}
