<script>
    import { usePage } from '@inertiajs/svelte';
    import {
        ArrowLeft,
        Award,
        BookOpen,
        Bot,
        CalendarCheck2,
        Cpu,
        Database,
        FileCheck2,
        GraduationCap,
        Layers,
        ScanLine,
        ShieldCheck,
        Sparkles,
        Users,
    } from 'lucide-svelte';
    import HomeLayout from '@/Layouts/HomeLayout.svelte';
    import NexiamLogo from '@/Components/kit/NexiamLogo.svelte';
    import { Badge } from '@/Components/ui/badge';
    import { Button } from '@/Components/ui/button';
    import { isPublicIntakeOpen } from '@/lib/public-application-cta';

    let {
        institution = {
            name: 'Ilocos Sur Polytechnic State College',
            short_name: 'ISPSC',
            campus: 'Tagudin Campus',
            location: 'Tagudin, Ilocos Sur',
        },
        alerts = [],
        navigation = null,
        activeSeason = null,
    } = $props();

    const page = usePage();
    const publicIntakeOpen = $derived(
        isPublicIntakeOpen(activeSeason, page.props.public_intake_open),
    );

    let portraitErrors = $state({
        david: false,
        jaypee: false,
        christine: false,
    });

    const leadDeveloper = {
        key: 'david',
        name: 'David Datu N. Sarmiento',
        initials: 'DS',
        photo: '/assets/researchers/daviddatusarmiento.png',
        role: 'Lead Architecture & Full-Stack Systems Developer',
        program: '4th-Year BS Information Technology · College of Arts and Sciences',
        summary:
            'Architected and engineered the end-to-end NEXIAM admissions, testing, scoring, and counseling platform across Laravel 13, PostgreSQL, Svelte 5 / Inertia, and containerized production infrastructure.',
        highlights: [
            {
                title: 'Domain & Capability Architecture',
                detail: 'Designed role- and capability-scoped workflows spanning Admin/MIS, HR, Registrar, Guidance, Deans, Program Heads, Proctors, and Applicants with hash-chained audit logging.',
            },
            {
                title: 'Transactional Scheduling & Quota Engine',
                detail: 'Built atomic lock/version protocols for exam room seat reservations, hybrid self-booking, Release Day advising schedules, and real-time program quota tracking.',
            },
            {
                title: 'OMR Authoring & Optical Scoring Pipeline',
                detail: 'Implemented custom calibration answer-sheet studios, shuffled multi-set booklets, camera/scanner batch capture workflows, and deterministic booklet-set grading.',
            },
            {
                title: 'CMI Decision Support, Xiam AI & Dual Cutover',
                detail: 'Integrated TabPFN-backed Course Match Index (CMI) advisory scoring, Xiam RAG institutional knowledge copilot & walkthroughs, and dual OVH + On-Prem Docker CI/CD pipelines.',
            },
        ],
        stack: [
            'Laravel 13',
            'PostgreSQL',
            'Svelte 5 + Inertia',
            'Tailwind CSS',
            'Docker & Caddy',
            'OMR Vision / Python',
            'TabPFN / CMI',
            'RAG AI Governance',
        ],
    };

    const coResearchers = [
        {
            key: 'jaypee',
            name: 'Jaypee G. Pagaduan',
            initials: 'JP',
            photo: '/assets/researchers/jaypeepagaduan.png',
            role: 'Lead QA & Systems Analyst',
            subtitle: 'Technical Writer & Documenter · 4th-Year BSIT Researcher',
            contributions:
                'Led end-to-end functional quality assurance, multi-office acceptance scenario verification, workflow edge-case testing, and formal systems & user manual documentation.',
        },
        {
            key: 'christine',
            name: 'Christine M. Lopez',
            initials: 'CL',
            photo: '/assets/researchers/christinelopez.png',
            role: 'Instrument & Data Validation',
            subtitle: 'Technical Writer & Documenter · 4th-Year BSIT Researcher',
            contributions:
                'Coordinated Technology Acceptance Model (TAM) research instrument validation, RA 10173 data privacy compliance alignment, first-year student field data collection, and capstone manuscript synthesis.',
        },
    ];

    const systemPillars = [
        {
            icon: ShieldCheck,
            title: 'Role-Based Institutional Governance',
            description:
                'Strict capability boundaries isolate Admin/MIS setup, HR onboarding, Registrar verification/clearance, Guidance assessment/advising, and Program Head quotas.',
        },
        {
            icon: CalendarCheck2,
            title: 'Atomic Scheduling & Admission Clearance',
            description:
                'Supports direct-to-exam and document-first cycles, hybrid room/seat allocation, QR check-in attendance monitoring, and final matriculation clearance.',
        },
        {
            icon: ScanLine,
            title: 'OMR Answer Sheets & Multi-Set Booklets',
            description:
                'Provides printable calibration answer sheets, A/B/C/D set shuffling, camera-assisted or scanner batch capture, and auditable manual/OMR aptitude scoring.',
        },
        {
            icon: Cpu,
            title: 'CMI Advisory Support & Result Printing',
            description:
                'Combines six-domain aptitude percentiles and strand baselines via Course Match Index (CMI) alongside institution-branded official PDF notices and scorecards.',
        },
        {
            icon: Bot,
            title: 'Xiam Institutional Copilot & Walkthroughs',
            description:
                'Context-aware RAG assistance strictly bounded by approved public FAQs and internal procedures with ask-count budgeting and emergency circuit breakers.',
        },
        {
            icon: Database,
            title: 'Dual Cloud + On-Premise Resilience',
            description:
                'Packaged as immutable Docker releases with automated database backup synchronization between OVH cloud hosting and local Tagudin campus infrastructure.',
        },
    ];

    const leadership = [
        {
            icon: GraduationCap,
            label: 'Capstone Adviser',
            name: 'Dr. Zeus Vincent Mendoza',
        },
        {
            icon: BookOpen,
            label: 'Language Critic / English Expert',
            name: 'Imelda Binay-an, PhD',
        },
        {
            icon: Award,
            label: 'Campus Director',
            name: 'Dr. Daniel Juan B. Ramirez',
        },
    ];
