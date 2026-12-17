<?php

namespace App\Ai\Http;

use App\Ai\Context\InvocationContext;
use App\Ai\Gateway\AssistantToolCatalog;
use App\Ai\Skills\SkillEngine;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Ai\XiamTaskGrant;
use App\Models\Examination\ExamSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

final class XiamSessionCollection
{
    private const SOURCE = 'exams.sessions.list@1';

    private const STATUSES = [
        ExamSession::STATUS_DRAFT,
        ExamSession::STATUS_PUBLISHED,
        ExamSession::STATUS_IN_PROGRESS,
        ExamSession::STATUS_COMPLETED,
        ExamSession::STATUS_CANCELLED,
    ];

    public function __construct(
        private readonly AssistantToolCatalog $catalog,
        private readonly CapabilityAuthorizer $authorizer,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $safeData
     * @return array<string, mixed>|null
     */
    public function fromToolResult(
        User $actor,
        InvocationContext $context,
        array $input,
        array $safeData,
        string $collectionId,
    ): ?array {
        if (! $this->contextMatchesActor($actor, $context)
            || ! $this->hasCurrentListAuthority($actor, $context)
            || ! $this->validListInput($input)
            || ! $this->validCollectionId($collectionId)
            || ! $this->hasExactSafeDataShape($safeData)) {
            return null;
        }

        $rows = [];
        $seen = [];
        foreach (array_slice($safeData['sessions'], 0, 5) as $sourceRow) {
            if (! $this->validSourceRow($sourceRow)) {
                return null;
            }

            $id = $sourceRow['id'];
            if (isset($seen[$id])) {
                return null;
            }
            $seen[$id] = true;

            $rows[] = [
                'id' => $id,
                'code' => $sourceRow['code'],
                'status' => $sourceRow['status'],
                'starts_at' => $sourceRow['starts_at'],
                'actions' => ['view_facts', 'ask'],
            ];
        }

        $collection = [
            'version' => 1,
            'kind' => 'exam_sessions',
            'id' => $collectionId,
            'run_id' => $context->correlationId,
            'source' => self::SOURCE,
            'scope' => 'current_institution',
            'sample_limit' => 5,
            'returned_count' => count($rows),
            'rows' => $rows,
        ];

        return $this->reproject($actor, $context, $collection);
    }

    /**
     * Rebuilds approved row facts from exact currently authorized sessions.
     *
     * @param  array<string, mixed>  $collection
     * @return array<string, mixed>|null
     */
    public function reproject(User $actor, InvocationContext $context, array $collection): ?array
    {
        if (! $this->contextMatchesActor($actor, $context)
            || ! $this->hasCurrentListAuthority($actor, $context)
            || ! $this->hasExactEnvelopeShape($collection, $context)) {
            return null;
        }

        $rows = [];
        $seenIds = [];
        try {
            $grant = $context->grantId === null || $context->grantId === ''
                ? null
                : XiamTaskGrant::query()->find($context->grantId);
            if ($context->grantId !== null && $context->grantId !== '' && ($grant === null || ! $grant->isUsable())) {
                return null;
            }
            foreach ($collection['rows'] as $row) {
                if (! $this->validCollectionRow($row) || isset($seenIds[$row['id']])) {
                    return null;
                }
                $seenIds[$row['id']] = true;
                if ($grant !== null) {
                    app(SkillEngine::class)->assertTargetAllowed($grant, self::SOURCE, ['session_id' => $row['id']]);
                }

                $session = ExamSession::query()
                    ->forWorkspace()
                    ->select(['id', 'academic_cycle_id', 'code', 'status', 'starts_at'])
                    ->whereKey($row['id'])
                    ->whereHas('academicCycle', fn (Builder $cycle): Builder => $cycle
                        ->where('institution_id', $context->institutionId))
                    ->first();

                if ($session === null) {
                    continue;
                }

                $status = (string) $session->status;
                if (! in_array($status, self::STATUSES, true)) {
                    continue;
                }

                $rows[] = [
                    'id' => (int) $session->id,
                    'code' => (string) $session->code,
                    'status' => $status,
                    'starts_at' => $session->starts_at?->toISOString(),
                    'actions' => ['view_facts', 'ask'],
                ];
            }
        } catch (Throwable) {
            return null;
        }

        return [
            'version' => 1,
            'kind' => 'exam_sessions',
            'id' => $collection['id'],
            'run_id' => $collection['run_id'],
            'source' => self::SOURCE,
            'scope' => 'current_institution',
            'sample_limit' => 5,
            'returned_count' => count($rows),
            'rows' => $rows,
        ];
    }

    private function contextMatchesActor(User $actor, InvocationContext $context): bool
    {
        if ($context->actorType !== 'staff'
            || $context->actorId !== (string) $actor->getKey()
            || $context->institutionId === null
            || $context->institutionId < 1
            || (int) ($actor->actorScope()->institutionId ?? 0) !== $context->institutionId) {
            return false;
        }

        return $actor->staffProfile()->exists();
    }

    private function hasCurrentListAuthority(User $actor, InvocationContext $context): bool
    {
        try {
            $toolIsEffective = false;
            foreach ($this->catalog->effectiveForActor($actor, $context, $this->authorizer) as $tool) {
                if ($tool->id() === self::SOURCE) {
                    $toolIsEffective = true;
                    break;
                }
            }

            if (! $toolIsEffective || ! $this->authorizer->allowsAny(
                $actor,
                CapabilityCatalog::examSessionManagementCapabilities(),
                ['institution_id' => $context->institutionId],
            )) {
                return false;
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array<string, mixed> $input */
    private function validListInput(array $input): bool
    {
        foreach (array_keys($input) as $key) {
            if (! in_array($key, ['search', 'status', 'academic_cycle_id'], true)) {
                return false;
            }
        }

        if (array_key_exists('search', $input)
            && (! is_string($input['search']) || trim($input['search']) !== '')) {
            return false;
        }

        if (array_key_exists('status', $input)
            && (! is_string($input['status']) || ! in_array($input['status'], self::STATUSES, true))) {
            return false;
        }

        return ! array_key_exists('academic_cycle_id', $input)
            || (is_int($input['academic_cycle_id']) && $input['academic_cycle_id'] > 0);
    }

    /** @param array<string, mixed> $safeData */
    private function hasExactSafeDataShape(array $safeData): bool
    {
        if (array_diff(array_keys($safeData), ['summary', 'sessions']) !== []
            || ! is_array($safeData['sessions'] ?? null)
            || ! array_is_list($safeData['sessions'])) {
            return false;
        }

        if (isset($safeData['summary'])
            && (! is_array($safeData['summary'])
                || array_diff(array_keys($safeData['summary']), ['total_count', 'assigned_count', 'capacity_count', 'by_status']) !== [])) {
            return false;
        }

        foreach ($safeData['sessions'] as $row) {
            if (! $this->validSourceRow($row)) {
                return false;
            }
        }

        return true;
    }

    private function validSourceRow(mixed $row): bool
    {
        if (! is_array($row)
            || array_diff(array_keys($row), ['id', 'code', 'status', 'starts_at', 'assigned_count', 'room_capacity', 'room_code']) !== []
            || array_diff(['id', 'code', 'status', 'starts_at'], array_keys($row)) !== []
            || ! is_int($row['id'])
            || $row['id'] < 1
            || ! is_string($row['code'])
            || $row['code'] === ''
            || ! is_string($row['status'])
            || ! in_array($row['status'], self::STATUSES, true)) {
            return false;
        }

        return $row['starts_at'] === null || is_string($row['starts_at']);
    }

    private function validCollectionId(string $collectionId): bool
    {
        return $collectionId !== ''
            && strlen($collectionId) <= 128
            && preg_match('/^[\x21-\x7E]+$/D', $collectionId) === 1;
    }

    /** @param array<string, mixed> $collection */
    private function hasExactEnvelopeShape(array $collection, InvocationContext $context): bool
    {
        $expectedKeys = ['version', 'kind', 'id', 'run_id', 'source', 'scope', 'sample_limit', 'returned_count', 'rows'];
        if (array_diff(array_keys($collection), $expectedKeys) !== []
            || array_diff($expectedKeys, array_keys($collection)) !== []) {
            return false;
        }

        return $collection['version'] === 1
            && $collection['kind'] === 'exam_sessions'
            && is_string($collection['id'])
            && $this->validCollectionId($collection['id'])
            && is_string($collection['run_id'])
            && $collection['run_id'] === $context->correlationId
            && $collection['source'] === self::SOURCE
            && $collection['scope'] === 'current_institution'
            && $collection['sample_limit'] === 5
            && is_int($collection['returned_count'])
            && is_array($collection['rows'])
            && array_is_list($collection['rows'])
            && count($collection['rows']) <= 5
            && $collection['returned_count'] === count($collection['rows']);
    }

    private function validCollectionRow(mixed $row): bool
    {
        return is_array($row)
            && array_diff(array_keys($row), ['id', 'code', 'status', 'starts_at', 'actions']) === []
            && array_diff(['id', 'code', 'status', 'starts_at', 'actions'], array_keys($row)) === []
            && is_int($row['id'])
            && $row['id'] > 0
            && is_string($row['code'])
            && $row['code'] !== ''
            && is_string($row['status'])
            && in_array($row['status'], self::STATUSES, true)
            && ($row['starts_at'] === null || is_string($row['starts_at']))
            && $row['actions'] === ['view_facts', 'ask'];
    }
}
