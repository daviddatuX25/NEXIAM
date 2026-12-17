<?php

namespace App\Admission\Queries;

use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Models\Admission\ProgramGovernanceMessage;
use App\Models\Admission\ProgramGovernanceRead;
use App\Models\Admission\ProgramGovernanceThread;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class GovernanceMessagesQuery
{
    private const TOPICS = ['benchmark', 'quota', 'advising'];

    public function __construct(
        private readonly GovernanceAuthorizer $authorizer,
        private readonly ProgramGovernanceDiscussionQuery $discussions,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, contexts: list<array<string, mixed>>, topics: list<string>, total: int, offset: int, next_offset: ?int, has_more: bool}
     */
    public function list(
        User $actor,
        ?int $programId = null,
        ?int $cycleId = null,
        ?string $topic = null,
        int $limit = 100,
        int $offset = 0,
    ): array {
        $freshActor = $this->freshActiveStaffActor($actor);
        if ($freshActor === null) {
            return $this->emptyPage();
        }

        if ($topic !== null && ! in_array($topic, self::TOPICS, true)) {
            return $this->emptyPage();
        }

        $institutionId = $freshActor->actorScope()->institutionId;
        if ($institutionId === null) {
            return $this->emptyPage();
        }

        $limit = min(100, max(1, $limit));
        $requestedOffset = max(0, $offset);
        $programs = Program::query()
            ->where('institution_id', $institutionId)
            ->when($programId !== null, fn ($query) => $query->whereKey($programId))
            ->orderBy('id')
            ->get(['id', 'institution_id', 'code', 'name', 'is_admission_offered']);
        $cycles = AcademicCycle::query()
            ->where('institution_id', $institutionId)
            ->when($cycleId !== null, fn ($query) => $query->whereKey($cycleId))
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'institution_id', 'code', 'name', 'school_year', 'semester', 'is_active']);

        $contexts = [];
        $availableTopics = [];
        $groups = [];
        $total = 0;
        foreach ($programs as $program) {
            foreach ($cycles as $cycle) {
                if ((int) $program->institution_id !== (int) $cycle->institution_id) {
                    continue;
                }

                $contextTopics = [];
                foreach (self::TOPICS as $candidateTopic) {
                    if ($topic !== null && $candidateTopic !== $topic) {
                        continue;
                    }
                    if (! $this->authorizer->allows($freshActor, $this->readCapability($candidateTopic), $program, $cycle)) {
                        continue;
                    }

                    $contextTopics[] = $candidateTopic;
                    $availableTopics[$candidateTopic] = true;
                    $threadCount = ProgramGovernanceThread::query()
                        ->where('institution_id', $institutionId)
                        ->where('program_id', $program->id)
                        ->where('academic_cycle_id', $cycle->id)
                        ->where('topic', $candidateTopic)
                        ->count();
                    $groups[] = [
                        'program' => $program,
                        'cycle' => $cycle,
                        'topic' => $candidateTopic,
                        'count' => $threadCount,
                    ];
                    $total += $threadCount;
                }
                if ($contextTopics !== []) {
                    $contexts[] = [
                        'program' => ['id' => (int) $program->id, 'code' => $program->code, 'name' => $program->name],
                        'cycle' => ['id' => (int) $cycle->id, 'code' => $cycle->code, 'name' => $cycle->name],
                        'topics' => $contextTopics,
                        'context_url' => $this->contextUrl($program, $cycle, $contextTopics[0]),
                    ];
                }
            }
        }

        $rows = [];
        $remainingOffset = $requestedOffset;
        foreach ($groups as $group) {
            $groupCount = $group['count'];
            if ($remainingOffset >= $groupCount) {
                $remainingOffset -= $groupCount;

                continue;
            }

            $page = intdiv($remainingOffset, $limit) + 1;
            $skip = $remainingOffset % $limit;
            $remainingOffset = 0;
            while ($page <= (int) ceil($groupCount / $limit) && count($rows) < $limit) {
                $result = $this->discussions->list(
                    $freshActor,
                    $group['program'],
                    $group['cycle'],
                    $group['topic'],
                    $page,
                    $limit,
                );
                foreach (array_slice($result['threads'], $skip) as $thread) {
                    $rows[] = $this->row($thread, $group['program'], $group['cycle'], $group['topic']);
                    if (count($rows) >= $limit) {
                        break;
                    }
                }
                $skip = 0;
                $page++;
            }
            if (count($rows) >= $limit) {
                break;
            }
        }

        $nextOffset = $requestedOffset + count($rows);
        $hasMore = $nextOffset < $total;

        return [
            'rows' => $rows,
            'contexts' => $contexts,
            'topics' => array_values(array_filter(self::TOPICS, static fn (string $candidateTopic): bool => isset($availableTopics[$candidateTopic]))),
            'total' => $total,
            'offset' => $requestedOffset,
            'next_offset' => $hasMore ? $nextOffset : null,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Count unread governance messages across every authorized context without loading
     * message bodies or limiting the result to the Messages collection page.
     *
     * @return array{count: int, watermark: string}
     */
    public function unreadSummary(User $actor): array
    {

        $threadModel = new ProgramGovernanceThread;
        $messageModel = new ProgramGovernanceMessage;
        $readModel = new ProgramGovernanceRead;
        $threadTable = $threadModel->getTable();
        $messageTable = $messageModel->getTable();
        $readTable = $readModel->getTable();
        $authorizedThreads = $this->authorizer->readableDiscussionThreads($actor)?->select($threadTable.'.id');
        if ($authorizedThreads === null || ! $authorizedThreads->exists()) {
            return ['count' => 0, 'watermark' => hash('sha256', 'governance:'.$actor->getKey().':0')];
        }

        $unreadCount = (int) DB::table($messageTable.' as message')
            ->join($threadTable.' as thread', 'thread.id', '=', 'message.program_governance_thread_id')
            ->leftJoin($readTable.' as marker', function ($join) use ($actor): void {
                $join->on('marker.program_governance_thread_id', '=', 'thread.id')
                    ->where('marker.user_id', '=', $actor->getKey());
            })
            ->leftJoin($messageTable.' as cursor', function ($join): void {
                $join->on('cursor.id', '=', 'marker.last_read_message_id')
                    ->on('cursor.program_governance_thread_id', '=', 'thread.id');
            })
            ->whereIn('thread.id', $authorizedThreads)
            ->where('message.sender_user_id', '!=', $actor->getKey())
            ->where(function ($query): void {
                $query->whereNull('marker.id')
                    ->orWhereNull('marker.last_read_message_id')
                    ->orWhereNull('cursor.id')
                    ->orWhereColumn('message.created_at', '>', 'cursor.created_at')
                    ->orWhere(function ($tie): void {
                        $tie->whereColumn('message.created_at', '=', 'cursor.created_at')
                            ->whereColumn('message.id', '>', 'cursor.id');
                    });
            })
            ->distinct()
            ->count('message.id');

        $messageFacts = DB::table($messageTable.' as message')
            ->join($threadTable.' as thread', 'thread.id', '=', 'message.program_governance_thread_id')
            ->whereIn('thread.id', $authorizedThreads)
            ->selectRaw('COUNT(message.id) AS message_count, COALESCE(SUM(message.id), 0) AS message_id_sum, MAX(message.id) AS latest_message_id, MAX(message.created_at) AS latest_message_at')
            ->first();
        $readFacts = DB::table($readTable.' as marker')
            ->where('marker.user_id', $actor->getKey())
            ->whereIn('marker.program_governance_thread_id', $authorizedThreads)
            ->selectRaw('COUNT(marker.id) AS marker_count, COALESCE(SUM(marker.last_read_message_id), 0) AS read_cursor_sum, MAX(marker.last_read_at) AS latest_read_at, MAX(marker.updated_at) AS latest_marker_update')
            ->first();

        return [
            'count' => $unreadCount,
            'watermark' => hash('sha256', json_encode([
                $unreadCount,
                $messageFacts->message_count ?? 0,
                $messageFacts->message_id_sum ?? 0,
                $messageFacts->latest_message_id,
                $messageFacts->latest_message_at,
                $readFacts->marker_count ?? 0,
                $readFacts->read_cursor_sum ?? 0,
                $readFacts->latest_read_at,
                $readFacts->latest_marker_update,
            ], JSON_THROW_ON_ERROR)),
        ];
    }

    /** @return array<string, mixed>|null */
    public function selected(User $actor, string $typedId): ?array
    {
        if (! preg_match('/\Agovernance:([1-9][0-9]*)\z/', $typedId, $matches)) {
            return null;
        }
        $threadId = filter_var($matches[1], FILTER_VALIDATE_INT);
        if ($threadId === false) {
            return null;
        }

        $freshActor = $this->freshActiveStaffActor($actor);
        if ($freshActor === null) {
            return null;
        }

        $institutionId = $freshActor->actorScope()->institutionId;
        if ($institutionId === null) {
            return null;
        }

        $allowedContexts = [];
        $programs = Program::query()->where('institution_id', $institutionId)->get(['id', 'institution_id', 'code', 'name', 'is_admission_offered']);
        $cycles = AcademicCycle::query()->where('institution_id', $institutionId)->get(['id', 'institution_id', 'code', 'name', 'school_year', 'semester', 'is_active']);
        foreach ($programs as $program) {
            foreach ($cycles as $cycle) {
                if ((int) $program->institution_id !== (int) $cycle->institution_id) {
                    continue;
                }
                foreach (self::TOPICS as $candidateTopic) {
                    if ($this->authorizer->allows($freshActor, $this->readCapability($candidateTopic), $program, $cycle)) {
                        $allowedContexts[] = ['program' => $program, 'cycle' => $cycle, 'topic' => $candidateTopic];
                    }
                }
            }
        }
        if ($allowedContexts === []) {
            return null;
        }

        $thread = ProgramGovernanceThread::query()
            ->where('institution_id', $institutionId)
            ->whereKey($threadId)
            ->where(function (Builder $query) use ($allowedContexts): void {
                foreach ($allowedContexts as $context) {
                    $query->orWhere(function (Builder $scope) use ($context): void {
                        $scope->where('program_id', $context['program']->id)
                            ->where('academic_cycle_id', $context['cycle']->id)
                            ->where('topic', $context['topic']);
                    });
                }
            })
            ->first();
        if ($thread === null) {
            return null;
        }

        foreach ($allowedContexts as $context) {
            if ((int) $context['program']->id !== (int) $thread->program_id
                || (int) $context['cycle']->id !== (int) $thread->academic_cycle_id
                || $context['topic'] !== $thread->topic) {
                continue;
            }
            $history = $this->discussions->history($thread, $freshActor, $context['program'], $context['cycle'], 1, 1);

            return $this->row($history['thread'], $context['program'], $context['cycle'], $context['topic']);
        }

        return null;
    }

    private function freshActiveStaffActor(User $actor): ?User
    {
        $freshActor = User::query()->with('staffProfile')->find($actor->getKey());
        $profile = $freshActor?->staffProfile;

        if ($freshActor === null
            || $profile === null
            || ! $profile->isActive()
            || $profile->deactivated_at !== null
            || $profile->institution_id === null) {
            return null;
        }

        return $freshActor;
    }

    private function emptyPage(): array
    {
        return ['rows' => [], 'contexts' => [], 'topics' => [], 'total' => 0, 'offset' => 0, 'next_offset' => null, 'has_more' => false];
    }

    /** @return array<string, mixed> */
    private function row(array $thread, Program $program, AcademicCycle $cycle, string $topic): array
    {
        return [
            'type' => 'governance',
            'typed_id' => 'governance:'.(int) $thread['id'],
            'thread' => $thread,
            'program' => ['id' => (int) $program->id, 'code' => $program->code, 'name' => $program->name],
            'cycle' => ['id' => (int) $cycle->id, 'code' => $cycle->code, 'name' => $cycle->name],
            'context_url' => $this->contextUrl($program, $cycle, $topic, $thread),
            'history_url' => route('setup.admission-support.discussions.history', ['program' => $program->id, 'cycle' => $cycle->id]),
            'send_url' => route('setup.admission-support.discussions.send', ['program' => $program->id, 'cycle' => $cycle->id]),
            'read_url' => route('setup.admission-support.discussions.read', ['program' => $program->id, 'cycle' => $cycle->id]),
            'state_url' => route('setup.admission-support.discussions.state', ['program' => $program->id, 'cycle' => $cycle->id]),
        ];
    }

    /** @param array<string, mixed>|null $thread */
    private function contextUrl(Program $program, AcademicCycle $cycle, string $topic, ?array $thread = null): ?string
    {
        if (! $program->is_admission_offered) {
            return null;
        }

        return route('setup.decision-support.index', [
            'program_id' => $program->id,
            'cycle_id' => $cycle->id,
            'tab' => 'discussion',
            'governance_topic' => $topic,
            ...array_filter([
                'governance_thread_id' => $thread['id'] ?? null,
                'governance_benchmark_revision_id' => $thread['admission_benchmark_revision_id'] ?? null,
                'governance_quota_change_id' => $thread['quota_change_id'] ?? null,
            ], static fn ($value): bool => $value !== null),
        ], false);
    }

    private function readCapability(string $topic): string
    {
        return match ($topic) {
            'benchmark' => CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ,
            'quota' => CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_QUOTA_READ,
            default => CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_ADVISING_READ,
        };
    }
}
