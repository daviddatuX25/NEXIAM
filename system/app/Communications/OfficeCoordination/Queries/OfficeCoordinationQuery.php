<?php

namespace App\Communications\OfficeCoordination\Queries;

use App\Admission\Queries\ApplicantActionMenuQuery;
use App\Admission\Support\CaseConversationToken;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Access\OfficeCoordinationAccess;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationActor;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\Communications\OfficeCoordinationRead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class OfficeCoordinationQuery
{
    private const int MAX_PAGE_SIZE = 50;

    public function __construct(private readonly OfficeCoordinationAccess $access) {}

    /** @return Builder<OfficeCoordinationConversation> */
    public function inboxScope(User $actor): Builder
    {
        return $this->accessibleConversations(
            $this->access->requireActor($actor, CapabilityCatalog::OFFICE_COORDINATION_VIEW),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array{id:string,subject:string,origin_office:string,recipient_office:string,academic_cycle_id:int,status:string,version:int,latest_sequence:string,unread_count:int,updated_at:?string}>
     */
    public function list(User $actor, array $filters = []): LengthAwarePaginator
    {
        if (array_diff(array_keys($filters), ['status', 'search', 'page', 'per_page']) !== []) {
            throw ValidationException::withMessages(['filters' => 'Unsupported office coordination list filters were supplied.']);
        }

        $validated = Validator::make($filters, [
            'status' => ['sometimes', 'string', 'in:all,open,resolved'],
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PAGE_SIZE],
        ])->validate();
        $scope = $this->access->requireActor($actor, CapabilityCatalog::OFFICE_COORDINATION_VIEW);
        $status = $validated['status'] ?? 'all';
        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 25);

        $query = $this->accessibleConversations($scope)
            ->select([
                'id',
                'academic_cycle_id',
                'origin_office',
                'recipient_office',
                'subject',
                'status',
                'version',
                'latest_sequence',
                'updated_at',
            ])
            ->with('academicCycle:id,name')
            ->when($status !== 'all', fn (Builder $conversations) => $conversations->where('status', $status))
            ->when($search !== '', fn (Builder $conversations) => $conversations->whereLike('subject', '%'.$search.'%'))
            ->withCount(['messages as unread_count' => fn (Builder $messages) => $this->unreadMessages($messages, (int) $scope->user->getKey())]);

        $total = (clone $query)->count();
        $rows = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (OfficeCoordinationConversation $conversation): array => [
                'id' => (string) $conversation->getKey(),
                'subject' => (string) $conversation->subject,
                'origin_office' => (string) $conversation->origin_office,
                'recipient_office' => (string) $conversation->recipient_office,
                'academic_cycle_id' => (int) $conversation->academic_cycle_id,
                'cycle_label' => (string) $conversation->academicCycle->name,
                'status' => (string) $conversation->status,
                'version' => (int) $conversation->version,
                'latest_sequence' => (string) $conversation->latest_sequence,
                'unread_count' => (int) $conversation->unread_count,
                'updated_at' => $conversation->updated_at?->toIso8601String(),
            ])
            ->values();

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'page'],
        );
    }

    /**
     * @return array{
     *     conversation:array{id:string,subject:string,origin_office:string,recipient_office:string,academic_cycle_id:int,status:string,version:int,latest_sequence:string,created_at:?string,resolved_at:?string,context:?array{type:string,id:string}},
     *     messages:list<array{id:string,sequence:string,sender_user_id:int,sender_name:string,sender_office:string,body:string,created_at:?string}>,
     *     pagination:array{before_sequence:?string,after_sequence:?string,has_older:bool,has_newer:bool},
     *     observed_sequence:string,
     *     observation_token:string,
     *     own_read_sequence:string,
     *     unread_count:int
     * }
     */
    public function snapshot(
        User $actor,
        string $conversationId,
        int $perPage = self::MAX_PAGE_SIZE,
        ?string $beforeSequence = null,
        ?string $afterSequence = null,
    ): array {
        if ($perPage < 1 || $perPage > self::MAX_PAGE_SIZE || ($beforeSequence !== null && $afterSequence !== null)) {
            throw ValidationException::withMessages(['pagination' => 'Use one supported message cursor and a page size of at most 50.']);
        }

        $before = $beforeSequence === null ? null : $this->sequence($beforeSequence, 'before_sequence');
        $after = $afterSequence === null ? null : $this->sequence($afterSequence, 'after_sequence');
        $scope = $this->access->requireActor($actor, CapabilityCatalog::OFFICE_COORDINATION_VIEW);
        $conversation = $this->access->requireConversation($scope, $conversationId);
        $query = OfficeCoordinationMessage::query()
            ->where('conversation_id', $conversation->getKey())
            ->where('academic_cycle_id', $conversation->academic_cycle_id);

        if ($before !== null) {
            $messages = (clone $query)
                ->where('sequence', '<', $before)
                ->orderByDesc('sequence')
                ->limit($perPage)
                ->get()
                ->reverse()
                ->values();
        } elseif ($after !== null) {
            $messages = (clone $query)
                ->where('sequence', '>', $after)
                ->orderBy('sequence')
                ->limit($perPage)
                ->get();
        } else {
            $messages = (clone $query)
                ->orderByDesc('sequence')
                ->limit($perPage)
                ->get()
                ->reverse()
                ->values();
        }

        $firstSequence = $messages->first()?->sequence;
        $lastSequence = $messages->last()?->sequence;
        $hasOlder = $firstSequence !== null && (clone $query)->where('sequence', '<', $firstSequence)->exists();
        $hasNewer = $lastSequence !== null && (clone $query)->where('sequence', '>', $lastSequence)->exists();
        $observedSequence = $lastSequence === null ? '0' : (string) $lastSequence;
        $read = OfficeCoordinationRead::query()
            ->where('conversation_id', $conversation->getKey())
            ->where('user_id', $scope->user->getKey())
            ->first();
        $ownReadSequence = (int) ($read?->last_read_sequence ?? 0);
        $context = $this->contextReference($scope, $conversation);
        $currentCycle = (int) $conversation->academic_cycle_id === (int) $scope->currentCycle->getKey();
        $allowed = [];
        foreach (['read', 'send', 'resolve', 'reopen'] as $action) {
            $allowed[$action] = ($action === 'read' || $currentCycle)
                && app(CapabilityAuthorizer::class)->decideFresh(
                    $scope->user,
                    'communications.office-coordination.'.$action,
                    ['institution_id' => (int) $scope->profile->institution_id, 'office' => (string) $scope->profile->office],
                )->allowed;
        }

        return [
            'conversation' => [
                'id' => (string) $conversation->getKey(),
                'subject' => (string) $conversation->subject,
                'origin_office' => (string) $conversation->origin_office,
                'recipient_office' => (string) $conversation->recipient_office,
                'academic_cycle_id' => (int) $conversation->academic_cycle_id,
                'cycle_label' => (string) $conversation->academicCycle->name,
                'status' => (string) $conversation->status,
                'version' => (int) $conversation->version,
                'latest_sequence' => (string) $conversation->latest_sequence,
                'created_at' => $conversation->created_at?->toIso8601String(),
                'resolved_at' => $conversation->resolved_at?->toIso8601String(),
                'context' => $context,
            ],
            'capabilities' => $allowed,
            'messages' => $messages->map(fn (OfficeCoordinationMessage $message): array => [
                'id' => (string) $message->getKey(),
                'sequence' => (string) $message->sequence,
                'sender_user_id' => (int) $message->sender_user_id,
                'sender_name' => (string) $message->sender_name,
                'sender_office' => (string) $message->sender_office,
                'body' => (string) $message->body,
                'created_at' => $message->created_at?->toIso8601String(),
            ])->all(),
            'pagination' => [
                'before_sequence' => $firstSequence === null ? null : (string) $firstSequence,
                'after_sequence' => $lastSequence === null ? null : (string) $lastSequence,
                'has_older' => $hasOlder,
                'has_newer' => $hasNewer,
            ],
            'observed_sequence' => $observedSequence,
            'observation_token' => CaseConversationToken::issue($scope->user, $conversation->getKey(), $observedSequence),
            'own_read_sequence' => (string) $ownReadSequence,
            'unread_count' => $this->unreadCountForConversation($conversation, (int) $scope->user->getKey(), $ownReadSequence),
        ];
    }

    public function unreadCount(User $actor): int
    {
        return $this->unreadSummary($actor)['count'];
    }

    /** @return array{count:int,watermark:string} */
    public function unreadSummary(User $actor): array
    {
        $scope = $this->access->requireActor($actor, CapabilityCatalog::OFFICE_COORDINATION_VIEW);
        $aggregate = OfficeCoordinationMessage::query()
            ->whereHas('conversation', fn (Builder $conversations) => $this->applyConversationScope($conversations, $scope))
            ->join('office_coordination_conversations as coordination', 'coordination.id', '=', 'office_coordination_messages.conversation_id')
            ->leftJoin('office_coordination_reads as personal_read', function ($join) use ($scope): void {
                $join->on('personal_read.conversation_id', '=', 'office_coordination_messages.conversation_id')
                    ->where('personal_read.user_id', '=', $scope->user->getKey());
            })
            ->selectRaw('COUNT(*) AS message_count, SUM(coordination.version) AS version_sum, SUM(COALESCE(personal_read.last_read_sequence, 0)) AS read_sum, SUM(CASE WHEN office_coordination_messages.sender_user_id <> ? AND office_coordination_messages.sequence > COALESCE(personal_read.last_read_sequence, 0) THEN 1 ELSE 0 END) AS unread_count', [$scope->user->getKey()])
            ->first();

        return [
            'count' => (int) ($aggregate->unread_count ?? 0),
            'watermark' => hash('sha256', json_encode([
                (string) $scope->user->getKey(),
                (string) $scope->profile->institution_id,
                (string) $scope->profile->office,
                (string) $scope->currentCycle->getKey(),
                $scope->practiceFixtureSetId,
                (string) ($aggregate->message_count ?? 0),
                (string) ($aggregate->version_sum ?? 0),
                (string) ($aggregate->read_sum ?? 0),
            ], JSON_THROW_ON_ERROR)),
        ];
    }

    /**
     * @return Builder<OfficeCoordinationConversation>
     */
    private function accessibleConversations(OfficeCoordinationActor $scope): Builder
    {
        return $this->applyConversationScope(OfficeCoordinationConversation::query(), $scope);
    }

    /**
     * @param  Builder<OfficeCoordinationConversation>  $query
     * @return Builder<OfficeCoordinationConversation>
     */
    private function applyConversationScope(Builder $query, OfficeCoordinationActor $scope): Builder
    {
        return $query
            ->forWorkspace()
            ->whereHas('academicCycle', fn (Builder $cycle) => $cycle
                ->where('institution_id', $scope->profile->institution_id))
            ->where(fn (Builder $pair) => $pair
                ->where('origin_office', $scope->profile->office)
                ->orWhere('recipient_office', $scope->profile->office));
    }

    /**
     * @param  Builder<OfficeCoordinationMessage>  $query
     * @return Builder<OfficeCoordinationMessage>
     */
    private function unreadMessages(Builder $query, int $userId): Builder
    {
        return $query
            ->where('sender_user_id', '!=', $userId)
            ->whereRaw(
                'office_coordination_messages.sequence > COALESCE((SELECT last_read_sequence FROM office_coordination_reads WHERE office_coordination_reads.conversation_id = office_coordination_messages.conversation_id AND office_coordination_reads.user_id = ?), 0)',
                [$userId],
            );
    }

    private function unreadCountForConversation(
        OfficeCoordinationConversation $conversation,
        int $userId,
        int $lastReadSequence,
    ): int {
        return OfficeCoordinationMessage::query()
            ->where('conversation_id', $conversation->getKey())
            ->where('sender_user_id', '!=', $userId)
            ->where('sequence', '>', $lastReadSequence)
            ->count();
    }

    /**
     * @return array{type:string,id:string,url:string}|null
     */
    private function contextReference(
        OfficeCoordinationActor $scope,
        OfficeCoordinationConversation $conversation,
    ): ?array {
        if (! $this->access->canOpenContext($scope, $conversation)) {
            return null;
        }

        if ($conversation->admission_attempt_id !== null) {
            $attempt = AdmissionAttempt::query()->find($conversation->admission_attempt_id);
            $destinations = $attempt === null ? [] : app(ApplicantActionMenuQuery::class)->for($attempt, $scope->user);
            $url = $destinations[0]['url'] ?? null;

            return $url === null ? null : ['type' => 'admission_attempt', 'id' => (string) $conversation->admission_attempt_id, 'url' => $url];
        }

        if ($conversation->consultation_session_id !== null) {
            return ['type' => 'consultation_session', 'id' => (string) $conversation->consultation_session_id,
                'url' => route('consultation.sessions.show', ['session' => $conversation->consultation_session_id], false)];
        }
        if ($conversation->applicant_office_inquiry_id !== null) {
            return ['type' => 'office_inquiry', 'id' => (string) $conversation->applicant_office_inquiry_id,
                'url' => route('communications.messages.index', ['group' => 'offices', 'inquiry_id' => $conversation->applicant_office_inquiry_id], false)];
        }

        return null;
    }

    private function sequence(string $value, string $field): int
    {
        if (strlen($value) > 19 || preg_match('/^(0|[1-9][0-9]*)$/D', $value) !== 1) {
            throw ValidationException::withMessages([$field => 'A canonical message sequence is required.']);
        }

        $sequence = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => PHP_INT_MAX],
        ]);

        if ($sequence === false) {
            throw ValidationException::withMessages([$field => 'A supported message sequence is required.']);
        }

        return $sequence;
    }
}
