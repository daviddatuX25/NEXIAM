#!/usr/bin/env node
import { createHash } from 'node:crypto';
import { execFile } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { promisify } from 'node:util';
import { fileURLToPath } from 'node:url';

const execFileAsync = promisify(execFile);

const SCRIPT_DIR = path.dirname(fileURLToPath(import.meta.url));
const SYSTEM_DIR = path.resolve(SCRIPT_DIR, '..');
const MANIFEST_PATH = path.join(SYSTEM_DIR, 'resources/js/lib/walkthrough/voice-manifest.json');
const AUDIO_ROOT = path.join(SYSTEM_DIR, 'public/audio/xiam');
const VOICES = {
    en: process.env.XIAM_VOICE_ID || 'en-US-AndrewNeural',
    fil: process.env.XIAM_FIL_VOICE_ID || 'fil-PH-AngeloNeural',
};
const LOCALES = ['en', 'fil'];
const VENV_DIR = process.env.XIAM_TTS_VENV || '/tmp/.nexiam-edge-tts-venv';

const args = new Set(process.argv.slice(2));
const checkOnly = args.has('--check');
const pruneUnused = args.has('--prune');
const forceRegenerate = args.has('--force');

function log(message) {
    process.stdout.write(`[xiam-voice-cache] ${message}\n`);
}

if (checkOnly) {
    if (!fs.existsSync(MANIFEST_PATH)) {
        throw new Error(`Missing voice manifest at ${MANIFEST_PATH}`);
    }
    const manifest = JSON.parse(fs.readFileSync(MANIFEST_PATH, 'utf8'));
    let missing = 0;
    let totalVerified = 0;
    for (const locale of LOCALES) {
        const entries = Object.entries(manifest[locale] || {});
        for (const [hash, url] of entries) {
            const rel = String(url).replace(/^\/+/, '');
            const abs = path.join(SYSTEM_DIR, 'public', rel);
            if (!fs.existsSync(abs) || fs.statSync(abs).size < 128) {
                console.error(`Missing or invalid cached '${locale}' voice asset (${hash}): ${abs}`);
                missing++;
            } else {
                totalVerified++;
            }
        }
    }
    if (missing > 0) {
        process.exit(1);
    }
    log(`Verified ${totalVerified} cached voice assets across (${LOCALES.join(', ')}).`);
    process.exit(0);
}

async function resolveEdgeTtsBin() {
    const candidateBins = [
        process.env.EDGE_TTS_BIN,
        path.join(VENV_DIR, 'bin/edge-tts'),
    ].filter(Boolean);

    for (const bin of candidateBins) {
        if (fs.existsSync(bin)) {
            return bin;
        }
    }

    log(`Creating isolated Edge TTS virtualenv at ${VENV_DIR}...`);
    await execFileAsync('python3', ['-m', 'venv', VENV_DIR]);
    await execFileAsync(path.join(VENV_DIR, 'bin/pip'), ['install', '-q', 'edge-tts']);
    return path.join(VENV_DIR, 'bin/edge-tts');
}

