<script>
    import * as Tabs from '@/Components/ui/tabs';
    import {
        formatValue as display,
        reasonLabel,
        statusLabel,
    } from '@/lib/cmi-consultation.svelte.js';
    import { CMI_APTITUDE_LABELS } from '@/lib/cmiAptitudes';

    let { controller, recordedProfile = null } = $props();

    const tabs = [
        { id: 'aptitude', label: 'Aptitude' },
        { id: 'education', label: 'Education fit' },
        { id: 'gwa', label: 'GWA' },
    ];
    const categoryFills = {
        not: 'fill-destructive',
        less: 'fill-orange-400',
        good: 'fill-yellow-300',
        highly: 'fill-success',
    };
    const categorySwatches = {
        not: 'bg-destructive',
        less: 'bg-orange-400',
        good: 'bg-yellow-300',
        highly: 'bg-success',
    };
    const categoryNames = {
        not: 'Low',
        less: 'Moderate',
        good: 'Strong',
        highly: 'Very strong',
    };
    const centerX = 150;
    const centerY = 132;
    const radarRadius = 88;
    const labels = CMI_APTITUDE_LABELS;

    const domains = $derived(controller.domains);
    const comparison = $derived(controller.comparison);
    const hasSourceComparison = $derived(
        Boolean(comparison?.source?.revision_identity) && Boolean(domains),
    );
    const isSuppressed = $derived(
        controller.accessUnavailable ||
            (Boolean(controller.error) && !hasSourceComparison),
    );
    const hasEligibleComparison = $derived(
        !isSuppressed && hasSourceComparison,
    );
    const serverRadar = $derived(domains?.aptitude?.radar ?? null);
    const canDrawServerRadar = $derived(
        hasEligibleComparison &&
            serverRadar?.available === true &&
            !recordedRows.some((item) => item.conflict) &&
            serverRadar.axes?.length === 6 &&
            serverRadar.applicant?.length === 6 &&
            serverRadar.applicant.every(validRadius) &&
            serverRadar.boundaries?.length === 4 &&
            serverRadar.boundaries.every(
                (boundary) =>
                    boundary.values?.length === 6 &&
                    boundary.values.every(validRadius),
            ),
    );
    const profileAptitudes = $derived(
        Array.isArray(recordedProfile?.aptitudes)
            ? recordedProfile.aptitudes
            : [],
    );
    const recordedRows = $derived.by(() =>
        Object.entries(labels).map(([key, label]) => {
            const records = profileAptitudes.filter((item) => item.key === key);
            const candidates = records.filter(
                (item) =>
                    isFiniteNumber(item.value) && item.available !== false,
            );
            const first = candidates[0] ?? records[0];
            const conflict = candidates.some(
                (item) =>
                    item.value !== first?.value || item.scale !== first?.scale,
            );
            return {
                ...first,
                key,
                label,
                records,
                conflict,
                value: conflict ? null : (first?.value ?? null),
            };
        }),
    );
    const hasProfileValues = $derived(
        recordedRows.some((item) => isFiniteNumber(item.value)),
    );
    const recordedAxes = $derived(
        recordedRows.map((item) =>
            !item.conflict &&
            item.available !== false &&
            isFiniteNumber(item.value) &&
            item.value >= 0 &&
            item.value <= 100 &&
            ['percentile_rank', 'percentile'].includes(item.scale)
                ? item
                : null,
        ),
    );
    const hasCompleteRecordedPercentiles = $derived(
        recordedAxes.every((item) => item !== null),
    );
    const recordedPolygon = $derived(
        hasCompleteRecordedPercentiles
            ? polygon(
                  recordedAxes.map((item) => item.value),
                  100,
              )
            : '',
    );
    const educationRelationships = $derived(
        domains?.education?.relationships ?? [],
    );
    const educationValue = $derived(recordedProfile?.education?.value ?? null);
    const educationPathway = $derived(
        domains?.education?.pathway ?? recordedProfile?.education?.pathway,
    );
    const educationHeading = $derived(
        hasEligibleComparison
            ? comparisonHeading(domains?.education, 'education')
            : controller.selected
              ? 'Benchmark unavailable'
              : educationValue
                ? 'Recorded education'
                : 'Education not recorded',
    );
    const gwaValue = $derived(
        hasEligibleComparison
            ? domains?.gwa?.value
            : recordedProfile?.gwa?.value,
    );
    const gwaScale = $derived(
        hasEligibleComparison
            ? domains?.gwa?.scale
            : recordedProfile?.gwa?.scale,
    );
    const gwaHeading = $derived(
        hasEligibleComparison
            ? comparisonHeading(domains?.gwa, 'gwa')
            : isFiniteNumber(gwaValue)
              ? controller.selected
                  ? 'Benchmark unavailable'
                  : 'Recorded GWA'
              : 'GWA not recorded',
    );
    const gwaBar = $derived.by(() => {
        const bands = hasEligibleComparison ? domains?.gwa?.bands : null;
        const order = ['not', 'less', 'good', 'highly'];
        if (
            !Array.isArray(bands) ||
            bands.length !== 4 ||
            !bands.every(
                (band, index) =>
                    band.category === order[index] &&
                    isFiniteNumber(band.from) &&
                    isFiniteNumber(band.to) &&
                    band.from >= 0 &&
                    band.to <= 100 &&
                    band.from < band.to &&
                    (index === 0 || band.from === bands[index - 1].to),
            )
        )
            return null;
        const minimum = bands[0].from;
        const maximum = bands[3].to;
        return {
            minimum,
            maximum,
            bands: bands.map((band) => ({
                ...band,
                width: ((band.to - band.from) / (maximum - minimum)) * 100,
            })),
        };
    });
    const gwaMarker = $derived(
        gwaBar &&
            domains?.gwa?.status === 'available' &&
            gwaScale === 'percentage_100' &&
            isFiniteNumber(gwaValue) &&
            gwaValue >= gwaBar.minimum &&
            gwaValue <= gwaBar.maximum
            ? ((gwaValue - gwaBar.minimum) /
                  (gwaBar.maximum - gwaBar.minimum)) *
                  100
            : null,
    );
    const disclosureIdentity = $derived(
        `${controller.activeView}:${controller.selected?.id ?? ''}:${comparison?.source?.revision_identity ?? ''}`,
    );

    function comparisonHeading(domain, kind) {
        if (domain?.status === 'available')
            return domain.category_label ?? 'Available';
        if (domain?.status === 'ambiguous') return 'Boundary overlap';
        if (domain?.status === 'not_applicable') return 'Not applicable — ALS';
        if (domain?.reason === 'missing_or_unknown_unit')
            return 'Scale unavailable';
        if (kind === 'gwa' && !isFiniteNumber(domain?.value))
            return 'GWA not recorded';
        if (domain?.status === 'unknown' || domain?.status === 'unreviewed')
            return 'Not classified';
        return 'Benchmark unavailable';
    }

    function isFiniteNumber(value) {
        return typeof value === 'number' && Number.isFinite(value);
    }

    function validRadius(value) {
        return isFiniteNumber(value) && value >= 0 && value <= 1;
    }

    function point(value, index, radius = radarRadius) {
        const angle = -Math.PI / 2 + (index * Math.PI) / 3;
        return [
            centerX + Math.cos(angle) * radius * value,
            centerY + Math.sin(angle) * radius * value,
        ];
    }

    function polygon(values, maximum = 1) {
        return values
            .map((value, index) => point(value / maximum, index).join(','))
            .join(' ');
    }

    function regionPath(boundary, inner) {
        const outerPath = `M${polygon(boundary.values)}Z`;
        return inner ? `${outerPath}M${polygon(inner.values)}Z` : outerPath;
    }

    function recordedUnit(scale) {
        if (scale === 'percentile_rank') return 'PR';
        if (scale === 'percentile') return 'percentile';
        return typeof scale === 'string' && scale.length > 0
            ? scale
            : 'Unit unavailable';
    }

    function recordedValue(item) {
        return item?.displayValue === null || item?.displayValue === undefined
            ? display(item?.value)
            : String(item.displayValue);
    }
