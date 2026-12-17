<?php

use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\User;

require_once __DIR__.'/../../Support/TestKitHelpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

function consultationScheduleActor(): User
{
    return User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
}

function consultationSchedulePayload(string $code, string $scheduledAt): array
{
    return [
        'academic_cycle_id' => AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail()->id,
        'room_id' => Room::query()->where('code', 'RM-101')->firstOrFail()->id,
        'code' => $code,
        'scheduled_at' => $scheduledAt,
        'booking_mode' => ConsultationSession::BOOKING_STAFF_ONLY,
        'auto_assign_enabled' => false,
    ];
}

test('create read and unchanged edit preserve the institutional wall-clock schedule across midnight', function (): void {
    seedE2Foundation();
    $guidance = consultationScheduleActor();
    $input = consultationSchedulePayload('CONS-MANILA-CREATE', '2026-11-20T23:30');

    $this->actingAs($guidance)
        ->post(route('consultation.sessions.store'), $input)
        ->assertRedirect();

    $session = ConsultationSession::query()->where('code', $input['code'])->firstOrFail();
    expect($session->scheduled_at->copy()->utc()->format('Y-m-d H:i:s'))->toBe('2026-11-20 15:30:00');

    $this->actingAs($guidance)
        ->get(route('consultation.sessions.edit', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Consultation/ConsultationSessionEdit')
            ->where('session.scheduled_at', '2026-11-20T15:30:00+00:00')
            ->where('session.date', '2026-11-20')
            ->where('session.time', '23:30'));

    $this->actingAs($guidance)
        ->put(route('consultation.sessions.update', $session), [
            ...$input,
            'expected_version' => $session->version,
        ])
        ->assertRedirect();

    expect($session->fresh()->scheduled_at->copy()->utc()->format('Y-m-d H:i:s'))->toBe('2026-11-20 15:30:00');
});

test('create preserves the instant from an explicit client timezone offset', function (): void {
    seedE2Foundation();
    $guidance = consultationScheduleActor();
    $input = consultationSchedulePayload('CONS-MANILA-OFFSET', '2026-11-20T23:30:00+09:00');

    $this->actingAs($guidance)
        ->post(route('consultation.sessions.store'), $input)
        ->assertRedirect();

    $session = ConsultationSession::query()->where('code', $input['code'])->firstOrFail();
    expect($session->scheduled_at->copy()->utc()->format('Y-m-d H:i:s'))->toBe('2026-11-20 14:30:00');

    $this->actingAs($guidance)
        ->get(route('consultation.sessions.edit', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('session.date', '2026-11-20')
            ->where('session.time', '22:30'));
});
