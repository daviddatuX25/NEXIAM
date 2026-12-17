// @vitest-environment jsdom

import { cleanup, render, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it } from 'vitest';
import TestKitIndex from '../../resources/js/Pages/Setup/TestKits/Index.svelte';

afterEach(() => cleanup());

describe('Test Kit index', () => {
    it('renders each kit row action with its own immutable kit destination', () => {
        const view = render(TestKitIndex, {
            props: {
                test_kits: [
                    { id: 41, code: 'TK-A', name: 'First kit', url: '/setup/exam-materials/test-kits/41', test_setup_url: '/setup/exam-materials/test-kits/41/test-setup?test_kit_id=41&test_kit_version_id=81', latest_version: { version_number: 2, status: 'candidate' } },
                    { id: 82, code: 'TK-B', name: 'Second kit', url: '/setup/exam-materials/test-kits/82', test_setup_url: '/setup/exam-materials/test-kits/82/test-setup?test_kit_id=82&preparation_id=12', preparation: { id: 12, state: 'preparing' }, latest_version: { version_number: 1, status: 'active' } },
                ],
                actions: { create: '/setup/exam-materials/test-kits/create' },
            },
        });

        const firstRow = within(view.getByRole('row', { name: /TK-A First kit/ }));
        const secondRow = within(view.getByRole('row', { name: /TK-B Second kit/ }));

        const firstHref = firstRow.getByRole('link', { name: 'Open Kit' }).getAttribute('href');
        const secondHref = secondRow.getByRole('link', { name: 'Open Kit' }).getAttribute('href');
        for (const link of view.getAllByRole('link', { name: 'View locked Test Setup' })) {
            const url = new URL(link.getAttribute('href') ?? '', 'http://localhost:3000');
            expect(url.pathname).toBe('/setup/exam-materials/test-kits/41/test-setup');
            expect(url.searchParams.get('test_kit_id')).toBe('41');
            expect(url.searchParams.get('test_kit_version_id')).toBe('81');
            expect(url.searchParams.has('preparation_id')).toBe(false);
        }
        for (const link of view.getAllByRole('link', { name: 'Configure Test Setup' })) {
            const url = new URL(link.getAttribute('href') ?? '', 'http://localhost:3000');
            expect(url.pathname).toBe('/setup/exam-materials/test-kits/82/test-setup');
            expect(url.searchParams.get('test_kit_id')).toBe('82');
            expect(url.searchParams.get('preparation_id')).toBe('12');
            expect(url.searchParams.has('test_kit_version_id')).toBe(false);
        }
        const createHref = view.getByRole('link', { name: /Create Test Kit/ }).getAttribute('href');
        const answerSheetsHref = view.getByRole('link', { name: 'Open Answer Sheet catalog' }).getAttribute('href');
        const bookletsHref = view.getByRole('link', { name: 'Open Booklet catalog' }).getAttribute('href');
        const testSetupHref = view.getByRole('link', { name: 'Open Test Setup catalog' }).getAttribute('href');

        expect(new URL(firstHref ?? '', 'http://localhost:3000').pathname).toBe('/setup/exam-materials/test-kits/41');
        expect(new URL(secondHref ?? '', 'http://localhost:3000').pathname).toBe('/setup/exam-materials/test-kits/82');
        expect(new URL(createHref ?? '', 'http://localhost:3000').pathname).toBe('/setup/exam-materials/test-kits/create');
        expect(new URL(answerSheetsHref ?? '', 'http://localhost:3000').pathname).toBe('/setup/exam-materials/answer-sheets');
        expect(new URL(bookletsHref ?? '', 'http://localhost:3000').pathname).toBe('/setup/exam-materials/booklets');
        expect(new URL(testSetupHref ?? '', 'http://localhost:3000').pathname).toBe('/setup/test-instruments');
    });

    it("preserves supplied catalog destinations and hides catalogs denied by the producer", () => {
        const view = render(TestKitIndex, { props: {
            test_kits: [],
            actions: {
                create: "/setup/exam-materials/test-kits/create",
                test_setup: "/setup/test-instruments?filter=approved",
                answer_sheets: null,
                booklets: null,
            },
        } });

        const setupCatalog = new URL(view.getByRole("link", { name: "Open Test Setup catalog" }).getAttribute("href") ?? "", "http://localhost:3000");
        expect(setupCatalog.pathname).toBe("/setup/test-instruments");
        expect(setupCatalog.searchParams.get("filter")).toBe("approved");
        expect(view.queryByRole("link", { name: "Open Answer Sheet catalog" })).toBeNull();
        expect(view.queryByRole("link", { name: "Open Booklet catalog" })).toBeNull();
    });

    it('keeps Kit access without inventing a Test Setup target when no exact context is available', () => {
        const view = render(TestKitIndex, {
            props: {
                test_kits: [{
                    id: 41, code: 'TK-A', name: 'Unprepared kit',
                    url: '/setup/exam-materials/test-kits/41',
                    test_setup_url: null, latest_version: null, preparation: null,
                }],
                actions: { create: '/setup/exam-materials/test-kits/create' },
            },
        });

        expect(view.getAllByRole('link', { name: 'Open Kit' }).length).toBeGreaterThan(0);
        expect(view.queryByRole('link', { name: /Configure Test Setup|View locked Test Setup/ })).toBeNull();
        expect(view.getByRole('link', { name: 'Open Test Setup catalog' })).toBeTruthy();
    });
});
