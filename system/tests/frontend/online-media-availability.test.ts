// @vitest-environment jsdom

import { cleanup, render } from '@testing-library/svelte';
import { afterEach, expect, it } from 'vitest';
import ReleaseDay from '../../resources/js/Pages/Applicant/ReleaseDay.svelte';

afterEach(cleanup);

it('does not offer applicant join credentials while media health is unverified', () => {
    const view = render(ReleaseDay, {
        page_state: 'ready',
        release_day: {
            appointment: null,
            completion: { completed: false, completed_at: null },
            decision: { state: 'unrecorded', recorded_at: null },
            follow_ups: [],
            result: { available: false, href: null, unavailable_reason: null, review_available: false },
            program_choice: { available: false, href: null, unavailable_reason: null },
            online_encounter: {
                status: 'unavailable',
                join_available: false,
                href: null,
                unavailable_reason: 'Online consultation is unavailable: live health was not verified.',
                access_starts_at: null,
                access_ends_at: null,
            },
        },
    });
    expect(view.getByText('Online consultation is unavailable: live health was not verified.')).toBeTruthy();
    expect(view.queryByRole('link', { name: 'Join online encounter' })).toBeNull();
});
