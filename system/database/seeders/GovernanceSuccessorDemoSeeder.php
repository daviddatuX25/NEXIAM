<?php

namespace Database\Seeders;

use App\AdmissionEngine\Actions\PreviewSyntheticBenchmarkProfiles;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Department;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Isolated non-activating synthetic successor fixture. */
final class GovernanceSuccessorDemoSeeder extends Seeder
{
    private const DATABASE_PREFIX = '/tmp/nexiam-governance-';

    private const PROFILE_IDS = [
        'd4f2047e-4103-5a6f-a001-000000000001', 'd4f2047e-4103-5a6f-a001-000000000002', 'd4f2047e-4103-5a6f-a001-000000000003',
        'd4f2047e-4103-5a6f-a002-000000000001', 'd4f2047e-4103-5a6f-a002-000000000002', 'd4f2047e-4103-5a6f-a002-000000000003',
        'd4f2047e-4103-5a6f-a003-000000000001', 'd4f2047e-4103-5a6f-a003-000000000002', 'd4f2047e-4103-5a6f-a003-000000000003',
        'd4f2047e-4103-5a6f-a004-000000000001', 'd4f2047e-4103-5a6f-a004-000000000002', 'd4f2047e-4103-5a6f-a004-000000000003',
    ];

    private const METRICS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    public function run(): void
    {
        $this->assertSafeEnvironment();
        if (! config('admission_engine.successor_authoring_enabled', false)
            || ! config('admission_engine.synthetic_generation_enabled', false)) {
            throw new RuntimeException('Successor demo requires both successor authoring and synthetic generation flags.');
        }

        $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
        $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
        $department = Department::query()->where('institution_id', $institution->id)->where('code', 'GOV-DEMO')->firstOrFail();
        $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
        $guidance = User::query()->where('email', 'guidance.governance@nexiam.test')->firstOrFail();
        $ph = User::query()->where('email', 'ph.governance@nexiam.test')->firstOrFail();
        $phScope = $ph->staffProfile;
        $guidanceScope = $guidance->staffProfile;
        if (! $program->is_active || ! $program->is_admission_offered
            || $department->name !== 'Synthetic demo governance department' || ! $department->is_active
            || $guidance->name !== 'Synthetic demo Guidance' || $ph->name !== 'Synthetic demo Ph'
            || ! $guidanceScope || (int) $guidanceScope->institution_id !== (int) $institution->id
            || $guidanceScope->office !== 'guidance' || $guidanceScope->active_cycle_code !== $cycle->code || ! $guidanceScope->isActive()
            || ! $phScope || (int) $phScope->institution_id !== (int) $institution->id
            || $phScope->office !== 'program' || $phScope->active_cycle_code !== $cycle->code
            || $phScope->program_codes !== ['GOV-DEMO-A'] || ! $phScope->isActive()) {
            throw new RuntimeException('Successor demo requires its original owned GOV-DEMO predecessor fixture identities and mapping.');
        }

        $this->assertPredecessorExists($cycle);
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
            ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)
            ->first();
        if ($draft !== null && $draft->draft_protocol !== 'incomplete_successor') {
            throw new RuntimeException('The existing BSIT scope contains a predecessor draft; no reset or cutover is authorized.');
        }
        if ($draft === null) {
            $started = app(StartBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle,
                'Synthetic successor software fixture only; not an institutional benchmark.', 'gov-successor-demo-start-v1');
            $draft = AdmissionBenchmarkDraft::query()->whereKey($started->draft_id)->firstOrFail();
        }
        $first = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->where('version', 1)->first();
        if ($first === null || ! $this->receiptOwnsRevision($first, 'gov-successor-demo-start-v1', (int) $guidance->id)) {
            throw new RuntimeException('Successor draft is not owned by the exact fixture start receipt; skipping it.');
        }

