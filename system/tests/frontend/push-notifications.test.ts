// @vitest-environment jsdom
import { describe, expect, it, vi, beforeEach, afterEach } from 'vitest';
import {
  isPushSupported,
  isStandalonePwa,
  getNotificationPermission,
  subscribeToPush,
  unsubscribeFromPush,
  urlBase64ToUint8Array,
} from '../../resources/js/lib/push-notifications';

describe('push-notifications helper', () => {
  beforeEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    Reflect.deleteProperty(navigator, 'serviceWorker');
    Reflect.deleteProperty(window, 'PushManager');
    Reflect.deleteProperty(window, 'Notification');
    document.cookie = 'XSRF-TOKEN=';
    document.head.innerHTML = '';
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  function installPushSupport(registration: ServiceWorkerRegistration): void {
    Object.defineProperty(navigator, 'serviceWorker', {
      configurable: true,
      value: {
        getRegistration: vi.fn().mockResolvedValue(registration),
        register: vi.fn().mockResolvedValue(registration),
        ready: new Promise<ServiceWorkerRegistration>(() => {}),
      },
    });
    Object.defineProperty(window, 'PushManager', { configurable: true, value: class {} });
    Object.defineProperty(window, 'Notification', {
      configurable: true,
      value: { permission: 'granted', requestPermission: vi.fn().mockResolvedValue('granted') },
    });
  }

  it('detects push support correctly', () => {
    expect(isPushSupported()).toBe(false);
  });

  it('detects standalone PWA mode', () => {
    expect(isStandalonePwa()).toBe(false);
  });

  it('reads notification permission', () => {
    expect(getNotificationPermission()).toBe('default');
  });

  it('revokes the current endpoint and browser subscription with the latest XSRF cookie', async () => {
    const subscription = {
      endpoint: 'https://push.example/subscription/1',
      unsubscribe: vi.fn().mockResolvedValue(true),
    } as unknown as PushSubscription;
    const registration = {
      pushManager: { getSubscription: vi.fn().mockResolvedValue(subscription) },
    } as unknown as ServiceWorkerRegistration;
    installPushSupport(registration);
    document.cookie = 'XSRF-TOKEN=current%20session%20token';
    document.head.innerHTML = '<meta name="csrf-token" content="stale-before-login">';
    const fetchMock = vi.fn().mockResolvedValue({ ok: true });
    vi.stubGlobal('fetch', fetchMock);

    const result = await unsubscribeFromPush();

    expect(result).toEqual({ success: true });
    expect(fetchMock).toHaveBeenCalledWith('/notifications/push-subscriptions', expect.objectContaining({
      method: 'DELETE',
      headers: expect.objectContaining({ 'X-XSRF-TOKEN': 'current session token' }),
      body: JSON.stringify({ endpoint: subscription.endpoint }),
    }));
    expect(subscription.unsubscribe).toHaveBeenCalledOnce();
  });

  it('does not wait for serviceWorker.ready or register a worker when no registration exists', async () => {
    Object.defineProperty(navigator, 'serviceWorker', {
      configurable: true,
      value: {
        getRegistration: vi.fn().mockResolvedValue(undefined),
        ready: new Promise<ServiceWorkerRegistration>(() => {}),
      },
    });
    Object.defineProperty(window, 'PushManager', { configurable: true, value: class {} });
    Object.defineProperty(window, 'Notification', { configurable: true, value: { permission: 'granted' } });
    const fetchMock = vi.fn();
    vi.stubGlobal('fetch', fetchMock);

    await expect(unsubscribeFromPush()).resolves.toEqual({ success: true });
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it('keeps the browser subscription when server revocation fails', async () => {
    const subscription = {
      endpoint: 'https://push.example/subscription/2',
      unsubscribe: vi.fn().mockResolvedValue(true),
    } as unknown as PushSubscription;
    const registration = {
      pushManager: { getSubscription: vi.fn().mockResolvedValue(subscription) },
    } as unknown as ServiceWorkerRegistration;
    installPushSupport(registration);
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: false, status: 500 }));

    const result = await unsubscribeFromPush();

    expect(result).toMatchObject({ success: false, error: expect.any(String) });
    expect(subscription.unsubscribe).not.toHaveBeenCalled();
  });

  it('reports browser unsubscribe returning false after server revocation', async () => {
    const subscription = {
      endpoint: 'https://push.example/subscription/3',
      unsubscribe: vi.fn().mockResolvedValue(false),
    } as unknown as PushSubscription;
    const registration = {
      pushManager: { getSubscription: vi.fn().mockResolvedValue(subscription) },
    } as unknown as ServiceWorkerRegistration;
    installPushSupport(registration);
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true }));

    await expect(unsubscribeFromPush()).resolves.toMatchObject({
      success: false,
      error: expect.any(String),
    });
  });

  it('uses the explicit server subscription ID when provided', async () => {
    const fetchMock = vi.fn().mockResolvedValue({ ok: true });
    vi.stubGlobal('fetch', fetchMock);

    const result = await unsubscribeFromPush('sub-uuid-123');

    expect(result).toEqual({ success: true });
    expect(fetchMock).toHaveBeenCalledWith('/notifications/push-subscriptions/sub-uuid-123', expect.objectContaining({
      method: 'DELETE',
    }));
  });

  it('uses the current XSRF cookie when registering after a session change', async () => {
    const subscription = {
      endpoint: 'https://push.example/subscription/4',
      toJSON: () => ({ keys: { p256dh: 'public-key', auth: 'auth-secret' } }),
    } as unknown as PushSubscription;
    const registration = {
      active: {},
      pushManager: {
        getSubscription: vi.fn().mockResolvedValue(subscription),
      },
    } as unknown as ServiceWorkerRegistration;
    installPushSupport(registration);
    document.cookie = 'XSRF-TOKEN=encrypted%20cookie%3Dvalue';
    document.head.innerHTML = '<meta name="csrf-token" content="stale-token">';
    const fetchMock = vi.fn()
      .mockResolvedValueOnce({ ok: true, json: async () => ({ public_key: 'BA==' }) })
      .mockResolvedValueOnce({ ok: true, json: async () => ({ id: 'server-subscription-id' }) });
    vi.stubGlobal('fetch', fetchMock);

    await expect(subscribeToPush()).resolves.toEqual({ success: true, id: 'server-subscription-id' });
    expect(fetchMock).toHaveBeenNthCalledWith(2, '/notifications/push-subscriptions', expect.objectContaining({
      headers: expect.objectContaining({ 'X-XSRF-TOKEN': 'encrypted cookie=value' }),
    }));
    expect((fetchMock.mock.calls[1][1] as RequestInit).headers).not.toHaveProperty('X-CSRF-TOKEN');
  });

  it('does not leave a newly created browser subscription behind if server registration fails', async () => {
    const subscription = {
      endpoint: 'https://push.example/subscription/5',
      toJSON: () => ({ keys: { p256dh: 'public-key', auth: 'auth-secret' } }),
      unsubscribe: vi.fn().mockResolvedValue(true),
    } as unknown as PushSubscription;
    const registration = {
      active: {},
      pushManager: {
        getSubscription: vi.fn().mockResolvedValue(null),
        subscribe: vi.fn().mockResolvedValue(subscription),
      },
    } as unknown as ServiceWorkerRegistration;
    installPushSupport(registration);
    const fetchMock = vi.fn()
      .mockResolvedValueOnce({ ok: true, json: async () => ({ public_key: 'BA==' }) })
      .mockResolvedValueOnce({ ok: false, json: async () => ({ message: 'Registration rejected.' }) });
    vi.stubGlobal('fetch', fetchMock);

    await expect(subscribeToPush()).resolves.toMatchObject({
      success: false,
      error: 'Registration rejected.',
    });
    expect(subscription.unsubscribe).toHaveBeenCalledOnce();
  });

  it('converts 65-byte base64url key to valid 65-byte Uint8Array starting with 0x04', () => {
    const pubKey = 'BIncNZ6qP0jel1VDAxF1uDyQvnqII0Q1cl-tAyusfZLU0DBBSC-Jh_Wfs4GJEtbmluhsECnbG2-baWpYalkPdxk';
    const bytes = urlBase64ToUint8Array(pubKey);
    expect(bytes.length).toBe(65);
    expect(bytes[0]).toBe(4);
  });
});
