<?php

namespace App\AdmissionEngine\Support;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\Models\Foundation\EducationCatalogEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

final readonly class BenchmarkSuccessorSourceFingerprint
{
    /**
     * Revalidate many published proposal lists from one fresh source-row snapshot.
     *
     * @param  array<string,list<array<string,mixed>>>  $proposalLists
     * @return array<string,string>
     */
    public function digests(int $institutionId, array $proposalLists): array
    {
        if ($institutionId < 1) {
            throw new InvalidArgumentException('Source fingerprints require an institution.');
        }

        $identitiesByList = [];
        $identities = [];
        $seenByList = [];
        $namespaces = [];
        $sourceKeys = [];
        foreach ($proposalLists as $listKey => $proposals) {
            if (! is_string($listKey) || ! is_array($proposals) || ! array_is_list($proposals)) {
                throw new InvalidArgumentException('Source fingerprint batches require named proposal lists.');
            }
            foreach ($proposals as $proposal) {
                $pathway = $proposal['pathway'] ?? null;
                $namespace = $proposal['source_namespace'] ?? null;
                $sourceKey = $proposal['source_key'] ?? null;
                if (! in_array($pathway, ['new', 'transferee'], true)
                    || ! is_string($namespace) || $namespace === ''
                    || ! is_string($sourceKey) || $sourceKey === '') {
                    throw new InvalidArgumentException('A source fingerprint proposal has an invalid exact identity.');
                }
                $identity = $pathway."\0".$namespace."\0".$sourceKey;
                if (isset($seenByList[$listKey][$identity])) {
                    throw new BenchmarkDraftConflict('duplicate_relationship_identity', 'A source relationship tuple is duplicated.');
                }
                $seenByList[$listKey][$identity] = true;
                $identityProposal = [
                    'pathway' => $pathway,
                    'source_namespace' => $namespace,
                    'source_key' => $sourceKey,
                ];
                $identitiesByList[$listKey][$identity] = $identityProposal;
                $identities[$identity] = $identityProposal;
                $namespaces[$namespace] = true;
                $sourceKeys[$sourceKey] = true;
            }
            $identitiesByList[$listKey] ??= [];
        }

        $keysByCrosswalkTuple = [];
        $fallbackIdentities = [];
        foreach ($identities as $identity => $proposal) {
            if ($proposal['source_namespace'] === 'education-catalog-entry') {
                $fallbackIdentities[$identity] = $proposal;
            }
            $tuple = $proposal['source_namespace']."\0".$proposal['source_key'];
            $keysByCrosswalkTuple[$tuple][] = $identity;
        }

        $crosswalkRows = $identities === []
            ? collect()
            : DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institutionId)
                ->whereIn('source_namespace', array_keys($namespaces))
                ->whereIn('source_key', array_keys($sourceKeys))
                ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id')
                ->get(['id', 'institution_id', 'education_catalog_entry_id', 'source_namespace', 'source_key', 'source_version', 'source_status']);
        $crosswalksByIdentity = [];
        $entryIds = [];
        foreach ($crosswalkRows as $crosswalk) {
            $tuple = $crosswalk->source_namespace."\0".$crosswalk->source_key;
            foreach ($keysByCrosswalkTuple[$tuple] ?? [] as $identity) {
                $crosswalksByIdentity[$identity][] = $crosswalk;
                $entryIds[(int) $crosswalk->education_catalog_entry_id] = true;
            }
        }

        $fallbackEntryIds = [];
        foreach ($fallbackIdentities as $identity => $proposal) {
            if (! ctype_digit($proposal['source_key']) || (int) $proposal['source_key'] < 1
                || ($crosswalksByIdentity[$identity] ?? []) !== []) {
                throw new BenchmarkDraftConflict('source_identity_unavailable', 'A fallback catalog identity changed or is ambiguous.');
            }
            $fallbackEntryIds[(int) $proposal['source_key']] = true;
            $entryIds[(int) $proposal['source_key']] = true;
        }
        foreach ($identities as $identity => $proposal) {
            if ($proposal['source_namespace'] !== 'education-catalog-entry'
                && count($crosswalksByIdentity[$identity] ?? []) !== 1) {
                throw new BenchmarkDraftConflict('source_identity_unavailable', 'A source identity is missing or ambiguous in the current institution crosswalk.');
            }
        }

        $entryRows = $entryIds === []
            ? collect()
            : DB::table((new EducationCatalogEntry)->getTable())
                ->where('institution_id', $institutionId)->whereIn('id', array_keys($entryIds))->orderBy('id')
                ->get(['id', 'institution_id', 'category', 'version', 'qualification_level', 'demo_label']);
        $fallbackCrosswalkRows = $fallbackEntryIds === []
            ? collect()
            : DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institutionId)
                ->whereIn('education_catalog_entry_id', array_keys($fallbackEntryIds))
                ->orderBy('education_catalog_entry_id')->orderBy('source_namespace')->orderBy('source_key')
                ->get(['id', 'institution_id', 'education_catalog_entry_id', 'source_namespace', 'source_key']);
        if ($fallbackCrosswalkRows->isNotEmpty()) {
            throw new BenchmarkDraftConflict('source_identity_changed', 'A fallback catalog identity gained a source crosswalk after review.');
        }

        $cacheKey = hash('sha256', json_encode([
            'institution_id' => $institutionId,
            'lists' => $identitiesByList,
            'crosswalks' => $crosswalkRows->map(static fn (object $row): array => (array) $row)->all(),
            'entries' => $entryRows->map(static fn (object $row): array => (array) $row)->all(),
            'fallback_crosswalks' => $fallbackCrosswalkRows->map(static fn (object $row): array => (array) $row)->all(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $requestCache = once(static fn (): \stdClass => new \stdClass);
        $requestCache->sourceFingerprints ??= [];
        if (isset($requestCache->sourceFingerprints[$cacheKey])) {
            return $requestCache->sourceFingerprints[$cacheKey];
        }

        $entries = $entryRows->keyBy(static fn (object $entry): int => (int) $entry->id);
        $digests = [];
        foreach ($identitiesByList as $listKey => $listIdentities) {
            $fingerprints = [];
            foreach ($listIdentities as $identity => $proposal) {
                $crosswalk = $crosswalksByIdentity[$identity][0] ?? null;
                $entryId = $crosswalk === null ? (int) $proposal['source_key'] : (int) $crosswalk->education_catalog_entry_id;
                $entry = $entries->get($entryId);
                $expectedCategory = $proposal['pathway'] === 'new' ? 'strands' : 'previous_courses';
                if ($entry === null || (int) $entry->institution_id !== $institutionId
                    || $entry->category !== $expectedCategory
                    || ($proposal['pathway'] === 'transferee' && $entry->qualification_level !== 'bachelor')) {
                    throw new BenchmarkDraftConflict('source_identity_changed', 'A source identity no longer resolves to its institution and pathway category.');
                }
                $fingerprints[] = [
                    ...$proposal,
                    'education_catalog_entry_id' => $entryId,
                    'catalog_category' => (string) $entry->category,
                    'catalog_version' => (int) $entry->version,
                    'crosswalk_source_version' => $crosswalk?->source_version === null ? null : (string) $crosswalk->source_version,
                    'crosswalk_source_status' => $crosswalk?->source_status === null ? null : (string) $crosswalk->source_status,
                    ...($entry->demo_label === null ? [] : ['demo_label' => (string) $entry->demo_label]),
                ];
            }
            usort($fingerprints, static fn (array $left, array $right): int => [
                $left['pathway'], $left['source_namespace'], $left['source_key'],
            ] <=> [
                $right['pathway'], $right['source_namespace'], $right['source_key'],
            ]);
            $digests[$listKey] = hash('sha256', json_encode($fingerprints, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
        }

        if (count($requestCache->sourceFingerprints) >= 64) {
            array_shift($requestCache->sourceFingerprints);
        }
        $requestCache->sourceFingerprints[$cacheKey] = $digests;

        return $digests;
    }

    /**
     * @param  list<array<string,mixed>>  $proposals
     */
    public function digest(int $institutionId, array $proposals, bool $lockForUpdate = false): string
    {
        if ($institutionId < 1 || ! array_is_list($proposals)) {
            throw new InvalidArgumentException('Source fingerprints require an institution and a proposal list.');
        }
        if ($lockForUpdate && DB::transactionLevel() === 0) {
            throw new LogicException('Locked source fingerprints require an open transaction.');
        }

        $identities = [];
        $seen = [];
        $namespaces = [];
        $sourceKeys = [];
        foreach ($proposals as $proposal) {
            $pathway = $proposal['pathway'] ?? null;
            $namespace = $proposal['source_namespace'] ?? null;
            $sourceKey = $proposal['source_key'] ?? null;
            if (! in_array($pathway, ['new', 'transferee'], true)
                || ! is_string($namespace) || $namespace === ''
                || ! is_string($sourceKey) || $sourceKey === '') {
                throw new InvalidArgumentException('A source fingerprint proposal has an invalid exact identity.');
            }
            $identity = $pathway."\0".$namespace."\0".$sourceKey;
            if (isset($seen[$identity])) {
                throw new BenchmarkDraftConflict('duplicate_relationship_identity', 'A source relationship tuple is duplicated.');
            }
            $seen[$identity] = true;
            $identities[$identity] = [
                'pathway' => $pathway,
                'source_namespace' => $namespace,
                'source_key' => $sourceKey,
            ];
            $namespaces[$namespace] = true;
            $sourceKeys[$sourceKey] = true;
        }

        $identityKeysByCrosswalkTuple = [];
        $crosswalkIdentities = [];
        foreach ($identities as $identity => $proposal) {
            if ($proposal['source_namespace'] !== 'education-catalog-entry') {
                $crosswalkIdentities[$identity] = true;
            }
            $tuple = $proposal['source_namespace']."\0".$proposal['source_key'];
            $identityKeysByCrosswalkTuple[$tuple][] = $identity;
        }
        $crosswalkRows = [];
        if ($identities !== []) {
            $query = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institutionId)
                ->whereIn('source_namespace', array_keys($namespaces))
                ->whereIn('source_key', array_keys($sourceKeys))
                ->orderBy('source_namespace')
                ->orderBy('source_key')
                ->orderBy('education_catalog_entry_id');
            $crosswalkRows = $query->get([
                'institution_id',
                'education_catalog_entry_id',
                'source_namespace',
                'source_key',
                'source_version',
                'source_status',
            ]);
        }

        $crosswalksByIdentity = [];
        $entryIds = [];
        foreach ($crosswalkRows as $crosswalk) {
            $tuple = $crosswalk->source_namespace."\0".$crosswalk->source_key;
            foreach ($identityKeysByCrosswalkTuple[$tuple] ?? [] as $identity) {
                $crosswalksByIdentity[$identity][] = $crosswalk;
                $entryIds[(int) $crosswalk->education_catalog_entry_id] = true;
            }
        }
        $fallbackEntryIds = [];
        foreach ($identities as $identity => $proposal) {
            if ($proposal['source_namespace'] === 'education-catalog-entry') {
                if (! ctype_digit($proposal['source_key']) || (int) $proposal['source_key'] < 1
                    || ($crosswalksByIdentity[$identity] ?? []) !== []) {
                    throw new BenchmarkDraftConflict('source_identity_unavailable', 'A fallback catalog identity changed or is ambiguous.');
                }
                $fallbackEntryIds[(int) $proposal['source_key']] = true;
                $entryIds[(int) $proposal['source_key']] = true;
            } elseif (count($crosswalksByIdentity[$identity] ?? []) !== 1) {
                throw new BenchmarkDraftConflict('source_identity_unavailable', 'A source identity is missing or ambiguous in the current institution crosswalk.');
            }
        }

        $entryQuery = DB::table((new EducationCatalogEntry)->getTable())
            ->where('institution_id', $institutionId)
            ->whereIn('id', array_keys($entryIds))
            ->orderBy('id');
        if ($lockForUpdate) {
            $entryQuery->lockForUpdate();
        }
        $entries = $entryQuery->get(['id', 'institution_id', 'category', 'version', 'qualification_level', 'demo_label'])
            ->keyBy(static fn (object $entry): int => (int) $entry->id);

        $effectiveCrosswalks = $crosswalksByIdentity;
        if ($lockForUpdate && $crosswalkIdentities !== []) {
            $identityParts = array_values(array_intersect_key($identities, $crosswalkIdentities));
            $lockedRows = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institutionId)
                ->whereIn('source_namespace', array_values(array_unique(array_column($identityParts, 'source_namespace'))))
                ->whereIn('source_key', array_values(array_unique(array_column($identityParts, 'source_key'))))
                ->orderBy('education_catalog_entry_id')->orderBy('id')
                ->lockForUpdate()->get([
                    'institution_id', 'education_catalog_entry_id', 'source_namespace', 'source_key',
                    'source_version', 'source_status',
                ]);
            $effectiveCrosswalks = [];
            foreach ($lockedRows as $crosswalk) {
                $tuple = $crosswalk->source_namespace."\0".$crosswalk->source_key;
                foreach ($identityKeysByCrosswalkTuple[$tuple] ?? [] as $identity) {
                    $effectiveCrosswalks[$identity][] = $crosswalk;
                }
            }
            foreach ($crosswalkIdentities as $identity => $_) {
                $lockedIdentityRows = $effectiveCrosswalks[$identity] ?? [];
                $previousIdentityRows = $crosswalksByIdentity[$identity] ?? [];
                if (count($lockedIdentityRows) !== 1 || count($previousIdentityRows) !== 1
                    || (int) $lockedIdentityRows[0]->education_catalog_entry_id !== (int) $previousIdentityRows[0]->education_catalog_entry_id) {
                    throw new BenchmarkDraftConflict('source_identity_changed', 'A source crosswalk changed while the publisher acquired its catalog locks.');
                }
            }
        }
        if ($fallbackEntryIds !== []) {
            $fallbackCrosswalkQuery = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institutionId)
                ->whereIn('education_catalog_entry_id', array_keys($fallbackEntryIds))
                ->orderBy('education_catalog_entry_id')->orderBy('source_namespace')->orderBy('source_key');
            if ($lockForUpdate) {
                $fallbackCrosswalkQuery->lockForUpdate();
            }
            if ($fallbackCrosswalkQuery->get(['id'])->isNotEmpty()) {
                throw new BenchmarkDraftConflict('source_identity_changed', 'A fallback catalog identity gained a source crosswalk after review.');
            }
        }

        $fingerprints = [];
        foreach ($identities as $identity => $proposal) {
            $crosswalk = $effectiveCrosswalks[$identity][0] ?? null;
            $entryId = $crosswalk === null
                ? (int) $proposal['source_key']
                : (int) $crosswalk->education_catalog_entry_id;
            $entry = $entries->get($entryId);
            $expectedCategory = $proposal['pathway'] === 'new' ? 'strands' : 'previous_courses';
            if ($entry === null || (int) $entry->institution_id !== $institutionId
                || $entry->category !== $expectedCategory
                || ($proposal['pathway'] === 'transferee' && $entry->qualification_level !== 'bachelor')) {
                throw new BenchmarkDraftConflict('source_identity_changed', 'A source identity no longer resolves to its institution and pathway category.');
            }

            $fingerprints[] = [
                ...$proposal,
                'education_catalog_entry_id' => $entryId,
                'catalog_category' => (string) $entry->category,
                'catalog_version' => (int) $entry->version,
                'crosswalk_source_version' => $crosswalk?->source_version === null ? null : (string) $crosswalk->source_version,
                'crosswalk_source_status' => $crosswalk?->source_status === null ? null : (string) $crosswalk->source_status,
                ...($entry->demo_label === null ? [] : ['demo_label' => (string) $entry->demo_label]),
            ];
        }
        usort($fingerprints, static fn (array $left, array $right): int => [
            $left['pathway'], $left['source_namespace'], $left['source_key'],
        ] <=> [
            $right['pathway'], $right['source_namespace'], $right['source_key'],
        ]);

        return hash('sha256', json_encode($fingerprints, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }
}
