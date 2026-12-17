// @vitest-environment jsdom

import { afterEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import Downloads from '../../resources/js/Components/Admission/IcatApplicationFormDownloads.svelte';

const fitGuidance = 'The Email address does not fit the official ICAT form. Keep the saved value intact; use paper completion or ask the Registrar for print assistance.';

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

it('shows safe email-fit guidance from an asynchronous failed job', async () => {
  const fetch = vi.fn()
    .mockResolvedValueOnce(new Response(JSON.stringify({ status: 'queued', status_url: '/jobs/1' }), { status: 200 }))
    .mockResolvedValueOnce(new Response(JSON.stringify({
      status: 'failed',
      safe_error: 'icat_email_does_not_fit',
      message: fitGuidance,
    }), { status: 200 }));
  vi.stubGlobal('fetch', fetch);

  render(Downloads, { props: { attemptId: 42, combinedTemplateId: 7, permitTemplateId: null } });
  await fireEvent.click(screen.getByRole('button', { name: /Download ICAT Form 1a \/ 1b/ }));

  expect((await screen.findByRole('alert', {}, { timeout: 3000 })).textContent).toContain(fitGuidance);
});

it('retains compatibility with the legacy email_fit_guidance response field', async () => {
  const fetch = vi.fn().mockResolvedValueOnce(new Response(JSON.stringify({
    status: 'failed',
    email_fit_guidance: fitGuidance,
  }), { status: 200 }));
  vi.stubGlobal('fetch', fetch);

  render(Downloads, { props: { attemptId: 42, combinedTemplateId: 7, permitTemplateId: null } });
  await fireEvent.click(screen.getByRole('button', { name: /Download ICAT Form 1a \/ 1b/ }));

  expect((await screen.findByRole('alert')).textContent).toContain(fitGuidance);
});

it('shows safe email-fit guidance from a validation 422 response', async () => {
  const fetch = vi.fn().mockResolvedValueOnce(new Response(JSON.stringify({
    errors: { document: [fitGuidance] },
  }), { status: 422 }));
  vi.stubGlobal('fetch', fetch);

  render(Downloads, { props: { attemptId: 42, combinedTemplateId: 7, permitTemplateId: null } });
  await fireEvent.click(screen.getByRole('button', { name: /Download ICAT Form 1a \/ 1b/ }));

  await waitFor(() => expect(screen.getByRole('alert').textContent).toContain(fitGuidance));
});

it('shows a recoverable queue error when the queue response JSON is null', async () => {
  const fetch = vi.fn().mockResolvedValueOnce(new Response('null', { status: 200 }));
  vi.stubGlobal('fetch', fetch);

  render(Downloads, { props: { attemptId: 42, combinedTemplateId: 7, permitTemplateId: null } });
  await fireEvent.click(screen.getByRole('button', { name: /Download ICAT Form 1a \/ 1b/ }));

  const alert = await screen.findByRole('alert');
  expect(alert.textContent).toContain('The ICAT form could not be queued. Please retry.');
});

it('shows a recoverable render error when the polled job response JSON is null', async () => {
  const fetch = vi.fn()
    .mockResolvedValueOnce(new Response(JSON.stringify({ status: 'queued', status_url: '/jobs/1' }), { status: 200 }))
    .mockResolvedValueOnce(new Response('null', { status: 200 }));
  vi.stubGlobal('fetch', fetch);

  render(Downloads, { props: { attemptId: 42, combinedTemplateId: 7, permitTemplateId: null } });
  await fireEvent.click(screen.getByRole('button', { name: /Download ICAT Form 1a \/ 1b/ }));

  const alert = await screen.findByRole('alert', {}, { timeout: 3000 });
  expect(alert.textContent).toContain('The ICAT form could not be rendered. Please retry.');
});
