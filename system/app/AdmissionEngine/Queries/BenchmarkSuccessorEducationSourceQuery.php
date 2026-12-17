<?php

namespace App\AdmissionEngine\Queries;

use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class BenchmarkSuccessorEducationSourceQuery
{
    private const PAGE_SIZE = 50;

    public function __construct(private BenchmarkSuccessorDraftProtocol $protocol) {}

    /**
     * @param array{search?:string,discipline_code?:string,qualification_level?:string,assignment?:string} $filters
     * @return array{
     *     items:list<array{id:int,version:int,label:string,acronym:?string,demo_label:?string,classification:?string,source_namespace:?string,source_key:?string,aliases:list<string>,qualification_level:?string,discipline_code:?string,discipline_name:?string,assignment:?string}>,
     *     next_cursor:?int,
     *     disciplines:list<array{code:string,name:string}>
     * }
     */
    public function handle(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        string $category,
        ?int $afterId = null,
        int $limit = self::PAGE_SIZE,
        array $filters = [],
    ): array {
        if (! in_array($category, ['strands', 'previous_courses'], true)
            || ($afterId !== null && $afterId < 1)
            || $limit < 1 || $limit > self::PAGE_SIZE
            || ! in_array($filters['assignment'] ?? 'all', ['all', 'assigned', 'unassigned'], true)
            || ($category !== 'previous_courses' && (($filters['discipline_code'] ?? '') !== '' || ($filters['qualification_level'] ?? '') !== ''))) {
            throw new InvalidArgumentException('The requested benchmark source page is invalid.');
        }

        return DB::transaction(function () use ($actor, $program, $cycle, $category, $afterId, $limit, $filters): array {
            $this->protocol->lockTimeout();
            [, $lockedProgram, $lockedCycle] = $this->protocol->freshScope(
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
                ->first();
            $proposals = $draft?->currentRevision()?->content['education_relationship_proposals'] ?? [];
            $pathway = $category === 'strands' ? 'new' : 'transferee';
            $assignmentByIdentity = [];
            foreach ($proposals as $proposal) {
                if (($proposal['pathway'] ?? null) === $pathway
                    && is_string($proposal['source_namespace'] ?? null)
                    && is_string($proposal['source_key'] ?? null)) {
                    $identity = $proposal['source_namespace']."\0".$proposal['source_key'];
                    $assignmentByIdentity[$identity] = ($proposal['category'] ?? null) === null
                        ? 'unknown'
                        : (string) $proposal['category'];
                }
            }
            $assignedIds = [];
            if ($assignmentByIdentity !== []) {
                $crosswalks = DB::table('education_catalog_source_crosswalks')
                    ->where('institution_id', $lockedProgram->institution_id)
                    ->whereIn('source_namespace', array_values(array_unique(array_map(
                        static fn (string $identity): string => explode("\0", $identity, 2)[0],
                        array_keys($assignmentByIdentity),
                    ))))
                    ->whereIn('source_key', array_values(array_unique(array_map(
                        static fn (string $identity): string => explode("\0", $identity, 2)[1],
                        array_keys($assignmentByIdentity),
                    ))))
                    ->get(['education_catalog_entry_id', 'source_namespace', 'source_key']);
                foreach ($crosswalks as $crosswalk) {
                    $identity = $crosswalk->source_namespace."\0".$crosswalk->source_key;
                    if (isset($assignmentByIdentity[$identity])) {
                        $assignedIds[(int) $crosswalk->education_catalog_entry_id] = $assignmentByIdentity[$identity];
                    }
                }
                foreach (array_keys($assignmentByIdentity) as $identity) {
                    [$namespace, $key] = explode("\0", $identity, 2);
                    if ($namespace === 'education-catalog-entry' && ctype_digit($key)) {
                        $assignedIds[(int) $key] = $assignmentByIdentity[$identity];
                    }
                }
            }

            $disciplines = $category === 'previous_courses'
                ? DB::table('education_catalog_entries')
                    ->where('institution_id', $lockedProgram->institution_id)
                    ->where('category', 'previous_courses')
                    ->where('is_active', true)
                    ->where('qualification_level', 'bachelor')
                    ->whereNotNull('discipline_code')
                    ->whereNotNull('discipline_name')
                    ->select('discipline_code as code', 'discipline_name as name')
                    ->distinct()->orderBy('discipline_code')->get()
                    ->map(static fn (object $row): array => ['code' => (string) $row->code, 'name' => (string) $row->name])->values()->all()
                : [];
            $query = DB::table('education_catalog_entries as entries')
                ->leftJoin('education_catalog_source_crosswalks as sources', static function (\Illuminate\Database\Query\JoinClause $join): void {
                    $join->on('sources.education_catalog_entry_id', '=', 'entries.id')
                        ->on('sources.institution_id', '=', 'entries.institution_id');
                })
                ->where('entries.institution_id', $lockedProgram->institution_id)
                ->where('entries.category', $category)
                ->where('entries.is_active', true)
                ->when($category === 'previous_courses', static fn ($builder) => $builder->where('entries.qualification_level', 'bachelor'))
                ->when(($filters['discipline_code'] ?? '') !== '', static fn ($builder) => $builder->where('entries.discipline_code', $filters['discipline_code']))
                ->when(($filters['qualification_level'] ?? '') !== '', static fn ($builder) => $builder->where('entries.qualification_level', $filters['qualification_level']))
                ->when(($filters['search'] ?? '') !== '', static function ($builder) use ($filters): void {
                    $term = '%'.trim((string) $filters['search']).'%';
                    $builder->where(function ($matches) use ($term): void {
                        $matches->whereLike('entries.name', $term)
                            ->orWhereLike('entries.acronym', $term)
                            ->orWhereLike('entries.demo_label', $term)
                            ->orWhereLike('entries.aliases', $term)
                            ->orWhereExists(function ($crosswalks) use ($term): void {
                                $crosswalks->selectRaw('1')
                                    ->from('education_catalog_source_crosswalks as matching_sources')
                                    ->whereColumn('matching_sources.education_catalog_entry_id', 'entries.id')
                                    ->whereColumn('matching_sources.institution_id', 'entries.institution_id')
                                    ->where(function ($source) use ($term): void {
                                        $source->whereLike('matching_sources.source_namespace', $term)
                                            ->orWhereLike('matching_sources.source_key', $term);
                                    });
                            });
                    });
                })
                ->when(($filters['assignment'] ?? 'all') === 'assigned', static fn ($builder) => $assignedIds === [] ? $builder->whereRaw('1 = 0') : $builder->whereIn('entries.id', array_keys($assignedIds)))
                ->when(($filters['assignment'] ?? 'all') === 'unassigned' && $assignedIds !== [], static fn ($builder) => $builder->whereNotIn('entries.id', array_keys($assignedIds)))
                ->when($afterId !== null, static fn ($builder) => $builder->where('entries.id', '>', $afterId))
                ->orderBy('entries.id')
                ->limit($limit + 1);
            $rows = $query->get([
                'entries.id',
                'entries.version',
                'entries.name',
                'entries.acronym',
                'entries.demo_label',
                'entries.classification',
                'entries.aliases',
                'entries.qualification_level',
                'entries.discipline_code',
                'entries.discipline_name',
                'sources.source_namespace',
                'sources.source_key',
            ]);
            $hasMore = $rows->count() > $limit;
            $items = $rows->take($limit)->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'version' => (int) $row->version,
                'label' => (string) $row->name,
                'acronym' => $row->acronym === null ? null : (string) $row->acronym,
                'demo_label' => $row->demo_label === null ? null : (string) $row->demo_label,
                'source_namespace' => $row->source_namespace === null ? 'education-catalog-entry' : (string) $row->source_namespace,
                'source_key' => $row->source_key === null ? (string) $row->id : (string) $row->source_key,
                'aliases' => is_array($row->aliases) ? $row->aliases : (json_decode((string) $row->aliases, true) ?: []),
                'qualification_level' => $row->qualification_level === null ? null : (string) $row->qualification_level,
                'discipline_code' => $row->discipline_code === null ? null : (string) $row->discipline_code,
                'discipline_name' => $row->discipline_name === null ? null : (string) $row->discipline_name,
                'assignment' => $assignedIds[(int) $row->id] ?? null,
            ])->values()->all();

            return [
                'items' => $items,
                'next_cursor' => $hasMore ? $items[array_key_last($items)]['id'] : null,
                'disciplines' => $disciplines,
            ];
        });
    }
}
