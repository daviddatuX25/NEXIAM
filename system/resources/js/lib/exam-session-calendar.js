import { formatDate, formatTime, formatTimeRange } from './date-utils.js';

/**
 * Group sessions by date, with optional caller-projected local date/time facts.
 *
 * @param {Array<Record<string, any>>} sessions
 * @param {(session: Record<string, any>) => string|null} [dateForSession]
 * @param {(session: Record<string, any>) => string|null} [timeForSession]
 * @returns {Array<{date: string, label: string, weekday: string, dayNumber: number, sessionCount: number, sessions: Array<any>}>}
 */
export function groupSessionsByDate(sessions = [], dateForSession = defaultSessionDate, timeForSession = null) {
  if (!Array.isArray(sessions) || sessions.length === 0) {
    return [];
  }

  const map = new Map();
  for (const session of sessions) {
    const dateKey = dateForSession(session) || 'undated';
    if (!map.has(dateKey)) {
      map.set(dateKey, []);
    }
    map.get(dateKey).push(session);
  }

  const sortedDateKeys = Array.from(map.keys()).sort((a, b) => {
    if (a === 'undated') return 1;
    if (b === 'undated') return -1;
    return a.localeCompare(b);
  });

  return sortedDateKeys.map((dateKey) => {
    const list = map.get(dateKey) || [];
    list.sort((a, b) => {
      const timeA = timeForSession ? (timeForSession(a) ?? '99:99') : getSessionStartSortValue(a);
      const timeB = timeForSession ? (timeForSession(b) ?? '99:99') : getSessionStartSortValue(b);
      const cmp = timeA.localeCompare(timeB);
      if (cmp !== 0) return cmp;
      const identityA = a.id ?? a.code ?? a.key ?? '';
      const identityB = b.id ?? b.code ?? b.key ?? '';
      return typeof identityA === 'number' && typeof identityB === 'number'
        ? identityA - identityB
        : String(identityA).localeCompare(String(identityB));
    });

    let weekday = '—';
    let dayNumber = 0;
    let label = 'Undated sessions';
    if (dateKey !== 'undated') {
      label = formatDate(dateKey, 'long');
      const date = parseCalendarDate(dateKey);
      if (date) {
        weekday = date.toLocaleDateString(undefined, { weekday: 'short' });
        dayNumber = date.getDate();
      }
    }

    return { date: dateKey, label, weekday, dayNumber, sessionCount: list.length, sessions: list };
  });
}

function defaultSessionDate(session) {
  if (session.date) return session.date;
  const instant = session.starts_at ?? session.scheduled_at;
  return typeof instant === 'string' ? instant.match(/^(\d{4}-\d{2}-\d{2})/)?.[1] ?? null : null;
}

function getSessionStartSortValue(session) {
  const value = session.start_time ?? session.starts_at ?? session.scheduled_at;
  if (typeof value !== 'string' || !value) return '99:99';
  const time = value.includes('T') || value.includes(' ') ? value.slice(11, 16) : value.slice(0, 5);
  return /^\d{2}:\d{2}$/.test(time) ? time : '99:99';
}

function parseCalendarDate(dateKey) {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateKey);
  if (!match) return null;
  const year = Number(match[1]);
  const month = Number(match[2]) - 1;
  const day = Number(match[3]);
  const date = new Date(year, month, day, 12);
  return date.getFullYear() === year && date.getMonth() === month && date.getDate() === day ? date : null;
}

/**
 * Resolve the selected date from available groups.
 *
 * @param {Array<{date: string}>} groups
 * @param {string|null} preferredDate
 * @returns {string|null}
 */
export function resolveInitialSelectedDate(groups = [], preferredDate = null) {
  if (!groups || groups.length === 0) {
    return null;
  }
  if (preferredDate && groups.some((g) => g.date === preferredDate)) {
    return preferredDate;
  }
  return groups[0]?.date ?? null;
}

/**
 * Get human readable time range for a session.
 *
 * @param {Record<string, any>} session
 * @returns {string}
 */
