/**
 * Lightweight zero-dependency Sentry/GlitchTip v7 browser error reporter.
 * Reads runtime DSN from <meta name="sentry-dsn"> so immutable production builds
 * can enable or rotate GlitchTip targets via .env without rebuilding assets.
 */

export interface ParsedSentryDsn {
    endpoint: string;
    publicKey: string;
    projectId: string;
}

export function parseSentryDsn(dsn: string): ParsedSentryDsn | null {
    const trimmed = dsn.trim();
    if (!trimmed) {
        return null;
    }

    try {
        const parsed = new URL(trimmed);
        if (!parsed.username || !parsed.hostname) {
            return null;
        }

        const segments = parsed.pathname.split('/').filter(Boolean);
        const projectId = segments.pop();
        if (!projectId) {
            return null;
        }

        const basePath = segments.length > 0 ? `/${segments.join('/')}` : '';
        const origin = `${parsed.protocol}//${parsed.host}`;

        return {
            endpoint: `${origin}${basePath}/api/${encodeURIComponent(projectId)}/store/?sentry_key=${encodeURIComponent(parsed.username)}&sentry_version=7`,
            publicKey: parsed.username,
            projectId,
        };
    } catch {
        return null;
    }
}

function buildErrorPayload(error: unknown, typeName: string, environment: string): Record<string, unknown> {
    const message =
        error instanceof Error
            ? error.message || typeName
            : typeof error === 'string'
              ? error
              : 'Unhandled browser error';

    const stack = error instanceof Error && typeof error.stack === 'string' ? error.stack : undefined;

    return {
        event_id: crypto.randomUUID?.().replace(/-/g, '') ?? `${Date.now().toString(16)}${Math.random().toString(16).slice(2)}`.slice(0, 32),
        timestamp: new Date().toISOString(),
        platform: 'javascript',
        level: 'error',
        environment,
        logger: 'nexiam.browser',
        exception: {
            values: [
                {
                    type: error instanceof Error && error.name ? error.name : typeName,
                    value: message.slice(0, 2000),
                    ...(stack ? { stacktrace: { frames: [{ filename: window.location?.pathname ?? '/', function: stack.slice(0, 1500) }] } } : {}),
                },
            ],
        },
        request: {
            url: typeof window !== 'undefined' ? window.location.href : undefined,
        },
    };
}

export function initializeBrowserErrorReporter(): () => void {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return () => {};
    }

    const dsnContent = document.querySelector<HTMLMetaElement>('meta[name="sentry-dsn"]')?.content ?? '';
    const parsed = parseSentryDsn(dsnContent);
    if (!parsed) {
        return () => {};
    }

    const environment = document.querySelector<HTMLMetaElement>('meta[name="sentry-environment"]')?.content || 'production';
    let sentCount = 0;
    const maxEventsPerPage = 20;

    const sendPayload = (payload: Record<string, unknown>): void => {
        if (sentCount >= maxEventsPerPage) {
            return;
        }
        sentCount += 1;

        try {
            const body = JSON.stringify(payload);
            void fetch(parsed.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body,
                keepalive: true,
                mode: 'cors',
                credentials: 'omit',
            }).catch(() => {});
        } catch {
            // Never allow telemetry failure to disrupt UI behavior.
        }
    };

    const onError = (event: ErrorEvent): void => {
        sendPayload(buildErrorPayload(event.error ?? event.message, 'ErrorEvent', environment));
    };

    const onRejection = (event: PromiseRejectionEvent): void => {
        sendPayload(buildErrorPayload(event.reason, 'UnhandledRejection', environment));
    };

    window.addEventListener('error', onError);
    window.addEventListener('unhandledrejection', onRejection);

    return () => {
        window.removeEventListener('error', onError);
        window.removeEventListener('unhandledrejection', onRejection);
    };
}
