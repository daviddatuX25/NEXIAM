<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    seedE2Foundation();
});

test('health endpoint remains publicly accessible for uptime monitoring', function (): void {
    $response = $this->get(route('health'));

    $response->assertStatus(200)
        ->assertJsonStructure(['status', 'database', 'private_storage', 'mail', 'queue']);
});

test('laravel pulse dashboard restricts access strictly to active institutional superadmins', function (): void {
    $this->get('/pulse')->assertStatus(403);

    $clerk = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    expect(Gate::forUser($clerk)->allows('viewPulse'))->toBeFalse();
    $this->actingAs($clerk)->get('/pulse')->assertStatus(403);

    $hrAdmin = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    expect(Gate::forUser($hrAdmin)->allows('viewPulse'))->toBeFalse();

    $superadmin = User::query()
        ->whereHas('roles', static fn ($q) => $q->where('name', 'institutional_admin'))
        ->first();
    if ($superadmin !== null && $superadmin->isInstitutionalSuperadmin()) {
        expect(Gate::forUser($superadmin)->allows('viewPulse'))->toBeTrue();
        $this->actingAs($superadmin)->get('/pulse')->assertOk();
    }
});

test('frontend sentry meta tags render only when frontend_dsn is configured', function (): void {
    config()->set('sentry.frontend_dsn', null);
    $this->get('/')->assertOk()->assertDontSee('name="sentry-dsn"', false);

    config()->set('sentry.frontend_dsn', 'https://publickey@glitchtip.local/1');
    $this->get('/')
        ->assertOk()
        ->assertSee('<meta name="sentry-dsn" content="https://publickey@glitchtip.local/1">', false);
});
