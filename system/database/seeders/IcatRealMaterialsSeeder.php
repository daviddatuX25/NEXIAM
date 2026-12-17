<?php

namespace Database\Seeders;

use App\Assessment\Actions\Omr\ImportAnswerSheetBundle;
use App\Assessment\Omr\Canonical\OmrTemplateAssetStore;
use App\Assessment\Omr\OmrQrMode;
use App\Assessment\Omr\OmrRegistrationMode;
use App\Assessment\Support\MaterialOwnerAccess;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Assessment\OmrTemplateAuthoringDraft;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitPreparation;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class IcatRealMaterialsSeeder extends Seeder
{
    public const ARCHIVE_SHA256 = '35bf1fbd5677a31217219ffe8592091493bcc3932d64f152927e9dee6b1870c6';

    public const LEDGER_SHA256 = 'db4c5c9ba7832b8bd60b23c79bf5af936788e2d35db0f8cd749239f3501c3925';

    public const CODE = 'ICAT-AS-2026';

    public const KIT_CODE = 'TK-ICAT-2026';

    public const SEED_TAG = 'icat-as-2026-reviewed-recovery';

    private const ORIGINAL_SHA256 = 'dec8d98522f7aa968735f1071579afdec64a7a8e67253b4123b4cfd18f6318f8';

    /** Fail before the enclosing seed orchestrator creates any foundation rows. */
    public static function validateSources(): void
    {
        $sources = self::sources();
        self::inspectSource($sources['archive_path']);
    }

    public function run(): void
    {
        $sources = self::sources();
        self::inspectSource($sources['archive_path']);
        $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
        $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $access = app(MaterialOwnerAccess::class);
        $newDraft = null;

        try {
            // One attempt: database retries must not replay filesystem materialization.
            DB::transaction(function () use ($sources, $institution, $actor, $access, &$newDraft): void {
                if (DB::connection()->getDriverName() === 'sqlite') {
                    // SQLite has no row locks: reserve its writer before reading the seed receipt.
                    $locked = Institution::query()->whereKey($institution->id)->toBase()->update(['id' => $institution->id]);
                    if ($locked !== 1) {
                        throw new RuntimeException('The ICAT seed institution no longer exists.');
                    }
                } else {
                    // Serialize seeders without blocking FK KEY SHARE locks held by staff copies.
                    Institution::query()->whereKey($institution->id)
                        ->lock(DB::connection()->getDriverName() === 'pgsql' ? 'for no key update' : true)
                        ->firstOrFail();
                }
                foreach ([CapabilityCatalog::GUIDANCE_SCORING_OMR, CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG] as $capability) {
                    if ($access->institutionId($actor, $capability) !== (int) $institution->id) {
                        throw new RuntimeException('The ICAT seed requires the known Guidance actor in the seed institution.');
                    }
                }

                $draft = $this->existingSeed($institution, $actor);
                if ($draft === null) {
                    $newDraft = $this->importSnapshot($sources['archive_path'], $actor);
                    $authoring = (array) $newDraft->authoring_json;
                    $authoring['import_provenance']['seed'] = [
                        'tag' => self::SEED_TAG,
                        'archive_sha256' => self::ARCHIVE_SHA256,
                        'ledger_sha256' => self::LEDGER_SHA256,
                        'draft_id' => (int) $newDraft->id,
                        'template_id' => (int) $newDraft->template_id,
                        'institution_id' => (int) $institution->id,
                        'owner_user_id' => (int) $actor->id,
                    ];
                    $ledger = $sources['ledger'];
                    $authoring['import_provenance']['recovery_provenance'] = [
                        'original_archive_sha256' => self::ORIGINAL_SHA256,
                        'replacement_archive_sha256' => self::ARCHIVE_SHA256,
                        'recovery_ledger_sha256' => self::LEDGER_SHA256,
                        'original_unchanged' => $ledger['original_unchanged'],
                        'native_mirrors_and_uncorrupted_values_agree' => $ledger['native_mirrors_and_uncorrupted_values_agree'] ?? false,
                        'uncorrupted_mapping_disagreements' => $ledger['uncorrupted_mapping_disagreements'] ?? [],
                        'repaired_non_asset_scalars' => $ledger['repaired_non_asset_scalars'] ?? [],
                        'raw_input_reconstruction_limit' => $ledger['raw_input_reconstruction_limit'] ?? [],
                        'limits' => $ledger['limits'] ?? '',
                    ];
                    $newDraft->update(['authoring_json' => $authoring]);
                    app(RecordAuditEvent::class)->handle('omr.answer_sheet_seeded', [
                        'institution_id' => (int) $institution->id,
                        'draft_id' => (int) $newDraft->id,
                        'template_id' => (int) $newDraft->template_id,
                        'seed_tag' => self::SEED_TAG,
                        'archive_sha256' => self::ARCHIVE_SHA256,
                        'ledger_sha256' => self::LEDGER_SHA256,
                    ], (string) $actor->id);
                }

                $this->ensureBlankKit($institution, $actor);
            });
        } catch (Throwable $exception) {
            // The importer cleans its own failures; also clean a successful import
            // when a later provenance/audit/Kit write rolls back this outer unit.
            if ($newDraft !== null) {
                app(OmrTemplateAssetStore::class)->purgeDraftStorage($newDraft);
            }

            throw $exception;
        }
    }

    /** @return array{archive_path: string, ledger: array<string, mixed>} */
    private static function sources(): array
    {
        $archivePath = (string) config('seed.icat_answer_sheet.archive_path');
        $ledgerPath = (string) config('seed.icat_answer_sheet.ledger_path');
        foreach ([[$archivePath, self::ARCHIVE_SHA256], [$ledgerPath, self::LEDGER_SHA256]] as [$path, $expectedHash]) {
            if ($path === '' || ! is_file($path) || ! is_readable($path)) {
                throw new RuntimeException('The recovered ICAT Answer Sheet seed source is missing or unreadable. Provision the private archive and recovery ledger or set SEED_ICAT_ANSWER_SHEET_ARCHIVE / SEED_ICAT_ANSWER_SHEET_LEDGER.');
            }
            $actualHash = hash_file('sha256', $path);
            if (! is_string($actualHash) || ! hash_equals($expectedHash, $actualHash)) {
                throw new RuntimeException('The ICAT Answer Sheet seed requires the exact reviewed recovered archive and matching recovery ledger; a seed source checksum does not match.');
            }
        }

        $ledgerBytes = file_get_contents($ledgerPath);
        if (! is_string($ledgerBytes) || ! hash_equals(self::LEDGER_SHA256, hash('sha256', $ledgerBytes))) {
            throw new RuntimeException('The ICAT recovery ledger changed while it was being read.');
        }
        $ledger = json_decode($ledgerBytes, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($ledger)
            || ($ledger['original_zip_sha256'] ?? null) !== self::ORIGINAL_SHA256
            || ($ledger['recovered_zip_sha256'] ?? null) !== self::ARCHIVE_SHA256
            || ($ledger['original_unchanged'] ?? null) !== true) {
            throw new RuntimeException('The ICAT recovery ledger does not attest the protected original and reviewed recovered archive.');
        }

        return ['archive_path' => $archivePath, 'ledger' => $ledger];
    }

    private static function inspectSource(string $archivePath): void
    {
        $inspection = app(ImportAnswerSheetBundle::class)->inspect($archivePath);
        $summary = $inspection['summary'];
        $manifest = $inspection['manifest'];
        if (($summary['code'] ?? null) !== self::CODE
            || ($summary['page_count'] ?? null) !== 2
            || ($summary['recognition_guide_count'] ?? null) !== 190
            || ($summary['asset_count'] ?? null) !== 14
            || ($manifest['source_kind'] ?? null) !== OmrTemplateAuthoringDraft::SOURCE_IMAGE
            || ($manifest['registration_mode'] ?? null) !== OmrRegistrationMode::DocumentBound->value
            || ($manifest['qr_mode'] ?? null) !== OmrQrMode::Disabled->value) {
            throw new RuntimeException('The reviewed ICAT seed must retain its two uploaded source pages, 190 recognition guides, 14 draft assets, document-bound registration and disabled QR policy.');
        }
    }

    private function existingSeed(Institution $institution, User $actor): ?OmrTemplateAuthoringDraft
    {
        $candidates = OmrTemplateAuthoringDraft::query()
            ->where('institution_id', $institution->id)
            ->where('authoring_json->import_provenance->seed->tag', self::SEED_TAG)
            ->lockForUpdate()
            ->get();
        $result = null;
        foreach ($candidates as $draft) {
            $provenance = (array) $draft->authoring_json['import_provenance'];
            $seed = (array) $provenance['seed'];
            // Staff copies retain source provenance, but are not the seed receipt.
            if ((int) ($seed['draft_id'] ?? 0) !== (int) $draft->id) {
                continue;
            }
            if ($result !== null
                || ($seed['archive_sha256'] ?? null) !== self::ARCHIVE_SHA256
                || ($seed['ledger_sha256'] ?? null) !== self::LEDGER_SHA256
                || (int) ($seed['institution_id'] ?? 0) !== (int) $institution->id
                || (int) ($seed['owner_user_id'] ?? 0) !== (int) $actor->id
                || (int) ($seed['template_id'] ?? 0) !== (int) $draft->template_id
                || ($provenance['original_code'] ?? null) !== self::CODE
                || (int) $draft->owner_user_id !== (int) $actor->id
                || ! $draft->is_synthetic
                || $draft->source_kind !== OmrTemplateAuthoringDraft::SOURCE_IMAGE
                || $draft->registration_mode !== OmrRegistrationMode::DocumentBound
                || $draft->qr_mode !== OmrQrMode::Disabled
                || $draft->template === null
                || (int) $draft->template->institution_id !== (int) $institution->id
                || ! $draft->template->is_synthetic) {
                throw new RuntimeException('The existing ICAT seed receipt has conflicting ownership, source identity or paper policy; no existing material was changed.');
            }
            $result = $draft;
        }
        if ($result === null && $candidates->isNotEmpty()) {
            throw new RuntimeException('Only copies of the ICAT seed receipt remain. Resolve the original seeded draft explicitly before seeding again.');
        }

        return $result;
    }

    private function importSnapshot(string $archivePath, User $actor): OmrTemplateAuthoringDraft
    {
        $snapshot = tmpfile();
        $source = fopen($archivePath, 'rb');
        if ($snapshot === false || $source === false) {
            if (is_resource($snapshot)) {
                fclose($snapshot);
            }
            if (is_resource($source)) {
                fclose($source);
            }
            throw new RuntimeException('The recovered ICAT archive could not be opened for private import.');
        }

        try {
            if (stream_copy_to_stream($source, $snapshot) === false || ! fflush($snapshot)) {
                throw new RuntimeException('The recovered ICAT archive could not be staged for private import.');
            }
            $snapshotPath = stream_get_meta_data($snapshot)['uri'];
            $hash = hash_file('sha256', $snapshotPath);
            if (! is_string($hash) || ! hash_equals(self::ARCHIVE_SHA256, $hash)) {
                throw new RuntimeException('The recovered ICAT archive changed before import; no material was created.');
            }

            return app(ImportAnswerSheetBundle::class)->handle($snapshotPath, $actor);
        } finally {
            fclose($source);
            fclose($snapshot);
        }
    }

    private function ensureBlankKit(Institution $institution, User $actor): void
    {
        if (TestKit::query()->where('institution_id', $institution->id)->where('code', self::KIT_CODE)->exists()) {
            return;
        }

        $kit = TestKit::query()->create([
            'public_id' => (string) Str::uuid(),
            'institution_id' => (int) $institution->id,
            'code' => self::KIT_CODE,
            'name' => 'ICAT 2026 Test Kit',
            'is_synthetic' => true,
            'created_by_user_id' => (int) $actor->id,
        ]);
        $preparation = TestKitPreparation::query()->create([
            'test_kit_id' => (int) $kit->id,
            'state' => TestKitPreparation::STATE_PREPARING,
            'revision' => 1,
            'created_by_user_id' => (int) $actor->id,
            'updated_by_user_id' => (int) $actor->id,
        ]);
        app(RecordAuditEvent::class)->handle('assessment.test_kit.preparation_created', [
            'test_kit_id' => (int) $kit->id,
            'preparation_id' => (int) $preparation->id,
            'preparation_revision' => (int) $preparation->revision,
        ], (string) $actor->id);
    }
}
