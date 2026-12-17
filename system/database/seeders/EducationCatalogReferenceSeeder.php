<?php

namespace Database\Seeders;

use App\Models\Foundation\Institution;
use App\Foundation\Support\HandoffSeedTarget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EducationCatalogReferenceSeeder extends Seeder
{
    /** @var array<string, string> */
    private const LIST_CATEGORIES = [
        'schools' => 'schools',
        'shs' => 'strands',
        'programs' => 'previous_courses',
    ];

    public function run(): void
    {
        $this->assertSafeExecutionTarget();

        $path = database_path('data/application-suggestions.json');
        $reference = $this->decodeFile($path);
        $sources = [];

        foreach (self::LIST_CATEGORIES as $list => $catalogCategory) {
            $records = $reference['lists'][$list] ?? null;
            if (! is_array($records) || ! array_is_list($records) || $records === []) {
                throw new RuntimeException("Education catalog source list [{$list}] is missing or empty.");
            }
            $sources[] = [
                'namespace' => 'application-suggestions.json#'.$list,
                'category' => $catalogCategory,
                'records' => $records,
            ];

            $supplements = $reference['metadata']['supplements'][$list] ?? [];
            if (! is_array($supplements) || ! array_is_list($supplements)) {
                throw new RuntimeException("Education catalog supplement list [{$list}] is invalid.");
            }
            foreach ($supplements as $filename) {
                if (! is_string($filename) || basename($filename) !== $filename) {
                    throw new RuntimeException("Education catalog supplement filename for [{$list}] is invalid.");
                }
                $supplement = $this->decodeFile(database_path('data/'.$filename));
                $records = $supplement['records'] ?? null;
                if (! is_array($records) || ! array_is_list($records) || $records === []) {
                    throw new RuntimeException("Education catalog supplement [{$filename}] is missing or empty.");
                }
                $sources[] = [
                    'namespace' => $filename,
                    'category' => $catalogCategory,
                    'records' => $records,
                ];
            }
        }

        foreach ($sources as $source) {
            $sourceKeys = [];
            foreach ($source['records'] as $record) {
                if (! is_array($record) || ! is_string($record['key'] ?? null) || $record['key'] === ''
                    || ! is_string($record['label'] ?? null) || $record['label'] === '') {
                    throw new RuntimeException("Education catalog source [{$source['namespace']}] contains a record without identity or label.");
                }
                if (isset($sourceKeys[$record['key']])) {
                    throw new RuntimeException("Education catalog source [{$source['namespace']}] repeats key [{$record['key']}].");
                }
                $sourceKeys[$record['key']] = true;
            }
        }

        $institution = Institution::current();

        DB::transaction(function () use ($institution, $sources): void {
            Institution::query()->whereKey($institution->getKey())->lockForUpdate()->firstOrFail();

            $knownIdentities = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institution->getKey())
                ->get(['source_namespace', 'source_key'])
                ->mapWithKeys(static fn (object $identity): array => [
                    $identity->source_namespace."\0".$identity->source_key => true,
                ])
                ->all();

            foreach ($sources as $source) {
                foreach ($source['records'] as $record) {
                    $identity = $source['namespace']."\0".($record['key'] ?? '');
                    if (isset($knownIdentities[$identity])) {
                        continue;
                    }

                    $this->seedRecord($institution->getKey(), $source, $record);
                    $knownIdentities[$identity] = true;
                }
            }
        });
    }

    /**
     * @param  array{namespace: string, category: string}  $source
     * @param  array<string, mixed>  $record
     */
    private function seedRecord(int $institutionId, array $source, array $record): void
    {
        $key = $record['key'] ?? null;
        $label = $record['label'] ?? null;
        if (! is_string($key) || $key === '' || ! is_string($label) || $label === '') {
            throw new RuntimeException('Education catalog reference records require a stable key and non-empty label.');
        }

        $category = $source['category'];
        $legacyAcronyms = [
            'legacy-strand-stem' => 'STEM',
            'legacy-strand-abm' => 'ABM',
            'legacy-strand-humss' => 'HUMSS',
            'legacy-strand-gas' => 'GAS',
            'legacy-track-tvl' => 'TVL',
            'legacy-tvl-sector-ict' => 'ICT',
            'legacy-tvl-sector-he' => 'HE',
            'legacy-tvl-sector-ia' => 'IA',
            'legacy-tvl-sector-afa' => 'AFA',
        ];
        $classification = isset($legacyAcronyms[$key])
            ? 'legacy'
            : ($category === 'strands' ? $this->classification($record) : null);
        $acronym = $legacyAcronyms[$key] ?? (
            $category === 'strands' && is_string($record['acronym'] ?? null)
                ? $record['acronym']
                : null
        );
        $entryId = DB::table('education_catalog_entries')->insertGetId([
            'institution_id' => $institutionId,
            'category' => $category,
            'name' => $label,
            'acronym' => $acronym,
            'classification' => $classification,
            'aliases' => json_encode($this->aliases($record), JSON_THROW_ON_ERROR),
            'address' => is_string($record['address'] ?? null) ? $record['address'] : null,
            // References are not activated from source membership. Staff explicitly controls lifecycle.
            'is_active' => false,
            'version' => 1,
            'updated_by_user_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('education_catalog_source_crosswalks')->insert([
            'institution_id' => $institutionId,
            'education_catalog_entry_id' => $entryId,
            'source_namespace' => $source['namespace'],
            'source_key' => $key,
            'source_url' => is_string($record['sourceUrl'] ?? null) ? $record['sourceUrl'] : null,
            'source_as_of' => is_string($record['sourceAsOf'] ?? null) ? $record['sourceAsOf'] : null,
            'source_version' => is_string($record['sourceVersion'] ?? null) ? $record['sourceVersion'] : null,
            'source_category' => is_string($record['category'] ?? null) ? $record['category'] : null,
            'source_classification' => is_string($record['classification'] ?? null) ? $record['classification'] : null,
            'source_status' => is_string($record['status'] ?? null) ? $record['status'] : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $record */
    private function classification(array $record): ?string
    {
        $classification = $record['classification'] ?? null;

        return is_string($classification) && in_array($classification, ['current', 'legacy'], true)
            ? $classification
            : null;
    }

    public function assertSafeExecutionTarget(): void
    {
        if (HandoffSeedTarget::isRequested()) {
            HandoffSeedTarget::assertVerified();
            $database = config('database.connections.'.config('database.default').'.database');
            if (getenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED') !== 'true'
                || getenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE') !== $database
                || getenv('EDUCATION_CATALOG_REFERENCE_SEED_HOST') !== config('database.connections.pgsql.host')
                || getenv('EDUCATION_CATALOG_REFERENCE_SEED_PORT') !== (string) config('database.connections.pgsql.port')
                || getenv('EDUCATION_CATALOG_REFERENCE_SEED_USER') !== config('database.connections.pgsql.username')) {
                throw new RuntimeException('Education catalog reference seeding requires its exact stage opt-ins.');
            }

            return;
        }

        $connection = (string) config('database.default');
        $database = config('database.connections.'.$connection.'.database');
        $optIn = getenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE');
        $enabled = getenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED') === 'true';
        if (! app()->environment('local', 'testing') || ! app()->runningInConsole() || ! $enabled) {
            throw new RuntimeException('Education catalog reference seeding requires explicit nonproduction console opt-in.');
        }
        if ($connection === 'pgsql') {
            $this->assertPostgresTarget($database, $optIn);

            return;
        }
        $inMemoryTesting = app()->environment('testing')
            && $connection === 'sqlite'
            && $database === ':memory:';
        $privateSqlite = is_string($database)
            && (str_starts_with($database, '/tmp/nexiam-education-catalog-')
                || (app()->environment('testing') && str_starts_with($database, '/tmp/nexiam-cmi-fictional-')
                    && getenv('NEXIAM_CMI_FICTIONAL_DATABASE') === $database
                    && in_array(config('database.connections.sqlite.url'), [null, ''], true)
                    && in_array(getenv('DB_URL'), [false, ''], true)))
            && str_ends_with($database, '.sqlite')
            && $optIn === $database
            && ! is_link($database)
            && realpath($database) === $database;

        if (! app()->environment('local', 'testing')
            || ! app()->runningInConsole()
            || ! $enabled
            || $connection !== 'sqlite'
            || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== $database
            || (! $inMemoryTesting && ! $privateSqlite)) {
            throw new RuntimeException('Education catalog reference seeding requires nonproduction console execution, explicit EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true opt-in, and testing in-memory SQLite or an explicitly verified /tmp/nexiam-education-catalog-*.sqlite database.');
        }
    }

    private function assertPostgresTarget(mixed $database, string|false $optIn): void
    {
        $host = config('database.connections.pgsql.host');
        $port = (string) config('database.connections.pgsql.port');
        $username = config('database.connections.pgsql.username');
        $url = config('database.connections.pgsql.url');
        if (! is_string($database)
            || ! preg_match('/\Anexiam_(?:education_catalog|unified_demo)_[a-zA-Z0-9_]+\z/', $database)
            || $optIn !== $database
            || getenv('DB_DATABASE') !== $database
            || ! is_string($host) || $host === ''
            || getenv('EDUCATION_CATALOG_REFERENCE_SEED_HOST') !== $host
            || getenv('EDUCATION_CATALOG_REFERENCE_SEED_PORT') !== $port
            || ! is_string($username) || $username === ''
            || getenv('EDUCATION_CATALOG_REFERENCE_SEED_USER') !== $username
            || ($url !== null && $url !== '')
            || (getenv('DB_URL') !== false && getenv('DB_URL') !== '')) {
            throw new RuntimeException('PostgreSQL reference seeding requires an exact opted-in private database, host, port and user, an approved database-name prefix, and no DB_URL override.');
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== $database) {
            throw new RuntimeException('PostgreSQL reference seed target does not match the effective database.');
        }
        $actual = $connection->selectOne('select current_database() as database_name, current_user as database_user');
        if ($actual?->database_name !== $database || $actual?->database_user !== $username) {
            throw new RuntimeException('PostgreSQL reference seed target does not match the effective database and user.');
        }
    }

    /** @param array<string, mixed> $record
     * @return list<string>
     */
    private function aliases(array $record): array
    {
        $aliases = $record['aliases'] ?? [];
        if (! is_array($aliases)) {
            return [];
        }

        return array_values(array_filter($aliases, static fn (mixed $alias): bool => is_string($alias)));
    }

    /** @return array<string, mixed> */
    private function decodeFile(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Education catalog reference source is missing: {$path}");
        }

        $decoded = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            throw new RuntimeException("Education catalog reference source must contain a JSON object: {$path}");
        }

        return $decoded;
    }
}
