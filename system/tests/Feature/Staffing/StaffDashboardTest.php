<?php

use App\Admission\Support\QuotaReservation;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\Foundation\ProgramQuota;
use App\Models\User;
use App\Setup\Queries\ComputeSetupReadinessQuery;
use App\Staff\Queries\AcademicProgramQuotaScopeQuery;
use App\Staff\Queries\CoursePlacementAggregateQuery;
use App\Support\Navigation\StaffNavigationBuilder;
use App\Testing\PracticeWorkspace;

test('unauthenticated users cannot view staff dashboard', function (): void {
    $response = $this->get('/staff');

    $response->assertRedirect('/login');
});

test('registrar administrator receives admissions metrics on dashboard', function (): void {
    seedE2Foundation();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    $dismissed = AdmissionAttempt::query()
        ->forWorkspace()
        ->where('academic_cycle_id', AcademicCycle::active()->id)
        ->where('status', 'dismissed')
        ->count();
    $response = $this->actingAs($registrar)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $registrar->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Home')
            ->has('dashboard.as_of')
            ->has('dashboard.registrar.kpis.total')
            ->where('dashboard.registrar.kpis.dismissed', $dismissed)
            ->has('dashboard.registrar.kpis.yoy_delta')
            ->has('dashboard.registrar.kpis.yoy_comparison')
            ->has('dashboard.registrar.growth_trend')
            ->has('dashboard.registrar.pipeline_distribution')
            ->where('dashboard.guidance', null)
        );
});

test('guidance counselor receives a cycle-scoped placement aggregate with campus program quota scope', function (): void {
    seedE2Foundation();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $guidance->givePermissionTo(CapabilityCatalog::GUIDANCE_REPORTS_VIEW);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $institutionId = (int) $guidance->actorScope()->institutionId;
    $cycle = AcademicCycle::query()
        ->where('institution_id', $institutionId)
        ->where('is_active', true)
        ->firstOrFail();
    $attempt = submitSyntheticApplicant('dashboard-course-placement@example.test', 'DashboardPlacement')['attempt'];
    $program = Program::query()->where('institution_id', $institutionId)->where('code', 'BSIT')->firstOrFail();
    $attempt->forceFill(['status' => 'accepted'])->save();
    AdmissionClearanceReceipt::query()->create([
        'admission_attempt_id' => $attempt->id,
        'program_id' => $program->id,
        'receipt_number' => 'CLR-DASH-'.$attempt->id,
        'status' => AdmissionClearanceReceipt::STATUS_CONFIRMED,
        'evidence_vector' => ['ready' => true],
        'confirmed_by_user_id' => $registrar->id,
        'confirmed_at' => now(),
        'idempotency_key' => 'dashboard-course-placement-'.$attempt->id,
    ]);

    $programIds = Program::query()
        ->active()
        ->where('institution_id', $institutionId)
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->all();
    $programQuotas = ProgramQuota::query()
        ->where('academic_cycle_id', $cycle->id)
        ->whereIn('program_id', $programIds)
        ->get(['program_id', 'slots'])
        ->keyBy('program_id');
    $expectedQuota = 0;
    foreach ($programIds as $programId) {
        $expectedQuota += (int) ($programQuotas->get($programId)?->slots ?? 90);
    }
    $expectedPlaced = array_sum(QuotaReservation::batchCommittedForCycle(
        (int) $cycle->id,
        $programIds,
        practiceSetId: app(PracticeWorkspace::class)->currentId(),
    ));
    $expectedPlacement = [
        'placed' => $expectedPlaced,
        'quota' => $expectedQuota,
        'percent' => $expectedQuota > 0 ? round(($expectedPlaced / $expectedQuota) * 100, 1) : 0.0,
    ];

    expect((int) $attempt->academic_cycle_id)->toBe((int) $cycle->id)
        ->and($expectedPlacement['placed'])->toBeGreaterThan(0)
        ->and($expectedPlacement['quota'])->toBeGreaterThan(0)
        ->and(app(CoursePlacementAggregateQuery::class)->forCycle(null, $institutionId))->toBeNull()
        ->and(app(CoursePlacementAggregateQuery::class)->forCycle((int) $cycle->id, $institutionId + 1))->toBeNull();

    $response = $this->actingAs($guidance)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $guidance->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Home')
            ->has('dashboard.as_of')
            ->has('dashboard.guidance.kpis.scheduled_sessions')
            ->has('dashboard.guidance.session_trends')
            ->where('dashboard.course_placement.placed', $expectedPlacement['placed'])
            ->where('dashboard.course_placement.quota', $expectedPlacement['quota'])
            ->where('dashboard.course_placement.percent', fn ($percent): bool => (float) $percent === $expectedPlacement['percent'])
            ->has('dashboard.academic_scope.programs')
            ->where('dashboard.academic_scope.scope_mode', 'institution')
            ->has('dashboard.guidance.kpis.today_release_appointments')
            ->has('dashboard.guidance.kpis.pending_referrals')
            ->has('dashboard.guidance.kpis.open_inquiries')
            ->has('dashboard.guidance.kpis.pending_advising_qualifiers')
            ->where('dashboard.registrar', null)
        );
});

