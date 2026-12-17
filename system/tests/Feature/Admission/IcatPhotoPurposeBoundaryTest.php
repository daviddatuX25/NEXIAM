<?php

declare(strict_types=1);

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Queries\AdmissionDocumentSurfaceQuery;
use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\AdmissionPhotoPurposeNotice;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionDocumentPhotoPreviewReceipt;
use App\Models\Admission\AdmissionDocumentPhotoSelectionReceipt;
use App\Models\Admission\AdmissionPhotoPurposeAcceptanceReceipt;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use App\Models\User;
use App\Reports\Services\IcatPhotoBindingForAttempt;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FakeClamAvServer;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('sensitive');
    seedE2Foundation();
    $this->clamAv = FakeClamAvServer::start();
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.disk' => 'local',
        'document_storage.root' => 'icat-photo-purpose-boundary',
        'document_storage.max_file_bytes' => 5 * 1024 * 1024,
        'document_storage.min_image_dimension' => 200,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.clamav.host' => '127.0.0.1',
        'document_storage.clamav.port' => $this->clamAv->port,
    ]);
});

afterEach(function (): void {
    $this->clamAv?->stop();
});

function icatPhotoBoundaryNotice(): array
{
    (new PublicIntakeConsentDemoSeeder)->run();
    $policy = PublicPolicy::designatedIntake((int) Institution::current()->getKey());
    if (! $policy instanceof PublicPolicy) {
        throw new RuntimeException('Synthetic intake privacy policy is unavailable.');
    }
    $actorId = (int) ($policy->published_by ?? $policy->created_by);
    $actor = User::query()->findOrFail($actorId);
    $revisionNumber = (int) $policy->revision + 1;
    $content = (string) $policy->content."\n\n".IntakeRequirementPolicy::PHOTO_PURPOSE_NOTICE;
    $revision = PublicPolicyRevision::query()->create([
        'public_policy_id' => $policy->getKey(),
        'revision' => $revisionNumber,
        'institution_id' => $policy->institution_id,
        'publisher_key' => $policy->publisher_key,
        'publisher_label' => $policy->publisher_label,
        'program_id' => $policy->program_id,
        'title' => $policy->title,
        'content' => $content,
        'state' => 'published',
        'kind' => 'privacy',
        'actor_id' => $actorId,
        'actor_name' => (string) $actor->name,
        'reason' => 'Synthetic photo-purpose boundary regression fixture.',
        'created_at' => now(),
    ]);
    $policy->forceFill([
        'revision' => $revisionNumber,
        'published_revision_id' => $revision->getKey(),
        'content' => $content,
        'status' => 'published',
        'published_by' => $actorId,
        'published_at' => now(),
    ])->save();
    $policy->refresh()->load('publishedRevision');
    $requirement = IntakeRequirement::query()->where('institution_id', Institution::current()->getKey())
        ->where('code', 'passport_photos')->with('currentPolicy')->firstOrFail();
    $current = $requirement->currentPolicy;
    $version = (int) $requirement->version + 1;
    $successor = IntakeRequirementPolicy::query()->create([
        'intake_requirement_id' => $requirement->getKey(),
        'revision' => (int) $current->revision + 1,
        'predecessor_policy_id' => $current->getKey(),
        'root_version' => $version,
        'label' => $requirement->label,
        'details_plain_text' => 'Two physical nametagged photos remain required.',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_active' => true,
        'sort_order' => (int) $requirement->sort_order,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => true,
        'include_photo_on_official_form' => true,
        'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
        'sample_revision_id' => $current->sample_revision_id,
        'created_by_user_id' => null,
        'created_at' => now(),
    ]);
    $requirement->forceFill(['version' => $version, 'current_policy_id' => $successor->getKey()])->save();

    return ['policy' => $policy, 'revision' => $revision, 'requirement' => $requirement->fresh()->load('currentPolicy')];
}

