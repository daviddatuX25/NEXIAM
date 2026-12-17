<?php

namespace App\Console\Commands;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\ApplyEducationCatalogImport;
use App\Foundation\Support\EducationCatalogSourcePackage;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ImportEducationCatalogSourcePackage extends Command
{
    private const int IMPORT_BATCH_SIZE = 25;

    protected $signature = 'education-catalog:source-package {--validate : Validate exact source captures, titles, exclusions, and fixed SHS crosswalk} {--preview : Show bounded source package summary without writes} {--apply : Apply new exact source identities as inactive catalog entries} {--actor= : Exact existing setup-authorized staff email} {--confirm= : Exact source package SHA-256 shown by validation/preview} {--json : Emit a structured bounded report}';

    protected $description = 'Validate, preview, or guardedly import observed CHED HEIDA bachelor-title references without activation';

    public function __construct(
        private readonly EducationCatalogSourcePackage $sourcePackage,
        private readonly ApplyEducationCatalogImport $applyImport,
        private readonly CapabilityAuthorizer $authorizer,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $modeCount = (int) $this->option('validate') + (int) $this->option('preview') + (int) $this->option('apply');
        if ($modeCount > 1) {
            return $this->refuse('invalid_mode', 'Choose only one of --validate, --preview, or --apply.');
        }

        try {
            $package = $this->sourcePackage->loadAndValidate();
        } catch (\Throwable $exception) {
            return $this->refuse('source_validation_failed', $exception->getMessage());
        }

        $mode = $this->option('apply') ? 'apply' : ($this->option('preview') ? 'preview' : 'validated');
        $resolvedIds = null;
        if ($mode === 'preview' || $mode === 'apply') {
            try {
                $institution = Institution::current();
                $resolvedIds = $this->resolveShsEntries($package['shs_manifest'], $institution);
            } catch (\Throwable $exception) {
                return $this->refuse('source_identity_resolution_failed', $exception->getMessage(), $package);
            }
        }

        if ($mode !== 'apply') {
            return $this->emitReport($package, $mode, self::SUCCESS, [
                'resolved_shs_entry_ids' => $resolvedIds,
                'database_writes' => 0,
                'new_records_inactive' => true,
            ]);
        }

        try {
            $actorEmail = $this->option('actor');
            $confirmation = $this->option('confirm');
            $actor = $this->assertSeedPrerequisites(
                is_string($actorEmail) ? $actorEmail : '',
                is_string($confirmation) ? $confirmation : '',
            );
            $result = $this->applyPackage($package, $actor, $institution);
        } catch (\Throwable $exception) {
            return $this->refuse('apply_refused', $exception->getMessage(), $package);
        }

        return $this->emitReport($package, 'applied', self::SUCCESS, [
            'created_count' => $result['created'],
            'preserved_identity_count' => $result['preserved'],
            'resolved_shs_entry_ids' => $resolvedIds,
            'database_writes' => $result['created'],
            'new_records_inactive' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $package
     */
    private function refuse(string $reason, string $message, ?array $package = null): int
    {
        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => 'refused',
                'reason' => $reason,
                'message' => $message,
                'package_sha256' => $package['package_hash'] ?? null,
                'database_writes' => 0,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } else {
            $this->error($message);
        }

        return self::FAILURE;
    }

    /**
     * @param  array<string, mixed>  $package
     * @param  array<string, mixed>  $extra
     */
    private function emitReport(array $package, string $status, int $exitCode, array $extra = []): int
    {
        $report = [
            'status' => $status,
            'scope_status' => $package['scope_status'],
            'scope_claims' => $package['scope_claims'],
            'national_completeness_claimed' => $package['scope_claims']['national_complete'],
            'current_offerings_claimed' => $package['scope_claims']['current_offerings'],
            'recognized_programs_claimed' => $package['scope_claims']['recognized_programs'],
            'package_sha256' => $package['package_hash'],
            'record_count' => $package['record_count'],
            'exclusion_count' => $package['exclusion_count'],
            'fixed_shs_choice_count' => $package['shs_count'],
            'regions' => array_map(static fn (array $region): array => [
                'id' => $region['regionId'],
                'name' => $region['region'],
                'filter_option_count' => $region['observedProgramFilterCount'],
                'bachelor_title_count' => $region['explicitBachelorTitleCount'],
                'filter_empty' => $region['filterEmpty'],
                'capture_type' => $region['captureType'],
                'http_response_entity_sha256' => $region['httpResponseEntitySha256'],
                'filter_fragment_sha256' => $region['filterFragmentSha256'],
            ], $package['regions']),
            'repeated_title_groups' => count($package['title_collisions']),
        ] + $extra;

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } elseif ($status === 'preview') {
            $this->info('Preview only; no catalog writes. Exact source identities are preserved; newly imported entries remain inactive.');
        } elseif ($status === 'applied') {
            $this->info("Applied {$package['record_count']} observed source records. Newly created entries remain inactive.");
        } else {
            $this->info('Source package and exact fixed-choice identities validated.');
        }

        return $exitCode;
    }

    /**
     * @param  array{package_hash: string, record_count: int, exclusion_count: int, region_count: int, shs_count: int, records: list<array<string, mixed>>, choices: array<string, mixed>, scope_status: string}  $package
     * @return array{created: int, preserved: int}
     */
    private function applyPackage(array $package, User $actor, Institution $institution): array
    {
        $institutionId = (int) $institution->getKey();
        $namespaceList = array_values(array_unique(array_column($package['records'], 'source_namespace')));
        $created = 0;
        $preserved = 0;

        DB::transaction(function () use ($package, $actor, $institution, $institutionId, $namespaceList, &$created, &$preserved): void {
            Institution::query()->whereKey($institutionId)->lockForUpdate()->firstOrFail();
            if (! $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
                'institution_id' => $institutionId,
            ])->allowed) {
                throw new AuthorizationException('Current scoped education catalog authority is required, including package reruns.');
            }
            $known = DB::table('education_catalog_source_crosswalks as source')
                ->join('education_catalog_entries as entry', 'entry.id', '=', 'source.education_catalog_entry_id')
                ->where('source.institution_id', $institutionId)
                ->whereIn('source.source_namespace', $namespaceList)
                ->get([
                    'source.source_namespace', 'source.source_key', 'source.education_catalog_entry_id',
                    'entry.institution_id as entry_institution_id', 'entry.category as entry_category',
                ])
                ->keyBy(static fn (object $identity): string => $identity->source_namespace."\0".$identity->source_key);

            $pending = [];
            foreach ($package['records'] as $record) {
                $identity = $record['source_namespace']."\0".$record['source_key'];
                $existing = $known->get($identity);
                if ($existing !== null) {
                    if ((int) $existing->entry_institution_id !== $institutionId || $existing->entry_category !== 'previous_courses') {
                        throw new RuntimeException("Protected exact source identity [{$record['source_namespace']}:{$record['source_key']}] points outside the previous-course catalog.");
                    }
                    $preserved++;

                    continue;
                }
                $pending[] = $record;
            }

            foreach (array_chunk($pending, self::IMPORT_BATCH_SIZE) as $batchIndex => $batch) {
                $importRows = array_map(static fn (array $record): array => [
                    'category' => 'previous_courses',
                    'name' => $record['title'],
                    'aliases' => [],
                    'qualification_level' => 'bachelor',
                    'discipline_code' => null,
                    'discipline_name' => null,
                    'classification_provenance' => $record['classification_provenance'],
                    'expected_version' => 0,
                ], $batch);
                $batchKey = 'ched-heida-bachelor:'.$package['package_hash'].':'.$batchIndex;
                $entries = $this->applyImport->handleVerifiedSourceRows([
                    'idempotency_key' => $batchKey,
                    'rows' => $importRows,
                ], $actor, $institution);

                if (count($entries) !== count($batch)) {
                    throw new RuntimeException('Catalog import returned an incomplete source batch.');
                }
                foreach ($batch as $index => $record) {
                    $entry = $entries[$index];
                    if ((int) $entry->institution_id !== $institutionId || $entry->category !== 'previous_courses') {
                        throw new RuntimeException('Catalog import returned an entry outside the authorized previous-course scope.');
                    }
                    DB::table('education_catalog_source_crosswalks')->insert([
                        'institution_id' => $institutionId,
                        'education_catalog_entry_id' => $entry->getKey(),
                        'source_namespace' => $record['source_namespace'],
                        'source_key' => $record['source_key'],
                        'source_url' => $record['source_url'],
                        'source_as_of' => $record['retrieved_at'].' (HEIDA directory filter accessed; publication date unavailable)',
                        'source_version' => 'HEIDA public All Programs filter; captured 2026-11-06',
                        'source_category' => 'bachelor-program-observation',
                        'source_classification' => 'bachelor-by-explicit-title; discipline-unclassified',
                        'source_status' => 'observed-reference',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $created++;
                }
            }
        });

        return ['created' => $created, 'preserved' => $preserved];
    }

    /**
     * @param  array{source_namespace: string, values: array<string, string>}  $choices
     * @return list<int>
     */
    private function resolveShsEntries(array $choices, Institution $institution): array
    {
        $sourceNamespace = $choices['source_namespace'] ?? null;
        $values = $choices['values'] ?? null;
        if (! is_string($sourceNamespace) || ! is_array($values) || $values === []) {
            throw new RuntimeException('The fixed SHS source crosswalk is malformed.');
        }

        $sourceKeys = array_values($values);
        $resolved = DB::table('education_catalog_source_crosswalks as source')
            ->join('education_catalog_entries as entry', 'entry.id', '=', 'source.education_catalog_entry_id')
            ->where('source.institution_id', $institution->getKey())
            ->where('source.source_namespace', $sourceNamespace)
            ->whereIn('source.source_key', $sourceKeys)
            ->get(['source.source_key', 'entry.id as entry_id', 'entry.institution_id', 'entry.category'])
            ->keyBy('source_key');

        $ids = [];
        $seenIds = [];
        foreach ($values as $intakeValue => $sourceKey) {
            $entry = is_string($sourceKey) ? $resolved->get($sourceKey) : null;
            if (! is_string($intakeValue) || ! is_string($sourceKey) || $entry === null
                || (int) $entry->institution_id !== (int) $institution->getKey()
                || $entry->category !== 'strands') {
                throw new RuntimeException('A fixed SHS choice does not resolve to an exact source-key catalog entry in the current institution.');
            }
            if (isset($seenIds[(int) $entry->entry_id])) {
                throw new RuntimeException('Distinct fixed SHS source keys resolve to the same catalog entry; no label-based merge is permitted.');
            }
            $seenIds[(int) $entry->entry_id] = true;
            $ids[] = (int) $entry->entry_id;
        }


        if (count($ids) !== count($values)) {
            throw new RuntimeException('Every fixed SHS source identity must resolve before preview or apply.');
        }

        return $ids;
    }

    /** Preflight the same source, target and fresh authority used by ordinary apply, without writes. */
    public function assertSeedPrerequisites(string $actorEmail, string $confirmation): User
    {
        $package = $this->sourcePackage->loadAndValidate();
        $this->assertSafeApplyTarget($package['package_hash'], $confirmation);
        if (trim($actorEmail) === '') {
            throw new RuntimeException('Apply requires the exact --actor email of an existing setup-authorized staff member.');
        }
        $actor = User::query()->where('email', $actorEmail)->firstOrFail();
        if (! $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => Institution::current()->getKey(),
        ])->allowed) {
            throw new AuthorizationException('Current scoped education catalog authority is required, including package reruns.');
        }

        return $actor;
    }

    private function assertSafeApplyTarget(string $packageHash, string $confirmation): void
    {
        $handoffRequested = HandoffSeedTarget::isRequested();
        if ($handoffRequested) {
            HandoffSeedTarget::assertVerified();
            $databaseConfig = 'database.connections.'.config('database.default');
            if (! app()->runningInConsole() || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED') !== 'true'
                || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE') !== config($databaseConfig.'.database')
                || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_HOST') !== config($databaseConfig.'.host')
                || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_PORT') !== (string) config($databaseConfig.'.port')
                || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_USER') !== config($databaseConfig.'.username')) {
                throw new RuntimeException('Apply requires its exact source-package opt-in and console execution.');
            }
        } elseif (! app()->runningInConsole() || ! app()->environment('local', 'testing')
            || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED') !== 'true') {
            throw new RuntimeException('Apply requires explicit private database opt-in and local/testing console execution.');
        }
        if ($confirmation !== $packageHash) {
            throw new RuntimeException('Apply requires --confirm equal to the exact source package SHA-256 printed by preview.');
        }

        $connectionName = (string) config('database.default');
        $connection = DB::connection();
        $database = $connection->getDatabaseName();
        $optInDatabase = getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE');
        if ($connectionName === 'pgsql') {
            if (! $handoffRequested) {
                $this->assertSafePostgresTarget($connectionName, $database, $optInDatabase);
            }

            return;
        }

        $inMemoryTest = app()->environment('testing') && $connectionName === 'sqlite' && $database === ':memory:';
        $privateSqlite = is_string($database)
            && str_starts_with($database, '/tmp/nexiam-education-catalog-')
            && str_ends_with($database, '.sqlite')
            && $optInDatabase === $database
            && ! is_link($database)
            && realpath($database) === $database;
        if ($connectionName !== 'sqlite' || $connection->getDriverName() !== 'sqlite'
            || (! $inMemoryTest && ! $privateSqlite)
            || ($inMemoryTest && $optInDatabase !== ':memory:')) {
            throw new RuntimeException('Source package apply requires an explicitly verified private education-catalog SQLite target or opted-in isolated testing database.');
        }
    }

    private function assertSafePostgresTarget(string $connectionName, string $database, string|false $optInDatabase): void
    {
        $host = config('database.connections.'.$connectionName.'.host');
        $port = (string) config('database.connections.'.$connectionName.'.port');
        $username = config('database.connections.'.$connectionName.'.username');
        $url = config('database.connections.'.$connectionName.'.url');
        $approvedDatabase = is_string($database)
            && preg_match('/\Anexiam_(?:education_catalog|unified_demo)_[a-zA-Z0-9_]+\z/', $database) === 1;
        if (! $approvedDatabase || $optInDatabase !== $database || getenv('DB_DATABASE') !== $database
            || ! is_string($host) || $host === '' || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_HOST') !== $host
            || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_PORT') !== $port
            || ! is_string($username) || $username === '' || getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_USER') !== $username
            || ($url !== null && $url !== '') || (getenv('DB_URL') !== false && getenv('DB_URL') !== '')) {
            throw new RuntimeException('Source package apply requires exact private PostgreSQL database, host, port, and user opt-ins with no DB_URL override.');
        }
        $actual = $connectionName === (string) config('database.default')
            ? DB::connection()->selectOne('select current_database() as database_name, current_user as database_user')
            : null;
        if ($actual?->database_name !== $database || $actual?->database_user !== $username) {
            throw new RuntimeException('Source package PostgreSQL connection does not match its exact opted-in database and user.');
        }
    }
}
