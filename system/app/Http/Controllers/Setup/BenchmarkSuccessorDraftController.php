<?php

namespace App\Http\Controllers\Setup;

use App\AdmissionEngine\Actions\PreviewSyntheticBenchmarkProfiles;
use App\AdmissionEngine\Actions\RestoreBenchmarkSuccessorDraftRevision;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\BenchmarkSuccessorDraftHistoryQuery;
use App\AdmissionEngine\Queries\BenchmarkSuccessorEducationSourceQuery;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityCatalog;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\BenchmarkSuccessorDraftCurrentRequest;
use App\Http\Requests\Setup\BenchmarkSuccessorDraftHistoryRequest;
use App\Http\Requests\Setup\BenchmarkSuccessorEducationSourceRequest;
use App\Http\Requests\Setup\PreviewSyntheticBenchmarkProfilesRequest;
use App\Http\Requests\Setup\RestoreBenchmarkSuccessorDraftRequest;
use App\Http\Requests\Setup\SaveBenchmarkSuccessorDraftRequest;
use App\Http\Requests\Setup\StartBenchmarkSuccessorDraftRequest;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class BenchmarkSuccessorDraftController extends Controller
{
    public function defaults(
        BenchmarkSuccessorDraftCurrentRequest $request,
        Program $program,
        AcademicCycle $cycle,
        BenchmarkSuccessorDraftProtocol $protocol,
        UnreviewedCmiDefaults $defaults,
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        try {
            $data = DB::transaction(function () use ($actor, $program, $cycle, $protocol, $defaults): array {
                $protocol->lockTimeout();
                [, $freshProgram] = $protocol->freshScope($actor, $program, $cycle, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, false);
                $proposal = $defaults->forProgram($freshProgram->code);
                $sources = $this->proposalEducationSources(
                    (int) $freshProgram->institution_id,
                    $proposal['education_relationship_proposals'] ?? [],
                );

                return ['version' => 'unreviewed-cmi-default-proposal-v1', 'proposal' => $proposal, 'education_sources' => $sources];
            });
        } catch (AuthorizationException $exception) {
            return $this->denied($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalid($exception);
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    /** @param list<array<string,mixed>> $proposals
     * @return list<array<string,mixed>>
     */
    private function proposalEducationSources(int $institutionId, array $proposals): array
    {
        $expected = [];
        foreach ($proposals as $proposal) {
            $pathway = $proposal['pathway'] ?? null;
            $namespace = $proposal['source_namespace'] ?? null;
            $key = $proposal['source_key'] ?? null;
            if (! in_array($pathway, ['new', 'transferee'], true) || ! is_string($namespace) || ! is_string($key)) {
                continue;
            }
            $expected[$namespace."\0".$key] = $pathway === 'new' ? 'strands' : 'previous_courses';
        }
        if ($expected === []) {
            return [];
        }

        $crosswalkRows = DB::table('education_catalog_entries as entries')
            ->join('education_catalog_source_crosswalks as sources', function ($join): void {
                $join->on('sources.education_catalog_entry_id', '=', 'entries.id')
                    ->on('sources.institution_id', '=', 'entries.institution_id');
            })
            ->where('entries.institution_id', $institutionId)
            ->whereIn('entries.category', ['strands', 'previous_courses'])
            ->whereIn('sources.source_namespace', array_values(array_unique(array_map(
                static fn (string $tuple): string => explode("\0", $tuple, 2)[0],
                array_keys($expected),
            ))))
            ->whereIn('sources.source_key', array_values(array_unique(array_map(
                static fn (string $tuple): string => explode("\0", $tuple, 2)[1],
                array_keys($expected),
            ))))
            ->get([
                'entries.id', 'entries.category', 'entries.version', 'entries.name', 'entries.acronym', 'entries.aliases',
                'entries.classification', 'entries.is_active', 'sources.source_namespace', 'sources.source_key',
            ]);
        $rows = $crosswalkRows->filter(static function (object $row) use ($expected): bool {
            $identity = $row->source_namespace."\0".$row->source_key;
            return ($expected[$identity] ?? null) === $row->category;
        })->keyBy(static fn (object $row): int => (int) $row->id);
        $localIds = [];
        foreach ($expected as $identity => $category) {
            [$namespace, $key] = explode("\0", $identity, 2);
            if ($namespace === 'education-catalog-entry' && ctype_digit($key)) {
                $localIds[(int) $key] = $category;
            }
        }
        if ($localIds !== []) {
            $localRows = EducationCatalogEntry::query()
                ->where('institution_id', $institutionId)
                ->whereIn('category', ['strands', 'previous_courses'])
                ->whereIn('id', array_keys($localIds))
                ->get(['id', 'category', 'version', 'name', 'acronym', 'aliases', 'classification', 'is_active']);
            foreach ($localRows as $row) {
                if (($localIds[(int) $row->id] ?? null) === $row->category) {
                    $rows->put((int) $row->id, (object) [...$row->getAttributes(), 'source_namespace' => 'education-catalog-entry', 'source_key' => (string) $row->id]);
                }
            }
        }

        return $rows->map(static fn (object $row): array => [
            'pathway' => $row->category === 'strands' ? 'new' : 'transferee',
            'source_namespace' => $row->source_namespace,
            'source_key' => $row->source_key,
            'label' => $row->name,
            'classification' => $row->classification,
            'acronym' => $row->acronym,
            'aliases' => is_array($row->aliases) ? $row->aliases : (json_decode((string) $row->aliases, true) ?: []),
            'entry_id' => (int) $row->id,
            'entry_version' => (int) $row->version,
            'active' => (bool) $row->is_active,
        ])->values()->all();
    }

    public function current(
        BenchmarkSuccessorDraftCurrentRequest $request,
        Program $program,
        AcademicCycle $cycle,
        BenchmarkSuccessorDraftProtocol $protocol,
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        try {
            /** @return array{draft: AdmissionBenchmarkDraft, revision: ?AdmissionBenchmarkRevision}|null */
            $state = DB::transaction(function () use ($actor, $program, $cycle, $protocol): ?array {
                $protocol->lockTimeout();
                [, $lockedProgram, $lockedCycle] = $protocol->freshScope(
                    $actor,
                    $program,
                    $cycle,
                    CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW,
                    false,
                );
                $draft = AdmissionBenchmarkDraft::query()
                    ->where('institution_id', $lockedProgram->institution_id)
                    ->where('program_id', $lockedProgram->id)
                    ->where('academic_cycle_id', $lockedCycle->id)
                    ->lockForUpdate()
                    ->first();

                if ($draft === null) {
                    return null;
                }
                $revision = $draft->draft_protocol === 'incomplete_successor'
                    ? $protocol->assertCurrentChain($draft)
                    : null;
                $freshness = [];
                $relationshipProposals = [];
                if ($revision !== null && in_array($revision->authoring_version, ['successor-json-v2', 'successor-json-v3', 'successor-json-v4', 'successor-json-v5', 'successor-json-v6'], true)) {
                    $content = $protocol->persistedContent($revision->content);
                    $relationshipProposals = $content['education_relationship_proposals'] ?? [];
                    $identities = $content['unreviewed_education_identities'] ?? [];
                    $activeEntries = DB::table('education_catalog_entries')
                        ->where('institution_id', $lockedProgram->institution_id)
                        ->whereIn('category', ['strands', 'previous_courses'])
                        ->where('is_active', true)
                        ->whereIn('id', collect($identities)->pluck('source_entry_id')->unique()->values())
                        ->get(['id', 'category', 'version'])
                        ->keyBy('id');
                    foreach ($identities as $identity) {
                        $entry = $activeEntries->get($identity['source_entry_id']);
                        $matches = $entry !== null && $entry->category === $identity['pathway'];
                        $freshness[] = [
                            'pathway' => $identity['pathway'],
                            'source_entry_id' => $identity['source_entry_id'],
                            'captured_version' => $identity['source_entry_version'],
                            'status' => ! $matches ? 'unavailable' : ((int) $entry->version === $identity['source_entry_version'] ? 'current' : 'stale'),
                            ...($matches ? ['current_version' => (int) $entry->version] : []),
                        ];
                    }
                }

                return [
                    'draft' => $draft,
                    'revision' => $revision,
                    'freshness' => $freshness,
                    'education_sources' => $revision?->authoring_version === 'successor-json-v6'
                        ? $this->proposalEducationSources((int) $lockedProgram->institution_id, $relationshipProposals)
                        : [],
                ];
            });
        } catch (AuthorizationException $exception) {
            return $this->denied($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalid($exception);
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            $conflict = $protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                return $this->conflict($conflict);
            }

            throw $exception;
        }

        if ($state === null) {
            return response()->json(['status' => 'success', 'draft' => null]);
        }

        /** @var AdmissionBenchmarkDraft $draft */
        $draft = $state['draft'];
        if ($draft->draft_protocol !== 'incomplete_successor') {
            return response()->json([
                'status' => 'conflict',
                'conflict_code' => 'legacy_draft_collision',
                'message' => 'A legacy benchmark draft already occupies this program scope.',
            ], 409);
        }

        return response()->json([
            'status' => 'success',
            'education_sources' => $state['education_sources'],
            'draft' => [
                'draft_identity' => $draft->draft_identity,
                'current_version' => $draft->current_version,
                'revision' => $state['revision'] === null ? null : $this->revisionData($state['revision']),
                'education_source_freshness' => $state['freshness'],
            ],
        ]);
    }

    public function start(
        StartBenchmarkSuccessorDraftRequest $request,
        Program $program,
        AcademicCycle $cycle,
        StartBenchmarkSuccessorDraft $action,
    ): JsonResponse {
        return $this->respond($request, function (User $actor, array $input) use ($program, $cycle, $action): AdmissionBenchmarkRevision {
            return $action->handle($actor, $program, $cycle, $input['reason'], $input['idempotency_key']);
        });
    }

    public function save(
        SaveBenchmarkSuccessorDraftRequest $request,
        Program $program,
        AcademicCycle $cycle,
        SaveBenchmarkSuccessorDraft $action,
    ): JsonResponse {
        return $this->respond($request, function (User $actor, array $input) use ($program, $cycle, $action): AdmissionBenchmarkRevision {
            return $action->handle(
                $actor,
                $program,
                $cycle,
                $input['content'],
                (int) $input['expected_version'],
                (string) ($input['reason'] ?? ''),
                $input['idempotency_key'],
                $input['pending_education_identities'] ?? [],
                $input['pending_profile_generations'] ?? [],
                $input['education_relationship_selections'] ?? [],
            );
        });
    }

    public function generationPreview(
        PreviewSyntheticBenchmarkProfilesRequest $request,
        Program $program,
        AcademicCycle $cycle,
        PreviewSyntheticBenchmarkProfiles $action,
        BenchmarkSuccessorDraftProtocol $protocol,
    ): JsonResponse {
        abort_unless(
            config('admission_engine.profile_generation_enabled', false),
            404,
        );
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $input = $request->validated();
        try {
            $result = $action->handle($actor, $program, $cycle, $input['source_revision_identity'], $input['settings']);
        } catch (AuthorizationException $exception) {
            return $this->denied($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalid($exception);
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            $conflict = $protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                return $this->conflict($conflict);
            }
            throw $exception;
        }

        return response()->json($result);
    }

    public function educationSources(
        BenchmarkSuccessorEducationSourceRequest $request,
        Program $program,
        AcademicCycle $cycle,
        BenchmarkSuccessorEducationSourceQuery $query,
        BenchmarkSuccessorDraftProtocol $protocol,
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $input = $request->validated();
        try {
            $filters = [
                'search' => (string) ($input['search'] ?? ''),
                'discipline_code' => (string) ($input['discipline_code'] ?? ''),
                'qualification_level' => (string) ($input['qualification_level'] ?? ''),
                'assignment' => (string) ($input['assignment'] ?? 'all'),
            ];
            $page = $query->handle(
                $actor,
                $program,
                $cycle,
                $input['pathway'],
                isset($input['after']) ? (int) $input['after'] : null,
                isset($input['limit']) ? (int) $input['limit'] : 50,
                $filters,
            );
        } catch (AuthorizationException $exception) {
            return $this->denied($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalid($exception);
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            $conflict = $protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                return $this->conflict($conflict);
            }
            throw $exception;
        }

        return response()->json(['status' => 'success', ...$page]);
    }

    public function history(
        BenchmarkSuccessorDraftHistoryRequest $request,
        Program $program,
        AcademicCycle $cycle,
        string $draftIdentity,
        BenchmarkSuccessorDraftHistoryQuery $query,
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        try {
            $revisions = $query->handle($actor, $program, $cycle, $draftIdentity);
        } catch (AuthorizationException $exception) {
            return $this->denied($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalid($exception);
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        }

        return response()->json([
            'status' => 'success',
            'draft_identity' => $draftIdentity,
            'revisions' => $revisions->map(fn (AdmissionBenchmarkRevision $revision): array => $this->revisionData($revision))->values(),
        ]);
    }

    public function restore(
        RestoreBenchmarkSuccessorDraftRequest $request,
        Program $program,
        AcademicCycle $cycle,
        string $draftIdentity,
        RestoreBenchmarkSuccessorDraftRevision $action,
    ): JsonResponse {
        return $this->respond($request, function (User $actor, array $input) use ($program, $cycle, $draftIdentity, $action): AdmissionBenchmarkRevision {
            return $action->handle(
                $actor,
                $program,
                $cycle,
                $draftIdentity,
                $input['source_revision_identity'],
                (int) $input['expected_version'],
                $input['reason'],
                $input['idempotency_key'],
            );
        });
    }

    /** @param callable(User, array<string, mixed>): AdmissionBenchmarkRevision $command */
    private function respond(FormRequest $request, callable $command): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        try {
            $revision = $command($actor, $request->validated());
        } catch (AuthorizationException $exception) {
            return $this->denied($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalid($exception);
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (RuntimeException $exception) {
            $conflict = $this->knownRuntimeConflict($exception);
            if ($conflict !== null) {
                return $this->conflict($conflict);
            }

            throw $exception;
        }

        return response()->json([
            'status' => 'success',
            'revision' => $this->revisionData($revision),
        ]);
    }

    private function revisionData(AdmissionBenchmarkRevision $revision): array
    {
        $revision->loadMissing('draft');

        return [
            'draft_identity' => $revision->draft->draft_identity,
            'revision_identity' => $revision->revision_identity,
            'version' => $revision->version,
            'actor_id' => $revision->actor_id,
            'content' => $revision->content,
            'authoring_version' => $revision->authoring_version,
            'reason' => $revision->reason,
            'created_at' => $revision->created_at,
        ];
    }

    private function denied(AuthorizationException $exception): JsonResponse
    {
        return response()->json(['status' => 'denied', 'message' => $exception->getMessage()], 403);
    }

    private function invalid(InvalidArgumentException $exception): JsonResponse
    {
        return response()->json(['status' => 'invalid', 'message' => $exception->getMessage()], 422);
    }

    private function conflict(BenchmarkDraftConflict $exception): JsonResponse
    {
        return response()->json([
            'status' => 'conflict',
            'conflict_code' => $exception->conflictCode,
            'message' => $exception->getMessage(),
        ], 409);
    }

    private function knownRuntimeConflict(RuntimeException $exception): ?BenchmarkDraftConflict
    {
        return match ($exception->getMessage()) {
            'Idempotency key was already used with a different request payload.' => new BenchmarkDraftConflict(
                'idempotency_payload_mismatch',
                $exception->getMessage(),
            ),
            'A legacy benchmark draft already occupies this program scope; successor edit is unavailable.' => new BenchmarkDraftConflict(
                'legacy_draft_collision',
                'A legacy benchmark draft already occupies this program scope.',
            ),
            default => null,
        };
    }
}
