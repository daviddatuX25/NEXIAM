<?php

namespace Database\Seeders;

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\AdmissionEngine\Actions\PreviewSyntheticBenchmarkProfiles;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\SyntheticCmiDataset;
use App\AdmissionEngine\Support\SyntheticCmiDefinition;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class GovCmiSoftwareFixturePreparer
{
    private const ATTEMPT_CASES = [
        ['key' => 'new', 'applicant_type' => 'new', 'pathway' => 'new', 'category' => 'good'],
        ['key' => 'transferee', 'applicant_type' => 'transferee', 'pathway' => 'transferee', 'category' => 'less'],
        ['key' => 'unknown', 'applicant_type' => 'new', 'pathway' => 'unknown', 'category' => null],
        ['key' => 'als', 'applicant_type' => 'als', 'pathway' => 'als', 'category' => null],
    ];

    /** @return array{programs:list<Program>,sources:list<array<string,mixed>>,attempts:list<AdmissionAttempt>} */
    public function prepare(Institution $institution, AcademicCycle $cycle, User $guidance, User $registrar, string $datasetIdentity): array
    {
        if (! app()->environment(['local', 'testing'])
            || config('admission_engine.successor_authoring_enabled', false) !== true
            || config('admission_engine.synthetic_generation_enabled', false) !== true
            || config('admission_engine.synthetic_cmi_enabled', false) !== true) {
            throw new RuntimeException('CMI fixture preparation requires local/testing and the explicit successor, generation, and synthetic CMI opt-ins.');
        }
        $guidanceScope = $guidance->actorScope();
        $registrarScope = $registrar->actorScope();
        if ($guidanceScope->office !== 'guidance' || $guidanceScope->institutionId !== (int) $institution->getKey()
            || $guidanceScope->activeCycleCode !== $cycle->code
            || $registrarScope->office !== 'registrar' || $registrarScope->institutionId !== (int) $institution->getKey()
            || $registrarScope->activeCycleCode !== $cycle->code) {
            throw new AuthorizationException('The original current-cycle Guidance and Registrar accounts are required; no staff scope or credentials are changed.');
        }
        foreach ([
            CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
            CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW,
        ] as $capability) {
            $this->requireCapability($guidance, $capability, $institution, $cycle);
        }
        $this->requireCapability($registrar, CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT, $institution, $cycle);
        $window = ApplicationWindow::query()->where('academic_cycle_id', $cycle->getKey())->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
        if ($window->status !== 'published' || $window->opens_at === null || $window->closes_at === null
            || $window->opens_at->isFuture() || $window->closes_at->isPast()) {
            throw new RuntimeException('CMI case creation requires the existing published, currently open intake window; no window is changed.');
        }
        if (PublicPolicy::designatedIntake((int) $institution->getKey())?->publishedRevision === null) {
            throw new RuntimeException('CMI case creation requires the existing exact published intake policy revision.');
        }
        $recordedInputs = app(GovCmiRecordedScoreFixture::class);
        $kitVersion = $recordedInputs->candidate($institution, $guidance);

        $programs = $this->programs($institution);
        $sources = [];
        foreach ($programs as $program) {
            $sources[] = $this->prepareCourseSource($guidance, $program, $cycle);
        }
        $attempts = $this->ownedAttempts($institution, $cycle, $guidance, $registrar, $programs, $datasetIdentity);
        foreach ($attempts as $attempt) {
            $recordedInputs->record($attempt, $guidance, $kitVersion);
        }

        return compact('programs', 'sources', 'attempts');
    }

    /** @param list<Program> $programs @param list<array<string,mixed>> $sources @param list<AdmissionAttempt> $attempts @return array<string,mixed> */
    public function writeManifest(
        Institution $institution,
        AcademicCycle $cycle,
        User $guidance,
        array $programs,
        array $sources,
        array $attempts,
        string $datasetIdentity,
    ): array {
        app(GovCmiRecordedScoreFixture::class)->assertTarget();
        $educationByAttempt = [];
        foreach ($attempts as $attempt) {
            $attemptPayload = is_array($attempt->payload) ? $attempt->payload : [];
            $education = $attemptPayload['synthetic_cmi_education_by_program'] ?? null;
            if (! is_array($education)) {
                throw new RuntimeException('A fixture case has no explicit stored education context.');
            }
            $educationByAttempt[(string) $attempt->getKey()] = $education;
        }
        $manifest = [
            'version' => 1,
            'dataset_identity' => $datasetIdentity,
            'institution_id' => (int) $institution->getKey(),
            'academic_cycle_id' => (int) $cycle->getKey(),
            'input_contract_identity' => SyntheticCmiDefinition::IDENTITY,
            'target_definition_identity' => SyntheticCmiDefinition::TARGET,
            'processing_purpose' => SyntheticCmiDefinition::PURPOSE,
            'program_ids' => array_map(static fn (Program $program): int => (int) $program->getKey(), $programs),
            'baseline_sources' => $sources,
            'attempt_ids' => array_map(static fn (AdmissionAttempt $attempt): int => (int) $attempt->getKey(), $attempts),
            'education_by_attempt' => $educationByAttempt,
        ];
        $manifestHash = hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return DB::transaction(function () use ($manifest, $manifestHash, $guidance, $attempts, $datasetIdentity): array {
            $existing = Operation::query()->where('idempotency_key', $datasetIdentity)->lockForUpdate()->first();
            if ($existing !== null) {
                if ($existing->type !== SyntheticCmiDataset::OPERATION_TYPE
                    || $existing->status !== Operation::STATUS_SUCCEEDED
                    || ! is_array($existing->payload)
                    || ! hash_equals($manifestHash, hash('sha256', json_encode($existing->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)))
                    || app(SyntheticCmiDataset::class)->forAttempt($attempts[0]) === null) {
                    throw new RuntimeException('Existing CMI dataset operation is foreign, changed, or has a broken audit receipt; no repair is permitted.');
                }

                return $manifest;
            }
            $operation = Operation::query()->create([
                'idempotency_key' => $datasetIdentity,
                'type' => SyntheticCmiDataset::OPERATION_TYPE,
                'status' => Operation::STATUS_SUCCEEDED,
                'attempts' => 1,
                'payload' => $manifest,
                'finished_at' => now(),
            ]);
            app(RecordAuditEvent::class)->handle('benchmark.synthetic.cmi.dataset.prepared', [
                'operation_id' => (string) $operation->getKey(),
                'dataset_identity' => $datasetIdentity,
                'manifest_sha256' => $manifestHash,
            ], (string) $guidance->getKey());

            return $manifest;
        });
    }

    /** @return list<Program> */
    private function programs(Institution $institution): array
    {
        $codes = array_column(app(TagudinUndergraduateCatalog::class)->programs(), 'code');
        sort($codes, SORT_STRING);
        $programs = Program::query()->where('institution_id', $institution->getKey())
            ->whereIn('code', $codes)->where('is_active', true)->where('is_admission_offered', true)
            ->orderBy('id')->get()->all();
        $actual = array_map(static fn (Program $program): string => (string) $program->code, $programs);
        sort($actual, SORT_STRING);
        if (count($programs) !== 13 || $codes !== $actual) {
            throw new RuntimeException('CMI fixture requires the existing 13 current active Tagudin catalog offerings; no course is created or inferred.');
        }

        return $programs;
    }

    /** @return array{program_id:int,draft_identity:string,revision_identity:string,content_sha256:string,version:int} */
    public function prepareCourseSource(User $guidance, Program $program, AcademicCycle $cycle): array
    {
        app(GovCmiRecordedScoreFixture::class)->assertTarget();
        $protocol = app(BenchmarkSuccessorDraftProtocol::class);
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $program->institution_id)
            ->where('program_id', $program->getKey())->where('academic_cycle_id', $cycle->getKey())->first();
        if ($draft === null) {
            $startKey = 'gov-cmi-source-start-'.$program->getKey();
            $start = app(StartBenchmarkSuccessorDraft::class)->handle(
                $guidance, $program, $cycle, 'Owned software-only synthetic CMI source; non-publishing and non-academic.', $startKey,
            );
            $draft = AdmissionBenchmarkDraft::query()->whereKey($start->draft_id)->firstOrFail();
            if (! $this->receiptOwns($start, $startKey, (int) $guidance->getKey(), true)) {
                throw new RuntimeException('CMI course root start receipt does not prove ownership.');
            }
        } elseif ($draft->draft_protocol !== 'incomplete_successor') {
            throw new RuntimeException('An older course draft already occupies the CMI source scope; it is preserved without conversion.');
        }

        $history = $protocol->verifiedCurrentChain($draft);
        $current = $history['current'];
        $startRevision = $history['revisions']->first();
        $startKey = 'gov-cmi-source-start-'.$program->getKey();
        if ($startRevision === null || ! $this->receiptOwns($startRevision, $startKey, (int) $guidance->getKey(), true)) {
            throw new RuntimeException('CMI course root is not owned by its exact fixture start receipt.');
        }
        $sourceContent = $this->baselineContent();
        $sourceKey = 'gov-cmi-source-base-'.$program->getKey();
        if ($current?->version === 1 && $current->content === []) {
            $current = app(SaveBenchmarkSuccessorDraft::class)->handle(
                $guidance, $program, $cycle, $sourceContent, 1,
                'Owned synthetic software demonstration ranges; not institutional criteria.', $sourceKey,
            );
        }
        $history = $protocol->verifiedCurrentChain($draft->fresh());
        $current = $history['current'];
        $baseline = $history['revisions']->firstWhere('version', 2);
        if ($current === null || $baseline === null || $baseline->authoring_version !== 'successor-json-v1'
            || ! $this->sameContent((array) $baseline->content, $sourceContent, $protocol)
            || ! $this->receiptOwns($baseline, $sourceKey, (int) $guidance->getKey())) {
            throw new RuntimeException('A CMI course source was edited or is not owned by the exact synthetic baseline receipt; no overwrite is permitted.');
        }

        $settings = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];
        $preview = app(PreviewSyntheticBenchmarkProfiles::class)->handle(
            $guidance, $program, $cycle, (string) $baseline->revision_identity, $settings,
        );
        if (($preview['candidate_count'] ?? null) !== 12 || count($preview['candidates'] ?? []) !== 12) {
            throw new RuntimeException('The ordinary synthetic profile generator did not produce the exact complete twelve-row course context.');
        }
        $generatedKey = 'gov-cmi-source-v5-'.$program->getKey();
        if ($current?->version === 3 && $current->authoring_version === 'successor-json-v5') {
            $profileIds = $this->ownedProfileIds($current, $preview['candidates']);
        } elseif ($current?->version === 2 && $current->authoring_version === 'successor-json-v1'
            && $this->receiptOwns($current, $sourceKey, (int) $guidance->getKey())) {
            $profileIds = array_map(static fn (): string => (string) Str::uuid(), $preview['candidates']);
        } else {
            throw new RuntimeException('CMI course source is at an unowned version; no old root is overwritten or restored.');
        }
        $content = $this->generatedContent($sourceContent, $preview['candidates'], $profileIds);
        if ($current->authoring_version !== 'successor-json-v5') {
            $selections = [];
            foreach ($preview['candidates'] as $index => $candidate) {
                $selections[$profileIds[$index]] = $candidate['candidate_id'];
            }
            $current = app(SaveBenchmarkSuccessorDraft::class)->handle(
                $guidance, $program, $cycle, $content, (int) $current->version,
                'Owned synthetic generated profiles and explicit fictional education context; software proof only.', $generatedKey,
                [], [[
                    'source_revision_identity' => (string) $history['revisions']->firstWhere('version', 2)->revision_identity,
                    'settings' => $settings,
                    'selections' => $selections,
                ]],
            );
        }
        if ($current->authoring_version !== 'successor-json-v5'
            || ! $this->sameContent((array) $current->content, $content, $protocol)
            || ! $this->receiptOwns($current, $generatedKey, (int) $guidance->getKey())) {
            throw new RuntimeException('CMI v5 source failed exact content or action-receipt ownership validation.');
        }

        return [
            'program_id' => (int) $program->getKey(),
            'draft_identity' => (string) $draft->draft_identity,
            'revision_identity' => (string) $current->revision_identity,
            'content_sha256' => (string) $current->content_sha256,
            'version' => (int) $current->version,
        ];
    }

    /** @return array<string,mixed> */
    private function baselineContent(): array
    {
        $content = ['categories' => [], 'weights' => array_fill_keys([...SyntheticCmiDefinition::METRICS, 'education_fit'], 0.125)];
        foreach (SyntheticCmiDefinition::CATEGORIES as $index => $category) {
            foreach (SyntheticCmiDefinition::METRICS as $metric) {
                $content['categories'][$category][$metric] = ['from' => $index * 25, 'to' => ($index + 1) * 25];
            }
        }

        return $content;
    }

    /** @param list<array<string,mixed>> $candidates @param list<string> $profileIds @return array<string,mixed> */
    private function generatedContent(array $source, array $candidates, array $profileIds): array
    {
        $content = $source;
        $content['profiles'] = [];
        $contextProfiles = [];
        foreach ($candidates as $index => $candidate) {
            if (($candidate['can_add'] ?? false) !== true
                || ! is_array($candidate['values'] ?? null)
                || ! is_array($candidate['generation']['education_scenario'] ?? null)
                || ! in_array($candidate['generation']['education_scenario']['pathway'] ?? null, ['new', 'transferee'], true)
                || ! in_array($candidate['generation']['education_scenario']['category'] ?? null, SyntheticCmiDefinition::CATEGORIES, true)
                || (! is_int($candidate['target_y'] ?? null) && ! is_float($candidate['target_y'] ?? null))
                || ! is_finite((float) $candidate['target_y']) || $candidate['target_y'] < 0 || $candidate['target_y'] > 1) {
                throw new RuntimeException('The ordinary profile generator returned an incomplete or out-of-range selected row.');
            }
            $profileId = $profileIds[$index];
            $content['profiles'][$profileId] = [
                'name' => $candidate['name'],
                'values' => $candidate['values'],
                'target_y' => $candidate['target_y'],
                'generation' => $candidate['generation'],
            ];
            $contextProfiles[$profileId] = [
                'pathway' => $candidate['generation']['education_scenario']['pathway'],
                'category' => $candidate['generation']['education_scenario']['category'],
            ];
        }
        if (count($contextProfiles) !== count($candidates)) {
            throw new RuntimeException('CMI full context must explicitly select every generated complete row.');
        }
        $content['synthetic_generation'] = BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT] = [
            'definition' => BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT_DEFINITION,
            'profiles' => $contextProfiles,
        ];

        return $content;
    }

    /** @param list<array<string,mixed>> $candidates @return list<string> */
    private function ownedProfileIds(AdmissionBenchmarkRevision $revision, array $candidates): array
    {
        $profiles = $revision->content['profiles'] ?? [];
        $context = $revision->content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT]['profiles'] ?? [];
        $byCandidate = [];
        foreach ($profiles as $profileId => $profile) {
            $candidateId = $profile['generation']['candidate_id'] ?? null;
            if (is_string($candidateId)) {
                $byCandidate[$candidateId] = (string) $profileId;
            }
        }
        $ids = [];
        foreach ($candidates as $candidate) {
            $candidateId = $candidate['candidate_id'] ?? null;
            $profileId = is_string($candidateId) ? ($byCandidate[$candidateId] ?? null) : null;
            if (! is_string($profileId) || ! isset($context[$profileId])) {
                throw new RuntimeException('Current v5 context does not prove ownership of every generated candidate.');
            }
            $ids[] = $profileId;
        }

        return $ids;
    }

    /** @param array<string,mixed> $left @param array<string,mixed> $right */
    private function sameContent(array $left, array $right, BenchmarkSuccessorDraftProtocol $protocol): bool
    {
        return hash_equals($protocol->contentDigest($left), $protocol->contentDigest($right));
    }

    private function receiptOwns(AdmissionBenchmarkRevision $revision, string $key, int $actorId, bool $start = false): bool
    {
        $operation = Operation::query()->whereKey($revision->command_receipt)
            ->where('type', 'benchmark.successor.draft.save')->first();
        $suffix = $start ? ':start-'.hash('sha256', $key) : ':'.$key;

        return (int) $revision->actor_id === $actorId && $operation !== null
            && str_ends_with((string) $operation->idempotency_key, $suffix)
            && ($operation->payload['revision_identity'] ?? null) === $revision->revision_identity;
    }

    /** @param list<Program> $programs @return list<AdmissionAttempt> */
    private function ownedAttempts(Institution $institution, AcademicCycle $cycle, User $guidance, User $registrar, array $programs, string $datasetIdentity): array
    {
        $window = ApplicationWindow::query()->where('academic_cycle_id', $cycle->getKey())
            ->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
        $scenarios = [];
        foreach ($programs as $index => $program) {
            $pathway = 'new';
            $category = SyntheticCmiDefinition::CATEGORIES[$index % count(SyntheticCmiDefinition::CATEGORIES)];
            $scenarios[(string) $program->getKey()] = ['pathway' => $pathway, 'category' => $category];
        }
        $attempts = [];
        foreach (self::ATTEMPT_CASES as $case) {
            $caseScenarios = array_map(static fn (): array => [
                'pathway' => $case['pathway'], 'category' => $case['category'],
            ], $scenarios);
            $email = 'gov-cmi-'.$case['key'].'@nexiam.test';
            $existing = AdmissionAttempt::query()->where('institution_id', $institution->getKey())
                ->where('academic_cycle_id', $cycle->getKey())->where('contact_email', $email)->first();
            if ($existing === null) {
                $attempt = $this->createAttempt($institution, $cycle, $window, $guidance, $registrar, $case, $datasetIdentity, $caseScenarios);
            } else {
                $attempt = $this->assertOwnedAttempt($existing, $guidance, $datasetIdentity, $caseScenarios);
            }
            $attempts[] = $attempt;
        }
        usort($attempts, static fn (AdmissionAttempt $left, AdmissionAttempt $right): int => $left->getKey() <=> $right->getKey());

        return $attempts;
    }

    /** @param array<string,mixed> $case @param array<int,array{pathway:string,category:?string}> $scenarios */
    private function createAttempt(Institution $institution, AcademicCycle $cycle, ApplicationWindow $window, User $guidance, User $registrar, array $case, string $datasetIdentity, array $scenarios): AdmissionAttempt
    {
        $policy = PublicPolicy::designatedIntake((int) $institution->getKey())
            ?? throw new RuntimeException('CMI case creation requires the existing designated published intake policy.');
        $revision = $policy->publishedRevision ?? throw new RuntimeException('CMI case creation requires the exact published intake policy revision.');
        $applicantType = $case['applicant_type'];
        $intake = new AdmissionIntakeData(
            firstName: 'Synthetic',
            lastName: 'CMI '.ucfirst($case['key']),
            birthdate: '2004-04-04',
            sex: 'female',
            contactEmail: 'gov-cmi-'.$case['key'].'@nexiam.test',
            applicantType: $applicantType,
            programPreferenceCodes: ['BSIT', 'BSEd-Eng'],
            contactPhone: '09170000001',
            lastSchoolEnrolled: $applicantType === 'als' ? null : 'Synthetic CMI Software School',
            strand: $applicantType === 'als' ? null : ($applicantType === 'transferee' ? 'Synthetic prior programme' : 'STEM'),
            addressLine: 'Software-only fixture', city: 'Tagudin', province: 'Ilocos Sur', zipCode: '2714',
            termsAccepted: true,
            publicPolicyId: (int) $policy->getKey(),
            publicPolicyRevisionId: (int) $revision->getKey(),
            publicPolicyRevisionDigest: $revision->contentDigest(),
            gwa: 86.0, gwaScale: 'percentage_100',
            indigenousPeoplesStatus: 'no', pwdStatus: 'no', soloParentStatus: 'no', fourPsStatus: 'no',
            citizenship: 'Filipino', placeOfBirth: 'Synthetic fixture location',
            shsCompletionStatus: $applicantType === 'new' ? 'graduated' : null,
            shsSchoolAddress: $applicantType === 'new' ? 'Synthetic software school address' : null,
            shsCompletionMonth: $applicantType === 'new' ? 6 : null,
            shsCompletionYear: $applicantType === 'new' ? 2025 : null,
            priorSchoolAddress: $applicantType === 'transferee' ? 'Synthetic prior college' : null,
            priorAttendedMonth: $applicantType === 'transferee' ? 5 : null,
            priorAttendedYear: $applicantType === 'transferee' ? 2025 : null,
            alsProviderName: $applicantType === 'als' ? 'Synthetic ALS Provider' : null,
            alsProviderAddress: $applicantType === 'als' ? 'Synthetic training address' : null,
            alsCompletionMonth: $applicantType === 'als' ? 6 : null,
            alsCompletionYear: $applicantType === 'als' ? 2025 : null,
        );
        $attempt = DB::transaction(function () use ($institution, $cycle, $window, $guidance, $registrar, $intake, $datasetIdentity, $scenarios): AdmissionAttempt {
            $submitted = app(SubmitAdmissionAttempt::class)->handle(
                $institution, $cycle, $window, $intake, (string) $guidance->getKey(),
            );
            $attempt = $submitted['attempt'];
            if ($attempt->status !== AdmissionAttempt::STATUS_ACCEPTED) {
                $attempt = app(AcceptAdmissionAttempt::class)->handle($attempt, $registrar, (int) $attempt->version);
            }
            $payload = is_array($attempt->payload) ? $attempt->payload : [];
            $payload['synthetic_cmi_fixture'] = SyntheticCmiDataset::ATTEMPT_FIXTURE_MARKER;
            $payload['synthetic_cmi_dataset_identity'] = $datasetIdentity;
            $payload['synthetic_cmi_education_by_program'] = $scenarios;
            $attempt->forceFill(['payload' => $payload])->save();
            app(RecordAuditEvent::class)->handle('benchmark.synthetic.cmi.attempt.prepared', [
                'attempt_id' => (int) $attempt->getKey(),
                'dataset_identity' => $datasetIdentity,
                'fixture_marker' => SyntheticCmiDataset::ATTEMPT_FIXTURE_MARKER,
                'education_sha256' => hash('sha256', json_encode($scenarios, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)),
            ], (string) $guidance->getKey());

            return $attempt;
        });

        return $attempt;
    }

    /** @param array<int,array{pathway:string,category:?string}> $scenarios */
    private function assertOwnedAttempt(AdmissionAttempt $attempt, User $guidance, string $datasetIdentity, array $scenarios): AdmissionAttempt
    {
        $payload = is_array($attempt->payload) ? $attempt->payload : [];
        if (($payload['synthetic_cmi_fixture'] ?? null) !== SyntheticCmiDataset::ATTEMPT_FIXTURE_MARKER
            || ($payload['synthetic_cmi_dataset_identity'] ?? null) !== $datasetIdentity
            || ($payload['synthetic_cmi_education_by_program'] ?? null) !== $scenarios
            || ! $this->hasAttemptReceipt($attempt, $guidance, $datasetIdentity, $scenarios)) {
            throw new RuntimeException('An occupied CMI applicant reference is not bound to this exact owned fixture; no adoption or repair is permitted.');
        }

        return $attempt;
    }

    /** @param array<int,array{pathway:string,category:?string}> $scenarios */
    private function hasAttemptReceipt(AdmissionAttempt $attempt, User $guidance, string $datasetIdentity, array $scenarios): bool
    {
        $events = AuditEvent::query()->where('event_type', 'benchmark.synthetic.cmi.attempt.prepared')->get()
            ->filter(static fn (AuditEvent $event): bool => ($event->payload['attempt_id'] ?? null) === (int) $attempt->getKey())
            ->values();
        if ($events->count() !== 1) {
            return false;
        }
        $event = $events->first();
        $receipt = $event->payload;

        return (string) $event->actor === (string) $guidance->getKey()
            && is_array($receipt)
            && ($receipt['dataset_identity'] ?? null) === $datasetIdentity
            && ($receipt['fixture_marker'] ?? null) === SyntheticCmiDataset::ATTEMPT_FIXTURE_MARKER
            && ($receipt['education_sha256'] ?? null) === hash('sha256', json_encode($scenarios, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    private function requireCapability(User $actor, string $capability, Institution $institution, AcademicCycle $cycle): void
    {
        $scope = $actor->actorScope();
        if (! app(CapabilityAuthorizer::class)->decideFresh($actor, $capability, [
            'institution_id' => (int) $institution->getKey(),
            'office' => $scope->office,
            'cycle' => $cycle->code,
        ])->allowed) {
            throw new AuthorizationException('The original Guidance account lacks current '.$capability.' authority.');
        }
    }
}
