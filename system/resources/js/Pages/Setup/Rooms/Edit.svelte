<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import RoomForm from './RoomForm.svelte';
    let { room, space_kinds = [], can_toggle_room_status = false } = $props();
    const breadcrumbs = [
        { label: 'Setup', href: '/setup' },
        { label: 'Rooms & Seating', href: '/setup/rooms' },
        { label: room.name, href: `/setup/rooms/${room.id}` },
        { label: 'Edit' },
    ];
</script>

<StaffLayout {breadcrumbs}>
    <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="page:Setup/Rooms/Edit">
        {#snippet roomTitle()}
            <h1 class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl" data-tour="setup-room-edit-heading" data-tour-spotlight>Edit Room</h1>
        {/snippet}
        <PageHeaderBar
            tourKey="page:Setup/Rooms/Edit"
            title={roomTitle}
            description="Review room kind, capacity, building, floor, directions, and entrance-location details before making authorized changes."
        />
        <RoomForm {room} {space_kinds} {can_toggle_room_status} />
    </div>
</StaffLayout>
