import { describe, expect, it } from 'vitest';
import { buildSetupRoomsGuide } from '../../resources/js/lib/walkthrough/tours/setup-rooms';

describe('Setup Rooms walkthrough', () => {
    it('uses a text-only fallback when the page projection is unavailable', () => {
        const guide = buildSetupRoomsGuide(null);
        expect(guide.steps[0].target).toBeNull();
        expect(guide.steps[0].text).toContain('shown here');
    });

    it('explains the empty list and keeps available create action conditional', () => {
        const guide = buildSetupRoomsGuide({ rooms: { data: [] }, filters: {} });
        expect(guide.steps[0].target).toEqual({ dataTour: 'setup-rooms-heading' });
        expect(guide.steps[0].text).toContain('No spaces are listed yet');
        expect(guide.steps[2].text).toContain('does not assign it to an applicant or department');
    });

    it('treats filter-empty results separately from an empty inventory', () => {
        const guide = buildSetupRoomsGuide({ rooms: { data: [] }, filters: { kind: 'assembly_venue' } });
        expect(guide.steps[0].text).toContain('current search and filters');
        expect(guide.steps[0].text).not.toContain('Use Add room');
    });

    it('describes populated inventory without implying applicant assignment', () => {
        const guide = buildSetupRoomsGuide({ rooms: { data: [{ id: 8 }] }, filters: {}, enable_seating_arrangements: true });
        expect(guide.steps[0].text).toContain('Search');
        expect(guide.steps[2].text).toContain('does not assign it to an applicant or department');
        expect(guide.steps.flatMap((step) => step.target?.dataTour ?? [])).toEqual([
            'setup-rooms-heading',
            'setup-rooms-search-filters',
            'setup-rooms-actions',
        ]);
    });
});
