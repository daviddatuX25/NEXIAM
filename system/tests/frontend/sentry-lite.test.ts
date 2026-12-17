// @vitest-environment jsdom

import { afterEach, describe, expect, it, vi } from 'vitest';
import { initializeBrowserErrorReporter, parseSentryDsn } from '../../resources/js/lib/sentry-lite';

describe('sentry-lite browser reporter', () => {
    afterEach(() => {
        document.head.innerHTML = '';
        vi.restoreAllMocks();
    });

    it('parses valid Sentry/GlitchTip DSNs and ignores blank or invalid ones', () => {
        expect(parseSentryDsn('')).toBeNull();
        expect(parseSentryDsn('not-a-url')).toBeNull();
        expect(parseSentryDsn('https://abc123@ops.example.ts.net:8443/2')).toEqual({
            endpoint: 'https://ops.example.ts.net:8443/api/2/store/?sentry_key=abc123&sentry_version=7',
            publicKey: 'abc123',
            projectId: '2',
        });
    });

    it('attaches window error reporting when sentry-dsn meta tag exists', () => {
        document.head.innerHTML =
            '<meta name="sentry-dsn" content="https://abc123@glitchtip.ts.net/4">' +
            '<meta name="sentry-environment" content="production">';

        const fetchSpy = vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response('{}', { status: 200 }));
        const dispose = initializeBrowserErrorReporter();

        window.dispatchEvent(new ErrorEvent('error', { message: 'Boom test', error: new Error('Boom test') }));

        expect(fetchSpy).toHaveBeenCalledTimes(1);
        const [url, init] = fetchSpy.mock.calls[0];
        expect(url).toBe('https://glitchtip.ts.net/api/4/store/?sentry_key=abc123&sentry_version=7');
        expect(init?.method).toBe('POST');
        const body = JSON.parse(String(init?.body));
        expect(body.environment).toBe('production');
        expect(body.exception.values[0].value).toBe('Boom test');

        dispose();
    });
});