        $current = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
            ->where('version', $draft->current_version)->first();
        if ($current === null) {
            throw new RuntimeException('Successor demo draft has no current revision; refusing to infer or repair its history.');
        }
        if ($current->version === 1 && $current->content === []) {
            if (! $this->receiptOwnsRevision($current, 'gov-successor-demo-start-v1', (int) $guidance->id)) {
                throw new RuntimeException('Unrecognized empty draft; refusing to write into an unrelated editor draft.');
            }
            $current = app(SaveBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, $this->content(), 1,
                'Synthetic successor software fixture source; toy ranges and weights only.', 'gov-successor-demo-source-v1');
        } elseif ($current->version === 2 && $this->sameContent($current->content, $this->content())) {
            if (! $this->receiptOwnsRevision($current, 'gov-successor-demo-source-v1', (int) $guidance->id)) {
                throw new RuntimeException('Unrecognized successor source revision; refusing to continue fixture stages.');
            }
        } elseif ($current->authoring_version === 'successor-json-v4'
            && $this->receiptOwnsRevision($current, 'gov-successor-demo-generated-v1', (int) $guidance->id)) {
            if ($this->isExactGeneratedContent($current->content ?? [], $draft, $guidance, $program, $cycle)) {
                return;
            }
            throw new RuntimeException('Owned synthetic draft has subsequent edits; preserving them without claiming fixture readiness.');
        } else {
            throw new RuntimeException('Successor demo draft is already edited or belongs to another stage; refusing to overwrite or claim readiness.');
        }
        $source = $current;
        $settings = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];
        $preview = app(PreviewSyntheticBenchmarkProfiles::class)->handle($guidance, $program, $cycle, (string) $source->revision_identity, $settings);
        if (($preview['candidate_count'] ?? null) !== 12 || count($preview['candidates'] ?? []) !== 12) {
            throw new RuntimeException('Synthetic successor preview did not produce exactly twelve profiles.');
        }
        $content = $source->content;
        $selections = [];
        foreach ($preview['candidates'] as $index => $candidate) {
            $identity = self::PROFILE_IDS[$index];
            $content['profiles'][$identity] = [
                'name' => $candidate['name'],
                'values' => $candidate['values'],
                'target_y' => $candidate['target_y'],
                'generation' => $candidate['generation'],
            ];
            $selections[$identity] = $candidate['candidate_id'];
        }
        // Manual null-target proposal is intentionally not part of the generated profiles.
        $content['profiles']['d4f2047e-4103-5a6f-a001-000000000000'] = [
            'name' => 'Manual synthetic null-target proposal',
            'values' => array_fill_keys(self::METRICS, 15.0),
            'target_y' => null,
        ];
        $revision = app(SaveBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, $content, (int) $source->version,
            'Synthetic-quarter-v1 fictional education candidates; software fixture only.', 'gov-successor-demo-generated-v1', [], [[
                'source_revision_identity' => (string) $source->revision_identity,
                'settings' => $settings,
                'selections' => $selections,
            ]]);
        if ($revision->authoring_version !== 'successor-json-v4' || count($revision->content['profiles'] ?? []) !== 13) {
            throw new RuntimeException('Successor demo save did not retain the expected manual and generated proposals.');
        }
    }

    private function receiptOwnsRevision(AdmissionBenchmarkRevision $revision, string $key, int $actorId): bool
    {
        $operation = Operation::query()->whereKey($revision->command_receipt)
            ->where('type', 'benchmark.successor.draft.save')->first();
        $suffix = $key === 'gov-successor-demo-start-v1' ? ':start-'.hash('sha256', $key) : ':'.$key;

        return (int) $revision->actor_id === $actorId && $operation !== null
            && str_ends_with((string) $operation->idempotency_key, $suffix)
            && ($operation->payload['revision_identity'] ?? null) === $revision->revision_identity;
    }

    /** @param array<string,mixed> $left @param array<string,mixed> $right */
    private function sameContent(array $left, array $right): bool
    {
        $protocol = app(BenchmarkSuccessorDraftProtocol::class);

        return hash_equals($protocol->contentDigest($left), $protocol->contentDigest($right));
    }

    /** @param array<string,mixed> $content */
    private function isExactGeneratedContent(
        array $content,
        AdmissionBenchmarkDraft $draft,
        User $actor,
        Program $program,
        AcademicCycle $cycle,
    ): bool {
        $source = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->where('version', 2)->first();
        if ($source === null || ! $this->receiptOwnsRevision($source, 'gov-successor-demo-source-v1', (int) $actor->id)) {
            return false;
        }
        $settings = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];
        $preview = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, (string) $source->revision_identity, $settings);
        if (($preview['candidate_count'] ?? null) !== 12 || count($preview['candidates'] ?? []) !== 12) {
            return false;
        }
        $expected = $source->content;
        foreach ($preview['candidates'] as $index => $candidate) {
            $expected['profiles'][self::PROFILE_IDS[$index]] = [
                'name' => $candidate['name'], 'values' => $candidate['values'], 'target_y' => $candidate['target_y'],
                'generation' => $candidate['generation'],
            ];
        }
        $expected['profiles']['d4f2047e-4103-5a6f-a001-000000000000'] = [
            'name' => 'Manual synthetic null-target proposal',
            'values' => array_fill_keys(self::METRICS, 15.0),
            'target_y' => null,
        ];
        $expected['synthetic_generation'] = 'synthetic-quarter-v1';

        return $this->sameContent($content, $expected);
    }

    private function assertSafeEnvironment(): void
    {
        $connection = (string) config('database.default');
        $path = (string) config('database.connections.'.$connection.'.database');
        $real = realpath($path);
        if (getenv('NEXIAM_GOVERNANCE_SUCCESSOR_DEMO') !== '1'
            || ! app()->environment(['local', 'testing']) || ! app()->runningInConsole()
            || $connection !== 'sqlite' || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== $path
            || ! in_array(config('database.connections.'.$connection.'.url'), [null, ''], true)
            || ! str_starts_with($path, self::DATABASE_PREFIX) || ! str_ends_with($path, '.sqlite')
            || dirname($path) !== '/tmp' || is_link($path) || ! is_file($path) || $real === false || $real !== $path
            || getenv('NEXIAM_GOVERNANCE_DEMO_DATABASE') !== $path) {
            throw new RuntimeException('Successor demo refused: explicit opt-in, local/testing console, SQLite, and an existing exact real /tmp/nexiam-governance-*.sqlite path are required.');
        }
    }

    private function assertPredecessorExists(AcademicCycle $cycle): void
    {
        $activation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
        if ($activation === null || ! $activation->benchmarkSet()->exists()) {
            throw new RuntimeException('Successor demo requires the existing GOV-DEMO predecessor activation; it never activates or replaces benchmarks.');
        }
    }

    /** @return array<string,mixed> */
    private function content(): array
    {
        $content = ['categories' => [], 'weights' => array_fill_keys([...self::METRICS, 'education_fit'], 0.125)];
        foreach (['not', 'less', 'good', 'highly'] as $index => $category) {
            foreach (self::METRICS as $metric) {
                $content['categories'][$category][$metric] = ['from' => $index * 10, 'to' => ($index + 1) * 10];
            }
        }

        return $content;
    }
}
