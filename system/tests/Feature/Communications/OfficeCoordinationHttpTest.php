<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->withoutMiddleware();
    $this->actingAs(User::factory()->create());
});

test('coordination start validates bounded topic, message and exclusive context fields', function (): void {
    $this->postJson(route('communications.coordination.store'), [
        'subject' => str_repeat('x', 121),
        'body' => '',
        'idempotency_key' => 'not-a-uuid',
        'admission_attempt_id' => 1,
        'consultation_session_id' => 2,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['subject', 'body', 'idempotency_key', 'admission_attempt_id', 'consultation_session_id']);
});

test('coordination message endpoint rejects invalid operation identity and oversized body', function (): void {
    $this->postJson(route('communications.coordination.send', ['conversation' => Str::uuid()]), [
        'body' => str_repeat('x', 4001),
        'idempotency_key' => 'not-a-uuid',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['body', 'idempotency_key']);
});

test('coordination snapshot constrains history page size and canonical cursors', function (): void {
    $this->getJson(route('communications.coordination.snapshot', ['conversation' => Str::uuid()]).'?per_page=51&before_sequence=01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page', 'before_sequence']);
});
