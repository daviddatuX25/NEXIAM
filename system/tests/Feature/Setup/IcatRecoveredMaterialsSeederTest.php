<?php

use App\Assessment\Actions\Omr\Canonical\DiscardOmrSandboxDraft;
use App\Assessment\Actions\SaveTestKitPreparation;
use App\Assessment\Actions\StartTestKitPreparation;
use App\Assessment\Omr\Canonical\OmrTemplateAssetStore;
use App\Assessment\Omr\OmrQrMode;
use App\Assessment\Omr\OmrRegistrationMode;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Assessment\OmrAnswerSheetTemplate;
use App\Models\Assessment\OmrAnswerSheetTemplateVersion;
use App\Models\Assessment\OmrBookletSetItem;
use App\Models\Assessment\OmrCaptureBatch;
use App\Models\Assessment\OmrCaptureSheet;
use App\Models\Assessment\OmrQuestionBookletVersion;
use App\Models\Assessment\OmrTemplateAsset;
use App\Models\Assessment\OmrTemplateAuthoringDraft;
use App\Models\Assessment\OmrTemplateVerificationRun;
use App\Models\Assessment\ScoreRecord;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitAcceptanceReceipt;
use App\Models\Assessment\TestKitPreparation;
use App\Models\Assessment\TestKitVersion;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AptitudeArea;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\IcatRealMaterialsSeeder;
use Database\Seeders\OmrCanonicalDemoSeeder;
use Database\Seeders\ProductionBaselineSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('sensitive');
    config(['omr.canonical.storage.disk' => 'local']);
});

/**
 * Supplier material stays private: mount it or configure the two SEED_ICAT_* paths.
 */
function requireRecoveredIcatSeedSources(bool $ledgerRequired = true): void
{
    $archive = (string) config('seed.icat_answer_sheet.archive_path');
    $ledger = (string) config('seed.icat_answer_sheet.ledger_path');
    if (! is_file($archive) || ($ledgerRequired && ! is_file($ledger))) {
        test()->markTestSkipped('Mount the private reviewed ICAT ZIP and recovery ledger using SEED_ICAT_ANSWER_SHEET_ARCHIVE / SEED_ICAT_ANSWER_SHEET_LEDGER; no substitute archive is used.');
    }
}

function runRecoveredIcatBaseline(string $baseline): void
{
    match ($baseline) {
        'default' => (new DatabaseSeeder)->run(),
        'production' => (new ProductionBaselineSeeder)->run(),
        'demo' => (new DatabaseSeeder)->run(DatabaseSeeder::demoSeeders()),
    };
}

function assertNoRecoveredIcatMaterialWrites(): void
{
    foreach ([
        OmrAnswerSheetTemplate::class,
        OmrTemplateAuthoringDraft::class,
        OmrTemplateAsset::class,
        OmrAnswerSheetTemplateVersion::class,
        OmrQuestionBookletVersion::class,
        TestKit::class,
        TestKitPreparation::class,
        TestKitVersion::class,
    ] as $model) {
        expect($model::query()->count())->toBe(0);
    }
}

