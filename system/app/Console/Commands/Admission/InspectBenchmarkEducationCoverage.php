<?php

namespace App\Console\Commands\Admission;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\BenchmarkEducationCoverageQuery;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('benchmarks:education-coverage
    {--actor= : Current staff user ID; fresh GF-21 governance view authority is required}
    {--program= : Exact offered-program ID}
    {--cycle= : Exact academic-cycle ID}
    {--details : Include each currently selectable source identity and its exact saved relationship state}')]
#[Description('Read-only coverage inventory for the real public education choices. Assigned, explicit Unknown and Unassigned remain distinct; no model request or draft/data mutation.')]
final class InspectBenchmarkEducationCoverage extends Command
{
    public function handle(BenchmarkEducationCoverageQuery $coverage): int
    {
        try {
            $result = $coverage->handle(
                User::query()->findOrFail($this->positiveOption('actor')),
                Program::query()->findOrFail($this->positiveOption('program')),
                AcademicCycle::query()->findOrFail($this->positiveOption('cycle')),
                (bool) $this->option('details'),
            );
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (AuthorizationException | BenchmarkDraftConflict | InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function positiveOption(string $name): int
    {
        $value = filter_var($this->option($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value === false) {
            throw new InvalidArgumentException("--{$name} must be a positive integer.");
        }

        return $value;
    }
}
