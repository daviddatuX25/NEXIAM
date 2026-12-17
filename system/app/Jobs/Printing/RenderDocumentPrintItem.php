<?php

namespace App\Jobs\Printing;

use App\Admission\Support\ApplicantQrCode;
use App\Admission\Support\ApplicantReference;
use App\Admission\Support\ApplicantScope;
use App\Assessment\Omr\Canonical\OmrQrCodeRenderer;
use App\Authorization\CapabilityAuthorizer;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\MountSlotRegistry;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\DocumentTemplate\Rendering\ReportHtmlContextFiller;
use App\DocumentTemplate\Services\DynamicAssetResolutionService;
use App\DocumentTemplate\Services\ReportTemplateImageAssetService;
use App\DocumentTemplate\Support\DocxShapeAssetInjector;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Examination\ExamSession;
use App\Models\Printing\PrintJob;
use App\Models\Printing\PrintJobItem;
use App\Models\Release\ResultDocument;
use App\Models\Release\ResultRelease;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Printing\PrintRenderer;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatApplicationFormOutputGuard;
use App\Reports\Services\IcatEmailTypography;
use App\Reports\Services\IcatPhotoFormProcessor;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;
use App\ResultSheet\Rendering\ResultSheetCssService;
use App\ResultSheet\Support\TemplateShortValue;
use App\Support\Media\ManagedAssetStore;
use App\Support\SensitiveAssetStore;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class RenderDocumentPrintItem implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 240;

    public array $backoff = [1, 5, 10];

    /** @param array<string, mixed> $itemPayload */
    public function __construct(
        public readonly int $printJobId,
        public readonly int $itemId,
        public readonly int $templateId,
        public readonly array $itemPayload,
    ) {}

    public function handle(
        ReportHtmlContextFiller $htmlFiller,
        DocxTemplateFiller $docxFiller,
        IcatApplicationFormOutputGuard $icatOutputGuard,
        LibreOfficeConverter $converter,
        PrintRenderer $renderer,
        DocumentBlueprintCompiler $compiler,
        SensitiveAssetStore $assetStore,
        ReportTemplateImageAssetService $imageAssets,
        CapabilityAuthorizer $authorizer,
        ManagedAssetStore $managedAssets,
    ): void {
        $claim = (string) Str::uuid();
        $claimed = DB::transaction(function () use ($claim): bool {
            $item = PrintJobItem::query()->where('print_job_id', $this->printJobId)->lockForUpdate()->find($this->itemId);
            if ($item === null || $item->status === PrintJobItem::STATUS_READY || $item->status === PrintJobItem::STATUS_FAILED) {
                return false;
            }
            if ($item->status !== PrintJobItem::STATUS_QUEUED
                && ! ($item->status === PrintJobItem::STATUS_FILLING && $item->claim_expires_at?->isPast())) {
                return false;
            }

            $item->update([
                'status' => PrintJobItem::STATUS_FILLING,
                'claim_token' => $claim,
                'claimed_at' => now(),
                'claim_expires_at' => now()->addMinutes(10),
                'attempt_count' => (int) $item->attempt_count + 1,
            ]);

            return true;
        });
        if (! $claimed) {
            return;
        }

        $temporaryPath = null;
        try {
            $job = PrintJob::query()->with('requestedBy')->findOrFail($this->printJobId);
            $pinnedInput = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
            $snapshot = $pinnedInput['template_snapshot'] ?? null;
            $actor = $job->requestedBy;
            if (is_array($snapshot) && is_array($snapshot['attributes'] ?? null)) {
                abort_unless((int) ($snapshot['template_id'] ?? 0) === $this->templateId
                    && (int) ($pinnedInput['template_id'] ?? 0) === $this->templateId
                    && ($pinnedInput['surface_key'] ?? null) === ($snapshot['attributes']['surface_key'] ?? null)
                    && $job->artifact_type === PrintJob::ARTIFACT_OFFICE_DOCUMENT, 409);
                $template = (new ReportTemplate)->forceFill($snapshot['attributes']);
                $template->setAttribute($template->getKeyName(), $this->templateId);
                $template->exists = true;
                $pinnedInstitutionId = $pinnedInput['institution_id'] ?? null;
                $surfaceKey = (string) $template->surface_key;
                $definition = DocumentSurfaceRegistry::definition($surfaceKey);
                $applicantIdentityId = $actor instanceof User && $actor->applicantAccount()->exists()
                    ? ApplicantScope::identityIdForUser($actor)
                    : null;
                $pinnedAttemptIds = array_map('intval', $pinnedInput['attempt_ids'] ?? []);
                $ownsIcatAttempts = $surfaceKey === IcatApplicationFormContext::SURFACE_KEY
                    && $applicantIdentityId !== null
                    && AdmissionAttempt::query()
                        ->whereIn('id', $pinnedAttemptIds)
                        ->where('applicant_identity_id', $applicantIdentityId)
                        ->when(is_numeric($pinnedInstitutionId), fn ($query) => $query->where('institution_id', (int) $pinnedInstitutionId))
                        ->count() === count($pinnedAttemptIds);
                $actorScope = $ownsIcatAttempts ? null : $actor?->actorScope();
                $isStaffAuthorized = $actor instanceof User
                    && $definition !== null
                    && is_numeric($pinnedInstitutionId)
                    && $actorScope?->institutionId !== null
                    && (int) $actorScope->institutionId === (int) $pinnedInstitutionId
                    && DocumentSurfaceRegistry::canViewSurface($authorizer, $actor, $surfaceKey);
                abort_unless($ownsIcatAttempts || $isStaffAuthorized, 403);
                if (($definition['office'] ?? null) === 'custom') {
                    abort_unless($template->office === null || $template->office === $actorScope->office, 403);
                } elseif ($template->office !== null) {
                    abort_unless($template->office === $definition['office'], 403);
                }
                $builder = $template->builder_json;
                if (is_array($builder) && ($builder['branding_layout_version'] ?? null) === 1) {
                    $builder = $imageAssets->materialize(
                        $actor,
                        $surfaceKey,
                        $builder,
                        $authorizer,
                        $template->institution_id === null ? null : (int) $template->institution_id,
                        $template->office,
                        true,
                    );
                    abort_unless($this->pinnedImageHashes($builder)
                        === ($snapshot['asset_hashes'] ?? null), 409, 'The queued report image manifest changed.');
                    $template->builder_json = $builder;
                }
                abort_unless(is_string($snapshot['source_checksum'] ?? null)
                    && hash_equals($snapshot['source_checksum'], $template->sourceChecksum()),
                    409,
                    'The queued report template snapshot changed.');
            } else {
                $template = ReportTemplate::query()->findOrFail($this->templateId);
                abort_unless(($template->builder_json['branding_layout_version'] ?? null) !== 1,
                    409,
                    'The queued report template is missing its immutable snapshot.');
                $builder = $template->builder_json;
                $surfaceKey = (string) $template->surface_key;
                $definition = DocumentSurfaceRegistry::definition($surfaceKey);
                $pinnedInstitutionId = $pinnedInput['institution_id'] ?? $template->institution_id;
            }
            if ($template->surface_key === IcatApplicationFormContext::SURFACE_KEY) {
                abort_unless(IcatApplicationFormContext::isEligibleCurrentTemplate($template), 409, 'The ICAT template is no longer eligible for current printing.');
            }
            $isApplicantIcat = $template->surface_key === IcatApplicationFormContext::SURFACE_KEY
                && $actor instanceof User
                && $actor->applicantAccount()->exists();
            if ($isApplicantIcat) {
                $requesterIdentityId = ApplicantScope::identityIdForUser($actor);
                $ownedAttemptCount = AdmissionAttempt::query()
                    ->whereIn('id', $pinnedInput['attempt_ids'] ?? [])
                    ->where('applicant_identity_id', $requesterIdentityId)
                    ->where('institution_id', (int) $pinnedInstitutionId)
                    ->whereHas('academicCycle', static fn ($query) => $query->whereColumn('academic_cycles.institution_id', 'admission_attempts.institution_id'))
                    ->count();
                abort_unless($requesterIdentityId !== null
                    && $ownedAttemptCount === count($pinnedInput['attempt_ids'] ?? []), 403);
                $authorizedProgramCodes = null;
            } else {
                $currentScope = $actor?->actorScope();
                abort_unless($actor instanceof User
                    && $definition !== null
                    && DocumentSurfaceRegistry::canViewSurface($authorizer, $actor, $surfaceKey)
                    && is_numeric($pinnedInstitutionId)
                    && $currentScope?->institutionId !== null
                    && (int) $currentScope->institutionId === (int) $pinnedInstitutionId, 403);
                $authorizedProgramCodes = $this->authorizedProgramCodes(
                    $actor,
                    $pinnedInput,
                    $definition,
                    $template->office,
                );
            }
            $context = $this->resolveContext($template, $authorizedProgramCodes);
            $emailTypography = $context['__icat_email_typography'] ?? null;
            $photoBinding = $context['__icat_photo_binding'] ?? null;
            unset($context['__icat_email_typography'], $context['__icat_photo_binding']);
            $paperSize = (string) ($template->paper_size ?? 'a4');
            $orientation = (string) ($template->orientation ?? 'portrait');
            if ($template->mode === ReportTemplate::MODE_HTML) {
                $html = $this->templateHtml($template, $compiler, $builder);
                $filledHtml = $htmlFiller->fill($html, $context);
                $page = (new ResultSheetCssService)->wrapForPdf(
                    $filledHtml,
                    $paperSize,
                    $orientation,
                    (float) data_get($template->builder_json, 'page.margin_mm', 12),
                );
                $bytes = $renderer->render($page, ['format' => $paperSize, 'orientation' => $orientation]);
            } else {
                $sourcePath = Storage::disk('local')->path((string) $template->document_path);
                if (! is_file($sourcePath)) {
                    throw new RuntimeException('document_source_unavailable');
                }
                abort_unless(is_string($template->document_checksum)
                    && hash_equals($template->document_checksum, hash_file('sha256', $sourcePath) ?: ''),
                    409,
                    'The queued Word source changed.');
                if (! $converter->isAvailable()) {
                    throw new RuntimeException('document_converter_unavailable');
                }
                $filledPath = $docxFiller->fill($sourcePath, $context, $this->repeatingRegions($template));
                try {
                    if ($template->surface_key === IcatApplicationFormContext::SURFACE_KEY) {
                        $icatOutputGuard->assertReady($context, $filledPath);
                    }
                    if (is_array($emailTypography)) {
                        app(IcatEmailTypography::class)->applyToFilledDocument($filledPath, $context, $emailTypography);
                    }
                    if (is_array($photoBinding) && ($photoBinding['selected'] ?? false) === true) {
                        if ($template->surface_key === IcatApplicationFormContext::SURFACE_KEY) {
                            $attempt = AdmissionAttempt::query()->findOrFail((int) $this->itemPayload['attempt_id']);
                            $freshContext = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
                            $photoJob = PrintJob::query()->findOrFail($this->printJobId);
                            $expectedFingerprint = $photoJob->pinned_input_json['icat_fingerprints'][(string) $attempt->getKey()]
                                ?? $photoJob->pinned_input_json['icat_fingerprints'][(int) $attempt->getKey()]
                                ?? null;
                            abort_unless(is_string($expectedFingerprint)
                                && hash_equals($expectedFingerprint, $freshContext['fingerprint']), 409, 'The application or photo selection changed before rendering.');
                            $photoBinding = $freshContext['photo_binding'] ?? null;
                        }
                        $photoBindings = app(IcatPhotoFormProcessor::class)->renderBindings(
                            $sourcePath,
                            $template,
                            $photoBinding,
                            $managedAssets,
                        );
                        if ($photoBindings === []) {
                            throw new RuntimeException(IcatPhotoFormProcessor::SAFE_FAILURE_CODE);
                        }
                        try {
                            DocxShapeAssetInjector::injectIcatPhotoBindings($filledPath, $photoBindings);
                        } catch (RuntimeException $exception) {
                            if (str_starts_with($exception->getMessage(), 'icat_photo_')) {
                                throw new RuntimeException(IcatPhotoFormProcessor::SAFE_FAILURE_CODE, 0, $exception);
                            }
                            throw $exception;
                        }
                    }
                    $bytes = $converter->convertToPdf(
                        $filledPath,
                        losslessImages: $template->surface_key === IcatApplicationFormContext::SURFACE_KEY,
                    );
                } finally {
                    if (is_file($filledPath)) {
                        unlink($filledPath);
                    }
                }
            }

            if ($bytes === '') {
                throw new RuntimeException('document_render_empty');
            }
            $sha256 = hash('sha256', $bytes);
            $checksum = $assetStore->hmac($bytes);
            $path = 'print-artifacts/tmp/'.$this->printJobId.'/'.$this->itemId.'_'.$sha256.'.pdf';
            $temporaryPath = $assetStore->store($bytes, $path);

            DB::transaction(function () use ($claim, $path, $checksum): void {
                $item = PrintJobItem::query()->where('print_job_id', $this->printJobId)->lockForUpdate()->findOrFail($this->itemId);
                if (! hash_equals((string) $item->claim_token, $claim) || $item->status !== PrintJobItem::STATUS_FILLING) {
                    throw new RuntimeException('document_item_claim_lost');
                }
                $item->update([
                    'status' => PrintJobItem::STATUS_READY,
                    'file_path' => $path,
                    'file_checksum' => $checksum,
                    'claim_token' => null,
                    'claimed_at' => null,
                    'claim_expires_at' => null,
                    'safe_error' => null,
                ]);
                PrintJob::query()->whereKey($this->printJobId)->increment('progress_done');
            });
        } catch (Throwable $exception) {
            if ($temporaryPath !== null) {
                $assetStore->delete($temporaryPath);
            }
            if ($exception instanceof ValidationException
                && in_array(IcatApplicationFormContext::EMAIL_DOES_NOT_FIT_MESSAGE, $exception->errors()['document'] ?? [], true)) {
                DB::transaction(function () use ($claim): void {
                    $item = PrintJobItem::query()
                        ->where('print_job_id', $this->printJobId)
                        ->whereKey($this->itemId)
                        ->where('claim_token', $claim)
                        ->where('status', PrintJobItem::STATUS_FILLING)
                        ->lockForUpdate()
                        ->first();
                    if ($item === null) {
                        return;
                    }
                    $item->update([
                        'status' => PrintJobItem::STATUS_FAILED,
                        'claim_token' => null,
                        'claimed_at' => null,
                        'claim_expires_at' => null,
                        'safe_error' => IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR,
                    ]);
                    PrintJob::query()->whereKey($this->printJobId)
                        ->whereNotIn('status', [PrintJob::STATUS_READY, PrintJob::STATUS_FAILED])
                        ->update([
                            'status' => PrintJob::STATUS_FAILED,
                            'stage' => null,
                            'safe_error' => IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR,
                        ]);
                });

                return;
            }
            if ($exception->getMessage() === IcatPhotoFormProcessor::SAFE_FAILURE_CODE) {
                DB::transaction(function () use ($claim): void {
                    $item = PrintJobItem::query()
                        ->where('print_job_id', $this->printJobId)
                        ->whereKey($this->itemId)
                        ->where('claim_token', $claim)
                        ->where('status', PrintJobItem::STATUS_FILLING)
                        ->lockForUpdate()
                        ->first();
                    if ($item === null) {
                        return;
                    }
                    $item->update([
                        'status' => PrintJobItem::STATUS_FAILED,
                        'claim_token' => null,
                        'claimed_at' => null,
                        'claim_expires_at' => null,
                        'safe_error' => IcatPhotoFormProcessor::SAFE_FAILURE_CODE,
                    ]);
                    PrintJob::query()->whereKey($this->printJobId)
                        ->whereNotIn('status', [PrintJob::STATUS_READY, PrintJob::STATUS_FAILED])
                        ->update([
                            'status' => PrintJob::STATUS_FAILED,
                            'stage' => null,
                            'safe_error' => IcatPhotoFormProcessor::SAFE_FAILURE_CODE,
                        ]);
                });

                return;
            }
            if ($exception->getMessage() === IcatApplicationFormOutputGuard::SAFE_ERROR) {
                DB::transaction(function () use ($claim): void {
                    $item = PrintJobItem::query()
                        ->where('print_job_id', $this->printJobId)
                        ->whereKey($this->itemId)
                        ->where('claim_token', $claim)
                        ->where('status', PrintJobItem::STATUS_FILLING)
                        ->lockForUpdate()
                        ->first();
                    if ($item === null) {
                        return;
                    }
                    $item->update([
                        'status' => PrintJobItem::STATUS_FAILED,
                        'claim_token' => null,
                        'claimed_at' => null,
                        'claim_expires_at' => null,
                        'safe_error' => IcatApplicationFormOutputGuard::SAFE_ERROR,
                    ]);
                    PrintJob::query()->whereKey($this->printJobId)
                        ->whereNotIn('status', [PrintJob::STATUS_READY, PrintJob::STATUS_FAILED])
                        ->update([
                            'status' => PrintJob::STATUS_FAILED,
                            'stage' => null,
                            'safe_error' => IcatApplicationFormOutputGuard::SAFE_ERROR,
                        ]);
                });

                return;
            }
            $this->releaseItemForRetry($claim);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        PrintJobItem::query()->where('print_job_id', $this->printJobId)->whereKey($this->itemId)
            ->where('status', PrintJobItem::STATUS_QUEUED)
            ->update(['status' => PrintJobItem::STATUS_FAILED, 'safe_error' => 'document_item_render_failed']);
    }

    /**
     * @param  array<string, mixed>  $pinnedInput
     * @param  array<string, mixed>  $definition
     * @return list<string>|null
     */
    private function authorizedProgramCodes(
        User $actor,
        array $pinnedInput,
        array $definition,
        ?string $templateOffice
    ): ?array {
        $authorizationScope = $pinnedInput['authorization_scope'] ?? null;
        $currentScope = $actor->actorScope();
        $effectiveOffice = ($definition['office'] ?? null) === 'custom'
            ? ($templateOffice ?? $currentScope->office)
            : ($definition['office'] ?? null);
        if ($effectiveOffice === 'program') {
            abort_unless(is_array($authorizationScope), 403);
        }
        if (! is_array($authorizationScope)) {
            return null;
        }

        abort_unless(($authorizationScope['office'] ?? null) === $currentScope->office, 403);
        if ($effectiveOffice === 'program' && $currentScope->office === 'program') {
            $pinnedProgramCodes = $authorizationScope['program_codes'] ?? null;
            abort_unless(is_array($pinnedProgramCodes)
                && $pinnedProgramCodes !== []
                && array_is_list($pinnedProgramCodes)
                && count(array_filter($pinnedProgramCodes, 'is_string')) === count($pinnedProgramCodes), 403);
            $allowedProgramCodes = array_values(array_intersect($pinnedProgramCodes, $currentScope->programCodes));
            abort_unless($allowedProgramCodes !== [], 403);
            $requestedProgramCode = $this->itemPayload['program_code'] ?? null;
            if ($requestedProgramCode !== null) {
                abort_unless(is_string($requestedProgramCode)
                    && in_array($requestedProgramCode, $allowedProgramCodes, true), 403);

                return [$requestedProgramCode];
            }

            return $allowedProgramCodes;
        }

        abort_unless(array_key_exists('program_codes', $authorizationScope)
            && $authorizationScope['program_codes'] === null, 403);

        return null;
    }

    /** @return array<string, mixed> */
    private function resolveContext(ReportTemplate $template, ?array $authorizedProgramCodes = null): array
    {
        $grain = (string) ($this->itemPayload['grain'] ?? $template->grain ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM);
        if ($grain === MountSlotRegistry::GRAIN_STUDENT) {
            $job = PrintJob::query()->with('requestedBy')->findOrFail($this->printJobId);
            $requester = $job->requestedBy;
            $pinnedInput = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
            $isApplicantIcat = $template->surface_key === IcatApplicationFormContext::SURFACE_KEY
                && $requester instanceof User
                && $requester->applicantAccount()->exists();
            $identityId = $isApplicantIcat ? ApplicantScope::identityIdForUser($requester) : null;
            $attempt = AdmissionAttempt::query()
                ->when(
                    $isApplicantIcat,
                    fn ($query) => $query->where('applicant_identity_id', $identityId),
                    fn ($query) => $query->forWorkspace(),
                )
                ->when(
                    is_numeric($pinnedInput['institution_id'] ?? null),
                    fn ($query) => $query->where('institution_id', (int) $pinnedInput['institution_id']),
                )
                ->whereHas('academicCycle', static fn ($query) => $query->whereColumn('academic_cycles.institution_id', 'admission_attempts.institution_id'))
                ->when(isset($pinnedInput['cycle_id']), fn ($query) => $query->where('academic_cycle_id', (int) $pinnedInput['cycle_id']))
                ->with([
                    'identity',
                    'academicCycle.institution',
                    'examAssignments.examSession.room',
                    'consultationAssignments.consultationSession.room',
                    'consultationDecisions.counselor',
                    'resultDocuments.releases',
                    'latestClearanceReceipt.confirmedBy',
                    'latestClearanceReceipt.program',
                ])
                ->findOrFail((int) $this->itemPayload['attempt_id']);
            if ($template->surface_key === IcatApplicationFormContext::SURFACE_KEY) {
                $projected = (new IcatApplicationFormContext)->forAttempt($attempt, $template);
                $job = PrintJob::query()->findOrFail($this->printJobId);
                $expected = $job->pinned_input_json['icat_fingerprints'][(string) $attempt->id]
                    ?? $job->pinned_input_json['icat_fingerprints'][(int) $attempt->id]
                    ?? null;
                abort_unless(is_string($expected) && hash_equals($expected, $projected['fingerprint']), 409, 'The application or exam schedule changed before rendering.');
                abort_unless(! $isApplicantIcat
                    || $template->document_checksum !== IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM
                    || IcatApplicationFormContext::hasCurrentPublishedAssignment($attempt), 409, 'The exam schedule is no longer available for this permit.');

                return [
                    ...$projected['fields'],
                    ...(isset($projected['email_typography'])
                        ? ['__icat_email_typography' => $projected['email_typography']]
                        : []),
                    ...(isset($projected['photo_binding'])
                        ? ['__icat_photo_binding' => $projected['photo_binding']]
                        : []),
                ];
            }
            $preparedBy = PrintJob::query()->with('requestedBy')->findOrFail($this->printJobId)->requestedBy?->name;

            return $this->studentContext($attempt, 1, $template, $preparedBy);
        }
        if ($grain === MountSlotRegistry::GRAIN_SESSION) {
            $sessionKind = (string) ($this->itemPayload['session_kind'] ?? 'exam');
            $sessionId = (int) ($this->itemPayload['session_id'] ?? 0);
            $session = $sessionKind === 'consultation'
                ? ConsultationSession::query()->with(['room', 'academicCycle.institution'])->find($sessionId)
                : ExamSession::query()->with(['room', 'academicCycle.institution'])->find($sessionId);
            if ($session === null) {
                throw new RuntimeException('document_session_scope_unavailable');
            }
            $job = PrintJob::query()->with('requestedBy')->findOrFail($this->printJobId);
            $pinnedInput = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
            $institutionId = $pinnedInput['institution_id'] ?? $job->requestedBy?->actorScope()->institutionId;
            if (! is_numeric($institutionId) || (int) $session->academicCycle?->institution_id !== (int) $institutionId) {
                throw new RuntimeException('document_session_scope_unavailable');
            }
            $publishedStatuses = $sessionKind === 'consultation'
                ? [ConsultationSession::STATUS_PUBLISHED, ConsultationSession::STATUS_IN_PROGRESS, ConsultationSession::STATUS_COMPLETED]
                : [ExamSession::STATUS_PUBLISHED, ExamSession::STATUS_IN_PROGRESS, ExamSession::STATUS_COMPLETED];
            if (! in_array($session->status, $publishedStatuses, true)) {
                throw new RuntimeException('document_session_state_unavailable');
            }

            $attemptIds = array_values(array_unique(array_map('intval', (array) ($this->itemPayload['attempt_ids'] ?? []))));
            $attempts = $attemptIds !== []
                ? AdmissionAttempt::query()
                    ->forWorkspace()
                    ->with([
                        'identity',
                        'academicCycle.institution',
                        'examAssignments.examSession.room',
                        'consultationAssignments.consultationSession.room',
                        'consultationDecisions.counselor',
                        'resultDocuments.releases',
                        'latestClearanceReceipt.confirmedBy',
                        'latestClearanceReceipt.program',
                    ])
                    ->whereIn('id', $attemptIds)
                    ->orderBy('id')
                    ->get()
                : collect();
            if ($attempts->count() !== count($attemptIds)) {
                throw new RuntimeException('document_session_scope_unavailable');
            }
            $native = null;
            if ($sessionKind === 'exam' && in_array($template->surface_key, ['exam_attendance', 'session_attendance_sheet'], true)) {
                $surface = DocumentSurfaceRegistry::resolve((string) $template->surface_key);
                if ($surface === null) {
                    throw new RuntimeException('document_surface_unavailable');
                }
                $native = $surface->resolveData([
                    'academic_cycle_id' => $session->academic_cycle_id,
                    'cycle_id' => $session->academic_cycle_id,
                    'session_id' => $sessionId,
                ]);
            }
            $preparedBy = $job->requestedBy?->name;
            $studentContexts = $attempts->map(fn (AdmissionAttempt $attempt, int $index): array => $this->studentContext($attempt, $index + 1, $template, $preparedBy))->all();
            $rows = $sessionKind === 'consultation'
                ? $attempts->values()->map(function (AdmissionAttempt $attempt, int $index) use ($sessionId, $template, $preparedBy): array {
                    $student = $this->studentContext($attempt, $index + 1, $template, $preparedBy);
                    $assignment = $attempt->consultationAssignments
                        ->where('consultation_session_id', $sessionId)
                        ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED])
                        ->sortByDesc('id')
                        ->first();
                    $seatNumber = 'Seat '.($index + 1);

                    return [
                        ...$student,
                        'row_no' => $index + 1,
                        'seat_label' => $seatNumber,
                        'seat_number' => $seatNumber,
                        'appointment_status' => $assignment !== null ? ucfirst((string) $assignment->status) : 'Unscheduled',
                        'consultation_decision' => $student['consultation_decision'],
                        'result_issued_status' => $student['result_issued_status'],
                        'signature' => '',
                    ];
                })->all()
                : array_map(static function (array $student, int $index): array {
                    $seatNumber = 'Seat '.($index + 1);

                    return [
                        ...$student,
                        'row_no' => $index + 1,
                        'seat_label' => $seatNumber,
                        'seat_number' => $seatNumber,
                        'appointment_status' => $student['release_appointment_status'],
                        'signature' => '',
                    ];
                }, $studentContexts, array_keys($studentContexts));
            $date = $session instanceof ConsultationSession ? $session->scheduled_at : $session->starts_at;
            $roomName = (string) ($session->room?->name ?? $session->room?->code ?? '');

            $context = [
                'session_id' => $sessionId,
                'session_kind' => $sessionKind,
                'session_code' => (string) $session->code,
                'session_label' => (string) ($session->label ?? $session->code),
                'session_title' => (string) ($session->label ?? $session->code),
                'exam_date' => $date?->format('F j, Y') ?? '',
                'time_slot' => $date?->format('g:i A') ?? '',
                'release_session_code' => $sessionKind === 'consultation' ? (string) $session->code : '',
                'release_date' => $sessionKind === 'consultation' ? ($date?->format('F j, Y') ?? '') : '',
                'release_time_window' => $sessionKind === 'consultation' ? ($date?->format('g:i A') ?? '') : '',
                'release_room_name' => $sessionKind === 'consultation' ? $roomName : '',
                'room_name' => $roomName,
                'institution_name' => (string) ($session->academicCycle?->institution?->name ?? 'Institution'),
                'academic_cycle_name' => (string) ($session->academicCycle?->staffLabel() ?? 'Current Cycle'),
                'generated_at' => now()->format('Y-m-d H:i'),
                'prepared_by_name' => $preparedBy ?? 'Authorized Staff',
                'session_examinees' => $rows,
                'examinees' => $rows,
                'consultation_or_placement_roster' => $sessionKind === 'consultation' ? $rows : [],
                'row_count' => count($rows),
            ];

            if ($native !== null) {
                $nativeRows = is_array($native['examinees'] ?? null) ? $native['examinees'] : [];
                $mergedRows = [];
                foreach ($rows as $index => $row) {
                    $mergedRows[] = array_merge($row, is_array($nativeRows[$index] ?? null) ? $nativeRows[$index] : []);
                }

                return array_merge($native, $context, [
                    'examinees' => $mergedRows,
                    'session_examinees' => $mergedRows,
                ]);
            }

            return $context;
        }
        $surface = DocumentSurfaceRegistry::resolve((string) $template->surface_key);
        if ($surface === null) {
            throw new RuntimeException('document_surface_unavailable');
        }
        $filters = [
            'academic_cycle_id' => $this->itemPayload['cycle_id'] ?? null,
            'cycle_id' => $this->itemPayload['cycle_id'] ?? null,
            'program_code' => $this->itemPayload['program_code'] ?? null,
            'department_code' => $this->itemPayload['department_code'] ?? null,
            ...($authorizedProgramCodes === null ? [] : ['authorized_program_codes' => $authorizedProgramCodes]),
        ];
        $context = $surface->resolveData($filters);
        if ($context === []) {
            if ($authorizedProgramCodes !== null) {
                throw new RuntimeException('document_program_scope_unavailable');
            }
            $context = $surface->sampleContext();
        }

        if ($authorizedProgramCodes !== null && $template->surface_key === 'custom_document') {
            $context = $this->filterCustomProgramContext($context, $authorizedProgramCodes);
        }

        return $context;
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  list<string>  $authorizedProgramCodes
     * @return array<string, mixed>
     */
    private function filterCustomProgramContext(array $context, array $authorizedProgramCodes): array
    {
        $rows = $context['program_quota_rows'] ?? null;
        if (! is_array($rows)) {
            throw new RuntimeException('document_program_scope_unavailable');
        }

        $rows = array_values(array_filter($rows, static fn (mixed $row): bool => is_array($row)
            && is_string($row['program_code'] ?? null)
            && in_array($row['program_code'], $authorizedProgramCodes, true)));
        $quotaCapacity = array_sum(array_map(static fn (array $row): int => (int) ($row['quota_capacity'] ?? 0), $rows));
        $qualifiedCount = array_sum(array_map(static fn (array $row): int => (int) ($row['qualified_count'] ?? 0), $rows));

        return [
            ...$context,
            'quota_capacity' => $quotaCapacity,
            'qualified_count' => $qualifiedCount,
            'remaining_quota_slots' => max(0, $quotaCapacity - $qualifiedCount),
            'program_quota_rows' => $rows,
        ];

    }

    /** @return array<string, mixed> */
    private function studentContext(AdmissionAttempt $attempt, int $rowNo, ReportTemplate $template, ?string $preparedBy): array
    {
        $identity = $attempt->identity;
        $referenceCode = (string) $attempt->reference_code;
        $firstName = (string) ($identity?->first_name ?? '');
        $familyName = (string) ($identity?->last_name ?? '');
        $applicantName = trim($firstName.' '.$familyName) ?: $referenceCode;
        $programCode = (string) ($attempt->preferred_program_code ?: $attempt->program_preference_1_code ?: '');
        $receipt = $attempt->latestClearanceReceipt;
        $assignment = $attempt->examAssignments->first(static fn ($item): bool => $item->isActive()) ?? $attempt->examAssignments->first();
        $session = $assignment?->examSession;
        $institution = $attempt->academicCycle?->institution;
        $gwa = $attempt->gwa === null ? '' : number_format((float) $attempt->gwa, 2);
        $consultationAssignment = $attempt->consultationAssignments
            ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED])
            ->sortByDesc('id')
            ->first()
            ?? $attempt->consultationAssignments
                ->where('status', ConsultationAssignment::STATUS_CANCELLED)
                ->sortByDesc('id')
                ->first();
        $consultationSession = $consultationAssignment?->consultationSession;
        $latestDecision = $attempt->consultationDecisions
            ->sortBy([['version', 'desc'], ['id', 'desc']])
            ->first();
        $currentResultDoc = $attempt->resultDocuments->firstWhere('id', $attempt->current_result_document_id)
            ?? $attempt->resultDocuments
                ->whereIn('status', [ResultDocument::STATUS_READY, ResultDocument::STATUS_DRAFT])
                ->sortByDesc('id')
                ->first();
        $currentRelease = $currentResultDoc?->releases
            ->first(static fn (ResultRelease $release): bool => $release->is_current
                && $release->released_at !== null
                && $release->unreleased_at === null
                && $release->superseded_at === null);

        $locatorQrToken = ApplicantQrCode::issue($attempt);
        $locatorQrUrl = ApplicantQrCode::entryUrl($attempt);
        $qrDataUri = 'data:image/png;base64,'.base64_encode(
            (new DynamicAssetResolutionService)->renderVerificationQr($locatorQrUrl, 400, 4)
        );
        $qrSvg = (new OmrQrCodeRenderer)->svg($locatorQrUrl, 240);

        return [
            'applicant_locator_qr' => $qrDataUri,
            'verification_qr' => $qrDataUri,
            'qr_code_svg' => $qrSvg,
            'qr' => $locatorQrToken,
            'verification_code' => $locatorQrToken,
            'applicant_reference' => $referenceCode,
            'reference_code' => $referenceCode,
            'applicant_no' => $referenceCode,
            'applicant_number' => $referenceCode,
            'examinee_number' => ApplicantReference::paddedDigits($referenceCode, $attempt->academicCycle) ?? $referenceCode,
            'sequence_number' => ApplicantReference::compactNumber($referenceCode, $attempt->academicCycle) ?? $referenceCode,
            'applicant_name' => $applicantName,
            'first_name' => $firstName,
            'family_name' => $familyName,
            ...TemplateShortValue::fields(
                $attempt->last_school_enrolled,
                $attempt->strand,
            ),
            'strand' => (string) ($attempt->strand ?? ''),
            'strand_or_prev_course' => (string) ($attempt->strand ?? ''),
            'gwa' => $gwa,
            'program_code' => (string) ($receipt?->program?->code ?? $programCode),
            'course_applied_code' => $programCode,
            'admission_status' => ucfirst(str_replace('_', ' ', (string) $attempt->status)),
            'academic_cycle' => (string) ($attempt->academicCycle?->staffLabel() ?? ''),
            'institution_name' => $institution?->name ?? 'Institution',
            'institution_code' => $institution?->code ?? 'INST',
            'campus_name' => $institution?->campus_name ?? $institution?->name ?? 'Main Campus',
            'campus_address' => $institution?->address ?? '',
            'issuing_office_name' => match ($template->office) {
                'admin' => 'Admin Office',
                'registrar' => 'Registrar Office',
                default => 'Guidance Office',
            },
            'document_title' => $template->name,
            'custom_heading' => $template->name,
            'custom_note' => '',
            'academic_cycle_name' => $attempt->academicCycle?->name ?? 'Current Cycle',
            'generated_at' => now()->format('Y-m-d H:i'),
            'prepared_by_name' => $preparedBy ?? 'Authorized Staff',
            'shs_strand' => $attempt->strand ?? 'N/A',
            'gpa_or_gwa' => $attempt->gwa !== null ? number_format((float) $attempt->gwa, 2) : 'N/A',
            'application_status' => (string) ($attempt->status ?? 'pending'),
            'clearance_reference_no' => $receipt?->receipt_number ?? $attempt->reference_code,
            'first_choice_program' => $attempt->preferred_program_code ?? 'N/A',
            'recommended_program' => $attempt->preferred_program_code ?? 'N/A',
            'counselor_decision' => (string) ($attempt->status ?? 'Advised'),
            'report_date' => now()->format('F j, Y'),
            'exam_date' => $session?->starts_at?->format('F j, Y') ?? '',
            'exam_time' => $session?->starts_at?->format('g:i A') ?? '',
            'exam_time_window' => $session?->starts_at?->format('g:i A') ?? '',
            'release_session_code' => (string) ($consultationSession?->code ?? ''),
            'release_date' => $consultationSession?->scheduled_at?->format('F j, Y') ?? '',
            'release_time_window' => $consultationSession?->scheduled_at?->format('g:i A') ?? '',
            'release_room_name' => (string) ($consultationSession?->room?->name ?? $consultationSession?->room?->code ?? ''),
            'release_appointment_status' => $consultationAssignment !== null ? ucfirst((string) $consultationAssignment->status) : 'Unscheduled',
            'consultation_decision' => (string) ($latestDecision?->decision_type
                ? ucfirst(str_replace('_', ' ', $latestDecision->decision_type))
                : ''),
            'counselor_name' => (string) ($latestDecision?->counselor?->name ?? ''),
            'endorsed_program_name' => (string) ($attempt->preferred_program_code ?? ''),
            'result_readiness_status' => $currentResultDoc !== null ? ucfirst((string) $currentResultDoc->status) : 'Not Prepared',
            'result_issued_status' => $currentRelease !== null ? 'Issued' : 'Not Issued',
            'result_issued_at' => $currentRelease?->released_at?->format('F j, Y g:i A') ?? '',
            'room_name' => (string) ($session?->room?->name ?? $session?->room?->code ?? ''),
            'clearance_status' => $receipt?->status === AdmissionClearanceReceipt::STATUS_CONFIRMED ? 'Confirmed' : '',
            'receipt_number' => (string) ($receipt?->receipt_number ?? ''),
            'confirmed_at' => $receipt?->confirmed_at?->format('F j, Y g:i A') ?? '',
            'verified_by' => (string) ($receipt?->confirmedBy?->name ?? ''),
            'row_no' => $rowNo,
            'qualifiers' => [[
                'row_no' => $rowNo,
                'reference_code' => $referenceCode,
                'applicant_name' => $applicantName,
                'strand' => (string) ($attempt->strand ?? ''),
                'gwa' => $gwa,
                'program_code' => $programCode,
                'admission_status' => ucfirst(str_replace('_', ' ', (string) $attempt->status)),
                'accepted_at' => $attempt->accepted_at?->format('Y-m-d') ?? '',
            ]],
        ];
    }

    /** @param array<string,mixed>|null $builder @return array<string,string> */
    private function pinnedImageHashes(?array $builder): array
    {
        if (($builder['branding_layout_version'] ?? null) !== 1) {
            return [];
        }
        $hashes = [];
        foreach ($builder['components'] ?? [] as $component) {
            if (! is_array($component) || ($component['type'] ?? null) !== 'image') {
                continue;
            }
            $assetId = data_get($component, 'props.asset_id');
            $sha256 = data_get($component, 'props.sha256');
            abort_unless(is_string($assetId) && Str::isUuid($assetId)
                && is_string($sha256) && preg_match('/^[a-f0-9]{64}$/D', $sha256) === 1,
                409,
                'The queued report image identity is invalid.');
            $hashes[$assetId] = $sha256;
        }
        ksort($hashes);

        return $hashes;
    }

    private function templateHtml(
        ReportTemplate $template,
        DocumentBlueprintCompiler $compiler,
        mixed $builder = null,
    ): string {
        $blueprint = $builder ?? $template->builder_json;
        if (is_array($blueprint) && ! empty($blueprint['components'])) {
            $compiled = $compiler->compile(ResultSheetBuilderSchema::normalize($blueprint));
            $html = is_array($compiled) ? (string) ($compiled['html'] ?? '') : (string) $compiled;
            if (trim($html) !== '') {
                return $html;
            }
        }
        foreach ([$template->compiled_html, $template->content] as $html) {
            if (is_string($html) && trim($html) !== '') {
                return $html;
            }
        }

        throw new RuntimeException('document_template_html_unavailable');
    }

    /** @return list<string> */
    private function repeatingRegions(ReportTemplate $template): array
    {
        $surface = DocumentSurfaceRegistry::resolve((string) $template->surface_key);

        return $surface?->repeatingRegions() ?? [];
    }

    private function releaseItemForRetry(string $claim): void
    {
        PrintJobItem::query()->where('print_job_id', $this->printJobId)->whereKey($this->itemId)
            ->where('claim_token', $claim)
            ->where('status', PrintJobItem::STATUS_FILLING)
            ->update([
                'status' => PrintJobItem::STATUS_QUEUED,
                'claim_token' => null,
                'claimed_at' => null,
                'claim_expires_at' => null,
                'safe_error' => 'document_item_render_failed',
            ]);
    }
}
