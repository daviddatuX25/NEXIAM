<?php

use App\Assessment\Omr\Canonical\CanonicalOmrFixture;
use App\Authorization\CapabilityCatalog;
use App\Models\Assessment\OmrAnswerSheetTemplate;
use App\Models\Assessment\OmrCaptureBatch;
use App\Models\Assessment\OmrCaptureSheet;
use App\Models\Assessment\OmrTemplateAsset;
use App\Models\Assessment\OmrTemplateAuthoringDraft;
use App\Models\Assessment\OmrTemplateVerificationRun;
use App\Models\Assessment\ScoreRecord;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\Institution;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OmrDiagnosticDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('sensitive');
});

it('keeps the isolated test foundation on the approved canonical fixture without private seed sources', function (): void {
    config([
        'seed.icat_answer_sheet.archive_path' => storage_path('missing-private-icat-test-source.zip'),
        'seed.icat_answer_sheet.ledger_path' => storage_path('missing-private-icat-test-ledger.json'),
    ]);
    (new DatabaseSeeder)->run(DatabaseSeeder::testSeeders());

    expect(OmrTemplateAuthoringDraft::query()->pluck('code')->all())->toBe([
        CanonicalOmrFixture::STABLE_CODE,
    ])->and(OmrAnswerSheetTemplate::query()->where('code', 'like', 'SYN-%')->exists())->toBeFalse()
        ->and(ExamSession::query()->where('code', 'EX-OMR-CANONICAL')->exists())->toBeFalse();
});

it('does not manufacture advanced scanner consumers when either required institutional policy is disabled', function (bool $seatingEnabled, bool $multiSetEnabled): void {
    (new DatabaseSeeder)->run(DatabaseSeeder::testSeeders());
    $institution = Institution::current();
    expect($institution->usesSeatingArrangements())->toBeFalse()
        ->and($institution->usesMultiSetBooklets())->toBeFalse();
    $institution->update([
        'enable_seating_arrangements' => $seatingEnabled,
        'enable_multi_set_booklets' => $multiSetEnabled,
    ]);
    $drafts = OmrTemplateAuthoringDraft::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    $assets = OmrTemplateAsset::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    $runs = OmrTemplateVerificationRun::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    $files = Storage::disk('local')->allFiles();

    (new OmrDiagnosticDemoSeeder)->run();

    expect(OmrTemplateAuthoringDraft::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($drafts)
        ->and(OmrTemplateAsset::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($assets)
        ->and(OmrTemplateVerificationRun::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($runs)
        ->and(Storage::disk('local')->allFiles())->toBe($files)
        ->and(OmrTemplateAuthoringDraft::query()->where('code', 'CANONICAL-PRESET')->exists())->toBeFalse()
        ->and(OmrAnswerSheetTemplate::query()->where('code', 'SYN-OMR-PROFILE-150')->exists())->toBeFalse()
        ->and(ExamSession::query()->where('code', 'EX-OMR-CANONICAL')->exists())->toBeFalse()
        ->and(OmrCaptureBatch::query()->count())->toBe(0)
        ->and(OmrCaptureSheet::query()->count())->toBe(0)
        ->and(ScoreRecord::query()->count())->toBe(0)
        ->and($institution->fresh()->usesSeatingArrangements())->toBe($seatingEnabled)
        ->and($institution->fresh()->usesMultiSetBooklets())->toBe($multiSetEnabled);
})->with([
    'normal policy' => [false, false],
    'seating only' => [true, false],
    'alternate sets only' => [false, true],
]);

it('does not mutate an existing approved canonical draft on reseed', function (): void {
    $seeder = new DatabaseSeeder;
    $seeder->run(DatabaseSeeder::testSeeders());

    $draft = OmrTemplateAuthoringDraft::query()
        ->where('code', CanonicalOmrFixture::STABLE_CODE)
        ->firstOrFail();
    $snapshot = $draft->only(['id', 'owner_user_id', 'stage', 'lock_version', 'authoring_json']);
    $updatedAt = $draft->getRawOriginal('updated_at');

    $seeder->run(DatabaseSeeder::testSeeders());
    $draft->refresh();

    expect($draft->only(array_keys($snapshot)))->toBe($snapshot)
        ->and($draft->getRawOriginal('updated_at'))->toBe($updatedAt)
        ->and(OmrTemplateAuthoringDraft::query()->where('code', CanonicalOmrFixture::STABLE_CODE)->count())->toBe(1);
});

it('does not mutate canonical rows when the canonical page is opened', function (): void {
    $this->withoutVite();
    (new DatabaseSeeder)->run(DatabaseSeeder::testSeeders());
    Permission::findOrCreate(CapabilityCatalog::GUIDANCE_SCORING_OMR, 'web');
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->givePermissionTo(CapabilityCatalog::GUIDANCE_SCORING_OMR);
    $draft = OmrTemplateAuthoringDraft::query()->where('code', CanonicalOmrFixture::STABLE_CODE)->firstOrFail();
    $snapshot = $draft->only(['owner_user_id', 'stage', 'lock_version', 'authoring_json']);
    $updatedAt = $draft->getRawOriginal('updated_at');

    $this->actingAs($actor)->get(route('setup.exam-materials.answer-sheets.index'))->assertOk();
    $draft->refresh();

    expect($draft->only(array_keys($snapshot)))->toBe($snapshot)
        ->and($draft->getRawOriginal('updated_at'))->toBe($updatedAt);
});