function publishNextIcatPhotoPurposeNotice(array $prior): array
{
    $policy = $prior['policy']->fresh();
    $actorId = (int) ($policy->published_by ?? $policy->created_by);
    $actor = User::query()->findOrFail($actorId);
    $revisionNumber = (int) $policy->revision + 1;
    $content = (string) $policy->content."\n\nThis successor notice reconfirms the limited ICAT photo-print purpose.";
    $revision = PublicPolicyRevision::query()->create([
        'public_policy_id' => $policy->getKey(),
        'revision' => $revisionNumber,
        'institution_id' => $policy->institution_id,
        'publisher_key' => $policy->publisher_key,
        'publisher_label' => $policy->publisher_label,
        'program_id' => $policy->program_id,
        'title' => $policy->title,
        'content' => $content,
        'state' => 'published',
        'kind' => 'privacy',
        'actor_id' => $actorId,
        'actor_name' => (string) $actor->name,
        'reason' => 'Synthetic successor notice for ICAT photo acceptance-boundary regression.',
        'created_at' => now(),
    ]);
    $policy->forceFill([
        'revision' => $revisionNumber,
        'published_revision_id' => $revision->getKey(),
        'content' => $content,
        'status' => 'published',
        'published_by' => $actorId,
        'published_at' => now(),
    ])->save();

    return [
        'policy' => $policy->fresh()->load('publishedRevision'),
        'revision' => $revision,
        'requirement' => $prior['requirement']->fresh()->load('currentPolicy'),
    ];
}

function submitIcatPhotoBoundaryApplicant(string $email, string $lastName): array
{
    $institution = Institution::current();
    $policy = PublicPolicy::designatedIntake((int) $institution->getKey());
    if (! $policy instanceof PublicPolicy) {
        throw new RuntimeException('Synthetic intake privacy policy is unavailable.');
    }
    $revision = $policy->publishedRevision;
    if (! $revision instanceof PublicPolicyRevision) {
        throw new RuntimeException('Synthetic intake privacy revision is unavailable.');
    }
    $intake = new AdmissionIntakeData(
        firstName: 'Synthetic',
        lastName: $lastName,
        birthdate: '2001-01-01',
        sex: 'female',
        contactEmail: $email,
        applicantType: 'new',
        citizenship: 'Filipino',
        placeOfBirth: 'Tagudin, Ilocos Sur',
        lastSchoolEnrolled: 'Synthetic Senior High School',
        strand: 'STEM',
        shsCompletionStatus: 'graduated',
        shsSchoolAddress: 'Synthetic School, Tagudin',
        shsCompletionMonth: 3,
        shsCompletionYear: 2025,
        programPreferenceCodes: ['BSIT', 'BA-Psych'],
        termsAccepted: true,
        publicPolicyId: (int) $policy->getKey(),
        publicPolicyRevisionId: (int) $revision->getKey(),
        publicPolicyRevisionDigest: $revision->contentDigest(),
        indigenousPeoplesStatus: 'no',
        pwdStatus: 'no',
        soloParentStatus: 'no',
        fourPsStatus: 'no',
    );

    return app(SubmitAdmissionAttempt::class)->handle(
        $institution,
        AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail(),
        ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail(),
        $intake,
        'test',
    );
}

function acceptIcatPhotoPurposeFor(User $applicant, $attempt, array $notice): int
{
    $current = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
    test()->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])->postJson(route('applicant.document-photos.purpose', $attempt), [
        'operation_id' => (string) Str::uuid(),
        'accepted' => true,
        'public_policy_id' => (int) $notice['policy']->getKey(),
        'public_policy_revision_id' => (int) $notice['revision']->getKey(),
        'public_policy_revision' => (int) $notice['revision']->revision,
        'public_policy_digest' => $notice['revision']->contentDigest(),
        'photo_purpose_version' => $current['purpose_version'],
    ])->assertOk()->assertJsonPath('accepted', true);

    return (int) AdmissionPhotoPurposeAcceptanceReceipt::query()
        ->where('source_kind', 'attempt')
        ->where('admission_attempt_id', $attempt->getKey())
        ->where('public_policy_revision_id', $notice['revision']->getKey())
        ->latest('id')
        ->value('id');
}

