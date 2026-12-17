<script>
    import { Button } from '@/Components/ui/button';
    import { Badge } from '@/Components/ui/badge';
    import { ChevronDown, ChevronUp, SlidersHorizontal, Info, ScrollText, CheckCircle2, AlertTriangle } from 'lucide-svelte';

    let {
        vocationalProfile = null,
        selectedProgram = null,
        applicantEvidence = null,
        onOpenSupplementalEvidence,
    } = $props();

    let infoOpen = $state(false);

    const programCode = $derived(selectedProgram?.program_code ?? selectedProgram?.code ?? '');
    const programName = $derived(selectedProgram?.program_name ?? selectedProgram?.name ?? programCode);
    const programTarget = $derived(
        programCode ? (vocationalProfile?.program_targets?.[programCode] ?? null) : null
    );

    const applicantStrand = $derived(
        applicantEvidence?.strand ?? vocationalProfile?.applicant_strand ?? null
    );

    const applicantType = $derived(applicantEvidence?.applicant_type ?? vocationalProfile?.applicant_type ?? null);
    const nonShsPathway = $derived(applicantType === 'transferee' || applicantType === 'als');
    const alignment = $derived.by(() => {
        if (nonShsPathway) {
            return {
                status: 'not_applicable',
                label: applicantType === 'transferee' ? 'Previous college coursework' : 'ALS — not applicable',
                variant: 'outline',
                colorClass: 'border-border text-muted-foreground bg-muted/20',
                summary: applicantType === 'transferee'
                    ? 'SHS strand comparisons do not apply to previous college coursework. Credit equivalency is not assessed here.'
                    : 'SHS strand comparisons do not establish an ALS equivalent. No education rating or penalty is inferred.',
                cmoReference: null, domainFocus: null, priorityStrands: [], applicantStrand,
            };
        }
        if (!programTarget) {
            return {
                status: 'uncalibrated',
                label: 'Uncalibrated',
                variant: 'outline',
                colorClass: 'border-border text-muted-foreground bg-muted/20',
                summary: 'Curriculum benchmark is not defined for this program.',
                cmoReference: null,
                domainFocus: null,
                priorityStrands: [],
                applicantStrand,
            };
        }

        const priorityStrands = Array.isArray(programTarget.priority_strands) && programTarget.priority_strands.length > 0
            ? programTarget.priority_strands
            : (programTarget.cgp_strand_alignment ? programTarget.cgp_strand_alignment.split(' / ').map((s) => s.trim().replace(/\s*\(.*\)/, '')) : []);

        if (!applicantStrand || typeof applicantStrand !== 'string' || applicantStrand.trim() === '') {
            return {
                status: 'not_recorded',
                label: 'Strand Not Recorded',
                variant: 'secondary',
                colorClass: 'border-border text-muted-foreground bg-muted/30',
                summary: 'Applicant Senior High School strand was not recorded on this application attempt.',
                cmoReference: programTarget.cmo_reference ?? null,
                domainFocus: programTarget.domain_focus ?? null,
                priorityStrands,
                applicantStrand: null,
            };
        }

        const normApp = applicantStrand.toUpperCase().trim();
        let isDirect = false;
        for (const strand of priorityStrands) {
            const normPri = strand.toUpperCase().trim();
            if (
                normApp === normPri
                || normApp.includes(normPri)
                || normPri.includes(normApp)
                || (normPri === 'TVL-ICT' && (normApp.includes('ICT') || normApp.includes('INFORMATION AND COMMUNICATIONS TECHNOLOGY')))
                || (normPri === 'ABM' && normApp.includes('ACCOUNTANCY'))
                || (normPri === 'STEM' && (normApp.includes('SCIENCE') || normApp.includes('STEM')))
                || (normPri === 'HUMSS' && normApp.includes('HUMANITIES'))
            ) {
                isDirect = true;
                break;
            }
        }

        if (isDirect) {
            return {
                status: 'directly_aligned',
                label: 'Directly Aligned',
                variant: 'default',
                colorClass: 'text-emerald-700 dark:text-emerald-300 border-emerald-500/40 bg-emerald-500/10',
                summary: `Applicant graduated strand (${applicantStrand}) directly satisfies the CHED CMO priority curriculum alignment for ${programCode}.`,
                cmoReference: programTarget.cmo_reference ?? null,
                domainFocus: programTarget.domain_focus ?? null,
                priorityStrands,
                applicantStrand,
            };
        }

        if (normApp.includes('GAS') || normApp.includes('GENERAL ACADEMIC')) {
            return {
                status: 'general_academic',
                label: 'General Academic Track',
                variant: 'secondary',
                colorClass: 'text-blue-700 dark:text-blue-300 border-blue-500/40 bg-blue-500/10',
                summary: 'Applicant completed General Academic Strand (GAS); eligible for admission with standard institutional course orientation.',
                cmoReference: programTarget.cmo_reference ?? null,
                domainFocus: programTarget.domain_focus ?? null,
                priorityStrands,
                applicantStrand,
            };
        }

        return {
            status: 'bridging_recommended',
            label: 'Non-Traditional Strand · Bridging Recommended',
            variant: 'outline',
            colorClass: 'text-amber-700 dark:text-amber-300 border-amber-500/40 bg-amber-500/10',
            summary: `Applicant graduated from a non-aligned strand (${applicantStrand}). Cross-strand admission is accommodated under university policy; bridging foundation units may be assigned by the academic department.`,
            cmoReference: programTarget.cmo_reference ?? null,
            domainFocus: programTarget.domain_focus ?? null,
            priorityStrands,
            applicantStrand,
        };
    });
