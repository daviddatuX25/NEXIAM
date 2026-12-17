<?php

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Department;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\Navigation\StaffNavigationBuilder;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

function actingAsSuperadmin(User $user): TestCase
{
    $fresh = User::query()->with('authenticationState')->findOrFail($user->id);

    return test()->actingAs($fresh);
}

test('institutional superadmin can view applications queue, applicant details, and accept attempts', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('superadmin.queue@example.test', 'SuperadminVisible')['attempt'];
    $superadmin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();

    actingAsSuperadmin($superadmin)
        ->get(route('admissions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admission/Index')
            ->where('page_state', 'ready')
            ->where('capabilities.accept', true)
            ->where('capabilities.verify_documents', true)
            ->where('attempts.data', fn ($rows) => collect($rows)->contains(
                fn ($row) => $row['reference_code'] === $attempt->reference_code
            ))
        );

    actingAsSuperadmin($superadmin)
        ->get(route('admissions.show', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admission/Show')
            ->where('page_state', 'ready')
            ->where('attempt.reference_code', $attempt->reference_code)
            ->where('capabilities.accept', true)
            ->has('attempt.identity')
            ->where('document_checklist.documents_view', true)
            ->where('document_checklist.documents_verify', true)
        );

    actingAsSuperadmin($superadmin)
        ->post(route('admissions.accept', $attempt), ['expected_version' => 1])
        ->assertRedirect();

    expect($attempt->fresh()->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED);
});

