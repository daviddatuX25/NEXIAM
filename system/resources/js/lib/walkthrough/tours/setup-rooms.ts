import type { TourDefinition } from '../types';

interface RoomsGuideProps {
    rooms?: { data?: unknown[] };
    filters?: { search?: string; kind?: string; status?: string };
    enable_seating_arrangements?: boolean;
}

interface RoomDetailGuideProps {
    enable_seating_arrangements?: boolean;
}

const guide = (
    id: string,
    title: string,
    steps: TourDefinition['steps'],
): TourDefinition => ({
    id,
    revision: 2,
    title,
    domain: 'setup',
    persona: 'staff-copilot',
    start: steps[0]?.id ?? 'overview',
    steps,
});

export function buildSetupRoomsGuide(props?: RoomsGuideProps | null): TourDefinition {
    const filters = props?.filters;
    const hasFilters = Boolean(filters?.search || filters?.kind || filters?.status);
    const rows = props?.rooms?.data;
    const hasList = Array.isArray(rows);
    const seatingEnabled = props?.enable_seating_arrangements === true;
    const title = seatingEnabled ? 'Rooms & Seating' : 'Campus Venues & Exam Rooms';
    return guide('page:Setup/Rooms/Index', `${title} Guide`, [
        {
            id: 'overview',
            title: 'Find a campus space',
            titleFil: 'Kamusta! Campus Venues & Exam Rooms',
            phase: 'overview',
            emotion: 'hi',
            text: !hasList
                ? 'Use the search, type, and status controls shown here to review campus spaces.'
                : rows.length > 0
                  ? 'Search by room name or code, or narrow this list by space kind or active status. Open a room to review its capacity and location details.'
                  : hasFilters
                    ? 'No spaces match the current search and filters. Clear or adjust them to broaden this list.'
                    : 'No spaces are listed yet. If Add room is available to you, use it to start a room record.',
            textFil: !hasList
                ? 'Kamusta! Kuya Xiam here. Gamitin ang search at status controls dito para i-review ang campus spaces.'
                : rows.length > 0
                  ? 'Kamusta! Kuya Xiam here. Pwede kang mag-search gamit ang room code o name, o i-review ang capacity ng bawat space.'
                  : hasFilters
                    ? 'Kamusta! Kuya Xiam here. Walang nag-match sa active filters—i-adjust o i-clear para makita ulit ang rooms.'
                    : 'Kamusta! Kuya Xiam here. Wala pang rooms sa listahan; gamitin ang Add room kung available sa account mo.',
            target: hasList ? { dataTour: 'setup-rooms-heading' } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'filter-rooms' } },
        },
        {
            id: 'filter-rooms',
            title: 'Search and filter spaces',
            titleFil: 'I-filter ang venue type at status',
            phase: 'workflow',
            emotion: 'talking-presenting',
            text: 'Use the search bar, venue type filter, status selector, and sorting controls to narrow down exam rooms, assembly venues, or offices.',
            textFil: 'Gamitin ang search bar, venue type, at active status filters dito para mahanap agad ang tamang exam room o venue.',
            target: hasList ? { dataTour: 'setup-rooms-search-filters' } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'use' } },
        },
        {
            id: 'use',
            title: 'Room records and their use',
            titleFil: 'Gamit ng room setup at Add room',
            phase: 'guidance',
            emotion: 'thinking',
            text: `${seatingEnabled ? 'Assigned seating is enabled for new sessions; room capacity remains the default until seats are explicitly assigned. ' : 'When assigned seating is unavailable, sessions use room capacity. '}A room record describes a space; configuring it does not assign it to an applicant or department.`,
            textFil: `${seatingEnabled ? 'Naka-enable ang assigned seating para sa bagong sessions, pero capacity pa rin ang default hanggang walang explicit seat assignment. ' : 'Room capacity ang gamit kapag hindi naka-on ang assigned seating. '}Space record lang ito—hindi ito automatic na nag-a-assign ng applicant.`,
            target: hasList ? { dataTour: 'setup-rooms-actions' } : null,
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function buildSetupRoomShowGuide(props?: RoomDetailGuideProps | null): TourDefinition {
    return guide('page:Setup/Rooms/Show', 'Room Details Guide', [
        {
            id: 'overview',
            title: 'Review this space',
            titleFil: 'Kamusta! Room Details Overview',
            phase: 'overview',
            emotion: 'hi',
            text: 'Review the configured room kind, active status, capacity, and location details. A room record describes a space; it does not assign the space to applicants or departments.',
            textFil: 'Kamusta! Kuya Xiam here. I-review dito ang space kind, status, capacity, at location details. Hindi ito nag-a-assign ng applicants o departments.',
            target: { dataTour: 'setup-room-detail-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'specifications' } },
        },
        {
            id: 'specifications',
            title: 'Venue specifications and actions',
            titleFil: 'Venue specs at room actions',
            phase: 'workflow',
            emotion: 'talking-presenting',
            text: 'Inspect the room code, building, floor, and capacity inside the Venue Specifications panel, or use Edit room in the top action bar when updating this space.',
            textFil: 'Silipin ang code, building, floor, at capacity dito sa Venue Specifications panel, o gamitin ang Edit room kapag may kailangang i-update.',
            target: { dataTour: 'setup-room-details-card' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'seating' } },
        },
        {
            id: 'seating',
            title: 'Seating capability',
            titleFil: 'Seating capability at header actions',
            phase: 'guidance',
            emotion: 'thinking',
            text: props?.enable_seating_arrangements
                ? 'Assigned seating is enabled for new sessions. Room settings describe capacity and available arrangements; they do not assign applicants to seats.'
                : 'Assigned seating is not enabled for new sessions, so sessions use room capacity. This room configuration does not assign applicants to the space.',
            textFil: props?.enable_seating_arrangements
                ? 'Enabled ang assigned seating para sa bagong sessions; magagamit ang menu sa itaas para mag-edit o gumawa ng arrangement, pero hindi ito agad nag-a-assign ng applicants.'
                : 'Naka-off ang assigned seating kaya room capacity ang gamit sa sessions. Hindi nag-a-assign ng applicants ang room config na ito.',
            target: { dataTour: 'setup-room-actions' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function buildSetupRoomCreateGuide(): TourDefinition {
    return guide('page:Setup/Rooms/Create', 'Add Room Guide', [
        {
            id: 'overview',
            title: 'Configure a space',
            titleFil: 'Kamusta! Magdagdag ng Bagong Room',
            phase: 'overview',
            emotion: 'hi',
            text: 'Enter a space kind, permanent code, name, capacity, and any building, floor, directions, or entrance-location details. You can replay this guide before changing the form.',
            textFil: 'Kamusta! Kuya Xiam here. Ilagay ang space kind, permanent code, pangalan, at capacity dito. Pwede mong i-replay ito bago mag-edit sa form.',
            target: { dataTour: 'setup-room-create-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'details-form' } },
        },
        {
            id: 'details-form',
            title: 'Fill space and GPS location details',
            titleFil: 'Kumpletuhin ang room details at doorway pin',
            phase: 'workflow',
            emotion: 'talking-presenting',
            text: 'Set the space kind, code, capacity, and optional doorway pin inside the main form panel so proctors and campus wayfinding stay accurate.',
            textFil: 'Piliin ang space kind, code, capacity, at optional entrance pin sa form card na ito para accurate ang campus wayfinding.',
            target: { dataTour: 'setup-room-form-basics' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'capacity' } },
        },
        {
            id: 'capacity',
            title: 'Capacity and seating',
            titleFil: 'I-check ang summary ng capacity at seating',
            phase: 'guidance',
            emotion: 'thinking',
            text: 'Capacity sets the upper limit used during exam scheduling. Exam rooms can use seating arrangements when the institutional feature is enabled; otherwise sessions use room capacity. Configuring a room does not assign applicants or seats, and this guide will not save the form.',
            textFil: 'Ipinapakita sa specifications card kung kailan gagamit ng seating grid o simple capacity. Guide lang ito at hindi magse-save ng form.',
            target: { dataTour: 'setup-room-form-specs' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function buildSetupRoomEditGuide(): TourDefinition {
    return guide('page:Setup/Rooms/Edit', 'Edit Room Guide', [
        {
            id: 'overview',
            title: 'Review the room configuration',
            titleFil: 'Kamusta! I-edit ang Room Setup',
            phase: 'overview',
            emotion: 'hi',
            text: 'Review the space kind, capacity, building, floor, directions, and entrance-location fields. Room code cannot be changed after creation. You can replay this guide before editing.',
            textFil: 'Kamusta! Kuya Xiam here. I-review ang space kind, capacity, at location fields. Hindi na napapalitan ang room code kapag na-create na.',
            target: { dataTour: 'setup-room-edit-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'edit-fields' } },
        },
        {
            id: 'edit-fields',
            title: 'Update capacity and active status',
            titleFil: 'I-update ang fields at active status',
            phase: 'workflow',
            emotion: 'talking-presenting',
            text: 'Adjust capacity, building directions, GPS coordinates, or active status inside the main form card without altering permanent room code.',
            textFil: 'I-update sa main form card na ito ang capacity, directions, doorway pin, o active status habang nananatiling fixed ang code.',
            target: { dataTour: 'setup-room-form-basics' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'capacity' } },
        },
        {
            id: 'capacity',
            title: 'Capacity and seating',
            titleFil: 'Specs summary bago mag-save',
            phase: 'guidance',
            emotion: 'thinking',
            text: 'Exam rooms support seating grids; other space kinds bypass them. Assigned-seating availability depends on the institution setting. Updating room details does not assign applicants or seats, and this guide will not save the form.',
            textFil: 'I-review ang operational summary sa card na ito. Tandaan na hindi ito nag-a-assign ng applicants o seats, at hindi magse-save ang guide na ito.',
            target: { dataTour: 'setup-room-form-specs' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}
