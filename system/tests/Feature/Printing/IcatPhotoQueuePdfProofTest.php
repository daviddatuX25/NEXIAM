<?php

declare(strict_types=1);

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Queries\AdmissionDocumentSurfaceQuery;
use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\AdmissionPhotoPurposeNotice;
use App\Assessment\Omr\Canonical\OmrPdfPageRasterizer;
use App\Jobs\Printing\AssembleDocumentPrintJob;
use App\Jobs\Printing\PrepareDocumentPrintJob;
use App\Jobs\Printing\RenderDocumentPrintItem;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionDocumentDraft;
use App\Models\Admission\AdmissionDocumentStageReceipt;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use App\Models\Foundation\Room;
use App\Models\Printing\PrintJob;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatPhotoBindingForAttempt;
use App\Reports\Services\IcatPhotoFormProcessor;
use App\Support\Media\ManagedAssetStore;
use App\Support\SensitiveAssetStore;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Database\Seeders\ReportTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\FakeClamAvServer;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    if (! app()->environment('testing')
        || config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.database') !== ':memory:'
        || DB::transactionLevel() !== 1) {
        throw new RuntimeException('The real-worker fixture requires the isolated in-memory test database.');
    }
    // Release only the test wrapper so after-commit jobs reach the real queue.
    // RefreshDatabase resets migrated state and disconnects this private PDO at teardown.
    DB::commit();
    Storage::fake('local');
    Storage::fake('sensitive');
    seedE2Foundation();
    $this->clamAv = FakeClamAvServer::start();
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.disk' => 'local',
        'document_storage.root' => 'icat-photo-queue-proof',
        'document_storage.max_file_bytes' => 5 * 1024 * 1024,
        'document_storage.min_image_dimension' => 200,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.clamav.host' => '127.0.0.1',
        'document_storage.clamav.port' => $this->clamAv->port,
        'queue.default' => 'database',
        'queue.connections.database.driver' => 'database',
        'queue.connections.database.connection' => 'sqlite',
        'queue.connections.database.table' => 'jobs',
        'queue.connections.database.queue' => 'printing',
        'queue.connections.database.retry_after' => 90,
        'queue.connections.database.after_commit' => true,
        'queue.batching.database' => 'sqlite',
        'queue.batching.table' => 'job_batches',
        'queue.failed.driver' => 'database-uuids',
        'queue.failed.database' => 'sqlite',
        'queue.failed.table' => 'failed_jobs',
        'cache.default' => 'array',
    ]);
    $this->photoUploadPath = null;
});

afterEach(function (): void {
    if (is_string($this->photoUploadPath)) {
        @unlink($this->photoUploadPath);
    }
    $this->clamAv?->stop();
});