it('rejects missing or wrong archive bytes before even the outer foundation writes', function (string $baseline, bool $missing): void {
    $path = Storage::disk('local')->path('invalid-icat-source.zip');
    if (! $missing) {
        Storage::disk('local')->put('invalid-icat-source.zip', 'Not the reviewed supplier ZIP.');
    }
    config(['seed.icat_answer_sheet.archive_path' => $path]);

    expect(fn () => runRecoveredIcatBaseline($baseline))->toThrow(
        RuntimeException::class,
        $missing ? 'missing or unreadable' : 'checksum does not match',
    );

    assertNoRecoveredIcatMaterialWrites();
    expect(Institution::query()->count())->toBe(0)
        ->and(AcademicCycle::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
})->with(['default', 'production', 'demo'])->with(['missing' => true, 'wrong hash' => false]);

it('rejects a missing or mismatched ledger paired with the actual archive before any baseline writes', function (string $baseline, bool $missing): void {
    requireRecoveredIcatSeedSources(ledgerRequired: false);
    $path = Storage::disk('local')->path('invalid-icat-ledger.json');
    if (! $missing) {
        Storage::disk('local')->put('invalid-icat-ledger.json', json_encode([
            'recovered_zip_sha256' => IcatRealMaterialsSeeder::ARCHIVE_SHA256,
            'original_unchanged' => true,
        ], JSON_THROW_ON_ERROR));
    }
    config(['seed.icat_answer_sheet.ledger_path' => $path]);

    expect(fn () => runRecoveredIcatBaseline($baseline))->toThrow(RuntimeException::class);

    assertNoRecoveredIcatMaterialWrites();
    expect(Institution::query()->count())->toBe(0)
        ->and(AcademicCycle::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
})->with(['default', 'production', 'demo'])->with(['missing' => true, 'wrong hash' => false]);

it('restores only the real two-page 190-guide sheet with every declared asset and an unready Kit', function (string $baseline): void {
    requireRecoveredIcatSeedSources();
    expect(hash_file('sha256', config('seed.icat_answer_sheet.archive_path')))->toBe(IcatRealMaterialsSeeder::ARCHIVE_SHA256)
        ->and(hash_file('sha256', config('seed.icat_answer_sheet.ledger_path')))->toBe(IcatRealMaterialsSeeder::LEDGER_SHA256);

    runRecoveredIcatBaseline($baseline);

    $draft = OmrTemplateAuthoringDraft::query()->sole();
    $kit = TestKit::query()->where('code', IcatRealMaterialsSeeder::KIT_CODE)->sole();
    $preparation = $kit->preparations()->sole();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->sole();
    expect($draft->code)->toBe(IcatRealMaterialsSeeder::CODE)
        ->and($draft->owner_user_id)->toBe($actor->id)
        ->and($draft->institution_id)->toBe($kit->institution_id)
        ->and($draft->source_kind)->toBe(OmrTemplateAuthoringDraft::SOURCE_IMAGE)
        ->and($draft->registration_mode)->toBe(OmrRegistrationMode::DocumentBound)
        ->and($draft->qr_mode)->toBe(OmrQrMode::Disabled)
        ->and($draft->requested_page_count)->toBe(2)
        ->and($draft->stage)->toBe(OmrTemplateAuthoringDraft::STAGE_DRAFT)
        ->and($draft->compiled_version_id)->toBeNull()
        ->and($draft->test_instrument_version_id)->toBeNull()
        ->and($draft->template->versions()->where('status', OmrAnswerSheetTemplateVersion::STATUS_ACTIVE)->exists())->toBeFalse()
        ->and($preparation->state)->toBe(TestKitPreparation::STATE_PREPARING);

    foreach ([
        'test_instrument_version_id', 'norm_package_version_id', 'answer_sheet_draft_id',
        'template_version_id', 'booklet_version_id', 'booklet_set_id', 'assembled_test_kit_version_id',
    ] as $field) {
        expect($preparation->getAttribute($field))->toBeNull();
    }
    expect($preparation->compositionRows()->count())->toBe(0)
        ->and(OmrAnswerSheetTemplate::query()->count())->toBe(1)
        ->and(OmrAnswerSheetTemplateVersion::query()->count())->toBe(0)
        ->and(OmrQuestionBookletVersion::query()->count())->toBe(0)
        ->and(OmrBookletSetItem::query()->count())->toBe(0)
        ->and(TestInstrumentVersion::query()->count())->toBe(0)
        ->and(TestKitVersion::query()->count())->toBe(0)
        ->and(TestKitAcceptanceReceipt::query()->count())->toBe(0)
        ->and(OmrTemplateVerificationRun::query()->count())->toBe(0)
        ->and(ScoreRecord::query()->count())->toBe(0)
        ->and(ApplicantIdentity::query()->whereIn('email', [
            'cons.pending@nexiam.test', 'cons.advised@nexiam.test', 'cons.walkin@nexiam.test',
        ])->exists())->toBeFalse();

    $zip = new ZipArchive;
    expect($zip->open(config('seed.icat_answer_sheet.archive_path')))->toBeTrue();
    try {
        $manifest = json_decode($zip->getFromName('manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $authoring = json_decode($zip->getFromName('authoring.json'), true, 512, JSON_THROW_ON_ERROR);
        expect($manifest['draft_assets'])->toHaveCount(14)
            ->and($draft->authoring_json['pages'])->toHaveCount(2)
            ->and($draft->authoring_json['studio']['sections'])->toHaveCount(190)
            ->and($draft->authoring_json['studio']['sections'])->toEqual($authoring['studio']['sections'])
            ->and($draft->authoring_json['studio']['physicalInventory'] ?? null)->toBeNull()
            ->and($draft->authoring_json['import_provenance']['external_scoring_reference']['linked'])->toBeFalse()
            ->and($draft->authoring_json['import_provenance']['seed'])->toMatchArray([
                'tag' => IcatRealMaterialsSeeder::SEED_TAG,
                'archive_sha256' => IcatRealMaterialsSeeder::ARCHIVE_SHA256,
                'ledger_sha256' => IcatRealMaterialsSeeder::LEDGER_SHA256,
                'draft_id' => $draft->id,
                'template_id' => $draft->template_id,
                'institution_id' => $draft->institution_id,
                'owner_user_id' => $actor->id,
            ]);
        $ledger = json_decode(file_get_contents(config('seed.icat_answer_sheet.ledger_path')), true, 512, JSON_THROW_ON_ERROR);
        expect($draft->authoring_json['import_provenance']['recovery_provenance'])->toMatchArray([
            'replacement_archive_sha256' => IcatRealMaterialsSeeder::ARCHIVE_SHA256,
            'recovery_ledger_sha256' => IcatRealMaterialsSeeder::LEDGER_SHA256,
            'original_unchanged' => true,
            'repaired_non_asset_scalars' => $ledger['repaired_non_asset_scalars'],
            'raw_input_reconstruction_limit' => $ledger['raw_input_reconstruction_limit'],
        ]);

        foreach ($manifest['draft_assets'] as $entry) {
            $asset = $draft->assets()->where('kind', $entry['kind'])
                ->where('page_no', $entry['page_no'])
                ->where('sha256', $entry['sha256'])->sole();
            $bytes = Storage::disk($asset->disk)->get($asset->path);
            expect(hash('sha256', $bytes))->toBe($entry['sha256'])
                ->and($bytes)->toBe($zip->getFromName($entry['zip_path']));
        }
    } finally {
        $zip->close();
    }
})->with(['default', 'production', 'demo']);

it('retains staff edits, revisions, stage, assets and Kit state across two normal seed runs', function (): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run();
    $draft = OmrTemplateAuthoringDraft::query()->sole();
    $kit = TestKit::query()->where('code', IcatRealMaterialsSeeder::KIT_CODE)->sole();
    $kit->update(['name' => 'Staff-maintained manual Kit']);
    $json = $draft->authoring_json;
    $json['studio']['sections'][0]['staff_regression_note'] = 'Retain this staff mapping edit.';
    $draft->update([
        'name' => 'Staff-reviewed recovered paper',
        'stage' => OmrTemplateAuthoringDraft::STAGE_MAPPING_COMPLETE,
        'lock_version' => 17,
        'authoring_json' => $json,
    ]);
    app(OmrTemplateAssetStore::class)->putDraftAsset($draft, OmrTemplateAsset::KIND_EVIDENCE, 'Staff review evidence retained on reseed.', 'text/plain', 1);
    $draftSnapshot = $draft->fresh()->getRawOriginal();
    $assetSnapshot = $draft->assets()->orderBy('id')->get()->map->getRawOriginal()->all();
    $kitSnapshot = $kit->fresh()->getRawOriginal();
    $preparationSnapshot = $kit->preparations()->orderBy('id')->get()->map->getRawOriginal()->all();
    $fileSnapshot = Storage::disk('local')->allFiles();

    (new DatabaseSeeder)->run();

    expect(OmrTemplateAuthoringDraft::query()->count())->toBe(1)
        ->and(OmrAnswerSheetTemplate::query()->count())->toBe(1)
        ->and($draft->fresh()->getRawOriginal())->toBe($draftSnapshot)
        ->and($draft->assets()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($assetSnapshot)
        ->and($kit->fresh()->getRawOriginal())->toBe($kitSnapshot)
        ->and($kit->preparations()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($preparationSnapshot)
        ->and(Storage::disk('local')->allFiles())->toBe($fileSnapshot)
        ->and(TestKitVersion::query()->count())->toBe(0)
        ->and(TestKitAcceptanceReceipt::query()->count())->toBe(0);
});

it('does not adopt an unrelated same-code draft or generate suffix copies on rerun', function (): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run(array_values(array_filter(DatabaseSeeder::testSeeders(), fn (string $seeder): bool => $seeder !== OmrCanonicalDemoSeeder::class)));
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->sole();
    $unrelated = OmrTemplateAuthoringDraft::factory()->create([
        'institution_id' => Institution::current()->id,
        'is_synthetic' => true,
        'owner_user_id' => $actor->id,
        'code' => IcatRealMaterialsSeeder::CODE,
        'authoring_json' => ['staff_owned' => true],
    ]);
    $template = OmrAnswerSheetTemplate::query()->create([
        'institution_id' => $unrelated->institution_id,
        'is_synthetic' => true,
        'code' => IcatRealMaterialsSeeder::CODE,
        'name' => 'Unrelated existing material',
    ]);
    $before = $unrelated->fresh()->getRawOriginal();
    (new IcatRealMaterialsSeeder)->run();
    $recovered = OmrTemplateAuthoringDraft::query()->whereKeyNot($unrelated->id)->sole();
    $snapshot = $recovered->getRawOriginal();
    (new IcatRealMaterialsSeeder)->run();

    expect($unrelated->fresh()->getRawOriginal())->toBe($before)
        ->and($template->fresh()->name)->toBe('Unrelated existing material')
        ->and($recovered->code)->not->toBe($unrelated->code)
        ->and($recovered->fresh()->getRawOriginal())->toBe($snapshot)
        ->and(OmrTemplateAuthoringDraft::query()->count())->toBe(2)
        ->and(OmrAnswerSheetTemplate::query()->count())->toBe(2);
});

it('preserves existing manual Kit choices, sealed material history, capture evidence and encrypted scores', function (): void {
    requireRecoveredIcatSeedSources();
    seedE2Foundation();
    $grading = buildGradingFixture($this);
    $actor = $grading['guidance'];
    $history = testKitAcceptanceFixture($actor, Institution::current());
    $kit = TestKit::query()->create([
        'public_id' => (string) Str::uuid(),
        'institution_id' => Institution::current()->id,
        'code' => IcatRealMaterialsSeeder::KIT_CODE,
        'name' => 'Existing staff-selected manual Kit',
        'is_synthetic' => $history['profile']->instrument->is_synthetic,
        'created_by_user_id' => $actor->id,
    ]);
    $preparation = app(StartTestKitPreparation::class)->handle($actor, (int) $kit->id, [
        'expected_family_version' => 0,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $preparation = app(SaveTestKitPreparation::class)->handle($actor, (int) $kit->id, [
        'preparation_id' => (int) $preparation->id,
        'expected_revision' => (int) $preparation->revision,
        'idempotency_key' => (string) Str::uuid(),
        'test_instrument_version_id' => (int) $history['profile']->id,
        'norm_package_version_id' => null,
        'answer_sheet_draft_id' => null,
        'template_version_id' => null,
        'booklet_version_id' => null,
        'booklet_set_id' => null,
    ]);
    $preparationRevision = (int) $preparation->revision;
    $active = OmrAnswerSheetTemplateVersion::factory()->create([
        'template_id' => $history['sheet']->template_id,
        'version' => 99,
        'status' => OmrAnswerSheetTemplateVersion::STATUS_ACTIVE,
    ]);
    $batch = OmrCaptureBatch::query()->create([
        'grading_session_id' => $grading['grading']->id,
        'template_version_id' => $active->id,
        'booklet_version_id' => $history['booklet']->id,
        'status' => OmrCaptureBatch::STATUS_OPEN,
        'opened_by_user_id' => $actor->id,
        'opened_at' => now(),
        'version' => 1,
    ]);
    $captureBytes = 'Explicit synthetic historical capture used only by the preservation regression.';
    Storage::disk('sensitive')->put('historical-seed-regression/capture.bin', $captureBytes);
    $capture = OmrCaptureSheet::query()->create([
        'batch_id' => $batch->id,
        'client_capture_id' => (string) Str::uuid(),
        'admission_attempt_id' => $grading['attempts'][0]->id,
        'status' => OmrCaptureSheet::STATUS_NEEDS_REVIEW,
        'capture_mode' => OmrCaptureSheet::MODE_MANUAL,
        'version' => 4,
        'asset_path' => 'historical-seed-regression/capture.bin',
        'asset_hmac' => hash('sha256', $captureBytes),
        'review_draft_json' => ['staff_note' => 'Keep historical review untouched.'],
        'captured_by_user_id' => $actor->id,
    ]);
    ScoreRecord::query()->create([
        'grading_session_id' => $grading['grading']->id,
        'admission_attempt_id' => $grading['attempts'][0]->id,
        'aptitude_area_id' => AptitudeArea::query()->where('is_active', true)->firstOrFail()->id,
        'score' => '1',
        'converted_score' => '42',
        'source' => ScoreRecord::SOURCE_MANUAL,
        'recorded_by_user_id' => $actor->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $snapshots = [];
    foreach ([
        AdmissionAttempt::class, ApplicantIdentity::class,
        TestKit::class, TestKitPreparation::class, TestKitVersion::class,
        OmrTemplateAuthoringDraft::class, OmrAnswerSheetTemplate::class,
        OmrAnswerSheetTemplateVersion::class, OmrQuestionBookletVersion::class,
        OmrBookletSetItem::class, OmrTemplateAsset::class,
        OmrCaptureBatch::class, OmrCaptureSheet::class, ScoreRecord::class,
        TestKitAcceptanceReceipt::class,
    ] as $model) {
        $table = (new $model)->getTable();
        $snapshots[$table] = DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all();
    }

    (new IcatRealMaterialsSeeder)->run();
    (new IcatRealMaterialsSeeder)->run();

    foreach ($snapshots as $table => $rows) {
        $ids = array_column($rows, 'id');
        expect(DB::table($table)->whereIn('id', $ids)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all())->toBe($rows);
    }
    expect($preparation->fresh()->revision)->toBe($preparationRevision)
        ->and($preparation->fresh()->test_instrument_version_id)->toBe($history['profile']->id)
        ->and($preparation->fresh()->template_version_id)->toBeNull()
        ->and(TestKit::query()->where('code', IcatRealMaterialsSeeder::KIT_CODE)->count())->toBe(1)
        ->and($active->fresh()->status)->toBe(OmrAnswerSheetTemplateVersion::STATUS_ACTIVE)
        ->and($capture->fresh()->version)->toBe(4)
        ->and(Storage::disk('sensitive')->get('historical-seed-regression/capture.bin'))->toBe($captureBytes);
});

it('fails closed on a conflicting source receipt without overwriting it or creating another draft', function (): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run();
    $draft = OmrTemplateAuthoringDraft::query()->sole();
    $json = $draft->authoring_json;
    $json['import_provenance']['seed']['archive_sha256'] = hash('sha256', 'Different source identity.');
    $draft->update(['authoring_json' => $json]);
    $snapshot = $draft->fresh()->getRawOriginal();
    $kit = TestKit::query()->where('code', IcatRealMaterialsSeeder::KIT_CODE)->sole();
    $kitSnapshot = $kit->getRawOriginal();
    $assets = $draft->assets()->orderBy('id')->get()->map->getRawOriginal()->all();

    expect(fn () => (new IcatRealMaterialsSeeder)->run())->toThrow(RuntimeException::class, 'conflicting ownership, source identity or paper policy');

    expect($draft->fresh()->getRawOriginal())->toBe($snapshot)
        ->and($kit->fresh()->getRawOriginal())->toBe($kitSnapshot)
        ->and($draft->assets()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($assets)
        ->and(OmrTemplateAuthoringDraft::query()->count())->toBe(1)
        ->and(OmrAnswerSheetTemplate::query()->count())->toBe(1);
});

it('keeps staff editable copies distinct from the original seed receipt and refuses to replace a missing original', function (bool $discardOriginal): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run();
    $original = OmrTemplateAuthoringDraft::query()->sole();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->sole();
    $response = $this->actingAs($actor)->postJson(route('setup.exam-materials.answer-sheets.editable-copy', $original));
    $response->assertCreated();
    $copy = OmrTemplateAuthoringDraft::query()->findOrFail($response->json('draft_id'));
    expect($copy->authoring_json['import_provenance']['seed']['draft_id'])->toBe($original->id)
        ->and($copy->authoring_json['lineage']['copied_from_draft_id'])->toBe($original->id)
        ->and($copy->id)->not->toBe($original->id);
    $copy->update(['name' => 'Staff-owned editable recovery copy']);
    if ($discardOriginal) {
        app(DiscardOmrSandboxDraft::class)->handle($original, $actor);
    }
    $draftSnapshot = OmrTemplateAuthoringDraft::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    $assetSnapshot = OmrTemplateAsset::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    $kitSnapshot = TestKit::query()->orderBy('id')->get()->map->getRawOriginal()->all();
    $institutionSnapshot = Institution::current()->getRawOriginal();
    $files = Storage::disk('local')->allFiles();

    if ($discardOriginal) {
        expect(fn () => (new IcatRealMaterialsSeeder)->run())->toThrow(RuntimeException::class, 'Only copies of the ICAT seed receipt remain');
    } else {
        (new IcatRealMaterialsSeeder)->run();
        (new IcatRealMaterialsSeeder)->run();
    }

    expect(OmrTemplateAuthoringDraft::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($draftSnapshot)
        ->and(OmrTemplateAsset::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($assetSnapshot)
        ->and(TestKit::query()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($kitSnapshot)
        ->and(Institution::current()->getRawOriginal())->toBe($institutionSnapshot)
        ->and(Storage::disk('local')->allFiles())->toBe($files);
    foreach (OmrTemplateAsset::query()->where('authoring_draft_id', $copy->id)->get() as $asset) {
        expect(hash('sha256', Storage::disk($asset->disk)->get($asset->path)))->toBe($asset->sha256);
    }
})->with(['original retained' => false, 'only copy remains' => true]);

it('rejects conflicting seed ownership and source policy without changing staff materials', function (string $conflict): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run();
    $draft = OmrTemplateAuthoringDraft::query()->sole();
    $authoring = $draft->authoring_json;
    if ($conflict === 'source kind') {
        $draft->source_kind = OmrTemplateAuthoringDraft::SOURCE_PDF;
    } elseif ($conflict === 'paper policy') {
        $draft->registration_mode = OmrRegistrationMode::FiducialAnchored;
        $draft->qr_mode = OmrQrMode::Signed;
    } else {
        $authoring['import_provenance']['seed'][$conflict] = match ($conflict) {
            'ledger_sha256' => hash('sha256', 'Different recovery ledger.'),
            default => (int) $authoring['import_provenance']['seed'][$conflict] + 1,
        };
        $draft->authoring_json = $authoring;
    }
    $draft->save();
    $snapshot = $draft->fresh()->getRawOriginal();
    $files = Storage::disk('local')->allFiles();
    $assets = $draft->assets()->orderBy('id')->get()->map->getRawOriginal()->all();
    $preparations = TestKitPreparation::query()->get()->map->getRawOriginal()->all();

    expect(fn () => (new IcatRealMaterialsSeeder)->run())->toThrow(RuntimeException::class, 'conflicting ownership, source identity or paper policy');

    expect($draft->fresh()->getRawOriginal())->toBe($snapshot)
        ->and($draft->assets()->orderBy('id')->get()->map->getRawOriginal()->all())->toBe($assets)
        ->and(TestKitPreparation::query()->get()->map->getRawOriginal()->all())->toBe($preparations)
        ->and(Storage::disk('local')->allFiles())->toBe($files)
        ->and(OmrTemplateAuthoringDraft::query()->count())->toBe(1)
        ->and(OmrAnswerSheetTemplate::query()->count())->toBe(1);
})->with(['owner_user_id', 'institution_id', 'template_id', 'ledger_sha256', 'source kind', 'paper policy']);

it('rolls back a successful import and purges its private files when seed receipt auditing fails', function (): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run(array_values(array_filter(DatabaseSeeder::testSeeders(), fn (string $seeder): bool => $seeder !== OmrCanonicalDemoSeeder::class)));
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->sole();
    $originalAudit = app(RecordAuditEvent::class);
    $failingAudit = Mockery::mock(RecordAuditEvent::class)->makePartial();
    $failingAudit->shouldReceive('handle')
        ->with('omr.answer_sheet_seeded', Mockery::type('array'), (string) $actor->id)
        ->once()->andThrow(new RuntimeException('Seed receipt audit unavailable.'));
    $files = Storage::disk('local')->allFiles();
    $auditCount = AuditEvent::query()->count();
    $this->app->instance(RecordAuditEvent::class, $failingAudit);

    try {
        expect(fn () => (new IcatRealMaterialsSeeder)->run())->toThrow(RuntimeException::class, 'Seed receipt audit unavailable.');
    } finally {
        $this->app->instance(RecordAuditEvent::class, $originalAudit);
    }

    assertNoRecoveredIcatMaterialWrites();
    expect(Storage::disk('local')->allFiles())->toBe($files)
        ->and(AuditEvent::query()->count())->toBe($auditCount);

    (new IcatRealMaterialsSeeder)->run();
    expect(OmrTemplateAuthoringDraft::query()->count())->toBe(1)
        ->and(TestKitPreparation::query()->count())->toBe(1);
    foreach (OmrTemplateAsset::query()->get() as $asset) {
        expect(hash('sha256', Storage::disk($asset->disk)->get($asset->path)))->toBe($asset->sha256);
    }
});

it('requires the exact Guidance seed actor instead of falling back to another staff account', function (): void {
    requireRecoveredIcatSeedSources();
    (new DatabaseSeeder)->run(array_values(array_filter(DatabaseSeeder::testSeeders(), fn (string $seeder): bool => $seeder !== OmrCanonicalDemoSeeder::class)));
    User::query()->where('email', 'guidance.counselor@nexiam.test')->sole()->update(['email' => 'different.guidance@nexiam.test']);

    expect(fn () => (new IcatRealMaterialsSeeder)->run())->toThrow(RuntimeException::class);
    assertNoRecoveredIcatMaterialWrites();
});
