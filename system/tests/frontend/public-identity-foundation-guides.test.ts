// @vitest-environment jsdom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { getTour } from '../../resources/js/lib/walkthrough/tours';
import { publicAndIdentityGuideFactories } from '../../resources/js/lib/walkthrough/tours/public-and-identity-guides';

const ROOT = resolve(__dirname, '../..');

function readPage(relativePath: string): string {
    return readFileSync(resolve(ROOT, relativePath), 'utf8');
}

describe('public, identity, foundation, and remaining operational Show Me guides', () => {
    it('registers and resolves every added guide factory cleanly with allowAskAi disabled', () => {
        const textOnlyKeys = new Set([
            'page:Staff/Activate',
            'page:Staff/AccountSetup',
            'page:Staff/SetupEmailConfirmation',
            'consultation-cmi-preparation',
            'page:Examination/Create',
            'page:Examination/Edit',
            'page:Setup/OmrConfiguration/Index',
            'page:Setup/OmrConfiguration/Booklets/Index',
            'page:Setup/OmrConfiguration/Booklets/Create',
            'page:Setup/OmrConfiguration/Booklets/Show',
            'page:Setup/OmrConfiguration/Pairs/Create',
        ]);
        const strictIdentityTargetless = new Set([
            'page:Staff/Activate',
            'page:Staff/AccountSetup',
            'page:Staff/SetupEmailConfirmation',
        ]);

        for (const key of Object.keys(publicAndIdentityGuideFactories)) {
            const fromTours = getTour(key);
            expect(fromTours, `Missing tours.ts registration for ${key}`).not.toBeNull();
            expect(fromTours!.allowAskAi).toBe(false);
            expect(fromTours!.steps.length).toBeGreaterThanOrEqual(3);
            expect(
                fromTours!.steps.every((s) => Boolean(s.titleFil && s.textFil)),
                `Missing Filipino copy on ${key}`,
            ).toBe(true);
            if (strictIdentityTargetless.has(key)) {
                expect(fromTours!.steps.every((s) => !s.target)).toBe(true);
            } else if (!textOnlyKeys.has(key)) {
                expect(
                    fromTours!.steps.every((s) => Boolean(s.target?.dataTour)),
                    `Missing dataTour targets on ${key}`,
                ).toBe(true);
            }
        }
    });

    it('resolves all Public, Home, Auth, Identity, Foundation, Consultation, and OMR pages in resolvePageGuide', () => {
        const cases: Array<[string, string, string]> = [
            ['Home', '/', 'page:Home'],
            ['Public/Faqs', '/faqs', 'page:Public/Faqs'],
            ['Public/Announcements', '/announcements', 'page:Public/Announcements'],
            ['Public/Announcement', '/announcements/1', 'page:Public/Announcement'],
            ['Public/Policies', '/policies', 'page:Public/Policies'],
            ['Public/Policy', '/policies/1', 'page:Public/Policy'],
            ['Public/PrivacyPolicy', '/policies/privacy', 'page:Public/PrivacyPolicy'],
            ['Public/Program', '/programs/BSIT', 'page:Public/Program'],
            ['Public/ProgramPolicies', '/programs/BSIT/policies', 'page:Public/ProgramPolicies'],
            ['Auth/AppLaunch', '/app', 'page:Auth/AppLaunch'],
            ['Auth/Login', '/login', 'page:Auth/Login'],
            ['Auth/TwoFactorChallenge', '/two-factor-challenge', 'page:Auth/TwoFactorChallenge'],
            ['Applicant/Setup', '/applicant/setup', 'page:Applicant/Setup'],
            ['Staff/Activate', '/staff/activate', 'page:Staff/Activate'],
            ['Staff/AccountSetup', '/staff/account-setup', 'page:Staff/AccountSetup'],
            ['Staff/SetupEmailConfirmation', '/staff/account-setup/email/confirm/tok', 'page:Staff/SetupEmailConfirmation'],
            ['Foundation/DemoGuide', '/demo', 'page:Foundation/DemoGuide'],
            ['Foundation/Glossary', '/glossary', 'page:Foundation/Glossary'],
            ['Foundation/PracticePreparation', '/demo/preparation', 'page:Foundation/PracticePreparation'],
            ['Foundation/ResearchFacilitatorGuide', '/demo/research/facilitator', 'page:Foundation/ResearchFacilitatorGuide'],
            ['Foundation/ResearchSessionGuide', '/demo/research', 'page:Foundation/ResearchSessionGuide'],
            ['Foundation/Status', '/status', 'page:Foundation/Status'],
            ['Consultation/Dashboard', '/consultation', 'consultation-hub'],
            ['Consultation/CmiPreparation', '/consultation/sessions/1/cmi-preparation', 'consultation-cmi-preparation'],
            ['Examination/Create', '/exams/sessions/create', 'page:Examination/Create'],
            ['Examination/Edit', '/exams/sessions/1/edit', 'page:Examination/Edit'],
        ];

        for (const [component, url, expectedId] of cases) {
            const resolved = resolvePageGuide(component, url, {});
            expect(resolved?.id, `resolvePageGuide(${component})`).toBe(expectedId);
        }

        for (const key of [
            'page:Setup/OmrConfiguration/Index',
            'page:Setup/OmrConfiguration/Booklets/Index',
            'page:Setup/OmrConfiguration/Booklets/Create',
            'page:Setup/OmrConfiguration/Booklets/Show',
            'page:Setup/OmrConfiguration/Pairs/Create',
        ]) {
            expect(getTour(key)?.id).toBe(key);
        }
    });

    it('mounts explicit manual Show Me triggers and surface isolation on all newly covered pages', () => {
        const pages = [
            ['resources/js/Pages/Home.svelte', 'page:Home'],
            ['resources/js/Pages/Public/Faqs.svelte', 'page:Public/Faqs'],
            ['resources/js/Pages/Public/Announcements.svelte', 'page:Public/Announcements'],
            ['resources/js/Pages/Public/Announcement.svelte', 'page:Public/Announcement'],
            ['resources/js/Pages/Public/Policies.svelte', 'page:Public/Policies'],
            ['resources/js/Pages/Public/Policy.svelte', 'page:Public/Policy'],
            ['resources/js/Pages/Public/PrivacyPolicy.svelte', 'page:Public/PrivacyPolicy'],
            ['resources/js/Pages/Public/ProgramPolicies.svelte', 'page:Public/ProgramPolicies'],
            ['resources/js/Components/public/ProgramDetail.svelte', 'page:Public/Program'],
            ['resources/js/Pages/Auth/AppLaunch.svelte', 'page:Auth/AppLaunch'],
            ['resources/js/Pages/Auth/Login.svelte', 'page:Auth/Login'],
            ['resources/js/Pages/Auth/TwoFactorChallenge.svelte', 'page:Auth/TwoFactorChallenge'],
            ['resources/js/Pages/Applicant/Setup.svelte', 'page:Applicant/Setup'],
            ['resources/js/Pages/Staff/Activate.svelte', 'page:Staff/Activate'],
            ['resources/js/Pages/Staff/AccountSetup.svelte', 'page:Staff/AccountSetup'],
            ['resources/js/Pages/Staff/SetupEmailConfirmation.svelte', 'page:Staff/SetupEmailConfirmation'],
            ['resources/js/Pages/Foundation/Glossary.svelte', 'page:Foundation/Glossary'],
            ['resources/js/Pages/Foundation/PracticePreparation.svelte', 'page:Foundation/PracticePreparation'],
            ['resources/js/Pages/Foundation/ResearchFacilitatorGuide.svelte', 'page:Foundation/ResearchFacilitatorGuide'],
            ['resources/js/Pages/Foundation/ResearchSessionGuide.svelte', 'page:Foundation/ResearchSessionGuide'],
            ['resources/js/Pages/Foundation/Status.svelte', 'page:Foundation/Status'],
            ['resources/js/Pages/Examination/Create.svelte', 'page:Examination/Create'],
            ['resources/js/Pages/Examination/Edit.svelte', 'page:Examination/Edit'],
            ['resources/js/Pages/Setup/OmrConfiguration/Index.svelte', 'page:Setup/OmrConfiguration/Index'],
            ['resources/js/Pages/Setup/OmrConfiguration/Booklets/Index.svelte', 'page:Setup/OmrConfiguration/Booklets/Index'],
            ['resources/js/Pages/Setup/OmrConfiguration/Booklets/Create.svelte', 'page:Setup/OmrConfiguration/Booklets/Create'],
            ['resources/js/Pages/Setup/OmrConfiguration/Booklets/Show.svelte', 'page:Setup/OmrConfiguration/Booklets/Show'],
            ['resources/js/Pages/Setup/OmrConfiguration/Pairs/Create.svelte', 'page:Setup/OmrConfiguration/Pairs/Create'],
        ] as const;

        for (const [file, surface] of pages) {
            const src = readPage(file);
            expect(src).toContain(`data-xiam-surface="${surface}"`);
            expect(src).toMatch(/ManualPageGuideTrigger|tourKey="page:/);
        }
        expect(readPage('resources/js/Pages/Foundation/DemoGuide.svelte')).toContain('ManualPageGuideTrigger');

        const homeTour = getTour('page:Home');
        const homeSurfaceSource = [
            readPage('resources/js/Pages/Home.svelte'),
            readPage('resources/js/Components/public/ProgramExplorer.svelte'),
            readPage('resources/js/Components/public/AdmissionsGateway.svelte'),
        ].join('\n');
        for (const step of homeTour!.steps) {
            const anchor = step.target?.dataTour;
            expect(anchor, `Missing dataTour on Home step ${step.id}`).toBeTruthy();
            expect(homeSurfaceSource).toContain(`data-tour="${anchor}"`);
            expect(homeSurfaceSource).toContain('data-tour-spotlight');
        }
    });
});
