import { expect, test, type Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

async function useCompiledBuild(page: Page): Promise<void> {
    if (!process.env.PLAYWRIGHT_BUILD) return;
    const build = path.resolve(process.env.PLAYWRIGHT_BUILD);
    const manifest = JSON.parse(fs.readFileSync(path.join(build, 'manifest.json'), 'utf8'));
    const entry = manifest['resources/js/app.ts'];
    if (!entry?.isEntry) throw new Error('Proof build must contain its own resources/js/app.ts entry');
    await page.route('**/build/**', async route => {
        const relative = new URL(route.request().url()).pathname.slice('/build/'.length);
        const file = path.resolve(build, relative);
        if (!file.startsWith(build + path.sep)) throw new Error('Unsafe build path');
        await route.fulfill({ path: file, contentType: file.endsWith('.js') ? 'application/javascript' : file.endsWith('.css') ? 'text/css' : undefined });
    });
    await page.route('**/*', async route => {
        if (!route.request().isNavigationRequest()) return route.fallback();
        const response = await route.fetch();
        if (!(response.headers()['content-type'] ?? '').includes('text/html')) return route.fulfill({ response });
        let body = await response.text();
        body = body.replace(/<link\b[^>]*\/build\/[^>]*>/g, '');
        body = body.replace(/(<script\b[^>]*type="module"[^>]*src=")[^"]*\/build\/[^\"]*(")/g, `$1/build/${entry.file}$2`);
        body = body.replace('</head>', (entry.css ?? []).map((file: string) => `<link rel="stylesheet" href="/build/${file}">`).join('') + '</head>');
        await route.fulfill({ response, body });
    });
}

async function login(page: Page): Promise<void> {
    await useCompiledBuild(page);
    await page.goto('/login');
    await page.locator('#email').fill(process.env.PLAYWRIGHT_REGISTRAR_EMAIL ?? 'registrar.admin@nexiam.test');
    await page.locator('#password').fill(process.env.PLAYWRIGHT_REGISTRAR_PASSWORD ?? 'password');
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await page.waitForURL(url => url.pathname === '/staff');
    await page.waitForLoadState('networkidle');
}

async function dismissTour(page: Page): Promise<void> {
    const skip = page.getByRole('button', { name: 'Skip Tour', exact: true });
    if (await skip.isVisible()) await skip.click();
}

for (const width of [320, 390, 767, 768, 980, 1023, 1024, 1440]) {
    for (const theme of ['light', 'dark']) {
        test(`Applications controls remain independently usable at ${width}px ${theme}`, async ({ page }, testInfo) => {
            const errors: string[] = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.setViewportSize({ width, height: 1000 });
            await login(page);
            await page.goto('/admissions', { waitUntil: 'networkidle' });
            await dismissTour(page);
            await page.evaluate(theme => document.documentElement.classList.toggle('dark', theme === 'dark'), theme);
            const search = page.getByRole('searchbox', { name: 'Search applicants', exact: true });
            await expect(search).toBeVisible();
            const filters = page.getByRole('button', { name: /^Filters(?: \(|$)/ });
            if (await filters.isVisible()) {
                await filters.click();
                await expect(filters).toHaveAttribute('aria-expanded', 'true');
            }
            const status = page.getByRole('button', { name: 'Filter by status', exact: true });
            const cycle = page.getByRole('button', { name: 'Filter by academic year and semester', exact: true });
            await expect(status).toBeVisible();
            await expect(cycle).toBeVisible();
            const sort = page.getByRole('combobox', { name: 'Sort', exact: true });
            const direction = page.getByRole('button', { name: 'Sort descending', exact: true });
            const boxes = await Promise.all([search.boundingBox(), status.boundingBox(), cycle.boundingBox(), sort.boundingBox(), direction.boundingBox()]);
            for (let a = 0; a < boxes.length; a++) {
                const box = boxes[a]!;
                expect(box.x).toBeGreaterThanOrEqual(0);
                expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
                for (let b = a + 1; b < boxes.length; b++) {
                    const other = boxes[b]!;
                    const intersection = Math.min(box.x + box.width, other.x + other.width) - Math.max(box.x, other.x) > 1
                        && Math.min(box.y + box.height, other.y + other.height) - Math.max(box.y, other.y) > 1;
                    expect(intersection, `Controls ${a} and ${b} must not overlap`).toBe(false);
                }
                expect(box.height).toBeGreaterThanOrEqual(44);
            }
            // Check hit testing too: shell clipping can conceal overflow from scrollWidth.
            for (const control of [search, status, cycle, sort, direction]) {
                expect(await control.evaluate(element => {
                    const box = element.getBoundingClientRect();
                    const hit = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
                    return hit === element || element.contains(hit);
                })).toBe(true);
            }
            await search.fill('responsive-audit-no-match');
            await expect.poll(() => new URL(page.url()).searchParams.get('search'), { timeout: 15000 }).toBe('responsive-audit-no-match');
            await expect(search).toHaveValue('responsive-audit-no-match');
            await page.getByRole('button', { name: 'Clear search', exact: true }).click();
            await page.screenshot({ path: testInfo.outputPath('after-clear.png'), fullPage: true });
            expect(errors).toEqual([]);
            await expect(search).toHaveValue('');
            await expect(search).toBeFocused();
            await expect.poll(() => new URL(page.url()).searchParams.get('search') ?? '', { timeout: 15000 }).toBe('');
            await search.focus();
            await expect(page.getByRole('region', { name: 'Search suggestions', exact: true })).toBeVisible();
            await status.focus();
            await expect(status).toBeFocused();
            await sort.selectOption('name');
            await expect(page.getByRole('button', { name: 'Remove filter Sort: Applicant Name (Desc)', exact: true })).toBeVisible({ timeout: 15000 });
            await page.getByRole('button', { name: 'Sort descending', exact: true }).click();
            await expect(page.getByRole('button', { name: 'Remove filter Sort: Applicant Name (Asc)', exact: true })).toBeVisible({ timeout: 15000 });
            await expect.poll(() => new URL(page.url()).searchParams.get('dir'), { timeout: 15000 }).toBe('asc');
            await page.screenshot({ path: testInfo.outputPath('controls.png'), fullPage: true });
        });
    }
}

test('Clearance filter panel returns focus without losing the search draft', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 390, height: 1000 });
    await login(page);
    await page.goto('/registrar/enrollment-eligibility', { waitUntil: 'networkidle' });
    await dismissTour(page);
    const search = page.getByRole('searchbox', { name: 'Search applicants', exact: true });
    await search.fill('unsent registrar draft');
    const filters = page.getByRole('button', { name: 'Filters', exact: true });
    await filters.click();
    const status = page.getByRole('button', { name: 'Filter by clearance status', exact: true });
    await expect(status).toBeVisible();
    await status.focus();
    await page.keyboard.press('Escape');
    await expect(status).toBeHidden();
    await expect(filters).toBeFocused();
    await expect(search).toHaveValue('unsent registrar draft');
    await page.screenshot({ path: testInfo.outputPath('clearance-panel-dismissed.png'), fullPage: true });
});