function stageIcatPhotoBoundaryUpload($attempt, User $applicant, IntakeRequirement $requirement, int $redChannel = 220): void
{
    $set = AdmissionAttemptRequirementSet::query()->where('admission_attempt_id', $attempt->getKey())
        ->where('is_current', true)->firstOrFail();
    $item = AdmissionAttemptRequirementItem::query()->where('requirement_set_id', $set->getKey())
        ->where('intake_requirement_id', $requirement->getKey())->firstOrFail();
    $path = tempnam(sys_get_temp_dir(), 'icat-photo-boundary-');
    $image = imagecreatetruecolor(320, 240);
    imagefill($image, 0, 0, imagecolorallocate($image, $redChannel, 110, 75));
    imagepng($image, $path);
    imagedestroy($image);
    try {
        $request = Request::create('/applicant/photo-stage', 'POST');
        $request->setLaravelSession(app('session')->driver());
        $request->session()->start();
        $result = app(AdmissionDocumentWorkflow::class)->stageExistingAttemptDocument(
            $attempt,
            $applicant,
            (int) $attempt->version,
            (int) $set->getKey(),
            (int) $item->getKey(),
            (string) Str::uuid(),
            new UploadedFile($path, 'synthetic-photo.png', 'image/png', null, true),
            (int) $requirement->currentPolicy->revision,
            $request,
        );
        if (($result['status'] ?? null) !== 'attached') {
            throw new RuntimeException('Synthetic photo did not become a clean managed upload.');
        }
    } finally {
        @unlink($path);
    }
}

test('older general-purpose acceptance cannot preview the photo and an applicant cannot select another applicants preview', function (): void {
    $notice = icatPhotoBoundaryNotice();
    $firstData = submitIcatPhotoBoundaryApplicant('photo-boundary-one@x.test', 'Photo Boundary One');
    $secondData = submitIcatPhotoBoundaryApplicant('photo-boundary-two@x.test', 'Photo Boundary Two');
    $first = app(AuthenticateApplicantWithAccessKey::class)->handle($firstData['access_token'], '2001-01-01');
    $second = app(AuthenticateApplicantWithAccessKey::class)->handle($secondData['access_token'], '2001-01-01');

    stageIcatPhotoBoundaryUpload($firstData['attempt'], $first, $notice['requirement']);
    stageIcatPhotoBoundaryUpload($secondData['attempt'], $second, $notice['requirement']);

    $this->actingAs($first)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.preview', $firstData['attempt']))->assertConflict();

    acceptIcatPhotoPurposeFor($first, $firstData['attempt'], $notice);
    acceptIcatPhotoPurposeFor($second, $secondData['attempt'], $notice);
    $preview = $this->actingAs($first)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.preview', $firstData['attempt']))
        ->assertOk()->assertJsonStructure(['preview_receipt_id', 'preview_data_url', 'preview_checksum']);

    $this->actingAs($second)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.selection', $secondData['attempt']), [
            'operation_id' => (string) Str::uuid(),
            'selected' => true,
            'preview_receipt_id' => $preview->json('preview_receipt_id'),
        ])->assertNotFound();
});

