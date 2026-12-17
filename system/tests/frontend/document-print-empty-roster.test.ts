// @vitest-environment jsdom

import { cleanup, fireEvent, render, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const { getCachedJobMock, savePrintJobMock } = vi.hoisted(() => ({
  getCachedJobMock: vi.fn(),
  savePrintJobMock: vi.fn(),
}));

vi.mock('@/lib/printQueue.js', () => ({
  getCachedJob: getCachedJobMock,
  markJobPrinted: vi.fn(),
  savePrintJob: savePrintJobMock,
}));

import DocumentPrintManagerModal from '@/Components/DocumentTemplate/DocumentPrintManagerModal.svelte';

describe('DocumentPrintManagerModal attendance roster preflight', () => {
  let fetchCalls: string[];
  let preflightStatus: number;
  let preflightPayload: Record<string, unknown>;

  beforeEach(() => {
    fetchCalls = [];
    preflightStatus = 200;
    preflightPayload = {
      grain: 'session',
      count: 0,
      empty_message: 'No examinees are assigned to this exam session. Assign examinees before printing its attendance sheet.',
    };
    getCachedJobMock.mockReset().mockResolvedValue(null);
    savePrintJobMock.mockReset();

    const fetchMock = vi.fn(async (url: string | URL | Request) => {
      const requestUrl = String(url);
      fetchCalls.push(requestUrl);

      if (requestUrl.includes('/document-printing/preflight')) {
        return {
          ok: preflightStatus < 400,
          status: preflightStatus,
          json: async () => preflightPayload,
        };
      }

      return {
        ok: true,
        status: 200,
        json: async () => ({ sessions: [], applicants: [], items: [], cycles: [], programs: [] }),
      };
    });
    vi.stubGlobal('fetch', fetchMock);
  });

  afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
  });

  it('shows an explicit empty-roster state and does not request PDF rendering', async () => {
    const view = render(DocumentPrintManagerModal, {
      props: {
        open: true,
        sessionId: 42,
        sessionKind: 'exam',
        template: {
          id: 3,
          name: 'Official Room Seating and Attendance Sheet',
          surface_key: 'session_attendance_sheet',
          grain: 'session',
          mode: 'docx',
          paper_size: 'letter',
          orientation: 'landscape',
        },
      },
    });

    await fireEvent.click(view.getByRole('button', { name: 'Generate & Preview PDF' }));

    expect(await view.findByText('No roster to print')).toBeTruthy();
    expect(view.getByText(/No examinees are assigned to this exam session/)).toBeTruthy();
    await waitFor(() => {
      expect(fetchCalls).toContain('/document-printing/preflight');
    });
    expect(getCachedJobMock).not.toHaveBeenCalled();
    expect(fetchCalls).not.toContain('/document-printing/render');
  });

  it('does not show a cached PDF after the current preflight denies access', async () => {
    preflightStatus = 403;
    preflightPayload = { message: 'You are no longer authorized to print this roster.' };
    getCachedJobMock.mockResolvedValue({
      blob: new Blob(['previously authorized PDF'], { type: 'application/pdf' }),
      id: 91,
      filename: 'cached-roster.pdf',
    });

    const view = render(DocumentPrintManagerModal, {
      props: {
        open: true,
        sessionId: 42,
        sessionKind: 'exam',
        template: {
          id: 3,
          name: 'Official Room Seating and Attendance Sheet',
          surface_key: 'session_attendance_sheet',
          grain: 'session',
          mode: 'docx',
          paper_size: 'letter',
          orientation: 'landscape',
        },
      },
    });

    await fireEvent.click(view.getByRole('button', { name: 'Generate & Preview PDF' }));

    expect(await view.findByText('You are no longer authorized to print this roster.')).toBeTruthy();
    expect(getCachedJobMock).not.toHaveBeenCalled();
    expect(fetchCalls).not.toContain('/document-printing/render');
  });
  it('retains local cache behavior for non-ICAT documents', async () => {
    const filename = 'Official-Attendance-Roster.pdf';
    preflightPayload = {
      grain: 'session',
      count: 1,
      empty_message: null,
      download_filename_template: null,
      download_filename: filename,
    };
    getCachedJobMock.mockResolvedValue({
      blob: new Blob(['cached non-ICAT PDF'], { type: 'application/pdf' }),
      id: 41,
      filename,
    });
    vi.stubGlobal('URL', class extends URL {
      static createObjectURL = vi.fn(() => 'blob:non-icat-cache');
      static revokeObjectURL = vi.fn();
    });
    const view = render(DocumentPrintManagerModal, {
      props: {
        open: true,
        sessionId: 42,
        sessionKind: 'exam',
        template: {
          id: 3,
          name: 'Official Room Seating and Attendance Sheet',
          surface_key: 'session_attendance_sheet',
          grain: 'session',
          mode: 'docx',
        },
      },
    });
    await fireEvent.click(view.getByRole('button', { name: 'Generate & Preview PDF' }));
    const downloadLink = await view.findByRole('link', { name: 'Download PDF' });
    expect(downloadLink.getAttribute('download')).toBe(filename);
    expect(getCachedJobMock).toHaveBeenCalledOnce();
    expect(getCachedJobMock.mock.calls[0][0]).toContain(filename);
    expect(fetchCalls).not.toContain('/document-printing/render');
  });
  it('bypasses a stale same-filename ICAT cache and downloads the current server PDF', async () => {
    const pattern = '{{application_number}} - ICAT Application Form';
    const filename = 'ICAT-TC2026-00042 - ICAT Application Form.pdf';
    const staleBlob = new Blob(['stale cached PDF'], { type: 'application/pdf' });
    const currentBlob = new Blob(['current server PDF'], { type: 'application/pdf' });
    fetchCalls = [];
    preflightPayload = {
      grain: 'student',
      count: 1,
      empty_message: null,
      download_filename_template: pattern,
      download_filename: filename,
    };
    getCachedJobMock.mockResolvedValue({ blob: staleBlob, id: 41, filename });
    vi.stubGlobal('URL', class extends URL {
      static createObjectURL = vi.fn((blob: Blob) => blob === currentBlob ? 'blob:current-server-pdf' : 'blob:stale-cache');
      static revokeObjectURL = vi.fn();
    });
    vi.stubGlobal('fetch', vi.fn(async (url: string | URL | Request) => {
      const requestUrl = String(url);
      fetchCalls.push(requestUrl);
      if (requestUrl.includes('/document-printing/preflight')) {
        return { ok: true, status: 200, json: async () => preflightPayload };
      }
      if (requestUrl.includes('/document-printing/render')) {
        return { ok: true, status: 202, json: async () => ({ job_id: 42, status: 'queued', stage: 'resolving', status_url: '/document-printing/jobs/42', download_url: '/document-printing/jobs/42/download' }) };
      }
      if (requestUrl.includes('/document-printing/jobs/42') && !requestUrl.includes('/download')) {
        return {
          ok: true,
          status: 200,
          json: async () => ({
            job_id: 42,
            status: 'ready',
            filename,
            stage: null,
            progress: { settled_count: 1, total_count: 1 },
            download_url: '/document-printing/jobs/42/download',
          }),
        };
      }
      if (requestUrl.includes('/document-printing/jobs/42/download')) {
        return {
          ok: true,
          status: 200,
          headers: { get: (header: string) => header.toLowerCase() === 'content-disposition' ? `attachment; filename="${filename}"` : null },
          blob: async () => currentBlob,
        };
      }
      return { ok: false, status: 404, json: async () => ({ message: 'Unexpected request' }) };
    }));
    const view = render(DocumentPrintManagerModal, {
      props: {
        open: true,
        attemptIds: [42],
        template: {
          id: 7,
          name: 'Official ICAT Application Form',
          surface_key: 'icat_application_form',
          grain: 'student',
          mode: 'docx',
        },
      },
    });
    await fireEvent.click(view.getByRole('button', { name: 'Generate & Preview PDF' }));
    await waitFor(() => {
      const downloadLink = view.getByRole('link', { name: 'Download PDF' });
      expect(downloadLink.getAttribute('download')).toBe(filename);
      expect(downloadLink.getAttribute('href')).toBe('blob:current-server-pdf');
    }, { timeout: 5000 });
    expect(getCachedJobMock).not.toHaveBeenCalled();
    expect(savePrintJobMock).not.toHaveBeenCalled();
    expect(fetchCalls).toContain('/document-printing/render');
    expect(fetchCalls).toContain('/document-printing/jobs/42');
    expect(fetchCalls).toContain('/document-printing/jobs/42/download');
  });
  it('uses the ready job filename for the Registrar manager download action', async () => {
    const pattern = '{{application_number}} - ICAT Application Form';
    const filename = 'ICAT-TC2026-00042 - ICAT Application Form.pdf';
    fetchCalls = [];
    preflightPayload = {
      grain: 'student',
      count: 1,
      empty_message: null,
      download_filename_template: pattern,
      download_filename: filename,
    };
    getCachedJobMock.mockResolvedValue(null);
    vi.stubGlobal('fetch', vi.fn(async (url: string | URL | Request) => {
      const requestUrl = String(url);
      fetchCalls.push(requestUrl);
      if (requestUrl.includes('/document-printing/preflight')) {
        return { ok: true, status: 200, json: async () => preflightPayload };
      }
      if (requestUrl.includes('/document-printing/render')) {
        return {
          ok: true,
          status: 200,
          json: async () => ({
            status: 'ready',
            job_id: 42,
            status_url: '/document-printing/jobs/42',
            download_url: '/document-printing/jobs/42/download',
            filename,
          }),
        };
      }
      if (requestUrl.includes('/document-printing/jobs/42/download')) {
        return {
          ok: true,
          status: 200,
          headers: { get: (header: string) => header.toLowerCase() === 'content-disposition' ? `attachment; filename="${filename}"` : null },
          blob: async () => new Blob(['ready PDF'], { type: 'application/pdf' }),
        };
      }

      return {
        ok: true,
        status: 200,
        json: async () => ({
          job_id: 42,
          status: 'ready',
          filename,
          stage: null,
          progress: { settled_count: 1, total_count: 1 },
        }),
      };
    }));

    const view = render(DocumentPrintManagerModal, {
      props: {
        open: true,
        attemptIds: [42],
        template: {
          id: 7,
          name: 'Official ICAT Application Form',
          surface_key: 'icat_application_form',
          grain: 'student',
          mode: 'docx',
        },
      },
    });

    await fireEvent.click(view.getByRole('button', { name: 'Generate & Preview PDF' }));
    await waitFor(() => {
      expect(view.getByRole('link', { name: 'Download PDF' }).getAttribute('download')).toBe(filename);
    }, { timeout: 5000 });
    expect(getCachedJobMock).not.toHaveBeenCalled();
    expect(fetchCalls).toContain('/document-printing/render');
    expect(fetchCalls).toContain('/document-printing/jobs/42/download');
  });
});