test('institutional superadmin sees all active departments programs instead of empty My Program and can open them', function (): void {
    seedE2Foundation();
    $superadmin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();

    $deptA = Department::query()->firstOrCreate(
        ['institution_id' => $institution->id, 'code' => 'DEPT-ALPHA'],
        ['name' => 'College of Alpha', 'is_active' => true],
    );
    $deptB = Department::query()->firstOrCreate(
        ['institution_id' => $institution->id, 'code' => 'DEPT-BETA'],
        ['name' => 'College of Beta', 'is_active' => true],
    );

    $progA = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $progA->update(['department_id' => $deptA->id]);
    $progB = Program::query()->where('institution_id', $institution->id)->where('code', 'BA-Psych')->firstOrFail();
    $progB->update(['department_id' => $deptB->id]);

    // Superadmin with stale or null active_cycle_code still resolves the institution active cycle cleanly.
    $superadmin->staffProfile()->update(['active_cycle_code' => null]);

    actingAsSuperadmin($superadmin)
        ->get(route('program-head.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ProgramHead/Index')
            ->where('page_state', 'ready')
            ->where('is_superadmin', true)
            ->where('programs', fn ($programs) => collect($programs)->pluck('code')->contains($progA->code)
                && collect($programs)->pluck('code')->contains($progB->code))
        );

    actingAsSuperadmin($superadmin)
        ->get(route('program-head.show', $progA->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ProgramHead/ProgramShow')
            ->where('page_state', 'ready')
        );

    actingAsSuperadmin($superadmin)
        ->get(route('program-head.show', $progB->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ProgramHead/ProgramShow')
            ->where('page_state', 'ready')
        );

    $sections = app(StaffNavigationBuilder::class)->for($superadmin->fresh());
    $academicSection = collect($sections)->firstWhere('label', 'Academic Programs');
    expect($academicSection)->not->toBeNull()
        ->and($academicSection['items'][0]['label'])->toBe('All Programs')
        ->and(collect($sections)->firstWhere('label', 'My Program'))->toBeNull();
});

test('institutional superadmin remains strictly isolated by institution and privacy exclusions', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('tenant.isolated@example.test', 'Isolated')['attempt'];

    $otherInstitution = Institution::query()->create([
        'code' => 'SYN-INST-999',
        'name' => 'Foreign Institution',
    ]);
    $otherCycle = AcademicCycle::query()->create([
        'institution_id' => $otherInstitution->id,
        'code' => 'FOR-CYCLE-2026',
        'name' => 'Foreign Cycle',
        'school_year' => '2026-2027',
        'semester' => 'First',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addMonths(3)->toDateString(),
        'is_active' => true,
    ]);
    $foreignProgram = Program::query()->create([
        'institution_id' => $otherInstitution->id,
        'code' => 'FOR-BSCS',
        'name' => 'Foreign CS',
        'is_active' => true,
    ]);

    $foreignAdmin = User::factory()->create(['email' => 'foreign.admin@nexiam.test']);
    $foreignAdmin->assignRole('institutional_admin');
    StaffProfile::query()->create([
        'user_id' => $foreignAdmin->id,
        'institution_id' => $otherInstitution->id,
        'office' => 'admin',
        'active_cycle_code' => $otherCycle->code,
        'program_codes' => [],
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $foreignAdmin->authenticationState()->create([
        'session_version' => 1,
        'activation_completed_at' => now(),
        'password_set_at' => now(),
        'two_factor_generation' => 'foreign-admin-test',
    ]);

    actingAsSuperadmin($foreignAdmin)
        ->get(route('admissions.show', $attempt))
        ->assertNotFound();

    $localSuperadmin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    actingAsSuperadmin($localSuperadmin)
        ->get(route('program-head.show', $foreignProgram->code))
        ->assertForbidden();

    $authorizer = app(CapabilityAuthorizer::class);
    expect($authorizer->decideFresh($localSuperadmin, CapabilityCatalog::GUIDANCE_BOOKLET_CONTENT, [
        'institution_id' => $attempt->institution_id,
        'office' => 'guidance',
    ])->allowed)->toBeFalse();
});

test('institutional superadmin can inspect student CMI statuses, comparisons, and preparation across office and cycle scope', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('superadmin.cmi@example.test', 'SuperadminCmi')['attempt'];
    $attempt->forceFill(['status' => AdmissionAttempt::STATUS_ACCEPTED])->save();

    $superadmin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $superadmin->staffProfile()->update(['active_cycle_code' => null]);

    $program = Program::query()
        ->where('institution_id', $attempt->institution_id)
        ->where('is_active', true)
        ->where('is_admission_offered', true)
        ->orderBy('id')
        ->firstOrFail();

    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
    ]);
    ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
        'assigned_by_user_id' => $superadmin->id,
    ]);

    actingAsSuperadmin($superadmin)
        ->get(route('admission-support.show', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admission/ApplicantAdmissionSupport')
            ->where('page_state', 'ready')
            ->where('cmi.attempt_id', $attempt->id)
            ->where('cmi.programs', fn ($programs) => count($programs) > 0)
        );

    actingAsSuperadmin($superadmin)
        ->getJson(route('admission-support.cmi.courses', $attempt))
        ->assertOk()
        ->assertJsonStructure(['version', 'programs']);

    actingAsSuperadmin($superadmin)
        ->getJson(route('admission-support.cmi.course-status', ['attempt' => $attempt->id, 'program' => $program->id]))
        ->assertOk()
        ->assertJsonPath('program.id', $program->id);

    actingAsSuperadmin($superadmin)
        ->getJson(route('consultation.sessions.cmi-preparation.show', $session))
        ->assertOk()
        ->assertJsonStructure(['session', 'students', 'summary']);

    $otherInstitution = Institution::query()->create([
        'code' => 'SYN-INST-CMI-999',
        'name' => 'Foreign CMI Institution',
    ]);
    $otherCycle = AcademicCycle::query()->create([
        'institution_id' => $otherInstitution->id,
        'code' => 'FOR-CMI-CYCLE-2026',
        'name' => 'Foreign CMI Cycle',
        'school_year' => '2026-2027',
        'semester' => 'First',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addMonths(3)->toDateString(),
        'is_active' => true,
    ]);
    $foreignAdmin = User::factory()->create(['email' => 'foreign.cmi.admin@nexiam.test']);
    $foreignAdmin->assignRole('institutional_admin');
    StaffProfile::query()->create([
        'user_id' => $foreignAdmin->id,
        'institution_id' => $otherInstitution->id,
        'office' => 'admin',
        'active_cycle_code' => $otherCycle->code,
        'program_codes' => [],
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $foreignAdmin->authenticationState()->create([
        'session_version' => 1,
        'activation_completed_at' => now(),
        'password_set_at' => now(),
        'two_factor_generation' => 'foreign-cmi-admin-test',
    ]);

    actingAsSuperadmin($foreignAdmin)
        ->getJson(route('admission-support.cmi.course-status', ['attempt' => $attempt->id, 'program' => $program->id]))
        ->assertForbidden();
});
