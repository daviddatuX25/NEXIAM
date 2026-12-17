<?php

use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Ai\KnowledgeSource;
use App\Models\Assessment\OmrQuestionBooklet;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitVersion;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Department;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeFieldPolicy;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\Program;
use App\Models\Foundation\ProgramQuota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('sensitive');
    if (empty(config('app.key'))) {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }
});

function bootstrapFirstHrUser(): array
{
    $institution = Institution::query()->create([
        'code' => 'SYN-INST-001',
        'name' => 'Ilocos Sur Polytechnic State College',
    ]);

    $user = User::query()->create([
        'name' => 'First HR Admin',
        'email' => 'first.hr@institution.example.ph',
        'password' => Hash::make('pending-first-hr-activation'),
        'is_active' => true,
        'institution_id' => $institution->id,
    ]);

    return [$institution, $user];
}

it('scaffolds full institutional setup idempotently with zero fake users, applicants, or schedules', function (): void {
    [$institution, $hrUser] = bootstrapFirstHrUser();

    $exitFirst = Artisan::call('foundation:scaffold-ground-zero', [
        '--apply' => true,
        '--skip-omr' => true,
    ]);
    expect($exitFirst)->toBe(0);

    // Run a second time to verify idempotency and preservation of existing state.
    $exitSecond = Artisan::call('foundation:scaffold-ground-zero', [
        '--apply' => true,
        '--skip-omr' => true,
    ]);
    expect($exitSecond)->toBe(0);

    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('is_active', true)->firstOrFail();

    expect(User::query()->count())->toBe(1)
        ->and(User::query()->where('email', 'like', '%@nexiam.test')->count())->toBe(0)
        ->and($hrUser->fresh()->email)->toBe('first.hr@institution.example.ph')
        ->and(AdmissionAttempt::query()->count())->toBe(0)
        ->and(DB::table('applicant_accounts')->count())->toBe(0)
        ->and(DB::table('exam_sessions')->count())->toBe(0)
        ->and(DB::table('consultation_sessions')->count())->toBe(0)
        ->and(Department::query()->where('institution_id', $institution->id)->count())->toBe(3)
        ->and(Program::query()->where('institution_id', $institution->id)->where('is_active', true)->where('is_admission_offered', true)->count())->toBe(13)
        ->and(ProgramQuota::query()->where('academic_cycle_id', $cycle->id)->count())->toBe(13)
        ->and(IntakeRequirement::query()->where('institution_id', $institution->id)->count())->toBe(15)
        ->and(IntakeFieldPolicy::query()->where('institution_id', $institution->id)->where('academic_cycle_id', $cycle->id)->count())->toBe(18)
        ->and(PublicPolicy::designatedIntake((int) $institution->id))->not->toBeNull()
        ->and(DB::table('public_policies')->where('institution_id', $institution->id)->count())->toBe(6)
        ->and(KnowledgeSource::query()->where('institution_id', $institution->id)->count())->toBe(12)
        ->and(KnowledgeSource::query()->where('institution_id', $institution->id)->where('key', 'like', 'synthetic-%')->count())->toBe(0)
        ->and(DB::table('result_sheet_templates')->where('is_active', true)->count())->toBe(1)
        ->and(DB::table('report_templates')->count())->toBeGreaterThanOrEqual(3)
        ->and(DB::table('communication_templates')->count())->toBe(21)
        ->and(DB::table('education_catalog_entries')->where('institution_id', $institution->id)->count())->toBe(4161)
        ->and(DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)->count())->toBe(4161);

    // Assessment kit + OASIS-3 + ICAT Booklet 2026
    $kit = TestKit::query()->where('institution_id', $institution->id)->where('code', 'TK-ICAT-2026')->first();
    expect($kit)->not->toBeNull()
        ->and(TestInstrumentVersion::query()->where('status', TestInstrumentVersion::STATUS_APPROVED)->count())->toBe(1)
        ->and(TestKitVersion::query()->where('test_kit_id', $kit->id)->where('status', TestKitVersion::STATUS_ACTIVE)->count())->toBe(1)
        ->and(OmrQuestionBooklet::query()->where('institution_id', $institution->id)->where('code', 'ICAT-BOOKLET-2026')->exists())->toBeTrue();

    // CMI successor benchmark set & chain integrity
    $activation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
    expect($activation)->not->toBeNull();
    $set = AdmissionBenchmarkSet::query()->findOrFail($activation->benchmark_set_id);
    expect($set->status)->toBe('published')
        ->and($set->content_sha256)->toBe($set->computedContentDigest());

    $protocol = app(BenchmarkSuccessorDraftProtocol::class);
    $drafts = AdmissionBenchmarkDraft::query()
        ->where('institution_id', $institution->id)
        ->where('academic_cycle_id', $cycle->id)
        ->get();
    expect($drafts)->toHaveCount(13);
    foreach ($drafts as $draft) {
        expect($protocol->verifiedCurrentChain($draft)['current'])->not->toBeNull();
    }

    // Public home renders live 13 DB programs and /apply succeeds without missing privacy policy
    $home = $this->get('/');
    $home->assertOk();
    $programsProp = $home->viewData('page')['props']['programs'] ?? [];
    expect(count($programsProp))->toBe(13)
        ->and($programsProp[0]['isSimulated'] ?? false)->toBeFalse();

    $this->get('/apply')->assertOk();
});