/** @return array{attempt:AdmissionAttempt,applicant:User,photo_upload:UploadedFile,photo_dimensions:array{width:int,height:int},requirement:IntakeRequirement} */
function createIcatPhotoPdfProofAttempt(string $photoShape = 'landscape'): array
{
    (new PublicIntakeConsentDemoSeeder)->run();
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $privacy = PublicPolicy::designatedIntake((int) $institution->getKey());
    if (! $privacy instanceof PublicPolicy) {
        throw new RuntimeException('Synthetic intake policy fixture is unavailable.');
    }
    appendSyntheticPhotoPurposeNotice($privacy);
    $privacy->refresh()->load('publishedRevision');
    $requirement = IntakeRequirement::query()
        ->where('institution_id', $institution->getKey())
        ->where('code', 'passport_photos')
        ->with('currentPolicy')
        ->firstOrFail();
    $currentPolicy = $requirement->currentPolicy;
    $nextVersion = (int) $requirement->version + 1;
    $photoPolicy = IntakeRequirementPolicy::query()->create([
        'intake_requirement_id' => $requirement->getKey(),
        'revision' => (int) ($currentPolicy?->revision ?? 0) + 1,
        'predecessor_policy_id' => $currentPolicy?->getKey(),
        'root_version' => $nextVersion,
        'label' => $requirement->label,
        'details_plain_text' => 'Two physical nametagged photos remain required.',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => true,
        'is_active' => true,
        'sort_order' => (int) $requirement->sort_order,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => true,
        'include_photo_on_official_form' => true,
        'condition_mode' => IntakeRequirementPolicy::MODE_ALL,
        'sample_revision_id' => $currentPolicy?->sample_revision_id,
        'created_by_user_id' => null,
        'created_at' => now(),
    ]);
    $requirement->forceFill(['version' => $nextVersion, 'current_policy_id' => $photoPolicy->getKey()])->save();
    $requirement->refresh()->load('currentPolicy');

    $intake = new AdmissionIntakeData(
        firstName: 'Synthetic',
        lastName: 'Queue Photo '.substr((string) Str::uuid(), 0, 8),
        birthdate: '2001-01-01',
        sex: 'female',
        contactEmail: 'queue-photo@x.test',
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
        publicPolicyId: (int) $privacy->getKey(),
        publicPolicyRevisionId: (int) $privacy->publishedRevision->getKey(),
        publicPolicyRevisionDigest: $privacy->publishedRevision->contentDigest(),
        indigenousPeoplesStatus: 'no',
        pwdStatus: 'no',
        soloParentStatus: 'no',
        fourPsStatus: 'no',
    );
    $submitted = app(SubmitAdmissionAttempt::class)->handle($institution, $cycle, $window, $intake, 'test');
    $attempt = $submitted['attempt'];
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');

    [$photoWidth, $photoHeight, $hasClockwiseExif] = match ($photoShape) {
        'square' => [1200, 1200, false],
        'portrait' => [800, 1600, false],
        'landscape' => [1600, 1200, false],
        'exif-rotated' => [800, 1600, true],
        default => throw new RuntimeException('Unknown synthetic ICAT photo shape.'),
    };
    $source = imagecreatetruecolor($photoWidth, $photoHeight);
    $white = imagecolorallocate($source, 255, 255, 255);
    imagefill($source, 0, 0, $white);
    $red = imagecolorallocate($source, 225, 35, 35);
    $blue = imagecolorallocate($source, 30, 60, 225);
    $face = imagecolorallocate($source, 30, 120, 80);
    $nametag = imagecolorallocate($source, 15, 15, 15);
    $midpoint = intdiv($photoWidth, 2);
    imagefilledrectangle($source, 0, 0, $midpoint - 1, $photoHeight - 1, $red);
    imagefilledrectangle($source, $midpoint, 0, $photoWidth - 1, $photoHeight - 1, $blue);
    imagefilledellipse(
        $source,
        $midpoint,
        (int) round($photoHeight * 0.433),
        (int) round($photoWidth * 0.3),
        (int) round($photoHeight * 0.52),
        $face,
    );
    imagefilledrectangle(
        $source,
        (int) round($photoWidth * 0.35),
        (int) round($photoHeight * 0.875),
        (int) round($photoWidth * 0.65),
        (int) round($photoHeight * 0.925),
        $nametag,
    );
    $photoPath = tempnam(sys_get_temp_dir(), 'icat-photo-pdf-proof-');
    if (! is_string($photoPath)) {
        throw new RuntimeException('Could not create synthetic ICAT photo file.');
    }
    if ($hasClockwiseExif) {
        $rotated = imagerotate($source, 90, $white);
        imagedestroy($source);
        if (! $rotated instanceof GdImage) {
            throw new RuntimeException('Could not rotate synthetic ICAT photo pixels.');
        }
        ob_start();
        imagejpeg($rotated, null, 100);
        $jpeg = ob_get_clean();
        imagedestroy($rotated);
        if (! is_string($jpeg)) {
            throw new RuntimeException('Could not encode synthetic rotated ICAT photo.');
        }
        $exif = "Exif\0\0"."II*\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\0\0\0\0";
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $filename = 'synthetic-face-nametag-rotated.jpg';
        $mime = 'image/jpeg';
        file_put_contents($photoPath, $jpeg);
    } else {
        imagepng($source, $photoPath);
        imagedestroy($source);
        $filename = 'synthetic-face-nametag.png';
        $mime = 'image/png';
    }

    return [
        'attempt' => $attempt,
        'applicant' => $applicant,
        'photo_upload' => new UploadedFile($photoPath, $filename, $mime, null, true),
        'photo_dimensions' => ['width' => $photoWidth, 'height' => $photoHeight],
        'requirement' => $requirement,
    ];
}

function appendSyntheticPhotoPurposeNotice(PublicPolicy $policy): void
{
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
        'reason' => 'Synthetic test-only fixture for the approved ICAT photo-purpose notice.',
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
}

/** @return array{left:int,top:int,width:int,height:int} */
function icatPhotoRasterTarget(float $xPt, float $yPt, float $widthPt, float $heightPt): array
{
    return [
        'left' => (int) round($xPt * 300 / 72),
        'top' => (int) round($yPt * 300 / 72),
        'width' => (int) floor($widthPt * 300 / 72),
        'height' => (int) floor($heightPt * 300 / 72),
    ];
}

