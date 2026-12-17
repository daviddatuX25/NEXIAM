export const MAX_EXAM_SESSIONS_PER_BATCH = 50;

const MILLISECONDS_PER_DAY = 86_400_000;

function dateOrdinal(value) {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return null;
  }

  const [year, month, day] = value.split('-').map(Number);
  const date = new Date(0);
  date.setUTCHours(0, 0, 0, 0);
  date.setUTCFullYear(year, month - 1, day);

  if (
    date.getUTCFullYear() !== year ||
    date.getUTCMonth() !== month - 1 ||
    date.getUTCDate() !== day
  ) {
    return null;
  }

  return Math.floor(date.getTime() / MILLISECONDS_PER_DAY);
}

function dateAtOrdinal(ordinal) {
  const date = new Date(ordinal * MILLISECONDS_PER_DAY);
  return `${date.getUTCFullYear()}-${String(date.getUTCMonth() + 1).padStart(2, '0')}-${String(date.getUTCDate()).padStart(2, '0')}`;
}

function findRoom(rooms, id) {
  return rooms.find((room) => String(room.id) === String(id)) ?? null;
}

function roomLabel(room) {
  if (!room) return 'Room TBD';

  const label = String(room.label ?? room.name ?? `Room ${room.id}`);
  return label.replace(/\s+\(cap\.\s*[^)]+\)\s*$/i, '');
}

function roomCapacity(room) {
  const capacity = Number(room?.capacity);
  return Number.isFinite(capacity) && capacity >= 0 ? capacity : null;
}

function dailyRows(input) {
  const { rooms = [] } = input;

  if (input.roomStrategy === 'single_room') {
    const room = findRoom(rooms, input.singleRoomId);

    return (input.singleRoomBatches ?? []).map((batch, index) => ({
      key: batch.id ?? `shared-batch-${index + 1}`,
      roomId: input.singleRoomId,
      room,
      startTime: batch.start_time ?? '',
      endTime: batch.end_time ?? '',
    }));
  }

  if (input.roomStrategy === 'dedicated_rooms') {
    return (input.dedicatedBatches ?? []).map((batch, index) => ({
      key: batch.id ?? `dedicated-batch-${index + 1}`,
      roomId: batch.room_id,
      room: findRoom(rooms, batch.room_id),
      startTime: batch.start_time ?? '',
      endTime: batch.end_time ?? '',
    }));
  }

  if (input.roomStrategy === 'parallel_rooms') {
    const timeWindows = input.parallelTimeWindows ?? [];

    return timeWindows.flatMap((window, windowIndex) =>
      (input.parallelRoomIds ?? []).map((roomId) => {
        const room = findRoom(rooms, roomId);

        return {
          key: `parallel-window-${window.id ?? windowIndex + 1}-room-${roomId}`,
          roomId,
          room,
          startTime: window.start_time ?? '',
          endTime: window.end_time ?? '',
        };
      }),
    );
  }

  return [];
}

/**
 * Expand the configured daily room/time rows across an inclusive date range.
 * The preview is capped at the server's 50-row batch limit; `overLimit` keeps
 * the UI from ever treating that truncated preview as a valid submission.
 *
 * @param {Record<string, any>} input
 * @returns {{sessions: Array<Record<string, any>>, totalSessionCount: number, totalPlannedCapacity: number|null, rangeError: string|null, overLimit: boolean}}
 */
export function buildExamSessionBatch(input = {}) {
  const startOrdinal = dateOrdinal(input.startDate);
  const endOrdinal = dateOrdinal(input.endDate);

  if (startOrdinal === null || endOrdinal === null) {
    return {
      sessions: [],
      totalSessionCount: 0,
      totalPlannedCapacity: null,
      rangeError: 'Choose a valid start date and end date.',
      overLimit: false,
    };
  }

  if (endOrdinal < startOrdinal) {
    return {
      sessions: [],
      totalSessionCount: 0,
      totalPlannedCapacity: null,
      rangeError: 'End date must be on or after the start date.',
      overLimit: false,
    };
  }

  const dayCount = endOrdinal - startOrdinal + 1;
  const rows = dailyRows(input);
  const totalSessionCount = dayCount * rows.length;
  const overLimit = totalSessionCount > MAX_EXAM_SESSIONS_PER_BATCH;
  const previewCount = Math.min(totalSessionCount, MAX_EXAM_SESSIONS_PER_BATCH);
  const sequenceMatch = String(input.baseCode ?? '').trim().match(/^(.*?)-(\d+)$/);
  const sequencePrefix = sequenceMatch?.[1] || 'Batch';
  const firstSequence = sequenceMatch ? BigInt(sequenceMatch[2]) : BigInt(1);
  const codePrefix = String(input.codePrefix ?? '').trim().replace(/-+$/g, '');
  let capacityPerDay = 0;
  let allCapacitiesKnown = true;

  for (const row of rows) {
    const capacity = roomCapacity(row.room);
    if (capacity === null) {
      allCapacitiesKnown = false;
    } else {
      capacityPerDay += capacity;
    }
  }

  const sessions = [];

  for (let sourceIndex = 0; sourceIndex < previewCount; sourceIndex += 1) {
    const dayIndex = Math.floor(sourceIndex / rows.length);
    const rowIndex = sourceIndex % rows.length;
    const row = rows[rowIndex];
    const date = dateAtOrdinal(startOrdinal + dayIndex);
    const datePart = dayCount > 1 ? `-${date.replaceAll('-', '')}` : '';
    const sequence = (firstSequence + BigInt(rowIndex)).toString().padStart(2, '0');
    const coreCode = `${sequencePrefix}${datePart}-${sequence}`;
    const code = codePrefix ? `${codePrefix}-${coreCode}` : coreCode;

    sessions.push({
      key: `${date}:${row.key}`,
      source_index: sourceIndex,
      code,
      room_id: Number(row.roomId),
      room: row.room,
      room_name: roomLabel(row.room),
      building_name: row.room?.building ?? '',
      capacity: roomCapacity(row.room),
      starts_at: `${date} ${row.startTime}:00`,
      effective_end_at: `${date} ${row.endTime}:00`,
      start_time: row.startTime,
      end_time: row.endTime,
      date,
      seating_mode: input.seatingMode ?? 'simple_capacity',
      seating_arrangement_id: null,
      status: 'draft',
    });
  }

  return {
    sessions,
    totalSessionCount,
    totalPlannedCapacity: allCapacitiesKnown ? capacityPerDay * dayCount : null,
    rangeError: null,
    overLimit,
  };
}