for (const route of ['/registrar/enrollment-eligibility', '/setup']) {
    test(`Shared toolbar fits the actual workspace on ${route}`, async ({ page }, testInfo) => {
        test.setTimeout(180000);
        await login(page);
        for (const width of [320, 390, 768, 980, 1024, 1440]) for (const theme of ['light', 'dark']) {
            await page.setViewportSize({ width, height: 1000 });
            await page.goto(route, { waitUntil: 'networkidle' });
            await dismissTour(page);
            await page.evaluate(theme => document.documentElement.classList.toggle('dark', theme === 'dark'), theme);
            const search = page.getByRole('searchbox', { name: route === '/setup' ? 'Search setup modules' : 'Search applicants', exact: true });
            await expect(search).toBeVisible();
            const box = (await search.boundingBox())!;
            expect(box.x).toBeGreaterThanOrEqual(0);
            expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
            expect(box.height).toBeGreaterThanOrEqual(44);
            expect(box.width).toBeGreaterThanOrEqual(Math.min(168, width - 60));
            const filters = page.getByRole('button', { name: 'Filters', exact: true });
            if (await filters.isVisible()) {
                await filters.click();
                const status = page.getByRole('button', { name: 'Filter by clearance status', exact: true });
                const panelBox = (await status.boundingBox())!;
                expect(panelBox.x).toBeGreaterThanOrEqual(0);
                expect(panelBox.x + panelBox.width).toBeLessThanOrEqual(width + 1);
                expect(panelBox.height).toBeGreaterThanOrEqual(44);
                await filters.focus();
                await page.keyboard.press('Escape');
                await expect(status).toBeHidden();
            }
            await page.screenshot({ path: testInfo.outputPath(`${theme}-${width}.png`), fullPage: true });
        }
    });
}

test('Document requirement filters cannot cover the search field', async ({ page }) => {
    test.setTimeout(90000);
    await login(page);
    for (const width of [768, 980, 1024]) {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/setup/requirements', { waitUntil: 'networkidle' });
        await dismissTour(page);
        const search = page.getByRole('combobox', { name: 'Search document requirements', exact: true });
        const box = (await search.boundingBox())!;
        for (const label of ['Track', 'Kind', 'Mandatory', 'Status']) {
            const filter = page.getByRole('combobox', { name: new RegExp(`^${label}`) });
            const other = (await filter.boundingBox())!;
            expect(
                Math.min(box.x + box.width, other.x + other.width) - Math.max(box.x, other.x) > 1
                && Math.min(box.y + box.height, other.y + other.height) - Math.max(box.y, other.y) > 1,
                `${label} must not cover search at ${width}px`,
            ).toBe(false);
            expect(other.x).toBeGreaterThanOrEqual(0);
            expect(other.x + other.width).toBeLessThanOrEqual(width + 1);
        }
    }
});

