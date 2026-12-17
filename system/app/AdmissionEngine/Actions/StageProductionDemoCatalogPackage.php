<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\ApplyEducationCatalogImport;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class StageProductionDemoCatalogPackage
{
    public function __construct(
        private ProductionDemoSuccessorPackage $package,
        private ApplyEducationCatalogImport $catalogImport,
        private SetEducationCatalogLifecycle $setLifecycle,
        private CapabilityAuthorizer $authorizer,
        private RecordAuditEvent $audit,
    ) {}

    /** @param array<string,mixed> $untrustedPackage @return array<string,mixed> */
    public function preview(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $idempotencyKey,
    ): array {
        $package = $this->package->verify($untrustedPackage, $reviewedSourceDigest);
        $this->assertScope($package, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey);
        $this->authorizeCatalogActor($actor, (int) $institution->id);
        $includedIdentities = array_values(array_filter(
            $package['catalog_identities'],
            static fn (array $identity): bool => $identity['included'],
        ));
        foreach ($package['catalog_identities'] as $identity) {
            $this->assertSourceIdentityFitsTarget($identity);
            if (! $identity['included']) {
                $this->assertExcludedOnlyIdentity($identity);
            }
        }
        $importRows = array_map(fn (array $identity): array => $this->entryImportRow($identity), $includedIdentities);
        $importPayload = json_encode(['institution_id' => (int) $institution->id, 'rows' => $importRows], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (strlen($importPayload) > 1_048_576) {
            throw new RuntimeException('The exact target catalog package exceeds the existing audited catalog-import payload limit.');
        }
        $target = $this->inspectTarget($package, $institution);
        $plan = $this->plan($package, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey, $target['projection']);

        return [
            'status' => $target['status'],
            'plan_sha256' => $this->package->digest($plan),
            'source_package_sha256' => $package['package_sha256'],
            'target_database' => $targetDatabase,
            'target_database_identity_sha256' => $plan['target_database_identity_sha256'],
            'target_institution_code' => (string) $institution->code,
            'target_cycle_code' => (string) $cycle->code,
            'catalog_actor_id' => (int) $actor->id,
            'catalog_identity_count' => 576,
            'included_active_identity_count' => 573,
            'excluded_only_inactive_identity_count' => 3,
            'demo_label_count' => 8,
            'target_state' => $target['projection'],
            'database_writes' => 0,
        ];
    }

    /** @param array<string,mixed> $package @param array<string,mixed> $targetState @return array<string,mixed> */
    private function plan(
        array $package,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $idempotencyKey,
        array $targetState,
    ): array {
        return [
            'contract' => 'production-demo-catalog-stage-v1',
            'source_package_sha256' => $package['package_sha256'],
            'target_database' => $targetDatabase,
            'target_database_identity_sha256' => $this->package->currentDatabaseIdentityDigest(),
            'target_institution_id' => (int) $institution->id,
            'target_institution_code' => (string) $institution->code,
            'target_cycle_id' => (int) $cycle->id,
            'target_cycle_code' => (string) $cycle->code,
            'catalog_actor_id' => (int) $actor->id,
            'idempotency_key' => $idempotencyKey,
            'target_state' => $targetState,
        ];
    }

    /** @param array<string,mixed> $untrustedPackage @return array<string,mixed> */
    public function apply(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $idempotencyKey,
        string $confirmedPlanDigest,
    ): array {
        $package = $this->package->verify($untrustedPackage, $reviewedSourceDigest);
        $this->assertScope($package, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey);
        if (! preg_match('/\A[a-f0-9]{64}\z/D', $confirmedPlanDigest)) {
            throw new RuntimeException('A reviewed catalog staging plan SHA-256 is required.');
        }

        return DB::transaction(function () use ($package, $reviewedSourceDigest, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey, $confirmedPlanDigest): array {
            $lockedInstitution = Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $this->authorizeCatalogActor($actor, (int) $lockedInstitution->id);
            $review = $this->preview($package, $reviewedSourceDigest, $targetDatabase, $actor, $lockedInstitution, $cycle, $idempotencyKey);
            $reviewMatches = hash_equals((string) $review['plan_sha256'], $confirmedPlanDigest);
            if (! $reviewMatches && $review['status'] === 'already_staged'
                && $this->isCompletedStageReplay(
                    $package,
                    $targetDatabase,
                    $actor,
                    $lockedInstitution,
                    $cycle,
                    $idempotencyKey,
                    $confirmedPlanDigest,
                    $review,
                )) {
                return [...$review, 'status' => 'already_staged', 'database_writes' => 0];
            }
            if (! $reviewMatches) {
                throw new BenchmarkDraftConflict('production_demo_catalog_stage_plan_stale', 'The source package, target identity, catalog mapping, lifecycle, authorization, or target state changed after preview.');
            }
            if ($review['status'] !== 'ready') {
                throw new BenchmarkDraftConflict('production_demo_catalog_stage_collision', 'The target contains a partial, ambiguous, or changed catalog identity mapping.');
            }

            $includedIdentities = array_values(array_filter(
                $package['catalog_identities'],
                static fn (array $identity): bool => $identity['included'],
            ));
            $excludedOnlyIdentities = array_values(array_filter(
                $package['catalog_identities'],
                static fn (array $identity): bool => ! $identity['included'],
            ));
            $rows = array_map(fn (array $identity): array => $this->entryImportRow($identity), $includedIdentities);
            $boundKey = $this->boundIdempotencyKey($package['package_sha256'], (int) $lockedInstitution->id, $idempotencyKey, $confirmedPlanDigest);
            $entries = $this->catalogImport->handle([
                'idempotency_key' => $this->actionKey('entries', $package['package_sha256'], (int) $lockedInstitution->id, $boundKey),
                'rows' => $rows,
            ], $actor, $lockedInstitution);
            if (count($entries) !== 573) {
                throw new RuntimeException('The target catalog import did not create all 573 active source-qualified identities.');
            }
            $entryByTuple = [];
            foreach ($includedIdentities as $index => $identity) {
                $entry = $entries[$index] ?? null;
                if (! $entry instanceof EducationCatalogEntry || (int) $entry->institution_id !== (int) $lockedInstitution->id
                    || $entry->category !== $identity['pathway']) {
                    throw new RuntimeException('The catalog import returned an entry outside the exact target source identity.');
                }
                $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
                $entryByTuple[$tuple] = $entry;
            }
            $excludedOnlyEntryIds = [];
            $this->authorizeCatalogActor($actor, (int) $lockedInstitution->id);
            foreach ($excludedOnlyIdentities as $index => $identity) {
                $this->assertExcludedOnlyIdentity($identity);
                $entry = EducationCatalogEntry::query()->create([
                    'institution_id' => $lockedInstitution->id,
                    'category' => 'strands',
                    'name' => $identity['snapshot']['label'],
                    'acronym' => null,
                    'demo_label' => null,
                    'classification' => $identity['snapshot']['classification'] ?? null,
                    'aliases' => $identity['snapshot']['aliases'] ?? [],
                    'is_active' => false,
                    'version' => 1,
                    'updated_by_user_id' => $actor->id,
                ]);
                $tuple = 'strands'."\0".$identity['source_namespace']."\0".$identity['source_key'];
                $entryByTuple[$tuple] = $entry;
                $excludedOnlyEntryIds[] = (int) $entry->id;
                $this->recordExcludedOnlyEntryReceipt(
                    $entry,
                    $identity,
                    $actor,
                    $lockedInstitution,
                    $package['package_sha256'],
                    $boundKey,
                    $index,
                );
            }

            foreach ($package['catalog_identities'] as $identity) {
                $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
                $entry = $entryByTuple[$tuple] ?? null;
                if (! $entry instanceof EducationCatalogEntry) {
                    throw new RuntimeException('A reviewed source identity was omitted from target-local catalog staging.');
                }
                $crosswalk = $identity['snapshot']['crosswalk'];
                DB::table('education_catalog_source_crosswalks')->insert([
                    'institution_id' => $lockedInstitution->id,
                    'education_catalog_entry_id' => $entry->id,
                    'source_namespace' => $identity['source_namespace'],
                    'source_key' => $identity['source_key'],
                    'source_url' => $crosswalk['source_url'],
                    'source_as_of' => $crosswalk['source_as_of'],
                    'source_version' => $crosswalk['source_version'],
                    'source_category' => $crosswalk['source_category'],
                    'source_classification' => $crosswalk['source_classification'],
                    'source_status' => $crosswalk['source_status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach (['strands', 'previous_courses'] as $category) {
                $selected = [];
                $expectedVersions = [];
                foreach ($package['catalog_identities'] as $identity) {
                    if ($identity['pathway'] !== $category || ! $identity['included']) {
                        continue;
                    }
                    $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
                    $entry = $entryByTuple[$tuple];
                    $selected[] = (int) $entry->id;
                    $expectedVersions[(int) $entry->id] = (int) $entry->version;
                }
                if ($selected !== []) {
                    $this->setLifecycle->handle(
                        $actor,
                        $lockedInstitution,
                        $category,
                        $selected,
                        $expectedVersions,
                        true,
                        $this->actionKey('activate-'.$category, $package['package_sha256'], (int) $lockedInstitution->id, $boundKey),
                    );
                }
            }

            $this->audit->handle('admission_benchmark.production_demo.catalog_staged', [
                'source_package_sha256' => $package['package_sha256'],
                'staging_plan_sha256' => $confirmedPlanDigest,
                'idempotency_key' => $idempotencyKey,
                'target_database_identity_sha256' => $this->package->currentDatabaseIdentityDigest(),
                'target_institution_id' => (int) $lockedInstitution->id,
                'target_cycle_id' => (int) $cycle->id,
                'catalog_identity_count' => 576,
                'included_active_identity_count' => 573,
                'excluded_only_inactive_identity_count' => 3,
                'excluded_only_entry_ids' => $excludedOnlyEntryIds,
                'demo_label_count' => 8,
            ], (string) $actor->id);

            return [
                'status' => 'staged',
                'source_package_sha256' => $package['package_sha256'],
                'target_database' => $targetDatabase,
                'target_institution_code' => (string) $lockedInstitution->code,
                'target_cycle_code' => (string) $cycle->code,
                'catalog_entries_created' => 576,
                'source_crosswalks_created' => 576,
                'catalog_choices_activated' => 573,
                'excluded_only_entries_left_inactive' => 3,
            ];
        });
    }

    /** Bind sub-action receipts to the exact operator-reviewed plan. */
    private function boundIdempotencyKey(string $packageDigest, int $institutionId, string $idempotencyKey, string $planDigest): string
    {
        return $this->actionKey('stage', $packageDigest, $institutionId, $idempotencyKey.':'.$planDigest);
    }

    /** @param array<string,mixed> $package @param array<string,mixed> $review */
    private function isCompletedStageReplay(
        array $package,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $idempotencyKey,
        string $confirmedPlanDigest,
        array $review,
    ): bool {
        $initialTargetState = ['existing_identity_count' => 0, 'target_entry_ids' => []];
        $initialPlanDigest = $this->package->digest($this->plan(
            $package,
            $targetDatabase,
            $actor,
            $institution,
            $cycle,
            $idempotencyKey,
            $initialTargetState,
        ));
        if (! hash_equals($initialPlanDigest, $confirmedPlanDigest)) {
            return false;
        }

        $includedIdentities = array_values(array_filter(
            $package['catalog_identities'],
            static fn (array $identity): bool => $identity['included'],
        ));
        $rows = array_map(fn (array $identity): array => $this->entryImportRow($identity), $includedIdentities);
        $importPayload = json_encode(['institution_id' => (int) $institution->id, 'rows' => $rows], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $importKey = $this->actionKey(
            'entries',
            $package['package_sha256'],
            (int) $institution->id,
            $this->boundIdempotencyKey($package['package_sha256'], (int) $institution->id, $idempotencyKey, $confirmedPlanDigest),
        );
        $importReceipt = DB::table('education_catalog_import_receipts')
            ->where('institution_id', $institution->id)
            ->where('actor_user_id', $actor->id)
            ->where('idempotency_key', $importKey)
            ->first();
        if ($importReceipt === null || ! hash_equals((string) $importReceipt->request_hash, hash('sha256', $importPayload))) {
            return false;
        }

        $targetIdentities = $review['target_state']['target_identities'] ?? [];
        $targetByTuple = [];
        foreach ($targetIdentities as $targetIdentity) {
            $tuple = $targetIdentity['pathway']."\0".$targetIdentity['source_namespace']."\0".$targetIdentity['source_key'];
            $targetByTuple[$tuple] = $targetIdentity;
        }
        foreach ($package['catalog_identities'] as $identity) {
            $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
            $targetIdentity = $targetByTuple[$tuple] ?? null;
            $expectedVersion = $identity['included'] ? 2 : 1;
            if ($targetIdentity === null || (int) $targetIdentity['target_entry_version'] !== $expectedVersion) {
                return false;
            }
        }
        $importedSnapshots = json_decode((string) $importReceipt->result_snapshot, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($importedSnapshots) || ! array_is_list($importedSnapshots) || count($importedSnapshots) !== 573) {
            return false;
        }
        foreach ($includedIdentities as $index => $identity) {
            $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
            $targetIdentity = $targetByTuple[$tuple] ?? null;
            $imported = $importedSnapshots[$index] ?? null;
            if (! is_array($imported) || $targetIdentity === null
                || (int) ($imported['id'] ?? 0) !== (int) $targetIdentity['target_entry_id']
                || (int) ($imported['institution_id'] ?? 0) !== (int) $institution->id
                || ($imported['category'] ?? null) !== $identity['pathway']
                || (int) ($imported['version'] ?? 0) !== 1
                || (bool) ($imported['is_active'] ?? true)) {
                return false;
            }
        }
        foreach (['strands', 'previous_courses'] as $category) {
            $selectedIds = [];
            foreach ($includedIdentities as $identity) {
                if ($identity['pathway'] !== $category) {
                    continue;
                }
                $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
                $targetIdentity = $targetByTuple[$tuple] ?? null;
                if ($targetIdentity === null) {
                    return false;
                }
                $selectedIds[] = (int) $targetIdentity['target_entry_id'];
            }
            sort($selectedIds, SORT_NUMERIC);
            $selected = array_map(static fn (int $id): array => ['id' => $id, 'expected_version' => 1], $selectedIds);
            $lifecycleHash = hash('sha256', json_encode([
                'institution_id' => (int) $institution->id,
                'category' => $category,
                'selected' => $selected,
                'active' => true,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $lifecycleKey = $this->actionKey(
                'activate-'.$category,
                $package['package_sha256'],
                (int) $institution->id,
                $this->boundIdempotencyKey($package['package_sha256'], (int) $institution->id, $idempotencyKey, $confirmedPlanDigest),
            );
            $lifecycleReceipt = DB::table('education_catalog_lifecycle_receipts')
                ->where('institution_id', $institution->id)
                ->where('actor_user_id', $actor->id)
                ->where('idempotency_key', $lifecycleKey)
                ->first();
            if ($selectedIds === [] || $lifecycleReceipt === null
                || ! hash_equals((string) $lifecycleReceipt->request_hash, $lifecycleHash)) {
                return false;
            }
        }

        $excludedOnlyIdentities = array_values(array_filter(
            $package['catalog_identities'],
            static fn (array $identity): bool => ! $identity['included'],
        ));
        foreach ($excludedOnlyIdentities as $index => $identity) {
            $tuple = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
            $targetIdentity = $targetByTuple[$tuple] ?? null;
            if ($targetIdentity === null) {
                return false;
            }
            $receiptKey = $this->excludedOnlyReceiptKey(
                $this->boundIdempotencyKey($package['package_sha256'], (int) $institution->id, $idempotencyKey, $confirmedPlanDigest),
                $index,
            );
            $requestHash = $this->excludedOnlyRequestHash($package['package_sha256'], (int) $institution->id, $identity, (int) $targetIdentity['target_entry_id']);
            $entryReceipt = DB::table('education_catalog_command_receipts')
                ->where('institution_id', $institution->id)
                ->where('actor_user_id', $actor->id)
                ->where('idempotency_key', $receiptKey)
                ->where('education_catalog_entry_id', $targetIdentity['target_entry_id'])
                ->where('entry_version', 1)
                ->first();
            if ($entryReceipt === null || ! hash_equals((string) $entryReceipt->request_hash, $requestHash)) {
                return false;
            }
        }

        return DB::table('audit_events')->where('event_type', 'admission_benchmark.production_demo.catalog_staged')
            ->where('actor', (string) $actor->id)
            ->where('payload->source_package_sha256', $package['package_sha256'])
            ->where('payload->staging_plan_sha256', $confirmedPlanDigest)
            ->where('payload->idempotency_key', $idempotencyKey)
            ->where('payload->target_institution_id', (int) $institution->id)
            ->where('payload->target_cycle_id', (int) $cycle->id)
            ->where('payload->target_database_identity_sha256', $this->package->currentDatabaseIdentityDigest())
            ->count() === 1;
    }

    /** @param array<string,mixed> $package */
    private function assertScope(array $package, string $targetDatabase, User $actor, Institution $institution, AcademicCycle $cycle, string $idempotencyKey): void
    {
        if (($targetDatabase !== ProductionDemoSuccessorPackage::TARGET_DATABASE && ! app()->environment('testing'))
            || DB::connection()->getDatabaseName() !== $targetDatabase
            || $package['source']['database'] === $targetDatabase
            || hash_equals((string) $package['source']['database_identity_sha256'], $this->package->currentDatabaseIdentityDigest())
            || (int) $cycle->institution_id !== (int) $institution->id
            || (int) $actor->actorScope()->institutionId !== (int) $institution->id
            || trim($idempotencyKey) === '' || mb_strlen(trim($idempotencyKey)) > 128) {
            throw new AuthorizationException('The exact distinct target database, institution, cycle, actor scope, and catalog staging key are required.');
        }
    }

    private function authorizeCatalogActor(User $actor, int $institutionId): void
    {
        if (! $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => $institutionId,
        ])->allowed) {
            throw new AuthorizationException('Current institution-scoped education catalog authority is required.');
        }
    }

    /** @param array<string,mixed> $package @return array{status:string,projection:array<string,mixed>} */
    private function inspectTarget(array $package, Institution $institution): array
    {
        $identities = $package['catalog_identities'];
        $namespaces = array_values(array_unique(array_column($identities, 'source_namespace')));
        $sourceKeys = array_values(array_unique(array_column($identities, 'source_key')));
        $crosswalkRows = DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
            ->whereIn('source_namespace', $namespaces)->whereIn('source_key', $sourceKeys)
            ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id')->get();
        if ($crosswalkRows->isEmpty()) {
            $expectedLabels = [];
            foreach ($identities as $identity) {
                $expectedLabels[$identity['pathway']."\0".$identity['snapshot']['label']] = true;
            }
            $unlinkedNameMatches = EducationCatalogEntry::query()->where('institution_id', $institution->id)
                ->whereIn('category', array_values(array_unique(array_column($identities, 'pathway'))))
                ->whereIn('name', array_values(array_unique(array_column(array_column($identities, 'snapshot'), 'label'))))
                ->orderBy('id')->get(['id', 'category', 'name'])
                ->filter(static fn (EducationCatalogEntry $entry): bool => isset($expectedLabels[$entry->category."\0".$entry->name]));
            if ($unlinkedNameMatches->isNotEmpty()) {
                return ['status' => 'collision', 'projection' => [
                    'existing_identity_count' => 0,
                    'reason' => 'unlinked-target-name-collision',
                    'target_entry_ids' => $unlinkedNameMatches->modelKeys(),
                ]];
            }

            return ['status' => 'ready', 'projection' => ['existing_identity_count' => 0, 'target_entry_ids' => []]];
        }
        $rowsByTuple = [];
        $entryIds = [];
        foreach ($crosswalkRows as $row) {
            $tuple = $row->source_namespace."\0".$row->source_key;
            $rowsByTuple[$tuple][] = $row;
            $entryIds[(int) $row->education_catalog_entry_id] = true;
        }
        $entries = EducationCatalogEntry::query()->where('institution_id', $institution->id)
            ->whereIn('id', array_keys($entryIds))->get()->keyBy(static fn (EducationCatalogEntry $entry): int => (int) $entry->id);
        $projection = [];
        foreach ($identities as $identity) {
            $matches = $rowsByTuple[$identity['source_namespace']."\0".$identity['source_key']] ?? [];
            if (count($matches) !== 1) {
                return ['status' => 'collision', 'projection' => ['existing_identity_count' => $crosswalkRows->count(), 'reason' => 'partial-or-ambiguous-crosswalk']];
            }
            $crosswalk = $matches[0];
            $entry = $entries->get((int) $crosswalk->education_catalog_entry_id);
            $source = $identity['snapshot'];
            $expectedAcronym = $identity['demo_label'] === null ? ($source['acronym'] ?? null) : null;
            if ($entry === null || $entry->category !== $identity['pathway'] || $entry->name !== $source['label']
                || $entry->acronym !== $expectedAcronym || ($entry->demo_label ?? null) !== $identity['demo_label']
                || ($identity['pathway'] === 'strands' && $entry->classification !== ($source['classification'] ?? null))
                || $entry->aliases !== ($source['aliases'] ?? [])
                || (bool) $entry->is_active !== $identity['source_is_active']
                || ($identity['pathway'] === 'previous_courses' && $entry->qualification_level !== 'bachelor')
                || (int) $crosswalk->education_catalog_entry_id !== (int) $entry->id
                || $crosswalk->source_url !== ($source['crosswalk']['source_url'] ?? null)
                || $crosswalk->source_as_of !== ($source['crosswalk']['source_as_of'] ?? null)
                || $crosswalk->source_version !== ($source['crosswalk']['source_version'] ?? null)
                || $crosswalk->source_category !== ($source['crosswalk']['source_category'] ?? null)
                || $crosswalk->source_classification !== ($source['crosswalk']['source_classification'] ?? null)
                || $crosswalk->source_status !== ($source['crosswalk']['source_status'] ?? null)) {
                return ['status' => 'collision', 'projection' => ['existing_identity_count' => $crosswalkRows->count(), 'reason' => 'target-entry-or-crosswalk-changed']];
            }
            $projection[] = [
                'pathway' => $identity['pathway'],
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
                'target_entry_id' => (int) $entry->id,
                'target_entry_version' => (int) $entry->version,
                'is_active' => (bool) $entry->is_active,
                'demo_label' => $entry->demo_label,
            ];
        }
        if (count($projection) !== 576 || $crosswalkRows->count() !== 576) {
            return ['status' => 'collision', 'projection' => ['existing_identity_count' => $crosswalkRows->count(), 'reason' => 'target-identity-set-incomplete']];
        }

        return ['status' => 'already_staged', 'projection' => ['existing_identity_count' => 576, 'target_identities' => $projection]];
    }

    /** @param array<string,mixed> $identity @return array<string,mixed> */
    private function entryImportRow(array $identity): array
    {
        $this->assertSourceIdentityFitsTarget($identity);
        $snapshot = $identity['snapshot'];
        $row = [
            'category' => $identity['pathway'],
            'name' => $snapshot['label'],
            'aliases' => $snapshot['aliases'] ?? [],
            'expected_version' => 0,
        ];
        if ($identity['pathway'] === 'strands') {
            $row['acronym'] = $identity['demo_label'] === null ? ($snapshot['acronym'] ?? null) : null;
            $row['demo_label'] = $identity['demo_label'];
            $row['classification'] = $snapshot['classification'] ?? null;
        } else {
            $row['acronym'] = $snapshot['acronym'] ?? null;
            $row['qualification_level'] = 'bachelor';
            $row['discipline_code'] = null;
            $row['discipline_name'] = null;
        }

        return $row;
    }

    /** @param array<string,mixed> $identity */
    private function assertSourceIdentityFitsTarget(array $identity): void
    {
        $snapshot = $identity['snapshot'];
        $crosswalk = $snapshot['crosswalk'] ?? null;
        $aliases = $snapshot['aliases'] ?? [];
        if (! is_array($crosswalk) || mb_strlen($identity['source_namespace']) > 120
            || mb_strlen($identity['source_key']) > 191 || ! is_string($snapshot['label'] ?? null)
            || $snapshot['label'] === '' || mb_strlen($snapshot['label']) > 255
            || ! is_array($aliases) || count($aliases) > 50) {
            throw new RuntimeException('A source catalog identity exceeds target entry or crosswalk constraints.');
        }
        foreach ($aliases as $alias) {
            if (! is_string($alias) || trim($alias) === '' || mb_strlen(trim($alias)) > 255) {
                throw new RuntimeException('A source catalog alias exceeds target entry constraints.');
            }
        }
        foreach (['source_url', 'source_as_of', 'source_version', 'source_category', 'source_classification', 'source_status'] as $field) {
            $value = $crosswalk[$field] ?? null;
            $limit = match ($field) {
                'source_as_of', 'source_version' => 255,
                'source_category', 'source_classification', 'source_status' => 64,
                default => null,
            };
            if ($value !== null && (! is_string($value) || ($limit !== null && mb_strlen($value) > $limit))) {
                throw new RuntimeException('A source crosswalk snapshot exceeds target field constraints.');
            }
        }
    }

    /** @param array<string,mixed> $identity */
    private function assertExcludedOnlyIdentity(array $identity): void
    {
        $snapshot = $identity['snapshot'];
        if ($identity['pathway'] !== 'strands'
            || $identity['source_namespace'] !== 'application-suggestions.json#shs'
            || ! in_array($identity['source_key'], ProductionDemoSuccessorPackage::EXCLUDED_ONLY_IDENTITIES, true)
            || $identity['included'] !== false || $identity['source_is_active'] !== false
            || ! array_key_exists('acronym', $snapshot) || $snapshot['acronym'] !== null
            || ($snapshot['demo_label'] ?? null) !== null
            || $identity['demo_label'] !== null || $identity['demo_label_provenance'] !== null
            || ! in_array($snapshot['classification'] ?? null, [null, 'current', 'legacy'], true)) {
            throw new RuntimeException('Only the exact three excluded-only inactive SHS identities may retain a null acronym without inventing a demo label.');
        }
    }

    private function excludedOnlyReceiptKey(string $boundKey, int $rowIndex): string
    {
        return '__education_import_child__:'.hash('sha256', $boundKey."\0excluded-only\0".$rowIndex);
    }

    /** @param array<string,mixed> $identity */
    private function excludedOnlyRequestHash(string $packageDigest, int $institutionId, array $identity, int $entryId): string
    {
        return $this->package->digest([
            'contract' => 'production-demo-excluded-only-entry-v1',
            'source_package_sha256' => $packageDigest,
            'institution_id' => $institutionId,
            'entry_id' => $entryId,
            'source_identity' => [
                'pathway' => $identity['pathway'],
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
            ],
            'source_snapshot' => $identity['snapshot'],
            'target_entry' => [
                'category' => 'strands',
                'name' => $identity['snapshot']['label'],
                'acronym' => null,
                'demo_label' => null,
                'classification' => $identity['snapshot']['classification'] ?? null,
                'aliases' => $identity['snapshot']['aliases'] ?? [],
                'is_active' => false,
                'version' => 1,
            ],
        ]);
    }

    /** @param array<string,mixed> $identity */
    private function recordExcludedOnlyEntryReceipt(
        EducationCatalogEntry $entry,
        array $identity,
        User $actor,
        Institution $institution,
        string $packageDigest,
        string $boundKey,
        int $rowIndex,
    ): void {
        $requestHash = $this->excludedOnlyRequestHash($packageDigest, (int) $institution->id, $identity, (int) $entry->id);
        $after = $entry->only([
            'category', 'name', 'acronym', 'demo_label', 'classification', 'aliases', 'is_active', 'version',
        ]);
        $this->audit->handle('setup.education_catalog_entry_saved', [
            'institution_id' => (int) $institution->id,
            'entry_id' => (int) $entry->id,
            'category' => 'strands',
            'version' => 1,
            'before' => null,
            'after' => $after,
            'payload_hash' => $requestHash,
        ], (string) $actor->id);

        DB::table('education_catalog_command_receipts')->insert([
            'institution_id' => $institution->id,
            'actor_user_id' => $actor->id,
            'idempotency_key' => $this->excludedOnlyReceiptKey($boundKey, $rowIndex),
            'request_hash' => $requestHash,
            'education_catalog_entry_id' => $entry->id,
            'entry_version' => 1,
            'result_snapshot' => json_encode($entry->getAttributes(), JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    private function actionKey(string $action, string $packageDigest, int $institutionId, string $idempotencyKey): string
    {
        return 'production-demo-catalog-'.$action.':'.hash('sha256', implode("\0", [$packageDigest, (string) $institutionId, $idempotencyKey]));
    }
}
