<?php

namespace App\AdmissionEngine\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class ProductionDemoSuccessorPackage
{
    public const FORMAT = 'nexiam-cmi-production-demo-v1';

    public const TARGET_DATABASE = 'nexiam_fresh_domain_20261113';

    public const PROGRAM_CODES = ['BSEd', 'BSEd-Eng', 'BSEd-Math', 'BEEd', 'BPEd', 'BSBA', 'BSEntrep', 'BPA', 'BSIT', 'BSMath', 'BA-EL', 'BA-Psych', 'BASS'];

    public const PROFILE_SETTINGS = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];

    public const DEMO_LABEL_PROVENANCE = 'approved-synthetic-local-alias-v1';

    public const APPROVED_DEMO_LABELS = [
        'current-cluster-academic-arts-humanities' => 'Arts Social Sciences Humanities',
        'current-cluster-academic-business' => 'Business Entrepreneurship',
        'current-cluster-academic-sports' => 'Sports Health Wellness',
        'current-cluster-academic-stem' => 'STEM',
        'current-cluster-techpro-ict' => 'ICT',
        'legacy-pathway-maritime' => 'Pre-Bac Maritime',
        'legacy-track-arts-design' => 'Arts and Design',
        'legacy-track-sports' => 'Sports',
    ];

    private const EXCLUDED_KEYS = ['current-sshs-academic', 'current-sshs-techpro'];

    private const BSIT_EXCLUDED_KEYS = ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2'];

    public const EXCLUDED_ONLY_IDENTITIES = ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2'];

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    public function seal(array $payload): array
    {
        unset($payload['package_sha256']);
        $payload['package_sha256'] = $this->digest($payload);

        return $payload;
    }

    /** @param array<string,mixed> $package @return array<string,mixed> */
    public function verify(array $package, string $expectedDigest): array
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/D', $expectedDigest)
            || ! is_string($package['package_sha256'] ?? null)
            || ! hash_equals($expectedDigest, $package['package_sha256'])) {
            throw new RuntimeException('The source package digest does not match the operator-reviewed digest.');
        }
        $digest = $package['package_sha256'];
        unset($package['package_sha256']);
        if (! hash_equals($digest, $this->digest($package))) {
            throw new RuntimeException('The source package failed its canonical digest check.');
        }
        $package['package_sha256'] = $digest;
        $this->assertShape($package);

        return $package;
    }

    /** @param array<string,mixed> $value */
    public function digest(array $value): string
    {
        return hash('sha256', json_encode($this->canonicalize($value), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function currentDatabaseIdentityDigest(): string
    {
        $connection = DB::connection();
        $identity = [
            'connection_name' => (string) config('database.default'),
            'driver' => $connection->getDriverName(),
            'host' => $connection->getConfig('host'),
            'port' => (string) $connection->getConfig('port'),
            'database' => $connection->getDatabaseName(),
            'username' => $connection->getConfig('username'),
        ];

        return hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
    }

    /** @return array{connection_name:string,driver:string,configured_host:?string,configured_port:string,configured_database:string,configured_username:?string,server_address:string,server_port:string,server_database:string,server_user:string} */
    public function currentDatabaseServerIdentity(): array
    {
        $connection = DB::connection();
        $connectionName = (string) config('database.default');
        $database = (string) $connection->getDatabaseName();
        $driver = $connection->getDriverName();
        if ($driver === 'pgsql') {
            $server = DB::selectOne(
                'select host(inet_server_addr()) as server_address, inet_server_port()::text as server_port, current_database() as server_database, current_user as server_user',
            );
            if ($server === null) {
                throw new RuntimeException('The PostgreSQL server identity could not be read.');
            }
            $address = (string) $server->server_address;
            $port = (string) $server->server_port;
            $serverDatabase = (string) $server->server_database;
            $serverUser = (string) $server->server_user;
        } elseif (app()->environment('testing')) {
            $address = 'testing:'.$driver;
            $port = (string) ($connection->getConfig('port') ?? '');
            $serverDatabase = $database;
            $serverUser = (string) ($connection->getConfig('username') ?? '');
        } else {
            throw new RuntimeException('The on-premise CMI bridge requires a PostgreSQL connection with server identity introspection.');
        }

        return [
            'connection_name' => $connectionName,
            'driver' => $driver,
            'configured_host' => $connection->getConfig('host') === null ? null : (string) $connection->getConfig('host'),
            'configured_port' => (string) ($connection->getConfig('port') ?? ''),
            'configured_database' => $database,
            'configured_username' => $connection->getConfig('username') === null ? null : (string) $connection->getConfig('username'),
            'server_address' => $address,
            'server_port' => $port,
            'server_database' => $serverDatabase,
            'server_user' => $serverUser,
        ];
    }

    public function currentDatabaseServerIdentityDigest(): string
    {
        return hash('sha256', json_encode($this->currentDatabaseServerIdentity(), JSON_THROW_ON_ERROR));
    }

    /** @param array<string,mixed> $package */
    private function assertShape(array $package): void
    {
        $rootKeys = ['format', 'source', 'catalog_identities', 'programs', 'package_sha256'];
        $actualKeys = array_keys($package);
        sort($actualKeys, SORT_STRING);
        sort($rootKeys, SORT_STRING);
        if ($actualKeys !== $rootKeys || $package['format'] !== self::FORMAT
            || ! is_array($package['source'] ?? null) || ! is_array($package['catalog_identities'] ?? null)
            || ! array_is_list($package['catalog_identities']) || ! is_array($package['programs'] ?? null)) {
            throw new InvalidArgumentException('The production-demo source package has an unsupported shape.');
        }

        $sourceKeys = ['database', 'database_identity_sha256', 'institution_id', 'institution_code', 'cycle_id', 'cycle_code', 'export_actor_id', 'set_id', 'set_version', 'set_content_sha256', 'schema_sha256', 'activation_id'];
        $this->assertExactKeys($package['source'], $sourceKeys, 'source');
        foreach (['database', 'institution_code', 'cycle_code'] as $key) {
            if (! is_string($package['source'][$key]) || trim($package['source'][$key]) === '') {
                throw new InvalidArgumentException("The source package has an invalid source {$key}.");
            }
        }
        foreach (['institution_id', 'cycle_id', 'export_actor_id', 'set_id', 'set_version', 'activation_id'] as $key) {
            if (! is_int($package['source'][$key]) || $package['source'][$key] < 1) {
                throw new InvalidArgumentException("The source package has an invalid source {$key}.");
            }
        }
        foreach (['database_identity_sha256', 'set_content_sha256', 'schema_sha256'] as $key) {
            if (! is_string($package['source'][$key]) || ! preg_match('/\A[a-f0-9]{64}\z/D', $package['source'][$key])) {
                throw new InvalidArgumentException("The source package has an invalid source {$key}.");
            }
        }

        $expectedCodes = self::PROGRAM_CODES;
        sort($expectedCodes, SORT_STRING);
        $actualCodes = array_keys($package['programs']);
        sort($actualCodes, SORT_STRING);
        if ($actualCodes !== $expectedCodes) {
            throw new InvalidArgumentException('The source package must contain exactly the 13 maintained program codes.');
        }

        $identityByTuple = [];
        $observedDemoLabelKeys = [];
        foreach ($package['catalog_identities'] as $identity) {
            if (! is_array($identity)) {
                throw new InvalidArgumentException('The source package contains a malformed catalog identity.');
            }
            $this->assertExactKeys($identity, ['pathway', 'source_namespace', 'source_key', 'source_entry_id', 'source_entry_version', 'source_is_active', 'included', 'snapshot', 'demo_label', 'demo_label_provenance'], 'catalog identity');
            if (! in_array($identity['pathway'], ['strands', 'previous_courses'], true)
                || ! is_string($identity['source_namespace']) || $identity['source_namespace'] === ''
                || $identity['source_namespace'] === 'education-catalog-entry'
                || ! is_string($identity['source_key']) || $identity['source_key'] === ''
                || ! is_int($identity['source_entry_id']) || $identity['source_entry_id'] < 1
                || ! is_int($identity['source_entry_version']) || $identity['source_entry_version'] < 1
                || ! is_bool($identity['source_is_active']) || ! is_bool($identity['included'])
                || ! is_array($identity['snapshot'])) {
                throw new InvalidArgumentException('The source package contains a non-portable or invalid catalog identity.');
            }
            $snapshot = $identity['snapshot'];
            if (($snapshot['category'] ?? null) !== $identity['pathway']
                || (int) ($snapshot['entry_id'] ?? 0) !== $identity['source_entry_id']
                || (int) ($snapshot['version'] ?? 0) !== $identity['source_entry_version']
                || ! is_array($snapshot['crosswalk'] ?? null)
                || ($snapshot['crosswalk']['source_namespace'] ?? null) !== $identity['source_namespace']
                || ($snapshot['crosswalk']['source_key'] ?? null) !== $identity['source_key']) {
                throw new InvalidArgumentException('A source catalog identity is not bound to its exact captured crosswalk snapshot.');
            }
            $isExcludedOnly = $identity['pathway'] === 'strands'
                && $identity['source_namespace'] === 'application-suggestions.json#shs'
                && in_array($identity['source_key'], self::EXCLUDED_ONLY_IDENTITIES, true);
            if ($identity['included'] === $isExcludedOnly || $identity['source_is_active'] !== $identity['included']) {
                throw new InvalidArgumentException('The exact 573 included catalog choices and three excluded-only identities must retain their inventoried lifecycle.');
            }
            $approvedLabel = self::APPROVED_DEMO_LABELS[$identity['source_key']] ?? null;
            $demoLabel = $identity['demo_label'];
            $demoProvenance = $identity['demo_label_provenance'];
            $snapshotAcronym = trim((string) ($snapshot['acronym'] ?? ''));
            $snapshotDemoLabel = trim((string) ($snapshot['demo_label'] ?? ''));
            if ($approvedLabel !== null) {
                if ($identity['pathway'] !== 'strands' || $demoLabel !== $approvedLabel
                    || $demoProvenance !== self::DEMO_LABEL_PROVENANCE
                    || ! (($snapshotAcronym === $approvedLabel && $snapshotDemoLabel === '')
                        || ($snapshotAcronym === '' && $snapshotDemoLabel === $approvedLabel))) {
                    throw new InvalidArgumentException('An approved local alias must be converted to its exact demo label without claiming an official acronym.');
                }
                if (isset($observedDemoLabelKeys[$identity['source_key']])) {
                    throw new InvalidArgumentException('An approved demo source key may map to only one catalog identity.');
                }
                $observedDemoLabelKeys[$identity['source_key']] = true;
            } elseif ($demoLabel !== null || $demoProvenance !== null
                || ($identity['pathway'] === 'strands' && (($snapshotAcronym === '' && ! $isExcludedOnly) || $snapshotDemoLabel !== ''))
                || ($isExcludedOnly && (! array_key_exists('acronym', $snapshot) || $snapshot['acronym'] !== null || $snapshotDemoLabel !== ''))
                || ($identity['pathway'] !== 'strands' && $snapshotDemoLabel !== '')) {
                throw new InvalidArgumentException('Unapproved catalog aliases cannot be carried as demo labels or official acronyms.');
            }
            $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
            if (isset($identityByTuple[$tuple])) {
                throw new InvalidArgumentException('The source package contains a duplicate catalog identity.');
            }
            $identityByTuple[$tuple] = $identity;
        }
        $includedCount = count(array_filter($identityByTuple, static fn (array $identity): bool => $identity['included']));
        $excludedOnly = array_values(array_map(
            static fn (array $identity): string => $identity['source_key'],
            array_filter($identityByTuple, static fn (array $identity): bool => ! $identity['included']),
        ));
        sort($excludedOnly, SORT_STRING);
        $expectedExcludedOnly = self::EXCLUDED_ONLY_IDENTITIES;
        sort($expectedExcludedOnly, SORT_STRING);
        if (count($identityByTuple) !== 576 || $includedCount !== 573 || $excludedOnly !== $expectedExcludedOnly) {
            throw new InvalidArgumentException('The source package must map 573 active identities plus the three preserved excluded-only source identities.');
        }
        $expectedDemoLabelKeys = array_keys(self::APPROVED_DEMO_LABELS);
        $observedDemoLabelKeys = array_keys($observedDemoLabelKeys);
        sort($expectedDemoLabelKeys, SORT_STRING);
        sort($observedDemoLabelKeys, SORT_STRING);
        if ($observedDemoLabelKeys !== $expectedDemoLabelKeys) {
            throw new InvalidArgumentException('The source package must retain exactly the eight explicitly approved demo-only labels.');
        }

        foreach (self::PROGRAM_CODES as $code) {
            $program = $package['programs'][$code];
            if (! is_array($program)) {
                throw new InvalidArgumentException("The source package has a malformed {$code} program pin.");
            }
            $this->assertExactKeys($program, ['source_program_id', 'source_revision_id', 'source_revision_identity', 'source_revision_version', 'source_content_sha256', 'source_fingerprint_sha256', 'schema_sha256', 'excluded_relationships', 'content'], "program {$code}");
            foreach (['source_program_id', 'source_revision_id', 'source_revision_version'] as $key) {
                if (! is_int($program[$key]) || $program[$key] < 1) {
                    throw new InvalidArgumentException("The source package has an invalid {$code} {$key}.");
                }
            }
            if ($program['source_revision_version'] !== 3) {
                throw new InvalidArgumentException("The source package {$code} must pin the selected r3 revision head.");
            }
            if (! is_string($program['source_revision_identity']) || ! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $program['source_revision_identity'])) {
                throw new InvalidArgumentException("The source package has an invalid {$code} revision identity.");
            }
            foreach (['source_content_sha256', 'source_fingerprint_sha256', 'schema_sha256'] as $key) {
                if (! is_string($program[$key]) || ! preg_match('/\A[a-f0-9]{64}\z/D', $program[$key])) {
                    throw new InvalidArgumentException("The source package has an invalid {$code} {$key}.");
                }
            }
            $content = $program['content'];
            if (! is_array($content) || BenchmarkSuccessorDraftContent::version($content) !== 'successor-json-v6') {
                throw new InvalidArgumentException("The source package {$code} content or authoring version is invalid.");
            }
            BenchmarkSuccessorDraftContent::validate($content, 'successor-json-v6');
            $expectedExcluded = $this->expectedExclusions($code);
            $excluded = $program['excluded_relationships'];
            if (! is_array($excluded) || ! array_is_list($excluded)) {
                throw new InvalidArgumentException("The source package {$code} exclusion list is malformed.");
            }
            sort($excluded, SORT_STRING);
            if ($excluded !== $expectedExcluded) {
                throw new InvalidArgumentException("The source package {$code} excluded identities do not match the founder-approved 27-row exclusion set.");
            }
            $this->assertExactRelationshipProjection($code, $content, $expectedExcluded);
            foreach ($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] as $proposal) {
                $pathway = ($proposal['pathway'] ?? null) === 'new' ? 'strands' : 'previous_courses';
                $identityKey = $pathway."\0".($proposal['source_namespace'] ?? '')."\0".($proposal['source_key'] ?? '');
                if (! isset($identityByTuple[$identityKey])) {
                    throw new InvalidArgumentException("The source package {$code} relationship has no portable captured catalog identity.");
                }
            }
        }
    }

    /** @return list<string> */
    public function expectedExclusions(string $programCode): array
    {
        $excluded = $programCode === 'BSIT' ? self::BSIT_EXCLUDED_KEYS : self::EXCLUDED_KEYS;
        sort($excluded, SORT_STRING);

        return $excluded;
    }

    /** @param array<string,mixed> $content @param list<string> $excluded */
    private function assertExactRelationshipProjection(string $programCode, array $content, array $excluded): void
    {
        $rows = $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new InvalidArgumentException("The source package {$programCode} relationships are malformed.");
        }
        $seen = [];
        $excludedFound = [];
        $included = 0;
        foreach ($rows as $row) {
            $identity = ($row['pathway'] ?? '')."\0".($row['source_namespace'] ?? '')."\0".($row['source_key'] ?? '');
            if (isset($seen[$identity])) {
                throw new InvalidArgumentException("The source package {$programCode} contains a duplicate relationship.");
            }
            $seen[$identity] = true;
            $isExcluded = ($row['pathway'] ?? null) === 'new'
                && ($row['source_namespace'] ?? null) === 'application-suggestions.json#shs'
                && in_array($row['source_key'] ?? null, $excluded, true);
            if ($isExcluded) {
                if (($row['status'] ?? null) !== 'unreviewed') {
                    throw new InvalidArgumentException("An excluded {$programCode} relationship has been changed from unreviewed.");
                }
                $excludedFound[] = $row['source_key'];
            } else {
                $included++;
            }
        }
        sort($excludedFound, SORT_STRING);
        if ($excludedFound !== $excluded || $included !== 564 || count($rows) !== 564 + count($excluded)) {
            throw new InvalidArgumentException("The source package {$programCode} does not contain exactly 564 included and its approved excluded relationships.");
        }
        $profiles = $content[BenchmarkSuccessorDraftContent::PROFILES] ?? null;
        if (! is_array($profiles) || count($profiles) !== 12) {
            throw new InvalidArgumentException("The source package {$programCode} must contain exactly 12 generated profiles.");
        }
    }

    /** @param array<string,mixed> $value @return array<mixed> */
    private function canonicalize(array $value): array
    {
        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => is_array($item) ? $this->canonicalize($item) : $item, $value);
        }

        $canonical = [];
        $keys = array_keys($value);
        usort($keys, static fn (int|string $left, int|string $right): int => (string) $left <=> (string) $right);
        foreach ($keys as $key) {
            $item = $value[$key];
            $canonical[$key] = is_array($item) ? $this->canonicalize($item) : $item;
        }

        return $canonical;
    }

    /** @param array<string,mixed> $value @param list<string> $expected */
    private function assertExactKeys(array $value, array $expected, string $field): void
    {
        $actual = array_keys($value);
        sort($actual, SORT_STRING);
        sort($expected, SORT_STRING);
        if ($actual !== $expected) {
            throw new InvalidArgumentException("The source package {$field} fields are not exact.");
        }
    }
}
