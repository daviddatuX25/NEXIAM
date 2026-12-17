import { describe, expect, expectTypeOf, it } from 'vitest';
import { filterFaqs, matchFaqDeflection, type PublicFaqItem } from '../../resources/js/lib/public-faq';

const faqs: PublicFaqItem[] = [
    {
        id: 'campus-1',
        slug: 'campus-hours',
        category: 'campus',
        question: 'What are the campus office hours?',
        answer: 'Offices are open Monday through Friday.',
        office_code: 'admin',
        office_label: 'Central Admin',
        governing_policy: null,
        updated_at: '2026-10-01T00:00:00Z',
    },
    {
        id: 'admissions-1',
        slug: 'application-form',
        category: 'admissions',
        question: 'How do I complete the application form?',
        answer: 'Submit the online admissions form before the deadline.',
        office_code: 'registrar',
        office_label: 'Registrar',
        governing_policy: null,
        updated_at: '2026-10-02T00:00:00Z',
    },
    {
        id: 'testing-1',
        slug: 'testing-schedule',
        category: 'testing',
        question: 'When is the entrance test?',
        answer: 'Check your applicant portal for the testing schedule.',
        office_code: 'guidance',
        office_label: 'Guidance',
        governing_policy: null,
        updated_at: '2026-10-03T00:00:00Z',
    },
];

describe('public FAQ surface', () => {
    describe('filterFaqs', () => {
        it.each(['campus', 'admissions', 'testing'])('filters the %s category', (category) => {
            expect(filterFaqs(faqs, '', category).map((faq) => faq.category)).toEqual([category]);
        });

        it('returns every category when All is selected', () => {
            expect(filterFaqs(faqs, '', 'all')).toEqual(faqs);
        });

        it('searches questions and answers without regard to case or surrounding whitespace', () => {
            expect(filterFaqs(faqs, '  ONLINE ADMISSIONS FORM  ', 'all')).toEqual([faqs[1]]);
            expect(filterFaqs(faqs, 'portal schedule', 'testing')).toEqual([faqs[2]]);
            expect(filterFaqs(faqs, 'portal schedule', 'campus')).toEqual([]);
        });
    });

    describe('matchFaqDeflection', () => {
        it('returns the FAQ whose question matches the inquiry subject', () => {
            expect(matchFaqDeflection(faqs, '  How do I complete the application form?  ')).toBe(faqs[1]);
        });

        it('returns the highest-scoring FAQ when the subject partially overlaps multiple questions', () => {
            const candidates = [
                {
                    ...faqs[0],
                    question: 'Application documents are required at registration',
                },
                {
                    ...faqs[1],
                    question: 'How do I complete the application form?',
                },
            ];

            expect(matchFaqDeflection(candidates, 'application form deadline')).toBe(candidates[1]);
        });

        it('returns no suggestion when the subject does not match an FAQ question', () => {
            expect(matchFaqDeflection(faqs, 'I need help with an unrelated account issue')).toBeNull();
        });
    });

    it('keeps internal draft and note fields out of the public FAQ DTO type', () => {
        expectTypeOf<PublicFaqItem>().not.toHaveProperty('draft');
        expectTypeOf<PublicFaqItem>().not.toHaveProperty('internal_notes');
    });

});
