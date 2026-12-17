<?php

namespace App\AdmissionEngine\Queries;

use App\Admission\Queries\EducationCatalogOptionsQuery;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkEducationCoverage;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class BenchmarkEducationCoverageQuery
{
    public function __construct(
        private BenchmarkSuccessorDraftProtocol $protocol,
        private EducationCatalogOptionsQuery $options,
        private BenchmarkEducationCoverage $coverage,
    ) {}

    /** @return array<string,mixed> */
    public function handle(User $actor, Program $program, AcademicCycle $cycle, bool $details = false): array
    {
        return DB::transaction(function () use ($actor, $program, $cycle, $details): array {
            $this->protocol->lockTimeout();
            [, $lockedProgram, $lockedCycle] = $this->protocol->freshScope(
                $actor, $program, $cycle, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, false,
            );
            $draft = $this->protocol->existingDraft($lockedProgram, $lockedCycle);
            $source = $this->protocol->verifiedCurrentChain($draft)['current'];
            if ($source === null) {
                throw new BenchmarkDraftConflict('draft_not_started', 'This authorized draft has no saved source for a coverage inventory.');
            }
            $totals = ['assigned' => 0, 'unknown' => 0, 'unassigned' => 0];
            $byPathway = [];
            $byDiscipline = [];
            $rows = [];
            foreach (['strands' => 'new', 'previous_courses' => 'transferee'] as $category => $pathway) {
                $byPathway[$pathway] = ['assigned' => 0, 'unknown' => 0, 'unassigned' => 0];
                $cursor = null;
                do {
                    $page = $this->options->search((int) $lockedProgram->institution_id, $category, ['cursor' => $cursor, 'limit' => 50]);
                    $choices = array_map(static fn (array $choice): array => [...$choice, 'category' => $category], $page['items']);
                    foreach ($this->coverage->forChoices($source->content, $choices) as $row) {
                        $totals[$row['state']]++;
                        $byPathway[$pathway][$row['state']]++;
                        $discipline = $row['discipline_code'] ?? 'unclassified';
                        $group = $pathway.'|'.$discipline;
                        $byDiscipline[$group] ??= [
                            'pathway' => $pathway, 'discipline_code' => $row['discipline_code'],
                            'discipline_name' => $row['discipline_name'],
                            'assigned' => 0, 'unknown' => 0, 'unassigned' => 0,
                        ];
                        $byDiscipline[$group][$row['state']]++;
                        if ($details) {
                            $rows[] = $row;
                        }
                    }
                    $next = $page['next_cursor'];
                    if ($next !== null && ($cursor !== null && $next <= $cursor)) {
                        throw new \RuntimeException('The education option cursor did not advance; coverage cannot be reported safely.');
                    }
                    $cursor = $next;
                } while ($cursor !== null);
            }

            return [
                'program' => ['id' => (int) $lockedProgram->id, 'code' => $lockedProgram->code],
                'academic_cycle_id' => (int) $lockedCycle->id,
                'source' => ['revision_identity' => $source->revision_identity, 'version' => (int) $source->version, 'content_sha256' => $source->content_sha256],
                'scope' => 'Current active choices eligible for the ordinary public selector; not all historical or inactive catalog entries.',
                'totals' => $totals,
                'by_pathway' => $byPathway,
                'by_discipline' => array_values($byDiscipline),
                'rows' => $details ? $rows : null,
            ];
        });
    }
}
