import { expect, it } from 'vitest';
import { recordedCmiProfile } from '../../resources/js/lib/recordedCmiProfile';

it('uses the recorded score and declared unit, never a clamped legacy percentile substitute', () => {
    const profile = recordedCmiProfile('guidance', {
        score_profile: { series: [
            { area_code: 'LOGIC', area_name: 'Logic', score: 0, scale: 'percentile_rank' },
            { area_code: 'MEMORY', area_name: 'Memory', score: '123.375', percentile: 100, scale: 'legacy' },
            { area_code: 'LANGUAGE', area_name: 'Language', score: null, percentile: 75, scale: null },
        ] },
    }, null)!;
    expect(profile.aptitudes[0]).toMatchObject({ value: 0, scale: 'percentile_rank' });
    expect(profile.aptitudes[1]).toMatchObject({ value: 123.375, displayValue: '123.375', scale: 'legacy' });
    expect(profile.aptitudes[2]).toMatchObject({ value: null, displayValue: null, scale: null });
});

it('preserves original GWA precision and previous-college text without inferring alignment', () => {
    const profile = recordedCmiProfile('guidance', {
        applicant_evidence: { applicant_type: 'transferee', strand: 'Other / unlisted physics course', track: 'Inactive STEM', gwa: 88, gwa_raw: '1.375', gwa_scale: 'five_point', gwa_scale_label: '5-point original scale' },
    }, null)!;
    expect(profile.education).toMatchObject({ pathway: 'transferee', value: 'Other / unlisted physics course' });
    expect(profile.gwa).toMatchObject({ value: 1.375, displayValue: '1.375', scale: '5-point original scale' });
    expect(profile).not.toHaveProperty('category');
});

it('does not reinterpret retained strand text for ALS or disclose Tier A background', () => {
    const record = { tier: 'A', score_profile: { series: [{ area_code: 'LOGIC', score: 90, scale: 'percentile_rank' }] }, background: { applicant_type: 'new', strand: 'Private STEM', gwa: 99 } };
    expect(recordedCmiProfile('program_head', null, record)).toBeNull();
    expect(recordedCmiProfile('guidance', { applicant_evidence: { applicant_type: 'als', strand: 'Inactive STEM', gwa: null } }, null)?.education).toMatchObject({ pathway: 'als', value: null });
    expect(recordedCmiProfile('program_head', null, { ...record, tier: 'B' })?.gwa).toMatchObject({ value: 99, scale: null, label: 'Normalized recorded GWA' });
});

it('resolves established released-score aliases without changing the source identity, value or unit', () => {
    const profile = recordedCmiProfile('program_head', null, {
        tier: 'B',
        score_profile: { series: [
            { area_code: 'VERBAL', area_name: 'Original verbal', score: 0, scale: 'percentile_rank' },
            { area_code: 'QUANT', area_name: 'Original numerical', score: '81.25', scale: 'percentile' },
        ] },
    })!;
    expect(profile.aptitudes).toMatchObject([
        { key: 'PROFILE_VERBAL', sourceKey: 'VERBAL', value: 0, scale: 'percentile_rank' },
        { key: 'PROFILE_QUANT', sourceKey: 'QUANT', value: 81.25, displayValue: '81.25', scale: 'percentile' },
    ]);
});