export function getSessionTimeRange(session) {
  const start = session.start_time ?? session.starts_at;
  const end = session.end_time ?? session.effective_end_at;
  if (start && end) return formatTimeRange(extractTime(start), extractTime(end));
  return start ? formatTimeRange(extractTime(start), null) : 'Time not specified';
}

/**
 * Group a selected date's sessions by exact, truthful time facts.
 *
 * @param {{startOnly?: boolean, startTimeForSession?: (session: Record<string, any>) => string|null}} options
 * @returns {Array<{key: string, label: string, sessions: Array<any>}>}
 */
export function groupSessionsByTime(sessions = [], { startOnly = false, startTimeForSession = null } = {}) {
  const groups = new Map();
  for (const session of sessions) {
    const start = startTimeForSession
      ? startTimeForSession(session)
      : session.start_time ?? session.starts_at ?? session.scheduled_at ?? null;
    const end = startOnly ? null : session.end_time ?? session.effective_end_at ?? null;
    const startTime = start ? extractTime(start) : '';
    const endTime = end ? extractTime(end) : '';
    const key = startTime ? `${startOnly ? 'start' : 'range'}:${startTime}:${endTime}` : 'unknown';
    if (!groups.has(key)) {
      const label = startOnly
        ? (startTime ? `${formatTime(startTime)} start` : 'Time not specified')
        : (startTime && endTime ? formatTimeRange(startTime, endTime) : startTime ? `${formatTime(startTime)} start` : 'Time not specified');
      groups.set(key, { key, label, sessions: [] });
    }
    groups.get(key).sessions.push(session);
  }
  const result = Array.from(groups.values());
  for (const group of result) {
    group.sessions.sort((a, b) => {
      const identityA = a.id ?? a.code ?? a.key ?? '';
      const identityB = b.id ?? b.code ?? b.key ?? '';
      return typeof identityA === 'number' && typeof identityB === 'number'
        ? identityA - identityB
        : String(identityA).localeCompare(String(identityB));
    });
  }
  return result.sort((a, b) => {
    if (a.key === 'unknown') return b.key === 'unknown' ? 0 : 1;
    if (b.key === 'unknown') return -1;
    const timeA = startTimeForSession ? (startTimeForSession(a.sessions[0]) ?? '99:99') : getSessionStartSortValue(a.sessions[0] ?? {});
    const timeB = startTimeForSession ? (startTimeForSession(b.sessions[0]) ?? '99:99') : getSessionStartSortValue(b.sessions[0] ?? {});
    return timeA.localeCompare(timeB) || a.key.localeCompare(b.key);
  });
}

function extractTime(value) {
  if (typeof value !== 'string') return '';
  const time = value.includes('T') || value.includes(' ') ? value.slice(11, 16) : value.slice(0, 5);
  return /^\d{2}:\d{2}$/.test(time) ? time : '';
}

/**
 * Build a Sunday-first, date-only month grid with enough whole weeks to contain the month.
 *
 * @param {string} month YYYY-MM
 * @returns {Array<{date: string, day: number, inMonth: boolean, accessibleLabel: string}>}
 */
export function getMonthGrid(month) {
  const match = /^(\d{4})-(\d{2})$/.exec(month ?? '');
  if (!match) return [];
  const year = Number(match[1]);
  const monthIndex = Number(match[2]) - 1;
  if (monthIndex < 0 || monthIndex > 11) return [];
  const first = new Date(year, monthIndex, 1, 12);
  const gridStart = new Date(year, monthIndex, 1 - first.getDay(), 12);
  const daysInMonth = new Date(year, monthIndex + 1, 0, 12).getDate();
  const cellCount = Math.ceil((first.getDay() + daysInMonth) / 7) * 7;
  return Array.from({ length: cellCount }, (_, index) => {
    const date = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + index, 12);
    const dateString = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    return {
      date: dateString,
      day: date.getDate(),
      inMonth: date.getMonth() === monthIndex,
      accessibleLabel: date.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }),
    };
  });
}
