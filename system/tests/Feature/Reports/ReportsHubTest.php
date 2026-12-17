<?php

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\Foundation\ProgramQuota;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use Illuminate\Support\Str;

test('unauthenticated users cannot view reports hub', function (): void {
    $response = $this->get('/reports');

    $response->assertRedirect('/login');
});

test('registrar administrator can access reports hub', function (): void {
    seedE2Foundation();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    $response = $this->actingAs($registrar)->get('/reports');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Index')
            ->has('report.cycles')
            ->where('report.can_registrar', true)
            ->has('report.registrar_reports')
            ->has('report.pipeline')
            ->has('report.analytics.executive_kpis')
            ->has('report.analytics.quota_summary')
            ->has('report.demographics.applicant_types')
            ->has('report.demographics.equity')
            ->has('report.demographics.top_feeders')
            ->has('report.demographics.top_locations')
        );
});

test('reports hub computes quota max, over-quota breach, demand overflow, demographics, and scoped filtering accurately', function (): void {
    seedE2Foundation();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();

    $bsit = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $bsn = Program::query()->where('institution_id', $institution->id)->where('code', 'BSN')->firstOrFail();

    ProgramQuota::query()->updateOrCreate(
        ['program_id' => $bsit->id, 'academic_cycle_id' => $cycle->id],
        ['slots' => 2],
    );
    ProgramQuota::query()->updateOrCreate(
        ['program_id' => $bsn->id, 'academic_cycle_id' => $cycle->id],
        ['slots' => 1],
    );

    // 4 applicants wanting BSIT (1st-choice = 4 vs quota 2 -> +2 demand overflow, 200%),
    // with 3 committed/placed on BSIT (3 vs quota 2 -> over_quota +1, 150%)!
    // 1 applicant wanting BSN, with 1 confirmed clearance on BSN (at_max, 100%).
    $rows = [
        ['code' => 'RPT-QUOTA-1', 'first' => 'BSIT', 'second' => 'BSN', 'progId' => $bsit->id, 'placedProg' => 'BSIT', 'school' => 'Tagudin National High School', 'city' => 'Tagudin', 'ip' => ApplicantStatusDeclarationResponse::Yes],
        ['code' => 'RPT-QUOTA-2', 'first' => 'BSIT', 'second' => 'BSN', 'progId' => $bsit->id, 'placedProg' => 'BSIT', 'school' => 'Tagudin National High School', 'city' => 'Tagudin', 'ip' => ApplicantStatusDeclarationResponse::No],
        ['code' => 'RPT-QUOTA-3', 'first' => 'BSIT', 'second' => null, 'progId' => $bsit->id, 'placedProg' => 'BSIT', 'school' => 'Santa Cruz NHS', 'city' => 'Santa Cruz', 'ip' => ApplicantStatusDeclarationResponse::No],
        ['code' => 'RPT-QUOTA-4', 'first' => 'BSIT', 'second' => 'BSN', 'progId' => null, 'placedProg' => null, 'school' => 'Santa Cruz NHS', 'city' => 'Santa Cruz', 'ip' => ApplicantStatusDeclarationResponse::No],
        ['code' => 'RPT-QUOTA-5', 'first' => 'BSN', 'second' => 'BSIT', 'progId' => $bsn->id, 'placedProg' => 'BSN', 'school' => 'Candon High School', 'city' => 'Candon City', 'ip' => ApplicantStatusDeclarationResponse::No],
    ];

    foreach ($rows as $idx => $entry) {
        $identity = ApplicantIdentity::query()->create([
            'institution_id' => $institution->id,
            'normalized_key' => hash('sha256', 'rpt-quota-'.Str::uuid()),
            'first_name' => 'Candidate',
            'last_name' => 'No'.$idx,
            'birthdate' => '2006-05-01',
            'sex' => $idx % 2 === 0 ? 'female' : 'male',
        ]);

        $attempt = AdmissionAttempt::query()->create([
            'applicant_identity_id' => $identity->id,
            'institution_id' => $institution->id,
            'academic_cycle_id' => $cycle->id,
            'reference_code' => $entry['code'],
            'status' => AdmissionAttempt::STATUS_ACCEPTED,
            'preferred_program_code' => $entry['placedProg'] ?? $entry['first'],
            'program_preference_1_code' => $entry['first'],
            'program_preference_2_code' => $entry['second'],
            'applicant_type' => 'new',
            'last_school_enrolled' => $entry['school'],
            'city' => $entry['city'],
            'province' => 'Ilocos Sur',
            'strand' => 'STEM',
            'indigenous_peoples_status' => $entry['ip'],
            'version' => 1,
        ]);

        if ($entry['progId'] !== null) {
            AdmissionClearanceReceipt::query()->create([
                'admission_attempt_id' => $attempt->id,
                'program_id' => $entry['progId'],
                'receipt_number' => 'CLR-'.$entry['code'],
                'status' => AdmissionClearanceReceipt::STATUS_CONFIRMED,
                'evidence_vector' => ['test' => true],
                'confirmed_by_user_id' => $registrar->id,
                'confirmed_at' => now(),
                'idempotency_key' => 'rpt-clr-'.$entry['code'],
            ]);
        }
    }

    ReportTemplate::query()->create([
        'surface_key' => 'custom_document',
        'name' => 'Registrar Executive Briefing',
        'office' => 'registrar',
        'mode' => ReportTemplate::MODE_HTML,
        'source_kind' => ReportTemplate::SOURCE_HTML,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'content' => '<h1>{{institution_name}}</h1>',
        'compiled_html' => '<h1>{{institution_name}}</h1>',
        'mounted_slots' => ['analytics_reports_hub'],
        'is_active' => true,
    ]);

    $response = $this->actingAs($registrar)->get('/reports');

    $response->assertOk()
        ->assertInertia(function ($page): void {
            $page->component('Reports/Index');
            $props = $page->toArray()['props']['report'];

            $bsitRow = collect($props['analytics']['academic_scope']['programs'])->firstWhere('code', 'BSIT');
            $bsnRow = collect($props['analytics']['academic_scope']['programs'])->firstWhere('code', 'BSN');

            expect($bsitRow)->not->toBeNull()
                ->and($bsitRow['planned_quota'])->toBe(2)
                ->and($bsitRow['course_placed'])->toBe(3)
                ->and($bsitRow['quota_excess'])->toBe(1)
                ->and($bsitRow['capacity_status'])->toBe('over_quota')
                ->and($bsitRow['first_choice_demand'])->toBe(4)
                ->and($bsitRow['demand_overflow'])->toBe(2)
                ->and((float) $bsitRow['utilization_percent'])->toBe(150.0)
                ->and((float) $bsitRow['demand_percent'])->toBe(200.0);

            expect($bsnRow)->not->toBeNull()
                ->and($bsnRow['capacity_status'])->toBe('at_max')
                ->and((float) $bsnRow['utilization_percent'])->toBe(100.0);

            expect($props['analytics']['quota_summary']['over_quota_count'])->toBe(1)
                ->and($props['analytics']['quota_summary']['at_max_count'])->toBe(1)
                ->and($props['analytics']['executive_kpis']['total_applications'])->toBeGreaterThanOrEqual(5)
                ->and($props['analytics']['executive_kpis'])->toHaveKey('yoy_delta')
                ->and($props['analytics']['stage_funnel'][0])->toHaveKey('step_conversion_percent')
                ->and($props['analytics']['top_pressure_programs'])->not->toBeEmpty()
                ->and($props['analytics']['assessment_analytics'])->toBeNull()
                ->and($props['cycle_policy']['exam_scheduling_requires_acceptance'])->toBeTrue()
                ->and($props['demographics']['equity'][0]['value'])->toBeGreaterThanOrEqual(1)
                ->and(collect($props['demographics']['top_feeders'])->pluck('school_name')->all())
                ->toContain('Tagudin National High School')
                ->and(collect($props['custom_templates'])->pluck('name')->all())
                ->toContain('Registrar Executive Briefing');
        });

    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $guidance->givePermissionTo(CapabilityCatalog::GUIDANCE_REPORTS_VIEW);
    $this->actingAs($guidance)->get('/reports')->assertOk()
        ->assertInertia(function ($page): void {
            $props = $page->toArray()['props']['report'];
            expect($props['analytics']['assessment_analytics'])->not->toBeNull()
                ->and($props['analytics']['assessment_analytics'])->toHaveKeys(['subtests', 'sessions', 'total_examinees_scored']);
        });

    $scoped = $this->actingAs($registrar)->get('/reports?program_code=BSN');
    $scoped->assertOk()
        ->assertInertia(function ($page): void {
            $props = $page->toArray()['props']['report'];
            expect($props['selected_program_code'])->toBe('BSN')
                ->and($props['analytics']['scope_applied']['program_code'])->toBe('BSN')
                ->and($props['analytics']['executive_kpis']['total_applications'])->toBe(1);
        });
});

test('exporting a report downloads CSV and produces audit event', function (): void {
    seedE2Foundation();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    $response = $this->actingAs($registrar)->get('/reports/export/applications-census');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    // Prove audit event recorded
    $audit = AuditEvent::query()->where('event_type', 'reports.export_downloaded')->latest('created_at')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->payload['type'])->toBe('applications-census');
});
