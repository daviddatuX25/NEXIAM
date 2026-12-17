<?php

declare(strict_types=1);

namespace App\Admission\Queries;

use App\Admission\Support\ApplicantOfficeInquiryAccess;
use App\Admission\Support\CaseConversationToken;
use App\Admission\Support\RecordThreadService;
use App\Authorization\GovernanceAuthorizer;
use App\Communications\OfficeCoordination\Queries\OfficeCoordinationQuery;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Admission\ApplicantOfficeInquiryMessage;
use App\Models\Admission\ProgramGovernanceMessage;
use App\Models\Admission\ProgramGovernanceThread;
use App\Models\Admission\RecordThread;
use App\Models\Admission\RecordThreadMessage;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class MessagesInboxQuery
{
    private const SOURCES = [
        'offices' => [ApplicantOfficeInquiry::class, ApplicantOfficeInquiryMessage::class, 'applicant_office_inquiry_messages', 'applicant_office_inquiry_reads', 'applicant_office_inquiry_id', 'latest_message_sequence'],
        'coordination' => [OfficeCoordinationConversation::class, OfficeCoordinationMessage::class, 'office_coordination_messages', 'office_coordination_reads', 'conversation_id', 'latest_sequence'],
        'case_threads' => [RecordThread::class, RecordThreadMessage::class, 'record_thread_messages', 'record_thread_reads', 'record_thread_id', 'latest_message_sequence'],
        'governance' => [ProgramGovernanceThread::class, ProgramGovernanceMessage::class, 'program_governance_messages', 'program_governance_reads', 'program_governance_thread_id', null],
    ];

    public function __construct(
        private readonly ApplicantOfficeInquiryQuery $inquiries,
        private readonly OfficeCoordinationQuery $coordination,
        private readonly RecordThreadService $cases,
        private readonly GovernanceAuthorizer $governance,
        private readonly RecordAuditEvent $audit,
    ) {}

    /** @param array<string, bool> $groups @return array<string, mixed> */
    public function page(User $actor, array $groups, array $input = [], int $limit = 20): array
    {
        $filters = Validator::make($input, [
            'filter' => ['nullable', 'in:all,unread,offices,coordination,case_threads,governance'],
            'search' => ['nullable', 'string', 'max:120'],
            'inbox_cursor' => ['nullable', 'string', 'max:4096'],
        ])->validate();
        $filter = $filters['filter'] ?? 'all';
        $search = trim($filters['search'] ?? '');
        $limit = max(1, min(50, $limit));
        $principal = hash('sha256', CaseConversationToken::presentationContext($actor));
        $binding = hash('sha256', json_encode([$principal, $filter, $search], JSON_THROW_ON_ERROR));
        $boundary = $this->decode($filters['inbox_cursor'] ?? null, $binding);

        return DB::transaction(function () use ($actor, $groups, $filter, $search, $limit, $binding, $boundary): array {
            $union = null;
            foreach (self::SOURCES as $type => $source) {
                if (! ($groups[$type] ?? false) || (! in_array($filter, ['all', 'unread'], true) && $filter !== $type)) {
                    continue;
                }
                $scope = $this->scope($type, $actor);
                if ($scope === null) {
                    continue;
                }
                [$rootClass, , $messages, $reads, $foreignKey, $sequence] = $source;
                $table = (new $rootClass)->getTable();
                $authorized = $scope->select($table.'.id')->reorder()->toBase();
                $messageWhere = 'm.'.$foreignKey.' = t.id'.($sequence === null ? '' : ' AND m.sequence <= t.'.$sequence);
                $latestOrder = $sequence === null ? 'm.created_at DESC, m.id DESC' : 'm.sequence DESC';
                $activity = 'COALESCE((SELECT m.created_at FROM '.$messages.' m WHERE '.$messageWhere.' ORDER BY '.$latestOrder.' LIMIT 1), t.created_at)';
                $lastMessage = '(SELECT CAST(m.id AS TEXT) FROM '.$messages.' m WHERE '.$messageWhere.' ORDER BY '.$latestOrder.' LIMIT 1)';
                $unread = $sequence === null
                    ? '(SELECT COUNT(*) FROM '.$messages.' m LEFT JOIN '.$reads.' r ON r.'.$foreignKey.' = t.id AND r.user_id = ? LEFT JOIN '.$messages.' marker ON marker.id = r.last_read_message_id AND marker.'.$foreignKey.' = t.id WHERE '.$messageWhere.' AND m.sender_user_id <> ? AND (marker.id IS NULL OR m.created_at > marker.created_at OR (m.created_at = marker.created_at AND m.id > marker.id)))'
                    : '(SELECT COUNT(*) FROM '.$messages.' m WHERE '.$messageWhere.' AND (m.sender_user_id IS NULL OR m.sender_user_id <> ?) AND m.sequence > COALESCE((SELECT r.last_read_sequence FROM '.$reads.' r WHERE r.'.$foreignKey.' = t.id AND r.user_id = ?), 0))';
                $query = DB::table($table.' as t')->whereIn('t.id', $authorized)
                    ->selectRaw('? AS type, CAST(t.id AS TEXT) AS root_id, ? || CAST(t.id AS TEXT) AS typed_id, t.subject AS title, '.$activity.' AS activity_at, '.$lastMessage.' AS message_id, '.$unread.' AS unread_count', [$type, $type.':', $actor->id, $actor->id]);
                if ($search !== '') {
                    $query->whereRaw("LOWER(t.subject) LIKE LOWER(?) ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%']);
                }
                $union = $union === null ? $query : $union->unionAll($query);
            }
            if ($union === null) {
                return ['rows' => [], 'next_cursor' => null, 'filters' => ['filter' => $filter, 'search' => $search]];
            }
            $query = DB::query()->fromSub($union, 'inbox');
            if ($filter === 'unread') {
                $query->where('unread_count', '>', 0);
            }
            $candidates = collect();
            $scan = $boundary;
            do {
                $window = clone $query;
                if ($scan !== null) {
                    $window->where(fn ($where) => $where->where('activity_at', '<', $scan['activity'])
                        ->orWhere(fn ($tie) => $tie->where('activity_at', '=', $scan['activity'])->where('typed_id', '<', $scan['id'])));
                }
                $batch = $window->orderByDesc('activity_at')->orderByDesc('typed_id')->limit($limit + 1)->get();
                foreach ($batch as $candidate) {
                    $scan = ['activity' => (string) $candidate->activity_at, 'id' => (string) $candidate->typed_id];
                    if ($this->canReadCandidate($candidate, $actor)) {
                        $candidates->push($candidate);
                    }
                    if ($candidates->count() > $limit) {
                        break;
                    }
                }
            } while ($candidates->count() <= $limit && $batch->count() === $limit + 1);
            $hasMore = $candidates->count() > $limit;
            $candidates = $candidates->take($limit);
            $rows = [];
            foreach ($candidates->groupBy('type') as $type => $batch) {
                [$rootClass, $messageClass] = self::SOURCES[$type];
                $table = (new $rootClass)->getTable();
                $freshScope = $this->scope($type, $actor);
                $freshScope?->with(match ($type) {
                    'offices' => ['attempt.identity'],
                    'governance' => ['program', 'academicCycle'],
                    default => [],
                });
                $roots = $freshScope?->select($table.'.*')->whereIn($table.'.id', $batch->pluck('root_id'))
                    ->get()->keyBy(fn ($root) => (string) $root->id) ?? collect();
                $messageIds = $batch->filter(fn ($candidate) => $roots->has($candidate->root_id))->pluck('message_id')->filter();
                $messages = $messageClass::query()->with('sender:id,name')->whereIn('id', $messageIds)->get()->keyBy(fn ($message) => (string) $message->id);
                foreach ($batch as $candidate) {
                    $root = $roots->get($candidate->root_id);
                    if ($root === null) {
                        continue;
                    }
                    $message = $messages->get($candidate->message_id);
                    $params = ['group' => $type, 'filter' => $filter, 'search' => $search];
                    if ($boundary !== null) {
                        $params['inbox_cursor'] = $this->encode($boundary['activity'], $boundary['id'], $binding);
                    }
                    $selector = match ($type) {
                        'offices' => 'inquiry_id', 'coordination' => 'conversation_id', 'case_threads' => 'thread_id', default => 'governance_id'
                    };
                    $params[$selector] = $type === 'governance' ? 'governance:'.$root->id : (string) $root->id;
                    $withApplicant = $type === 'offices' || ($type === 'case_threads' && $root->thread_type === RecordThread::TYPE_APPLICANT_SUPPORT);
                    $participants = match ($type) {
                        'offices' => ucfirst((string) $root->office).' Office · Applicant',
                        'coordination' => 'Registrar ↔ Guidance',
                        'case_threads' => 'Guidance · Academic program'.($withApplicant ? ' · Applicant' : ''),
                        default => 'Program governance · '.ucfirst((string) $root->topic),
                    };
                    $contextUrl = null;
                    if ($type === 'case_threads') {
                        $summary = app(CaseConversationQuery::class)->selectedSummary((string) $root->id, $actor);
                        $participants = $summary['program_code'].' · '.($summary['applicant']['display_name'] ?? 'Applicant case');
                        $contextUrl = $summary['html_url'];
                    } elseif ($type === 'offices') {
                        $participants = ucfirst((string) $root->office).' Office · '.($root->attempt?->identity?->fullName() ?? 'Public inquiry');
                    } elseif ($type === 'governance') {
                        $participants = ($root->program?->code ?? 'Program').' · '.($root->academicCycle?->name ?? '').' · '.ucfirst((string) $root->topic);
                        if ($root->program?->is_admission_offered) {
                            $contextUrl = route('setup.decision-support.index', array_filter([
                                'program_id' => $root->program_id, 'cycle_id' => $root->academic_cycle_id,
                                'tab' => 'discussion', 'governance_topic' => $root->topic,
                                'governance_thread_id' => $root->id,
                                'governance_benchmark_revision_id' => $root->admission_benchmark_revision_id,
                                'governance_quota_change_id' => $root->quota_change_id,
                            ], static fn ($value): bool => $value !== null), false);
                        }
                    }
                    $rows[$candidate->typed_id] = [
                        'typed_id' => $candidate->typed_id, 'type' => $type, 'title' => $candidate->title,
                        'preview' => $message === null ? '' : Str::limit(preg_replace('/\s+/u', ' ', (string) $message->body) ?? '', 160),
                        'sender_name' => $message?->sender_name ?? $message?->sender?->name ?? ($message === null ? null : 'Applicant'),
                        'sender_is_self' => $message !== null && (string) $message->sender_user_id === (string) $actor->id,
                        'activity_at' => Carbon::parse($candidate->activity_at)->toISOString(),
                        'unread_count' => (int) $candidate->unread_count,
                        'audience' => $withApplicant ? 'With applicant' : 'Staff only',
                        'participants' => $participants, 'context_url' => $contextUrl,
                        'open_url' => route('communications.messages.index', $params, false),
                    ];
                }
            }
            $ordered = $candidates->map(fn ($candidate) => $rows[$candidate->typed_id] ?? null)->filter()->values()->all();
            $this->audit->handle('communications.messages.inbox_viewed', ['actor_id' => $actor->id, 'conversation_ids' => array_column($ordered, 'typed_id')], (string) $actor->id);
            $last = $candidates->last();

            return [
                'rows' => $ordered,
                'next_cursor' => $hasMore && $last !== null ? $this->encode((string) $last->activity_at, (string) $last->typed_id, $binding) : null,
                'filters' => ['filter' => $filter, 'search' => $search],
            ];
        });
    }

    private function scope(string $type, User $actor): ?Builder
    {
        return match ($type) {
            'offices' => $this->inquiries->staffInboxScope($actor),
            'coordination' => $this->coordination->inboxScope($actor),
            'case_threads' => $this->cases->readableThreadsQuery($actor),
            default => $this->governance->readableDiscussionThreads($actor),
        };
    }

    private function canReadCandidate(object $candidate, User $actor): bool
    {
        if ($candidate->type === 'offices') {
            $inquiry = ApplicantOfficeInquiry::query()->find($candidate->root_id);

            return $inquiry !== null && app(ApplicantOfficeInquiryAccess::class)->canRead($actor, $inquiry);
        }
        if ($candidate->type === 'case_threads') {
            $thread = RecordThread::query()->with('attempt')->find($candidate->root_id);

            return $thread !== null && $thread->attempt !== null
                && $this->cases->staffCanParticipate($actor, $thread->attempt, $thread->program_id === null ? null : (int) $thread->program_id, (string) $thread->thread_type)
                && $this->cases->canRead($thread, $actor);
        }

        return true;
    }

    private function encode(string $activity, string $id, string $binding): string
    {
        return Crypt::encryptString(json_encode(['activity' => $activity, 'id' => $id, 'binding' => $binding, 'expires' => now()->addHour()->timestamp], JSON_THROW_ON_ERROR));
    }

    private function decode(?string $cursor, string $binding): ?array
    {
        if ($cursor === null || $cursor === '') {
            return null;
        }
        try {
            $decoded = json_decode(Crypt::decryptString($cursor), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded) || ($decoded['binding'] ?? null) !== $binding || ! is_string($decoded['activity'] ?? null) || ! is_string($decoded['id'] ?? null) || ! is_int($decoded['expires'] ?? null) || $decoded['expires'] < now()->timestamp) {
                throw new \RuntimeException('Invalid inbox cursor.');
            }

            return $decoded;
        } catch (Throwable) {
            throw ValidationException::withMessages(['inbox_cursor' => 'The inbox changed or its cursor expired. Return to the latest conversations.']);
        }
    }
}
