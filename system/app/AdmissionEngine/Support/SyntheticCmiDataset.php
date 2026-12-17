<?php

namespace App\AdmissionEngine\Support;

use App\Foundation\Support\TagudinUndergraduateCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SyntheticCmiDataset
{
    public const OPERATION_TYPE = 'benchmark.synthetic.cmi.dataset';

    public const ATTEMPT_FIXTURE_MARKER = 'governance-cmi-software-proof-v1';

    /** @return array<string, mixed>|null */
    public function forAttempt(AdmissionAttempt $attempt): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $manifest = $this->loadForScope((int) $attempt->institution_id, (int) $attempt->academic_cycle_id);
        if ($manifest === null || ! in_array((int) $attempt->getKey(), $manifest['attempt_ids'], true)) {
            return null;
        }
        $attemptPayload = is_array($attempt->payload) ? $attempt->payload : [];
        $marker = $attemptPayload['synthetic_cmi_dataset_identity'] ?? null;
        if (! is_string($marker) || ! hash_equals($manifest['dataset_identity'], $marker)) {
            return null;
        }

        return $manifest;
    }

    /** @return array<string, mixed>|null */
    public function forProgram(Program $program, AcademicCycle $cycle): ?array
    {
        if (! $this->enabled()
            || (int) $program->institution_id !== (int) $cycle->institution_id
            || ! $program->is_active || ! $program->is_admission_offered) {
            return null;
        }

        $manifest = $this->loadForScope((int) $program->institution_id, (int) $cycle->getKey());
        if ($manifest === null || ! in_array((int) $program->getKey(), $manifest['program_ids'], true)) {
            return null;
        }

        return $manifest;
    }

    /** @return array<string, mixed>|null */
    private function loadForScope(int $institutionId, int $cycleId): ?array
    {
        $operations = Operation::query()->where('type', self::OPERATION_TYPE)
            ->where('status', Operation::STATUS_SUCCEEDED)->orderByDesc('created_at')->get();
        foreach ($operations as $operation) {
            $payload = $operation->payload;
            if (! is_array($payload) || ($payload['institution_id'] ?? null) !== $institutionId
                || ($payload['academic_cycle_id'] ?? null) !== $cycleId) {
                continue;
            }

            return $this->validate($operation, $payload);
        }

        return null;
    }

    /** @param array<string, mixed> $payload @return array<string, mixed>|null */
    private function validate(Operation $operation, array $payload): ?array
    {
        $expected = [
            'version', 'dataset_identity', 'institution_id', 'academic_cycle_id', 'input_contract_identity',
            'target_definition_identity', 'processing_purpose', 'program_ids', 'baseline_sources', 'attempt_ids', 'education_by_attempt',
        ];
        $keys = array_keys($payload);
        sort($keys);
        sort($expected);
        if ($keys !== $expected || $payload['version'] !== 1
            || $payload['input_contract_identity'] !== SyntheticCmiDefinition::IDENTITY
            || $payload['target_definition_identity'] !== SyntheticCmiDefinition::TARGET
            || $payload['processing_purpose'] !== SyntheticCmiDefinition::PURPOSE
            || ! is_string($payload['dataset_identity']) || ! Str::isUuid($payload['dataset_identity'])
            || $operation->idempotency_key !== $payload['dataset_identity']
            || ! is_int($payload['institution_id']) || ! is_int($payload['academic_cycle_id'])
            || ! is_array($payload['program_ids']) || ! array_is_list($payload['program_ids'])
            || ! is_array($payload['baseline_sources']) || ! array_is_list($payload['baseline_sources'])
            || ! is_array($payload['attempt_ids']) || ! array_is_list($payload['attempt_ids'])
            || ! is_array($payload['education_by_attempt'])) {
            return null;
        }

        $programIds = $payload['program_ids'];
        $attemptIds = $payload['attempt_ids'];
        if (count($programIds) !== 13 || count(array_unique($programIds, SORT_REGULAR)) !== 13
            || count($attemptIds) === 0 || count(array_unique($attemptIds, SORT_REGULAR)) !== count($attemptIds)
            || array_filter($programIds, static fn ($id): bool => ! is_int($id) || $id < 1) !== []
            || array_filter($attemptIds, static fn ($id): bool => ! is_int($id) || $id < 1) !== []) {
            return null;
        }
        $sortedProgramIds = $programIds;
        sort($sortedProgramIds, SORT_NUMERIC);
        $sortedAttemptIds = $attemptIds;
        sort($sortedAttemptIds, SORT_NUMERIC);
        $educationKeys = array_map('intval', array_keys($payload['education_by_attempt']));
        if ($attemptIds !== $sortedAttemptIds || $programIds !== $sortedProgramIds || count($payload['baseline_sources']) !== 13
            || $educationKeys !== $attemptIds) {
            return null;
        }

        $catalogCodes = array_column(app(TagudinUndergraduateCatalog::class)->programs(), 'code');
        sort($catalogCodes, SORT_STRING);
        $programs = Program::query()->where('institution_id', $payload['institution_id'])->whereIn('id', $programIds)
            ->where('is_active', true)->where('is_admission_offered', true)->orderBy('id')->get(['id', 'code']);
        $cycle = AcademicCycle::query()->whereKey($payload['academic_cycle_id'])
            ->where('institution_id', $payload['institution_id'])->first(['id']);
        $programCodes = $programs->pluck('code')->all();
        sort($programCodes, SORT_STRING);
        if ($programs->modelKeys() !== $programIds || $programCodes !== $catalogCodes || $cycle === null) {
            return null;
        }

        $attempts = AdmissionAttempt::query()->where('institution_id', $payload['institution_id'])
            ->where('academic_cycle_id', $payload['academic_cycle_id'])->whereIn('id', $attemptIds)->orderBy('id')->get();
        if ($attempts->modelKeys() !== $attemptIds) {
            return null;
        }
        $guidance = User::query()->with('staffProfile')->where('email', 'guidance.governance@nexiam.test')->first();
        $guidanceProfile = $guidance?->staffProfile;
        if ($guidance === null || $guidanceProfile === null || $guidanceProfile->office !== 'guidance'
            || (int) $guidanceProfile->institution_id !== $payload['institution_id'] || ! $guidanceProfile->isActive()) {
            return null;
        }
        foreach ($attempts as $attempt) {
            $attemptPayload = is_array($attempt->payload) ? $attempt->payload : [];
            $attemptId = (string) $attempt->getKey();
            $scenarios = $payload['education_by_attempt'][$attemptId] ?? null;
            if (($attemptPayload['synthetic_cmi_fixture'] ?? null) !== self::ATTEMPT_FIXTURE_MARKER
                || ($attemptPayload['synthetic_cmi_dataset_identity'] ?? null) !== $payload['dataset_identity']
                || ($attemptPayload['synthetic_cmi_education_by_program'] ?? null) !== $scenarios
                || ! is_array($scenarios)
                || ! $this->hasAttemptReceipt($attempt, $guidance, $payload['dataset_identity'], $scenarios)) {
                return null;
            }
        }
        foreach ($payload['baseline_sources'] as $index => $source) {
            if (! is_array($source) || array_keys($source) !== ['program_id', 'draft_identity', 'revision_identity', 'content_sha256', 'version']
                || $source['program_id'] !== $programIds[$index]
                || ! is_string($source['draft_identity']) || ! Str::isUuid($source['draft_identity'])
                || ! is_string($source['revision_identity']) || ! Str::isUuid($source['revision_identity'])
                || ! is_string($source['content_sha256']) || ! preg_match('/^[a-f0-9]{64}$/D', $source['content_sha256'])
                || ! is_int($source['version']) || $source['version'] < 1) {
                return null;
            }
        }
        foreach ($attemptIds as $attemptId) {
            $scenarios = $payload['education_by_attempt'][(string) $attemptId] ?? null;
            if (! is_array($scenarios) || array_map('intval', array_keys($scenarios)) !== $programIds) {
                return null;
            }
            foreach ($scenarios as $programId => $scenario) {
                if (! is_array($scenario) || array_keys($scenario) !== ['pathway', 'category']
                    || ! in_array($scenario['pathway'] ?? null, ['new', 'transferee', 'als', 'unknown'], true)
                    || (($scenario['pathway'] === 'als' || $scenario['pathway'] === 'unknown') && $scenario['category'] !== null)
                    || ($scenario['category'] !== null && ! in_array($scenario['category'], SyntheticCmiDefinition::CATEGORIES, true))) {
                    return null;
                }
            }
        }

        $manifestHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        if (! $this->hasAuditReceipt($operation, $payload, $manifestHash)) {
            return null;
        }
        $payload['operation_id'] = (string) $operation->getKey();
        $payload['manifest_sha256'] = $manifestHash;

        return $payload;
    }

    /** @param array<string,mixed> $manifest */
    private function hasAuditReceipt(Operation $operation, array $manifest, string $manifestHash): bool
    {
        $matches = AuditEvent::query()->where('event_type', 'benchmark.synthetic.cmi.dataset.prepared')->get()
            ->filter(static fn (AuditEvent $event): bool => ($event->payload['operation_id'] ?? null) === (string) $operation->getKey())
            ->values();
        if ($matches->count() !== 1) {
            return false;
        }
        $event = $matches->first();
        $receipt = $event->payload;
        if (! is_array($receipt)
            || array_keys($receipt) !== ['operation_id', 'dataset_identity', 'manifest_sha256']
            || ($receipt['dataset_identity'] ?? null) !== $manifest['dataset_identity']
            || ! is_string($receipt['manifest_sha256'] ?? null)
            || ! hash_equals($manifestHash, $receipt['manifest_sha256'])
            || ! ctype_digit((string) $event->actor)) {
            return false;
        }
        $actor = User::query()->with('staffProfile')->find((int) $event->actor);
        $profile = $actor?->staffProfile;

        return $actor !== null
            && $actor->email === 'guidance.governance@nexiam.test'
            && $profile !== null
            && $profile->office === 'guidance'
            && (int) $profile->institution_id === (int) $manifest['institution_id']
            && $profile->isActive()
            && $this->auditChainIsIntact($event);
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
            && array_keys($receipt) === ['attempt_id', 'dataset_identity', 'fixture_marker', 'education_sha256']
            && ($receipt['dataset_identity'] ?? null) === $datasetIdentity
            && ($receipt['fixture_marker'] ?? null) === self::ATTEMPT_FIXTURE_MARKER
            && ($receipt['education_sha256'] ?? null) === hash('sha256', json_encode($scenarios, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))
            && $this->auditChainIsIntact($event);
    }

    private function auditChainIsIntact(AuditEvent $event): bool
    {
        $visited = [];
        $current = $event;
        while (true) {
            $hash = (string) $current->event_hash;
            if (isset($visited[$hash])) {
                return false;
            }
            $visited[$hash] = true;
            $canonical = json_encode([
                'id' => (string) $current->getKey(),
                'event_type' => (string) $current->event_type,
                'actor' => (string) $current->actor,
                'payload' => $current->payload,
                'prev_hash' => $current->prev_hash,
            ], JSON_THROW_ON_ERROR);
            if (! hash_equals($hash, hash('sha256', $canonical))) {
                return false;
            }
            if ($current->prev_hash === null) {
                return true;
            }
            $current = AuditEvent::query()->where('event_hash', $current->prev_hash)->first();
            if ($current === null) {
                return false;
            }
        }
    }

    private function enabled(): bool
    {
        $connection = (string) config('database.default');

        return app()->environment(['local', 'testing'])
            && config('admission_engine.synthetic_cmi_enabled', false) === true
            && in_array(DB::connection()->getDriverName(), ['sqlite', 'pgsql'], true)
            && (string) config('database.connections.'.$connection.'.database') === DB::connection()->getDatabaseName();
    }
}
