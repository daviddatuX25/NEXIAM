<?php

namespace App\Admission\Queries;

use App\Models\Foundation\EducationCatalogEntry;
use App\Foundation\Support\EducationIntakeChoiceManifest;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class EducationCatalogOptionsQuery
{
    public function __construct(private readonly EducationIntakeChoiceManifest $choices) {}

    /**
     * @param array{search?:?string, discipline_code?:?string, cursor?:?int, selected_id?:?int, limit?:int} $filters
     * @return array{
     *   items:list<array{id:int,version:int,label:string,aliases:list<string>,acronym:?string,demo_label:?string,classification:?string,source:?string,source_key:?string,qualification_level:?string,discipline_code:?string,discipline_name:?string}>,
     *   next_cursor:?int,
     *   selected:?array{id:int,version:int,label:string,aliases:list<string>,acronym:?string,demo_label:?string,classification:?string,source:?string,source_key:?string,qualification_level:?string,discipline_code:?string,discipline_name:?string},
     *   disciplines:list<array{code:string,name:string}>
     * }
     */
    public function search(int $institutionId, string $category, array $filters): array
    {
        $limit = $filters['limit'] ?? 25;
        if (array_diff(array_keys($filters), ['search', 'discipline_code', 'cursor', 'selected_id', 'limit']) !== []
            || $institutionId < 1
            || ! in_array($category, ['strands', 'previous_courses'], true)
            || ! is_int($limit) || $limit < 1 || $limit > 50
            || (isset($filters['search']) && (! is_string($filters['search']) || mb_strlen($filters['search']) > 120))
            || (isset($filters['discipline_code']) && (! is_string($filters['discipline_code']) || mb_strlen($filters['discipline_code']) > 64))
            || (isset($filters['cursor']) && (! is_int($filters['cursor']) || $filters['cursor'] < 1))
            || (isset($filters['selected_id']) && (! is_int($filters['selected_id']) || $filters['selected_id'] < 1))
            || ($category !== 'previous_courses' && ! empty($filters['discipline_code']))) {
            throw new InvalidArgumentException('The education catalog option request is invalid.');
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $disciplineCode = $filters['discipline_code'] ?? null;
        $cursor = $filters['cursor'] ?? null;

        $eligible = $this->eligible($institutionId, $category);
        $disciplines = $category === 'previous_courses'
            ? (clone $eligible)->whereNotNull('discipline_code')
                ->whereNotNull('discipline_name')
                ->select('discipline_code as code', 'discipline_name as name')
                ->distinct()
                ->orderBy('discipline_code')
                ->get()
                ->map(static fn (object $row): array => ['code' => (string) $row->code, 'name' => (string) $row->name])
                ->values()->all()
            : [];

        $selected = isset($filters['selected_id'])
            ? $this->mapEntry((clone $eligible)->whereKey($filters['selected_id'])->first())
            : null;

        $query = clone $eligible;
        if ($disciplineCode !== null && $disciplineCode !== '') {
            $query->where('discipline_code', $disciplineCode);
        }
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->whereLike('name', $term)
                    ->orWhereLike('acronym', $term)
                    ->orWhereLike('demo_label', $term)
                    ->orWhereLike('aliases', $term)
                    ->orWhereExists(function ($source) use ($term): void {
                        $source->selectRaw('1')
                            ->from('education_catalog_source_crosswalks as crosswalk')
                            ->whereColumn('crosswalk.education_catalog_entry_id', 'education_catalog_entries.id')
                            ->whereColumn('crosswalk.institution_id', 'education_catalog_entries.institution_id')
                            ->where(function ($crosswalk) use ($term): void {
                                $crosswalk->whereLike('crosswalk.source_namespace', $term)
                                    ->orWhereLike('crosswalk.source_key', $term);
                            });
                    });
            });
        }
        if ($cursor !== null) {
            $query->where('id', '>', $cursor);
        }

        $rows = $query->orderBy('id')->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $page = $rows->take($limit);
        $sourceRows = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institutionId)
            ->whereIn('education_catalog_entry_id', $page->modelKeys())
            ->get(['education_catalog_entry_id', 'source_namespace', 'source_key'])
            ->keyBy('education_catalog_entry_id');
        $items = $page->map(fn (EducationCatalogEntry $entry): array => $this->mapEntry(
            $entry,
            $sourceRows->get($entry->getKey(), (object) ['source_namespace' => null, 'source_key' => null]),
        ))->values()->all();

        return [
            'items' => $items,
            'next_cursor' => $hasMore ? $items[array_key_last($items)]['id'] : null,
            'selected' => $selected,
            'disciplines' => $disciplines,
        ];
    }

    private function eligible(int $institutionId, string $category): Builder
    {
        $shs = $category === 'strands' ? $this->choices->shs() : null;

        return EducationCatalogEntry::query()
            ->where('institution_id', $institutionId)
            ->where('category', $category)
            ->where('is_active', true)
            ->when($category === 'previous_courses', static fn (Builder $query): Builder => $query->where('qualification_level', 'bachelor'))
            ->when($shs !== null, static fn (Builder $query): Builder => $query->whereExists(
                static fn (QueryBuilder $crosswalk): QueryBuilder => $crosswalk->selectRaw('1')
                    ->from('education_catalog_source_crosswalks as shs_crosswalk')
                    ->whereColumn('shs_crosswalk.education_catalog_entry_id', 'education_catalog_entries.id')
                    ->whereColumn('shs_crosswalk.institution_id', 'education_catalog_entries.institution_id')
                    ->where('shs_crosswalk.source_namespace', $shs['source_namespace'])
                    ->whereIn('shs_crosswalk.source_key', array_values($shs['values'])),
            ));
    }

    /** @return array{id:int,version:int,label:string,aliases:list<string>,acronym:?string,demo_label:?string,classification:?string,source:?string,source_key:?string,qualification_level:?string,discipline_code:?string,discipline_name:?string}|null */
    private function mapEntry(?EducationCatalogEntry $entry, ?object $source = null): ?array
    {
        if ($entry === null) {
            return null;
        }
        if ($source === null) {
            $source = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $entry->institution_id)
                ->where('education_catalog_entry_id', $entry->getKey())
                ->orderBy('id')
                ->first(['source_namespace', 'source_key']);
        }

        return [
            'id' => (int) $entry->getKey(),
            'version' => (int) $entry->version,
            'label' => (string) $entry->name,
            'aliases' => array_values(array_filter(is_array($entry->aliases) ? $entry->aliases : [], 'is_string')),
            'acronym' => $entry->acronym === null ? null : (string) $entry->acronym,
            'demo_label' => $entry->demo_label === null ? null : (string) $entry->demo_label,
            'classification' => $entry->classification === null ? null : (string) $entry->classification,
            'source' => $source?->source_namespace === null ? null : (string) $source->source_namespace,
            'source_key' => $source?->source_key === null ? null : (string) $source->source_key,
            'qualification_level' => $entry->qualification_level === null ? null : (string) $entry->qualification_level,
            'discipline_code' => $entry->discipline_code === null ? null : (string) $entry->discipline_code,
            'discipline_name' => $entry->discipline_name === null ? null : (string) $entry->discipline_name,
        ];
    }

}
