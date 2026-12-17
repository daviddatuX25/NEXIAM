<?php

use App\Assessment\Actions\Omr\ImportAnswerSheetBundle;
use App\Assessment\Omr\Canonical\OmrBundlePackage;
use App\Assessment\Omr\Canonical\OmrTemplateAssetStore;
use App\Assessment\Omr\OmrQrMode;
use App\Assessment\Omr\OmrRegistrationMode;
use App\Authorization\CapabilityCatalog;
use App\Models\Assessment\OmrAnswerSheetTemplate;
use App\Models\Assessment\OmrAnswerSheetTemplateVersion;
use App\Models\Assessment\OmrTemplateAsset;
use App\Models\Assessment\OmrTemplateAuthoringDraft;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seedE2Foundation();
    $this->actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    Permission::findOrCreate(CapabilityCatalog::GUIDANCE_SCORING_OMR, 'web');
    $this->actor->givePermissionTo(CapabilityCatalog::GUIDANCE_SCORING_OMR);
    config(['omr.canonical.storage.disk' => 'local']);
    Storage::fake('local');
});

function createImportSafetyArchive(string $code): string
{
    $files = [
        'authoring.json' => json_encode([
            'pages' => [['page_no' => 1, 'asset_id' => 'logical:draft_asset_1']],
        ], JSON_THROW_ON_ERROR),
        'assets/source.bin' => 'Isolated source document bytes.',
        'assets/evidence.bin' => 'Isolated retained review evidence.',
    ];
    $assets = [];
    foreach (['assets/source.bin' => OmrTemplateAsset::KIND_SOURCE, 'assets/evidence.bin' => OmrTemplateAsset::KIND_EVIDENCE] as $path => $kind) {
        $assets[] = [
            'old_id' => count($assets) + 1,
            'zip_path' => $path,
            'kind' => $kind,
            'mime' => 'application/octet-stream',
            'page_no' => 1,
            'sha256' => hash('sha256', $files[$path]),
        ];
    }

    return app(OmrBundlePackage::class)->createArchive($files, [
        'template' => ['code' => $code, 'display_name' => 'Isolated import safety sheet'],
        'source_kind' => OmrTemplateAuthoringDraft::SOURCE_IMAGE,
        'registration_mode' => OmrRegistrationMode::DocumentBound->value,
        'qr_mode' => OmrQrMode::Disabled->value,
        'requested_page_count' => 1,
        'source_provenance' => ['is_draft' => true],
        'draft_assets' => $assets,
    ]);
}

function createImportSafetyDraft(User $actor, string $code): OmrTemplateAuthoringDraft
{
    return OmrTemplateAuthoringDraft::query()->create([
        'institution_id' => Institution::current()->id,
        'is_synthetic' => true,
        'owner_user_id' => $actor->id,
        'code' => $code,
        'name' => 'Staff-owned draft without a template family',
        'source_kind' => OmrTemplateAuthoringDraft::SOURCE_IMAGE,
        'registration_mode' => OmrRegistrationMode::DocumentBound,
        'qr_mode' => OmrQrMode::Disabled,
        'authoring_json' => ['staff_note' => 'Preserve this unrelated draft.'],
    ]);
}

test('bundle materialization works under the unguarded Artisan seeder caller without unsupported template columns', function (): void {
    $archive = createImportSafetyArchive('UNGUARDED-IMPORT');

    try {
        $draft = Model::unguarded(fn (): OmrTemplateAuthoringDraft => app(ImportAnswerSheetBundle::class)->handle($archive, $this->actor));

        expect($draft->code)->toBe('UNGUARDED-IMPORT')
            ->and($draft->template->code)->toBe($draft->code)
            ->and($draft->template->is_synthetic)->toBeTrue()
            ->and($draft->owner_user_id)->toBe($this->actor->id)
            ->and($draft->stage)->toBe(OmrTemplateAuthoringDraft::STAGE_DRAFT)
            ->and($draft->compiled_version_id)->toBeNull()
            ->and($draft->test_instrument_version_id)->toBeNull()
            ->and($draft->assets()->count())->toBe(2);
        foreach ($draft->assets as $asset) {
            expect(hash('sha256', Storage::disk($asset->disk)->get($asset->path)))->toBe($asset->sha256);
        }
        expect($draft->assets()->findOrFail($draft->authoring_json['pages'][0]['asset_id'])->kind)
            ->toBe(OmrTemplateAsset::KIND_SOURCE);
    } finally {
        @unlink($archive);
    }
});

