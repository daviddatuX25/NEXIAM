<?php

use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Room;
use App\Models\User;

test('guidance counselor and clerk can edit room details and capacity while create and activation stay superadmin-only', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $clerk = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    $institution = Institution::current();
    $room = Room::query()
        ->where('institution_id', $institution->id)
        ->first();
    if (! $room) {
        $room = Room::query()->create([
            'institution_id' => $institution->id,
            'code' => 'RM-GUARD-1',
            'name' => 'Guidance Test Room',
            'capacity' => 30,
            'is_active' => true,
        ]);
    }

    // Guidance counselor & clerk hold SETUP_ROOMS_EDIT but not SETUP_ROOMS_MANAGE.
    foreach ([$counselor, $clerk] as $guidanceUser) {
        expect($guidanceUser->hasPermissionTo(CapabilityCatalog::SETUP_ROOMS_EDIT))->toBeTrue()
            ->and($guidanceUser->hasPermissionTo(CapabilityCatalog::SETUP_ROOMS_MANAGE))->toBeFalse();

        $this->actingAs($guidanceUser)
            ->get('/setup/rooms')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Setup/Rooms/Index')
                ->where('can_create_rooms', false)
                ->where('can_toggle_room_status', false));

        $this->actingAs($guidanceUser)
            ->get("/setup/rooms/{$room->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Setup/Rooms/Edit')
                ->where('can_toggle_room_status', false));

        // Can update room capacity / details when active flag stays unchanged.
        $this->actingAs($guidanceUser)->put("/setup/rooms/{$room->id}", [
            'name' => $room->name,
            'space_kind' => $room->space_kind?->value ?? 'room',
            'capacity' => 42,
            'is_active' => (bool) $room->is_active,
        ])->assertRedirect("/setup/rooms/{$room->id}");
        expect((int) $room->fresh()->capacity)->toBe(42);

        // Cannot create, activate/deactivate, or flip is_active on update.
        $this->actingAs($guidanceUser)->get('/setup/rooms/create')->assertForbidden();
        $this->actingAs($guidanceUser)->post('/setup/rooms', [
            'code' => 'RM-FORBIDDEN-'.strtoupper(substr(md5((string) $guidanceUser->id), 0, 4)),
            'name' => 'Forbidden Room',
            'capacity' => 25,
        ])->assertForbidden();
        $this->actingAs($guidanceUser)->post("/setup/rooms/{$room->id}/deactivate")->assertForbidden();
        $this->actingAs($guidanceUser)->post("/setup/rooms/{$room->id}/activate")->assertForbidden();
        $this->actingAs($guidanceUser)->put("/setup/rooms/{$room->id}", [
            'name' => $room->name,
            'capacity' => 42,
            'is_active' => ! (bool) $room->is_active,
        ])->assertForbidden();
    }

    // Registrar stays blocked from rooms unless delegated.
    $this->actingAs($registrar)->get('/setup/rooms')->assertForbidden();

    // Superadmin (MIS / Institutional Admin) retains create, edit, activate, and deactivate rights.
    $this->actingAs($admin)
        ->get('/setup/rooms')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('can_create_rooms', true)
            ->where('can_toggle_room_status', true));

    $this->actingAs($admin)->get('/setup/rooms/create')->assertOk();
    $this->actingAs($admin)->post('/setup/rooms', [
        'code' => 'RM-SUPER-99',
        'name' => 'Superadmin Created Hall',
        'capacity' => 60,
    ])->assertRedirect();

    $created = Room::query()->where('code', 'RM-SUPER-99')->firstOrFail();
    $this->actingAs($admin)->post("/setup/rooms/{$created->id}/deactivate")->assertRedirect();
    expect($created->fresh()->is_active)->toBeFalse();
});