test('guidance exam scheduling alone does not authorize placement summary', function (): void {
    seedE2Foundation();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $guidance->syncRoles([]);
    $guidance->syncPermissions([CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE]);

    $response = $this->actingAs($guidance)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $guidance->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Home')
            ->where('dashboard.course_placement', null)
            ->where('dashboard.academic_scope', null)
            ->where('dashboard.registrar', null)
        );
});

test('program head receives assigned-program quota metrics on dashboard', function (): void {
    seedE2Foundation();
    $programHead = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $institutionId = (int) $programHead->actorScope()->institutionId;
    $cycle = AcademicCycle::query()
        ->where('institution_id', $institutionId)
        ->where('is_active', true)
        ->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    foreach (['BSIT', 'BSN'] as $programCode) {
        $program = Program::query()->where('institution_id', $institutionId)->where('code', $programCode)->firstOrFail();
        $attempt = submitSyntheticApplicant('dashboard-scope-'.$programCode.'@example.test', 'DashboardScope'.$programCode)['attempt'];
        $attempt->forceFill(['status' => 'accepted'])->save();
        AdmissionClearanceReceipt::query()->create([
            'admission_attempt_id' => $attempt->id,
            'program_id' => $program->id,
            'receipt_number' => 'CLR-SCOPE-'.$attempt->id,
            'status' => AdmissionClearanceReceipt::STATUS_CONFIRMED,
            'evidence_vector' => ['ready' => true],
            'confirmed_by_user_id' => $registrar->id,
            'confirmed_at' => now(),
            'idempotency_key' => 'dashboard-scope-'.$attempt->id,
        ]);
    }
    $programIds = Program::query()
        ->active()
        ->where('institution_id', $institutionId)
        ->whereIn('code', $programHead->actorScope()->programCodes)
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->all();
    $quotas = ProgramQuota::query()
        ->where('academic_cycle_id', $cycle->id)
        ->whereIn('program_id', $programIds)
        ->get(['program_id', 'slots'])
        ->keyBy('program_id');
    $quota = 0;
    foreach ($programIds as $programId) {
        $quota += (int) ($quotas->get($programId)?->slots ?? 90);
    }
    $placed = 1;
    $expectedPlacement = [
        'placed' => $placed,
        'quota' => $quota,
        'percent' => $quota > 0 ? round(($placed / $quota) * 100, 1) : 0.0,
    ];

    $response = $this->actingAs($programHead)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $programHead->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Home')
            ->has('dashboard.as_of')
            ->where('dashboard.program_head.is_dean', false)
            ->where('dashboard.program_head.program_code', 'BSIT')
            ->where('dashboard.program_head.programs_count', 1)
            ->has('dashboard.program_head.quota')
            ->has('dashboard.program_head.allocated')
            ->where('dashboard.course_placement.placed', $expectedPlacement['placed'])
            ->where('dashboard.course_placement.quota', $expectedPlacement['quota'])
            ->where('dashboard.course_placement.percent', fn ($percent): bool => (float) $percent === $expectedPlacement['percent'])
            ->where('dashboard.registrar', null)
            ->where('dashboard.guidance', null)
        );
});

