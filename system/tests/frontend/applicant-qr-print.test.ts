// @vitest-environment jsdom

import { afterEach, describe, expect, it, vi } from 'vitest';
import { downloadApplicantQrPdf, printApplicantQr } from '../../resources/js/lib/applicant-qr-print.js';

afterEach(() => {
  vi.restoreAllMocks();
});

type ApplicantPrintWindow = EventTarget & {
  location: { href: string };
  focus: () => void;
  print: () => void;
};

function createPrintDocument({ hasQrCodes = true, qrCodeCount = 2 } = {}) {
  const documentRef = document;
  const iframe = documentRef.createElement('iframe');
  const printDocument = documentRef.implementation.createHTMLDocument();
  const printWindow: ApplicantPrintWindow = Object.assign(new EventTarget(), {
    location: { href: 'about:blank' },
    focus: vi.fn(),
    print: vi.fn(),
  });
  const printable = printDocument.createElement('main');
  printable.setAttribute('data-applicant-qr-print', '');
  if (hasQrCodes) {
    for (let index = 0; index < qrCodeCount; index++) {
      printable.append(printDocument.createElement('svg'));
    }
  }
  printDocument.body.append(printable);

  Object.defineProperty(iframe, 'contentWindow', {
    configurable: true,
    value: printWindow,
  });
  Object.defineProperty(iframe, 'contentDocument', {
    configurable: true,
    value: printDocument,
  });
  let src = '';
  Object.defineProperty(iframe, 'src', {
    configurable: true,
    get: () => src,
    set: (value: string) => {
      src = value;
      printWindow.location.href = value;
      queueMicrotask(() => iframe.dispatchEvent(new Event('load')));
    },
  });
  vi.spyOn(documentRef, 'createElement').mockReturnValue(iframe);
  vi.spyOn(iframe, 'remove');

  return {
    iframe,
    printWindow,
    printDocument,
    dispatchAfterPrint: () => printWindow.dispatchEvent(new Event('afterprint')),
  };
}

describe('applicant QR print helper', () => {
  it('loads the authenticated embedded document in a hidden same-origin iframe and prints after assets are ready', async () => {
    const fixture = createPrintDocument();
    await printApplicantQr('/applicant/qr/print?attempt=7', {
      documentRef: document,
    });

    expect(new URL(fixture.iframe.src).searchParams.get('embedded')).toBe('1');
    expect(new URL(fixture.iframe.src).searchParams.get('attempt')).toBe('7');
    expect(fixture.printWindow.focus).toHaveBeenCalledOnce();
    expect(fixture.printWindow.print).toHaveBeenCalledOnce();
    expect(fixture.iframe.remove).not.toHaveBeenCalled();

    fixture.dispatchAfterPrint();
    expect(fixture.iframe.remove).toHaveBeenCalledOnce();
  });

  it('prints a valid Registrar-owned custom template with one QR code', async () => {
    const fixture = createPrintDocument({ qrCodeCount: 1 });

    await printApplicantQr('/applicant/qr/print', {
      documentRef: document,
    });

    expect(fixture.printWindow.print).toHaveBeenCalledOnce();
    fixture.dispatchAfterPrint();
    expect(fixture.iframe.remove).toHaveBeenCalledOnce();
  });

  it('rejects incomplete printable content and removes the iframe without invoking print', async () => {
    const fixture = createPrintDocument({ hasQrCodes: false });
    await expect(printApplicantQr('/applicant/qr/print', {
      documentRef: document,
    })).rejects.toThrow('approved QR document is incomplete');

    expect(fixture.printWindow.print).not.toHaveBeenCalled();
    expect(fixture.iframe.remove).toHaveBeenCalledOnce();
  });

  it('downloads the PDF through a same-origin download link without navigating or opening a tab', () => {
    const documentRef = document;
    const link = documentRef.createElement('a');
    vi.spyOn(documentRef, 'createElement').mockReturnValue(link);
    const click = vi.spyOn(link, 'click');
    const remove = vi.spyOn(link, 'remove');

    downloadApplicantQrPdf('/applicant/qr/print?attempt=7', { documentRef });

    expect(new URL(link.href).searchParams.get('attempt')).toBe('7');
    expect(new URL(link.href).searchParams.get('format')).toBe('pdf');
    expect(link.download).toBe('my-qr-pass.pdf');
    expect(click).toHaveBeenCalledOnce();
    expect(remove).toHaveBeenCalledOnce();
  });
});
