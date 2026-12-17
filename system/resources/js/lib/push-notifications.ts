/**
 * Browser Web Push subscription and lifecycle helper.
 */
import { csrfHeaders } from '@/lib/utils.js';


export function urlBase64ToUint8Array(base64String: string): Uint8Array {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);
  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

export function isPushSupported(): boolean {
  return typeof window !== 'undefined'
    && 'serviceWorker' in navigator
    && 'PushManager' in window
    && 'Notification' in window;
}

export function isStandalonePwa(): boolean {
  const isMediaStandalone = typeof window.matchMedia === 'function' && window.matchMedia('(display-mode: standalone)').matches;
  const nav = window.navigator;
  const isNavigatorStandalone = 'standalone' in nav && Boolean((nav as { standalone?: boolean }).standalone);
  return isMediaStandalone || isNavigatorStandalone;
}

export function isIosSafari(): boolean {
  if (typeof window === 'undefined') return false;
  const ua = window.navigator.userAgent;
  const isIos = /iPad|iPhone|iPod/.test(ua);
  const isWebkit = /WebKit/.test(ua);
  return isIos && isWebkit && !isStandalonePwa();
}

export function getNotificationPermission(): NotificationPermission {
  if (typeof window === 'undefined' || !('Notification' in window)) {
    return 'default';
  }
  return Notification.permission;
}

async function getOrRegisterServiceWorker(): Promise<ServiceWorkerRegistration | null> {
  if (typeof navigator === 'undefined' || !('serviceWorker' in navigator)) {
    return null;
  }
  try {
    let reg = await navigator.serviceWorker.getRegistration();
    if (!reg) {
      reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    }
    if (reg.active) {
      return reg;
    }
    const timeout = typeof Promise.withResolvers === 'function'
      ? Promise.withResolvers<ServiceWorkerRegistration>()
      : (() => {
          let resolve!: (registration: ServiceWorkerRegistration) => void;
          const promise = new Promise<ServiceWorkerRegistration>((complete) => {
            resolve = complete;
          });
          return { promise, resolve };
        })();
    setTimeout(() => timeout.resolve(reg as ServiceWorkerRegistration), 2000);
    return await Promise.race([navigator.serviceWorker.ready, timeout.promise]);
  } catch {
    return null;
  }
}


async function revokeServerSubscription(endpoint: string | null, subscriptionId?: string): Promise<boolean> {
  const url = subscriptionId
    ? `/notifications/push-subscriptions/${encodeURIComponent(subscriptionId)}`
    : '/notifications/push-subscriptions';
  const response = await fetch(url, {
    method: 'DELETE',
    headers: {
      'Accept': 'application/json',
      ...(endpoint ? { 'Content-Type': 'application/json' } : {}),
      ...csrfHeaders(),
    },
    ...(endpoint ? { body: JSON.stringify({ endpoint }) } : {}),
  });
  return response.ok;
}

export async function getCurrentSubscription(): Promise<PushSubscription | null> {
  if (!isPushSupported()) return null;
  try {
    const reg = await getOrRegisterServiceWorker();
    if (!reg) return null;
    return await reg.pushManager.getSubscription();
  } catch {
    return null;
  }
}

export async function subscribeToPush(): Promise<{ success: boolean; id?: string; error?: string }> {
  if (!isPushSupported()) {
    return { success: false, error: 'Push notifications are not supported on this browser.' };
  }

  let createdSubscription: PushSubscription | null = null;
  try {
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
      return { success: false, error: 'Notification permission was not granted.' };
    }

    const vapidRes = await fetch('/notifications/push-subscriptions/vapid-key');
    if (!vapidRes.ok) {
      return { success: false, error: 'Failed to retrieve VAPID application key.' };
    }
    const { public_key } = await vapidRes.json();

    const reg = await getOrRegisterServiceWorker();
    if (!reg) {
      return { success: false, error: 'Could not register background service worker.' };
    }
    let subscription = await reg.pushManager.getSubscription();
    if (!subscription) {
      subscription = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(public_key),
      });
      createdSubscription = subscription;
    }

    const subJson = subscription.toJSON();

    const storeRes = await fetch('/notifications/push-subscriptions', {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        ...csrfHeaders(),
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        endpoint: subscription.endpoint,
        p256dh: subJson.keys?.p256dh,
        auth: subJson.keys?.auth,
      }),
    });

    if (!storeRes.ok) {
      let serverError = 'Failed to register subscription with the server.';
      try {
        const errorJson = await storeRes.json();
        if (typeof errorJson?.message === 'string') {
          serverError = errorJson.message;
        }
      } catch {}
      try {
        if (createdSubscription && !await createdSubscription.unsubscribe()) {
          serverError += ' The browser subscription could not be removed.';
        }
      } catch {
        serverError += ' The browser subscription could not be removed.';
      }
      createdSubscription = null;
      return { success: false, error: serverError };
    }

    createdSubscription = null;
    let id: string | undefined;
    try {
      const data = await storeRes.json();
      id = typeof data?.id === 'string' ? data.id : undefined;
    } catch {}
    return { success: true, ...(id ? { id } : {}) };
  } catch (err: unknown) {
    let message = err instanceof Error ? err.message : String(err);
    if (createdSubscription) {
      try {
        if (!await createdSubscription.unsubscribe()) {
          message += ' The browser subscription could not be removed.';
        }
      } catch {
        message += ' The browser subscription could not be removed.';
      }
    }
    return { success: false, error: message };
  }
}

export async function unsubscribeFromPush(subscriptionId?: string): Promise<{ success: boolean; error?: string }> {
  try {
    let subscription: PushSubscription | null = null;
    if (isPushSupported()) {
      const registration = await navigator.serviceWorker.getRegistration();
      subscription = registration ? await registration.pushManager.getSubscription() : null;
    }

    if (subscriptionId || subscription) {
      const serverRevoked = await revokeServerSubscription(subscription?.endpoint ?? null, subscriptionId);
      if (!serverRevoked) {
        return { success: false, error: 'Failed to disable this device on the server.' };
      }
    }

    if (subscription && !(await subscription.unsubscribe())) {
      return { success: false, error: 'The browser could not disable alerts on this device.' };
    }

    return { success: true };
  } catch (err: unknown) {
    const message = err instanceof Error ? err.message : String(err);
    return { success: false, error: message };
  }
}
