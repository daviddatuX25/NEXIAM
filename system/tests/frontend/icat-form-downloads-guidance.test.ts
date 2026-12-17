// @vitest-environment jsdom

import { afterEach, expect, it, vi } from 'vitest';
import { cleanup, render, screen } from '@testing-library/svelte';
import Downloads from '../../resources/js/Components/Admission/IcatApplicationFormDownloads.svelte';

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

it('shows policy-neutral, accessible ICAT paper guidance without submitting a request', () => {
  const fetch = vi.fn();
  vi.stubGlobal('fetch', fetch);

  render(Downloads, {
    props: { attemptId: 42, combinedTemplateId: null, permitTemplateId: null },
  });

  expect(screen.getByRole('heading', { name: 'Before completing Form 1a / 1b' })).toBeTruthy();
  expect(screen.getByText(/complete the applicable applicant fields in Form 1a clearly and legibly/i)).toBeTruthy();
  expect(screen.getByText(/leave personnel-only fields for authorized staff/i)).toBeTruthy();
  expect(screen.getByText(/already have a paper form\? complete it by hand; you do not need to print another copy/i)).toBeTruthy();
  expect(screen.getByText(/Your submitted online application is already recorded\. This guide does not submit another application\. Follow the Registrar’s instructions about any paper form you need to provide\. Downloading and printing a copy are optional\./)).toBeTruthy();
  expect(screen.getByText(/copy Form 1b date, room, and time only from the current published exam schedule/i)).toBeTruthy();
  expect(screen.getByText(/Do not use draft, tentative, cancelled, or unpublished details/i)).toBeTruthy();
  expect(fetch).not.toHaveBeenCalled();
});

it('uses Form 1b-only guidance when only the published permit is available', () => {
  render(Downloads, {
    props: { attemptId: 42, combinedTemplateId: null, permitTemplateId: 9 },
  });

  expect(screen.getByRole('heading', { name: 'Before completing Form 1b permit' })).toBeTruthy();
  expect(screen.getByText(/Copy the Form 1b date, room, and time only from the current published exam schedule/i)).toBeTruthy();
  expect(screen.getByText(/Do not use draft, tentative, cancelled, or unpublished details/i)).toBeTruthy();
  expect(screen.queryByText(/Form 1a clearly and legibly/i)).toBeNull();
});