function finiteSampleVariants() {
    const basePrograms = [{ id: 1, code: 'BSIT', name: 'BS Information Technology' }];
    return [
        { label: 'default', props: {}, context: {} },
        { label: 'empty', props: { page_state: 'empty', items: [], sessions: [], cycles: [], applications: [], notices: [], programs: [] }, context: { pageState: 'empty', totalCount: 0, passedCount: 0 } },
        { label: 'denied', props: { page_state: 'denied', access_denied: true }, context: { pageState: 'denied', canManage: false } },
        {
            label: 'open_ready',
            props: {
                page_state: 'ready',
                public_intake_open: true,
                opening_alerts_available: true,
                can_manage: true,
                exam_scheduling_requires_acceptance: false,
                uses_seating_arrangements: true,
                cycles: [{ id: 1, is_active: true, exam_scheduling_requires_acceptance: false }],
                sessions: [{ id: 1, status: 'published', booking_mode: 'open_for_reservation', capacity: 30, assigned_count: 10 }],
                programs: basePrograms,
                notices: [{ id: 1, has_draft: true }],
                master_controls: { outbound_email_enabled: true, portal_inbox_enabled: true, staff_action_alerts_enabled: false, can_manage: true },
                capabilities: { can_manage: true, can_create: true, can_publish: true },
            },
            context: {
                pageState: 'ready',
                canManage: true,
                totalCount: 5,
                passedCount: 5,
                isFullyReady: true,
                intakeOpen: true,
                seatingEnabled: true,
                bookingState: 'open',
                allowSchedulingBeforeAcceptance: true,
            },
        },
        {
            label: 'closed_restricted',
            props: {
                page_state: 'ready',
                public_intake_open: false,
                opening_alerts_available: false,
                can_manage: false,
                exam_scheduling_requires_acceptance: true,
                uses_seating_arrangements: false,
                cycles: [{ id: 1, is_active: true, exam_scheduling_requires_acceptance: true }],
                sessions: [{ id: 1, status: 'draft', booking_mode: 'staff_only', capacity: 30, assigned_count: 0 }],
                capabilities: { can_manage: false },
            },
            context: {
                pageState: 'ready',
                canManage: false,
                totalCount: 5,
                passedCount: 2,
                isFullyReady: false,
                intakeOpen: false,
                seatingEnabled: false,
                bookingState: 'pending',
                allowSchedulingBeforeAcceptance: false,
            },
        },
        {
            label: 'booked_accepted',
            props: {
                page_state: 'ready',
                uses_seating_arrangements: true,
                exam_scheduling_requires_acceptance: true,
            },
            context: {
                bookingState: 'booked',
                hasAppointment: true,
                hasPublishedResult: true,
                resultReleased: true,
                seatingEnabled: true,
                clearanceStatus: 'ready',
                requiresAcceptance: true,
                attemptStatus: 'accepted',
            },
        },
        {
            label: 'completed_unavailable',
            props: { page_state: 'ready' },
            context: {
                bookingState: 'completed',
                attemptStatus: 'dismissed',
                hasAppointment: false,
                hasPublishedResult: false,
                resultReleased: false,
                seatingEnabled: false,
                clearanceStatus: 'unavailable',
            },
        },
        ...['new', 'transferee', 'als', 'all'].flatMap((applicantType) => [
            {
                label: `apply_open_${applicantType}_docs`,
                props: {
                    page_state: 'ready',
                    window: { id: 1 },
                    cycle: { id: 1 },
                    programs: basePrograms.concat([{ id: 2, code: 'BSCS', name: 'BS Computer Science' }]),
                    privacy_policy: { id: 1 },
                    document_uploads_enabled: true,
                },
                context: {
                    entityKey: 'apply',
                    safetyKey: `open:${applicantType}:docs:ok`,
                    freshness: 'current',
                    pageState: 'open',
                    hasCycle: true,
                    hasWindow: true,
                    programCount: 2,
                    openingAlertsAvailable: false,
                    documentUploadsEnabled: true,
                    hasDocumentAvailabilityError: false,
                    hasPrivacyPolicy: true,
                    hasConflict: false,
                    applicantType,
                },
            },
            {
                label: `apply_open_${applicantType}_docs_err`,
                props: {
                    page_state: 'ready',
                    window: { id: 1 },
                    cycle: { id: 1 },
                    programs: basePrograms.concat([{ id: 2, code: 'BSCS', name: 'BS Computer Science' }]),
                    privacy_policy: { id: 1 },
                    document_uploads_enabled: true,
                },
                context: {
                    entityKey: 'apply',
                    safetyKey: `open:${applicantType}:docs-err:ok`,
                    freshness: 'current',
                    pageState: 'open',
                    hasCycle: true,
                    hasWindow: true,
                    programCount: 2,
                    openingAlertsAvailable: false,
                    documentUploadsEnabled: true,
                    hasDocumentAvailabilityError: true,
                    hasPrivacyPolicy: true,
                    hasConflict: false,
                    applicantType,
                },
            },
            {
                label: `apply_open_${applicantType}_no_docs_conflict`,
                props: {
                    page_state: 'ready',
                    window: { id: 1 },
                    cycle: { id: 1 },
                    programs: basePrograms.concat([{ id: 2, code: 'BSCS', name: 'BS Computer Science' }]),
                    privacy_policy: { id: 1 },
                    document_uploads_enabled: false,
                    application_conflict: { id: 1 },
                },
                context: {
                    entityKey: 'apply',
                    safetyKey: `open:${applicantType}:no-docs:conflict`,
                    freshness: 'current',
                    pageState: 'open',
                    hasCycle: true,
                    hasWindow: true,
                    programCount: 2,
                    openingAlertsAvailable: false,
                    documentUploadsEnabled: false,
                    hasDocumentAvailabilityError: false,
                    hasPrivacyPolicy: true,
                    hasConflict: true,
                    applicantType,
                },
            },
        ]),
        {
            label: 'apply_blocked_single_program',
            props: {
                page_state: 'ready',
                window: { id: 1 },
                cycle: { id: 1 },
                programs: basePrograms,
                privacy_policy: { id: 1 },
            },
            context: {
                entityKey: 'apply',
                safetyKey: 'open-blocked-programs-1',
                freshness: 'current',
                pageState: 'open',
                hasCycle: true,
                hasWindow: true,
                programCount: 1,
                openingAlertsAvailable: false,
                documentUploadsEnabled: false,
                hasDocumentAvailabilityError: false,
                hasPrivacyPolicy: true,
                hasConflict: false,
                applicantType: 'all',
            },
        },
        {
            label: 'apply_blocked_no_programs',
            props: {
                page_state: 'ready',
                window: { id: 1 },
                cycle: { id: 1 },
                programs: [],
                privacy_policy: { id: 1 },
            },
            context: {
                entityKey: 'apply',
                safetyKey: 'open-blocked-programs-0',
                freshness: 'current',
                pageState: 'open',
                hasCycle: true,
                hasWindow: true,
                programCount: 0,
                openingAlertsAvailable: false,
                documentUploadsEnabled: false,
                hasDocumentAvailabilityError: false,
                hasPrivacyPolicy: true,
                hasConflict: false,
                applicantType: 'all',
            },
        },
        {
            label: 'apply_blocked_policy',
            props: {
                page_state: 'ready',
                window: { id: 1 },
                cycle: { id: 1 },
                programs: basePrograms.concat([{ id: 2, code: 'BSCS', name: 'BS Computer Science' }]),
                privacy_policy: null,
            },
            context: {
                entityKey: 'apply',
                safetyKey: 'open-blocked-policy',
                freshness: 'current',
                pageState: 'open',
                hasCycle: true,
                hasWindow: true,
                programCount: 2,
                openingAlertsAvailable: false,
                documentUploadsEnabled: false,
                hasDocumentAvailabilityError: false,
                hasPrivacyPolicy: false,
                hasConflict: false,
                applicantType: 'all',
            },
        },
    ];
}

