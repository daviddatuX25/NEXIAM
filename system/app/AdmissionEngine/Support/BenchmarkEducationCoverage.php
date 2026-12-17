<?php

namespace App\AdmissionEngine\Support;

use InvalidArgumentException;

final class BenchmarkEducationCoverage
{
    /**
     * @param array<string,mixed> $content Verified saved draft content.
     * @param list<array<string,mixed>> $choices Canonical public selector options.
     * @return list<array<string,mixed>>
     */
    public function forChoices(array $content, array $choices): array
    {
        $relationships = [];
        foreach ($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            $relationships[$proposal['pathway']."\0".$proposal['source_namespace']."\0".$proposal['source_key']] = $proposal;
        }
        $rows = [];
        foreach ($choices as $choice) {
            $pathway = match ($choice['category'] ?? null) {
                'strands' => 'new',
                'previous_courses' => 'transferee',
                default => throw new InvalidArgumentException('Coverage requires a strand or previous-course selector option.'),
            };
            $namespace = $choice['source'] ?? 'education-catalog-entry';
            $sourceKey = $choice['source_key'] ?? (string) $choice['id'];
            $proposal = $relationships[$pathway."\0".$namespace."\0".$sourceKey] ?? null;
            $rows[] = [
                'entry_id' => $choice['id'],
                'entry_version' => $choice['version'],
                'label' => $choice['label'],
                'pathway' => $pathway,
                'source_namespace' => $namespace,
                'source_key' => $sourceKey,
                'discipline_code' => $choice['discipline_code'] ?? null,
                'discipline_name' => $choice['discipline_name'] ?? null,
                'state' => $proposal === null ? 'unassigned' : ($proposal['category'] === null ? 'unknown' : 'assigned'),
                'category' => $proposal['category'] ?? null,
                'rationale' => $proposal['rationale'] ?? null,
                'sources' => $proposal['sources'] ?? [],
            ];
        }

        return $rows;
    }
}
