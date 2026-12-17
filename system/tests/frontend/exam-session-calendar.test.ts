import { describe, it, expect } from 'vitest';
import {
  groupSessionsByDate,
  groupSessionsByTime,
  getMonthGrid,
  resolveInitialSelectedDate,
  getSessionTimeRange,
} from '@/lib/exam-session-calendar.js';

describe('exam-session-calendar', () => {
  const mockSessions = [
    {
      id: 1,
      code: 'AY26-EXAM-02',
      date: '2026-10-28',
      starts_at: '2026-10-28 10:00:00',
      effective_end_at: '2026-10-28 11:30:00',
      start_time: '10:00',
      end_time: '11:30',
    },
    {
      id: 2,
      code: 'AY26-EXAM-01',
      date: '2026-10-28',
      starts_at: '2026-10-28 08:00:00',
      effective_end_at: '2026-10-28 09:30:00',
      start_time: '08:00',
      end_time: '09:30',
    },
    {
      id: 3,
      code: 'AY26-EXAM-03',
      date: '2026-10-29',
      starts_at: '2026-10-29 08:00:00',
      effective_end_at: '2026-10-29 09:30:00',
      start_time: '08:00',
      end_time: '09:30',
    },
  ];

  it('groups sessions by date and sorts them chronologically', () => {
    const groups = groupSessionsByDate(mockSessions);
    expect(groups).toHaveLength(2);

    expect(groups[0].date).toBe('2026-10-28');
    expect(groups[0].sessionCount).toBe(2);
    // Sessions within date sorted by time
    expect(groups[0].sessions[0].code).toBe('AY26-EXAM-01');
    expect(groups[0].sessions[1].code).toBe('AY26-EXAM-02');

    expect(groups[1].date).toBe('2026-10-29');
    expect(groups[1].sessionCount).toBe(1);
    expect(groups[1].sessions[0].code).toBe('AY26-EXAM-03');
  });

  it('resolves initial selected date correctly', () => {
    const groups = groupSessionsByDate(mockSessions);

    // Preferred date found
    expect(resolveInitialSelectedDate(groups, '2026-10-29')).toBe('2026-10-29');

    // Preferred date missing falls back to first date
    expect(resolveInitialSelectedDate(groups, '2026-10-31')).toBe('2026-10-28');

    // Null preferred falls back to first date
    expect(resolveInitialSelectedDate(groups, null)).toBe('2026-10-28');
  });

  it('formats session time range', () => {
    const session = mockSessions[0];
    const range = getSessionTimeRange(session);
    expect(range).toContain('10:00');
    expect(range).toContain('11:30');
  });

  it('groups exact ranges, start-only times, and missing times without inventing an end', () => {
    const groups = groupSessionsByTime([
      { id: 4, code: 'B', start_time: '09:00', end_time: '10:30' },
      { id: 5, code: 'A', start_time: '09:00', end_time: '10:30' },
      { id: 6, code: 'START', scheduled_at: '2026-10-28T13:15:00Z' },
      { id: 7, code: 'UNKNOWN' },
    ]);

    expect(groups.map(({ label, sessions }) => [label, sessions.map(({ code }) => code)])).toEqual([
      ['9:00 AM – 10:30 AM', ['B', 'A']],
      ['1:15 PM start', ['START']],
      ['Time not specified', ['UNKNOWN']],
    ]);

    const releaseGroups = groupSessionsByTime([
      { id: 1, scheduled_at: '2026-10-28T09:00:00Z', effective_end_at: '2026-10-28T10:30:00Z' },
    ], { startOnly: true });
    expect(releaseGroups[0].label).toBe('9:00 AM start');
    expect(releaseGroups[0].label).not.toContain('10:30');
  });

  it('keeps missing times undated rather than formatting them as midnight', () => {
    const groups = groupSessionsByDate([
      { id: 1, date: '2026-10-28', start_time: null },
      { id: 2, date: '2026-10-29', start_time: '08:00' },
      { id: 3, date: '2026-10-28', start_time: '08:00' },
    ]);

    expect(groups[0].date).toBe('2026-10-28');
    expect(groups[0].sessions.map(({ id }) => id)).toEqual([3, 1]);
    expect(groupSessionsByTime(groups[0].sessions).map(({ label }) => label)).toEqual(['8:00 AM start', 'Time not specified']);
  });

  it('builds date-only month boundaries and navigable month data', () => {
    const october = getMonthGrid('2026-10');
    expect(october[0]?.date).toBe('2026-09-27');
    const lastOctoberDay = october.at(-1);
    if (lastOctoberDay === undefined) {
      throw new Error('October month grid has no final day.');
    }
    expect(lastOctoberDay.date).toBe('2026-10-31');
    expect(october.filter(({ inMonth }) => inMonth)).toHaveLength(31);

    const february = getMonthGrid('2027-02');
    expect(february.filter(({ inMonth }) => inMonth)).toHaveLength(28);
    expect(getMonthGrid('2026-13')).toEqual([]);
  });

  it('uses caller-projected local date and time for instant-based sessions', () => {
    const sessions = [
      { id: 1, scheduled_at: '2026-10-28T23:30:00Z', localDate: '2026-10-29', localTime: '07:30' },
      { id: 2, scheduled_at: '2026-10-28T03:00:00Z', localDate: '2026-10-28', localTime: '11:00' },
    ];
    const groups = groupSessionsByDate(sessions, (session) => session.localDate, (session) => session.localTime);

    expect(groups.map((group) => group.date)).toEqual(['2026-10-28', '2026-10-29']);
    expect(groupSessionsByTime(groups[1].sessions, {
      startOnly: true,
      startTimeForSession: (session) => session.localTime,
    })[0].label).toBe('7:30 AM start');
  });
});
