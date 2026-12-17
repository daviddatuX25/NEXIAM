<?php

namespace App\Admission\Queries;

use App\Foundation\Support\EducationIntakeChoiceManifest;
use App\Models\Foundation\EducationCatalogEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class EducationCatalogIntake
{
    public function enabled(): bool
    {
        if (! (bool) config('education_catalogs.intake_enabled', false)) {
            return false;
        }

        if (
            ! Schema::hasTable('education_catalog_entries')
            || ! Schema::hasTable('education_catalog_source_crosswalks')
            || ! Schema::hasColumns('education_catalog_entries', [
                'qualification_level', 'discipline_code', 'discipline_name', 'classification_provenance', 'demo_label',
            ])
            || ! Schema::hasColumns('admission_attempts', [
                'education_catalog_entry_id', 'education_catalog_entry_version',
                'education_catalog_choice', 'education_catalog_snapshot',
            ])
        ) {
            throw new RuntimeException('Education catalog intake is enabled but its schema is not ready.');
        }

        return true;
    }

    /** @return array{enabled:bool,schools:list<array<string,mixed>>,strands:list<array<string,mixed>>,previous_courses:list<array<string,mixed>>} */
    public function forInstitution(int $institutionId): array
    {
        $result = ['enabled' => $this->enabled(), 'schools' => [], 'strands' => [], 'previous_courses' => []];
        if (! $result['enabled']) {
            return $result;
        }

        $entries = EducationCatalogEntry::query()
            ->where('institution_id', $institutionId)
            ->whereIn('category', ['schools', 'strands', 'previous_courses'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $sourceNamespaces = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institutionId)
            ->whereIn('education_catalog_entry_id', $entries->modelKeys())
            ->orderByDesc('id')
            ->pluck('source_namespace', 'education_catalog_entry_id');

        foreach ($entries as $entry) {
            if (! array_key_exists($entry->category, $result)) {
                continue;
            }
            $result[$entry->category][] = [
                'id' => (int) $entry->getKey(),
                'version' => (int) $entry->version,
                'key' => (string) $entry->getKey(),
                'label' => (string) $entry->name,
                'aliases' => array_values($entry->aliases ?? []),
                'address' => is_string($entry->address) && mb_strlen($entry->address) <= 500 ? $entry->address : null,
                'address_requires_manual_entry' => is_string($entry->address) && mb_strlen($entry->address) > 500,
                'acronym' => $entry->acronym,
                'demo_label' => $entry->demo_label,
                'source' => $sourceNamespaces->get($entry->getKey()),
            ];
        }

        return $result;
    }

    /**
     * @return array{
     *   enabled:bool,
     *   schools:list<array<string,mixed>>,
     *   strands:list<array<string,mixed>>,
     *   strands_selected:?array<string,mixed>,
     *   previous_courses:list<array<string,mixed>>,
     *   previous_courses_selected:?array<string,mixed>,
     *   previous_courses_next_cursor:?int,
     *   previous_courses_disciplines:list<array{code:string,name:string}>
     * }
     */
    public function forApplicantIntake(int $institutionId, ?string $applicantType = null, ?int $selectedEntryId = null): array
    {
        $result = [
            'enabled' => $this->enabled(),
            'schools' => [],
            'strands' => [],
            'strands_selected' => null,
            'previous_courses' => [],
            'previous_courses_selected' => null,
            'previous_courses_next_cursor' => null,
            'previous_courses_disciplines' => [],
        ];
        if (! $result['enabled']) {
            return $result;
        }

        $selectedCategory = match ($applicantType) {
            'new' => 'strands',
            'transferee' => 'previous_courses',
            default => null,
        };
        $shsManifest = app(EducationIntakeChoiceManifest::class)->shs();
        $shsSourceKeys = array_values($shsManifest['values']);

        foreach (['strands', 'previous_courses'] as $category) {
            $filters = ['limit' => $category === 'strands' ? 50 : 25];
            if ($category === $selectedCategory && $selectedEntryId !== null) {
                $filters['selected_id'] = $selectedEntryId;
            }

            $page = app(EducationCatalogOptionsQuery::class)->search($institutionId, $category, $filters);
            $items = $page['items'];
            if ($category === 'strands') {
                $itemsBySourceKey = [];
                foreach ($items as $item) {
                    if (
                        $item['source'] === $shsManifest['source_namespace']
                        && in_array($item['source_key'], $shsSourceKeys, true)
                    ) {
                        $itemsBySourceKey[$item['source_key']] = $item;
                    }
                }
                $items = [];
                foreach ($shsSourceKeys as $sourceKey) {
                    if (isset($itemsBySourceKey[$sourceKey])) {
                        $items[] = $itemsBySourceKey[$sourceKey];
                    }
                }
            }
            $selected = $page['selected'];
            if ($category === 'strands') {
                $result['strands_selected'] = $selected;
            } else {
                $result['previous_courses_selected'] = $selected;
                $result['previous_courses_next_cursor'] = $page['next_cursor'];
                $result['previous_courses_disciplines'] = $page['disciplines'];
            }
            $result[$category] = $items;
        }

        return $result;
    }


    /** @return array{education_catalog_entry_id:?int,education_catalog_entry_version:?int,education_catalog_choice:?string,education_catalog_snapshot:?array<string,mixed>} */
    public function resolve(int $institutionId, string $applicantType, ?int $entryId, ?int $version, ?string $choice, ?string $text): array
    {
        $empty = [
            'education_catalog_entry_id' => null,
            'education_catalog_entry_version' => null,
            'education_catalog_choice' => null,
            'education_catalog_snapshot' => null,
        ];
        if (! $this->enabled() || $applicantType === 'als') {
            return $empty;
        }
        if (! in_array($applicantType, ['new', 'transferee'], true)) {
            throw ValidationException::withMessages(['applicant_type' => 'Choose a supported education pathway.']);
        }
        if ($choice === null && $entryId === null && $version === null) {
            if ($applicantType === 'new') {
                throw ValidationException::withMessages(['education_catalog_entry_id' => 'Choose a listed SHS strand.']);
            }
            throw ValidationException::withMessages(['education_catalog_choice' => 'Choose a previous course or Other.']);
        }
        if ($choice === 'other' && $applicantType === 'transferee' && $entryId === null && $version === null && filled($text)) {
            return ['education_catalog_entry_id' => null, 'education_catalog_entry_version' => null, 'education_catalog_choice' => 'other', 'education_catalog_snapshot' => null];
        }
        if ($choice !== 'listed' || $entryId === null || $entryId < 1 || $version === null || $version < 1) {
            throw ValidationException::withMessages(['education_catalog_entry_id' => 'Choose a current catalog entry.']);
        }

        $category = $applicantType === 'new' ? 'strands' : 'previous_courses';
        $entryQuery = EducationCatalogEntry::query()
            ->where('institution_id', $institutionId)
            ->where('category', $category)
            ->where('is_active', true)
            ->whereKey($entryId);
        if ($category === 'previous_courses') {
            $entryQuery->where('qualification_level', 'bachelor');
        }
        $entry = $entryQuery->lockForUpdate()->first();
        if ($entry === null || (int) $entry->version !== $version) {
            throw ValidationException::withMessages(['education_catalog_entry_id' => 'The selected catalog entry is no longer current. Refresh the list and choose again.']);
        }

        $allowedLabels = [(string) $entry->name];
        if ($category === 'strands' && filled($entry->acronym)) {
            $allowedLabels[] = (string) $entry->acronym;
        }
        if ($category === 'strands' && filled($entry->demo_label)) {
            $allowedLabels[] = (string) $entry->demo_label;
        }
        if (! in_array($text, $allowedLabels, true)) {
            throw ValidationException::withMessages(['strand' => 'The selected text does not match this catalog entry. Select the option again.']);
        }

        $crosswalk = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institutionId)
            ->where('education_catalog_entry_id', $entry->getKey())
            ->first();
        if ($category === 'strands') {
            $shsManifest = app(EducationIntakeChoiceManifest::class)->shs();
            if (
                $crosswalk?->source_namespace !== $shsManifest['source_namespace']
                || ! in_array($crosswalk?->source_key, array_values($shsManifest['values']), true)
            ) {
                throw ValidationException::withMessages(['education_catalog_entry_id' => 'Choose one of the released SHS strands.']);
            }
        }

        return [
            'education_catalog_entry_id' => (int) $entry->getKey(),
            'education_catalog_entry_version' => (int) $entry->version,
            'education_catalog_choice' => 'listed',
            'education_catalog_snapshot' => [
                'id' => (int) $entry->getKey(),
                'version' => (int) $entry->version,
                'label' => (string) $entry->name,
                'acronym' => $entry->acronym,
                ...($entry->demo_label === null ? [] : ['demo_label' => (string) $entry->demo_label]),
                'category' => $category,
                'classification' => $entry->classification,
                'classification_provenance' => $entry->classification_provenance,
                'qualification_level' => $entry->qualification_level,
                'discipline_code' => $entry->discipline_code,
                'discipline_name' => $entry->discipline_name,
                'source' => $crosswalk?->source_namespace,
                'source_key' => $crosswalk?->source_key,
                'source_url' => $crosswalk?->source_url,
                'source_as_of' => $crosswalk?->source_as_of,
                'source_version' => $crosswalk?->source_version,
            ],
        ];
    }
}
