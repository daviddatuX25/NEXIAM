import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import {
    buildSetupRoomCreateGuide,
    buildSetupRoomEditGuide,
    buildSetupRoomShowGuide,
    buildSetupRoomsGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-rooms';

const roomPage = (name: string) => readFileSync(
    new URL(`../../resources/js/Pages/Setup/Rooms/${name}.svelte`, import.meta.url),
    'utf8',
);

describe('Setup room walkthrough guides', () => {
    it('keeps the Rooms index guide identity and explains an empty unfiltered inventory', () => {
        const guide = buildSetupRoomsGuide({ rooms: { data: [] }, filters: {} });

        expect(guide.id).toBe('page:Setup/Rooms/Index');
        expect(guide.revision).toBe(2);
        expect(guide.steps[0].target).toEqual({ dataTour: 'setup-rooms-heading' });
        expect(guide.steps[0].text).toContain('No spaces are listed yet');
        expect(guide.steps[2].text).toContain('does not assign it to an applicant');
    });

    it('distinguishes filtered empty results and describes populated room search', () => {
        const filteredEmpty = buildSetupRoomsGuide({ rooms: { data: [] }, filters: { kind: 'room' } });
        const populated = buildSetupRoomsGuide({
            rooms: { data: [{ id: 8 }] },
            filters: {},
            enable_seating_arrangements: true,
        });

        expect(filteredEmpty.steps[0].text).toContain('No spaces match the current search and filters');
        expect(filteredEmpty.steps[0].text).not.toContain('Add room');
        expect(populated.steps[0].text).toContain('space kind or active status');
        expect(populated.steps[0].text).toContain('capacity and location details');
    });

    it('describes seating only when enabled and never implies room setup assigns applicants', () => {
        const enabled = buildSetupRoomsGuide({ rooms: { data: [] }, enable_seating_arrangements: true });
        const disabled = buildSetupRoomsGuide({ rooms: { data: [] }, enable_seating_arrangements: false });
        const enabledShow = buildSetupRoomShowGuide({ enable_seating_arrangements: true });
        const disabledShow = buildSetupRoomShowGuide({ enable_seating_arrangements: false });

        expect(enabled.steps[2].text).toContain('enabled for new sessions');
        expect(disabled.steps[2].text).toContain('unavailable');
        expect(enabledShow.steps[2].text).toContain('do not assign applicants to seats');
        expect(disabledShow.steps[2].text).toContain('sessions use room capacity');
        expect(disabledShow.steps[2].text).toContain('does not assign applicants to the space');
        expect(buildSetupRoomCreateGuide().steps[2].text).toContain('when the institutional feature is enabled');
        expect(buildSetupRoomEditGuide().steps[2].text).toContain('depends on the institution setting');
    });

    it('uses three safe static targets per details and form guide', () => {
        const show = buildSetupRoomShowGuide();
        const create = buildSetupRoomCreateGuide();
        const edit = buildSetupRoomEditGuide();

        expect([show, create, edit].map((guide) => guide.id)).toEqual([
            'page:Setup/Rooms/Show',
            'page:Setup/Rooms/Create',
            'page:Setup/Rooms/Edit',
        ]);
        expect([show, create, edit].every((guide) => guide.revision === 2)).toBe(true);
        expect(show.steps[0].target).toEqual({ dataTour: 'setup-room-detail-heading' });
        expect([show, create, edit].flatMap((guide) => guide.steps.map((step) => step.target).filter(Boolean))).toHaveLength(9);
        expect(roomPage('Index').match(/data-tour="setup-rooms-heading"/g)).toHaveLength(1);
        expect(roomPage('Show').match(/data-tour="setup-room-detail-heading"/g)).toHaveLength(1);
        expect(roomPage('Show')).not.toContain('data-tour="setup-room-specifications"');
        expect(roomPage('Create').match(/data-tour="setup-room-create-heading"/g)).toHaveLength(1);
        expect(roomPage('Edit').match(/data-tour="setup-room-edit-heading"/g)).toHaveLength(1);
    });

    it('keeps a clean room form replayable and exposes the shared dirty-form blocker after edits', () => {
        const form = roomPage('RoomForm');

        expect(form).toContain("const form = useForm({");
        expect(form).toContain("code: room?.code ?? ''");
        expect(form).toContain("data-walkthrough-dirty={form.isDirty ? 'true' : 'false'}");
        expect(form).toContain('onsubmit={submit}');
        expect(buildSetupRoomCreateGuide().steps[0].text).toContain('replay this guide before changing the form');
        expect(buildSetupRoomEditGuide().steps[0].text).toContain('replay this guide before editing');
        expect(buildSetupRoomCreateGuide().steps[2].text).toContain('this guide will not save the form');
        expect(buildSetupRoomEditGuide().steps[2].text).toContain('this guide will not save the form');
    });
});
