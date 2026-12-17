<?php

namespace App\AdmissionEngine\Support;

use App\Models\Foundation\EducationCatalogEntry;
use Illuminate\Support\Facades\DB;

final readonly class BenchmarkSuccessorEducationIdentitySnapshot
{
    /** @return array{pathway:string,source_entry_id:int,source_entry_version:int,snapshot:array<string,mixed>} */
    public function fromLockedEntry(EducationCatalogEntry $entry): array
    {
        $crosswalkRow = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $entry->institution_id)
            ->where('education_catalog_entry_id', $entry->getKey())
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
        $crosswalk = $crosswalkRow === null ? null : [
            'source_namespace' => $crosswalkRow->source_namespace,
            'source_key' => $crosswalkRow->source_key,
            'source_url' => $crosswalkRow->source_url,
            'source_as_of' => $crosswalkRow->source_as_of,
            'source_version' => $crosswalkRow->source_version,
            'source_category' => $crosswalkRow->source_category,
            'source_classification' => $crosswalkRow->source_classification,
            'source_status' => $crosswalkRow->source_status,
        ];

        return [
            'pathway' => $entry->category,
            'source_entry_id' => (int) $entry->getKey(),
            'source_entry_version' => (int) $entry->version,
            'snapshot' => [
                'institution_id' => (int) $entry->institution_id,
                'entry_id' => (int) $entry->getKey(),
                'category' => $entry->category,
                'version' => (int) $entry->version,
                'label' => $entry->name,
                'acronym' => $entry->acronym,
                ...($entry->demo_label === null ? [] : ['demo_label' => (string) $entry->demo_label]),
                'classification' => $entry->classification,
                'aliases' => $entry->aliases ?? [],
                'crosswalk' => $crosswalk,
            ],
        ];
    }
}