test('dean receives department aggregated quota and program metrics on dashboard', function (): void {
    seedE2Foundation();
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();

    $response = $this->actingAs($dean)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $dean->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Home')
            ->has('dashboard.as_of')
            ->where('dashboard.program_head.is_dean', true)
            ->where('dashboard.program_head.department_code', 'CAS')
            ->where('dashboard.program_head.programs_count', 5)
            ->where('dashboard.academic_scope.scope_mode', 'department')
            ->where('dashboard.academic_scope.can_filter_department', false)
            ->where('dashboard.registrar', null)
            ->where('dashboard.guidance', null)
            ->where('dashboard.setup_readiness', null)
        );
});

test('dashboard preference demand excludes historical third choices', function (): void {
    seedE2Foundation();
    $head = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::active();
    $institutionId = (int) $head->actorScope()->institutionId;
    $query = app(AcademicProgramQuotaScopeQuery::class);
    $before = collect($query->for($head, (int) $cycle->id, $institutionId, false)['programs'])->firstWhere('code', 'BSIT');
    $session = ['auth.surface' => 'staff', 'auth.session_version' => (int) $head->authenticationState->session_version];
    $initial = $this->actingAs($head)->withSession($session)->get('/staff')->inertiaProps('dashboard.program_head.all_choice_candidates');

    foreach (['first', 'second', 'historical'] as $slot) {
        $attempt = submitSyntheticApplicant("dashboard-choice-{$slot}@example.test", "DashboardChoice{$slot}")['attempt'];
        $attempt->forceFill([
            'preferred_program_code' => $slot === 'first' ? 'BSIT' : 'BSN',
            'program_preference_1_code' => $slot === 'first' ? 'BSIT' : 'BSN',
            'program_preference_2_code' => $slot === 'second' ? 'BSIT' : null,
            'program_preference_3_code' => $slot === 'historical' ? 'BSIT' : null,
        ])->save();
    }

    $after = collect($query->for($head, (int) $cycle->id, $institutionId, false)['programs'])->firstWhere('code', 'BSIT');
    expect($after['first_choice_demand'])->toBe($before['first_choice_demand'] + 1)
        ->and($after['second_choice_demand'])->toBe($before['second_choice_demand'] + 1)
        ->and($after['total_choice_demand'])->toBe($before['total_choice_demand'] + 2);
    $this->actingAs($head)->withSession($session)->get('/staff')->assertOk()
        ->assertInertia(fn ($page) => $page->where('dashboard.program_head.all_choice_candidates', $initial + 2));
    expect($attempt->fresh()->program_preference_3_code)->toBe('BSIT');
});

test('hr administrator receives dedicated hr_operations payload without admissions or quota clutter', function (): void {
    seedE2Foundation();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();

    $response = $this->actingAs($hr)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $hr->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Home')
            ->where('dashboard.role_profile', 'hr_administrator')
            ->has('dashboard.hr_operations.kpis.total_staff')
            ->has('dashboard.hr_operations.office_distribution')
            ->has('dashboard.setup_readiness.scoped_categories')
            ->where('dashboard.registrar', null)
            ->where('dashboard.guidance', null)
            ->where('dashboard.course_placement', null)
        );
});

test('guidance counselor retains guidance role profile and receives rooms config readiness even with setup.rooms.edit', function (): void {
    seedE2Foundation();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    $response = $this->actingAs($guidance)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $guidance->authenticationState->session_version,
    ])->get('/staff');

    $response->assertOk()
        ->assertInertia(function ($page): void {
            $page->component('Staff/Home')
                ->where('dashboard.role_profile', 'guidance_counselor')
                ->has('dashboard.guidance.kpis.scheduled_sessions');
            $cats = collect($page->toArray()['props']['dashboard']['setup_readiness']['scoped_categories'] ?? []);
            expect($cats->firstWhere('key', 'rooms'))->not->toBeNull()
                ->and($cats->firstWhere('key', 'rooms')['href'])->toContain('/setup/rooms');
        });
});