/** @param array{left:int,top:int,width:int,height:int} $target */
function assertIcatPhotoFrameLandmarks(GdImage $page, array $target, int $sourceWidth, int $sourceHeight): void
{
    $sourceRatio = $sourceWidth / $sourceHeight;
    $targetRatio = $target['width'] / $target['height'];
    if ($sourceRatio >= $targetRatio) {
        $contentWidth = $target['width'];
        $contentHeight = (int) floor($target['width'] / $sourceRatio);
    } else {
        $contentWidth = (int) floor($target['height'] * $sourceRatio);
        $contentHeight = $target['height'];
    }
    $contentLeft = intdiv($target['width'] - $contentWidth, 2);
    $contentTop = intdiv($target['height'] - $contentHeight, 2);
    $red = imagecolorsforindex($page, imagecolorat(
        $page,
        $target['left'] + $contentLeft + (int) floor($contentWidth * 0.15),
        $target['top'] + $contentTop + (int) floor($contentHeight * 0.60),
    ));
    $blue = imagecolorsforindex($page, imagecolorat(
        $page,
        $target['left'] + $contentLeft + (int) floor($contentWidth * 0.85),
        $target['top'] + $contentTop + (int) floor($contentHeight * 0.60),
    ));
    $face = imagecolorsforindex($page, imagecolorat(
        $page,
        $target['left'] + $contentLeft + intdiv($contentWidth, 2),
        $target['top'] + $contentTop + (int) floor($contentHeight * 0.433),
    ));
    $nametag = imagecolorsforindex($page, imagecolorat(
        $page,
        $target['left'] + $contentLeft + intdiv($contentWidth, 2),
        $target['top'] + $contentTop + (int) floor($contentHeight * 0.90),
    ));

    expect($red['red'])->toBeGreaterThan(150)
        ->and($red['blue'])->toBeLessThan(100)
        ->and($blue['blue'])->toBeGreaterThan(150)
        ->and($blue['red'])->toBeLessThan(100)
        ->and($face['green'])->toBeGreaterThan(90)
        ->and($nametag['red'])->toBeLessThan(80)
        ->and($nametag['green'])->toBeLessThan(80)
        ->and($nametag['blue'])->toBeLessThan(80);
}

/** @param list<array{left:int,top:int,width:int,height:int}> $targets */
function assertIcatPdfUnchangedOutsideTargets(GdImage $withoutPhoto, GdImage $withPhoto, array $targets): void
{
    expect(imagesx($withPhoto))->toBe(imagesx($withoutPhoto))
        ->and(imagesy($withPhoto))->toBe(imagesy($withoutPhoto));
    $width = imagesx($withPhoto);
    $height = imagesy($withPhoto);
    $foundPhotoDifference = false;
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $inToleratedTarget = false;
            foreach ($targets as $target) {
                if ($x >= $target['left'] - 1 && $x <= $target['left'] + $target['width']
                    && $y >= $target['top'] - 1 && $y <= $target['top'] + $target['height']) {
                    $inToleratedTarget = true;
                    break;
                }
            }
            $withColor = imagecolorat($withPhoto, $x, $y);
            $withoutColor = imagecolorat($withoutPhoto, $x, $y);
            if ($inToleratedTarget) {
                $foundPhotoDifference = $foundPhotoDifference || $withColor !== $withoutColor;

                continue;
            }
            if ($withColor !== $withoutColor) {
                throw new RuntimeException('Rendered PDF changed outside the named photo frames beyond the one-pixel 300-DPI tolerance.');
            }
        }
    }
    expect($foundPhotoDifference)->toBeTrue();
}

/** @return array{image:GdImage,paths:list<string>,directory:string,pdf:string} */
function rasterIcatPhotoProofPdf(string $pdfBytes): array
{
    $pdfPath = tempnam(sys_get_temp_dir(), 'icat-photo-proof-pdf-');
    if (! is_string($pdfPath) || file_put_contents($pdfPath, $pdfBytes) !== strlen($pdfBytes)) {
        throw new RuntimeException('Could not stage the synthetic PDF for raster proof.');
    }
    $pages = app(OmrPdfPageRasterizer::class)->rasterize($pdfPath, ['ppi' => 300]);
    if (count($pages) !== 1 || $pages[0]['width'] !== 2550 || $pages[0]['height'] !== 3300) {
        @unlink($pdfPath);
        throw new RuntimeException('The ICAT render was not one Letter page at 300 DPI.');
    }
    $image = imagecreatefrompng($pages[0]['path']);
    if (! $image instanceof GdImage) {
        @unlink($pdfPath);
        throw new RuntimeException('Could not load the PDF raster proof.');
    }

    return ['image' => $image, 'paths' => array_column($pages, 'path'), 'directory' => dirname($pages[0]['path']), 'pdf' => $pdfPath];
}

