<script>
    import ApplicantLayout from '@/Pages/Applicant/ApplicantLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import OfficeInquiryWorkspace from '@/Components/Admission/OfficeInquiryWorkspace.svelte';

    let props = $props();
</script>

<ApplicantLayout title="Office inquiry" wide={true} breadcrumbs={[{ label: 'Office inquiries', href: props.return_url ?? props.urls?.return ?? props.urls?.index }, { label: 'Conversation' }]}>
    <div class="space-y-4" data-xiam-surface="page:Applicant/Inquiries/Show">
        <div data-tour="inquiry-overview" data-tour-spotlight>
        <PageHeaderBar tourKey="page:Applicant/Inquiries/Show">
            {#snippet title()}
                <h1
                    class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl"
                    data-tour="applicant-inquiry-show-heading"
                    data-tour-spotlight
                >
                    Office inquiry
                </h1>
            {/snippet}
        </PageHeaderBar>
        </div>
        <div data-tour="inquiry-thread-workspace" data-tour-spotlight>
            <OfficeInquiryWorkspace {...props} />
        </div>
        <p class="text-xs text-muted-foreground" data-tour="inquiry-guidance" data-tour-spotlight>
            Keep your Access Key and personal passwords private; use Back to inquiries when finished.
        </p>
    </div>
</ApplicantLayout>