</script>

{#snippet provenance()}
    <div
        class="border-border text-muted-foreground space-y-2 border-t pt-3 text-xs"
    >
        {#if comparison?.source?.revision_identity}
            <p>
                Saved benchmark · revision {comparison.source.version}. Not
                active admission policy.
            </p>
        {/if}
        {#if comparison?.availability?.reason}<p>
                {reasonLabel(comparison.availability.reason)}
            </p>{/if}
        {#if comparison?.practice_data_label}<p>
                {comparison.practice_data_label}
            </p>{/if}
        {#if comparison?.proposal_basis}
            <p>Unreviewed proposal comparison — not academically approved.</p>
            {#if comparison.proposal_basis.sources?.length}
                <ul class="list-disc space-y-1 pl-5">
                    {#each comparison.proposal_basis.sources as source (`${source.url}-${source.title ?? source.label ?? source.name ?? ''}`)}
                        <li>
                            <a
                                class="break-all underline underline-offset-2"
                                href={source.url}
                                target="_blank"
                                rel="noreferrer"
                                >{source.title ??
                                    source.label ??
                                    source.name ??
                                    source.url}</a
                            >
                        </li>
                    {/each}
                </ul>
            {/if}
            {#if comparison.proposal_basis.assumptions?.length}
                <ul class="list-disc space-y-1 pl-5">
                    {#each comparison.proposal_basis.assumptions as assumption, index (`${index}-${assumption}`)}<li
                        >
                            {assumption}
                        </li>{/each}
                </ul>
            {/if}
        {/if}
    </div>
{/snippet}

{#snippet comparisonDetails()}
    {#key disclosureIdentity}
        <details class="border-border text-muted-foreground border-t text-xs">
            <summary
                class="focus-visible:ring-ring min-h-11 cursor-pointer py-3 font-medium focus-visible:ring-2 focus-visible:outline-none"
            >
                <span>Comparison details</span
                >{#if comparison?.proposal_basis}<span class="ml-2 font-normal"
                        >Unreviewed</span
                    >{/if}
            </summary>
            <div class="space-y-3 pb-3">
                {#if controller.activeView === 'aptitude'}
                    <p>
                        Exact recorded values and units. No combined aptitude
                        score.
                    </p>
                    {#if hasEligibleComparison}
                        {#if domains.aptitude?.axes?.length}
                            <div class="min-w-0 overflow-x-auto">
                                <table
                                    class="w-full table-fixed text-left text-xs"
                                    aria-label="Aptitude course comparison values"
                                >
                                    <thead
                                        ><tr class="border-border border-b"
                                            ><th class="w-1/3 py-2 font-medium"
                                                >Measure</th
                                            ><th class="w-1/5 py-2 font-medium"
                                                >Value</th
                                            ><th class="py-2 font-medium"
                                                >Comparison</th
                                            ></tr
                                        ></thead
                                    >
                                    <tbody>
                                        {#each domains.aptitude.axes as axis (axis.key)}
                                            {@const conflict =
                                                recordedRows.find(
                                                    (item) =>
                                                        item.key === axis.key &&
                                                        item.conflict,
                                                )}
                                            <tr
                                                class="border-border/60 border-b last:border-0"
                                            >
                                                <th
                                                    scope="row"
                                                    class="py-2 pr-2 font-normal break-words"
                                                    >{labels[axis.key] ??
                                                        axis.label}</th
                                                >
                                                <td
                                                    class="py-2 pr-2 break-words tabular-nums"
                                                >
                                                    {#if conflict}
                                                        {#each conflict.records as record}<span
                                                                class="block"
                                                                >{recordedValue(
                                                                    record,
                                                                )}
                                                                <span
                                                                    class="text-muted-foreground text-[11px]"
                                                                    >{recordedUnit(
                                                                        record.scale,
                                                                    )}</span
                                                                ></span
                                                            >{/each}
                                                    {:else}
                                                        <span
                                                            >{display(
                                                                axis.value,
                                                            )}</span
                                                        ><span
                                                            class="text-muted-foreground block text-[11px]"
                                                            >{recordedUnit(
                                                                axis.scale,
                                                            )}</span
                                                        >
                                                    {/if}
                                                </td>
                                                <td class="py-2 break-words"
                                                    >{conflict
                                                        ? 'Conflicting records'
                                                        : statusLabel(
                                                              axis,
                                                          )}{#if !conflict && axis.reason}<span
                                                            class="text-muted-foreground mt-1 block text-[11px]"
                                                            >{reasonLabel(
                                                                axis.reason,
                                                            )}</span
                                                        >{/if}</td
                                                >
                                            </tr>
                                        {/each}
                                    </tbody>
                                </table>
                                {#if !canDrawServerRadar}<p
                                        class="text-muted-foreground mt-2 text-xs"
                                    >
                                        Course-band radar unavailable: complete
                                        recorded values and saved course bands
                                        are required. Missing values are not
                                        plotted as zero.
                                    </p>{/if}
                            </div>
                        {:else}
                            <p class="text-foreground text-sm">
                                {statusLabel(
                                    domains.aptitude,
                                )}{#if domains.aptitude?.reason}<span
                                        class="text-muted-foreground mt-1 block text-xs"
                                        >{reasonLabel(
                                            domains.aptitude.reason,
                                        )}</span
                                    >{/if}
                            </p>
                        {/if}
                    {:else}
                        {#if recordedProfile && recordedRows.length}
                            <div class="mt-1 overflow-x-auto">
                                <table
                                    class="w-full table-fixed text-left text-xs"
                                    aria-label="Recorded aptitude values"
                                >
                                    <thead
                                        ><tr class="border-border border-b"
                                            ><th class="w-1/2 py-2 font-medium"
                                                >Measure</th
                                            ><th class="py-2 font-medium"
                                                >Recorded value</th
                                            ></tr
                                        ></thead
                                    >
                                    <tbody
                                        >{#each recordedRows as item (item.key)}
                                            <tr
                                                class="border-border/60 border-b last:border-0"
                                            >
                                                <th
                                                    scope="row"
                                                    class="py-2 pr-2 font-normal break-words"
                                                    >{item.label}</th
                                                >
                                                <td
                                                    class="py-2 break-words tabular-nums"
                                                >
                                                    {#if item.conflict}
                                                        <span class="block"
                                                            >Conflicting records</span
                                                        >
                                                        {#each item.records as record}<span
                                                                class="text-muted-foreground block text-[11px]"
                                                                >{recordedValue(
                                                                    record,
                                                                )}
                                                                {recordedUnit(
                                                                    record.scale,
                                                                )}</span
                                                            >{/each}
                                                    {:else}
                                                        {recordedValue(item)}
                                                        <span
                                                            class="text-muted-foreground text-[11px]"
                                                            >{recordedUnit(
                                                                item.scale,
                                                            )}</span
                                                        >
                                                    {/if}
                                                </td>
                                            </tr>
                                        {/each}</tbody
                                    >
                                </table>
                            </div>
                        {/if}
                    {/if}
                {:else if controller.activeView === 'education'}
                    {#if domains?.education?.reason}<p>
                            {reasonLabel(domains.education.reason)}
                        </p>{/if}
                    <p>
                        SHS, previous-college and ALS pathways are separate.
                        Historical text is not guessed into a catalog identity.
                    </p>
                    {#if educationRelationships.length}
                        <section
                            aria-label="Saved course education relationships"
                            class="border-border border-t pt-3"
                        >
                            <h4 class="text-foreground text-xs font-semibold">
                                Saved course benchmark
                            </h4>
                            <p class="text-muted-foreground mt-1 text-xs">
                                Unreviewed relationships. A matching name alone
                                does not establish the applicant’s selected
                                identity.
                            </p>
                            <table
                                class="mt-2 w-full table-fixed text-left text-xs"
                            >
                                <thead
                                    ><tr class="border-border border-b"
                                        ><th class="w-3/5 py-2 font-medium"
                                            >Education identity</th
                                        ><th class="py-2 font-medium"
                                            >Alignment</th
                                        ></tr
                                    ></thead
                                >
                                <tbody
                                    >{#each educationRelationships as relationship}
                                        <tr
                                            class="border-border/60 border-b last:border-0"
                                        >
                                            <th
                                                scope="row"
                                                class="py-2 pr-2 font-normal break-words"
                                                >{relationship.source_key}<span
                                                    class="text-muted-foreground block text-[10px]"
                                                    >{relationship.pathway ===
                                                    'new'
                                                        ? 'SHS'
                                                        : relationship.pathway ===
                                                            'transferee'
                                                          ? 'Previous college'
                                                          : relationship.pathway}</span
                                                ><span
                                                    class="text-muted-foreground block text-[10px] break-all"
                                                    >{relationship.source_namespace}</span
                                                ></th
                                            >
                                            <td class="py-2 break-words"
                                                >{relationship.category_label ??
                                                    'Unknown alignment'}<span
                                                    class="text-muted-foreground block text-[10px]"
                                                    >{relationship.status}</span
                                                >{#if relationship.rationale}<details
                                                    >
                                                        <summary
                                                            class="cursor-pointer py-2 underline underline-offset-2"
                                                            >Rationale</summary
                                                        >
                                                        <p>
                                                            {relationship.rationale}
                                                        </p>
                                                    </details>{/if}</td
                                            >
                                        </tr>
                                    {/each}</tbody
                                >
                            </table>
                        </section>
                    {/if}
                {:else}
                    {#if !isSuppressed && recordedProfile?.gwa}
                        <section
                            aria-label="Recorded GWA fact"
                            class="space-y-1"
                        >
                            <h4 class="text-foreground text-xs font-semibold">
                                Recorded GWA
                            </h4>
                            <p class="text-foreground text-sm tabular-nums">
                                {recordedValue(recordedProfile.gwa)}
                                <span class="text-muted-foreground text-xs"
                                    >{recordedUnit(
                                        recordedProfile.gwa.scale,
                                    )}</span
                                >
                            </p>
                            {#if recordedProfile.gwa.label}<p
                                    class="text-muted-foreground text-xs"
                                >
                                    {recordedProfile.gwa.label}
                                </p>{/if}
                        </section>
                    {/if}
                    {#if domains?.gwa?.reason}<p>
                            {reasonLabel(domains.gwa.reason)}
                        </p>{/if}
                    {#if domains?.gwa?.bands_reason}<p>
                            {reasonLabel(domains.gwa.bands_reason)}
                        </p>{/if}
                    <p>
                        The GWA comparison is separate from aptitude, education
                        and CMI.
                    </p>
                    {#if domains?.gwa?.bands?.length}
                        <section
                            aria-label="Saved course GWA bands"
                            class="mt-3"
                        >
                            <h4 class="text-foreground text-xs font-semibold">
                                Saved GWA benchmark · normalized 0–100
                            </h4>
                            <table
                                class="mt-2 w-full table-fixed text-left text-xs"
                            >
                                <thead
                                    ><tr class="border-border border-b"
                                        ><th class="w-3/5 py-2 font-medium"
                                            >Alignment</th
                                        ><th class="py-2 font-medium"
                                            >GWA interval</th
                                        ></tr
                                    ></thead
                                >
                                <tbody
                                    >{#each domains.gwa.bands as band (band.category)}
                                        <tr
                                            class="border-border/60 border-b last:border-0"
                                        >
                                            <th
                                                scope="row"
                                                class="py-2 pr-2 font-normal break-words"
                                                >{band.label}</th
                                            >
                                            <td class="py-2 tabular-nums"
                                                >{display(band.from)} ≤ GWA {band.includes_to
                                                    ? '≤'
                                                    : '<'}
                                                {display(band.to)}</td
                                            >
                                        </tr>
                                    {/each}</tbody
                                >
                            </table>
                        </section>
                    {/if}
                {/if}
                {@render provenance()}
            </div>
        </details>
    {/key}
{/snippet}

<section
    class="min-w-0"
    aria-label="Course comparisons"
    aria-busy={controller.loading || controller.evaluating}
>
    <Tabs.Root
        value={controller.activeView}
        onValueChange={(value) => controller.setActiveView(value)}
        class="min-w-0 gap-3"
    >
        <Tabs.List
            aria-label="Independent course comparison views"
            class="border-border flex min-h-11 flex-wrap gap-x-5 gap-y-1 border-b"
        >
            {#each tabs as tab (tab.id)}
                <Tabs.Trigger
                    value={tab.id}
                    class={`focus-visible:ring-ring min-h-11 rounded-t-md border-b-2 px-2 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none ${controller.activeView === tab.id ? 'border-primary text-foreground' : 'text-muted-foreground hover:text-foreground border-transparent'}`}
                >
                    {tab.label}
                </Tabs.Trigger>
            {/each}
        </Tabs.List>

        {#if controller.loading}
            <p role="status" class="text-muted-foreground text-xs">
                Loading saved comparisons…
            </p>
        {/if}

        {#if isSuppressed}
            <p role="status" class="text-muted-foreground py-2 text-sm">
                {controller.accessUnavailable
                    ? 'Protected comparison and recorded profile details are hidden until access is restored.'
                    : 'Comparison details are hidden because the current read could not be confirmed.'}
            </p>
        {:else}
            {#if comparison?.practice_data === true}
                <p class="text-muted-foreground text-xs">Fictional case</p>
            {/if}

            {#if controller.activeView === 'aptitude'}
                <Tabs.Content
                    value="aptitude"
                    class="min-w-0 space-y-3 pt-2"
                    aria-label="Independent aptitude comparison"
                >
                    <section
                        class="min-w-0 space-y-3"
                        aria-label="Independent aptitude comparisons"
                    >
                        {#if hasEligibleComparison}
                            {#if canDrawServerRadar}
                                <figure class="min-w-0">
                                    <svg
                                        viewBox="0 0 300 270"
                                        class="text-foreground mx-auto block w-full max-w-[300px]"
                                        role="img"
                                        aria-label="Six recorded aptitudes against saved course-category bands; exact values and categories follow in the table"
                                    >
                                        {#each serverRadar.boundaries as boundary, index (boundary.category)}
                                            <path
                                                d={regionPath(
                                                    boundary,
                                                    serverRadar.boundaries[
                                                        index - 1
                                                    ],
                                                )}
                                                fill-rule="evenodd"
                                                class={categoryFills[
                                                    boundary.category
                                                ]}
                                                fill-opacity="0.55"
                                                stroke="var(--background)"
                                                stroke-width="0.75"
                                            >
                                                <title
                                                    >{boundary.label} — saved course
                                                    benchmark</title
                                                >
                                            </path>
                                        {/each}
                                        {#each serverRadar.axes as axis, index (axis)}
                                            {@const end = point(
                                                1,
                                                index,
                                            )}{@const text = point(
                                                1,
                                                index,
                                                116,
                                            )}
                                            <line
                                                x1={centerX}
                                                y1={centerY}
                                                x2={end[0]}
                                                y2={end[1]}
                                                stroke="currentColor"
                                                opacity="0.2"
                                            />
                                            <text
                                                x={text[0]}
                                                y={text[1]}
                                                text-anchor="middle"
                                                dominant-baseline="middle"
                                                fill="currentColor"
                                                font-size="10"
                                                >{labels[axis] ?? axis}</text
                                            >
                                        {/each}
                                        <polygon
                                            points={polygon(
                                                serverRadar.applicant,
                                            )}
                                            fill="none"
                                            class="stroke-white"
                                            stroke-width="5"
                                        />
                                        <polygon
                                            points={polygon(
                                                serverRadar.applicant,
                                            )}
                                            fill="none"
                                            class="stroke-black"
                                            stroke-width="2"
                                        />
                                        {#each serverRadar.applicant as value, index (`student-${index}`)}
                                            {@const axis =
                                                domains.aptitude.axes.find(
                                                    (item) =>
                                                        item.key ===
                                                        serverRadar.axes[index],
                                                )}
                                            {@const dot = point(
                                                value,
                                                index,
                                            )}<circle
                                                cx={dot[0]}
                                                cy={dot[1]}
                                                r="3"
                                                class="fill-black stroke-white"
                                                stroke-width="1"
                                                ><title
                                                    >{labels[
                                                        serverRadar.axes[index]
                                                    ]}: {display(axis?.value)}
                                                    {recordedUnit(
                                                        axis?.scale,
                                                    )}</title
                                                ></circle
                                            >
                                        {/each}
                                    </svg>
                                    <figcaption
                                        class="text-muted-foreground flex flex-wrap justify-center gap-x-3 gap-y-1 text-xs"
                                    >
                                        {#each serverRadar.boundaries as boundary (boundary.category)}<span
                                                class="inline-flex items-center gap-1"
                                                ><span
                                                    aria-hidden="true"
                                                    class={`size-2.5 rounded-sm ${categorySwatches[boundary.category]}`}
                                                ></span>{categoryNames[
                                                    boundary.category
                                                ] ?? boundary.label}</span
                                            >{/each}
                                        <span
                                            class="text-foreground font-medium"
                                            >Student</span
                                        >
                                    </figcaption>
                                </figure>
                            {/if}
                            {#if !canDrawServerRadar}
                                <h3
                                    class="text-foreground text-lg font-semibold"
                                >
                                    {recordedRows.some((item) => item.conflict)
                                        ? 'Conflicting scores'
                                        : 'Aptitude data incomplete'}
                                </h3>
                                <p class="text-muted-foreground text-xs">
                                    Recorded values are available in details.
                                </p>
                            {/if}
                        {:else if recordedProfile}
                            <section aria-label="Recorded aptitude profile">
                                {#if hasCompleteRecordedPercentiles}
                                    <figure class="mt-1">
                                        <svg
                                            viewBox="0 0 300 270"
                                            class="text-foreground mx-auto block w-full max-w-[300px]"
                                            role="img"
                                            aria-label="Neutral radar of the six recorded percentile values, without course categories or thresholds"
                                        >
                                            {#each [25, 50, 75, 100] as level (level)}
                                                <polygon
                                                    points={polygon(
                                                        Array(6).fill(level),
                                                        100,
                                                    )}
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-opacity="0.14"
                                                    stroke-width="1"
                                                />
                                            {/each}
                                            {#each recordedAxes as item, index (`axis-${item.key}`)}
                                                {@const end = point(
                                                    1,
                                                    index,
                                                )}{@const text = point(
                                                    1,
                                                    index,
                                                    116,
                                                )}
                                                <line
                                                    x1={centerX}
                                                    y1={centerY}
                                                    x2={end[0]}
                                                    y2={end[1]}
                                                    stroke="currentColor"
                                                    opacity="0.2"
                                                />
                                                <text
                                                    x={text[0]}
                                                    y={text[1]}
                                                    text-anchor="middle"
                                                    dominant-baseline="middle"
                                                    fill="currentColor"
                                                    font-size="10"
                                                    >{item.label}</text
                                                >
                                            {/each}
                                            <polygon
                                                points={recordedPolygon}
                                                fill="currentColor"
                                                fill-opacity="0.08"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            />
                                            {#each recordedAxes as item, index (`value-${item.key}`)}
                                                {@const dot = point(
                                                    item.value / 100,
                                                    index,
                                                )}<circle
                                                    cx={dot[0]}
                                                    cy={dot[1]}
                                                    r="3"
                                                    fill="currentColor"
                                                    ><title
                                                        >{item.label}: {display(
                                                            item.value,
                                                        )}
                                                        {recordedUnit(
                                                            item.scale,
                                                        )}</title
                                                    ></circle
                                                >
                                            {/each}
                                        </svg>
                                        <figcaption
                                            class="text-muted-foreground text-center text-xs"
                                        >
                                            Recorded scores
                                        </figcaption>
                                    </figure>
                                {:else}
                                    <h3
                                        class="text-foreground text-lg font-semibold"
                                    >
                                        {hasProfileValues
                                            ? 'Score scale unavailable'
                                            : 'Scores not recorded'}
                                    </h3>
                                {/if}
                            </section>
                        {:else}
                            <p class="text-muted-foreground text-sm">
                                Choose a course to compare.
                            </p>
                        {/if}
                    </section>
                    {@render comparisonDetails()}
                </Tabs.Content>
            {:else if controller.activeView === 'education'}
                <Tabs.Content
                    value="education"
                    class="min-w-0 space-y-3 pt-3"
                    aria-label="Independent education comparison"
                >
                    <section
                        class="space-y-2"
                        aria-label="Education comparison result"
                    >
                        {#if !controller.loading}
                            <h3
                                class="text-foreground text-lg leading-snug font-semibold"
                            >
                                {educationHeading}
                            </h3>
                        {/if}
                        {#if educationValue}<p class="text-foreground text-sm">
                                {educationValue}
                            </p>{/if}
                        {#if educationPathway}<p
                                class="text-muted-foreground text-xs"
                            >
                                {educationPathway === 'new'
                                    ? 'SHS'
                                    : educationPathway === 'transferee'
                                      ? 'Previous college'
                                      : educationPathway === 'als'
                                        ? 'ALS'
                                        : 'Education'}
                            </p>{/if}
                    </section>
                    {@render comparisonDetails()}
                </Tabs.Content>
            {:else}
                <Tabs.Content
                    value="gwa"
                    class="min-w-0 space-y-3 pt-3"
                    aria-label="Independent GWA comparison"
                >
                    <section
                        class="space-y-2"
                        aria-label="GWA comparison result"
                    >
                        {#if !controller.loading}
                            <h3
                                class="text-foreground text-lg leading-snug font-semibold"
                            >
                                {gwaHeading}
                            </h3>
                        {/if}
                        {#if isFiniteNumber(gwaValue)}
                            <p class="text-foreground text-base tabular-nums">
                                {display(
                                    gwaValue,
                                )}{#if gwaScale === 'percentage_100'}<span
                                        class="text-muted-foreground text-sm"
                                    >
                                        / 100</span
                                    >{:else if gwaScale}<span
                                        class="text-muted-foreground text-xs"
                                    >
                                        {recordedUnit(gwaScale)}</span
                                    >{/if}
                            </p>
                        {/if}
                    </section>
                    {#if gwaBar}
                        <figure
                            role="img"
                            aria-label={`Saved course GWA bands${gwaMarker !== null ? ` · recorded GWA ${display(gwaValue)}` : ' · no compatible recorded value'}`}
                            class="min-w-0"
                        >
                            <div class="relative py-2">
                                <div
                                    class="flex h-3 overflow-hidden rounded-sm"
                                >
                                    {#each gwaBar.bands as band (band.category)}
                                        <span
                                            class={categorySwatches[
                                                band.category
                                            ]}
                                            style:width={`${band.width}%`}
                                            title={`${band.label}: ${display(band.from)}–${display(band.to)}`}
                                        ></span>
                                    {/each}
                                </div>
                                {#if gwaMarker !== null}
                                    <span
                                        title={`Recorded GWA: ${display(gwaValue)}`}
                                        class="absolute top-0 h-7 w-0.5 -translate-x-1/2 bg-black ring-1 ring-white"
                                        style:left={`${gwaMarker}%`}
                                        aria-hidden="true"
                                    ></span>
                                {/if}
                            </div>
                            <figcaption
                                class="text-muted-foreground flex justify-between text-xs tabular-nums"
                            >
                                <span>{display(gwaBar.minimum)}</span><span
                                    >{display(gwaBar.maximum)}</span
                                >
                            </figcaption>
                        </figure>
                    {/if}
                    {@render comparisonDetails()}
                </Tabs.Content>
            {/if}
        {/if}
    </Tabs.Root>
</section>
