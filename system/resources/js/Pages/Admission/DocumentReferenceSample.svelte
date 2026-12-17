<script>
  import HomeLayout from '@/Layouts/HomeLayout.svelte';
  import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
  import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
  import { resolvePageGuide } from '@/lib/walkthrough/page-guides';
  import { ArrowLeft } from 'lucide-svelte';
  let { institution, label, sample } = $props();
  let tourOpen = $state(false);
  const guideDefinition = $derived(
    resolvePageGuide('Admission/DocumentReferenceSample', '/apply/document-samples', { label }) ?? {
      id: 'page:Admission/DocumentReferenceSample',
      revision: 1,
      title: 'Document Reference Sample Guide',
      domain: 'applicant',
      persona: 'applicant-mentor',
      start: 'overview',
      steps: [
        {
          id: 'overview',
          phase: 'overview',
          title: 'Reference sample only',
          text: 'This page shows a non-personal reference example to help you recognize the expected document layout. It is not an applicant submission or proof of physical verification.',
          emotion: 'hi',
          speechMode: 'typewriter',
          target: { dataTour: 'document-reference-sample-heading' },
          advance: { kind: 'next', destination: { kind: 'complete' } },
        },
      ],
    },
  );
</script>

<svelte:head><title>{label} — reference sample</title></svelte:head>

<HomeLayout {institution}>
  <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6" data-xiam-surface="page:Admission/DocumentReferenceSample">
    <button type="button" data-tour="document-sample-back" data-tour-spotlight onclick={() => history.back()} class="inline-flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-medium text-foreground hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"><ArrowLeft class="size-4" aria-hidden="true" />Back</button>
    <header class="space-y-2">
      <div class="flex items-center gap-2">
        <h1 class="text-2xl font-semibold tracking-tight text-foreground" data-tour="document-reference-sample-heading" data-tour-spotlight>{label}</h1>
        <TourTriggerGlyph
          tourKey="page:Admission/DocumentReferenceSample"
          pageKey="page:Admission/DocumentReferenceSample"
          revision={guideDefinition.revision}
          label="Document reference sample guide"
          location="beside the sample heading"
          onclick={() => (tourOpen = true)}
        />
      </div>
      <p class="whitespace-pre-wrap text-foreground">{sample.caption}</p>
      <p class="text-sm text-muted-foreground" data-tour="document-sample-overview" data-tour-spotlight>Reference example only. This is not an applicant submission or proof of physical verification.</p>
    </header>
    <div data-tour="document-sample-preview" data-tour-spotlight class="space-y-4">
    {#each sample.preview_urls as page (page.page)}
      <figure class="space-y-2">
        <img src={page.url} alt={`Safe reference sample, page ${page.page}`} class="mx-auto max-h-[80dvh] max-w-full rounded-lg border border-border object-contain" loading="lazy" />
        <figcaption class="text-center text-sm text-muted-foreground">Page {page.page}</figcaption>
      </figure>
    {/each}
    </div>
  </main>
  <XiamNpcDialog
    tourKey="page:Admission/DocumentReferenceSample"
    pageKey="page:Admission/DocumentReferenceSample"
    definition={guideDefinition}
    canAskAi={false}
    bind:open={tourOpen}
  />
</HomeLayout>
