<?php

use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptDocumentVerification;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionDocumentStageReceipt;
use App\Models\Admission\AdmissionDocumentSubmissionPreviewDerivative;
use App\Models\Admission\AdmissionDocumentSubmissionRevision;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use App\Support\Media\ManagedAssetLocalFilesystem;
use App\Support\Media\ManagedAssetStore;
use App\Support\Media\PreservationCustodyLedger;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FakeClamAvServer;

beforeEach(function (): void {
    Storage::fake('local');
    $this->clamAv = FakeClamAvServer::start();

    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.disk' => 'local',
        'document_storage.root' => 'document-upload-custody-test',
        'document_storage.max_file_bytes' => 5 * 1024 * 1024,
        'document_storage.capacity_measurement_max_age_seconds' => 3600,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.clamav.host' => '127.0.0.1',
        'document_storage.clamav.port' => $this->clamAv->port,
        'document_storage.custody.enabled' => true,
        'document_storage.custody.runtime_identity' => 'document-upload-custody-'.Str::uuid(),
        'document_storage.custody.expected_entry_count' => 11,
        'document_storage.custody.expected_byte_size' => 17_548,
        'document_storage.custody.operator_identity' => 'synthetic-upload-operator',
        'document_storage.custody.approver_identity' => 'synthetic-upload-approver',
        'document_storage.custody.approval_reference' => 'synthetic-upload-approval',
        'document_storage.custody.quiescence_reference' => 'synthetic-upload-quiescence',
        'document_storage.custody.authorization_expires_at' => now()->addHour()->toIso8601String(),
    ]);
});

afterEach(function (): void {
    $this->clamAv?->stop();
});

