<?php

namespace App\Console\Commands\Admission;

use App\AdmissionEngine\Actions\CompleteBenchmarkEducationRelationships;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkEducationCoverage;
use App\Foundation\Support\EducationCatalogSourcePackage;
use App\Foundation\Support\HandoffSeedTarget;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

#[Signature('benchmarks:complete-education-set
    {--actor= : Existing active staff user ID with current fresh GF-21 edit authority}
    {--review= : Path to the exact JSON preview file; omit for preview}
    {--review-sha256= : SHA-256 of the reviewed preview file}
    {--apply : Apply reviewed missing proposals only}
    {--confirm= : Exact confirmation: apply-reviewed-education-relationship-completion}')]
#[Description('Preview or apply the exact additive unreviewed education relationships for all 13 current program drafts; never activate or publish.')]
final class CompleteBenchmarkEducationSet extends Command
{
    private const string CONFIRMATION = 'apply-reviewed-education-relationship-completion';

    public function handle(
        CompleteBenchmarkEducationRelationships $completion,
        BenchmarkEducationCoverage $coverage,
    ): int {
        try {
            $target = $this->assertTarget();
            $actor = User::query()->findOrFail($this->positiveOption('actor'));
            $scope = $actor->actorScope();
            if ($scope->institutionId < 1 || $scope->activeCycleCode === null) {
                throw new RuntimeException('A current-cycle staff actor is required.');
            }
            if (app()->environment('production')) {
                $institution = Institution::query()->findOrFail($scope->institutionId);
                if (HandoffSeedTarget::institutionCode() !== $institution->code) {
                    throw new RuntimeException('The verified handoff institution must match the actor institution.');
                }
            }
            $cycle = AcademicCycle::query()->where('institution_id', $scope->institutionId)
                ->where('code', $scope->activeCycleCode)->where('is_active', true)->firstOrFail();
            $codes = array_column((new TagudinUndergraduateCatalog)->programs(), 'code');
            $programs = Program::query()->where('institution_id', $scope->institutionId)
                ->where('is_active', true)->where('is_admission_offered', true)
                ->whereIn('code', $codes)->orderBy('id')->get();
            if ($programs->count() !== 13 || $programs->pluck('code')->unique()->count() !== 13) {
                throw new RuntimeException('Exactly 13 maintained offered program identities are required.');
            }
            foreach ($programs as $program) {
                if (! AdmissionBenchmarkDraft::query()->where('institution_id', $scope->institutionId)
                    ->where('program_id', $program->getKey())->where('academic_cycle_id', $cycle->getKey())->exists()) {
                    throw new RuntimeException("{$program->code}: an existing benchmark draft is required; this operator never starts drafts.");
                }
            }

            if (! $this->option('apply')) {
                $document = $this->document($actor, $cycle, $programs, $completion, $coverage, $target);
                $encoded = $this->encode($document);
                $document['review_sha256'] = hash('sha256', $encoded);
                $this->line($this->encode($document));

                return self::SUCCESS;
            }

            if ($this->option('confirm') !== self::CONFIRMATION) {
                throw new InvalidArgumentException('--apply requires the exact --confirm value printed in the command description.');
            }
            $path = $this->option('review');
            $expectedDigest = $this->option('review-sha256');
            if (! is_string($path) || trim($path) === '' || ! is_file($path)
                || ! is_string($expectedDigest) || preg_match('/\A[a-f0-9]{64}\z/', $expectedDigest) !== 1) {
                throw new InvalidArgumentException('--apply requires --review and its exact --review-sha256.');
            }
            $bytes = file_get_contents($path);
            if (! is_string($bytes) || ! hash_equals($expectedDigest, hash('sha256', $bytes))) {
                throw new InvalidArgumentException('Reviewed preview file digest does not match --review-sha256.');
            }
            $review = json_decode($bytes, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($review) || ! isset($review['review_sha256'])) {
                throw new InvalidArgumentException('Reviewed preview has an invalid shape.');
            }
            $reviewDigest = $review['review_sha256'];
            unset($review['review_sha256']);
            if (! is_string($reviewDigest) || ! hash_equals($reviewDigest, hash('sha256', $this->encode($review)))) {
                throw new InvalidArgumentException('Reviewed preview binding digest is invalid.');
            }
            if (($review['schema'] ?? null) !== 'nexiam.education-relationship-completion-review.v1'
                || ($review['actor_id'] ?? null) !== (int) $actor->getKey()
                || ($review['institution_id'] ?? null) !== (int) $scope->institutionId
                || ($review['cycle_id'] ?? null) !== (int) $cycle->getKey()
                || ($review['target'] ?? null) !== $target
                || ! is_array($review['programs'] ?? null)
                || array_keys($review['programs']) !== $programs->pluck('code')->all()) {
                throw new BenchmarkDraftConflict('completion_review_changed', 'Reviewed target, source, actor, identities, or exact proposal differs from the current authoritative preview.');
            }
            $reviewedSources = [];
            foreach ($programs as $program) {
                $reviewedRow = $review['programs'][$program->code];
                if (! is_array($reviewedRow) || ! is_string($reviewedRow['source_revision_identity'] ?? null)) {
                    throw new InvalidArgumentException("{$program->code}: reviewed source revision identity is missing.");
                }
                $reviewedSources[$program->code] = $reviewedRow['source_revision_identity'];
            }
            $package = app(EducationCatalogSourcePackage::class)->loadAndValidate();
            $reviewedAuthority = $this->document($actor, $cycle, $programs, $completion, $coverage, $target, $reviewedSources, $package);
            if ($review['programs'] !== $reviewedAuthority['programs']) {
                throw new BenchmarkDraftConflict('completion_review_changed', 'Reviewed source, proposal, added keys, or coverage differs from the recomputed source-chain preview.');
            }
            $fresh = $this->document($actor, $cycle, $programs, $completion, $coverage, $target, null, $package);

            $plans = [];
            foreach ($programs as $program) {
                $reviewed = $reviewedAuthority['programs'][$program->code];
                $current = $fresh['programs'][$program->code];
                if ($current === $reviewed) {
                    $plans[] = ['program' => $program, 'state' => $current['added'] === [] ? 'no_missing_proposals' : 'apply', 'current' => $current];

                    continue;
                }
                if ($current['proposed_content_sha256'] === $reviewed['proposed_content_sha256']
                    && $current['added'] === []) {
                    $plans[] = ['program' => $program, 'state' => 'already_complete', 'current' => $current];

                    continue;
                }
                throw new BenchmarkDraftConflict('completion_review_changed', "{$program->code}: current draft differs from the reviewed source and is not its completed proposal.");
            }

            $results = [];
            foreach ($plans as $plan) {
                $program = $plan['program'];
                $current = $plan['current'];
                if ($plan['state'] !== 'apply') {
                    $results[$program->code] = ['state' => $plan['state'], 'version' => $current['expected_version']];

                    continue;
                }
                $key = 'education-completion-set-'.substr(hash('sha256', $reviewDigest."\0".$program->code), 0, 40);
                $saved = $completion->handle(
                    $actor, $program, $cycle, $current['source_revision_identity'], $current['source_content_sha256'],
                    $current['expected_version'], $current['proposed_content_sha256'], $key,
                );
                $results[$program->code] = ['state' => 'applied', 'revision_identity' => $saved->revision_identity,
                    'version' => $saved->version, 'content_sha256' => $saved->content_sha256];
            }
            $this->line($this->encode(['review_sha256' => $reviewDigest, 'results' => $results]));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /** @param array<string,string>|null $sourceIdentities
     * @param  array<string,mixed>|null  $package
     * @return array<string,mixed>
     */
    private function document(User $actor, AcademicCycle $cycle, iterable $programs, CompleteBenchmarkEducationRelationships $completion, BenchmarkEducationCoverage $coverage, array $target, ?array $sourceIdentities = null, ?array $package = null): array
    {
        $package ??= app(EducationCatalogSourcePackage::class)->loadAndValidate();
        $rows = [];
        foreach ($programs as $program) {
            $sourceIdentity = $sourceIdentities[$program->code] ?? null;
            $preview = $completion->preview($actor, $program, $cycle, $sourceIdentity);
            $source = AdmissionBenchmarkRevision::query()->where('revision_identity', $preview['source_revision_identity'])->firstOrFail();
            $inventory = $this->coverageInventory((int) $program->institution_id, (array) $source->content, $coverage, $package);
            $rows[$program->code] = [
                'program_id' => (int) $program->getKey(),
                'source_revision_identity' => $preview['source_revision_identity'],
                'source_content_sha256' => $preview['source_content_sha256'],
                'expected_version' => $preview['expected_version'],
                'proposed_content_sha256' => $preview['proposed_content_sha256'],
                'added' => $preview['added'],
                'coverage' => ['source' => $inventory['source'], 'totals' => $inventory['totals'],
                    'by_pathway' => $inventory['by_pathway'], 'by_discipline' => $inventory['by_discipline'], 'rows' => $inventory['rows']],
            ];
        }

        return ['schema' => 'nexiam.education-relationship-completion-review.v1', 'actor_id' => (int) $actor->getKey(),
            'institution_id' => (int) $actor->actorScope()->institutionId, 'cycle_id' => (int) $cycle->getKey(),
            'target' => $target, 'programs' => $rows];
    }

    /** @param array<string,mixed> $content
     * @param  array<string,mixed>  $package
     * @return array<string,mixed>
     */
    private function coverageInventory(int $institutionId, array $content, BenchmarkEducationCoverage $coverage, array $package): array
    {
        $shs = $package['shs_manifest'];
        $shsRows = DB::table('education_catalog_source_crosswalks as sources')
            ->join('education_catalog_entries as entries', function ($join): void {
                $join->on('entries.id', '=', 'sources.education_catalog_entry_id')
                    ->on('entries.institution_id', '=', 'sources.institution_id');
            })
            ->where('sources.institution_id', $institutionId)
            ->where('sources.source_namespace', $shs['source_namespace'])
            ->whereIn('sources.source_key', array_values($shs['values']))
            ->where('entries.category', 'strands')
            ->orderBy('sources.source_key')
            ->get([
                'entries.id', 'entries.version', 'entries.name', 'entries.discipline_code', 'entries.discipline_name',
                'sources.source_namespace', 'sources.source_key',
            ]);
        $expectedShs = array_fill_keys(array_map(
            static fn (string $key): string => $shs['source_namespace']."\0".$key,
            array_values($shs['values']),
        ), true);
        $resolvedShs = [];
        foreach ($shsRows as $row) {
            $identity = $row->source_namespace."\0".$row->source_key;
            if (! isset($expectedShs[$identity]) || isset($resolvedShs[$identity])) {
                throw new RuntimeException('SHS catalog crosswalks differ from the exact maintained 14-choice manifest.');
            }
            $resolvedShs[$identity] = true;
        }
        $expectedReferences = [];
        foreach ($package['records'] as $record) {
            $expectedReferences[$record['source_namespace']."\0".$record['source_key']] = true;
        }
        $referenceRows = DB::table('education_catalog_source_crosswalks as sources')
            ->join('education_catalog_entries as entries', function ($join): void {
                $join->on('entries.id', '=', 'sources.education_catalog_entry_id')
                    ->on('entries.institution_id', '=', 'sources.institution_id');
            })
            ->where('sources.institution_id', $institutionId)
            ->where('sources.source_namespace', 'like', 'heida.ched.gov.ph/%')
            ->where('entries.category', 'previous_courses')
            ->where('entries.qualification_level', 'bachelor')
            ->orderBy('sources.source_namespace')->orderBy('sources.source_key')
            ->get([
                'entries.id', 'entries.version', 'entries.name', 'entries.discipline_code', 'entries.discipline_name',
                'sources.source_namespace', 'sources.source_key',
            ]);
        $resolvedReferences = [];
        foreach ($referenceRows as $row) {
            $identity = $row->source_namespace."\0".$row->source_key;
            if (! isset($expectedReferences[$identity]) || isset($resolvedReferences[$identity])) {
                throw new RuntimeException('HEIDA catalog references differ from the exact approved 550-record package.');
            }
            $resolvedReferences[$identity] = true;
        }
        if ($shsRows->count() !== 14 || count($resolvedShs) !== 14
            || array_diff_key($expectedShs, $resolvedShs) !== [] || $package['record_count'] !== 550
            || $referenceRows->count() !== 550 || count($resolvedReferences) !== 550
            || array_diff_key($expectedReferences, $resolvedReferences) !== []) {
            throw new RuntimeException('Coverage requires exactly the 14 maintained SHS identities and 550 approved HEIDA bachelor references.');
        }

        $choices = [];
        foreach ([['rows' => $shsRows, 'category' => 'strands'], ['rows' => $referenceRows, 'category' => 'previous_courses']] as $group) {
            foreach ($group['rows'] as $row) {
                $choices[] = [
                    'id' => (int) $row->id,
                    'version' => (int) $row->version,
                    'label' => (string) $row->name,
                    'category' => $group['category'],
                    'source' => (string) $row->source_namespace,
                    'source_key' => (string) $row->source_key,
                    'discipline_code' => $row->discipline_code === null ? null : (string) $row->discipline_code,
                    'discipline_name' => $row->discipline_name === null ? null : (string) $row->discipline_name,
                ];
            }
        }

        $rows = $coverage->forChoices($content, $choices);
        $totals = ['assigned' => 0, 'unknown' => 0, 'unassigned' => 0];
        $byPathway = ['new' => ['assigned' => 0, 'unknown' => 0, 'unassigned' => 0],
            'transferee' => ['assigned' => 0, 'unknown' => 0, 'unassigned' => 0]];
        $byDiscipline = [];
        foreach ($rows as $row) {
            $state = $row['state'];
            $totals[$state]++;
            $byPathway[$row['pathway']][$state]++;
            $discipline = $row['discipline_code'] ?? 'unclassified';
            $key = $row['pathway'].'|'.$discipline;
            $byDiscipline[$key] ??= ['pathway' => $row['pathway'], 'discipline_code' => $row['discipline_code'],
                'discipline_name' => $row['discipline_name'], 'assigned' => 0, 'unknown' => 0, 'unassigned' => 0];
            $byDiscipline[$key][$state]++;
        }

        return [
            'source' => ['shs_manifest_namespace' => $shs['source_namespace'], 'shs_identities' => 14,
                'heida_namespace_prefix' => 'heida.ched.gov.ph/', 'approved_bachelor_references' => 550,
                'heida_package_sha256' => $package['package_hash']],
            'scope' => 'Maintained source identities regardless of catalog activation; no historical attribution or ratings.',
            'totals' => $totals,
            'by_pathway' => $byPathway,
            'by_discipline' => array_values($byDiscipline),
            'rows' => $rows,
        ];
    }

    /** @return array{connection:string,driver:string,database:mixed,host:mixed,port:string,user:mixed,resolved_database:string,resolved_user:?string} */
    private function assertTarget(): array
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('Education completion is console-only.');
        }
        if (app()->environment('production')) {
            if (! HandoffSeedTarget::isRequested()) {
                throw new RuntimeException('Production completion requires the exact verified HandoffSeedTarget opt-in.');
            }
            HandoffSeedTarget::assertVerified();
        } elseif (! app()->environment(['local', 'testing'])
            || getenv('NEXIAM_CMI_RELATIONSHIP_COMPLETION') !== '1') {
            throw new RuntimeException('Completion requires local/testing console execution and NEXIAM_CMI_RELATIONSHIP_COMPLETION=1.');
        }

        $connectionName = (string) config('database.default');
        $configKey = 'database.connections.'.$connectionName;
        $connection = DB::connection($connectionName);
        $driver = $connection->getDriverName();
        $database = config($configKey.'.database');
        $host = config($configKey.'.host');
        $port = (string) config($configKey.'.port');
        $username = config($configKey.'.username');
        if (! in_array(config($configKey.'.url'), [null, ''], true)
            || ! in_array(config($configKey.'.read'), [null, []], true)
            || ! in_array(config($configKey.'.write'), [null, []], true)
            || ! in_array(getenv('DB_URL'), [false, ''], true)) {
            throw new RuntimeException('Education completion refuses URL or read/write connection overrides.');
        }
        foreach (['driver' => $driver, 'database' => $database, 'host' => $host, 'port' => $port, 'username' => $username] as $key => $expected) {
            if ((string) $connection->getConfig($key) !== (string) $expected) {
                throw new RuntimeException('Resolved connection configuration differs from the reviewed completion target.');
            }
        }
        if (! in_array($connection->getConfig('url'), [null, ''], true)
            || ! in_array($connection->getConfig('read'), [null, []], true)
            || ! in_array($connection->getConfig('write'), [null, []], true)) {
            throw new RuntimeException('Resolved completion connections refuse URL and read/write overrides.');
        }

        if (! app()->environment('production')) {
            if (getenv('DB_DATABASE') !== $database) {
                throw new RuntimeException('Explicit DB_DATABASE must match the completion database target.');
            }
            if ($driver === 'sqlite') {
                $canonical = is_string($database) ? realpath($database) : false;
                $ownedPrefix = is_string($database) && (
                    str_starts_with($database, '/tmp/nexiam-cmi-')
                    || str_starts_with($database, '/tmp/nexiam-governance-cmi-')
                    || str_starts_with($database, '/tmp/nexiam-education-catalog-')
                );
                if (! $ownedPrefix || ! str_ends_with((string) $database, '.sqlite') || dirname((string) $database) !== '/tmp'
                    || is_link((string) $database) || ! is_file((string) $database) || $canonical !== $database
                    || getenv('NEXIAM_CMI_RELATIONSHIP_DATABASE') !== $database) {
                    throw new RuntimeException('SQLite completion requires an exact canonical owned /tmp database pin.');
                }
            } elseif ($driver === 'pgsql') {
                $private = is_string($database) && (
                    str_starts_with($database, 'nexiam_cmi_')
                    || str_starts_with($database, 'nexiam_test_kit_acceptance_cmi_')
                    || str_starts_with($database, 'nexiam_unified_demo_')
                );
                if (! $private || ! is_string($host) || $host === '' || ! is_string($username) || $username === ''
                    || getenv('NEXIAM_CMI_RELATIONSHIP_DATABASE') !== $database
                    || getenv('NEXIAM_CMI_RELATIONSHIP_HOST') !== $host
                    || getenv('NEXIAM_CMI_RELATIONSHIP_PORT') !== $port
                    || getenv('NEXIAM_CMI_RELATIONSHIP_USER') !== $username) {
                    throw new RuntimeException('PostgreSQL completion requires the exact bound private database, host, port, and user.');
                }
            } else {
                throw new RuntimeException('Education completion requires an owned SQLite or explicitly bound private PostgreSQL target.');
            }
        }
        $pdo = $connection->getPdo();
        if ($driver === 'pgsql') {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
                throw new RuntimeException('The resolved PostgreSQL write connection has an unexpected driver.');
            }
            $row = $pdo->query('select current_database() as database, current_user as user')->fetch(\PDO::FETCH_ASSOC);
        } elseif ($driver === 'sqlite') {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
                throw new RuntimeException('The resolved SQLite write connection has an unexpected driver.');
            }
            $row = $pdo->query('PRAGMA database_list')->fetch(\PDO::FETCH_ASSOC);
            $row = ['database' => $row['file'] ?? '', 'user' => null];
        } else {
            throw new RuntimeException('Unsupported resolved write connection.');
        }
        if (! is_array($row) || (string) ($row['database'] ?? '') !== (string) $database
            || ($driver === 'pgsql' && ($row['user'] ?? null) !== $username)) {
            throw new RuntimeException('Resolved WRITE-PDO database/user differs from the configured completion target.');
        }

        return ['connection' => $connectionName, 'driver' => $driver, 'database' => $database, 'host' => $host,
            'port' => $port, 'user' => $username, 'resolved_database' => (string) $row['database'],
            'resolved_user' => is_string($row['user'] ?? null) ? $row['user'] : null];
    }

    private function positiveOption(string $name): int
    {
        $value = filter_var($this->option($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value === false) {
            throw new InvalidArgumentException("--{$name} must be a positive integer.");
        }

        return $value;
    }

    /** @param array<string,mixed> $value */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }
}