/** @param array{image:GdImage,paths:list<string>,directory:string,pdf:string} $raster */
function releaseIcatPhotoProofRaster(array $raster): void
{
    imagedestroy($raster['image']);
    @unlink($raster['pdf']);
    foreach ($raster['paths'] as $path) {
        @unlink($path);
    }
    @rmdir($raster['directory']);
}

function queuedIcatPhotoPdf(TestCase $test, User $applicant, AdmissionAttempt $attempt, ReportTemplate $template): array
{
    $response = $test->actingAs($applicant)->postJson(route('document-printing.render'), [
        'template_id' => (int) $template->getKey(),
        'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student',
        'attempt_ids' => [(int) $attempt->getKey()],
    ])->assertAccepted()->assertJsonPath('status', PrintJob::STATUS_QUEUED);
    $job = PrintJob::query()->findOrFail((int) $response->json('job_id'));
    expect(DB::table('jobs')->where('queue', 'printing')->count())->toBeGreaterThan(0);
    $processed = [];
    $failed = [];
    Event::listen(JobProcessed::class, function (JobProcessed $event) use (&$processed): void {
        $processed[] = $event->job->resolveName();
    });
    Event::listen(JobFailed::class, function (JobFailed $event) use (&$failed): void {
        $failed[] = $event->job->resolveName();
    });
    Artisan::call('queue:work', [
        'connection' => 'database',
        '--queue' => 'printing',
        '--stop-when-empty' => true,
        '--sleep' => 0,
        '--tries' => 1,
        '--max-jobs' => 25,
        '--max-time' => 120,
        '--memory' => 512,
    ]);
    expect($failed)->toBe([])
        ->and($processed)->toContain(PrepareDocumentPrintJob::class, RenderDocumentPrintItem::class, AssembleDocumentPrintJob::class)
        ->and(DB::table('jobs')->where('queue', 'printing')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('job_batches')->where('pending_jobs', '>', 0)->count())->toBe(0);
    $ready = $job->fresh();
    $test->getJson(route('document-printing.jobs.status', $ready))->assertOk()->assertJsonPath('status', PrintJob::STATUS_READY);
    $test->get(route('document-printing.jobs.download', $ready))->assertOk();
    $pdf = app(SensitiveAssetStore::class)->read((string) $ready->file_path, (string) $ready->file_checksum);

    return ['job' => $ready, 'pdf' => $pdf];
}

