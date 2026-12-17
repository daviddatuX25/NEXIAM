<?php

namespace Database\Seeders;

use App\AdmissionEngine\Actions\PreviewSyntheticBenchmarkProfiles;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Opt-in, non-publishing editable CMI defaults for an isolated local database. */
final class CmiBenchmarkDefaultsSeeder extends Seeder
{
    private const DEFAULT_ACTOR_EMAIL = 'guidance.counselor@nexiam.test';

    private const REASON = 'Unreviewed authored profile proposals.';

    private const SETTINGS = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];

    /** Preflight target, current Guidance scope and ordinary per-program authority without seeding. */
    public function assertSeedPrerequisites(): User
    {
        return $this->seedContext()['actor'];
    }

    public function run(): void
    {
        $context = $this->seedContext();
        foreach ($context['programs'] as $program) {
            try {
                $this->seedProgram($context['actor'], $program, $context['cycle']);
            } catch (RuntimeException $exception) {
                $this->command?->warn($program->code.': '.$exception->getMessage());
                throw $exception;
            }
        }
    }

    /** @return array{actor:User,cycle:AcademicCycle,programs:\Illuminate\Database\Eloquent\Collection<int,Program>} */
    private function seedContext(): array
    {
        $this->assertSafeTarget();
        if (! config('admission_engine.successor_authoring_enabled', false)
            || ! config('admission_engine.profile_generation_enabled', false)
            || ! config('admission_engine.cmi_enabled', false)) {
            throw new RuntimeException('CMI benchmark defaults require successor authoring, profile generation, and CMI authoring flags.');
        }

        $actorEmail = trim((string) (getenv('NEXIAM_CMI_BENCHMARK_ACTOR_EMAIL') ?: self::DEFAULT_ACTOR_EMAIL));
        $actor = User::query()->where('email', $actorEmail)->firstOrFail();
        $scope = $actor->actorScope();
        if ($scope->office !== 'guidance' || $scope->institutionId < 1 || $scope->activeCycleCode === null) {
            throw new RuntimeException('CMI defaults require an existing current-cycle Guidance actor; no account or grant will be created.');
        }

        $cycle = AcademicCycle::query()->where('institution_id', $scope->institutionId)
            ->where('code', $scope->activeCycleCode)->where('is_active', true)->firstOrFail();
        $programs = Program::query()->where('institution_id', $scope->institutionId)
            ->where('is_active', true)->where('is_admission_offered', true)->orderBy('id')->get();
        $codes = array_column((new TagudinUndergraduateCatalog)->programs(), 'code');
        $programs = $programs->filter(static fn (Program $program): bool => in_array($program->code, $codes, true))->values();
        if ($programs->count() !== count($codes) || $programs->pluck('code')->unique()->count() !== count($codes)) {
            throw new RuntimeException('CMI defaults require all 13 maintained offered program identities in the actor institution.');
        }

        $protocol = app(BenchmarkSuccessorDraftProtocol::class);
        $protocol->requireOutermostTransaction();
        foreach ($programs as $program) {
            DB::transaction(static fn (): array => $protocol->freshScope($actor, $program, $cycle));
        }

        return ['actor' => $actor, 'cycle' => $cycle, 'programs' => $programs];
    }

    private function seedProgram(User $actor, Program $program, AcademicCycle $cycle): void
    {
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $program->institution_id)
            ->where('program_id', $program->getKey())->where('academic_cycle_id', $cycle->getKey())->first();
        if ($draft !== null && $draft->draft_protocol !== 'incomplete_successor') {
            $this->command?->warn($program->code.': existing legacy benchmark root preserved; no replacement attempted.');

            return;
        }

        $keys = $this->commandKeys($program, $cycle);
        if ($draft === null) {
            $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, self::REASON, $keys['start']);
            $draft = AdmissionBenchmarkDraft::query()->whereKey($started->draft_id)->firstOrFail();
        }

        $protocol = app(BenchmarkSuccessorDraftProtocol::class);
        $history = $protocol->verifiedCurrentChain($draft);
        $start = $history['revisions']->first();
        if ($start === null || ! $this->receiptOwns($start, $keys['start'], (int) $actor->getKey(), true)) {
            $this->command?->warn($program->code.': successor root belongs to another workflow; preserved without writes.');

            return;
        }

        $current = $history['current'];
        if ($current === null) {
            throw new RuntimeException('Owned successor draft has no current revision.');
        }
        $defaults = app(UnreviewedCmiDefaults::class)->forProgram((string) $program->code);
        $sourceContent = [
            'categories' => $defaults['categories'],
            'weights' => $defaults['weights'],
            BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL => $defaults['draft_proposal'],
            BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => $defaults['education_relationship_proposals'],
        ];
        if ($current->version === 1 && $current->content === []) {
            $current = app(SaveBenchmarkSuccessorDraft::class)->handleResearchDefaults(
                $actor, $program, $cycle, $sourceContent, 1, self::REASON, $keys['source'],
            );
        }
        $history = $protocol->verifiedCurrentChain($draft->fresh());
        $current = $history['current'];
        $source = $history['revisions']->firstWhere('version', 2);
        if ($source === null || $source->authoring_version !== 'successor-json-v6'
            || ! $this->sameContent((array) $source->content, $sourceContent, $protocol)
            || ! $this->receiptOwns($source, $keys['source'], (int) $actor->getKey())) {
            $this->command?->warn($program->code.': source stage is not owned by this seeder or has been edited; current work preserved.');

            return;
        }

        $preview = app(PreviewSyntheticBenchmarkProfiles::class)->handle(
            $actor, $program, $cycle, (string) $source->revision_identity, self::SETTINGS,
        );
        if (($preview['candidate_count'] ?? null) !== 12 || count($preview['candidates'] ?? []) !== 12) {
            throw new RuntimeException('The ordinary generator did not return exactly 12 coordinated examples.');
        }
        $generated = $this->generatedContent($sourceContent, $preview['candidates'], $program, $cycle);
        if ($current->id !== $source->id) {
            if ($current->authoring_version === 'successor-json-v6'
                && $current->version === $source->version + 1
                && $this->sameContent((array) $current->content, $generated, $protocol)
                && $this->receiptOwns($current, $keys['generated'], (int) $actor->getKey())) {
                return;
            }
            $this->command?->warn($program->code.': newer staff revision exists; no generated revision appended.');

            return;
        }
        $selections = [];
        foreach ($preview['candidates'] as $index => $candidate) {
            $selections[$this->profileIdentity($program, $cycle, $index)] = $candidate['candidate_id'];
        }
        $revision = app(SaveBenchmarkSuccessorDraft::class)->handle(
            $actor,
            $program,
            $cycle,
            $generated,
            (int) $source->version,
            self::REASON,
            $keys['generated'],
            [],
            [[
                'source_revision_identity' => (string) $source->revision_identity,
                'settings' => self::SETTINGS,
                'selections' => $selections,
            ]],
        );
        if ($revision->authoring_version !== 'successor-json-v6'
            || count($revision->content['profiles'] ?? []) !== 12
            || ! $this->receiptOwns($revision, $keys['generated'], (int) $actor->getKey())) {
            throw new RuntimeException('Generated profiles did not persist through the expected owned CMI save receipt.');
        }
    }

    /** @param list<array<string,mixed>> $candidates @return array<string,mixed> */
    private function generatedContent(array $source, array $candidates, Program $program, AcademicCycle $cycle): array
    {
        $content = $source;
        $profiles = [];
        $context = [];
        foreach ($candidates as $index => $candidate) {
            $scenario = $candidate['generation']['education_scenario'] ?? [];
            $pathway = $scenario['pathway'] ?? null;
            $category = $scenario['category'] ?? null;
            if (($candidate['can_add'] ?? false) !== true || ! is_array($candidate['values'] ?? null)
                || ! in_array($pathway, ['new', 'transferee'], true)
                || ! in_array($category, CmiDefinition::CATEGORIES, true)
                || ! is_array($candidate['generation'] ?? null)) {
                throw new RuntimeException('The generator returned an incomplete or non-fictional profile candidate.');
            }
            $identity = $this->profileIdentity($program, $cycle, $index);
            $profiles[$identity] = [
                'name' => $candidate['name'],
                'values' => $candidate['values'],
                'target_y' => $candidate['target_y'],
                'generation' => $candidate['generation'],
            ];
            $context[$identity] = ['pathway' => $pathway, 'category' => $category];
        }
        if (count($profiles) !== 12) {
            throw new RuntimeException('The editable CMI default draft must contain exactly twelve generated profiles.');
        }
        $content[BenchmarkSuccessorDraftContent::PROFILES] = $profiles;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION] = BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT] = ['definition' => CmiDefinition::IDENTITY, 'profiles' => $context];

        return $content;
    }

    /** @return array{start:string,source:string,generated:string} */
    private function commandKeys(Program $program, AcademicCycle $cycle): array
    {
        $suffix = $program->getKey().'-'.$cycle->getKey();

        return ['start' => 'cmi-benchmark-default-start-'.$suffix, 'source' => 'cmi-benchmark-default-source-'.$suffix, 'generated' => 'cmi-benchmark-default-generated-'.$suffix];
    }

    private function profileIdentity(Program $program, AcademicCycle $cycle, int $index): string
    {
        return $this->profileIdentityFromIndex(hash('sha256', $program->getKey().':'.$cycle->getKey()), $index);
    }

    private function profileIdentityFromIndex(string $scope, int $index): string
    {
        $hex = substr(hash('sha256', 'nexiam-cmi-benchmark-default:'.$scope.':'.$index), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
    }

    private function receiptOwns(AdmissionBenchmarkRevision $revision, string $key, int $actorId, bool $start = false): bool
    {
        $operation = DB::table('operations')->where('id', $revision->command_receipt)
            ->where('type', 'benchmark.successor.draft.save')->first();
        $suffix = $start ? ':start-'.hash('sha256', $key) : ':'.$key;
        $payload = $operation === null ? [] : json_decode((string) $operation->payload, true);

        return (int) $revision->actor_id === $actorId && $operation !== null
            && str_ends_with((string) $operation->idempotency_key, $suffix)
            && ($payload['revision_identity'] ?? null) === $revision->revision_identity;
    }

    /** @param array<string,mixed> $left @param array<string,mixed> $right */
    private function sameContent(array $left, array $right, BenchmarkSuccessorDraftProtocol $protocol): bool
    {
        return hash_equals($protocol->contentDigest($left), $protocol->contentDigest($right));
    }

    private function assertSafeTarget(): void
    {
        if (HandoffSeedTarget::isRequested()) {
            HandoffSeedTarget::assertVerified();
            $databaseConfig = 'database.connections.'.config('database.default');
            if (getenv('NEXIAM_CMI_BENCHMARK_DEFAULTS') !== '1'
                || getenv('NEXIAM_CMI_BENCHMARK_DATABASE') !== config($databaseConfig.'.database')
                || getenv('NEXIAM_CMI_BENCHMARK_HOST') !== config($databaseConfig.'.host')
                || getenv('NEXIAM_CMI_BENCHMARK_PORT') !== (string) config($databaseConfig.'.port')
                || getenv('NEXIAM_CMI_BENCHMARK_USER') !== config($databaseConfig.'.username')) {
                $this->refuseUnsafeTarget();
            }

            return;
        }

        $connection = (string) config('database.default');
        $databaseConfig = 'database.connections.'.$connection;
        $database = (string) config($databaseConfig.'.database');
        $targetOptIn = getenv('NEXIAM_CMI_BENCHMARK_DATABASE');
        if (getenv('NEXIAM_CMI_BENCHMARK_DEFAULTS') !== '1'
            || $targetOptIn !== $database
            || ! app()->environment(['local', 'testing']) || ! app()->runningInConsole()
            || ! in_array(config($databaseConfig.'.url'), [null, ''], true)
            || ! in_array(getenv('DB_URL'), [false, ''], true)) {
            $this->refuseUnsafeTarget();
        }

        if ($connection === 'sqlite') {
            $effective = DB::connection()->getDatabaseName();
            $canonical = realpath($database);
            $ownedPrefix = str_starts_with($database, '/tmp/nexiam-cmi-')
                || str_starts_with($database, '/tmp/nexiam-governance-cmi-')
                || str_starts_with($database, '/tmp/nexiam-education-catalog-');
            if (DB::connection()->getDriverName() !== 'sqlite'
                || $effective !== $database
                || ! $ownedPrefix || ! str_ends_with($database, '.sqlite') || dirname($database) !== '/tmp'
                || is_link($database) || ! is_file($database) || $canonical === false || $canonical !== $database) {
                $this->refuseUnsafeTarget();
            }

            return;
        }

        if ($connection !== 'pgsql') {
            $this->refuseUnsafeTarget();
        }
        $host = (string) config($databaseConfig.'.host');
        $port = (string) config($databaseConfig.'.port');
        $username = (string) config($databaseConfig.'.username');
        $privateDatabase = str_starts_with($database, 'nexiam_cmi_')
            || str_starts_with($database, 'nexiam_test_kit_acceptance_cmi_')
            || str_starts_with($database, 'nexiam_unified_demo_');
        if (! $privateDatabase || $host === '' || $port === '' || $username === ''
            || getenv('NEXIAM_CMI_BENCHMARK_HOST') !== $host
            || getenv('NEXIAM_CMI_BENCHMARK_PORT') !== $port
            || getenv('NEXIAM_CMI_BENCHMARK_USER') !== $username) {
            $this->refuseUnsafeTarget();
        }

        $pdo = DB::connection()->getPdo();
        $identity = DB::connection()->selectOne('select current_database() as database, current_user as user');
        if (DB::connection()->getDriverName() !== 'pgsql'
            || DB::connection()->getDatabaseName() !== $database
            || ($identity->database ?? null) !== $database
            || ($identity->user ?? null) !== $username
            || $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
            $this->refuseUnsafeTarget();
        }
    }

    private function refuseUnsafeTarget(): never
    {
        throw new RuntimeException('CMI defaults refused: explicit opt-in, local/testing console, and the exact canonical owned SQLite or explicitly bound private PostgreSQL target are required.');
    }
}