test('Demo guide navigation reflows without losing the next action', async ({ page }) => {
    await useCompiledBuild(page);
    await page.setViewportSize({ width: 320, height: 1000 });
    await page.goto('/capstone/demo-guide', { waitUntil: 'networkidle' });
    const next = page.getByRole('button', { name: 'Next', exact: true });
    const box = (await next.boundingBox())!;
    expect(box.x + box.width).toBeLessThanOrEqual(321);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
    await next.click();
    await expect(page.getByRole('button', { name: 'Previous', exact: true })).toBeEnabled();
});

test('Applications retain query, chips and selection across responsive layouts', async ({ page }) => {
    test.setTimeout(90000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    await page.goto('/admissions', { waitUntil: 'networkidle' });
    await dismissTour(page);
    const selected = page.getByRole('checkbox', { name: /^Select .+ for bulk actions$/ }).first();
    const selectionLabel = await selected.getAttribute('aria-label');
    expect(selectionLabel).toBeTruthy();
    await selected.check();
    const applicantName = selectionLabel!.replace(/^Select /, '').replace(/ for bulk actions$/, '');
    const search = page.getByRole('searchbox', { name: 'Search applicants', exact: true });
    await search.fill(applicantName);
    await expect.poll(() => new URL(page.url()).searchParams.get('search')).toBe(applicantName);
    for (const width of [390, 980, 1440]) {
        await page.setViewportSize({ width, height: 1000 });
        await search.blur();
        await expect(search).toHaveValue(applicantName);
        await expect(page.getByRole('checkbox', { name: selectionLabel!, exact: true })).toBeChecked();
        await expect(page.getByRole('button', { name: `Remove filter Search: ${applicantName}`, exact: true })).toBeVisible();
        expect(new URL(page.url()).searchParams.get('search')).toBe(applicantName);
    }
});

for (const route of ['/admissions', '/registrar/enrollment-eligibility']) {
    test(`Enlarged text keeps search and filters usable on ${route}`, async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 1000 });
        await login(page);
        await page.goto(route, { waitUntil: 'networkidle' });
        await dismissTour(page);
        // Root-font stress is distinct from physical-device or browser-zoom proof.
        await page.evaluate(() => { document.documentElement.style.fontSize = '28px'; });
        const search = page.getByRole('searchbox', { name: 'Search applicants', exact: true });
        const box = (await search.boundingBox())!;
        expect(box.width).toBeGreaterThanOrEqual(168);
        const filters = page.getByRole('button', { name: /^Filters(?: \(|$)/ });
        await filters.click();
        const status = page.getByRole('button', { name: route === '/admissions' ? 'Filter by status' : 'Filter by clearance status', exact: true });
        const statusBox = (await status.boundingBox())!;
        expect(statusBox.x).toBeGreaterThanOrEqual(0);
        expect(statusBox.x + statusBox.width).toBeLessThanOrEqual(321);
        expect(statusBox.height).toBeGreaterThanOrEqual(44);
        await status.focus();
        if (route !== '/admissions') {
            await page.keyboard.press('Escape');
            await expect(status).toBeHidden();
            await expect(filters).toBeFocused();
        }
    });
}

test('Applications keep filter and sort queries coherent through reset', async ({ page }) => {
    test.setTimeout(180000);
    await login(page);
    for (const width of [320, 390, 768, 980, 1024, 1440]) {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/admissions', { waitUntil: 'networkidle' });
        await dismissTour(page);
        const filters = page.getByRole('button', { name: /^Filters(?: \(|$)/ });
        if (await filters.isVisible()) await filters.click();
        const cycle = page.getByRole('button', { name: 'Filter by academic year and semester', exact: true });
        await cycle.click();
        await page.locator('[data-slot="select-item"]').filter({ hasNotText: 'All Academic Years & Semesters' }).first().click();
        await expect.poll(() => new URL(page.url()).searchParams.get('cycle')).toBeTruthy();
        const cycleValue = new URL(page.url()).searchParams.get('cycle');
        await page.getByRole('button', { name: 'Filter by status', exact: true }).click();
        await page.locator('[data-slot="select-item"]').filter({ hasText: 'Accepted' }).first().click();
        await expect.poll(() => new URL(page.url()).searchParams.get('status')).toBe('accepted');
        expect(new URL(page.url()).searchParams.get('cycle')).toBe(cycleValue);
        await page.getByRole('combobox', { name: 'Sort', exact: true }).selectOption('name');
        await expect.poll(() => new URL(page.url()).searchParams.get('sort')).toBe('name');
        await page.getByRole('button', { name: 'Reset', exact: true }).click();
        await expect.poll(() => {
            const query = new URL(page.url()).searchParams;
            return ['search', 'status', 'cycle', 'sort', 'dir'].filter(key => query.has(key));
        }).toEqual([]);
    }
});