test('current purpose acceptance and selected same-attempt photo reach queued combined PDF and standalone permit geometry', function (string $photoShape): void {
    $fixture = createIcatPhotoPdfProofAttempt($photoShape);
    $this->photoUploadPath = $fixture['photo_upload']->getRealPath();
    $attempt = $fixture['attempt'];
    $applicant = $fixture['applicant'];
    $requirement = $fixture['requirement'];
    $portalItems = app(AdmissionDocumentSurfaceQuery::class)->forAttempt($applicant, $attempt);
    expect(collect($portalItems)->firstWhere('requirement_id', (int) $requirement->getKey()))
        ->toMatchArray(['requirement_code' => 'passport_photos']);
    $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
    $this->actingAs($applicant)->postJson(route('applicant.document-photos.purpose', $attempt), [
        'operation_id' => (string) Str::uuid(),
        'accepted' => true,
        'public_policy_id' => (int) $notice['policy']->getKey(),
        'public_policy_revision_id' => (int) $notice['revision']->getKey(),
        'public_policy_revision' => (int) $notice['revision']->revision,
        'public_policy_digest' => $notice['digest'],
        'photo_purpose_version' => $notice['purpose_version'] + 1,
    ])->assertConflict();
    $this->actingAs($applicant)->postJson(route('applicant.document-photos.purpose', $attempt), [
        'operation_id' => (string) Str::uuid(),
        'accepted' => true,
        'public_policy_id' => (int) $notice['policy']->getKey(),
        'public_policy_revision_id' => (int) $notice['revision']->getKey(),
        'public_policy_revision' => (int) $notice['revision']->revision,
        'public_policy_digest' => $notice['digest'],
        'photo_purpose_version' => $notice['purpose_version'],
    ])->assertOk()->assertJsonPath('accepted', true);

    $set = AdmissionAttemptRequirementSet::query()->where('admission_attempt_id', $attempt->getKey())->where('is_current', true)->firstOrFail();
    $item = AdmissionAttemptRequirementItem::query()->where('requirement_set_id', $set->getKey())
        ->where('intake_requirement_id', $requirement->getKey())->firstOrFail();
    $stageRequest = Request::create('/applicant/photo-stage', 'POST');
    $stageRequest->setLaravelSession(app('session')->driver());
    $stageRequest->session()->start();
    $stage = app(AdmissionDocumentWorkflow::class)->stageExistingAttemptDocument(
        $attempt,
        $applicant,
        (int) $attempt->version,
        (int) $set->getKey(),
        (int) $item->getKey(),
        (string) Str::uuid(),
        $fixture['photo_upload'],
        (int) $requirement->currentPolicy->revision,
        $stageRequest,
    );
    expect($stage['status'])->toBe('attached');
    $preview = app(AdmissionDocumentWorkflow::class)->previewOwnPhoto($applicant, $attempt);
    $selection = app(AdmissionDocumentWorkflow::class)->selectOwnPhoto(
        $applicant,
        $attempt,
        (int) $preview['preview_receipt_id'],
        (string) Str::uuid(),
        true,
    );
    expect($selection->selected)->toBeTrue();
    $attempt = $attempt->fresh();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    app(AcceptAdmissionAttempt::class)->handle($attempt, $registrar, (int) $attempt->version);
    $start = now('UTC')->addDays(3);
    $session = ExamSession::query()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'room_id' => Room::query()->where('code', 'ITBR-104')->firstOrFail()->getKey(),
        'code' => 'ICAT-PHOTO-PDF-'.Str::lower(Str::random(8)),
        'status' => ExamSession::STATUS_PUBLISHED,
        'starts_at' => $start,
        'effective_end_at' => $start->copy()->addHours(3),
        'published_at' => now(),
        'version' => 1,
    ]);
    ExamAssignment::query()->create([
        'exam_session_id' => $session->getKey(),
        'admission_attempt_id' => $attempt->getKey(),
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    (new ReportTemplateSeeder)->run();
    $photoContext = (new IcatApplicationFormContext)->forAttempt($attempt->fresh(),
        ReportTemplate::query()->where('document_checksum', IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM)->firstOrFail());
    expect($photoContext['photo_binding']['selected'])->toBeTrue()
        ->and($photoContext['photo_binding']['eligible'])->toBeTrue();

    $combined = ReportTemplate::query()->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('document_checksum', IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM)->firstOrFail();
    $permit = ReportTemplate::query()->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)->firstOrFail();
    $selectedCombined = queuedIcatPhotoPdf($this, $applicant, $attempt, $combined);
    $combinedSource = Storage::disk('local')->path((string) $combined->document_path);
    $combinedBinding = $photoContext['photo_binding'];
    $combinedImages = app(IcatPhotoFormProcessor::class)->renderBindings($combinedSource, $combined, $combinedBinding, app(ManagedAssetStore::class));
    $proofOutput = getenv('NEXIAM_PHOTO_PROOF_DIR');
    if (is_string($proofOutput) && str_starts_with($proofOutput, DIRECTORY_SEPARATOR)) {
        if (! is_dir($proofOutput)) {
            mkdir($proofOutput, 0770, true);
        }
        file_put_contents($proofOutput.'/selected-combined.pdf', $selectedCombined['pdf']);
        foreach ($combinedImages as $bindingName => $imageBytes) {
            file_put_contents($proofOutput.'/expected-'.$bindingName.'.png', $imageBytes);
        }
    }
    expect(app(IcatPhotoFormProcessor::class)->pdfMatchesMeasuredTargets(
        $selectedCombined['pdf'],
        $combinedSource,
        $combined,
        $combinedImages,
        app(OmrPdfPageRasterizer::class),
        (float) config('document_storage.process_timeout_seconds'),
    ))->toBeTrue();
    $selectedStandalone = queuedIcatPhotoPdf($this, $applicant, $attempt, $permit);
    $permitSource = Storage::disk('local')->path((string) $permit->document_path);
    $permitContext = (new IcatApplicationFormContext)->forAttempt($attempt->fresh(), $permit);
    $permitImages = app(IcatPhotoFormProcessor::class)->renderBindings(
        $permitSource,
        $permit,
        $permitContext['photo_binding'],
        app(ManagedAssetStore::class),
    );
    expect(array_keys($permitImages))->toBe(['icat_photo_form_1b'])
        ->and(app(IcatPhotoFormProcessor::class)->pdfMatchesMeasuredTargets(
            $selectedStandalone['pdf'],
            $permitSource,
            $permit,
            $permitImages,
            app(OmrPdfPageRasterizer::class),
            (float) config('document_storage.process_timeout_seconds'),
        ))->toBeTrue();

    $managedOwner = (string) DB::table('managed_asset_revisions')
        ->where('revision_id', $photoContext['photo_binding']['asset_revision_id'])
        ->value('owner_key');
    $store = app(ManagedAssetStore::class);
    $store->placeHold(
        $photoContext['photo_binding']['asset_id'],
        $photoContext['photo_binding']['asset_revision_id'],
        $managedOwner,
        'icat-photo-binding-read-hold',
        'restrict_read',
    );
    $heldBinding = (new IcatPhotoBindingForAttempt)->resolve($attempt->fresh());
    expect($heldBinding['selected'])->toBeTrue()
        ->and($heldBinding['eligible'])->toBeFalse()
        ->and($heldBinding['state'])->toBe('selected_context_stale');
    $store->releaseHold(
        $photoContext['photo_binding']['asset_id'],
        $photoContext['photo_binding']['asset_revision_id'],
        $managedOwner,
        'icat-photo-binding-read-hold',
    );
    $requirement->forceFill(['is_active' => false])->save();
    $policyDisabledBinding = (new IcatPhotoBindingForAttempt)->resolve($attempt->fresh());
    expect($policyDisabledBinding['selected'])->toBeTrue()
        ->and($policyDisabledBinding['eligible'])->toBeFalse()
        ->and($policyDisabledBinding['state'])->toBe('selected_context_stale');
    $disabledPortalItems = app(AdmissionDocumentSurfaceQuery::class)->forAttempt($applicant, $attempt->fresh());
    $disabledPhoto = collect($disabledPortalItems)->firstWhere('requirement_id', (int) $requirement->getKey());
    expect($disabledPhoto['photo_prefill']['selection_stale'])->toBeTrue()
        ->and($disabledPhoto['photo_prefill']['selection_url'])->not->toBeNull();
    $blankSelection = app(AdmissionDocumentWorkflow::class)->selectOwnPhoto(
        $applicant,
        $attempt,
        null,
        (string) Str::uuid(),
        false,
    );
    $requirement->forceFill(['is_active' => true])->save();
    $blankBinding = (new IcatPhotoBindingForAttempt)->resolve($attempt->fresh());
    expect($blankSelection->selected)->toBeFalse()
        ->and($blankBinding['selected'])->toBeFalse()
        ->and($blankBinding['state'])->toBe('no_selection');
    $blankCombined = queuedIcatPhotoPdf($this, $applicant, $attempt, $combined);
    $blankStandalone = queuedIcatPhotoPdf($this, $applicant, $attempt, $permit);
    expect(app(IcatPhotoFormProcessor::class)->pdfMatchesMeasuredTargets(
        $blankCombined['pdf'],
        $combinedSource,
        $combined,
        $combinedImages,
        app(OmrPdfPageRasterizer::class),
        (float) config('document_storage.process_timeout_seconds'),
    ))->toBeFalse();

    // At 300 DPI the canonical 83.28 pt frames rasterize to 347 px; vertical rounding differs by at most one pixel (0.24 pt).
    // The canonical physical frame sizes are 1.157 × 1.067 in (Form 1a), and 1.157 × 1.035 in (Form 1b).
    $combinedFrames = [
        icatPhotoRasterTarget(425.14, 16.56, 83.28, 76.82),
        icatPhotoRasterTarget(425.14, 556.03, 83.28, 74.55),
    ];
    $permitFrame = [icatPhotoRasterTarget(425.14, 84.03, 83.28, 74.55)];
    $combinedSelectedRaster = rasterIcatPhotoProofPdf($selectedCombined['pdf']);
    $combinedBlankRaster = rasterIcatPhotoProofPdf($blankCombined['pdf']);
    try {
        assertIcatPhotoFrameLandmarks(
            $combinedSelectedRaster['image'],
            $combinedFrames[0],
            $fixture['photo_dimensions']['width'],
            $fixture['photo_dimensions']['height'],
        );
        assertIcatPhotoFrameLandmarks(
            $combinedSelectedRaster['image'],
            $combinedFrames[1],
            $fixture['photo_dimensions']['width'],
            $fixture['photo_dimensions']['height'],
        );
        assertIcatPdfUnchangedOutsideTargets($combinedBlankRaster['image'], $combinedSelectedRaster['image'], $combinedFrames);
    } finally {
        releaseIcatPhotoProofRaster($combinedSelectedRaster);
        releaseIcatPhotoProofRaster($combinedBlankRaster);
    }
    $permitSelectedRaster = rasterIcatPhotoProofPdf($selectedStandalone['pdf']);
    $permitBlankRaster = rasterIcatPhotoProofPdf($blankStandalone['pdf']);
    try {
        assertIcatPdfUnchangedOutsideTargets($permitBlankRaster['image'], $permitSelectedRaster['image'], $permitFrame);
        assertIcatPhotoFrameLandmarks(
            $permitSelectedRaster['image'],
            $permitFrame[0],
            $fixture['photo_dimensions']['width'],
            $fixture['photo_dimensions']['height'],
        );
    } finally {
        releaseIcatPhotoProofRaster($permitSelectedRaster);
        releaseIcatPhotoProofRaster($permitBlankRaster);
    }

    expect($combinedFrames[0]['width'])->toBe(347)
        ->and($combinedFrames[0]['height'])->toBe(320)
        ->and($combinedFrames[1]['width'])->toBe(347)
        ->and($combinedFrames[1]['height'])->toBe(310)
        ->and($permitFrame[0]['width'])->toBe(347)
        ->and($permitFrame[0]['height'])->toBe(310);
})->with([
    'square PNG' => ['square'],
    'portrait PNG' => ['portrait'],
    'landscape PNG' => ['landscape'],
    'orientation-6 JPEG' => ['exif-rotated'],
]);

