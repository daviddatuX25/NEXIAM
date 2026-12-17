<script>
    import { Link } from '@inertiajs/svelte';
    import HomeLayout from '@/Layouts/HomeLayout.svelte';
    import ManualPageGuideTrigger from '@/Components/kit/Walkthrough/ManualPageGuideTrigger.svelte';
    import PolicyBulletinCard from '@/Components/public/PolicyBulletinCard.svelte';
    let { program, policies = [], institution = {}, alerts = [] } = $props();
</script>

<svelte:head
    ><title
        >{program.name} policies — {institution.name ??
            'Public policies'}</title
    ></svelte:head
>
<HomeLayout {institution} {alerts}>
    <main class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8" data-xiam-surface="page:Public/ProgramPolicies">
        <nav aria-label="Breadcrumb" class="mb-6 text-sm" data-tour="public-program-policies-breadcrumb" data-tour-spotlight>
            <Link
                href={`/programs/${encodeURIComponent(program.code)}`}
                class="text-primary underline-offset-4 hover:underline"
                >{program.name}</Link
            ><span class="text-muted-foreground px-2" aria-hidden="true">/</span
            ><span aria-current="page">Public policies</span>
        </nav>
        <header class="max-w-3xl" data-tour="public-program-policies-header" data-tour-spotlight>
            <span
                class="bg-primary/10 text-primary inline-flex max-w-full rounded-md px-3 py-1 text-sm font-medium break-words"
                >{program.code}</span
            >
            <div class="mt-2 flex items-center gap-3">
                <h1
                    class="text-3xl font-semibold tracking-tight break-words sm:text-4xl"
                >
                    {program.name} public policies
                </h1>
                <ManualPageGuideTrigger tourKey="page:Public/ProgramPolicies" label="Program Policies guide" location="beside the program policies heading" />
            </div>
            <p class="text-muted-foreground mt-3 text-base leading-7">
                Published documents issued for this active program.
            </p>
            <div class="mt-4">
                <Link
                    href="/policies"
                    class="text-primary inline-flex min-h-[44px] items-center text-sm underline underline-offset-4"
                    >View university-wide policies</Link
                >
            </div>
        </header>
        <div data-tour="public-program-policies-list" data-tour-spotlight>
        {#if policies.length > 0}
            <div
                class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                {#each policies as policy (policy.id)}
                    <PolicyBulletinCard {policy} />
                {/each}
            </div>
        {:else}
            <p
                role="status"
                class="border-border text-muted-foreground mt-8 max-w-3xl rounded-lg border border-dashed p-6 text-sm leading-6"
            >
                No public policies have been published for this program.
            </p>
        {/if}
        </div>
    </main>
</HomeLayout>
