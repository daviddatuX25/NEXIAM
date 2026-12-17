<?php

namespace App\AdmissionEngine\Support;

use App\Admission\Support\AttemptProgramFacts;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Providers\TabFmRegressionClient;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Support\ConsultationScoreProjection;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Department;
use App\Models\Foundation\Program;
use App\Models\User;
use App\ProgramHead\Queries\ProgramHeadApplicantQueries;
use App\Staffing\Support\StaffAuthorityFence;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class CmiContextBuilder
{
    public function __construct(
        private CmiBenchmarkContext $dataset,
        private StaffAuthorityFence $staffFence,
        private CapabilityAuthorizer $capabilities,
        private GovernanceAuthorizer $governance,
        private ProgramHeadApplicantQueries $programHeadCases,
        private ConsultationScoreProjection $scoreProjection,
        private BenchmarkSuccessorDraftProtocol $protocol,
        private TabFmRegressionClient $regressionReadiness,
    ) {}

    /** @return array<string,mixed>|null */
    public function fullContextSnapshotFor(AdmissionAttempt $attempt): ?array
    {
        return $this->dataset->forAttempt($attempt);
    }

    /** @return array{envelope:?array<string,mixed>,comparisons:array<string,mixed>,identity:array<string,mixed>,digest:string,status_digest:string,source:array<string,mixed>,program:array{id:int,code:string,name:string},model_ready:bool,model_unavailable_reason:?string,readiness:array{ready:bool,blockers:list<array{code:string,message:string}>},private:array<string,mixed>} */
    public function capture(User $actor, AdmissionAttempt $attempt, Program $program, ?string $draftRevisionIdentity = null, ?Closure $resolveExisting = null, ?Closure $recordCapture = null): array
    {
        $this->protocol->requireOutermostTransaction();

        return DB::transaction(function () use ($actor, $attempt, $program, $draftRevisionIdentity, $resolveExisting, $recordCapture): array {
            $this->protocol->lockTimeout();
            $fence = $this->staffFence->lock($actor);
            $freshActor = $fence['actor'];
            $institutionId = (int) $fence['institution_id'];
            $candidateAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
            if ((int) $candidateAttempt->institution_id !== $institutionId) {
                throw new AuthorizationException('The synthetic CMI case is outside the current institution.');
            }
            $lockedAttempt = AdmissionAttempt::query()->whereKey($attempt->getKey())
                ->where('institution_id', $institutionId)->lockForUpdate()->firstOrFail();
            $freshProgram = Program::query()->whereKey($program->getKey())->where('institution_id', $institutionId)->first();
            $cycle = AcademicCycle::query()->whereKey($lockedAttempt->academic_cycle_id)
                ->where('institution_id', $institutionId)->first();
            if ($freshProgram === null || $cycle === null || ! $cycle->is_active
                || ! $this->cycleScopeAllows($freshActor, $institutionId, $cycle)
                || (int) $lockedAttempt->institution_id !== $institutionId
                || (int) $freshProgram->institution_id !== (int) $lockedAttempt->institution_id
                || (int) $freshProgram->getKey() !== (int) $program->getKey()
                || ! $freshProgram->is_active || ! $freshProgram->is_admission_offered) {
                throw new AuthorizationException('The synthetic CMI case or program is outside the current institution and cycle.');
            }
            $scoreVisible = $this->authorizeCase($freshActor, $lockedAttempt, $freshProgram, $cycle);
            $this->governance->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $freshProgram, $cycle);

            $manifest = $draftRevisionIdentity !== null
                ? $this->dataset->forDraftPreview($lockedAttempt)
                : $this->dataset->forAttempt($lockedAttempt);
            if ($manifest === null || (int) $manifest['institution_id'] !== $institutionId
                || (int) $manifest['academic_cycle_id'] !== (int) $cycle->getKey()
                || ! in_array((int) $freshProgram->getKey(), $manifest['program_ids'], true)) {
                throw new AuthorizationException('This case is not part of the owned synthetic CMI dataset.');
            }
            $existingCapture = $resolveExisting?->__invoke();
            if (is_array($existingCapture)) {
                return $existingCapture;
            }

            $sources = $this->verifiedSources($manifest, $freshProgram, $cycle, $draftRevisionIdentity);
            $score = $this->scoreProjection->forAttempt($lockedAttempt);
            $evidence = $this->evidenceSnapshot($lockedAttempt, $score);
            $numeric = $this->numericInputs($lockedAttempt, $score, $scoreVisible);
            $selectedProgramId = (int) $freshProgram->getKey();
            $features = [...CmiDefinition::METRICS,
                ...array_map(static fn (int $id): string => 'program_'.$id, $manifest['program_ids']),
                'education_not', 'education_less', 'education_good', 'education_highly'];
            $contextRows = [];
            $modelReady = ($manifest['complete'] ?? true) === true;
            foreach ($sources as $source) {
                $content = $source['revision']->content;
                $contexts = $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT]['profiles'] ?? null;
                if ($contexts === null && $source['revision']->authoring_version === 'successor-json-v6') {
                    $modelReady = false;

                    continue;
                }
                if (! is_array($contexts)) {
                    $modelReady = false;

                    continue;
                }
                if ($contexts === []) {
                    $modelReady = false;

                    continue;
                }
                $profiles = $content['profiles'] ?? [];
                if (! is_array($profiles)) {
                    $modelReady = false;

                    continue;
                }
                $profileIds = array_keys($contexts);
                sort($profileIds, SORT_STRING);
                foreach ($profileIds as $profileId) {
                    $context = $contexts[$profileId];
                    $profile = $profiles[$profileId] ?? null;
                    if (! is_array($profile) || ! is_array($context)) {
                        $modelReady = false;

                        continue;
                    }
                    $pathway = $context['pathway'] ?? null;
                    $category = $context['category'] ?? null;
                    if (! in_array($pathway, ['new', 'transferee'], true)
                        || ! in_array($category, CmiDefinition::CATEGORIES, true)) {
                        $modelReady = false;
                    }
                    $values = $profile['values'] ?? [];
                    $target = $profile['target_y'] ?? null;
                    $rowValues = [];
                    foreach (CmiDefinition::METRICS as $metric) {
                        $value = is_array($values) ? ($values[$metric] ?? null) : null;
                        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                            $rowValues[] = null;
                            $modelReady = false;
                        } else {
                            if ((float) $value < 0.0 || (float) $value > 100.0) {
                                $modelReady = false;
                            }
                            $rowValues[] = (float) $value;
                        }
                    }
                    $targetValue = (is_int($target) || is_float($target)) && is_finite((float) $target)
                        ? (float) $target
                        : null;
                    if ($targetValue === null || $targetValue < 0.0 || $targetValue > 1.0) {
                        $modelReady = false;
                    }
                    foreach ($manifest['program_ids'] as $programId) {
                        $rowValues[] = (int) $programId === (int) $source['program_id'] ? 1 : 0;
                    }
                    foreach (CmiDefinition::CATEGORIES as $candidateCategory) {
                        $rowValues[] = $category === $candidateCategory ? 1 : 0;
                    }
                    $contextRows[] = ['values' => $rowValues, 'target_y' => $targetValue];
                }
            }
            if ($contextRows === []) {
                $modelReady = false;
            }

            $currentSource = collect($sources)->firstWhere('program_id', $selectedProgramId);
            $selectedEducation = $manifest['education_by_attempt'][(string) $lockedAttempt->getKey()][(string) $selectedProgramId] ?? ['pathway' => $lockedAttempt->applicant_type, 'category' => null];
            if (isset($currentSource['revision']->content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL])) {
                $selectedEducation = $this->educationProposal($lockedAttempt, $currentSource['revision']->content);
            }
            if (! is_array($selectedEducation)) {
                throw new BenchmarkDraftConflict('synthetic_education_invalid', 'The owned synthetic case has no education scenario.');
            }
            if (! in_array($selectedEducation['pathway'] ?? null, ['new', 'transferee'], true)
                || ! in_array($selectedEducation['category'] ?? null, CmiDefinition::CATEGORIES, true)) {
                $modelReady = false;
            }
            $queryValues = [];
            foreach (CmiDefinition::METRICS as $metric) {
                $value = $numeric['values'][$metric];
                if ($value === null || $numeric['scales'][$metric] === null
                    || $value < 0.0 || $value > 100.0) {
                    $modelReady = false;
                }
                $queryValues[] = $value;
            }
            foreach ($manifest['program_ids'] as $programId) {
                $queryValues[] = (int) $programId === $selectedProgramId ? 1 : 0;
            }
            foreach (CmiDefinition::CATEGORIES as $category) {
                $queryValues[] = ($selectedEducation['category'] ?? null) === $category ? 1 : 0;
            }
            $requestId = (string) Str::uuid();
            $envelope = [
                'protocol' => 'tabfm-regression-matrix-v1',
                'request_id' => $requestId,
                'input_contract_identity' => CmiDefinition::IDENTITY,
                'target_definition_identity' => CmiDefinition::TARGET,
                'processing_purpose' => CmiDefinition::PURPOSE,
                'feature_keys' => $features,
                'context_exemplars' => $contextRows,
                'queries' => [['values' => $queryValues]],
            ];
            $selectedRevision = $currentSource['revision'];
            $comparison = $this->comparisonFor($numeric, $selectedRevision->content, $selectedEducation, ($manifest['is_published_successor'] ?? false) === true);
            $source = [
                'draft_identity' => (string) $currentSource['draft_identity'],
                'revision_identity' => (string) $selectedRevision->revision_identity,
                'version' => (int) $selectedRevision->version,
                'content_sha256' => (string) $selectedRevision->content_sha256,
                ...(($manifest['is_published_successor'] ?? false) === true ? [
                    'benchmark_set_id' => $manifest['benchmark_set_id'],
                    'benchmark_set_version' => $manifest['benchmark_set_version'],
                    'activation_id' => $manifest['activation_id'],
                    'publication_manifest_sha256' => $manifest['publication_manifest_sha256'],
                ] : []),
            ];
            $statusDigest = $this->statusContextDigest(
                (string) $manifest['manifest_sha256'],
                $this->evidenceDigest($evidence),
                $source,
                $selectedEducation,
            );
            $modelConfigFingerprint = $this->modelConfigurationFingerprint();
            $identity = [
                'actor_id' => (int) $freshActor->getKey(),
                'purpose' => CmiDefinition::PURPOSE,
                'dataset_identity' => $manifest['dataset_identity'],
                'dataset_operation_id' => $manifest['operation_id'],
                'benchmark_set_id' => $manifest['benchmark_set_id'] ?? null,
                'benchmark_set_version' => $manifest['benchmark_set_version'] ?? null,
                'activation_id' => $manifest['activation_id'] ?? null,
                'publication_manifest_sha256' => $manifest['publication_manifest_sha256'] ?? null,
                'model' => 'tabfm-regression-matrix-v1',
                'model_config_sha256' => $modelConfigFingerprint,
                'inputs_sha256' => hash('sha256', json_encode($queryValues, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)),
                'evidence_sha256' => $this->evidenceDigest($evidence),
                'source_sha256' => $this->sourceDigest($sources),
                'protocol' => $envelope['protocol'],
                'request_uuid' => $requestId,
            ];
            $digest = hash('sha256', json_encode([$envelope, $source, $identity], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

            $readiness = $this->readiness(
                $lockedAttempt,
                $currentSource['revision']->content,
                $numeric,
                $manifest['complete'] === true,
                $this->profilesReady($sources),
                count($features),
                count($contextRows),
            );
            if (! $modelReady && $readiness['ready']) {
                $readiness = [
                    'ready' => false,
                    'blockers' => [[
                        'code' => 'profile_context_incomplete',
                        'message' => 'The captured profile or education context did not pass the complete inference checks.',
                    ]],
                ];
            }
            $captured = [
                'practice_data' => $this->dataset->isFictional($lockedAttempt),
                'envelope' => $modelReady && $readiness['ready'] ? $envelope : null,
                'comparisons' => $comparison,
                'identity' => $identity,
                'digest' => $digest,
                'status_digest' => $statusDigest,
                'basis' => [
                    'evidence_sha256' => $identity['evidence_sha256'],
                    'context_sha256' => $manifest['manifest_sha256'],
                    'schema_identity' => CmiDefinition::IDENTITY,
                ],
                'source' => $source,
                'program' => [
                    'id' => (int) $freshProgram->getKey(),
                    'code' => (string) $freshProgram->code,
                    'name' => (string) $freshProgram->name,
                ],
                'model_ready' => $readiness['ready'],
                'model_unavailable_reason' => $readiness['ready'] ? null : $readiness['blockers'][0]['code'],
                'readiness' => $readiness,
                'private' => [
                    'attempt_id' => (int) $lockedAttempt->getKey(),
                    'program_id' => $selectedProgramId,
                    'manifest_sha256' => $manifest['manifest_sha256'],
                    'sources' => $this->sourcePins($sources),
                    'score_sha256' => $identity['evidence_sha256'],
                    'score_visible' => $scoreVisible,
                    'evidence' => $evidence,
                    'actor_id' => (int) $freshActor->getKey(),
                    'education_identity' => $selectedEducation,
                    'status_context_digest' => $statusDigest,
                    'preview_revision_identity' => $draftRevisionIdentity,
                    'model_config_sha256' => $modelConfigFingerprint,
                ],
            ];

            if (! $readiness['ready']) {
                throw ValidationException::withMessages([
                    'readiness' => collect($readiness['blockers'])->pluck('code')->all(),
                ]);
            }

            return $recordCapture?->__invoke($captured) ?? $captured;
        });
    }

    public function authorizeRecordedAccess(User $actor, AdmissionAttempt $attempt, Program $program, ?Closure $onAuthorized = null): mixed
    {
        return $this->recordedAccess($actor, $attempt, $program, $onAuthorized, false);
    }

    public function authorizeRecordedRead(User $actor, AdmissionAttempt $attempt, Program $program, ?Closure $onAuthorized = null): mixed
    {
        return $this->recordedAccess($actor, $attempt, $program, $onAuthorized, true);
    }

    /**
     * Reauthorize a persisted applicant's pinned course set under one read or
     * write fence, keeping case, course, and cycle authority stable through
     * the supplied projection or join callback.
     *
     * @param  list<int|string>  $programIds
     * @param  Closure(bool, AdmissionAttempt, AcademicCycle): mixed  $onAuthorized
     */
    public function authorizeRecordedCourses(
        User $actor,
        AdmissionAttempt $attempt,
        array $programIds,
        Closure $onAuthorized,
        bool $exclusive = false,
    ): mixed {
        if ($programIds === []) {
            throw new AuthorizationException('Current CMI case and course access could not be confirmed.');
        }
        $this->protocol->requireOutermostTransaction();

        return DB::transaction(function () use ($actor, $attempt, $programIds, $onAuthorized, $exclusive): mixed {
            $this->protocol->lockTimeout();
            $fence = $exclusive ? $this->staffFence->lock($actor) : $this->staffFence->lockForRead($actor);
            $institutionId = (int) $fence['institution_id'];
            $candidateAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
            if ((int) $candidateAttempt->institution_id !== $institutionId) {
                throw new AuthorizationException('The recorded case is outside the current institution.');
            }
            $lockedAttempt = AdmissionAttempt::query()
                ->whereKey($candidateAttempt->getKey())
                ->where('institution_id', $institutionId)
                ->lock($exclusive)
                ->firstOrFail();
            $cycle = AcademicCycle::query()
                ->whereKey($lockedAttempt->academic_cycle_id)
                ->where('institution_id', $institutionId)
                ->lock($exclusive)
                ->first();
            if ($cycle === null || ! $cycle->is_active) {
                throw new AuthorizationException('The recorded case is outside the current academic cycle.');
            }
            if (! $this->cycleScopeAllows($fence['actor'], $institutionId, $cycle)) {
                throw new AuthorizationException('The recorded case is outside the actor’s current academic cycle.');
            }

            $programs = Program::query()
                ->where('institution_id', $institutionId)
                ->orderBy('id')
                ->lock($exclusive)
                ->get()
                ->filter(static fn (Program $program): bool => $program->is_active && $program->is_admission_offered)
                ->keyBy(static fn (Program $program): int => (int) $program->getKey());
            // actorScope() derives Dean-owned program scope from these rows.
            Department::query()
                ->where('institution_id', $institutionId)
                ->orderBy('id')
                ->lock($exclusive)
                ->get();
            $pinnedIds = [];
            $scopeChanged = false;
            foreach ($programIds as $programId) {
                $validatedId = filter_var($programId, FILTER_VALIDATE_INT);
                if ($validatedId === false || $validatedId < 1 || isset($pinnedIds[$validatedId])) {
                    $scopeChanged = true;

                    continue;
                }
                $pinnedIds[$validatedId] = true;
            }

            $authorizedPinnedCount = 0;
            foreach (array_keys($pinnedIds) as $programId) {
                $program = $programs->get($programId);
                if ($program === null) {
                    $scopeChanged = true;

                    continue;
                }
                try {
                    $this->authorizeRecordedCourseWithinScope($fence['actor'], $lockedAttempt, $program, $cycle);
                    $authorizedPinnedCount++;
                } catch (AuthorizationException) {
                    $scopeChanged = true;
                }
            }

            if ($authorizedPinnedCount === 0) {
                $hasCurrentCourseAccess = false;
                foreach ($programs as $program) {
                    if (isset($pinnedIds[(int) $program->getKey()])) {
                        continue;
                    }
                    try {
                        $this->authorizeRecordedCourseWithinScope($fence['actor'], $lockedAttempt, $program, $cycle);
                        $hasCurrentCourseAccess = true;

                        break;
                    } catch (AuthorizationException) {
                        continue;
                    }
                }
                if (! $hasCurrentCourseAccess) {
                    throw new AuthorizationException('Current access to this case and at least one offered course could not be confirmed.');
                }
                $scopeChanged = true;
            }

            return $onAuthorized($scopeChanged, $lockedAttempt, $cycle);
        });
    }

    private function authorizeRecordedCourseWithinScope(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        AcademicCycle $cycle,
    ): void {
        $this->authorizeCase($actor, $attempt, $program, $cycle);
        $this->governance->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, $program, $cycle, false);
        $this->governance->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $cycle);
    }

    private function recordedAccess(User $actor, AdmissionAttempt $attempt, Program $program, ?Closure $onAuthorized, bool $shared): mixed
    {
        $this->protocol->requireOutermostTransaction();

        return DB::transaction(function () use ($actor, $attempt, $program, $onAuthorized, $shared): mixed {
            $this->protocol->lockTimeout();
            $fence = $shared ? $this->staffFence->lockForRead($actor) : $this->staffFence->lock($actor);
            $institutionId = (int) $fence['institution_id'];
            $candidate = AdmissionAttempt::query()->findOrFail($attempt->getKey());
            if ((int) $candidate->institution_id !== $institutionId) {
                throw new AuthorizationException('The recorded case is outside the current institution.');
            }
            $lockedAttempt = AdmissionAttempt::query()->whereKey($candidate->getKey())->lock(! $shared)->firstOrFail();
            $freshProgram = Program::query()->whereKey($program->getKey())->where('institution_id', $institutionId)->first();
            $cycle = AcademicCycle::query()->whereKey($lockedAttempt->academic_cycle_id)->where('institution_id', $institutionId)->first();
            if ($freshProgram === null || $cycle === null) {
                throw new AuthorizationException('The recorded course or academic cycle is outside current scope.');
            }
            $this->authorizeCase($fence['actor'], $lockedAttempt, $freshProgram, $cycle);
            $this->governance->authorize($fence['actor'], CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, $freshProgram, $cycle, false);

            return $onAuthorized?->__invoke();
        });
    }

    /** @return array{comparisons:array<string,mixed>,source:?array<string,mixed>,digest:?string,basis:?array<string,mixed>,program:array{id:int,code:string,name:string},practice_data:bool,availability:array{status:string,reason:?string},readiness:array{ready:bool,blockers:list<array{code:string,message:string,remedy_url?:string,remedy_label?:string}>},execution:array{allowed:bool,reason:?string},provider_availability:array{status:string,reason:?string}} */
    public function captureComparison(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        ?string $draftRevisionIdentity = null,
        ?array $fullContextSnapshot = null,
        ?Closure $onFresh = null,
    ): array {

        return DB::transaction(function () use ($actor, $attempt, $program, $draftRevisionIdentity, $fullContextSnapshot, $onFresh): array {
            $this->protocol->lockTimeout();
            $fence = $this->staffFence->lockForRead($actor);
            $freshActor = $fence['actor'];
            $institutionId = (int) $fence['institution_id'];
            $candidateAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
            if ((int) $candidateAttempt->institution_id !== $institutionId) {
                throw new AuthorizationException('The synthetic CMI case is outside the current institution.');
            }
            $lockedAttempt = AdmissionAttempt::query()->whereKey($attempt->getKey())
                ->where('institution_id', $institutionId)->sharedLock()->firstOrFail();
            $freshProgram = Program::query()->whereKey($program->getKey())
                ->where('institution_id', $institutionId)->first();
            $cycle = AcademicCycle::query()->whereKey($lockedAttempt->academic_cycle_id)
                ->where('institution_id', $institutionId)->first();
            if ($freshProgram === null || $cycle === null || ! $cycle->is_active
                || ! $this->cycleScopeAllows($freshActor, $institutionId, $cycle)
                || (int) $lockedAttempt->institution_id !== (int) $fence['institution_id']
                || ! $freshProgram->is_active || ! $freshProgram->is_admission_offered) {
                throw new AuthorizationException('The synthetic CMI comparison is outside the current institution and cycle.');
            }
            $scoreVisible = $this->authorizeCase($freshActor, $lockedAttempt, $freshProgram, $cycle);
            $this->governance->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, $freshProgram, $cycle);
            try {
                $currentFullContext = $draftRevisionIdentity !== null
                    ? $this->dataset->forDraftPreview($lockedAttempt)
                    : $this->dataset->forAttempt($lockedAttempt);
            } catch (BenchmarkDraftConflict) {
                $currentFullContext = null;
            }
            $fullContextCandidate = $fullContextSnapshot;
            $contextSnapshotStale = false;
            if ($fullContextCandidate === null) {
                $fullContextCandidate = $currentFullContext;
            } elseif ($currentFullContext === null
                || ! hash_equals((string) ($currentFullContext['manifest_sha256'] ?? ''), (string) ($fullContextCandidate['manifest_sha256'] ?? ''))) {
                $contextSnapshotStale = true;
                $fullContextCandidate = null;
            }
            if (is_array($fullContextCandidate)
                && ((int) ($fullContextCandidate['institution_id'] ?? 0) !== $institutionId
                    || (int) ($fullContextCandidate['academic_cycle_id'] ?? 0) !== (int) $cycle->getKey())) {
                $fullContextCandidate = null;
            }

            $manifest = $draftRevisionIdentity !== null
                ? $this->dataset->forSelectedProgram($lockedAttempt, $freshProgram)
                : ($currentFullContext ?? $this->dataset->forActiveSelectedProgram($lockedAttempt, $freshProgram));

            if ($manifest === null) {
                $capture = [
                    'comparisons' => [
                        'aptitude' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                        'education' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                        'gwa' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                    ],
                    'source' => null,
                    'digest' => null,
                    'basis' => null,
                    '_benchmark_context' => $fullContextCandidate,
                    'program' => ['id' => (int) $freshProgram->getKey(), 'code' => (string) $freshProgram->code, 'name' => (string) $freshProgram->name],
                    'practice_data' => $this->dataset->isFictional($lockedAttempt),
                    'availability' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                    'readiness' => ['ready' => false, 'blockers' => [['code' => 'selected_course_source_unavailable', 'message' => 'The selected course source is unavailable.']]],
                    'execution' => ['allowed' => false, 'reason' => 'selected_course_source_unavailable'],
                ];

                return $onFresh?->__invoke($capture) ?? $capture;
            }
            $sourcePin = collect($manifest['baseline_sources'])->firstWhere('program_id', (int) $freshProgram->getKey());
            if (! is_array($sourcePin)) {
                $capture = [
                    'comparisons' => [
                        'aptitude' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                        'education' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                        'gwa' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                    ],
                    'source' => null,
                    'digest' => null,
                    'basis' => null,
                    'program' => ['id' => (int) $freshProgram->getKey(), 'code' => (string) $freshProgram->code, 'name' => (string) $freshProgram->name],
                    'practice_data' => $this->dataset->isFictional($lockedAttempt),
                    'availability' => ['status' => 'held', 'reason' => 'selected_course_source_unavailable'],
                    'readiness' => ['ready' => false, 'blockers' => [['code' => 'selected_course_source_unavailable', 'message' => 'The selected course source is unavailable.']]],
                    'execution' => ['allowed' => false, 'reason' => 'selected_course_source_unavailable'],
                ];

                return $onFresh?->__invoke($capture) ?? $capture;
            }
            $sourceRow = ($manifest['is_published_successor'] ?? false) === true
                ? $this->verifiedSource($manifest, $freshProgram, $cycle, $sourcePin, null)
                : $this->verifiedCurrentSource($manifest, $freshProgram, $cycle, $sourcePin, $draftRevisionIdentity);
            $score = $this->scoreProjection->forAttempt($lockedAttempt);
            $numeric = $this->numericInputs($lockedAttempt, $score, $scoreVisible);
            $education = isset($sourceRow['revision']->content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL])
                ? $this->educationProposal($lockedAttempt, $sourceRow['revision']->content)
                : (['pathway' => $lockedAttempt->applicant_type, 'category' => null]);
            $comparisons = $this->comparisonFor($numeric, $sourceRow['revision']->content, $education, ($manifest['is_published_successor'] ?? false) === true);
            $source = [
                'draft_identity' => $sourceRow['draft_identity'],
                'revision_identity' => (string) $sourceRow['revision']->revision_identity,
                'version' => (int) $sourceRow['revision']->version,
                'content_sha256' => (string) $sourceRow['revision']->content_sha256,
                ...(($manifest['is_published_successor'] ?? false) === true ? [
                    'benchmark_set_id' => $manifest['benchmark_set_id'],
                    'benchmark_set_version' => $manifest['benchmark_set_version'],
                    'activation_id' => $manifest['activation_id'],
                    'publication_manifest_sha256' => $manifest['publication_manifest_sha256'],
                ] : []),
            ];
            $fullContext = null;
            $candidateFullContext = $fullContextCandidate;
            if (is_array($candidateFullContext)
                && ($candidateFullContext['complete'] ?? false) === true
                && (int) ($candidateFullContext['institution_id'] ?? 0) === $institutionId
                && (int) ($candidateFullContext['academic_cycle_id'] ?? 0) === (int) $cycle->getKey()) {
                $fullSelectedPin = collect($candidateFullContext['baseline_sources'] ?? [])
                    ->firstWhere('program_id', (int) $freshProgram->getKey());
                if (is_array($fullSelectedPin)
                    && $fullSelectedPin['revision_identity'] === $source['revision_identity']
                    && hash_equals((string) $fullSelectedPin['content_sha256'], $source['content_sha256'])) {
                    $fullContext = $candidateFullContext;
                }
            }

            $evidence = $this->evidenceSnapshot($lockedAttempt, $score);
            $evidenceDigest = $this->evidenceDigest($evidence);
            $basis = [
                'evidence_sha256' => $evidenceDigest,
                'context_sha256' => $fullContext['manifest_sha256'] ?? null,
                'schema_identity' => CmiDefinition::IDENTITY,
            ];
            $digest = $fullContext === null ? null : $this->statusContextDigest(
                (string) $fullContext['manifest_sha256'],
                $evidenceDigest,
                $source,
                $education,
            );
            $programData = ['id' => (int) $freshProgram->getKey(), 'code' => (string) $freshProgram->code, 'name' => (string) $freshProgram->name];
            $profileContextReady = false;
            $featureCount = 0;
            $contextRows = 0;
            if ($fullContext !== null) {
                $profileCache = once(static fn (): \stdClass => new \stdClass);
                $profileCache->contexts ??= [];
                $profileCacheKey = ($fullContext['is_published_successor'] ?? false) === true
                    ? (string) $fullContext['manifest_sha256']
                    : null;
                $cachedProfile = $profileCacheKey === null ? null : ($profileCache->contexts[$profileCacheKey] ?? null);
                if (is_array($cachedProfile)) {
                    [$profileContextReady, $featureCount, $contextRows] = $cachedProfile;
                } else {
                    try {
                        $profileSources = $this->verifiedSources(
                            $fullContext,
                            $freshProgram,
                            $cycle,
                            $source['revision_identity'],
                        );
                        $profileContextReady = $this->profilesReady($profileSources);
                        if ($profileContextReady) {
                            $featureCount = count(CmiDefinition::METRICS)
                                + count($fullContext['program_ids'])
                                + count(CmiDefinition::CATEGORIES);
                            $contextRows = $this->profileContextRowCount($profileSources);
                        }
                        if ($profileCacheKey !== null) {
                            if (count($profileCache->contexts) >= 8) {
                                array_shift($profileCache->contexts);
                            }
                            $profileCache->contexts[$profileCacheKey] = [$profileContextReady, $featureCount, $contextRows];
                        }
                    } catch (BenchmarkDraftConflict) {
                        $profileContextReady = false;
                    }
                }
            }

            $readiness = $this->readiness(
                $lockedAttempt,
                $sourceRow['revision']->content,
                $numeric,
                $fullContext !== null,
                $profileContextReady,
                $featureCount,
                $contextRows,
                includeProviderReadiness: false,
            );
            $readiness = $this->withAuthorizedRemedies($readiness, $freshActor, $lockedAttempt, $freshProgram, $cycle);

            $executionReadiness = $this->readiness(
                $lockedAttempt,
                $sourceRow['revision']->content,
                $numeric,
                $fullContext !== null,
                $profileContextReady,
                $featureCount,
                $contextRows,
            );
            $dataBlockerCodes = array_column($readiness['blockers'], 'code');
            $providerBlockers = array_values(array_filter(
                $executionReadiness['blockers'],
                static fn (array $blocker): bool => ! in_array($blocker['code'], $dataBlockerCodes, true),
            ));
            $providerReadiness = ['ready' => $providerBlockers === [], 'blockers' => $providerBlockers];
            $dataReason = $readiness['blockers'][0]['code'] ?? null;
            $providerReason = $providerReadiness['blockers'][0]['code'] ?? null;

            $capture = compact('comparisons', 'source', 'digest', 'basis', 'readiness') + [
                'program' => $programData,
                'practice_data' => $this->dataset->isFictional($lockedAttempt),
                'availability' => [
                    'status' => $contextSnapshotStale ? 'held' : 'available',
                    'reason' => $contextSnapshotStale ? 'published_context_changed' : null,
                ],
                '_freshness' => ['education_identity' => $education],
                'provider_availability' => [
                    'status' => $providerReadiness['ready'] ? 'available' : 'unavailable',
                    'reason' => $providerReason,
                ],
                'execution' => [
                    'allowed' => $readiness['ready'] && $providerReadiness['ready'],
                    'reason' => $dataReason ?? $providerReason,
                ],
            ];

            return $onFresh?->__invoke($capture) ?? $capture;
        });
    }

    /** @param array<string,mixed> $capture */
    public function recheck(User $actor, AdmissionAttempt $attempt, Program $program, array $capture, ?Closure $onFresh = null): void
    {
        $this->protocol->requireOutermostTransaction();
        DB::transaction(function () use ($actor, $attempt, $program, $capture, $onFresh): void {
            if ((int) ($capture['private']['actor_id'] ?? 0) !== (int) $actor->getKey()
                || (int) ($capture['private']['attempt_id'] ?? 0) !== (int) $attempt->getKey()
                || (int) ($capture['private']['program_id'] ?? 0) !== (int) $program->getKey()) {
                throw new AuthorizationException('Synthetic CMI capture identity does not match this request.');
            }
            $this->protocol->lockTimeout();
            $fence = $this->staffFence->lock($actor);
            $freshActor = $fence['actor'];
            $institutionId = (int) $fence['institution_id'];
            $candidateAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
            if ((int) $candidateAttempt->institution_id !== $institutionId) {
                throw new AuthorizationException('The synthetic CMI case is outside the current institution.');
            }
            $lockedAttempt = AdmissionAttempt::query()->whereKey($attempt->getKey())
                ->where('institution_id', $institutionId)->lockForUpdate()->firstOrFail();
            $freshProgram = Program::query()->whereKey($program->getKey())
                ->where('institution_id', $institutionId)->first();
            $cycle = AcademicCycle::query()->whereKey($lockedAttempt->academic_cycle_id)
                ->where('institution_id', $institutionId)->first();
            if ($freshProgram === null || $cycle === null || ! $cycle->is_active
                || ! $this->cycleScopeAllows($freshActor, $institutionId, $cycle)
                || (int) $lockedAttempt->institution_id !== (int) $fence['institution_id']
                || ! $freshProgram->is_active || ! $freshProgram->is_admission_offered) {
                throw new AuthorizationException('Synthetic CMI access scope changed during evaluation.');
            }
            $scoreVisible = $this->authorizeCase($freshActor, $lockedAttempt, $freshProgram, $cycle);
            if ($scoreVisible !== ($capture['private']['score_visible'] ?? null)) {
                throw new BenchmarkDraftConflict('synthetic_case_visibility_changed', 'Current access to the recorded scores changed during evaluation.');
            }
            $this->governance->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $freshProgram, $cycle);
            if (! hash_equals(
                (string) ($capture['private']['model_config_sha256'] ?? ''),
                $this->modelConfigurationFingerprint(),
            )) {
                throw new BenchmarkDraftConflict('synthetic_model_authority_changed', 'Regression rights or model configuration changed during evaluation.');
            }
            $manifest = $this->dataset->forAttempt($lockedAttempt);
            if ($manifest === null || $manifest['manifest_sha256'] !== ($capture['private']['manifest_sha256'] ?? null)) {
                throw new BenchmarkDraftConflict('synthetic_dataset_changed', 'The synthetic dataset changed during evaluation.');
            }
            $sources = $this->verifiedSources($manifest, $freshProgram, $cycle, $capture['private']['preview_revision_identity'] ?? null);
            if ($this->sourcePins($sources) !== ($capture['private']['sources'] ?? null)) {
                throw new BenchmarkDraftConflict('synthetic_source_changed', 'A pinned source revision changed during evaluation.');
            }
            $score = $this->scoreProjection->forAttempt($lockedAttempt);
            $evidence = $this->evidenceSnapshot($lockedAttempt, $score);
            if (! hash_equals((string) ($capture['private']['score_sha256'] ?? ''), $this->evidenceDigest($evidence))) {
                throw new BenchmarkDraftConflict('synthetic_evidence_changed', 'Recorded evidence changed during evaluation.');
            }
            $selectedSource = collect($sources)->firstWhere('program_id', (int) $freshProgram->getKey());
            if (! is_array($selectedSource)) {
                throw new BenchmarkDraftConflict('synthetic_source_changed', 'The selected course source is no longer in the current full context.');
            }
            $selectedRevision = $selectedSource['revision'];
            $source = [
                'draft_identity' => $selectedSource['draft_identity'],
                'revision_identity' => (string) $selectedRevision->revision_identity,
                'version' => (int) $selectedRevision->version,
                'content_sha256' => (string) $selectedRevision->content_sha256,
                ...(($manifest['is_published_successor'] ?? false) === true ? [
                    'benchmark_set_id' => $manifest['benchmark_set_id'],
                    'benchmark_set_version' => $manifest['benchmark_set_version'],
                    'activation_id' => $manifest['activation_id'],
                    'publication_manifest_sha256' => $manifest['publication_manifest_sha256'],
                ] : []),
            ];
            $education = isset($selectedRevision->content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL])
                ? $this->educationProposal($lockedAttempt, $selectedRevision->content)
                : ['pathway' => $lockedAttempt->applicant_type, 'category' => null];
            $statusDigest = $this->statusContextDigest(
                (string) $manifest['manifest_sha256'],
                $this->evidenceDigest($evidence),
                $source,
                $education,
            );
            if (! hash_equals((string) ($capture['private']['status_context_digest'] ?? ''), $statusDigest)) {
                throw new BenchmarkDraftConflict('synthetic_context_changed', 'The pinned CMI pair context changed during evaluation.');
            }
            $onFresh?->__invoke();
        });
    }

    /** @param list<array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision}> $sources */
    private function profilesReady(array $sources): bool
    {
        foreach ($sources as $source) {
            $content = $source['revision']->content;
            $contexts = $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT]['profiles'] ?? null;
            if (! is_array($contexts) || $contexts === []) {
                return false;
            }
            $profiles = $content['profiles'] ?? null;
            if (! is_array($profiles)) {
                return false;
            }
            foreach ($contexts as $profileId => $context) {
                $profile = $profiles[$profileId] ?? null;
                if (! is_array($profile) || ! is_array($context)
                    || ! in_array($context['pathway'] ?? null, ['new', 'transferee'], true)
                    || ! in_array($context['category'] ?? null, CmiDefinition::CATEGORIES, true)) {
                    return false;
                }
                $values = $profile['values'] ?? null;
                foreach (CmiDefinition::METRICS as $metric) {
                    $value = is_array($values) ? ($values[$metric] ?? null) : null;
                    if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)
                        || (float) $value < 0.0 || (float) $value > 100.0) {
                        return false;
                    }
                }
                $target = $profile['target_y'] ?? null;
                if ((! is_int($target) && ! is_float($target)) || ! is_finite((float) $target)
                    || (float) $target < 0.0 || (float) $target > 1.0) {
                    return false;
                }
            }
        }

        return $sources !== [];
    }

    /** @param list<array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision}> $sources */
    private function profileContextRowCount(array $sources): int
    {
        $rowCount = 0;
        foreach ($sources as $source) {
            $contexts = $source['revision']->content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT]['profiles'] ?? [];
            $rowCount += is_array($contexts) ? count($contexts) : 0;
        }

        return $rowCount;
    }

    /** @return list<array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision}> */
    private function verifiedSources(array $manifest, Program $selectedProgram, AcademicCycle $cycle, ?string $draftRevisionIdentity): array
    {
        $sources = [];
        foreach ($manifest['baseline_sources'] as $pin) {
            $sources[] = $this->verifiedSource($manifest, $selectedProgram, $cycle, $pin,
                (int) $pin['program_id'] === (int) $selectedProgram->getKey() ? $draftRevisionIdentity : null);
        }

        return $sources;
    }

    /** @param array<string,mixed> $pin @return array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision} */
    private function verifiedSource(
        array $manifest,
        Program $program,
        AcademicCycle $cycle,
        array $pin,
        ?string $draftRevisionIdentity,
    ): array {
        $draft = AdmissionBenchmarkDraft::query()->where('draft_identity', $pin['draft_identity'])
            ->where('program_id', $pin['program_id'])->where('institution_id', $manifest['institution_id'])
            ->where('academic_cycle_id', $manifest['academic_cycle_id'])->first();
        if ($draft === null || $draft->draft_protocol !== 'incomplete_successor') {
            throw new BenchmarkDraftConflict('synthetic_source_changed', 'A pinned source draft is missing or outside its declared scope.');
        }
        $published = ($manifest['is_published_successor'] ?? false) === true;
        $chain = $published ? null : $this->protocol->verifiedCurrentChain($draft);
        if ($published) {
            $revision = $this->protocol->verifiedPublishedRevision($draft, $pin);
            $revision = $this->dataset->projectPublishedRevision($revision, $pin['excluded_relationships']);
        } elseif ((int) $pin['program_id'] === (int) $program->getKey()) {
            if ($draftRevisionIdentity === null) {
                throw new BenchmarkDraftConflict('synthetic_preview_source_changed', 'Refresh comparisons before evaluating the exact current saved course context.');
            }
            $revision = $chain['current'];
            if ($revision === null || $revision->revision_identity !== $draftRevisionIdentity
                || ! in_array($revision->authoring_version, ['successor-json-v5', 'successor-json-v6'], true)) {
                throw new BenchmarkDraftConflict('synthetic_preview_source_changed', 'Only the exact current saved selected-program revision can be previewed.');
            }
        } else {
            $revision = $chain['revisions']->firstWhere('revision_identity', $pin['revision_identity']);
            if ($revision === null || ! in_array($revision->authoring_version, ['successor-json-v5', 'successor-json-v6'], true)
                || (int) $revision->version !== $pin['version']
                || ! hash_equals((string) $revision->content_sha256, (string) $pin['content_sha256'])) {
                throw new BenchmarkDraftConflict('synthetic_source_changed', 'A pinned source revision does not match its immutable baseline.');
            }
        }

        return [
            'program_id' => (int) $pin['program_id'],
            'draft_identity' => (string) $draft->draft_identity,
            'revision' => $revision,
            ...(($manifest['is_published_successor'] ?? false) === true
                ? ['excluded_relationships' => $pin['excluded_relationships']]
                : []),
        ];
    }

    /** @param array<string,mixed> $pin @return array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision} */
    private function verifiedCurrentSource(
        array $manifest,
        Program $program,
        AcademicCycle $cycle,
        array $pin,
        ?string $draftRevisionIdentity,
    ): array {
        $draft = AdmissionBenchmarkDraft::query()->where('draft_identity', $pin['draft_identity'])
            ->where('program_id', $pin['program_id'])->where('institution_id', $manifest['institution_id'])
            ->where('academic_cycle_id', $manifest['academic_cycle_id'])->first();
        if ($draft === null || $draft->draft_protocol !== 'incomplete_successor'
            || (int) $pin['program_id'] !== (int) $program->getKey()) {
            throw new BenchmarkDraftConflict('synthetic_source_changed', 'The selected program source draft is outside its pinned scope.');
        }
        $current = $this->protocol->verifiedCurrentChain($draft)['current'];
        if ($current === null || ! in_array($current->authoring_version, ['successor-json-v5', 'successor-json-v6'], true)
            || ($draftRevisionIdentity !== null && $current->revision_identity !== $draftRevisionIdentity)) {
            throw new BenchmarkDraftConflict('synthetic_preview_source_changed', 'The displayed selected-program source is no longer the exact current saved v5 revision.');
        }

        return ['program_id' => (int) $pin['program_id'], 'draft_identity' => (string) $draft->draft_identity, 'revision' => $current];
    }

    private function cycleScopeAllows(User $actor, int $institutionId, AcademicCycle $cycle): bool
    {
        $scope = $actor->actorScope();
        if ($scope->institutionId !== $institutionId) {
            return false;
        }

        return $scope->activeCycleCode === $cycle->code || $actor->isInstitutionalSuperadmin();
    }

    private function authorizeCase(User $actor, AdmissionAttempt $attempt, Program $program, AcademicCycle $cycle): bool
    {
        if ((int) $attempt->institution_id !== (int) $program->institution_id
            || (int) $attempt->academic_cycle_id !== (int) $cycle->getKey()
            || $attempt->status !== AdmissionAttempt::STATUS_ACCEPTED
            || ! AdmissionAttempt::query()->forWorkspace()->whereKey($attempt->getKey())->exists()) {
            throw new AuthorizationException('The accepted case is outside the selected institution, cycle or workspace.');
        }
        $scope = $actor->actorScope();
        $isSuperadmin = $actor->isInstitutionalSuperadmin();
        $guidance = ($scope->office === 'guidance' || $isSuperadmin) && (
            $this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, [
                'institution_id' => (int) $attempt->institution_id, 'office' => 'guidance',
            ])->allowed
            || $this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_SELECTION_MANAGE, [
                'institution_id' => (int) $attempt->institution_id, 'office' => 'guidance',
            ])->allowed
        );
        if ($guidance) {
            return AttemptProgramFacts::isResultReady($attempt) || AttemptProgramFacts::isResultReleased($attempt);
        }
        if (! $isSuperadmin && ($scope->office !== 'program' || ! in_array($program->code, $scope->programCodes, true))) {
            throw new AuthorizationException('The case is outside the current Program Head or Dean scope.');
        }
        $record = $this->programHeadCases->protectedRecord($attempt, $program, $actor);
        if (($record['tier'] ?? null) !== 'B') {
            throw new AuthorizationException('Protected program case access requires tier-B scope or an effective targeted referral.');
        }

        return true;
    }

    /** @param array<string,mixed> $score @return array{values:array<string,float|null>,scales:array<string,string|null>} */
    private function numericInputs(AdmissionAttempt $attempt, array $score, bool $scoreVisible): array
    {
        $values = array_fill_keys(CmiDefinition::METRICS, null);
        $scales = array_fill_keys(CmiDefinition::METRICS, null);
        $gwa = $attempt->gwa;
        if (is_numeric($gwa) && is_finite((float) $gwa)) {
            $values['gwa'] = (float) $gwa;
            $payload = is_array($attempt->payload) ? $attempt->payload : [];
            $supplemental = is_array($payload['supplemental_evidence'] ?? null) ? $payload['supplemental_evidence'] : [];
            $gwaMeta = is_array($supplemental['gwa_meta'] ?? null)
                ? $supplemental['gwa_meta']
                : (is_array($payload['gwa_meta'] ?? null) ? $payload['gwa_meta'] : []);
            if (($gwaMeta['scale'] ?? null) === 'percentage_100'
                && $values['gwa'] >= 0.0 && $values['gwa'] <= 100.0) {
                $scales['gwa'] = 'percentage_100';
            }
        }
        $conflicts = [];
        foreach ($scoreVisible ? ($score['series'] ?? []) : [] as $entry) {
            $rawCode = is_array($entry) ? ($entry['area_code'] ?? null) : null;
            $code = is_string($rawCode) ? BenchmarkInputSchema::canonicalConstructCode($rawCode) : null;
            if ($code === null || ! array_key_exists($code, $values) || $code === 'gwa'
                || ($entry['available'] ?? false) !== true || isset($conflicts[$code])) {
                continue;
            }
            $value = $entry['percentile'] ?? null;
            $unit = $entry['percentile_scale'] ?? $entry['scale'] ?? null;
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)
                || ! in_array($unit, ['percentile_rank', 'percentile'], true)) {
                continue;
            }
            $value = (float) $value;
            if ($values[$code] !== null && ($values[$code] !== $value || $scales[$code] !== $unit)) {
                $values[$code] = null;
                $scales[$code] = null;
                $conflicts[$code] = true;

                continue;
            }
            $values[$code] = $value;
            $scales[$code] = $unit;
        }

        return ['values' => $values, 'scales' => $scales];
    }

    /** @param array<string,mixed> $numeric @param array<string,mixed> $content @param array<string,mixed> $education @return array<string,mixed> */
    private function comparisonFor(array $numeric, array $content, array $education, bool $published = false): array
    {
        $bands = [];
        foreach (CmiDefinition::CATEGORIES as $category) {
            foreach (CmiDefinition::METRICS as $metric) {
                $range = $content['categories'][$category][$metric] ?? null;
                if (is_array($range) && array_key_exists('from', $range) && array_key_exists('to', $range)) {
                    $bands[$metric][$category] = $range;
                }
            }
        }

        $comparison = SyntheticCmiComparisons::for($numeric['values'], $numeric['scales'], $bands, $education, isset($content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL]));
        if (isset($content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL])) {
            $comparison['proposal_basis'] = $content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL];
            $comparison['proposal_basis']['publication_status'] = $published ? 'published' : 'unreviewed';
            $educationApproved = $published && in_array($education['category'] ?? null, CmiDefinition::CATEGORIES, true);
            $comparison['education']['source'] = $published ? 'published_successor' : 'unreviewed_source_qualified_proposal';
            $comparison['education']['review_status'] = $educationApproved ? 'approved_for_use' : ($published ? 'held' : 'unreviewed');
            $comparison['education']['source_namespace'] = $education['source_namespace'] ?? null;
            $comparison['education']['source_key'] = $education['source_key'] ?? null;
            $comparison['education']['rationale'] = $education['rationale'] ?? null;
            $comparison['education']['relationships'] = array_map(
                static fn (array $relationship): array => [
                    'pathway' => $relationship['pathway'],
                    'source_namespace' => $relationship['source_namespace'],
                    'source_key' => $relationship['source_key'],
                    'category' => $relationship['category'],
                    'category_label' => $relationship['category'] === null ? null : CmiDefinition::CATEGORY_LABELS[$relationship['category']],
                    'status' => $published
                        ? (in_array($relationship['category'], CmiDefinition::CATEGORIES, true) ? 'approved_for_use' : 'held')
                        : $relationship['status'],
                    'rationale' => $relationship['rationale'],
                ],
                $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [],
            );
        }

        return $comparison;
    }

    /**
     * @param  array<string,mixed>  $content
     * @param  array<string,mixed>  $numeric
     * @return array{ready:bool,blockers:list<array{code:string,message:string}>}
     */
    private function readiness(
        AdmissionAttempt $attempt,
        array $content,
        array $numeric,
        bool $fullContextAvailable,
        bool $profilesAvailable,
        int $featureCount,
        int $contextRowCount,
        bool $includeProviderReadiness = true,
    ): array {
        $blockers = [];
        $add = static function (string $code, string $message) use (&$blockers): void {
            foreach ($blockers as $blocker) {
                if ($blocker['code'] === $code) {
                    return;
                }
            }
            $blockers[] = compact('code', 'message');
        };
        $pathway = $attempt->applicant_type;
        if ($pathway === 'als') {
            $add('education_als_not_applicable', 'ALS has no comparable listed education identity for CMI.');
        } elseif (! in_array($pathway, ['new', 'transferee'], true)) {
            $add('education_pathway_unknown', 'The applicant pathway is not a supported education identity pathway.');
        } elseif ($attempt->education_catalog_choice === 'listed') {
            $snapshot = $attempt->education_catalog_snapshot;
            if (! is_array($snapshot) || $attempt->education_catalog_entry_id === null
                || $attempt->education_catalog_entry_version === null) {
                $add('education_identity_missing', 'A listed education selection has no saved source snapshot.');
            } elseif ((int) ($snapshot['id'] ?? 0) !== (int) $attempt->education_catalog_entry_id
                || (int) ($snapshot['version'] ?? 0) !== (int) $attempt->education_catalog_entry_version
                || ($snapshot['category'] ?? null) !== ($pathway === 'new' ? 'strands' : 'previous_courses')) {
                $add('education_identity_invalid', 'The saved education source snapshot does not match its selected identity and pathway.');
            } else {
                $sourceNamespace = $snapshot['source'] ?? 'education-catalog-entry';
                $sourceKey = $snapshot['source_key'] ?? (string) $attempt->education_catalog_entry_id;
                $relationship = collect($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [])
                    ->first(fn (mixed $proposal): bool => is_array($proposal)
                        && ($proposal['pathway'] ?? null) === $pathway
                        && ($proposal['source_namespace'] ?? null) === $sourceNamespace
                        && ($proposal['source_key'] ?? null) === $sourceKey);
                if (! is_array($relationship)) {
                    $add('education_relationship_missing', 'This saved course has no exact education relationship for the selected source identity.');
                } elseif (($relationship['category'] ?? null) === null) {
                    $add('education_explicit_unknown', 'The saved course relationship explicitly marks this education identity as Unknown.');
                } elseif (! in_array($relationship['category'], CmiDefinition::CATEGORIES, true)) {
                    $add('education_relationship_invalid', 'The saved education relationship has an unsupported alignment category.');
                }
            }
        } elseif ($attempt->education_catalog_choice === 'other') {
            $add('education_explicit_unknown', 'The applicant selected Other / not listed; no listed identity is inferred.');
        } else {
            $add('education_identity_missing', 'No listed education identity or explicit Other selection is saved.');
        }

        foreach (CmiDefinition::METRICS as $metric) {
            $value = $numeric['values'][$metric] ?? null;
            $scale = $numeric['scales'][$metric] ?? null;
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)
                || (float) $value < 0.0 || (float) $value > 100.0) {
                $add('measure_missing_or_invalid', 'One or more required aptitude or GWA measures are missing or outside the supported range.');

                continue;
            }
            $validScales = $metric === 'gwa' ? ['percentage_100'] : ['percentile_rank', 'percentile'];
            if (! in_array($scale, $validScales, true)) {
                $add('measure_unit_incompatible', 'One or more recorded measures have no compatible declared unit.');
            }
        }

        if (! $fullContextAvailable) {
            $add('full_context_unavailable', 'The full saved benchmark context is unavailable.');
        } elseif (! $profilesAvailable) {
            $add('profile_context_incomplete', 'The saved synthetic comparison profiles or their source context are incomplete.');
        }
        if ($includeProviderReadiness && (config('admission_engine.cmi_enabled', false) !== true
            || config('admission_engine.tabfm_regression.execution_enabled', false) !== true)) {
            $add('model_execution_disabled', 'CMI execution is disabled by the operator.');
        } elseif ($includeProviderReadiness && $fullContextAvailable && $profilesAvailable
            && ($providerReason = $this->regressionReadiness->configurationReadinessReason(
                CmiDefinition::IDENTITY,
                CmiDefinition::TARGET,
                CmiDefinition::PURPOSE,
                $featureCount,
                $contextRowCount,
                1,
            )) !== null) {
            $add($providerReason, 'The regression provider is not configured for this request: '.$providerReason.'.');
        }

        return ['ready' => $blockers === [], 'blockers' => $blockers];
    }

    /**
     * @param  array{ready:bool,blockers:list<array{code:string,message:string}>}  $readiness
     * @return array{ready:bool,blockers:list<array{code:string,message:string,remedy_url?:string,remedy_label?:string}>}
     */
    private function withAuthorizedRemedies(
        array $readiness,
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        AcademicCycle $cycle,
    ): array {
        foreach ($readiness['blockers'] as &$blocker) {
            if (in_array($blocker['code'], ['education_identity_missing', 'education_identity_invalid'], true)) {
                $url = $this->educationCorrectionUrl($actor, $attempt);
                if ($url !== null) {
                    $blocker['remedy_url'] = $url;
                    $blocker['remedy_label'] = 'Open authorized education correction';
                }
            } elseif (in_array($blocker['code'], [
                'education_relationship_missing',
                'education_explicit_unknown',
                'education_relationship_invalid',
            ], true) && config('admission_engine.successor_authoring_enabled', false) === true
                && $this->governance->allows(
                    $actor,
                    CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
                    $program,
                    $cycle,
                )) {
                $blocker['remedy_url'] = route('setup.decision-support.index', [
                    'program_id' => (int) $program->getKey(),
                    'cycle_id' => (int) $cycle->getKey(),
                    'tab' => 'tools',
                    'tool' => 'benchmarks',
                ]);
                $blocker['remedy_label'] = 'Review course education fit';
            }
        }
        unset($blocker);

        return $readiness;
    }

    private function educationCorrectionUrl(User $actor, AdmissionAttempt $attempt): ?string
    {
        if (! in_array($attempt->status, [
            AdmissionAttempt::STATUS_PENDING,
            AdmissionAttempt::STATUS_NEEDS_CORRECTION,
            AdmissionAttempt::STATUS_ACCEPTED,
        ], true) || AttemptProgramFacts::isClearanceConfirmed($attempt)
            || AttemptProgramFacts::activeStamp($attempt) !== null) {
            return null;
        }
        $scope = ['institution_id' => (int) $attempt->institution_id, 'office' => 'registrar'];
        if (! $this->capabilities->decideFresh($actor, CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW, $scope)->allowed
            || ! $this->capabilities->decideFresh($actor, CapabilityCatalog::REGISTRAR_APPLICATIONS_CORRECT, $scope)->allowed) {
            return null;
        }
        if ($attempt->status === AdmissionAttempt::STATUS_ACCEPTED
            && ! $this->capabilities->decideFresh($actor, CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT, $scope)->allowed) {
            return null;
        }

        return route('admissions.edit', ['attempt' => (int) $attempt->getKey()]);
    }

    /** @param array<string,mixed> $content @return array<string,mixed> */
    private function educationProposal(AdmissionAttempt $attempt, array $content): array
    {
        $pathway = in_array($attempt->applicant_type, ['new', 'transferee', 'als'], true) ? $attempt->applicant_type : 'unknown';
        $unknown = ['pathway' => $pathway, 'category' => null];
        if ($pathway === 'als' || $pathway === 'unknown' || $attempt->education_catalog_choice !== 'listed') {
            return $unknown;
        }
        $snapshot = $attempt->education_catalog_snapshot;
        if (! is_array($snapshot) || (int) ($snapshot['id'] ?? 0) !== (int) $attempt->education_catalog_entry_id
            || (int) ($snapshot['version'] ?? 0) !== (int) $attempt->education_catalog_entry_version
            || ($snapshot['category'] ?? null) !== ($pathway === 'new' ? 'strands' : 'previous_courses')) {
            return $unknown;
        }
        foreach ($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            if ($proposal['pathway'] === $pathway && $proposal['source_namespace'] === ($snapshot['source'] ?? 'education-catalog-entry')
                && $proposal['source_key'] === ($snapshot['source_key'] ?? (string) $attempt->education_catalog_entry_id)) {
                return ['pathway' => $pathway, 'category' => $proposal['category'], 'source_namespace' => $proposal['source_namespace'], 'source_key' => $proposal['source_key'], 'rationale' => $proposal['rationale']];
            }
        }

        return $unknown;
    }

    /** @param list<array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision}> $sources @return list<array{program_id:int,draft_identity:string,revision_identity:string,content_sha256:string,version:int}> */
    private function sourcePins(array $sources): array
    {
        $pins = [];
        foreach ($sources as $source) {
            $pins[] = [
                'program_id' => $source['program_id'], 'draft_identity' => $source['draft_identity'],
                'revision_identity' => (string) $source['revision']->revision_identity,
                'content_sha256' => (string) $source['revision']->content_sha256,
                'version' => (int) $source['revision']->version,
                ...(isset($source['excluded_relationships']) ? ['excluded_relationships' => $source['excluded_relationships']] : []),
            ];
        }

        return $pins;
    }

    /** @param list<array{program_id:int,draft_identity:string,revision:AdmissionBenchmarkRevision}> $sources */
    private function sourceDigest(array $sources): string
    {
        return hash('sha256', json_encode($this->sourcePins($sources), JSON_THROW_ON_ERROR));
    }

    /** @param array<string,mixed> $score @return array<string,mixed> */
    private function evidenceSnapshot(AdmissionAttempt $attempt, array $score): array
    {
        $payload = is_array($attempt->payload) ? $attempt->payload : [];
        $supplemental = is_array($payload['supplemental_evidence'] ?? null) ? $payload['supplemental_evidence'] : [];
        $gwaMeta = is_array($supplemental['gwa_meta'] ?? null)
            ? $supplemental['gwa_meta']
            : (is_array($payload['gwa_meta'] ?? null) ? $payload['gwa_meta'] : []);

        return [
            'projection' => $score,
            'gwa_raw' => $attempt->getRawOriginal('gwa'),
            'gwa_meta' => $gwaMeta,
            'education' => $attempt->only(['applicant_type', 'strand', 'education_catalog_choice', 'education_catalog_entry_id', 'education_catalog_entry_version', 'education_catalog_snapshot']),
        ];
    }

    /** @param array<string,mixed> $evidence */
    private function evidenceDigest(array $evidence): string
    {
        return hash('sha256', json_encode($evidence, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /** @param array<string, mixed> $source @param array<string, mixed> $education */
    private function statusContextDigest(string $contextDigest, string $evidenceDigest, array $source, array $education): string
    {
        return hash('sha256', json_encode([
            'dataset' => $contextDigest,
            'evidence' => $evidenceDigest,
            'source' => $source,
            'education' => $education,
            'schema_identity' => CmiDefinition::IDENTITY,
            'target_definition_identity' => CmiDefinition::TARGET,
            'processing_purpose' => CmiDefinition::PURPOSE,
            'model' => 'tabfm-regression-matrix-v1',
            'protocol' => 'tabfm-regression-matrix-v1',
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    private function modelConfigurationFingerprint(): string
    {
        $configuration = config('admission_engine.tabfm_regression', []);
        $configuration = is_array($configuration) ? $configuration : [];
        $secret = is_string($configuration['signing_secret'] ?? null) ? $configuration['signing_secret'] : '';
        unset($configuration['signing_secret']);
        $configuration['signing_secret_sha256'] = hash('sha256', $secret);
        ksort($configuration, SORT_STRING);

        return hash('sha256', json_encode($configuration, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }
}