const { createServer } = await import('vite');
const vite = await createServer({
    root: SYSTEM_DIR,
    logLevel: 'silent',
    server: { middlewareMode: true },
    appType: 'custom',
});

const phrasesByLocale = {
    en: new Map(),
    fil: new Map(),
};
try {
    const pageGuides = await vite.ssrLoadModule('/resources/js/lib/walkthrough/page-guides.ts');
    const resolver = await vite.ssrLoadModule('/resources/js/lib/walkthrough/resolver.ts');
    const voiceMod = await vite.ssrLoadModule('/resources/js/lib/walkthrough/voice.ts');
    const filipinoMod = await vite.ssrLoadModule('/resources/js/lib/walkthrough/filipino.ts');

    const coverage = pageGuides.PAGE_GUIDE_COVERAGE || [];
    const toursMod = await vite.ssrLoadModule('/resources/js/lib/walkthrough/tours.ts');
    const variants = finiteSampleVariants();
    const collectedDefs = [];

    const recordSteps = (steps) => {
        for (const step of steps || []) {
            if (step.narrationLocale === 'off') continue;
            for (const locale of LOCALES) {
                const rawSpoken = filipinoMod.localizeStepNarration(step, locale);
                const spoken = voiceMod.normalizeNarrationText(rawSpoken ?? '');
                if (!spoken || spoken.length > 900) continue;
                const hash = voiceMod.voiceCacheKey(locale, spoken);
                if (!phrasesByLocale[locale].has(hash)) {
                    phrasesByLocale[locale].set(hash, spoken);
                }
            }
        }
    };

    for (const entry of coverage) {
        if (!entry || entry.status === 'excluded') continue;
        const component = entry.componentName;
        const routes = entry.routePatterns?.length ? entry.routePatterns : [`/${component.toLowerCase()}`];
        const url = routes[0];

        for (const variant of variants) {
            let def;
            try {
                def = pageGuides.resolvePageGuide(component, url, variant.props, variant.context);
            } catch {
                continue;
            }
            if (def) {
                collectedDefs.push({ def, context: variant.context });
            }
        }
    }

    for (const tourKey of toursMod.listTourKeys?.() || []) {
        for (const variant of variants) {
            try {
                const resolvedTour = toursMod.getTour?.(tourKey, variant.context);
                if (resolvedTour?.steps?.length) {
                    recordSteps(resolvedTour.steps);
                }
            } catch {
                // Skip unresolvable context combinations cleanly
            }
        }
    }

    for (const { def, context } of collectedDefs) {
        let resolved;
        try {
            const resolveFn = resolver.resolveTour || resolver.resolveTourDefinition;
            resolved = resolveFn?.(def, context);
        } catch {
            continue;
        }
        if (resolved?.steps) {
            recordSteps(resolved.steps);
        }
    }
} finally {
    await vite.close();
}

const edgeTtsBin = await resolveEdgeTtsBin();
const previousManifest = fs.existsSync(MANIFEST_PATH)
    ? JSON.parse(fs.readFileSync(MANIFEST_PATH, 'utf8'))
    : {};
const previousVoices = previousManifest.voices || (previousManifest.voice ? { en: previousManifest.voice } : {});

