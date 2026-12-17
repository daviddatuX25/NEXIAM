# Design: Theme State Persistence and Anti-FOUC Synchronization

## 1. Architecture Overview

Theme handling is organized into three cooperating layers:
1. **HTML `<head>` Anti-FOUC Bootstrap Script (`app.blade.php`):** Runs synchronously before any CSS or JS bundle to ensure the `html` element has the correct `.dark` class before the first browser paint.
2. **Reactive Theme Service (`system/resources/js/lib/theme.svelte.ts`):** Single Svelte 5 reactive module holding private `$state` runes for preference and resolved theme, exposing reactive getters and control methods.
3. **Consumers (Layouts & Observers):** Layout components (`StaffLayout`, `AuthenticatedLayout`, `GuestLayout`, `HomeLayout`) read reactive state via `isDarkMode()` or `getResolvedTheme()` and call `toggleTheme()`. Components with `MutationObserver` on `document.documentElement` (`LineChart`, `DoughnutChart`) automatically react to class changes without duplicate listeners.

## 2. Preference and Appearance Model

```ts
export type ThemePreference = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';
```

- **Storage Key:** `'theme'` in `window.localStorage`.
- **Validation:**
  - `'dark'` -> preference `'dark'`, resolved `'dark'`
  - `'light'` -> preference `'light'`, resolved `'light'`
  - `'system'` -> preference `'system'`, resolved via `matchMedia('(prefers-color-scheme: dark)').matches`
  - Missing/null, empty, or unrecognized values -> normalized to `'system'` (default).
- **Persistence Rules:**
  - `localStorage.setItem('theme', ...)` is invoked ONLY when an explicit user action occurs (`setThemePreference` or `toggleTheme`).
  - Initialization, cross-tab `storage` events, and OS media-query change events NEVER write back to `localStorage`.
  - All storage operations (`getItem`, `setItem`, `removeItem`) are wrapped in `try { ... } catch (e) {}` to prevent crashes in private browsing or environments where storage access is denied. In case of denial, in-memory state is maintained for the current document session.

## 3. Anti-FOUC Bootstrap Script Contract

Placed directly after `<meta name="viewport" ...>` in `system/resources/views/app.blade.php`:

```html
<script>
    try {
        var t = localStorage.getItem('theme');
        var m = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var d = t === 'dark' || (t !== 'light' && m);
        document.documentElement.classList.toggle('dark', d);
    } catch (e) {}
</script>
```

- Guaranteed zero dependencies.
- Synchronously toggles `.dark` before stylesheet parsing.
- Handles missing APIs or disabled storage without throwing.

## 4. Lifecycle and Synchronization

- **Application Bootstrap:** `initializeTheme()` called in `system/resources/js/app.ts` prior to `createInertiaApp(...)`. Idempotent: repeated calls do not add duplicate listeners.
- **Cross-Tab Synchronization:**
  - Listens on `window.addEventListener('storage', ...)`.
  - Filters for `event.key === 'theme'` or `event.key === null` (from `localStorage.clear()`).
  - Reads fresh storage value, normalizes preference, updates resolved theme and `document.documentElement.classList`, without re-persisting.
- **Operating System Preference Changes:**
  - Attaches `change` listener to `window.matchMedia('(prefers-color-scheme: dark)')`.
  - When preference is `'system'`, re-evaluates resolved theme and updates `document.documentElement.classList`.
  - When preference is explicitly `'light'` or `'dark'`, OS changes are ignored.
- **HMR and Cleanup:**
  - `disposeTheme()` detaches `storage` and `matchMedia` listeners and resets initialization state. Registered with Vite HMR in `app.ts`.

## 5. Security & Edge Cases
- **XSS Prevention:** Stored strings are strictly compared against `'dark'` and `'light'`. Arbitrary values are rejected and normalized to `'system'`. No raw strings are interpolated into class names or DOM attributes.
- **Headless / SSR / Vitest Safety:** All `window`, `document`, and `localStorage` accesses are guarded with `typeof window !== 'undefined'` and `typeof document !== 'undefined'`.
