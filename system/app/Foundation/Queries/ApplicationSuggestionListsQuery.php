<?php

namespace App\Foundation\Queries;

use App\Admission\Queries\EducationCatalogIntake;
use App\Models\Foundation\ApplicationSuggestionList;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class ApplicationSuggestionListsQuery
{
    private const CATEGORIES = ['schools', 'shs', 'programs', 'cultural_groups'];

    /** @return array<string, array{entries: array, revision: int}> */
    public function forStaff(int $institutionId): array
    {
        $rows = ApplicationSuggestionList::query()->where('institution_id', $institutionId)->get()->keyBy('category');
        $result = [];
        foreach (self::CATEGORIES as $category) {
            $row = $rows->get($category);
            $result[$category] = ['entries' => $row?->entries ?? [], 'revision' => (int) ($row?->revision ?? 0)];
        }

        return $result;
    }

    /**
     * @return array{
     *   schools:list<array{key:string,label:string,aliases:list<string>,address?:string}>,
     *   schools_next_cursor:?int,
     *   shs:list<array{key:string,label:string,aliases:list<string>}>,
     *   programs:list<array{key:string,label:string,aliases:list<string>}>,
     *   cultural_groups:list<array{key:string,label:string,aliases:list<string>}>
     * }
     */
    public function forPublic(int $institutionId): array
    {
        $catalogIntakeEnabled = app(EducationCatalogIntake::class)->enabled();
        $schoolPage = $this->searchSchools($institutionId, ['limit' => 25]);
        $categories = $catalogIntakeEnabled ? ['cultural_groups'] : ['shs', 'programs', 'cultural_groups'];
        $rows = ApplicationSuggestionList::query()
            ->where('institution_id', $institutionId)
            ->whereIn('category', $categories)
            ->get(['category', 'entries'])
            ->keyBy('category');

        $result = [
            'schools' => $schoolPage['items'],
            'schools_next_cursor' => $schoolPage['next_cursor'],
        ];
        foreach (['shs', 'programs', 'cultural_groups'] as $category) {
            if ($catalogIntakeEnabled && $category !== 'cultural_groups') {
                $result[$category] = [];

                continue;
            }

            $entries = $rows->get($category)?->entries ?? [];
            $result[$category] = array_map(static fn (array $entry): array => [
                'key' => hash('sha256', mb_strtolower($entry['label'])),
                'label' => $entry['label'],
                'aliases' => $entry['aliases'],
            ], $entries);
        }

        return $result;
    }

    /**
     * @param array{search?:?string,cursor?:?int,limit?:int} $filters
     * @return array{items:list<array{key:string,label:string,aliases:list<string>,address?:string}>,next_cursor:?int}
     */
    public function searchSchools(int $institutionId, array $filters): array
    {
        $limit = $filters['limit'] ?? 25;
        if (
            array_diff(array_keys($filters), ['search', 'cursor', 'limit']) !== []
            || $institutionId < 1
            || ! is_int($limit)
            || $limit < 1
            || $limit > 50
            || (isset($filters['search']) && (! is_string($filters['search']) || mb_strlen($filters['search']) > 120))
            || (isset($filters['cursor']) && (! is_int($filters['cursor']) || $filters['cursor'] < 1))
        ) {
            throw new InvalidArgumentException('The public school suggestion request is invalid.');
        }

        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            $sql = <<<'SQL'
                SELECT
                    school.ordinal AS ordinal,
                    school.value ->> 'label' AS label,
                    COALESCE(school.value -> 'aliases', '[]'::jsonb)::text AS aliases,
                    school.value ->> 'address' AS address
                FROM application_suggestion_lists AS lists
                CROSS JOIN LATERAL jsonb_array_elements(COALESCE(lists.entries::jsonb, '[]'::jsonb))
                    WITH ORDINALITY AS school(value, ordinal)
                WHERE lists.institution_id = ?
                    AND lists.category = ?
                    AND jsonb_typeof(school.value -> 'label') = 'string'
                    AND length(trim(COALESCE(school.value ->> 'label', ''))) > 0
                SQL;
        } elseif ($driver === 'sqlite') {
            $sql = <<<'SQL'
                SELECT
                    CAST(school.key AS INTEGER) + 1 AS ordinal,
                    json_extract(school.value, '$.label') AS label,
                    json_extract(school.value, '$.aliases') AS aliases,
                    json_extract(school.value, '$.address') AS address
                FROM application_suggestion_lists AS lists
                JOIN json_each(COALESCE(lists.entries, '[]')) AS school ON 1 = 1
                WHERE lists.institution_id = ?
                    AND lists.category = ?
                    AND json_type(school.value, '$.label') = 'text'
                    AND length(trim(COALESCE(json_extract(school.value, '$.label'), ''))) > 0
                SQL;
        } else {
            throw new RuntimeException('Public school suggestion lookup supports PostgreSQL and SQLite only.');
        }

        $bindings = [$institutionId, 'schools'];
        $search = trim((string) ($filters['search'] ?? ''));
        if (isset($filters['cursor'])) {
            $sql .= $driver === 'pgsql'
                ? ' AND school.ordinal > ?'
                : ' AND CAST(school.key AS INTEGER) + 1 > ?';
            $bindings[] = $filters['cursor'];
        }

        $sql .= ' ORDER BY ordinal ASC';
        if ($search === '') {
            $sql .= ' LIMIT ?';
            $bindings[] = $limit + 1;
            $rows = DB::connection()->select($sql, $bindings);
        } else {
            $rows = [];
            foreach (DB::cursor($sql, $bindings) as $row) {
                if (! $this->matchesSchoolSearch($row, $search)) {
                    continue;
                }

                $rows[] = $row;
                if (count($rows) > $limit) {
                    break;
                }
            }
        }

        $hasMore = count($rows) > $limit;
        $page = array_slice($rows, 0, $limit);
        $items = array_map(fn (object $row): array => $this->mapPublicSchool($row), $page);

        return [
            'items' => $items,
            'next_cursor' => $hasMore && $page !== [] ? (int) $page[array_key_last($page)]->ordinal : null,
        ];
    }

    private function matchesSchoolSearch(object $row, string $search): bool
    {
        $normalizedSearch = $this->normalizeSchoolSearchText($search);
        $compactSearch = preg_replace('/[\p{P}\s]/u', '', $normalizedSearch);
        $initialQuery = is_string($compactSearch) && preg_match('/^[a-z0-9]{2,16}$/', $compactSearch) === 1
            ? $compactSearch
            : null;
        $terms = [(string) $row->label, ...$this->decodeAliases($row->aliases)];
        foreach ($terms as $term) {
            $normalizedTerm = $this->normalizeSchoolSearchText($term);
            if ($normalizedTerm === $normalizedSearch || str_starts_with($normalizedTerm, $normalizedSearch)
                || str_contains($normalizedTerm, ' '.$normalizedSearch) || str_contains($normalizedTerm, $normalizedSearch)) {
                return true;
            }
        }

        return $initialQuery !== null && $this->schoolLabelMatchesInitials((string) $row->label, $initialQuery);
    }

    private function schoolLabelMatchesInitials(string $label, string $query): bool
    {
        $label = preg_replace('/[’\']s\b/iu', '', $label) ?? $label;
        $label = preg_replace('/\([^)]*\)/u', ' ', $label) ?? $label;
        $words = preg_split('/[^a-z0-9]+/i', $this->normalizeSchoolSearchText($label), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ignored = ['and', 'for', 'in', 'of', 'the', 'inc', 'incorporated', 'corp', 'corporation'];
        $compound = ['es', 'ces', 'ps', 'hs', 'jhs', 'shs', 'nhs', 'nchs', 'nshs', 'ihs', 'is'];
        $initials = '';
        $expandedInitials = '';
        foreach ($words as $word) {
            if (in_array($word, $ignored, true)) {
                continue;
            }

            $initials .= $word[0];
            $expandedInitials .= in_array($word, $compound, true) ? $word : $word[0];
        }

        return $initials === $query || $expandedInitials === $query
            || str_starts_with($initials, $query) || str_starts_with($expandedInitials, $query);
    }

    private function normalizeSchoolSearchText(string $value): string
    {
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($value, \Normalizer::FORM_KD);
            if (is_string($normalized)) {
                $value = $normalized;
            }
        }

        $value = preg_replace('/\p{M}/u', '', $value) ?? $value;

        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value));
    }

    /** @return array{key:string,label:string,aliases:list<string>,address?:string} */
    private function mapPublicSchool(object $row): array
    {
        $label = (string) $row->label;
        $aliases = $this->decodeAliases($row->aliases);
        $school = [
            'key' => hash('sha256', mb_strtolower($label)),
            'label' => $label,
            'aliases' => $aliases,
        ];
        if (is_string($row->address) && $row->address !== '') {
            $school['address'] = $row->address;
        }

        return $school;
    }

    /** @return list<string> */
    private function decodeAliases(mixed $encoded): array
    {
        if (is_array($encoded)) {
            $aliases = $encoded;
        } elseif (is_string($encoded)) {
            try {
                $aliases = json_decode($encoded, true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return [];
            }
        } else {
            return [];
        }

        if (! is_array($aliases)) {
            return [];
        }

        return array_values(array_filter($aliases, 'is_string'));
    }
}
