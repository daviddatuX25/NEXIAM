import { describe, expect, it } from 'vitest';
import type { ApplicantIntakeSuggestion } from '../../resources/js/lib/applicant-intake-suggestions';
import { filterApplicantIntakeSuggestions } from '../../resources/js/lib/applicant-intake-suggestions';

const suggestions: readonly ApplicantIntakeSuggestion[] = [
    {
        key: 'bsit',
        label: 'Bachelor of Science in Information Technology',
        aliases: ['BSIT', 'Information Technology'],
    },
    {
        key: 'bsis',
        label: 'Bachelor of Science in Information Systems',
        aliases: ['BSIS'],
    },
    {
        key: 'accountancy',
        label: 'Bachelor of Science in Accountancy',
        aliases: ['BSA'],
    },
];

describe('applicant intake suggestion matching', () => {
    it('matches common aliases case-insensitively and returns the canonical suggestion', () => {
        expect(
            filterApplicantIntakeSuggestions(suggestions, 'bsit')[0]?.key,
        ).toBe('bsit');
    });

    it('ranks a prefix match in an alias before a match within a title', () => {
        expect(
            filterApplicantIntakeSuggestions(suggestions, 'Information').map(
                (suggestion) => suggestion.key,
            ),
        ).toEqual(['bsit', 'bsis']);
    });

    it('returns a bounded alphabetic list for an empty query and none for an unknown query', () => {
        expect(
            filterApplicantIntakeSuggestions(suggestions, '', 2).map(
                (suggestion) => suggestion.key,
            ),
        ).toEqual(['accountancy', 'bsis']);
        expect(
            filterApplicantIntakeSuggestions(suggestions, 'no-match'),
        ).toEqual([]);
    });
    it('retains separate same-named campus suggestions from different regions', () => {
        const campuses: readonly ApplicantIntakeSuggestion[] = [
            {
                key: 'hei-region-one',
                label: 'Regional University Main Campus',
                aliases: ['RUMC Region I'],
            },
            {
                key: 'hei-region-three',
                label: 'Regional University Main Campus',
                aliases: ['RUMC Region III'],
            },
        ];

        expect(
            filterApplicantIntakeSuggestions(campuses, 'RUMC Region').map(
                (suggestion) => suggestion.key,
            ),
        ).toEqual(['hei-region-one', 'hei-region-three']);
    });
});