test('synthetic Apply upload binds, stays owner-private, and replacement preserves its predecessor', function (): void {
    seedE2Foundation();
    (new PublicIntakeConsentDemoSeeder)->run();

    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $privacy = PublicPolicy::designatedIntake((int) $institution->getKey())
        ?? throw new RuntimeException('The synthetic intake privacy policy is required.');
    $privacyRevision = $privacy->publishedRevision
        ?? throw new RuntimeException('The synthetic intake privacy policy must be published.');

    $requirement = IntakeRequirement::query()->create([
        'institution_id' => $institution->getKey(),
        'code' => 'CUSTODY-'.strtoupper(substr(hash('sha256', (string) Str::uuid()), 0, 10)),
        'label' => 'Synthetic supporting document',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => false,
        'is_active' => true,
        'sort_order' => 10,
        'version' => 1,
    ]);
    $policy = IntakeRequirementPolicy::query()->create([
        'intake_requirement_id' => $requirement->getKey(),
        'revision' => 1,
        'predecessor_policy_id' => null,
        'root_version' => 1,
        'label' => $requirement->label,
        'details_plain_text' => 'Synthetic fixture only.',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => false,
        'is_active' => true,
        'sort_order' => 10,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => true,
        'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
        'sample_revision_id' => null,
        'created_by_user_id' => null,
        'created_at' => now(),
    ]);
    $requirement->forceFill(['current_policy_id' => $policy->getKey()])->save();

    $this->withCredentials();
    $sessionCookieName = config('session.cookie');
    $retainSessionCookie = function ($response) use ($sessionCookieName): void {
        $sessionCookie = $response->getCookie($sessionCookieName);
        if ($sessionCookie !== null) {
            $this->withCookie($sessionCookieName, $sessionCookie->getValue());
        }
    };
    $facts = [
        'applicant_type' => 'new',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
    ];
    $requirementsResponse = $this->postJson(route('apply.documents.requirements'), [
        ...$facts,
        'academic_cycle_id' => $cycle->getKey(),
        'application_window_id' => $window->getKey(),
    ])->assertOk()->assertJsonFragment(['requirement_id' => $requirement->getKey()]);
    $retainSessionCookie($requirementsResponse);

    $draftResponse = $this->postJson(route('apply.documents.draft'), [
        'academic_cycle_id' => $cycle->getKey(),
        'application_window_id' => $window->getKey(),
        'public_policy_id' => $privacy->getKey(),
        'public_policy_revision_id' => $privacyRevision->getKey(),
        'public_policy_revision_digest' => $privacyRevision->contentDigest(),
        'terms_accepted' => true,
    ])->assertOk();
    $retainSessionCookie($draftResponse);
    $draft = $draftResponse->json();

    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $storageRoot = (string) config('document_storage.root');
    $filesystem->rootPath();
    $syntheticEntries = [];
    foreach ([...array_fill(0, 10, 1595), 1598] as $index => $byteSize) {
        $assetId = (string) Str::uuid();
        $revisionId = (string) Str::uuid();
        $locator = "objects/{$assetId}/{$revisionId}.bin";
        Storage::disk('local')->put($storageRoot.'/'.$locator, str_repeat(chr(65 + $index), $byteSize));
        $metadata = $filesystem->objectMetadata($locator);
        $syntheticEntries[] = [
            'entry_key' => 'upload-custody-'.$index,
            'locator' => $locator,
            'byte_size' => $metadata['byte_size'],
            'mtime' => $metadata['mtime'],
            'provenance_references' => ['synthetic-upload-fixture:'.$index],
        ];
    }
    $custodyManifest = [
        'version' => 1,
        'runtime_identity' => (string) config('document_storage.custody.runtime_identity'),
        'root_identity' => $filesystem->rootIdentity(),
        'manifest_id' => 'synthetic-upload-custody-'.Str::uuid(),
        'system_custodian' => 'synthetic-upload-system-custodian',
        'allocation_key' => 'system',
        'entries' => $syntheticEntries,
    ];
    $custodyManifestContents = json_encode($custodyManifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    config(['document_storage.custody.approved_manifest_sha256' => hash('sha256', $custodyManifestContents)]);

    $stageUpload = function (UploadedFile $file, string $operationId) use ($draft, $facts, $privacy, $privacyRevision, $policy, $requirement, $retainSessionCookie) {
        $response = $this->post(route('apply.documents.stage'), [
            'document_draft_id' => $draft['draft_id'],
            'operation_id' => $operationId,
            'requirement_id' => $requirement->getKey(),
            'expected_policy_revision' => $policy->revision,
            ...$facts,
            'public_policy_id' => $privacy->getKey(),
            'public_policy_revision_id' => $privacyRevision->getKey(),
            'public_policy_revision_digest' => $privacyRevision->contentDigest(),
            'file' => $file,
        ]);
        $retainSessionCookie($response);

        return $response;
    };
    $firstFile = UploadedFile::fake()->image('synthetic-original.png', 240, 240);
    $firstHash = hash_file('sha256', $firstFile->getRealPath());
    $blockedStage = $stageUpload($firstFile, (string) Str::uuid())
        ->assertOk()->assertJsonPath('status', 'failed')->json();
    $blockedReceipt = AdmissionDocumentStageReceipt::query()
        ->where('handle', $blockedStage['handle'])->sole();
    $store = app(ManagedAssetStore::class);
    expect($store->reconcile()['state'])->toBe('partial')
        ->and($blockedReceipt->status)->toBe('failed')
        ->and($blockedReceipt->is_selected)->toBeFalse()
        ->and(DB::table('managed_asset_revisions')->whereIn('object_path', array_column($syntheticEntries, 'locator'))->count())->toBe(0)
        ->and(DB::table('managed_asset_allocations')->whereIn('object_path', array_column($syntheticEntries, 'locator'))->count())->toBe(0);

    $registration = app(PreservationCustodyLedger::class)->register(
        $custodyManifestContents,
        'synthetic-upload-registration-'.Str::uuid(),
        'synthetic-upload-operator',
        'synthetic-upload-approver',
        'synthetic-upload-approval',
        'synthetic-upload-quiescence',
    );
    expect($registration['state'])->toBe('registered')
        ->and($registration['entry_count'])->toBe(11)
        ->and($registration['observed_bytes'])->toBe(17_548)
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(17_548)
        ->and($store->reconcile()['state'])->toBe('complete');

    $stage = $stageUpload($firstFile, (string) Str::uuid())
        ->assertOk()->assertJsonPath('status', 'available')->json();
    $selectedReceipt = AdmissionDocumentStageReceipt::query()
        ->where('handle', $stage['handle'])->sole();
    expect($selectedReceipt->status)->toBe('staged')
        ->and($selectedReceipt->is_selected)->toBeTrue()
        ->and($store->capacitySummary()['preservation_custody_bytes'])->toBe(17_548);

    $submitResponse = $this->post(route('apply.submit'), documentUploadCustodySubmitPayload(
        $cycle,
        $window,
        $privacy,
        $privacyRevision,
        'Custody Owner',
        $draft['draft_id'],
        $draft['app_operation_id'],
        [[
            'handle' => $stage['handle'],
            'requirement_id' => $requirement->getKey(),
            'expected_policy_revision' => $policy->revision,
        ]],
    ))->assertRedirect(route('apply.confirmation'))
        ->assertSessionHas('access_key');

    $attempt = AdmissionAttempt::query()
        ->where('reference_code', session('confirmation_reference_code'))
        ->firstOrFail();
    $accessKey = (string) session('access_key');
    $set = AdmissionAttemptRequirementSet::query()
        ->where('admission_attempt_id', $attempt->getKey())
        ->where('is_current', true)
        ->sole();
    $item = AdmissionAttemptRequirementItem::query()
        ->where('requirement_set_id', $set->getKey())
        ->where('intake_requirement_id', $requirement->getKey())
        ->sole();
    $firstSubmission = AdmissionDocumentSubmissionRevision::query()
        ->where('admission_attempt_id', $attempt->getKey())
        ->sole();

    expect($firstSubmission->checksum)->toBe($firstHash)
        ->and($firstSubmission->requirement_item_id)->toBe($item->getKey())
        ->and(AdmissionAttemptDocumentVerification::query()
            ->where('admission_attempt_id', $attempt->getKey())->exists())->toBeFalse();

    $this->post(route('applicant.login.store'), [
        'access_key' => $accessKey,
        'birthdate' => '2001-01-01',
    ])->assertRedirect(route('applicant.portal'));
    $this->get(route('applicant.application', ['attempt' => $attempt->getKey()]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Applicant/MyApplication')
            ->where('document_checklist.digital_submissions', fn (Collection $submissions): bool => $submissions->contains(
                fn (array $submission): bool => $submission['requirement_id'] === $requirement->getKey()
                    && ($submission['current_submission']['id'] ?? null) === $firstSubmission->getKey(),
            )));

    $originalResponse = $this->get(route('applicant.document-submissions.download', [
        'attempt' => $attempt->getKey(),
        'submission' => $firstSubmission->getKey(),
    ]))->assertOk()->assertHeader('Content-Type', 'image/png');
    expect(hash('sha256', $originalResponse->streamedContent()))->toBe($firstHash);

    $preview = $this->get(route('applicant.document-submissions.preview', [
        'attempt' => $attempt->getKey(),
        'submission' => $firstSubmission->getKey(),
        'page' => 1,
    ]))->assertOk()->assertHeader('Content-Type', 'image/png');
    $previewDerivative = AdmissionDocumentSubmissionPreviewDerivative::query()
        ->where('submission_revision_id', $firstSubmission->getKey())
        ->where('page', 1)
        ->sole();
    $previewObjectPath = DB::table('managed_asset_revisions')
        ->where('revision_id', $previewDerivative->managed_asset_revision_id)
        ->value('object_path');
    $previewPath = Storage::disk('local')->path($storageRoot.'/'.$previewObjectPath);
    $previewImage = getimagesize($previewPath);
    $previewContents = $preview->streamedContent();
    expect($previewImage)->not->toBeFalse()
        ->and($previewImage[2])->toBe(IMAGETYPE_PNG)
        ->and($previewImage[0])->toBeGreaterThan(0)
        ->and($previewImage[1])->toBeGreaterThan(0)
        ->and(hash_file('sha256', $previewPath))->toBe($previewDerivative->checksum)
        ->and(filesize($previewPath))->toBe($previewDerivative->byte_size)
        ->and(hash('sha256', $previewContents))->toBe($previewDerivative->checksum);

    $replacementFile = UploadedFile::fake()->image('synthetic-replacement.png', 260, 240);
    $replacementHash = hash_file('sha256', $replacementFile->getRealPath());
    $replacement = $this->post(route('applicant.document-submissions.store', ['attempt' => $attempt->getKey()]), [
        'operation_id' => (string) Str::uuid(),
        'requirement_id' => $requirement->getKey(),
        'expected_policy_revision' => $policy->revision,
        'expected_attempt_version' => $attempt->fresh()->version,
        'set_id' => $set->getKey(),
        'item_id' => $item->getKey(),
        'predecessor_submission_id' => $firstSubmission->getKey(),
        'file' => $replacementFile,
    ])->assertOk()->assertJsonPath('status', 'attached')->json();

    $replacementSubmission = AdmissionDocumentSubmissionRevision::query()->findOrFail($replacement['submission_id']);
    expect($replacementSubmission->checksum)->toBe($replacementHash)
        ->and($replacementSubmission->predecessor_revision_id)->toBe($firstSubmission->getKey())
        ->and($firstSubmission->fresh()->checksum)->toBe($firstHash)
        ->and(AdmissionDocumentSubmissionRevision::query()
            ->where('admission_attempt_id', $attempt->getKey())->count())->toBe(2)
        ->and(AdmissionAttemptDocumentVerification::query()
            ->where('admission_attempt_id', $attempt->getKey())->exists())->toBeFalse();

    $managedBytes = (int) DB::table('managed_asset_allocations')
        ->whereIn('allocation_state', ['present', 'uncertain'])
        ->sum('charged_bytes');
    $capacity = $store->capacitySummary();
    $custodyAfterReplacement = app(PreservationCustodyLedger::class);
    expect($capacity['preservation_custody_bytes'])->toBe(17_548)
        ->and($capacity['committed_bytes'])->toBe(17_548 + $managedBytes)
        ->and($custodyAfterReplacement->chargedBytes())->toBe(17_548)
        ->and($custodyAfterReplacement->currentCustodyIsValid())->toBeTrue()
        ->and(DB::table('storage_preservation_custody_entries')->count())->toBe(11)
        ->and(DB::table('storage_preservation_custody_audits')->where('event_kind', 'registered')->count())->toBe(1)
        ->and(DB::table('managed_asset_revisions')->whereIn('object_path', array_column($syntheticEntries, 'locator'))->count())->toBe(0)
        ->and(DB::table('managed_asset_allocations')->whereIn('object_path', array_column($syntheticEntries, 'locator'))->count())->toBe(0);
    foreach ($syntheticEntries as $entry) {
        expect($filesystem->objectMetadata($entry['locator']))->toBe([
            'byte_size' => $entry['byte_size'],
            'mtime' => $entry['mtime'],
        ]);
    }

    $foreign = $this->post(route('apply.submit'), documentUploadCustodySubmitPayload(
        $cycle,
        $window,
        $privacy,
        $privacyRevision,
        'Custody Foreign',
        null,
        (string) Str::uuid(),
        [],
    ))->assertRedirect(route('apply.confirmation'));
    $foreignAttempt = AdmissionAttempt::query()
        ->where('reference_code', session('confirmation_reference_code'))
        ->firstOrFail();
    $foreignAccessKey = (string) session('access_key');

    $this->post(route('logout'));
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.22']);
    $this->post(route('applicant.login.store'), [
        'access_key' => $foreignAccessKey,
        'birthdate' => '2001-01-01',
    ])->assertRedirect(route('applicant.portal'));
    $this->get(route('applicant.document-submissions.download', [
        'attempt' => $attempt->getKey(),
        'submission' => $replacementSubmission->getKey(),
    ]))->assertForbidden();
    $this->get(route('applicant.document-submissions.preview', [
        'attempt' => $attempt->getKey(),
        'submission' => $replacementSubmission->getKey(),
        'page' => 1,
    ]))->assertForbidden();
    expect($foreignAttempt->getKey())->not->toBe($attempt->getKey());
});

/**
 * @return array<string, mixed>
 */
function documentUploadCustodySubmitPayload(
    AcademicCycle $cycle,
    ApplicationWindow $window,
    PublicPolicy $privacy,
    PublicPolicyRevision $privacyRevision,
    string $lastName,
    ?string $draftId,
    string $operationId,
    array $documents,
): array {
    return [
        'academic_cycle_id' => $cycle->getKey(),
        'application_window_id' => $window->getKey(),
        'public_policy_id' => $privacy->getKey(),
        'public_policy_revision_id' => $privacyRevision->getKey(),
        'public_policy_revision_digest' => $privacyRevision->contentDigest(),
        'first_name' => 'Synthetic',
        'last_name' => $lastName.' '.substr((string) Str::uuid(), 0, 8),
        'email' => strtolower(str_replace(' ', '.', $lastName)).'.'.Str::uuid().'@example.test',
        'birthdate' => '2001-01-01',
        'sex' => 'female',
        'applicant_type' => 'new',
        'program_preference_1' => 'BSIT',
        'program_preference_2' => 'BA-Psych',
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin, Ilocos Sur',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin, Ilocos Sur',
        'city' => 'Tagudin',
        'province' => 'Ilocos Sur',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'terms_accepted' => true,
        'last_school_enrolled' => 'Synthetic High School',
        'strand' => 'STEM',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
        'document_draft_id' => $draftId,
        'app_operation_id' => $operationId,
        'documents' => $documents,
    ];
}
