<?php

namespace App\Admission\Support;

use App\Models\Admission\AdmissionAttempt;
use Illuminate\Support\Facades\Schema;

final class EducationCatalogIdentity
{
    /** @param array<string, mixed> $changes @return array<string, mixed> */
    public static function clearWhenPathwayChanges(AdmissionAttempt $attempt, array $changes): array
    {
        $pathway = $changes['applicant_type'] ?? $attempt->applicant_type;
        $strand = array_key_exists('strand', $changes) ? $changes['strand'] : $attempt->strand;
        if ($pathway === $attempt->applicant_type && $strand === $attempt->strand) {
            return [];
        }
        if (! Schema::hasColumn('admission_attempts', 'education_catalog_entry_id')) {
            return [];
        }

        return [
            'education_catalog_entry_id' => null,
            'education_catalog_entry_version' => null,
            'education_catalog_choice' => null,
            'education_catalog_snapshot' => null,
        ];
    }
}
