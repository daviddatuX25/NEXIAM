<?php

namespace App\Console\Commands\Admission;

use App\AdmissionEngine\Actions\CompleteBenchmarkEducationRelationships;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

#[Signature('benchmarks:education-completion
    {--actor= : Current staff user ID; fresh GF-21 authority is required}
    {--program= : Exact offered-program ID}
    {--cycle= : Exact academic-cycle ID}
    {--source= : Exact immutable source revision UUID; defaults to current for preview only}
    {--apply : Save the reviewed additive proposal through the ordinary draft command}
    {--expected-version= : Source version printed by preview}
    {--expected-sha256= : Source content SHA-256 printed by preview}
    {--proposal-sha256= : Proposed content SHA-256 printed by preview}
    {--idempotency-key= : Stable key for this exact reviewed completion}')]
#[Description('Preview missing source-qualified education proposals; apply only with exact reviewed source/proposal hashes. Never overwrite existing judgments or numeric/profile content.')]
final class CompleteBenchmarkEducation extends Command
{
    public function handle(CompleteBenchmarkEducationRelationships $completion): int
    {
        try {
            $actor = User::query()->findOrFail($this->positiveOption('actor'));
            $program = Program::query()->findOrFail($this->positiveOption('program'));
            $cycle = AcademicCycle::query()->findOrFail($this->positiveOption('cycle'));
            $source = $this->option('source');
            if ($this->option('apply')) {
                foreach (['source', 'expected-sha256', 'proposal-sha256', 'idempotency-key'] as $option) {
                    if (! is_string($this->option($option)) || trim($this->option($option)) === '') {
                        throw new InvalidArgumentException("--apply requires --{$option} from the reviewed preview.");
                    }
                }
                $saved = $completion->handle(
                    $actor, $program, $cycle, $source, $this->option('expected-sha256'),
                    $this->positiveOption('expected-version'), $this->option('proposal-sha256'), $this->option('idempotency-key'),
                );
                $this->line(json_encode([
                    'revision_identity' => $saved->revision_identity,
                    'version' => $saved->version,
                    'content_sha256' => $saved->content_sha256,
                ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }

            $preview = $completion->preview($actor, $program, $cycle, is_string($source) && $source !== '' ? $source : null);
            $added = [];
            $identities = array_fill_keys(array_map(
                static fn (array $row): string => $row['pathway']."\0".$row['source_namespace']."\0".$row['source_key'],
                $preview['added'],
            ), true);
            foreach ($preview['content']['education_relationship_proposals'] ?? [] as $proposal) {
                if (isset($identities[$proposal['pathway']."\0".$proposal['source_namespace']."\0".$proposal['source_key']])) {
                    $added[] = $proposal;
                }
            }
            unset($preview['content']);
            $preview['added'] = $added;
            $this->line(json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (AuthorizationException | BenchmarkDraftConflict | InvalidArgumentException | ValidationException $exception) {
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