</script>

<svelte:head>
    <title>About NEXIAM · Capstone Research & Development</title>
    <meta
        name="description"
        content="NEXIAM: A Role-Based College Admission Testing System for the Guidance and Registrar Offices at ISPSC Tagudin Campus — Capstone research overview and engineering portfolio."
    />
</svelte:head>

<HomeLayout {institution} {alerts} {navigation} {activeSeason}>
    <div class="mx-auto max-w-7xl space-y-16 px-4 py-10 sm:px-6 sm:py-14 lg:px-8 lg:py-16">
        <!-- Hero: NEXIAM System & Capstone Identity -->
        <section class="border-border/70 bg-card/85 relative overflow-hidden rounded-3xl border p-6 shadow-sm sm:p-10 lg:p-12">
            <div
                class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(circle_at_85%_15%,oklch(0.75_0.12_145_/_0.14),transparent_40%),radial-gradient(circle_at_10%_90%,oklch(0.68_0.16_20_/_0.1),transparent_38%)]"
                aria-hidden="true"
            ></div>

            <div class="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl space-y-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <Badge variant="success">
                            <Sparkles class="mr-1.5 size-3.5" />
                            BSIT Capstone Research &amp; Engineering
                        </Badge>
                        <Badge variant="secondary">
                            ISPSC Tagudin Campus · College of Arts &amp; Sciences
                        </Badge>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="border-border/70 bg-background flex size-14 shrink-0 items-center justify-center rounded-2xl border p-2 shadow-xs sm:size-16">
                            <NexiamLogo variant="mark" size="lg" class="size-10 sm:size-12" />
                        </div>
                        <div>
                            <p class="text-muted-foreground font-mono text-xs font-semibold tracking-[0.2em] uppercase">
                                Official Platform Identity
                            </p>
                            <h1 class="text-foreground text-3xl font-bold tracking-tight sm:text-4xl">
                                NEXIAM
                            </h1>
                        </div>
                    </div>

                    <p class="text-foreground text-lg leading-relaxed font-semibold sm:text-xl">
                        A Role-Based College Admission Testing System for the Guidance and Registrar Offices at ISPSC Tagudin Campus
                    </p>

                    <p class="text-muted-foreground text-sm leading-7 sm:text-base">
                        Designed and developed as a 4th-year BS Information Technology capstone project to modernize campus admissions from online intake and credential review through examination scheduling, OMR optical sheet scoring, Course Match Index (CMI) advising, and final enrollment clearance—built specifically around institutional governance, auditability, and student accessibility.
                    </p>

                    <div class="flex flex-wrap gap-3 pt-1">
                        <Button href="/" variant="outline" class="gap-2">
                            <ArrowLeft class="size-4" />
                            <span>Back to Campus Home</span>
                        </Button>
                        <Button href={publicIntakeOpen ? '/apply' : '/applicant/login'} class="gap-2">
                            <span>{publicIntakeOpen ? 'Open Application Form' : 'Open Applicant Portal'}</span>
                        </Button>
                    </div>
                </div>

                <div class="border-border/70 bg-muted/35 grid w-full max-w-md shrink-0 grid-cols-2 gap-3 rounded-2xl border p-4 sm:p-5">
                    <div class="border-border/60 bg-background/80 rounded-xl border p-3.5">
                        <p class="text-muted-foreground font-mono text-[11px] uppercase">Research Site</p>
                        <p class="text-foreground mt-1 text-sm font-bold">ISPSC Tagudin</p>
                        <p class="text-muted-foreground mt-0.5 text-xs">Tagudin, Ilocos Sur</p>
                    </div>
                    <div class="border-border/60 bg-background/80 rounded-xl border p-3.5">
                        <p class="text-muted-foreground font-mono text-[11px] uppercase">Evaluation Model</p>
                        <p class="text-foreground mt-1 text-sm font-bold">TAM Study</p>
                        <p class="text-muted-foreground mt-0.5 text-xs">276+ target (Slovin, N=890)</p>
                    </div>
                    <div class="border-border/60 bg-background/80 rounded-xl border p-3.5">
                        <p class="text-muted-foreground font-mono text-[11px] uppercase">Core Stack</p>
                        <p class="text-foreground mt-1 text-sm font-bold">Laravel + Svelte 5</p>
                        <p class="text-muted-foreground mt-0.5 text-xs">PostgreSQL · Docker</p>
                    </div>
                    <div class="border-border/60 bg-background/80 rounded-xl border p-3.5">
                        <p class="text-muted-foreground font-mono text-[11px] uppercase">Privacy Standard</p>
                        <p class="text-foreground mt-1 text-sm font-bold">RA 10173</p>
                        <p class="text-muted-foreground mt-0.5 text-xs">Data Privacy compliant</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Portfolio Highlight: Lead Architect & Researcher + Team -->
        <section class="space-y-8" aria-labelledby="team-heading">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-primary font-mono text-xs font-bold tracking-[0.2em] uppercase">
                        Research &amp; Engineering Team
                    </p>
                    <h2 id="team-heading" class="text-foreground mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                        Developer &amp; Capstone Researchers
                    </h2>
                    <p class="text-muted-foreground mt-1 text-sm">
                        4th-Year Bachelor of Science in Information Technology (BSIT) · College of Arts and Sciences
                    </p>
                </div>
                <div class="text-muted-foreground inline-flex items-center gap-2 text-xs font-medium">
                    <Users class="text-primary size-4" />
                    <span>Built &amp; validated with ISPSC Guidance, Registrar, and Program Leadership</span>
                </div>
            </div>

            <!-- Lead Developer Spotlight Card (David Datu N. Sarmiento) -->
            <article class="border-primary/30 bg-card relative overflow-hidden rounded-3xl border p-6 shadow-sm sm:p-8">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-8">
                    <div class="flex shrink-0 flex-col items-center gap-3 sm:flex-row lg:w-64 lg:flex-col lg:items-start">
                        <div class="border-primary/30 bg-muted relative size-28 overflow-hidden rounded-2xl border-2 shadow-sm sm:size-32">
                            {#if !portraitErrors.david}
                                <img
                                    src={leadDeveloper.photo}
                                    alt={leadDeveloper.name}
                                    class="size-full object-cover object-top"
                                    onerror={() => (portraitErrors.david = true)}
                                />
                            {:else}
                                <div class="text-primary flex size-full items-center justify-center font-mono text-2xl font-bold">
                                    {leadDeveloper.initials}
                                </div>
                            {/if}
                        </div>
                        <div class="text-center sm:text-left">
                            <Badge variant="default" class="mb-2">Lead Developer &amp; Researcher</Badge>
                            <h3 class="text-foreground text-xl font-bold tracking-tight">
                                {leadDeveloper.name}
                            </h3>
                            <p class="text-primary mt-0.5 text-xs font-semibold">
                                {leadDeveloper.role}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                Technical Writer &amp; Documenter · {leadDeveloper.program}
                            </p>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 space-y-5">
                        <p class="text-muted-foreground text-sm leading-7">
                            {leadDeveloper.summary}
                        </p>

                        <div class="grid gap-3 sm:grid-cols-2">
                            {#each leadDeveloper.highlights as item (item.title)}
                                <div class="border-border/70 bg-muted/30 rounded-xl border p-3.5">
                                    <h4 class="text-foreground text-xs font-bold tracking-wide uppercase">
                                        {item.title}
                                    </h4>
                                    <p class="text-muted-foreground mt-1.5 text-xs leading-5">
                                        {item.detail}
                                    </p>
                                </div>
                            {/each}
                        </div>

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            {#each leadDeveloper.stack as tech (tech)}
                                <span class="border-border/70 bg-background text-muted-foreground rounded-full border px-2.5 py-0.5 font-mono text-[11px] font-medium">
                                    {tech}
                                </span>
                            {/each}
                        </div>
                    </div>
                </div>
            </article>

            <!-- Co-Researchers Grid -->
            <div class="grid gap-5 md:grid-cols-2">
                {#each coResearchers as researcher (researcher.key)}
                    <article class="border-border/70 bg-card flex flex-col gap-4 rounded-2xl border p-5 shadow-xs sm:flex-row sm:items-start sm:p-6">
                        <div class="border-border bg-muted size-20 shrink-0 overflow-hidden rounded-2xl border">
                            {#if !portraitErrors[researcher.key]}
                                <img
                                    src={researcher.photo}
                                    alt={researcher.name}
                                    class="size-full object-cover object-top"
                                    onerror={() => (portraitErrors[researcher.key] = true)}
                                />
                            {:else}
                                <div class="text-primary flex size-full items-center justify-center font-mono text-lg font-bold">
                                    {researcher.initials}
                                </div>
                            {/if}
                        </div>
                        <div class="min-w-0 space-y-1.5">
                            <h3 class="text-foreground text-base font-bold">{researcher.name}</h3>
                            <p class="text-primary text-xs font-semibold">{researcher.role}</p>
                            <p class="text-muted-foreground text-[11px] font-medium">{researcher.subtitle}</p>
                            <p class="text-muted-foreground pt-1 text-xs leading-5">
                                {researcher.contributions}
                            </p>
                        </div>
                    </article>
                {/each}
            </div>

            <!-- Academic Leadership & Clearances -->
            <div class="border-border/70 bg-muted/30 grid gap-4 rounded-2xl border p-5 sm:grid-cols-3">
                {#each leadership as person (person.label)}
                    {@const IconComponent = person.icon}
                    <div class="flex items-center gap-3">
                        <div class="border-border/60 bg-background text-primary flex size-10 shrink-0 items-center justify-center rounded-xl border">
                            <IconComponent class="size-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-muted-foreground text-[11px] font-semibold tracking-wider uppercase">
                                {person.label}
                            </p>
                            <p class="text-foreground truncate text-sm font-bold">{person.name}</p>
                        </div>
                    </div>
                {/each}
            </div>
        </section>

        <!-- Capstone Development & Research Architecture Pillars -->
        <section class="space-y-6" aria-labelledby="architecture-heading">
            <div>
                <p class="text-primary font-mono text-xs font-bold tracking-[0.2em] uppercase">
                    System &amp; Research Scope
                </p>
                <h2 id="architecture-heading" class="text-foreground mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                    Development &amp; Research Highlights
                </h2>
                <p class="text-muted-foreground mt-1 max-w-3xl text-sm">
                    Engineered to replace fragmented spreadsheet and manual paper pipelines with role-isolated workflows, auditable grading, and empirically evaluated usability.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {#each systemPillars as pillar (pillar.title)}
                    {@const IconComponent = pillar.icon}
                    <div class="border-border/70 bg-card rounded-2xl border p-5 shadow-xs">
                        <div class="bg-primary/10 text-primary mb-3 inline-flex size-10 items-center justify-center rounded-xl">
                            <IconComponent class="size-5" />
                        </div>
                        <h3 class="text-foreground text-sm font-bold">{pillar.title}</h3>
                        <p class="text-muted-foreground mt-1.5 text-xs leading-6">
                            {pillar.description}
                        </p>
                    </div>
                {/each}
            </div>

            <div class="border-border/70 bg-card flex flex-col justify-between gap-4 rounded-2xl border p-6 sm:flex-row sm:items-center">
                <div class="flex items-start gap-3.5">
                    <div class="bg-pine-soft text-pine border-pine-border mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl border">
                        <FileCheck2 class="size-5" />
                    </div>
                    <div>
                        <h3 class="text-foreground text-sm font-bold">
                            Formal Institutional Clearance &amp; Field Validation
                        </h3>
                        <p class="text-muted-foreground mt-1 max-w-2xl text-xs leading-5">
                            Developed and fielded under signed Permit to Conduct Research, Official Guidance &amp; Registrar Deployment Authority, English Critique Certification, and Technology Acceptance Model (TAM) evaluation.
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <Layers class="text-muted-foreground size-4" />
                    <span class="text-muted-foreground font-mono text-xs">
                        NEXIAM · ISPSC Tagudin
                    </span>
                </div>
            </div>
        </section>
    </div>
</HomeLayout>
