<script>
    import ApplicantLayout from '@/Pages/Applicant/ApplicantLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import OfficeInquiryWorkspace from '@/Components/Admission/OfficeInquiryWorkspace.svelte';

    let props = $props();
</script>

<ApplicantLayout title="Office inquiries" wide={true} breadcrumbs={[{ label: 'Office inquiries' }]}>
    <div class="space-y-4" data-xiam-surface="page:Applicant/Inquiries/Index">
        <div data-tour="inquiries-overview" data-tour-spotlight>
        <PageHeaderBar tourKey="page:Applicant/Inquiries/Index">
            {#snippet title()}
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    data-tour="applicant-inquiries-heading"
                    data-tour-spotlight
                >
                    Your Office Inquiries
                </h2>
            {/snippet}
        </PageHeaderBar>
        </div>
        <div data-tour="inquiries-workspace" data-tour-spotlight>
            <OfficeInquiryWorkspace {...props} />
        </div>
        <p class="text-xs text-muted-foreground" data-tour="inquiries-guidance" data-tour-spotlight>
            Keep your Access Key and personal passwords private and out of message bodies.
        </p>
    </div>
</ApplicantLayout>