</script>

<section class="min-w-0 rounded-lg border border-border/50 bg-background/50 p-4 space-y-4" aria-label={nonShsPathway ? 'Education background reference' : 'CHED Curriculum & Strand Alignment'}>
    <div class="border-b border-border/40 pb-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-semibold text-foreground flex items-center gap-1.5">
                <ScrollText class="size-4 text-primary" />
                {#if selectedProgram}
                    {nonShsPathway ? 'Education background reference' : 'CHED Curriculum & Strand Alignment'}: {programName} ({programCode})
                {:else}
                    CHED Curriculum &amp; Strand Alignment
                {/if}
            </h3>
            <Badge variant={alignment.variant} class="text-xs font-semibold {alignment.colorClass}">
                {alignment.label}
            </Badge>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">
            {#if nonShsPathway}Recorded background only. No education equivalence or admission decision is made here.{:else}Evaluated for selected program context ({programCode || 'None'}) under CHED Policies, Standards and Guidelines (CMO) and DepEd Career Guidance (CGP) frameworks.{/if}
        </p>
    </div>

    <!-- Active Selection Context Prompt -->
    {#if programCode}
        <div class="rounded-md border border-border/60 bg-muted/30 px-3 py-2 text-xs text-muted-foreground flex flex-wrap items-center justify-between gap-2">
            <span>{nonShsPathway ? 'Selected course' : 'Evaluating selected context'}: <strong class="text-foreground">{programName} ({programCode})</strong></span>
            <span class="text-[11px] italic">{nonShsPathway ? 'Course context only; no credit evaluation' : 'Select any program in the list to evaluate alignment'}</span>
        </div>
    {/if}

    <!-- Comparison Cards -->
    <div class="grid gap-3 sm:grid-cols-2">
        <!-- Applicant Completed Strand -->
        <div class="rounded-xl border border-border/70 bg-card p-4 space-y-2">
            <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-muted-foreground">{nonShsPathway ? (applicantType === 'transferee' ? 'Previous college course' : 'Recorded ALS background') : 'Applicant Completed Strand'}</p>
            {#if alignment.applicantStrand}
                <p class="text-base font-bold text-foreground">{alignment.applicantStrand}</p>
                <Badge variant="outline" class="text-[10px]">Intake Credential on File</Badge>
            {:else}
                <p class="text-sm italic text-muted-foreground">Not recorded on this application attempt</p>
            {/if}
        </div>

        <!-- Program CHED Priority Strands -->
        <div class="rounded-xl border border-border/70 bg-card p-4 space-y-2">
            <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-muted-foreground">{nonShsPathway ? 'Selected course' : 'CHED CMO Priority Strands'}</p>
            {#if nonShsPathway}
                <p class="text-sm text-foreground">{programName} ({programCode})</p>
            {:else if alignment.priorityStrands.length > 0}
                <div class="flex flex-wrap gap-1.5">
                    {#each alignment.priorityStrands as strand}
                        <Badge variant="secondary" class="font-semibold text-xs">{strand}</Badge>
                    {/each}
                </div>
            {:else}
                <p class="text-sm italic text-muted-foreground">No specific priority strand constraint</p>
            {/if}
            {#if alignment.cmoReference}
                <p class="text-xs text-muted-foreground pt-1">{alignment.cmoReference}</p>
            {/if}
        </div>
    </div>

    <!-- Alignment Policy Summary -->
    <div class="rounded-xl border p-4 {alignment.colorClass}">
        <div class="flex items-center gap-1.5 mb-1">
            {#if alignment.status === 'directly_aligned'}
                <CheckCircle2 class="size-4 text-emerald-600 dark:text-emerald-400" />
            {:else if nonShsPathway}
                <Info class="size-4 text-muted-foreground" />
            {:else}
                <AlertTriangle class="size-4 text-amber-600 dark:text-amber-400" />
            {/if}
            <h4 class="text-xs font-bold uppercase tracking-wider">{nonShsPathway ? 'Recorded education reference' : 'Advising & Admission Policy Finding'}</h4>
        </div>
        <p class="text-sm leading-relaxed">{alignment.summary}</p>
        {#if alignment.domainFocus}
            <p class="mt-2 text-xs border-t border-border/30 pt-2 font-medium">Domain focus: {alignment.domainFocus}</p>
        {/if}
    </div>

    <!-- Optional Counselor Note Action -->
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-border/40 pt-3">
        <span class="text-xs text-muted-foreground">{nonShsPathway ? 'Recorded background only; no equivalence, rating or admission decision.' : 'Non-binding guidance finding; does not alter entrance exam percentiles.'}</span>
        {#if typeof onOpenSupplementalEvidence === 'function'}
        <Button
            type="button"
            variant="outline"
            size="sm"
            class="gap-1.5 text-xs font-semibold"
            onclick={onOpenSupplementalEvidence}
        >
            <SlidersHorizontal class="size-3.5" />
            Record Consultation Notes
        </Button>
        {/if}
    </div>

    <!-- Regulatory Reference Disclosure -->
    {#if !nonShsPathway}
    <div class="border-t border-border/40 pt-2">
        <button
            type="button"
            class="flex w-full items-center justify-between py-1 text-xs font-semibold text-muted-foreground hover:text-foreground transition-colors"
            onclick={() => { infoOpen = !infoOpen; }}
            aria-expanded={infoOpen}
        >
            <span class="inline-flex items-center gap-1.5">
                <Info class="size-3.5 text-primary" />
                About CHED CMO Curriculum &amp; Strand Alignment (BR-024)
            </span>
            {#if infoOpen}
                <ChevronUp class="size-3.5" />
            {:else}
                <ChevronDown class="size-3.5" />
            {/if}
        </button>

        {#if infoOpen}
            <div class="mt-2 space-y-2 rounded-lg bg-muted/40 p-3 text-xs text-muted-foreground">
                <p>
                    <strong class="text-foreground">Regulatory Baseline:</strong>
                    Aligned with <em>Commission on Higher Education (CHED) Policies, Standards, and Guidelines (PSGs/CMOs)</em> and <em>Department of Education (DepEd) Career Guidance Program (CGP)</em> curriculum pathways.
                </p>
                {#if alignment.cmoReference}
                    <p>
                        <strong class="text-foreground">{programCode} Benchmark:</strong>
                        Anchored to <em>{alignment.cmoReference}</em>{#if alignment.domainFocus} ({alignment.domainFocus}){/if}.
                    </p>
                {/if}
                <p class="border-t border-border/30 pt-1.5 text-[11px] text-muted-foreground/80">
                    <strong>Advisory Nature (BR-024):</strong> Senior High School strand alignment informs academic advising, potential bridging requirements, and curriculum suitability. It does not disqualify candidates with qualifying entrance exam scores.
                </p>
            </div>
        {/if}
    </div>
    {/if}
</section>
