import { describe, expect, it } from 'vitest';
import { buildExamSessionBatch } from '@/lib/exam-session-batch.js';
import { groupSessionsByDate } from '@/lib/exam-session-calendar.js';

const rooms = [
  { id: 11, code: 'RM-104', name: 'ITBR 104', label: 'ITBR 104 (cap. 30)', capacity: 30 },
  { id: 12, code: 'RM-105', name: 'ITBR 105', label: 'ITBR 105 (cap. 40)', capacity: 40 },
];

const timeBatches = [
  { id: 'batch-am', start_time: '08:00', end_time: '09:30' },
  { id: 'batch-mid', start_time: '10:00', end_time: '11:30' },
  { id: 'batch-pm', start_time: '13:00', end_time: '14:30' },
];

describe('exam-session-batch', () => {
  it('expands each daily batch over both inclusive dates with stable submitted indexes and unique codes', () => {
    const result = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-29',
      baseCode: 'Batch-01',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches,
    });

    expect(result.rangeError).toBeNull();
    expect(result.overLimit).toBe(false);
    expect(result.totalSessionCount).toBe(6);
    expect(result.totalPlannedCapacity).toBe(180);
    expect(result.sessions.map((session) => session.source_index)).toEqual([0, 1, 2, 3, 4, 5]);
    expect(result.sessions.map((session) => session.date)).toEqual([
      '2026-10-28',
      '2026-10-28',
      '2026-10-28',
      '2026-10-29',
      '2026-10-29',
      '2026-10-29',
    ]);
    expect(result.sessions.map((session) => session.code)).toEqual([
      'Batch-20261028-01',
      'Batch-20261028-02',
      'Batch-20261028-03',
      'Batch-20261029-01',
      'Batch-20261029-02',
      'Batch-20261029-03',
    ]);
    expect(new Set(result.sessions.map((session) => session.code)).size).toBe(6);
    expect(result.sessions[0].starts_at).toBe('2026-10-28 08:00:00');
    expect(result.sessions[3].effective_end_at).toBe('2026-10-29 09:30:00');
    expect(result.sessions[0].room_name).toBe('ITBR 104');
    const groups = groupSessionsByDate(result.sessions);
    expect(groups.map((group) => [group.date, group.sessionCount])).toEqual([
      ['2026-10-28', 3],
      ['2026-10-29', 3],
    ]);
  });

  it('uses unqualified sequence codes for one day and date-qualified sequences for multiple dates', () => {
    const singleDay = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-28',
      baseCode: 'Batch-01',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 3),
    });
    expect(singleDay.sessions.map((session) => session.code)).toEqual([
      'Batch-01',
      'Batch-02',
      'Batch-03',
    ]);

    const prefixed = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-28',
      baseCode: 'Batch-01',
      codePrefix: 'Campus',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 2),
    });
    expect(prefixed.sessions.map((session) => session.code)).toEqual([
      'Campus-Batch-01',
      'Campus-Batch-02',
    ]);

    const multiDate = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-29',
      baseCode: 'Batch-01',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 2),
    });
    expect(multiDate.sessions.map((session) => session.code)).toEqual([
      'Batch-20261028-01',
      'Batch-20261028-02',
      'Batch-20261029-01',
      'Batch-20261029-02',
    ]);

    const prefixedMultiDate = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-29',
      baseCode: 'Batch-01',
      codePrefix: 'Campus',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 1),
    });
    expect(prefixedMultiDate.sessions.map((session) => session.code)).toEqual([
      'Campus-Batch-20261028-01',
      'Campus-Batch-20261029-01',
    ]);
  });

  it('uses unique generated codes for every strategy without room or strategy suffixes', () => {
    const single = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-28',
      baseCode: 'Batch-04',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 2),
    });
    const dedicated = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-28',
      baseCode: 'Batch-04',
      roomStrategy: 'dedicated_rooms',
      rooms,
      dedicatedBatches: [
        { id: 'morning', start_time: '08:00', end_time: '09:30', room_id: 11 },
        { id: 'afternoon', start_time: '10:00', end_time: '11:30', room_id: 12 },
      ],
    });
    const parallel = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-28',
      baseCode: 'Batch-04',
      roomStrategy: 'parallel_rooms',
      rooms,
      parallelRoomIds: [11, 12],
      parallelTimeWindows: [
        { id: 'morning', start_time: '08:00', end_time: '09:30' },
      ],
    });

    for (const result of [single, dedicated, parallel]) {
      expect(new Set(result.sessions.map((session) => session.code)).size).toBe(result.sessions.length);
    }
    expect(dedicated.sessions.map((session) => session.code)).toEqual(['Batch-04', 'Batch-05']);
    expect(parallel.sessions.map((session) => session.code)).toEqual(['Batch-04', 'Batch-05']);
    expect(parallel.sessions.map((session) => session.room_id)).toEqual([11, 12]);
  });

  it('increments long suggested sequences without number precision loss', () => {
    const result = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-28',
      baseCode: 'Batch-9007199254740992',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 2),
    });

    expect(result.sessions.map((session) => session.code)).toEqual([
      'Batch-9007199254740992',
      'Batch-9007199254740993',
    ]);
  });

  it('expands multiple parallel windows across selected rooms in date-window-room order', () => {
    const result = buildExamSessionBatch({
      startDate: '2026-10-28',
      endDate: '2026-10-29',
      baseCode: 'Batch-01',
      roomStrategy: 'parallel_rooms',
      rooms,
      parallelRoomIds: [12, 11],
      parallelTimeWindows: [
        { id: 'morning', start_time: '08:00', end_time: '09:30' },
        { id: 'afternoon', start_time: '13:00', end_time: '14:30' },
      ],
    });

    expect(result.totalSessionCount).toBe(8);
    expect(result.sessions.map(({ date, start_time, room_id, source_index }) => [
      date,
      start_time,
      room_id,
      source_index,
    ])).toEqual([
      ['2026-10-28', '08:00', 12, 0],
      ['2026-10-28', '08:00', 11, 1],
      ['2026-10-28', '13:00', 12, 2],
      ['2026-10-28', '13:00', 11, 3],
      ['2026-10-29', '08:00', 12, 4],
      ['2026-10-29', '08:00', 11, 5],
      ['2026-10-29', '13:00', 12, 6],
      ['2026-10-29', '13:00', 11, 7],
    ]);
    expect(result.sessions.map((session) => session.code)).toEqual([
      'Batch-20261028-01',
      'Batch-20261028-02',
      'Batch-20261028-03',
      'Batch-20261028-04',
      'Batch-20261029-01',
      'Batch-20261029-02',
      'Batch-20261029-03',
      'Batch-20261029-04',
    ]);
  });

  it('preserves leap-day expansion across inclusive ranges', () => {
    const leapDays = buildExamSessionBatch({
      startDate: '2028-02-28',
      endDate: '2028-03-01',
      baseCode: 'Batch-01',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches.slice(0, 1),
    });
    expect(leapDays.sessions.map((session) => session.date)).toEqual([
      '2028-02-28',
      '2028-02-29',
      '2028-03-01',
    ]);
    expect(leapDays.sessions.map((session) => session.code)).toEqual([
      'Batch-20280228-01',
      'Batch-20280229-01',
      'Batch-20280301-01',
    ]);
  });

  it('rejects reversed date ranges and flags limits without returning a truncated valid batch', () => {
    const reversed = buildExamSessionBatch({
      startDate: '2026-10-29',
      endDate: '2026-10-28',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches,
    });
    expect(reversed.rangeError).toBe('End date must be on or after the start date.');
    expect(reversed.sessions).toEqual([]);

    const oversized = buildExamSessionBatch({
      startDate: '2026-01-01',
      endDate: '2026-02-20',
      baseCode: 'BATCH-02',
      roomStrategy: 'single_room',
      rooms,
      singleRoomId: 11,
      singleRoomBatches: timeBatches,
    });
    expect(oversized.overLimit).toBe(true);
    expect(oversized.totalSessionCount).toBe(153);
    expect(oversized.sessions).toHaveLength(50);
    expect(oversized.sessions[49].source_index).toBe(49);
  });
});
