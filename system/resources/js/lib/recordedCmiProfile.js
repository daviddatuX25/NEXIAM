import { canonicalCmiAptitudeKey } from './cmiAptitudes';

function numericValue(value) {
    if (typeof value === 'number') return Number.isFinite(value) ? value : null;
    if (typeof value !== 'string' || !/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/.test(value.trim())) return null;
    const number = Number(value);
    return Number.isFinite(number) ? number : null;
}

function recordedText(value) {
    return value === null || value === undefined || value === '' ? null : String(value);
}

export function recordedCmiProfile(role, support, record) {
    if (role !== 'guidance' && (role !== 'program_head' || record?.tier !== 'B')) return null;
    const evidence = role === 'guidance' ? support?.applicant_evidence : record?.background;
    const scores = role === 'guidance' ? support?.score_profile : record?.score_profile;
    if (!evidence && !scores) return null;
    const pathway = ['new', 'transferee', 'als'].includes(evidence?.applicant_type) ? evidence.applicant_type : null;
    const strand = recordedText(evidence?.strand);
    const track = pathway === 'new' ? recordedText(evidence?.track ?? evidence?.shs_track) : null;
    const educationValue = pathway === 'als' ? null : track && strand && track !== strand ? `${track} · ${strand}` : strand ?? track;
    const rawGwa = role === 'guidance' && evidence?.gwa_raw !== null && evidence?.gwa_raw !== undefined;
    const gwa = rawGwa ? evidence.gwa_raw : evidence?.gwa;

    return {
        aptitudes: (Array.isArray(scores?.series) ? scores.series : []).map((score) => ({
            key: canonicalCmiAptitudeKey(score.area_code),
            sourceKey: String(score.area_code ?? ''),
            available: score.available !== false,
            label: score.area_name ?? score.area_code ?? 'Recorded measure',
            value: numericValue(score.score),
            displayValue: recordedText(score.score),
            scale: typeof score.scale === 'string' ? score.scale : null,
            source: score.source ?? null,
        })),
        education: {
            pathway,
            label: pathway === 'new' ? 'Recorded SHS strand / track' : pathway === 'transferee' ? 'Recorded previous college course' : pathway === 'als' ? 'ALS pathway' : 'Recorded education — pathway not recorded',
            value: educationValue,
        },
        gwa: {
            value: numericValue(gwa),
            displayValue: recordedText(gwa),
            label: rawGwa ? 'Original recorded GWA' : 'Normalized recorded GWA',
            scale: rawGwa ? evidence.gwa_scale_label ?? evidence.gwa_scale ?? null : null,
        },
    };
}