test('blank ICAT form remains queued and downloadable without photo-purpose acceptance', function (): void {
    $fixture = createIcatPhotoPdfProofAttempt();
    $this->photoUploadPath = $fixture['photo_upload']->getRealPath();
    $attempt = $fixture['attempt'];
    $applicant = $fixture['applicant'];
    (new ReportTemplateSeeder)->run();
    $template = ReportTemplate::query()->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('document_checksum', IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM)->firstOrFail();
    $context = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
    expect($context['photo_binding']['selected'])->toBeFalse();

    $rendered = queuedIcatPhotoPdf($this, $applicant, $attempt, $template);
    expect($rendered['job']->status)->toBe(PrintJob::STATUS_READY)
        ->and($rendered['pdf'])->toStartWith('%PDF-');
});

test('Apply photo preview rejects draft and staged-photo expiry at the exact boundary', function (): void {
    $fixture = createIcatPhotoPdfProofAttempt();
    $this->photoUploadPath = $fixture['photo_upload']->getRealPath();
    $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $fixture['attempt']->institution_id);
    $privacy = PublicPolicy::designatedIntake((int) $fixture['attempt']->institution_id);
    $request = Request::create('/apply', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();
    $workflow = app(AdmissionDocumentWorkflow::class);
    $created = $workflow->createApplyDraft(
        $request,
        Institution::query()->findOrFail($fixture['attempt']->institution_id),
        AcademicCycle::query()->findOrFail($fixture['attempt']->academic_cycle_id),
        (int) $privacy->getKey(),
        (int) $privacy->publishedRevision->getKey(),
        $privacy->publishedRevision->contentDigest(),
    );
    $workflow->acceptApplyPhotoPurpose($request, [
        'document_draft_id' => $created['draft_id'],
        'operation_id' => (string) Str::uuid(),
        'accepted' => true,
        'public_policy_id' => (int) $notice['policy']->getKey(),
        'public_policy_revision_id' => (int) $notice['revision']->getKey(),
        'public_policy_revision' => (int) $notice['revision']->revision,
        'public_policy_digest' => $notice['digest'],
        'photo_purpose_version' => $notice['purpose_version'],
    ]);
    $stage = $workflow->stageApplyDocument(
        $request,
        $created['draft_id'],
        (string) Str::uuid(),
        (int) $fixture['requirement']->getKey(),
        (int) $fixture['requirement']->currentPolicy->revision,
        $fixture['photo_upload'],
        [
            'applicant_type' => 'new',
            'indigenous_peoples_status' => 'no',
            'pwd_status' => 'no',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'no',
        ],
        (int) $privacy->getKey(),
        (int) $privacy->publishedRevision->getKey(),
        $privacy->publishedRevision->contentDigest(),
    );
    $draft = AdmissionDocumentDraft::query()->findOrFail($created['draft_id']);
    $now = now();
    Carbon::setTestNow($now);

    try {
        $draft->forceFill(['expires_at' => $now, 'idle_expires_at' => $now->copy()->addDay()])->save();
        expect(fn () => $workflow->previewApplyDraftPhoto(
            $request,
            $created['draft_id'],
            $stage['handle'],
            (int) $fixture['requirement']->currentPolicy->revision,
        ))->toThrow(HttpException::class);

        $draft->forceFill(['expires_at' => $now->copy()->addDay()])->save();
        AdmissionDocumentStageReceipt::query()
            ->where('draft_id', $created['draft_id'])
            ->where('handle', $stage['handle'])
            ->update(['expires_at' => $now]);
        expect(fn () => $workflow->previewApplyDraftPhoto(
            $request,
            $created['draft_id'],
            $stage['handle'],
            (int) $fixture['requirement']->currentPolicy->revision,
        ))->toThrow(HttpException::class);
    } finally {
        Carbon::setTestNow();
    }
});