test('institutional admin and registrar expose cycle acceptance policy cleanly', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::active();
    $window = $cycle?->primaryWindow();
    expect($window)->not->toBeNull();
    $window->forceFill(['exam_scheduling_requires_acceptance' => false])->save();

    $this->actingAs($admin)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $admin->authenticationState->session_version,
    ])->get('/staff')->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboard.role_profile', 'institutional_admin')
            ->has('dashboard.hr_operations.kpis.total_staff')
            ->has('dashboard.setup_readiness.scoped_categories')
            ->where('dashboard.cycle_policy.direct_to_exam_enabled', true)
        );

    $this->actingAs($registrar)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $registrar->authenticationState->session_version,
    ])->get('/staff')->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboard.role_profile', 'registrar_admin')
            ->where('dashboard.cycle_policy.direct_to_exam_enabled', true)
            ->has('dashboard.setup_readiness.scoped_categories')
        );
});

test('all role dashboards and sidebar links resolve to accessible routes without 404 or 403', function (): void {
    seedE2Foundation();
    $this->withoutVite();

    $emails = [
        'admin.lead@nexiam.test',
        'hr.admin@nexiam.test',
        'registrar.admin@nexiam.test',
        'registrar.clerk@nexiam.test',
        'guidance.counselor@nexiam.test',
        'guidance.clerk@nexiam.test',
        'cas.dean@nexiam.test',
        'program.head.bsit@nexiam.test',
    ];

    foreach ($emails as $email) {
        $user = User::query()->where('email', $email)->firstOrFail();
        $session = [
            'auth.surface' => 'staff',
            'auth.session_version' => (int) $user->authenticationState->session_version,
        ];

        $response = $this->actingAs($user)->withSession($session)->get('/staff');
        $response->assertOk();

        $props = $response->inertiaProps();
        $dashboard = $props['dashboard'] ?? [];
        $navSections = app(StaffNavigationBuilder::class)->for($user);

        $hrefs = collect([
            ...collect($dashboard['setup_readiness']['scoped_categories'] ?? [])->pluck('href')->all(),
            ...collect($dashboard['program_head']['config_readiness'] ?? [])->pluck('href')->all(),
            ...collect($dashboard['hr_operations']['attention_items'] ?? [])->pluck('href')->all(),
            ...collect($navSections)->flatMap(fn (array $section): array => $section['items'] ?? [])->pluck('href')->all(),
        ])->filter(fn ($href): bool => is_string($href) && $href !== '')->unique()->values();

        expect($hrefs)->not->toBeEmpty("Expected links for {$email}");

        foreach ($hrefs as $href) {
            $targetResponse = $this->actingAs($user)->withSession($session)->get($href);
            $status = $targetResponse->getStatusCode();
            expect($status)->not->toBe(404, "Dead route [{$href}] for [{$email}]")
                ->and($status)->not->toBe(403, "Forbidden dashboard route [{$href}] for [{$email}]")
                ->and($status)->toBeLessThan(400, "Failed route [{$href}] (status {$status}) for [{$email}]");
        }
    }

    $readiness = app(ComputeSetupReadinessQuery::class)->handle(
        User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail(),
    );
    $allReadinessHrefs = collect($readiness['groups'] ?? [])
        ->flatMap(fn (array $group): array => $group['categories'] ?? [])
        ->flatMap(function (array $category): array {
            return [
                $category['href'] ?? null,
                ...collect($category['checks'] ?? [])->pluck('action_href')->all(),
            ];
        })
        ->merge(collect($readiness['cards'] ?? [])->pluck('href'))
        ->merge(collect($readiness['cards'] ?? [])->flatMap(fn (array $card): array => collect($card['checks'] ?? [])->pluck('action_href')->all()))
        ->filter(fn ($href): bool => is_string($href) && $href !== '')
        ->unique()
        ->values();

    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $adminSession = [
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $admin->authenticationState->session_version,
    ];
    foreach ($allReadinessHrefs as $href) {
        $status = $this->actingAs($admin)->withSession($adminSession)->get($href)->getStatusCode();
        expect($status)->not->toBe(404, "Dead readiness route [{$href}]")
            ->and($status)->toBeLessThan(500, "Server error on readiness route [{$href}]");
    }
});
