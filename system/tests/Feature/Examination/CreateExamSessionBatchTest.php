<?php

use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\User;

beforeEach(function (): void {
    seedE2Foundation();
});

test('test administrator can create batch of exam sessions', function (): void {
    $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $rooms = Room::query()->where('is_active', true)->take(2)->get();

    expect($rooms->count())->toBeGreaterThanOrEqual(2);

    $response = test()->actingAs($user)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $user->authenticationState->session_version,
    ])->post('/exams/sessions/batch', [
        'academic_cycle_id' => $cycle->id,
        'seating_mode' => ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
        'auto_assign_enabled' => true,
        'sessions' => [
            [
                'code' => 'BATCH-TEST-01',
                'room_id' => $rooms[0]->id,
                'starts_at' => now()->addDays(2)->format('Y-m-d 08:00:00'),
                'effective_end_at' => now()->addDays(2)->format('Y-m-d 09:30:00'),
            ],
            [
                'code' => 'BATCH-TEST-02',
                'room_id' => $rooms[1]->id,
                'starts_at' => now()->addDays(2)->format('Y-m-d 08:00:00'),
                'effective_end_at' => now()->addDays(2)->format('Y-m-d 09:30:00'),
            ],
        ],
    ]);

    $response->assertRedirect('/exams/sessions');

    expect(ExamSession::query()->where('code', 'BATCH-TEST-01')->first())->not->toBeNull()
        ->and(ExamSession::query()->where('code', 'BATCH-TEST-01')->value('auto_assign_enabled'))->toBeTrue()
        ->and(ExamSession::query()->where('code', 'BATCH-TEST-02')->first())->not->toBeNull()
        ->and(ExamSession::query()->where('code', 'BATCH-TEST-02')->value('auto_assign_enabled'))->toBeTrue();
});

test('test administrator can visit bulk create page', function (): void {
    $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $activeCycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();

    $response = test()->actingAs($user)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $user->authenticationState->session_version,
    ])->get('/exams/sessions/bulk-create');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Examination/BulkCreate')
        ->has('cycles')
        ->has('rooms')
        ->has('test_kits')
        ->where('default_cycle_id', $activeCycle->id)
    );
});

test('batch create validates distinct codes and chronology', function (): void {
    $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $room = Room::query()->where('is_active', true)->firstOrFail();

    // Duplicate codes
    $response = test()->actingAs($user)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $user->authenticationState->session_version,
    ])->post('/exams/sessions/batch', [
        'academic_cycle_id' => $cycle->id,
        'seating_mode' => ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
        'sessions' => [
            [
                'code' => 'DUPLICATE-CODE',
                'room_id' => $room->id,
                'starts_at' => now()->addDays(2)->format('Y-m-d 08:00:00'),
                'effective_end_at' => now()->addDays(2)->format('Y-m-d 09:30:00'),
            ],
            [
                'code' => 'DUPLICATE-CODE',
                'room_id' => $room->id,
                'starts_at' => now()->addDays(2)->format('Y-m-d 10:00:00'),
                'effective_end_at' => now()->addDays(2)->format('Y-m-d 11:30:00'),
            ],
        ],
    ]);

    $response->assertSessionHasErrors(['sessions.0.code', 'sessions.1.code']);

    // Invalid chronology (end before start)
    $chronologyResponse = test()->actingAs($user)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $user->authenticationState->session_version,
    ])->post('/exams/sessions/batch', [
        'academic_cycle_id' => $cycle->id,
        'seating_mode' => ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
        'sessions' => [
            [
                'code' => 'CHRONO-CODE-01',
                'room_id' => $room->id,
                'starts_at' => now()->addDays(2)->format('Y-m-d 10:00:00'),
                'effective_end_at' => now()->addDays(2)->format('Y-m-d 09:30:00'),
            ],
        ],
    ]);

    $chronologyResponse->assertSessionHasErrors(['sessions.0.effective_end_at']);
});
