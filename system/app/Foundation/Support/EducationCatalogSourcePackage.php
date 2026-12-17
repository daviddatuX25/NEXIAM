<?php

namespace App\Foundation\Support;

use RuntimeException;

final class EducationCatalogSourcePackage
{
    private const array REGION_IDS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 16, 17, 18, 19];

    public function __construct(private readonly ?string $dataDirectory = null) {}

    /**
     * @return array{
     *   package_hash: string,
     *   record_count: int,
     *   exclusion_count: int,
     *   region_count: int,
     *   shs_count: int,
     *   records: list<array<string, mixed>>,
     *   exclusions: list<array<string, mixed>>,
     *   regions: list<array<string, mixed>>,
     *   title_collisions: list<array<string, mixed>>,
     *   shs_manifest: array{source_namespace: string, values: array<string, string>},
     *   scope_claims: array<string, bool>,
     *   scope_status: string
     * }
     */
    public function loadAndValidate(): array
    {
        $packagePath = $this->path('ched-bachelor-programs.json');
        $package = $this->decode($packagePath);
        $shsManifest = (new EducationIntakeChoiceManifest($this->dataDirectory))->shs();
        $reference = $this->decode($this->path('application-suggestions.json'));

        $regions = $package['regions'] ?? null;
        $records = $package['records'] ?? null;
        $exclusions = $package['exclusions'] ?? null;

        if (! is_array($regions) || ! array_is_list($regions) || ! is_array($records) || ! array_is_list($records)
            || ! is_array($exclusions) || ! array_is_list($exclusions)) {
            throw new RuntimeException('The HEIDA package must contain ordered region, record, and exclusion lists.');
        }
        if (($package['metadata']['packageStatus'] ?? null) !== 'observed_reference_not_nationally_complete') {
            throw new RuntimeException('The package must retain its observed-reference, not nationally complete, status.');
        }
        if (($package['metadata']['publisher'] ?? null) !== 'Commission on Higher Education (CHED), Higher Education Institution Data Analytics (HEIDA)') {
            throw new RuntimeException('The package publisher is not the verified CHED HEIDA publisher.');
        }
        $this->validateScope($package);
        $this->validateShsSourceKeys($shsManifest, $reference);

        $this->validateRegionCaptures($package, $regions, $records, $exclusions);
        $this->validateRecords($records, $regions);
        $this->validateExclusions($exclusions);
        $this->validateCollisions($package['title_collisions'] ?? null, $records);

        $coverage = $package['metadata']['coverage'] ?? [];
        $observedOptionCount = array_sum(array_column($regions, 'observedProgramFilterCount'));
        $explicitBachelorCount = count($records);
        $regionsWithOptions = count(array_filter($regions, static fn (array $region): bool => $region['observedProgramFilterCount'] > 0));
        $regionsWithBachelorTitles = count(array_filter($regions, static fn (array $region): bool => $region['explicitBachelorTitleCount'] > 0));
        $distinctTitles = count(array_unique(array_column($records, 'title')));
        $collisionGroupCount = count($package['title_collisions'] ?? []);
        if (($coverage['regionPageCount'] ?? null) !== count($regions)
            || ($coverage['regionPagesWithAnyListedPrograms'] ?? null) !== $regionsWithOptions
            || ($coverage['regionPagesWithExplicitBachelorTitle'] ?? null) !== $regionsWithBachelorTitles
            || ($coverage['observedProgramFilterOptions'] ?? null) !== $observedOptionCount
            || ($coverage['explicitBachelorTitleObservations'] ?? null) !== $explicitBachelorCount
            || ($coverage['excludedNonExplicitBachelorObservations'] ?? null) !== count($exclusions)
            || ($coverage['distinctExactBachelorTitles'] ?? null) !== $distinctTitles
            || ($coverage['duplicateTitleGroups'] ?? null) !== $collisionGroupCount) {
            throw new RuntimeException('The HEIDA package summary counts do not match its source observations.');
        }

        $packageHash = hash_file('sha256', $packagePath);
        if (! is_string($packageHash)) {
            throw new RuntimeException('Unable to hash the HEIDA bachelor package.');
        }

        return [
            'package_hash' => $packageHash,
            'record_count' => count($records),
            'exclusion_count' => count($exclusions),
            'region_count' => count($regions),
            'shs_count' => count($shsManifest['values']),
            'records' => $records,
            'exclusions' => $exclusions,
            'regions' => $regions,
            'title_collisions' => $package['title_collisions'],
            'shs_manifest' => $shsManifest,
            'scope_claims' => $package['metadata']['scopeClaims'],
            'scope_status' => $package['metadata']['packageStatus'],
        ];
    }

    /** @param array<string, mixed> $package */
    private function validateScope(array $package): void
    {
        $scope = $package['metadata']['scope'] ?? null;
        if (! is_string($scope) || trim($scope) === '') {
            throw new RuntimeException('The HEIDA package requires a non-empty human-readable scope summary.');
        }

        $expectedClaims = [
            'national_complete' => false,
            'current_offerings' => false,
            'recognized_programs' => false,
            'institution_offering_map' => false,
            'discipline_classified' => false,
            'bachelor_qualification_verified_from_explicit_title' => true,
            'source_publication_date_known' => false,
            'academic_year_known' => false,
            'personnel_only_workspaces_accessed' => false,
            'undocumented_apis_accessed' => false,
            'public_national_api_documented' => false,
            'public_national_bachelor_download_identified' => false,
        ];
        $claims = $package['metadata']['scopeClaims'] ?? null;
        if (! is_array($claims) || count($claims) !== count($expectedClaims)) {
            throw new RuntimeException('Typed source-scope claims are missing or contain unsupported fields.');
        }
        foreach ($expectedClaims as $claim => $expectedValue) {
            if (! array_key_exists($claim, $claims) || ! is_bool($claims[$claim]) || $claims[$claim] !== $expectedValue) {
                throw new RuntimeException("The typed source-scope claim [{$claim}] conflicts with verified source coverage.");
            }
        }

        $limitations = $package['scopeLimitations'] ?? null;
        if (! is_array($limitations) || ! array_is_list($limitations) || $limitations === []) {
            throw new RuntimeException('The package must include human-readable source limitations.');
        }
        foreach ($limitations as $limitation) {
            if (! is_string($limitation) || trim($limitation) === '') {
                throw new RuntimeException('Source limitations must be non-empty human-readable notes.');
            }
        }

        $sources = $package['metadata']['primarySources'] ?? null;
        if (! is_array($sources) || ! array_is_list($sources) || $sources === []) {
            throw new RuntimeException('Primary-source coverage authorities must be retained in package metadata.');
        }
        $sourceUrls = [];
        foreach ($sources as $source) {
            if (! is_array($source) || ! is_string($source['publisher'] ?? null) || trim($source['publisher']) === ''
                || ! is_string($source['url'] ?? null) || filter_var($source['url'], FILTER_VALIDATE_URL) === false
                || parse_url($source['url'], PHP_URL_SCHEME) !== 'https'
                || ! is_string($source['retrievedAt'] ?? null) || ! $this->isDate($source['retrievedAt'])
                || ! is_string($source['observation'] ?? null) || trim($source['observation']) === '') {
                throw new RuntimeException('Each primary source requires an HTTPS URL, publisher, retrieval date, and non-empty observation.');
            }
            $sourceUrls[$source['url']] = true;
        }

        foreach ([
            'https://heida.ched.gov.ph/',
            'https://heida.ched.gov.ph/hei-directory',
            'https://phquar.ched.gov.ph/?page_id=609',
            'https://region3.ched.gov.ph/resources/program-codes',
            'https://region2.ched.gov.ph/wp-content/uploads/2023/01/CHEDRO2-Agency-Information-Inventory.pdf',
            'https://ro10.ched.gov.ph/hei-profile/list-of-programs-by-heis',
        ] as $requiredSource) {
            if (! isset($sourceUrls[$requiredSource])) {
                throw new RuntimeException('A source authority required for national scope evaluation is missing.');
            }
        }
    }
    /**
     * @param  array{source_namespace: string, values: array<string, string>}  $manifest
     * @param  array<string, mixed>  $reference
     */
    private function validateShsSourceKeys(array $manifest, array $reference): void
    {
        $records = $reference['lists']['shs'] ?? null;
        if (! is_array($records) || ! array_is_list($records)) {
            throw new RuntimeException('The canonical SHS source list is missing or malformed.');
        }
        $sourceKeys = [];
        foreach ($records as $record) {
            if (is_array($record) && is_string($record['key'] ?? null)) {
                $sourceKeys[$record['key']] = true;
            }
        }
        foreach ($manifest['values'] as $sourceKey) {
            if (! isset($sourceKeys[$sourceKey])) {
                throw new RuntimeException('A fixed SHS manifest key no longer exists in the canonical source list.');
            }
        }
    }



    /** @param array<string, mixed> $package */
    private function validateRegionCaptures(array $package, array $regions, array $records, array $exclusions): void
    {
        if (array_column($regions, 'regionId') !== self::REGION_IDS) {
            throw new RuntimeException('The HEIDA package must cover every directory linked by its public All Regions index, in stable order.');
        }

        $index = $package['metadata']['heidaRegionIndex'] ?? [];
        $indexName = $index['captureFile'] ?? null;
        if (! is_string($indexName) || basename($indexName) !== $indexName
            || ($index['url'] ?? null) !== 'https://heida.ched.gov.ph/hei-directory'
            || ! $this->isDate((string) ($index['retrievedAt'] ?? ''))
            || ($index['captureType'] ?? null) !== 'sanitized_public_region_link_fragment_html'
            || ! preg_match('/\A[a-f0-9]{64}\z/', (string) ($index['httpResponseEntitySha256'] ?? ''))) {
            throw new RuntimeException('The HEIDA index source URL, retrieval date, response hash, or capture type is invalid.');
        }
        $indexPath = $this->path($indexName);
        $indexHash = is_file($indexPath) ? hash_file('sha256', $indexPath) : false;
        if (! is_string($indexHash) || ! hash_equals((string) ($index['filterFragmentSha256'] ?? ''), $indexHash)) {
            throw new RuntimeException('The captured HEIDA All Regions link fragment is missing or its fragment hash changed.');
        }
        $indexContent = is_file($indexPath) ? file_get_contents($indexPath) : false;
        preg_match_all('~/hei-directory/(\d+)~', is_string($indexContent) ? $indexContent : '', $indexMatches);
        $indexRegionIds = array_values(array_unique(array_map('intval', $indexMatches[1] ?? [])));
        sort($indexRegionIds);
        $expectedRegionIds = self::REGION_IDS;
        sort($expectedRegionIds);
        if ($indexRegionIds !== $expectedRegionIds) {
            throw new RuntimeException('The captured public All Regions index does not match the package coverage manifest.');
        }

        $regionById = [];
        foreach ($regions as $region) {
            $regionById[$region['regionId']] = $region;
        }

        $captured = [];
        foreach ($regions as $region) {
            $id = $region['regionId'] ?? null;
            if (! is_int($id) || ! in_array($id, self::REGION_IDS, true)) {
                throw new RuntimeException('The HEIDA region manifest contains an unsupported region identity.');
            }
            $captureName = $region['sourceFile'] ?? null;
            $observedCount = $region['observedProgramFilterCount'] ?? null;
            $bachelorCount = $region['explicitBachelorTitleCount'] ?? null;
            if (! is_string($captureName) || basename($captureName) !== $captureName
                || ($region['url'] ?? null) !== "https://heida.ched.gov.ph/hei-directory/{$id}"
                || ! is_string($region['region'] ?? null) || trim($region['region']) === ''
                || ! $this->isDate((string) ($region['retrievedAt'] ?? ''))
                || ! is_int($observedCount) || $observedCount < 0
                || ! is_int($bachelorCount) || $bachelorCount < 0 || $bachelorCount > $observedCount
                || ($region['filterEmpty'] ?? null) !== ($observedCount === 0)
                || ($region['captureType'] ?? null) !== 'sanitized_public_program_filter_fragment_html'
                || ! preg_match('/\A[a-f0-9]{64}\z/', (string) ($region['httpResponseEntitySha256'] ?? ''))) {
                throw new RuntimeException("The HEIDA region source metadata for region [{$id}] is invalid.");
            }
            $capturePath = $this->path($captureName);
            $actualHash = is_file($capturePath) ? hash_file('sha256', $capturePath) : false;
            if (! is_string($actualHash) || ! hash_equals((string) ($region['filterFragmentSha256'] ?? ''), $actualHash)) {
                throw new RuntimeException("The sanitized HEIDA filter fragment for region [{$id}] is missing or its hash changed.");
            }
            $captured[$id] = $this->parseCapture($capturePath);
            $observedBachelorCount = count(array_filter(
                $captured[$id],
                static fn (string $title): bool => preg_match('/\ABachelor\s+(?:of|in)\b/i', $title) === 1,
            ));
            if (count($captured[$id]) !== $observedCount || $observedBachelorCount !== $bachelorCount) {
                throw new RuntimeException("The HEIDA option scope for region [{$id}] does not match its source capture.");
            }
        }

        $represented = [];
        foreach ([$records, $exclusions] as $list) {
            foreach ($list as $record) {
                $id = $record['source_region_id'] ?? null;
                $sourceId = $record['source_program_id'] ?? null;
                $title = $record['title'] ?? null;
                if (! is_int($id) || ! is_string($sourceId) || ! is_string($title) || ! isset($captured[$id][$sourceId])) {
                    throw new RuntimeException('A package observation does not resolve to an exact captured HEIDA region/program identity.');
                }
                $region = $regionById[$id];
                $expectedNamespace = "heida.ched.gov.ph/hei-directory/{$id}#programs";
                $expectedKey = "region-{$id}-program-{$sourceId}";
                if (($record['source_namespace'] ?? null) !== $expectedNamespace
                    || ($record['source_key'] ?? null) !== $expectedKey
                    || ($record['source_url'] ?? null) !== ($region['url'] ?? null)
                    || ($record['source_region'] ?? null) !== ($region['region'] ?? null)
                    || ($record['retrieved_at'] ?? null) !== ($region['retrievedAt'] ?? null)
                    || ($record['source_http_response_entity_sha256'] ?? null) !== ($region['httpResponseEntitySha256'] ?? null)
                    || ($record['source_filter_fragment_sha256'] ?? null) !== ($region['filterFragmentSha256'] ?? null)) {
                    throw new RuntimeException('A package observation has incorrect or non-stable region-qualified source identity/provenance.');
                }

                if ($captured[$id][$sourceId] !== $title) {
                    throw new RuntimeException('A package title differs from the exact HEIDA observation.');
                }
                $identity = $id.':'.$sourceId;
                if (isset($represented[$identity])) {
                    throw new RuntimeException("The HEIDA observation [{$identity}] appears more than once in the package.");
                }
                $represented[$identity] = true;
            }
        }

        foreach ($captured as $regionId => $options) {
            foreach ($options as $sourceId => $title) {
                if (! isset($represented[$regionId.':'.$sourceId])) {
                    throw new RuntimeException("The package omits a HEIDA option [{$regionId}:{$sourceId}].");
                }
            }
        }
    }

    /** @return array<string, string> */
    private function parseCapture(string $path): array
    {
        $html = file_get_contents($path);
        if (! is_string($html)) {
            throw new RuntimeException("Unable to read HEIDA program options from capture [{$path}].");
        }
        $matches = preg_match_all('~<label\b[^>]*>(.*?)</label>~s', $html, $labels);
        if ($matches === false) {
            throw new RuntimeException("Unable to parse HEIDA program options from capture [{$path}].");
        }

        $options = [];
        foreach ($labels[1] as $label) {
            if (! preg_match('~<input\b[^>]*\bvalue="([^"]+)"~s', $label, $idMatch)
                || ! preg_match('~<span\b[^>]*>(.*?)</span>~s', $label, $titleMatch)) {
                throw new RuntimeException("A captured HEIDA program option in [{$path}] is malformed.");
            }
            $id = html_entity_decode($idMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = trim(html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($id === '' || $title === '' || isset($options[$id])) {
                throw new RuntimeException("A captured HEIDA option in [{$path}] has an empty or repeated ID/title.");
            }
            $options[$id] = $title;
        }

        return $options;
    }

    /** @param list<array<string, mixed>> $records @param list<array<string, mixed>> $regions */
    private function validateRecords(array $records, array $regions): void
    {
        $regionById = [];
        foreach ($regions as $region) {
            $regionById[$region['regionId']] = $region;
        }
        $identities = [];
        foreach ($records as $record) {
            $regionId = $record['source_region_id'] ?? null;
            $programId = $record['source_program_id'] ?? null;
            $title = $record['title'] ?? null;
            $expectedNamespace = is_int($regionId) ? "heida.ched.gov.ph/hei-directory/{$regionId}#programs" : '';
            $expectedKey = is_int($regionId) && is_string($programId) ? "region-{$regionId}-program-{$programId}" : '';
            if (! is_int($regionId) || ! isset($regionById[$regionId]) || ! is_string($programId) || ! is_string($title)
                || ($record['source_namespace'] ?? null) !== $expectedNamespace || ($record['source_key'] ?? null) !== $expectedKey
                || ($record['category'] ?? null) !== 'previous_courses'
                || ! preg_match('/\ABachelor\s+(?:of|in)\b/i', $title)
                || ($record['qualification_level'] ?? null) !== 'bachelor'
                || ! array_key_exists('discipline_code', $record) || $record['discipline_code'] !== null
                || ($record['discipline_name'] ?? null) !== 'Unclassified'
                || ($record['source_url'] ?? null) !== $regionById[$regionId]['url']
                || ($record['source_filter_fragment_sha256'] ?? null) !== $regionById[$regionId]['filterFragmentSha256']
                || ($record['source_http_response_entity_sha256'] ?? null) !== $regionById[$regionId]['httpResponseEntitySha256']
                || ! is_array($record['classification_provenance'] ?? null)) {
                throw new RuntimeException('A bachelor record violates the explicit title qualification, exact source identity, or unclassified-discipline contract.');
            }
            $provenance = $record['classification_provenance'];
            $expectedProvenance = [
                'source_namespace' => $expectedNamespace,
                'source_key' => $expectedKey,
                'source_program_id' => $programId,
                'source_url' => $record['source_url'],
                'source_retrieved_at' => $record['retrieved_at'] ?? null,
                'source_http_response_entity_sha256' => $record['source_http_response_entity_sha256'],
                'source_filter_fragment_sha256' => $record['source_filter_fragment_sha256'],
                'source_edition' => 'HEIDA public All Programs filter; page publication date unavailable',
                'source_page_publication_date' => null,
            ];
            foreach ($expectedProvenance as $field => $value) {
                if (($provenance[$field] ?? null) !== $value) {
                    throw new RuntimeException("The source provenance field [{$field}] does not match its exact HEIDA observation.");
                }
            }
            $identity = $expectedNamespace."\0".$expectedKey;
            if (isset($identities[$identity])) {
                throw new RuntimeException('The source package repeats an exact observation identity.');
            }
            $identities[$identity] = true;
        }
    }

    /** @param list<array<string, mixed>> $exclusions */
    private function validateExclusions(array $exclusions): void
    {
        foreach ($exclusions as $record) {
            if (preg_match('/\ABachelor\s+(?:of|in)\b/i', (string) ($record['title'] ?? ''))
                || ($record['exclusion_reason'] ?? null) !== 'Title does not explicitly identify a Bachelor qualification; excluded rather than inferring degree level from subject/title fragments.') {
                throw new RuntimeException('A non-bachelor exclusion has an invalid degree-level disposition.');
            }
        }
    }

    /** @param list<array<string, mixed>> $records */
    private function validateCollisions(mixed $collisions, array $records): void
    {
        if (! is_array($collisions) || ! array_is_list($collisions)) {
            throw new RuntimeException('The HEIDA package must retain explicit same-title collision dispositions.');
        }
        $actual = [];
        foreach ($records as $record) {
            $actual[$record['title']][] = ['source_namespace' => $record['source_namespace'], 'source_key' => $record['source_key']];
        }
        $expected = array_filter($actual, static fn (array $observations): bool => count($observations) > 1);
        if (count($expected) !== count($collisions)) {
            throw new RuntimeException('The title collision manifest does not account for all repeated displayed titles.');
        }
        foreach ($collisions as $collision) {
            if (($collision['disposition'] ?? null) !== 'Same display title in distinct region/program observations is not an identity merge; exact namespace/key remains distinct.'
                || ($collision['observations'] ?? null) !== ($expected[$collision['title'] ?? ''] ?? null)) {
                throw new RuntimeException('A repeated title is merged or its exact source identity disposition is incomplete.');
            }
        }
    }


    private function isDate(string $value): bool
    {
        if (! preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    private function path(string $filename): string
    {
        return ($this->dataDirectory ?? database_path('data')).DIRECTORY_SEPARATOR.$filename;
    }

    /** @return array<string, mixed> */
    private function decode(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Required education source file is missing: {$path}");
        }
        $value = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($value)) {
            throw new RuntimeException("Education source file must contain a JSON object: {$path}");
        }

        return $value;
    }
}
