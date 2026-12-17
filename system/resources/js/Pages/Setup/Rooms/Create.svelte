<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import RoomForm from './RoomForm.svelte';
    let { space_kinds = [] } = $props();
    const breadcrumbs = [
        { label: 'Setup', href: '/setup' },
        { label: 'Rooms & Seating', href: '/setup/rooms' },
        { label: 'Add Room' },
    ];
</script>

<svelte:head><title>Add Room · Setup</title></svelte:head>
<StaffLayout {breadcrumbs}>
    <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="page:Setup/Rooms/Create">
        {#snippet roomTitle()}
            <h1 class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl" data-tour="setup-room-create-heading" data-tour-spotlight>Add Room</h1>
        {/snippet}
        <PageHeaderBar
            tourKey="page:Setup/Rooms/Create"
            title={roomTitle}
            description="Configure a physical space, its kind, capacity, and optional location details. Submitting creates a room record."
        />
        <RoomForm {space_kinds} />
    </div>
</StaffLayout>