test('import allocates around draft-only and mixed family suffix collisions without adopting staff drafts', function (int $occupiedSuffixes, string $expectedCode): void {
    $code = 'DRAFT-COLLISION';
    $drafts = [createImportSafetyDraft($this->actor, $code)];
    if ($occupiedSuffixes >= 1) {
        $drafts[] = createImportSafetyDraft($this->actor, $code.'-IMPORT');
    }
    if ($occupiedSuffixes >= 2) {
        OmrAnswerSheetTemplate::query()->create([
            'institution_id' => Institution::current()->id,
            'is_synthetic' => false,
            'code' => $code.'-IMPORT-2',
            'name' => 'Existing unrelated family',
        ]);
        $drafts[] = createImportSafetyDraft($this->actor, $code.'-IMPORT-3');
    }
    $snapshots = collect($drafts)->mapWithKeys(fn (OmrTemplateAuthoringDraft $draft): array => [$draft->id => $draft->fresh()->getRawOriginal()]);
    $archive = createImportSafetyArchive($code);

    try {
        $imported = Model::unguarded(fn (): OmrTemplateAuthoringDraft => app(ImportAnswerSheetBundle::class)->handle($archive, $this->actor));

        expect($imported->code)->toBe($expectedCode)
            ->and($imported->template->code)->toBe($expectedCode)
            ->and($imported->authoring_json['import_provenance']['original_code'])->toBe($code);
        foreach ($drafts as $draft) {
            expect($draft->fresh()->getRawOriginal())->toBe($snapshots[$draft->id])
                ->and($draft->fresh()->template_id)->toBeNull()
                ->and($imported->id)->not->toBe($draft->id);
        }
    } finally {
        @unlink($archive);
    }
})->with([
    'original code held only by draft' => [0, 'DRAFT-COLLISION-IMPORT'],
    'draft-only first suffix' => [1, 'DRAFT-COLLISION-IMPORT-2'],
    'family and draft numbered suffixes' => [2, 'DRAFT-COLLISION-IMPORT-4'],
]);

test('false storage writes abort unguarded import and roll back catalog rows and partial draft files', function (int $failedWrite): void {
    $archive = createImportSafetyArchive('WRITE-FAILURE');
    $disk = Storage::disk('local');
    $disk->put('retained/staff.bin', 'Do not remove unrelated staff assets.');
    $beforeTemplates = OmrAnswerSheetTemplate::query()->count();
    $beforeDrafts = OmrTemplateAuthoringDraft::query()->count();
    $beforeAssets = OmrTemplateAsset::query()->count();
    $paths = [];
    $proxy = Mockery::mock($disk);
    $proxy->shouldReceive('put')->times($failedWrite)->andReturnUsing(function (string $path, string $bytes) use ($disk, $failedWrite, &$paths): bool {
        $paths[] = $path;

        return count($paths) === $failedWrite ? false : $disk->put($path, $bytes);
    });
    Storage::shouldReceive('disk')->with('local')->andReturn($proxy);

    try {
        expect(fn () => Model::unguarded(fn () => app(ImportAnswerSheetBundle::class)->handle($archive, $this->actor)))
            ->toThrow(RuntimeException::class, 'asset_write_failed');

        expect(OmrAnswerSheetTemplate::query()->count())->toBe($beforeTemplates)
            ->and(OmrTemplateAuthoringDraft::query()->count())->toBe($beforeDrafts)
            ->and(OmrTemplateAsset::query()->count())->toBe($beforeAssets)
            ->and($disk->allFiles())->toBe(['retained/staff.bin']);
        foreach ($paths as $path) {
            expect($disk->exists($path))->toBeFalse();
        }
    } finally {
        @unlink($archive);
    }
})->with(['first asset' => [1], 'after one successful asset write' => [2]]);