test('Apply photo acceptance, exact preview and selected receipt are promoted to the new attempt', function (): void {
    $fixture = createIcatPhotoPdfProofAttempt();
    $this->photoUploadPath = $fixture['photo_upload']->getRealPath();
    $attempt = $fixture['attempt'];
    $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
    $privacy = PublicPolicy::designatedIntake((int) $attempt->institution_id);
    $request = Request::create('/apply', 'POST');
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();
    $workflow = app(AdmissionDocumentWorkflow::class);
    $created = $workflow->createApplyDraft(
        $request,
        Institution::query()->findOrFail($attempt->institution_id),
        AcademicCycle::query()->findOrFail($attempt->academic_cycle_id),
        (int) $privacy->getKey(),
        (int) $privacy->publishedRevision->getKey(),
        $privacy->publishedRevision->contentDigest(),
    );
    $workflow->acceptApplyPhotoPurpose($request, [
        'document_draft_id' => $created['draft_id'],
        'operation_id' => (string) Str::uuid(),
        'accepted' => true,
        'public_policy_id' => (int) $notice['policy']->getKey(),
        'public_policy_revision_id' => (int) $notice['revision']->getKey(),
        'public_policy_revision' => (int) $notice['revision']->revision,
        'public_policy_digest' => $notice['digest'],
        'photo_purpose_version' => $notice['purpose_version'],
    ]);
    $typedFacts = [
        'applicant_type' => 'new',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
    ];
    $stage = $workflow->stageApplyDocument(
        $request,
        $created['draft_id'],
        (string) Str::uuid(),
        (int) $fixture['requirement']->getKey(),
        (int) $fixture['requirement']->currentPolicy->revision,
        $fixture['photo_upload'],
        $typedFacts,
        (int) $privacy->getKey(),
        (int) $privacy->publishedRevision->getKey(),
        $privacy->publishedRevision->contentDigest(),
    );
    $preview = $workflow->previewApplyDraftPhoto(
        $request,
        $created['draft_id'],
        $stage['handle'],
        (int) $fixture['requirement']->currentPolicy->revision,
    );
    $selection = $workflow->selectApplyDraftPhoto(
        $request,
        $created['draft_id'],
        (int) $preview['preview_receipt_id'],
        (string) Str::uuid(),
        true,
    );
    $request->merge(['photo_selection_receipt_id' => (int) $selection->getKey()]);
    $set = AdmissionAttemptRequirementSet::query()
        ->where('admission_attempt_id', $attempt->getKey())
        ->where('is_current', true)->firstOrFail();
    $item = AdmissionAttemptRequirementItem::query()
        ->where('requirement_set_id', $set->getKey())
        ->where('intake_requirement_id', $fixture['requirement']->getKey())->firstOrFail();
    $operationId = (string) $created['app_operation_id'];
    $documents = [[
        'requirement_id' => (int) $fixture['requirement']->getKey(),
        'handle' => $stage['handle'],
        'expected_policy_revision' => (int) $fixture['requirement']->currentPolicy->revision,
    ]];
    $normalizedPayload = [
        'intake' => [
            'publicPolicyId' => (int) $privacy->getKey(),
            'publicPolicyRevisionId' => (int) $privacy->publishedRevision->getKey(),
            'publicPolicyRevisionDigest' => $privacy->publishedRevision->contentDigest(),
            'firstName' => 'Synthetic',
            'lastName' => 'Apply Photo Promotion',
        ],
        'documents' => $documents,
    ];
    $claim = DB::transaction(function () use (
        $request,
        $created,
        $operationId,
        $normalizedPayload,
        $attempt,
        $set,
        $item,
        $typedFacts,
        $workflow,
    ): array {
        $claim = $workflow->claimApplicationReceiptInTransaction(
            $request,
            AdmissionDocumentDraft::query()->findOrFail($created['draft_id']),
            $operationId,
            $normalizedPayload,
            Institution::query()->findOrFail($attempt->institution_id),
            AcademicCycle::query()->findOrFail($attempt->academic_cycle_id),
        );
        $outcomes = $workflow->bindApplicationDocumentsInTransaction(
            $request,
            $claim['receipt'],
            $attempt,
            $set,
            [(int) $item->intake_requirement_id => $item],
            $typedFacts,
        );

        return ['claim' => $claim, 'outcomes' => $outcomes];
    });
    $binding = (new IcatPhotoBindingForAttempt)->resolve($attempt->fresh());

    expect($claim['outcomes'][0]['status'])->toBe('attached')
        ->and($binding['selected'])->toBeTrue()
        ->and($binding['eligible'])->toBeTrue()
        ->and($binding['submission_revision_id'])->not->toBeNull();
});