test('a newer photo-purpose acceptance cannot revive a photo selection from an older notice revision', function (): void {
    $noticeP1 = icatPhotoBoundaryNotice();
    $submitted = submitIcatPhotoBoundaryApplicant('photo-boundary-purpose-revision@x.test', 'Photo Purpose Revision');
    $attempt = $submitted['attempt'];
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    stageIcatPhotoBoundaryUpload($attempt, $applicant, $noticeP1['requirement']);
    $acceptanceP1 = acceptIcatPhotoPurposeFor($applicant, $attempt, $noticeP1);

    $previewP1 = $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.preview', $attempt))
        ->assertOk()->assertJsonStructure(['preview_receipt_id', 'preview_data_url', 'preview_checksum']);
    $selectionResponseP1 = $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.selection', $attempt), [
            'operation_id' => (string) Str::uuid(),
            'selected' => true,
            'preview_receipt_id' => $previewP1->json('preview_receipt_id'),
        ])->assertOk()->assertJsonPath('selected', true);
    $purposeReceiptP1 = AdmissionPhotoPurposeAcceptanceReceipt::query()->findOrFail($acceptanceP1);
    $previewReceiptP1 = AdmissionDocumentPhotoPreviewReceipt::query()->findOrFail($previewP1->json('preview_receipt_id'));
    $selectionReceiptP1 = AdmissionDocumentPhotoSelectionReceipt::query()->findOrFail($selectionResponseP1->json('selection_receipt_id'));
    expect((int) $previewReceiptP1->purpose_acceptance_receipt_id)->toBe($acceptanceP1)
        ->and((int) $selectionReceiptP1->purpose_acceptance_receipt_id)->toBe($acceptanceP1)
        ->and((string) $previewReceiptP1->purpose_acceptance_fingerprint)->toBe((string) $purposeReceiptP1->acceptance_fingerprint)
        ->and((string) $selectionReceiptP1->purpose_acceptance_fingerprint)->toBe((string) $purposeReceiptP1->acceptance_fingerprint);

    $selectedP1 = app(IcatPhotoBindingForAttempt::class)->resolve($attempt->fresh());
    expect($selectedP1['selected'])->toBeTrue()->and($selectedP1['eligible'])->toBeTrue();

    $noticeP2 = publishNextIcatPhotoPurposeNotice($noticeP1);
    $acceptanceP2 = acceptIcatPhotoPurposeFor($applicant, $attempt, $noticeP2);

    $staleP1 = app(IcatPhotoBindingForAttempt::class)->resolve($attempt->fresh());
    expect($staleP1['selected'])->toBeTrue()
        ->and($staleP1['eligible'])->toBeFalse()
        ->and($staleP1['state'])->toBe('selected_context_stale');
    $stalePortalPhoto = collect(app(AdmissionDocumentSurfaceQuery::class)->forAttempt($applicant, $attempt))
        ->firstWhere('requirement_id', (int) $noticeP1['requirement']->getKey());
    expect($stalePortalPhoto['photo_prefill']['selected'])->toBeFalse()
        ->and($stalePortalPhoto['photo_prefill']['selection_stale'])->toBeTrue();

    $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.selection', $attempt), [
            'operation_id' => (string) Str::uuid(),
            'selected' => true,
            'preview_receipt_id' => $previewP1->json('preview_receipt_id'),
        ])->assertConflict();

    $previewP2 = $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.preview', $attempt))
        ->assertOk()->assertJsonStructure(['preview_receipt_id', 'preview_data_url', 'preview_checksum']);
    expect($previewP2->json('preview_receipt_id'))->not->toBe($previewP1->json('preview_receipt_id'));
    $stillStalePortalPhoto = collect(app(AdmissionDocumentSurfaceQuery::class)->forAttempt($applicant, $attempt))
        ->firstWhere('requirement_id', (int) $noticeP1['requirement']->getKey());
    expect($stillStalePortalPhoto['photo_prefill']['selection_stale'])->toBeTrue();

    $selectionResponseP2 = $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.selection', $attempt), [
            'operation_id' => (string) Str::uuid(),
            'selected' => true,
            'preview_receipt_id' => $previewP2->json('preview_receipt_id'),
        ])->assertOk()->assertJsonPath('selected', true);
    $purposeReceiptP2 = AdmissionPhotoPurposeAcceptanceReceipt::query()->findOrFail($acceptanceP2);
    $previewReceiptP2 = AdmissionDocumentPhotoPreviewReceipt::query()->findOrFail($previewP2->json('preview_receipt_id'));
    $selectionReceiptP2 = AdmissionDocumentPhotoSelectionReceipt::query()->findOrFail($selectionResponseP2->json('selection_receipt_id'));
    expect((int) $previewReceiptP2->purpose_acceptance_receipt_id)->toBe($acceptanceP2)
        ->and((int) $selectionReceiptP2->purpose_acceptance_receipt_id)->toBe($acceptanceP2)
        ->and((string) $previewReceiptP2->purpose_acceptance_fingerprint)->toBe((string) $purposeReceiptP2->acceptance_fingerprint)
        ->and((string) $selectionReceiptP2->purpose_acceptance_fingerprint)->toBe((string) $purposeReceiptP2->acceptance_fingerprint);

    $eligibleP2 = app(IcatPhotoBindingForAttempt::class)->resolve($attempt->fresh());
    expect($eligibleP2['selected'])->toBeTrue()
        ->and($eligibleP2['eligible'])->toBeTrue()
        ->and($eligibleP2['state'])->toBe('eligible');
    $currentPortalPhoto = collect(app(AdmissionDocumentSurfaceQuery::class)->forAttempt($applicant, $attempt))
        ->firstWhere('requirement_id', (int) $noticeP1['requirement']->getKey());
    expect($currentPortalPhoto['photo_prefill']['selected'])->toBeTrue()
        ->and($currentPortalPhoto['photo_prefill']['selection_stale'])->toBeFalse();
    stageIcatPhotoBoundaryUpload($attempt->fresh(), $applicant, $noticeP1['requirement'], 25);
    $replacedBinding = app(IcatPhotoBindingForAttempt::class)->resolve($attempt->fresh());
    expect($replacedBinding['selected'])->toBeTrue()
        ->and($replacedBinding['eligible'])->toBeFalse()
        ->and($replacedBinding['state'])->toBe('selected_context_stale');
    $replacedPortalPhoto = collect(app(AdmissionDocumentSurfaceQuery::class)->forAttempt($applicant, $attempt->fresh()))
        ->firstWhere('requirement_id', (int) $noticeP1['requirement']->getKey());
    expect($replacedPortalPhoto['photo_prefill']['selection_stale'])->toBeTrue();
    $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.selection', $attempt), [
            'operation_id' => (string) Str::uuid(),
            'selected' => true,
            'preview_receipt_id' => $previewP2->json('preview_receipt_id'),
        ])->assertClientError();
    expect(app(IcatPhotoBindingForAttempt::class)->resolve($attempt->fresh())['eligible'])->toBeFalse();
    $this->actingAs($applicant)->withSession(['auth.surface' => 'applicant'])
        ->postJson(route('applicant.document-photos.selection', $attempt), [
            'operation_id' => (string) Str::uuid(),
            'selected' => false,
        ])->assertOk()->assertJsonPath('selected', false);
    $deselectedP2 = app(IcatPhotoBindingForAttempt::class)->resolve($attempt->fresh());
    expect($deselectedP2['selected'])->toBeFalse()
        ->and($deselectedP2['eligible'])->toBeFalse()
        ->and($deselectedP2['state'])->toBe('no_selection');
});

test('a current purpose acceptance without a deliberate photo selection remains a blank form binding', function (): void {
    $notice = icatPhotoBoundaryNotice();
    $submitted = submitIcatPhotoBoundaryApplicant('photo-boundary-blank@x.test', 'Photo Boundary Blank');
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    acceptIcatPhotoPurposeFor($applicant, $submitted['attempt'], $notice);

    $binding = app(IcatPhotoBindingForAttempt::class)->resolve($submitted['attempt']->fresh());
    expect($binding['selected'])->toBeFalse()
        ->and($binding['eligible'])->toBeFalse()
        ->and($binding['state'])->toBe('no_selection');
});
