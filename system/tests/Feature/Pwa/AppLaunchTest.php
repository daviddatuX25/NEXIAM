<?php

use App\Models\Admission\ApplicantAccount;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\Institution;
use App\Models\User;

test('signed-out installed launch offers existing login choices without trusting a portal hint', function () {
    $this->get('/app?surface=staff&next=https://untrusted.example')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Auth/AppLaunch')
            ->where('staff_login_url', route('login'))
            ->where('applicant_login_url', route('applicant.login'))
            ->where('home_url', route('home')));
});

test('installed launch uses the active staff surface rather than an applicant URL hint', function () {
    seedE2Foundation();
    $staff = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    $this->actingAs($staff)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $staff->authenticationState->session_version,
    ])
        ->get('/app?surface=applicant')
        ->assertRedirect(route('staff.home'));
});

test('installed launch resolves the linked applicant identity without accepting staff hints', function () {
    seedE2Foundation();
    $identity = ApplicantIdentity::query()->create([
        'institution_id' => Institution::query()->value('id'),
        'normalized_key' => 'PWA-LAUNCH-APPLICANT',
        'first_name' => 'Launch',
        'last_name' => 'Applicant',
        'sex' => 'female',
        'birthdate' => '2001-01-01',
        'email' => 'pwa-launch-applicant@example.test',
    ]);
    $applicant = User::factory()->create(['email' => $identity->email]);
    ApplicantAccount::query()->create([
        'applicant_identity_id' => $identity->id,
        'user_id' => $applicant->id,
        'setup_completed_at' => now(),
    ]);

    $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->get('/app?surface=staff')
        ->assertRedirect(route('applicant.portal'));
});

test('a staff surface marker without an active staff profile cannot select the staff landing', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['auth.surface' => 'staff'])
        ->get('/app')
        ->assertRedirect(route('login'));
    $this->assertGuest();
});