const pending = [];
for (const locale of LOCALES) {
    const localeDir = path.join(AUDIO_ROOT, locale);
    fs.mkdirSync(localeDir, { recursive: true });
    const voice = VOICES[locale];
    const regenerateLocale = forceRegenerate || (previousVoices[locale] !== voice);

    for (const [hash, text] of phrasesByLocale[locale].entries()) {
        const outPath = path.join(localeDir, `${hash}.mp3`);
        if (regenerateLocale || !fs.existsSync(outPath) || fs.statSync(outPath).size < 128) {
            pending.push({ locale, voice, hash, text, outPath });
        }
    }
}

log(`Discovered ${phrasesByLocale.en.size} EN + ${phrasesByLocale.fil.size} FIL phrases (${pending.length} new/changed to synthesize).`);

const CONCURRENCY = 16;
const MAX_ATTEMPTS = 5;
let synthesized = 0;
let failed = 0;

if (pending.length > 0) {
    const pythonBin = path.join(path.dirname(edgeTtsBin), 'python');
    const useBatchPython = fs.existsSync(pythonBin);
    if (useBatchPython) {
        const { spawn } = await import('node:child_process');
        const pyScript = `
import asyncio, json, os, sys
import edge_tts

async def synth_one(sem, item):
    tmp = item["outPath"] + f".tmp.{os.getpid()}"
    for attempt in range(1, ${MAX_ATTEMPTS} + 1):
        try:
            async with sem:
                comm = edge_tts.Communicate(item["text"], item["voice"])
                await comm.save(tmp)
            if os.path.exists(tmp) and os.path.getsize(tmp) >= 128:
                os.replace(tmp, item["outPath"])
                return True, item["hash"]
            raise RuntimeError("Empty audio")
        except Exception as exc:
            if os.path.exists(tmp):
                os.unlink(tmp)
            if attempt == ${MAX_ATTEMPTS}:
                sys.stderr.write(f'Failed {item["locale"]} {item["hash"]}: {exc}\\n')
                return False, item["hash"]
            await asyncio.sleep(0.75 * attempt)

async def main():
    items = json.load(sys.stdin)
    sem = asyncio.Semaphore(${CONCURRENCY})
    done = 0
    ok_count = 0
    fail_count = 0
    tasks = [asyncio.create_task(synth_one(sem, it)) for it in items]
    for fut in asyncio.as_completed(tasks):
        ok, _ = await fut
        done += 1
        if ok:
            ok_count += 1
        else:
            fail_count += 1
        if done % 50 == 0 or done == len(items):
            sys.stdout.write(f"[xiam-voice-cache] Synthesized {done}/{len(items)} (ok={ok_count}, failed={fail_count})\\n")
            sys.stdout.flush()
    sys.exit(1 if fail_count > 0 else 0)

asyncio.run(main())
`;
        await new Promise((resolve, reject) => {
            const child = spawn(pythonBin, ['-c', pyScript], { stdio: ['pipe', 'pipe', 'pipe'] });
            child.stdout.on('data', (d) => process.stdout.write(d));
            child.stderr.on('data', (d) => process.stderr.write(d));
            child.on('close', (code) => {
                if (code === 0) {
                    synthesized = pending.length;
                    resolve();
                } else {
                    failed = pending.filter((i) => !fs.existsSync(i.outPath) || fs.statSync(i.outPath).size < 128).length;
                    synthesized = pending.length - failed;
                    resolve();
                }
            });
            child.on('error', reject);
            child.stdin.end(JSON.stringify(pending));
        });
    }
}

const nextManifest = {
    voice: VOICES.en,
    voices: VOICES,
};

for (const locale of LOCALES) {
    const localeDir = path.join(AUDIO_ROOT, locale);
    if (pruneUnused) {
        for (const file of fs.readdirSync(localeDir)) {
            if (!file.endsWith('.mp3')) continue;
            const hash = file.slice(0, -4);
            if (!phrasesByLocale[locale].has(hash)) {
                fs.unlinkSync(path.join(localeDir, file));
            }
        }
    }

    const entries = {};
    for (const hash of [...phrasesByLocale[locale].keys()].sort()) {
        const outPath = path.join(localeDir, `${hash}.mp3`);
        if (fs.existsSync(outPath) && fs.statSync(outPath).size >= 128) {
            entries[hash] = `/audio/xiam/${locale}/${hash}.mp3`;
        }
    }
    nextManifest[locale] = entries;
}

fs.writeFileSync(
    MANIFEST_PATH,
    `${JSON.stringify(nextManifest, null, 2)}\n`,
);

log(`Manifest updated: ${Object.keys(nextManifest.en).length} EN + ${Object.keys(nextManifest.fil).length} FIL clips (failed=${failed}).`);
if (failed > 0) {
    process.exit(1);
}
