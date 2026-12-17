import { describe, expect, it } from 'vitest';
import {
    formatManilaDateTime,
    formatManilaScheduleInput,
    manilaScheduleDateKey,
    manilaScheduleTimeKey,
    toManilaDateTimeInput,
} from '../../resources/js/lib/date-utils.js';

describe('Release Day institutional schedule timezone', () => {
    it('hydrates datetime-local from the Manila wall clock, independent of the device timezone', () => {
        expect(toManilaDateTimeInput('2026-11-20T15:30:00.000Z')).toBe('2026-11-20T23:30');
        expect(formatManilaScheduleInput('2026-11-20T23:30')).toContain('11:30 PM');
    });

    it('retains nonzero seconds when hydrating an existing schedule', () => {
        expect(toManilaDateTimeInput('2026-11-20T15:30:45.000Z')).toBe('2026-11-20T23:30:45');
        expect(formatManilaScheduleInput('2026-11-20T23:30:45')).toContain('11:30:45 PM');
    });

    it('groups an instant crossing UTC midnight under the Manila calendar date and time', () => {
        const scheduledAt = '2026-11-20T16:30:00.000Z';

        expect(manilaScheduleDateKey(scheduledAt)).toBe('2026-11-21');
        expect(manilaScheduleTimeKey(scheduledAt)).toBe('00:30');
        expect(formatManilaDateTime(scheduledAt)).toContain('Nov 21, 2026');
    });

    it('formats timezone-bearing values by their instant without discarding the supplied offset', () => {
        expect(formatManilaScheduleInput('2026-11-20T23:30:00+09:00')).toContain('10:30 PM');
    });
});