test('draft asset deduplication repairs the catalog path rather than a newly generated role path', function (): void {
    $draft = createImportSafetyDraft($this->actor, 'DEDUP-PATH');
    $store = app(OmrTemplateAssetStore::class);
    $asset = $store->putDraftAsset($draft, OmrTemplateAsset::KIND_EVIDENCE, 'Same evidence bytes.', 'application/octet-stream', 1, ['role' => 'original']);
    $disk = Storage::disk('local');
    $disk->delete($asset->path);

    $reused = $store->putDraftAsset($draft, OmrTemplateAsset::KIND_EVIDENCE, 'Same evidence bytes.', 'application/octet-stream', 1, ['role' => 'reviewed']);

    expect($reused->id)->toBe($asset->id)
        ->and($reused->path)->toBe($asset->path)
        ->and($disk->get($asset->path))->toBe('Same evidence bytes.')
        ->and($disk->allFiles())->toBe([$asset->path])
        ->and($draft->assets()->count())->toBe(1);
});

test('false storage writes cannot return an existing deduplicated asset or mutate its metadata', function (): void {
    $draft = createImportSafetyDraft($this->actor, 'DEDUP-FAILURE');
    $store = app(OmrTemplateAssetStore::class);
    $asset = $store->putDraftAsset($draft, OmrTemplateAsset::KIND_EVIDENCE, 'Retained bytes.', 'application/octet-stream', 1, ['role' => 'original']);
    $snapshot = $asset->fresh()->getRawOriginal();
    $disk = Storage::disk('local');
    $disk->delete($asset->path);
    $proxy = Mockery::mock($disk);
    $proxy->shouldReceive('put')->once()->with($asset->path, 'Retained bytes.')->andReturnFalse();
    Storage::shouldReceive('disk')->with('local')->andReturn($proxy);

    expect(fn () => $store->putDraftAsset($draft, OmrTemplateAsset::KIND_EVIDENCE, 'Retained bytes.', 'application/octet-stream', 1, ['role' => 'reviewed']))
        ->toThrow(RuntimeException::class, 'asset_write_failed');
    expect($asset->fresh()->getRawOriginal())->toBe($snapshot)
        ->and($draft->assets()->count())->toBe(1)
        ->and($disk->allFiles())->toBe([]);
});

test('version asset writes and pinning fail before publishing catalog rows when storage returns false', function (string $operation): void {
    $draft = createImportSafetyDraft($this->actor, 'VERSION-WRITE-FAILURE');
    $store = app(OmrTemplateAssetStore::class);
    $asset = $store->putDraftAsset($draft, OmrTemplateAsset::KIND_SOURCE, 'Version source bytes.', 'application/octet-stream', 1);
    $version = OmrAnswerSheetTemplateVersion::factory()->create();
    $beforeAssets = OmrTemplateAsset::query()->count();
    $disk = Storage::disk('local');
    $beforeFiles = $disk->allFiles();
    $proxy = Mockery::mock($disk);
    $proxy->shouldReceive('put')->once()->andReturnFalse();
    Storage::shouldReceive('disk')->with('local')->andReturn($proxy);

    expect(fn () => $operation === 'pin'
        ? $store->pinToVersion($asset, $version)
        : $store->putVersionAsset($version, OmrTemplateAsset::KIND_EVIDENCE, 'Version evidence.', 'application/octet-stream', 1))
        ->toThrow(RuntimeException::class, 'asset_write_failed');
    expect(OmrTemplateAsset::query()->count())->toBe($beforeAssets)
        ->and($disk->allFiles())->toBe($beforeFiles);
})->with(['pin', 'new version asset']);
