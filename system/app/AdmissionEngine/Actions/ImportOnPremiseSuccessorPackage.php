<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\ProductionDemoProfileEquivalence;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Admission\ProductionDemoBenchmarkOrigin;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final readonly class ImportOnPremiseSuccessorPackage
{
    public const TARGET_DATABASE = 'document_submission_demo';

    private const PROFILE_SETTINGS = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];

    public function __construct(
        private ProductionDemoSuccessorPackage $packageContract,
        private GovernanceAuthorizer $authorization,
        private BenchmarkSuccessorDraftProtocol $draftProtocol,
        private BenchmarkSuccessorSourceFingerprint $sourceFingerprint,
        private SaveBenchmarkSuccessorDraft $saveDraft,
        private PreviewSyntheticBenchmarkProfiles $profilePreview,
        private PublishInitialSuccessorBenchmarkSet $publish,
        private ActivateAdmissionBenchmarkSet $activate,
        private RecordAuditEvent $audit,
        private StaffAuthorityFence $authorityFence,
    ) {}

    /**
     * @param  array<string,mixed>  $untrustedPackage
     * @param  array{connection:string,database:string,configured_host:string,server_address:string,server_port:string,database_user:string}  $targetPins
     * @return array<string,mixed>
     */
    public function preview(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        array $targetPins,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $reason,
        string $idempotencyKey,
    ): array {
        $package = $this->packageContract->verify($untrustedPackage, $reviewedSourceDigest);

        return $this->inspect($package, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey)['preview'];
    }

    /**
     * @param  array<string,mixed>  $untrustedPackage
     * @param  array{connection:string,database:string,configured_host:string,server_address:string,server_port:string,database_user:string}  $targetPins
     * @return array<string,mixed>
     */
    public function import(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        array $targetPins,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $reason,
        string $idempotencyKey,
        string $confirmedPlanDigest,
    ): array {
        $package = $this->packageContract->verify($untrustedPackage, $reviewedSourceDigest);
        $review = $this->inspect($package, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey);
        $this->assertConfirmedPlan($review['preview'], $confirmedPlanDigest);

        $pins = [];
        $targetRevisions = [];
        foreach ($review['programs'] as $code => $program) {
            $baseline = $review['baseline_heads'][$code];
            $this->assertExcludedBaselineRowsPreserved($baseline, $package['programs'][$code]['content'], $code, $review['mappings']);
            $pendingIdentities = $this->pendingIdentitySelections($review['mappings'], $baseline, (int) $institution->id);
            $relationshipSelections = $this->relationshipSelections($package['programs'][$code]['content'], $review['mappings']);
            $reasonForDraft = 'Founder-reviewed on-prem CMI package '.$package['package_sha256'];
            $targetRevision = $this->savePackageProfiles(
                $package,
                $code,
                $actor,
                $program,
                $cycle,
                $baseline,
                $idempotencyKey,
                $reasonForDraft,
                $pendingIdentities,
                $relationshipSelections,
            );
            $this->assertTargetRevision($targetRevision, $package['programs'][$code], $review['mappings']);
            $targetFingerprint = $review['target_source_fingerprints'][$code];
            $pins[(string) $program->id] = [
                'revision_identity' => (string) $targetRevision->revision_identity,
                'content_sha256' => (string) $targetRevision->content_sha256,
                'source_sha256' => $targetFingerprint,
            ];
            $targetRevisions[$code] = [
                'program' => $program,
                'revision' => $targetRevision,
                'source_fingerprint_sha256' => $targetFingerprint,
            ];
        }

        $published = DB::transaction(function () use ($package, $review, $actor, $institution, $cycle, $reason, $idempotencyKey, $confirmedPlanDigest, $pins, $targetRevisions): AdmissionBenchmarkSet {
            Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $lockedMappings = $this->resolveCatalogMappings($package, $institution, true);
            $mappingDigest = $this->packageContract->digest($this->mappingProjection($lockedMappings));
            if (! hash_equals((string) $review['mapping_sha256'], $mappingDigest)) {
                throw new BenchmarkDraftConflict('onprem_catalog_mapping_stale', 'A source-qualified target catalog mapping changed after review. Preview the target again.');
            }
            foreach ($targetRevisions as $code => $target) {
                $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
                    ->where('academic_cycle_id', $cycle->id)->where('program_id', $target['program']->id)
                    ->lockForUpdate()->firstOrFail();
                $head = $this->draftProtocol->verifiedCurrentChain($draft)['current'];
                $fingerprint = $this->sourceFingerprint->digest(
                    (int) $institution->id,
                    $target['revision']->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [],
                    true,
                );
                if ($head === null || $head->id !== $target['revision']->id
                    || ! hash_equals((string) $head->content_sha256, (string) $target['revision']->content_sha256)
                    || ! hash_equals((string) $target['source_fingerprint_sha256'], $fingerprint)
                    || ! hash_equals((string) $review['target_source_fingerprints'][$code], $fingerprint)) {
                    throw new BenchmarkDraftConflict('onprem_draft_head_stale', "The {$code} draft head or target-source fingerprint changed before publication.");
                }
            }
            $bridge = $this->legacyBridgeMetadata($review, $confirmedPlanDigest);
            $set = $this->publish->handlePinnedLegacyBridge(
                $actor,
                $cycle,
                $pins,
                (int) $review['legacy_activation']->id,
                $reason,
                $this->actionKey('publish', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id),
                $bridge,
            );
            $this->recordOrigins(
                $package,
                $actor,
                $institution,
                $cycle,
                $set,
                null,
                $targetRevisions,
                $lockedMappings,
                $review,
                $idempotencyKey,
                'published',
            );

            return $set;
        });

        return [
            'status' => $review['owned_activation'] === null ? 'published_not_activated' : 'already_activated',
            'source_package_sha256' => $package['package_sha256'],
            'plan_sha256' => $confirmedPlanDigest,
            'benchmark_set_id' => (int) $published->id,
            'content_sha256' => (string) $published->content_sha256,
            'expected_current_activation_id' => (int) $review['legacy_activation']->id,
            'target_revisions' => array_map(static fn (array $target): array => [
                'program_code' => $target['program']->code,
                'revision_identity' => $target['revision']->revision_identity,
                'version' => (int) $target['revision']->version,
                'content_sha256' => $target['revision']->content_sha256,
            ], $targetRevisions),
        ];
    }

    /**
     * @param  array<string,mixed>  $untrustedPackage
     * @param  array{connection:string,database:string,configured_host:string,server_address:string,server_port:string,database_user:string}  $targetPins
     * @return array<string,mixed>
     */
    public function activate(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        array $targetPins,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $reason,
        string $idempotencyKey,
        string $confirmedPlanDigest,
    ): array {
        $package = $this->packageContract->verify($untrustedPackage, $reviewedSourceDigest);
        $review = $this->inspect($package, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey);
        $this->assertConfirmedPlan($review['preview'], $confirmedPlanDigest);
        $set = $review['owned_set'];
        if (! $set instanceof AdmissionBenchmarkSet) {
            throw new BenchmarkDraftConflict('onprem_successor_not_published', 'The exact reviewed successor must be published before its separate activation.');
        }

        $activationResult = DB::transaction(function () use ($package, $review, $actor, $institution, $cycle, $idempotencyKey, $confirmedPlanDigest, $set): array {
            Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $lockedMappings = $this->resolveCatalogMappings($package, $institution, true);
            if (! hash_equals((string) $review['mapping_sha256'], $this->packageContract->digest($this->mappingProjection($lockedMappings)))) {
                throw new BenchmarkDraftConflict('onprem_catalog_mapping_stale', 'A source-qualified target catalog mapping changed after review. Preview the target again.');
            }
            $lockedSet = AdmissionBenchmarkSet::query()->whereKey($set->id)->lockForUpdate()->firstOrFail();
            if (! hash_equals((string) $lockedSet->content_sha256, (string) $set->content_sha256)
                || ($lockedSet->publication_manifest_json['legacy_bridge']['reviewed_plan_sha256'] ?? null) !== $confirmedPlanDigest) {
                throw new BenchmarkDraftConflict('onprem_successor_receipt_stale', 'The exact reviewed published successor changed before activation.');
            }
            $activation = $this->activate->handle(
                $cycle,
                $lockedSet,
                BenchmarkExecutionContext::human($actor),
                (int) $review['legacy_activation']->id,
                (string) $lockedSet->content_sha256,
                $this->actionKey('activate', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id),
            );
            $targetRevisions = $this->publishedRevisionMap($package, $lockedSet, $institution, $cycle, $lockedMappings);
            $this->recordOrigins(
                $package,
                $actor,
                $institution,
                $cycle,
                $lockedSet,
                $activation,
                $targetRevisions,
                $lockedMappings,
                $review,
                $idempotencyKey,
                'activated',
            );

            return ['activation' => $activation, 'target_revisions' => $targetRevisions];
        });

        return [
            'status' => 'activated',
            'source_package_sha256' => $package['package_sha256'],
            'plan_sha256' => $confirmedPlanDigest,
            'benchmark_set_id' => (int) $set->id,
            'content_sha256' => (string) $set->content_sha256,
            'activation_id' => (int) $activationResult['activation']->id,
            'origin_ledger_rows' => 13,
        ];
    }

    /** @param array<string,mixed> $package @param array<string,mixed> $targetPins */
    private function inspect(
        array $package,
        array $targetPins,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $reason,
        string $idempotencyKey,
    ): array {
        $reason = $this->validateRequest($reason, $idempotencyKey);

        return DB::transaction(function () use ($package, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey): array {
            $targetIdentity = $this->assertTargetDatabase($package, $targetPins);
            Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $fenced = $this->authorityFence->lock($actor);
            $freshActor = $fenced['actor'];
            $institutionId = (int) $fenced['institution_id'];
            $lockedCycle = AcademicCycle::query()->whereKey($cycle->id)->lockForUpdate()->firstOrFail();
            if ($institutionId !== (int) $institution->id || (int) $lockedCycle->institution_id !== $institutionId
                || (int) $cycle->institution_id !== $institutionId) {
                throw new AuthorizationException('The on-premise institution, cycle, and current publisher scope must match exactly.');
            }
            if (! config('admission_engine.successor_authoring_enabled', false)
                || ! config('admission_engine.profile_generation_enabled', false)
                || ! config('admission_engine.cmi_enabled', false)) {
                throw new RuntimeException('The existing target must already have successor authoring, synthetic profiles, and CMI enabled.');
            }
            $programs = Program::query()->where('institution_id', $institutionId)
                ->whereIn('code', ProductionDemoSuccessorPackage::PROGRAM_CODES)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('code');
            $actualCodes = $programs->keys()->sort()->values()->all();
            $expectedCodes = ProductionDemoSuccessorPackage::PROGRAM_CODES;
            sort($expectedCodes, SORT_STRING);
            if ($programs->count() !== 13 || $actualCodes !== $expectedCodes
                || $programs->contains(static fn (Program $program): bool => ! $program->is_active || ! $program->is_admission_offered)) {
                throw new BenchmarkDraftConflict('onprem_program_scope_changed', 'The target must retain the exact 13 active offered programs.');
            }
            foreach ($programs as $program) {
                $this->authorization->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT, $program, $lockedCycle, true);
                $this->authorization->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH, $program, $lockedCycle, true);
                $this->authorization->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_ACTIVATE, $program, $lockedCycle, true);
            }

            $mappings = $this->resolveCatalogMappings($package, $institution, true);
            $mappingProjection = $this->mappingProjection($mappings);
            $mappingDigest = $this->packageContract->digest($mappingProjection);
            $targetFingerprints = [];
            foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
                $targetFingerprints[$code] = $this->sourceFingerprint->digest(
                    $institutionId,
                    $package['programs'][$code]['content'][BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
                    true,
                );
            }

            $publishKey = $this->actionKey('publish', $idempotencyKey, $package['package_sha256'], $institutionId, (int) $lockedCycle->id);
            $activationKey = $this->actionKey('activate', $idempotencyKey, $package['package_sha256'], $institutionId, (int) $lockedCycle->id);
            $ownedSetKey = $freshActor->id.':benchmark.successor.publish:'.$institutionId.':'.$publishKey;
            $ownedActivationKey = $freshActor->id.':benchmark.activate:'.$institutionId.':'.$activationKey;
            $ownedSet = AdmissionBenchmarkSet::query()->where('idempotency_key', $ownedSetKey)->lockForUpdate()->first();
            $ownedActivation = AdmissionBenchmarkActivation::query()->where('idempotency_key', $ownedActivationKey)->lockForUpdate()->first();
            $currentActivation = AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $lockedCycle->id)
                ->whereNull('superseded_at')->orderByDesc('sequence')->lockForUpdate()->first();
            if ($ownedActivation !== null && $ownedSet === null) {
                throw new BenchmarkDraftConflict('onprem_activation_without_publication', 'An activation receipt exists without its exact published successor receipt.');
            }

            if ($ownedSet !== null) {
                $bridge = $ownedSet->publication_manifest_json['legacy_bridge'] ?? null;
                if (! $this->validBridgeMetadata($bridge)
                    || ! hash_equals((string) $bridge['source_package_sha256'], (string) $package['package_sha256'])
                    || ! hash_equals((string) $bridge['catalog_mapping_sha256'], $mappingDigest)
                    || $bridge['target_connection'] !== (string) config('database.default')
                    || $bridge['target_database'] !== (string) DB::connection()->getDatabaseName()
                    || ! hash_equals((string) $bridge['target_database_identity_sha256'], (string) $targetIdentity['target_database_identity_sha256'])) {
                    throw new BenchmarkDraftConflict('onprem_published_receipt_collision', 'A publication key or package origin is bound to a different target, mapping, or source package.');
                }
                $legacyActivation = AdmissionBenchmarkActivation::query()->whereKey($bridge['activation_id'])->lockForUpdate()->firstOrFail();
                $legacySet = AdmissionBenchmarkSet::query()->whereKey($bridge['set_id'])->lockForUpdate()->firstOrFail();
                if ((int) $legacyActivation->benchmark_set_id !== (int) $legacySet->id
                    || (int) $legacyActivation->academic_cycle_id !== (int) $lockedCycle->id
                    || (int) $legacyActivation->institution_id !== $institutionId
                    || ($legacyActivation->superseded_at !== null && $ownedActivation === null)
                    || ! hash_equals((string) $legacySet->content_sha256, (string) $bridge['set_content_sha256'])) {
                    throw new BenchmarkDraftConflict('onprem_legacy_pin_changed', 'The published successor no longer points to its exact originally active legacy set.');
                }
                if ($ownedActivation !== null && ((int) $currentActivation?->id !== (int) $ownedActivation->id
                    || (int) $ownedActivation->benchmark_set_id !== (int) $ownedSet->id)) {
                    throw new BenchmarkDraftConflict('onprem_activation_receipt_stale', 'The activation receipt is not the exact current activation.');
                }
                if ($ownedActivation === null && (int) $currentActivation?->id !== (int) $legacyActivation->id) {
                    throw new BenchmarkDraftConflict('onprem_current_activation_stale', 'The current activation changed after the plan was reviewed.');
                }
            } else {
                $legacyActivation = $currentActivation;
                if ($legacyActivation === null) {
                    throw new BenchmarkDraftConflict('onprem_legacy_activation_missing', 'The on-premise bridge requires the exact current legacy activation.');
                }
                $legacySet = AdmissionBenchmarkSet::query()->whereKey($legacyActivation->benchmark_set_id)->lockForUpdate()->firstOrFail();
            }
            if ($legacyActivation === null || $legacySet === null
                || ($legacyActivation->superseded_at !== null && $ownedActivation === null)
                || (int) $legacyActivation->academic_cycle_id !== (int) $lockedCycle->id
                || (int) $legacyActivation->institution_id !== $institutionId
                || (int) $legacySet->institution_id !== $institutionId
                || $legacySet->status !== 'published'
                || ($legacySet->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1'
                || ! hash_equals((string) $legacySet->content_sha256, $legacySet->computedContentDigest())
                || ! hash_equals((string) $legacySet->schema_sha256, $legacySet->computedSchemaDigest())) {
                throw new BenchmarkDraftConflict('onprem_legacy_set_invalid', 'The pinned current base must be an intact published legacy set for this institution and cycle.');
            }

            $originRows = ProductionDemoBenchmarkOrigin::query()
                ->where('target_institution_id', $institutionId)
                ->where('target_academic_cycle_id', $lockedCycle->id)
                ->where('source_package_sha256', $package['package_sha256'])
                ->lockForUpdate()->get();
            if ($originRows->isNotEmpty() && ($ownedSet === null
                || $originRows->contains(static fn (ProductionDemoBenchmarkOrigin $origin): bool => (int) $origin->target_benchmark_set_id !== (int) $ownedSet->id))) {
                throw new BenchmarkDraftConflict('onprem_source_origin_collision', 'This package already has an immutable origin receipt for a different target set or import key.');
            }

            $draftState = $this->reviewedDraftHeads($package, $freshActor, $programs, $institution, $lockedCycle, $mappings, $idempotencyKey);
            $sets = AdmissionBenchmarkSet::query()->where('institution_id', $institutionId)->where('status', 'published')
                ->orderBy('id')->lockForUpdate()->get();
            $historicalSets = [];
            foreach ($sets as $set) {
                if ($ownedSet !== null && (int) $set->id === (int) $ownedSet->id) {
                    continue;
                }
                $historicalSets[] = [
                    'id' => (int) $set->id,
                    'version' => (int) $set->version,
                    'status' => (string) $set->status,
                    'content_sha256' => (string) $set->content_sha256,
                    'computed_content_sha256' => $set->computedContentDigest(),
                    'schema_sha256' => (string) $set->schema_sha256,
                ];
            }
            $activationHistory = AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $lockedCycle->id)
                ->orderBy('sequence')->lockForUpdate()->get();
            $historyProjection = $activationHistory
                ->reject(static fn (AdmissionBenchmarkActivation $activation): bool => $ownedActivation !== null && (int) $activation->id === (int) $ownedActivation->id)
                ->map(function (AdmissionBenchmarkActivation $activation) use ($ownedActivation, $legacyActivation): array {
                    $supersededAt = $ownedActivation !== null && (int) $activation->id === (int) $legacyActivation->id
                        ? null
                        : $activation->superseded_at?->toISOString();

                    return [
                        'id' => (int) $activation->id,
                        'set_id' => (int) $activation->benchmark_set_id,
                        'sequence' => (int) $activation->sequence,
                        'superseded_at' => $supersededAt,
                        'expected_current_activation_id' => $activation->expected_current_activation_id === null ? null : (int) $activation->expected_current_activation_id,
                        'idempotency_key' => (string) $activation->idempotency_key,
                    ];
                })->values()->all();

            $draftPins = $draftState['pins'];
            $plan = [
                'contract' => 'onprem-cmi-legacy-successor-bridge-v1',
                'source_package_sha256' => $package['package_sha256'],
                'source_database' => $package['source']['database'],
                'source_database_identity_sha256' => $package['source']['database_identity_sha256'],
                'source_set_content_sha256' => $package['source']['set_content_sha256'],
                'target_connection' => (string) config('database.default'),
                'target_connection_identity_sha256' => $this->packageContract->currentDatabaseIdentityDigest(),
                'target_database' => (string) DB::connection()->getDatabaseName(),
                'target_database_identity_sha256' => $targetIdentity['target_database_identity_sha256'],
                'target_server_identity' => $targetIdentity['projection'],
                'target_institution_id' => $institutionId,
                'target_institution_code' => (string) $institution->code,
                'target_cycle_id' => (int) $lockedCycle->id,
                'target_cycle_code' => (string) $lockedCycle->code,
                'actor_id' => (int) $freshActor->id,
                'reason' => $reason,
                'idempotency_key' => $idempotencyKey,
                'legacy_base' => [
                    'activation_id' => (int) $legacyActivation->id,
                    'set_id' => (int) $legacySet->id,
                    'set_version' => (int) $legacySet->version,
                    'set_content_sha256' => (string) $legacySet->content_sha256,
                    'computed_content_sha256' => $legacySet->computedContentDigest(),
                    'schema_sha256' => (string) $legacySet->schema_sha256,
                ],
                'catalog_mapping_sha256' => $mappingDigest,
                'catalog_mapping' => $mappingProjection,
                'target_source_fingerprints' => $targetFingerprints,
                'draft_heads' => $draftPins,
                'published_history' => $historicalSets,
                'activation_history' => $historyProjection,
            ];
            $planDigest = $this->packageContract->digest($plan);
            if ($ownedSet !== null
                && ! hash_equals((string) ($ownedSet->publication_manifest_json['legacy_bridge']['reviewed_plan_sha256'] ?? ''), $planDigest)) {
                throw new BenchmarkDraftConflict('onprem_reviewed_plan_receipt_stale', 'The staged publication receipt does not match this exact reviewed legacy bridge plan.');
            }

            $stageState = $draftState['receipts'];
            $savedRevisionCount = count(array_filter($stageState, static fn (array $state): bool => $state['final_saved']));
            $status = $ownedActivation !== null ? 'already_activated'
                : ($ownedSet !== null ? 'already_published'
                    : ($savedRevisionCount > 0 ? 'interrupted_partial' : 'ready'));
            $preview = [
                'status' => $status,
                'plan_sha256' => $planDigest,
                'source_package_sha256' => $package['package_sha256'],
                'source_database' => $package['source']['database'],
                'source_database_identity_sha256' => $package['source']['database_identity_sha256'],
                'target_connection' => (string) config('database.default'),
                'target_connection_identity_sha256' => $plan['target_connection_identity_sha256'],
                'target_database' => $plan['target_database'],
                'target_database_identity_sha256' => $targetIdentity['target_database_identity_sha256'],
                'target_server_identity' => $targetIdentity['projection'],
                'target_institution_code' => (string) $institution->code,
                'target_cycle_code' => (string) $lockedCycle->code,
                'actor_id' => (int) $freshActor->id,
                'legacy_activation_id' => (int) $legacyActivation->id,
                'legacy_set_id' => (int) $legacySet->id,
                'legacy_set_version' => (int) $legacySet->version,
                'legacy_set_content_sha256' => (string) $legacySet->content_sha256,
                'catalog_identity_count' => count($mappings),
                'included_catalog_identity_count' => count(array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included'])),
                'excluded_only_identity_count' => count(array_filter($mappings, static fn (array $mapping): bool => ! $mapping['identity']['included'])),
                'target_demo_label_count' => count(array_filter($mappings, static fn (array $mapping): bool => $mapping['entry']->demo_label !== null)),
                'relationships' => 7332,
                'excluded_relationships' => 27,
                'unassigned_relationships' => $this->unassignedRelationshipCount($package),
                'programs' => $this->programSummary($package, $programs, $draftPins, $targetFingerprints),
                'draft_stage_receipts' => $stageState,
                'published_set_id' => $ownedSet === null ? null : (int) $ownedSet->id,
                'published_set_content_sha256' => $ownedSet?->content_sha256,
                'activation_id' => $ownedActivation === null ? null : (int) $ownedActivation->id,
                'database_writes' => 0,
                'scientific_validation' => false,
            ];

            return [
                'preview' => $preview,
                'package' => $package,
                'target_identity' => $targetIdentity,
                'programs' => $programs,
                'mappings' => $mappings,
                'mapping_sha256' => $mappingDigest,
                'target_source_fingerprints' => $targetFingerprints,
                'legacy_activation' => $legacyActivation,
                'legacy_set' => $legacySet,
                'baseline_heads' => $draftState['baseline_heads'],
                'draft_state' => $draftState,
                'owned_set' => $ownedSet,
                'owned_activation' => $ownedActivation,
                'idempotency_key' => $idempotencyKey,
            ];
        });
    }

    /** @param array<string,mixed> $package @param array<string,mixed> $targetPins @return array<string,mixed> */
    private function assertTargetDatabase(array $package, array $targetPins): array
    {
        $keys = array_keys($targetPins);
        sort($keys, SORT_STRING);
        $expectedKeys = ['connection', 'database', 'configured_host', 'server_address', 'server_port', 'database_user'];
        sort($expectedKeys, SORT_STRING);
        if ($keys !== $expectedKeys) {
            throw new InvalidArgumentException('The on-premise preview requires the exact connection, database, configured host, server address, port, and database user pins.');
        }
        foreach ($targetPins as $key => $value) {
            if (! is_string($value) || (trim($value) === '' && ! (app()->environment('testing') && in_array($key, ['configured_host', 'server_port', 'database_user'], true)))) {
                throw new InvalidArgumentException("The exact target pin {$key} must be a non-empty string.");
            }
        }
        $identity = $this->packageContract->currentDatabaseServerIdentity();
        if ($targetPins['connection'] !== $identity['connection_name']
            || $targetPins['database'] !== $identity['server_database']
            || $targetPins['database'] !== $identity['configured_database']
            || $targetPins['configured_host'] !== (string) ($identity['configured_host'] ?? '')
            || $targetPins['server_address'] !== $identity['server_address']
            || $targetPins['server_port'] !== $identity['server_port']
            || $targetPins['server_port'] !== $identity['configured_port']
            || $targetPins['database_user'] !== $identity['server_user']
            || $targetPins['database_user'] !== (string) ($identity['configured_username'] ?? '')) {
            throw new AuthorizationException('The configured connection and actual database server address, port, database, or user differ from the explicit target pins.');
        }
        if (! app()->environment('testing')
            && ($identity['driver'] !== 'pgsql'
                || $targetPins['database'] !== self::TARGET_DATABASE
                || $targetPins['configured_host'] !== 'postgres'
                || $targetPins['server_address'] !== '192.168.224.2'
                || $targetPins['server_port'] !== '5432'
                || $targetPins['database_user'] !== 'document_submission_demo')) {
            throw new AuthorizationException('The on-premise CMI bridge is restricted to the founder-pinned PostgreSQL target server and unprivileged database role.');
        }
        $targetConnectionDigest = $this->packageContract->currentDatabaseIdentityDigest();
        if ($package['source']['database'] === $targetPins['database']
            || hash_equals((string) $package['source']['database_identity_sha256'], $targetConnectionDigest)) {
            throw new AuthorizationException('The source package database identity must remain distinct from the on-premise target connection.');
        }

        return [
            'projection' => $identity,
            'target_database_identity_sha256' => $this->packageContract->currentDatabaseServerIdentityDigest(),
            'target_connection_identity_sha256' => $targetConnectionDigest,
        ];
    }

    /** @param array<string,mixed> $package @return array<string,array<string,mixed>> */
    private function resolveCatalogMappings(array $package, Institution $institution, bool $lockForUpdate): array
    {
        $identities = $package['catalog_identities'];
        $namespaces = array_values(array_unique(array_column($identities, 'source_namespace')));
        $sourceKeys = array_values(array_unique(array_column($identities, 'source_key')));
        $crosswalkQuery = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institution->id)
            ->whereIn('source_namespace', $namespaces)->whereIn('source_key', $sourceKeys)
            ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id')->orderBy('id');
        if ($lockForUpdate) {
            $crosswalkQuery->lockForUpdate();
        }
        $crosswalkRows = $crosswalkQuery->get([
            'id', 'education_catalog_entry_id', 'source_namespace', 'source_key', 'source_category',
            'source_version', 'source_status', 'source_url', 'source_as_of', 'source_classification',
        ]);
        $crosswalks = [];
        $entryIds = [];
        foreach ($crosswalkRows as $row) {
            $crosswalks[(string) $row->source_namespace."\0".(string) $row->source_key][] = $row;
            $entryIds[(int) $row->education_catalog_entry_id] = true;
        }
        $entriesQuery = EducationCatalogEntry::query()->where('institution_id', $institution->id)
            ->whereIn('id', array_keys($entryIds))->orderBy('id');
        if ($lockForUpdate) {
            $entriesQuery->lockForUpdate();
        }
        $entries = $entriesQuery->get([
            'id', 'institution_id', 'category', 'name', 'acronym', 'demo_label', 'classification', 'aliases',
            'qualification_level', 'is_active', 'version',
        ])->keyBy(static fn (EducationCatalogEntry $entry): int => (int) $entry->id);
        $rowsByEntry = [];
        foreach ($crosswalkRows as $row) {
            $rowsByEntry[(int) $row->education_catalog_entry_id][] = $row;
        }
        $targetEntryIds = [];
        $mappings = [];
        foreach ($identities as $identity) {
            $tuple = $identity['source_namespace']."\0".$identity['source_key'];
            $matches = $crosswalks[$tuple] ?? [];
            if (count($matches) !== 1) {
                throw new BenchmarkDraftConflict('onprem_catalog_identity_ambiguous', 'A source-qualified catalog identity is missing or ambiguous in the target institution.');
            }
            $crosswalk = $matches[0];
            $entry = $entries->get((int) $crosswalk->education_catalog_entry_id);
            if ($entry === null || isset($targetEntryIds[(int) $entry->id]) || count($rowsByEntry[(int) $entry->id] ?? []) !== 1) {
                throw new BenchmarkDraftConflict('onprem_catalog_identity_collision', 'Source identities must resolve one-to-one to distinct target catalog entries and crosswalks.');
            }
            $targetEntryIds[(int) $entry->id] = true;
            $snapshotCrosswalk = $identity['snapshot']['crosswalk'] ?? null;
            if (! is_array($snapshotCrosswalk)
                || $crosswalk->source_category !== ($snapshotCrosswalk['source_category'] ?? null)
                || $crosswalk->source_version !== ($snapshotCrosswalk['source_version'] ?? null)
                || $crosswalk->source_status !== ($snapshotCrosswalk['source_status'] ?? null)) {
                throw new BenchmarkDraftConflict('onprem_catalog_lifecycle_changed', 'A source crosswalk category, version, or lifecycle differs from the reviewed source mapping.');
            }
            $expectedCategory = $identity['pathway'];
            if ($entry->category !== $expectedCategory
                || ($identity['included'] && ! $entry->is_active)
                || ($expectedCategory === 'previous_courses' && $identity['included'] && $entry->qualification_level !== 'bachelor')
                || ($expectedCategory !== 'strands' && $entry->demo_label !== null)) {
                throw new BenchmarkDraftConflict('onprem_catalog_entry_state_changed', 'A mapped target catalog entry has the wrong pathway, lifecycle, qualification, or demo-label state.');
            }
            $sourceDemoLabel = $identity['demo_label'];
            if ($expectedCategory === 'strands' && $identity['included'] && $sourceDemoLabel !== null) {
                if (! (($entry->demo_label === $sourceDemoLabel && $entry->acronym === null)
                    || ($entry->demo_label === null && is_string($entry->acronym) && trim($entry->acronym) !== ''))) {
                    throw new BenchmarkDraftConflict('onprem_local_acronym_collision', 'A source demo label may remain a demo label or preserve the existing local acronym; no catalog value is overwritten.');
                }
            } elseif ($expectedCategory === 'strands' && $identity['included']
                && ($entry->demo_label !== null || $entry->acronym !== ($identity['snapshot']['acronym'] ?? null))) {
                throw new BenchmarkDraftConflict('onprem_catalog_acronym_changed', 'A non-demo source strand must retain its exact reviewed local acronym and no demo label.');
            }
            $mappings[$identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key']] = [
                'identity' => $identity,
                'entry' => $entry,
                'crosswalk' => $crosswalk,
            ];
        }
        $included = array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included']);
        $strands = array_filter($included, static fn (array $mapping): bool => $mapping['entry']->category === 'strands');
        $courses = array_filter($included, static fn (array $mapping): bool => $mapping['entry']->category === 'previous_courses');
        $excluded = array_filter($mappings, static fn (array $mapping): bool => ! $mapping['identity']['included']);
        if (count($mappings) !== 576 || count($included) !== 573 || count($strands) !== 17 || count($courses) !== 556 || count($excluded) !== 3) {
            throw new BenchmarkDraftConflict('onprem_catalog_mapping_incomplete', 'The reviewed target mapping must contain 17 strands, 556 previous courses, and three excluded-only identities.');
        }

        return $mappings;
    }

    /** @param array<string,array<string,mixed>> $mappings @return list<array<string,mixed>> */
    private function mappingProjection(array $mappings): array
    {
        $rows = [];
        foreach ($mappings as $mapping) {
            $identity = $mapping['identity'];
            $entry = $mapping['entry'];
            $crosswalk = $mapping['crosswalk'];
            $rows[] = [
                'pathway' => $identity['pathway'],
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
                'source_entry_id' => (int) $identity['source_entry_id'],
                'source_entry_version' => (int) $identity['source_entry_version'],
                'included' => (bool) $identity['included'],
                'source_demo_label' => $identity['demo_label'],
                'source_demo_label_provenance' => $identity['demo_label_provenance'],
                'target_entry_id' => (int) $entry->id,
                'target_category' => (string) $entry->category,
                'target_name' => (string) $entry->name,
                'target_version' => (int) $entry->version,
                'target_acronym' => $entry->acronym,
                'target_demo_label' => $entry->demo_label,
                'target_classification' => $entry->classification,
                'target_aliases' => $entry->aliases ?? [],
                'target_active' => (bool) $entry->is_active,
                'target_qualification_level' => $entry->qualification_level,
                'crosswalk_id' => (int) $crosswalk->id,
                'crosswalk_source_version' => $crosswalk->source_version,
                'crosswalk_source_category' => $crosswalk->source_category,
                'crosswalk_source_status' => $crosswalk->source_status,
            ];
        }
        usort($rows, static fn (array $a, array $b): int => [$a['pathway'], $a['source_namespace'], $a['source_key']] <=> [$b['pathway'], $b['source_namespace'], $b['source_key']]);

        return $rows;
    }

    /** @return array{pins:array<string,array<string,mixed>>,baseline_heads:array<string,AdmissionBenchmarkRevision>,receipts:array<string,array{final_saved:bool}>} */
    private function reviewedDraftHeads(
        array $package,
        User $actor,
        EloquentCollection $programs,
        Institution $institution,
        AcademicCycle $cycle,
        array $mappings,
        string $idempotencyKey,
    ): array {
        $pins = [];
        $baselineHeads = [];
        $receipts = [];
        foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
            $program = $programs->get($code);
            $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
                ->where('academic_cycle_id', $cycle->id)->where('program_id', $program->id)
                ->lockForUpdate()->first();
            if ($draft === null || $draft->draft_protocol !== 'incomplete_successor') {
                throw new BenchmarkDraftConflict('onprem_draft_missing', "The {$code} existing successor draft is missing or uses an unsupported protocol.");
            }
            $chain = $this->draftProtocol->verifiedCurrentChain($draft);
            $head = $chain['current'];
            if ($head === null || (int) $draft->current_version !== (int) $head->version) {
                throw new BenchmarkDraftConflict('onprem_draft_head_missing', "The {$code} current draft head is incomplete.");
            }
            $finalKey = $this->draftKey('final', $idempotencyKey, $package['package_sha256'], $code);
            $finalReceipt = $this->operationRevision($actor, $draft, $finalKey);
            $baseline = $head;
            $finalSaved = false;
            if ($finalReceipt !== null) {
                $previousRevision = $finalReceipt->predecessor_revision_id === null
                    ? null : AdmissionBenchmarkRevision::query()->whereKey($finalReceipt->predecessor_revision_id)->first();
                if ($previousRevision === null || (int) $head->id !== (int) $finalReceipt->id) {
                    throw new BenchmarkDraftConflict('onprem_partial_draft_chain', "The {$code} draft no longer ends at its exact package import receipt.");
                }
                $this->assertTargetRevision($finalReceipt, $package['programs'][$code], $mappings);
                $baseline = $previousRevision;
                $finalSaved = true;
            }
            if ($baseline->draft_id !== $draft->id
                || $baseline->revision_identity === ''
                || ! hash_equals((string) $baseline->content_sha256, $this->draftProtocol->contentDigest($baseline->content ?? []))) {
                throw new BenchmarkDraftConflict('onprem_baseline_head_integrity', "The {$code} reviewed baseline head failed its exact identity or digest check.");
            }
            $currentSource = $baseline->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [];
            $currentFingerprint = $this->sourceFingerprint->digest((int) $institution->id, $currentSource, true);
            $targetIdentityIds = array_map(static fn (array $mapping): int => (int) $mapping['entry']->id,
                array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included']));
            $this->assertDraftIdentityPool($baseline, $targetIdentityIds, $code);
            $pins[$code] = [
                'program_id' => (int) $program->id,
                'draft_id' => (int) $draft->id,
                'draft_identity' => (string) $draft->draft_identity,
                'current_version' => (int) $baseline->version,
                'baseline_revision_id' => (int) $baseline->id,
                'baseline_revision_identity' => (string) $baseline->revision_identity,
                'baseline_version' => (int) $baseline->version,
                'baseline_content_sha256' => (string) $baseline->content_sha256,
                'baseline_schema_sha256' => (string) $baseline->feature_schema_digest,
                'baseline_target_definition_identity' => (string) $baseline->target_definition_identity,
                'baseline_source_fingerprint_sha256' => $currentFingerprint,
            ];
            $baselineHeads[$code] = $baseline;
            $receipts[$code] = ['final_saved' => $finalSaved];
        }

        return ['pins' => $pins, 'baseline_heads' => $baselineHeads, 'receipts' => $receipts];
    }

    /** @param list<int> $expectedIds */
    private function assertDraftIdentityPool(AdmissionBenchmarkRevision $baseline, array $expectedIds, string $programCode): void
    {
        $identities = $baseline->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [];
        $expected = array_fill_keys($expectedIds, true);
        $seen = [];
        foreach ($identities as $identity) {
            $entryId = (int) ($identity['source_entry_id'] ?? 0);
            if ($entryId < 1 || isset($seen[$entryId]) || ! isset($expected[$entryId])) {
                throw new BenchmarkDraftConflict('onprem_draft_identity_pool_collision', "The {$programCode} baseline contains a duplicate or out-of-scope target identity.");
            }
            $seen[$entryId] = true;
        }
    }

    private function operationRevision(User $actor, AdmissionBenchmarkDraft $draft, string $stageKey): ?AdmissionBenchmarkRevision
    {
        $key = $actor->id.':benchmark.successor.draft.save:'.$draft->draft_identity.':'.$stageKey;
        $operation = Operation::query()->where('idempotency_key', $key)->first();
        if ($operation === null) {
            return null;
        }
        $revisionIdentity = $operation->payload['revision_identity'] ?? null;
        if ($operation->type !== 'benchmark.successor.draft.save'
            || $operation->status !== Operation::STATUS_SUCCEEDED
            || ! is_string($revisionIdentity)) {
            throw new BenchmarkDraftConflict('onprem_operation_receipt_invalid', 'A partial import operation receipt is not complete and cannot be replayed safely.');
        }
        $revision = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
            ->where('revision_identity', $revisionIdentity)->where('command_receipt', $operation->id)->first();
        if ($revision === null) {
            throw new BenchmarkDraftConflict('onprem_operation_receipt_missing', 'A package import operation does not resolve to its immutable saved draft revision.');
        }

        return $revision;
    }

    /** @param array<string,mixed> $content @param array<string,array<string,mixed>> $mappings @return list<array{pathway:string,source_entry_id:int,expected_entry_version:int}> */
    private function pendingIdentitySelections(array $mappings, AdmissionBenchmarkRevision $baseline, int $institutionId): array
    {
        $previousIdentities = $baseline->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [];
        $byEntryId = [];
        foreach ($previousIdentities as $identity) {
            $byEntryId[(int) $identity['source_entry_id']] = $identity;
        }
        $selections = [];
        foreach ($mappings as $mapping) {
            if (! $mapping['identity']['included']) {
                continue;
            }
            $entry = $mapping['entry'];
            $expected = $this->targetIdentitySnapshot($mapping, $institutionId);
            $existing = $byEntryId[(int) $entry->id] ?? null;
            if ($existing === null) {
                $selections[] = [
                    'pathway' => (string) $entry->category,
                    'source_entry_id' => (int) $entry->id,
                    'expected_entry_version' => (int) $entry->version,
                ];

                continue;
            }
            if ((int) $existing['source_entry_version'] === (int) $entry->version) {
                if (! hash_equals($this->packageContract->digest($existing), $this->packageContract->digest($expected))) {
                    throw new BenchmarkDraftConflict('onprem_identity_snapshot_same_version', 'A target identity snapshot differs without a matching catalog version change; the audited identity-capture command cannot safely replace it.');
                }

                continue;
            }
            $selections[] = [
                'pathway' => (string) $entry->category,
                'source_entry_id' => (int) $entry->id,
                'expected_entry_version' => (int) $entry->version,
            ];
        }
        usort($selections, static fn (array $a, array $b): int => $a['source_entry_id'] <=> $b['source_entry_id']);

        return $selections;
    }

    /** @param array<string,mixed> $mapping @return array<string,mixed> */
    private function targetIdentitySnapshot(array $mapping, int $institutionId): array
    {
        $entry = $mapping['entry'];
        $crosswalk = $mapping['crosswalk'];

        return [
            'pathway' => (string) $entry->category,
            'source_entry_id' => (int) $entry->id,
            'source_entry_version' => (int) $entry->version,
            'snapshot' => [
                'institution_id' => $institutionId,
                'entry_id' => (int) $entry->id,
                'category' => (string) $entry->category,
                'version' => (int) $entry->version,
                'label' => (string) $entry->name,
                'acronym' => $entry->acronym,
                ...($entry->demo_label === null ? [] : ['demo_label' => (string) $entry->demo_label]),
                'classification' => $entry->classification,
                'aliases' => $entry->aliases ?? [],
                'crosswalk' => [
                    'source_namespace' => (string) $crosswalk->source_namespace,
                    'source_key' => (string) $crosswalk->source_key,
                    'source_url' => $crosswalk->source_url,
                    'source_as_of' => $crosswalk->source_as_of,
                    'source_version' => $crosswalk->source_version,
                    'source_category' => $crosswalk->source_category,
                    'source_classification' => $crosswalk->source_classification,
                    'source_status' => $crosswalk->source_status,
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $content @param array<string,array<string,mixed>> $mappings @return list<array<string,mixed>> */
    private function relationshipSelections(array $content, array $mappings): array
    {
        $selections = [];
        foreach ($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] as $proposal) {
            $pathway = $proposal['pathway'] === 'new' ? 'strands' : 'previous_courses';
            $mapKey = $pathway."\0".$proposal['source_namespace']."\0".$proposal['source_key'];
            $mapping = $mappings[$mapKey] ?? null;
            if ($mapping === null) {
                throw new BenchmarkDraftConflict('onprem_relationship_mapping_missing', 'A reviewed package relationship has no exact target catalog identity.');
            }
            if (! $mapping['identity']['included'] && ($proposal['status'] ?? null) !== 'unreviewed') {
                throw new BenchmarkDraftConflict('onprem_excluded_relationship_changed', 'The exact 27 excluded relationships must remain unreviewed.');
            }
            if (! $mapping['entry']->is_active) {
                continue;
            }
            $selections[] = [
                'pathway' => $proposal['pathway'],
                'source_entry_id' => (int) $mapping['entry']->id,
                'expected_entry_version' => (int) $mapping['entry']->version,
                'source_namespace' => (string) $proposal['source_namespace'],
                'source_key' => (string) $proposal['source_key'],
            ];
        }

        return $selections;
    }

    private function savePackageProfiles(
        array $package,
        string $code,
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        AdmissionBenchmarkRevision $baseline,
        string $idempotencyKey,
        string $reason,
        array $pendingIdentities,
        array $relationshipSelections,
    ): AdmissionBenchmarkRevision {
        $sourceProgram = $package['programs'][$code];
        $sourceProfiles = $sourceProgram['content'][BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        $sourceByPattern = [];
        foreach ($sourceProfiles as $sourceProfile) {
            $pattern = $this->profileNaturalKey($sourceProfile['generation'] ?? []);
            if (isset($sourceByPattern[$pattern])) {
                throw new BenchmarkDraftConflict('onprem_source_profile_collision', "The {$code} package has duplicate synthetic profile generation identities.");
            }
            $sourceByPattern[$pattern] = $sourceProfile;
        }

        $previousProfiles = $baseline->content[BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        $previousByPattern = [];
        foreach ($previousProfiles as $identity => $profile) {
            $pattern = $this->profileNaturalKey($profile['generation'] ?? []);
            if (isset($previousByPattern[$pattern])) {
                throw new BenchmarkDraftConflict('onprem_target_profile_collision', "The {$code} baseline has duplicate synthetic profile generation identities.");
            }
            $previousByPattern[$pattern] = ['identity' => (string) $identity, 'profile' => $profile];
        }

        $profiles = [];
        $contexts = [];
        $selections = [];
        $missingPatterns = [];
        foreach ($sourceByPattern as $pattern => $sourceProfile) {
            $previous = $previousByPattern[$pattern] ?? null;
            if ($previous !== null && $this->sameProfile($previous['profile'], $sourceProfile)) {
                $this->assertLocalProfileProvenance($baseline, $previous['profile'], $code);
                $identity = $previous['identity'];
                $profiles[$identity] = $previous['profile'];
                $scenario = $previous['profile']['generation']['education_scenario'];
                $contexts[$identity] = ['pathway' => $scenario['pathway'], 'category' => $scenario['category']];
            } else {
                $missingPatterns[$pattern] = $sourceProfile;
            }
        }
        if ($missingPatterns !== []) {
            $preview = $this->profilePreview->handle(
                $actor,
                $program,
                $cycle,
                (string) $baseline->revision_identity,
                ProductionDemoSuccessorPackage::PROFILE_SETTINGS,
            );
            if (($preview['candidate_count'] ?? null) !== 12 || count($preview['candidates'] ?? []) !== 12) {
                throw new BenchmarkDraftConflict('onprem_profile_generation_unavailable', "The {$code} target cannot reproduce the exact 12 reviewed synthetic profiles.");
            }
            foreach ($preview['candidates'] as $index => $candidate) {
                $generation = $candidate['generation'] ?? [];
                $pattern = $this->profileNaturalKey($generation);
                if (! isset($missingPatterns[$pattern])) {
                    continue;
                }
                $source = $missingPatterns[$pattern];
                if (($candidate['can_add'] ?? false) !== true || ! $this->sameProfile($source, [
                    'name' => $candidate['name'],
                    'values' => $candidate['values'],
                    'target_y' => $candidate['target_y'],
                    'generation' => $generation,
                ])) {
                    throw new BenchmarkDraftConflict('onprem_profile_generation_mismatch', "The {$code} target did not reproduce the exact source profile values.");
                }
                $identity = $this->profileIdentity($package['package_sha256'], $program, $cycle, $index);
                $profiles[$identity] = [
                    'name' => $candidate['name'],
                    'values' => $candidate['values'],
                    'target_y' => $candidate['target_y'],
                    'generation' => $generation,
                ];
                $scenario = $generation['education_scenario'];
                $contexts[$identity] = ['pathway' => $scenario['pathway'], 'category' => $scenario['category']];
                $selections[$identity] = $candidate['candidate_id'];
                unset($missingPatterns[$pattern]);
            }
            if ($missingPatterns !== []) {
                throw new BenchmarkDraftConflict('onprem_profile_generation_mismatch', "The {$code} target could not reproduce every reviewed profile generation identity.");
            }
        }
        if (count($profiles) !== 12) {
            throw new BenchmarkDraftConflict('onprem_profile_count', "The {$code} target successor must contain exactly 12 source-matched profiles.");
        }

        $content = $sourceProgram['content'];
        $content[BenchmarkSuccessorDraftContent::PROFILES] = $profiles;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION] = BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT] = ['definition' => CmiDefinition::IDENTITY, 'profiles' => $contexts];
        $targetIdentities = $baseline->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [];
        unset($content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES]);
        if ($targetIdentities !== []) {
            $content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] = $targetIdentities;
        }
        $profileGeneration = $selections === [] ? [] : [[
            'source_revision_identity' => (string) $baseline->revision_identity,
            'settings' => ProductionDemoSuccessorPackage::PROFILE_SETTINGS,
            'selections' => $selections,
        ]];

        return $this->saveDraft->handle(
            $actor,
            $program,
            $cycle,
            $content,
            (int) $baseline->version,
            $reason,
            $this->draftKey('final', $idempotencyKey, $package['package_sha256'], $code),
            $pendingIdentities,
            $profileGeneration,
            $relationshipSelections,
        );
    }

    /** @param array<string,mixed> $left @param array<string,mixed> $right */
    private function sameProfile(array $left, array $right): bool
    {
        return ($left['name'] ?? null) === ($right['name'] ?? null)
            && ProductionDemoProfileEquivalence::same($left['values'] ?? null, $right['values'] ?? null)
            && ProductionDemoProfileEquivalence::same($left['target_y'] ?? null, $right['target_y'] ?? null)
            && $this->profileNaturalKey($left['generation'] ?? []) === $this->profileNaturalKey($right['generation'] ?? []);
    }

    /** @param array<string,mixed> $profile */
    private function assertLocalProfileProvenance(AdmissionBenchmarkRevision $baseline, array $profile, string $programCode): void
    {
        $generation = $profile['generation'] ?? null;
        if (! is_array($generation)
            || ($generation['generator_identity'] ?? null) !== BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY
            || ! is_string($generation['source_revision_identity'] ?? null)
            || ! is_string($generation['source_content_sha256'] ?? null)
            || ! is_array($generation['pattern'] ?? null)
            || ! is_string($generation['anchor'] ?? null)
            || ! is_array($generation['education_scenario'] ?? null)) {
            throw new BenchmarkDraftConflict('onprem_local_profile_provenance_invalid', "The {$programCode} matching local profile lacks valid target-local generation provenance.");
        }

        $sourceRevision = AdmissionBenchmarkRevision::query()
            ->where('draft_id', $baseline->draft_id)
            ->where('revision_identity', $generation['source_revision_identity'])
            ->first();
        if ($sourceRevision === null
            || (int) $sourceRevision->version > (int) $baseline->version
            || ! hash_equals((string) $sourceRevision->content_sha256, (string) $generation['source_content_sha256'])
            || ! hash_equals((string) $sourceRevision->content_sha256, $this->draftProtocol->contentDigest($sourceRevision->content ?? []))) {
            throw new BenchmarkDraftConflict('onprem_local_profile_source_invalid', "The {$programCode} profile provenance does not resolve to an intact revision in its target-local history.");
        }
        $pattern = [
            'gwa' => $generation['pattern']['gwa'],
            'LOGIC' => $generation['pattern']['LOGIC'],
            'PROFILE_VERBAL' => $generation['pattern']['PROFILE_VERBAL'],
            'PROFILE_QUANT' => $generation['pattern']['PROFILE_QUANT'],
            'SPATIAL' => $generation['pattern']['SPATIAL'],
            'MEMORY' => $generation['pattern']['MEMORY'],
            'LANGUAGE' => $generation['pattern']['LANGUAGE'],
        ];
        $scenario = [
            'kind' => $generation['education_scenario']['kind'],
            'pathway' => $generation['education_scenario']['pathway'],
            'category' => $generation['education_scenario']['category'],
        ];
        $candidateId = hash('sha256', json_encode([
            BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY,
            $generation['source_revision_identity'],
            $generation['source_content_sha256'],
            $pattern,
            $generation['anchor'],
            $scenario,
        ], JSON_THROW_ON_ERROR));
        if (! hash_equals((string) ($generation['candidate_id'] ?? ''), $candidateId)) {
            throw new BenchmarkDraftConflict('onprem_local_profile_candidate_invalid', "The {$programCode} target-local synthetic candidate identity is inconsistent.");
        }
    }

    /** @param array<string,mixed> $sourceProgram @param array<string,array<string,mixed>> $mappings */
    private function assertTargetRevision(AdmissionBenchmarkRevision $revision, array $sourceProgram, array $mappings): void
    {
        $this->assertSourcePackageContentDigest($sourceProgram);
        $content = $revision->content ?? [];
        $sourceContent = $sourceProgram['content'];
        foreach ([BenchmarkSuccessorDraftContent::PROFILES, BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION,
            BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] as $field) {
            unset($content[$field]);
        }
        foreach ([BenchmarkSuccessorDraftContent::PROFILES, BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION,
            BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] as $field) {
            unset($sourceContent[$field]);
        }
        if (! hash_equals($this->packageContract->digest($sourceContent), $this->packageContract->digest($content))) {
            throw new BenchmarkDraftConflict('onprem_target_revision_content_mismatch', 'The staged target revision does not preserve the exact package proposal, categories, weights, and rationale content.');
        }
        $this->assertProfileSetEquivalent($revision->content[BenchmarkSuccessorDraftContent::PROFILES] ?? [], $sourceProgram['content'][BenchmarkSuccessorDraftContent::PROFILES] ?? []);
        $this->assertExcludedRelationshipsRetained($revision, $sourceProgram['content']);
        $this->assertTargetIdentityPoolMatches($revision, $mappings);
    }

    /** @param array<string,mixed> $sourceProgram */
    private function assertSourcePackageContentDigest(array $sourceProgram): void
    {
        if (! hash_equals((string) $sourceProgram['source_content_sha256'], $this->draftProtocol->contentDigest($sourceProgram['content']))) {
            throw new BenchmarkDraftConflict('onprem_source_content_changed', 'The source revision digest does not match its exact reviewed package content.');
        }
    }

    /** @param array<string,mixed> $targetProfiles @param array<string,mixed> $sourceProfiles */
    private function assertProfileSetEquivalent(array $targetProfiles, array $sourceProfiles): void
    {
        $sourceByPattern = [];
        foreach ($sourceProfiles as $profile) {
            $sourceByPattern[$this->profileNaturalKey($profile['generation'] ?? [])] = $profile;
        }
        if (count($targetProfiles) !== 12 || count($sourceByPattern) !== 12) {
            throw new BenchmarkDraftConflict('onprem_target_profile_count', 'The published target must contain the exact 12 source-matched profiles.');
        }
        foreach ($targetProfiles as $profile) {
            $source = $sourceByPattern[$this->profileNaturalKey($profile['generation'] ?? [])] ?? null;
            if ($source === null || ($source['name'] ?? null) !== ($profile['name'] ?? null)
                || ! ProductionDemoProfileEquivalence::same($source['values'] ?? null, $profile['values'] ?? null)
                || ! ProductionDemoProfileEquivalence::same($source['target_y'] ?? null, $profile['target_y'] ?? null)) {
                throw new BenchmarkDraftConflict('onprem_target_profile_mismatch', 'A target profile does not preserve the exact source values and target_y.');
            }
        }
    }

    /** @param array<string,mixed> $sourceContent @param array<string,array<string,mixed>> $mappings */
    private function assertExcludedBaselineRowsPreserved(AdmissionBenchmarkRevision $baseline, array $sourceContent, string $programCode, array $mappings): void
    {
        $baselineRows = [];
        foreach ($baseline->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            $key = ($proposal['pathway'] ?? '')."\0".($proposal['source_namespace'] ?? '')."\0".($proposal['source_key'] ?? '');
            $baselineRows[$key] = $proposal;
        }
        foreach ($sourceContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            if (($proposal['pathway'] ?? null) !== 'new'
                || ($proposal['source_namespace'] ?? null) !== 'application-suggestions.json#shs'
                || ! in_array($proposal['source_key'] ?? null, $this->packageContract->expectedExclusions($programCode), true)) {
                continue;
            }
            $mapKey = 'strands'."\0".$proposal['source_namespace']."\0".$proposal['source_key'];
            $mapping = $mappings[$mapKey] ?? null;
            if ($mapping === null) {
                throw new BenchmarkDraftConflict('onprem_excluded_identity_missing', 'An excluded-only relationship has no exact source-qualified target catalog mapping.');
            }
            if ($mapping['entry']->is_active) {
                continue;
            }
            $key = $proposal['pathway']."\0".$proposal['source_namespace']."\0".$proposal['source_key'];
            if (! isset($baselineRows[$key]) || ($baselineRows[$key]['status'] ?? null) !== 'unreviewed') {
                throw new BenchmarkDraftConflict('onprem_excluded_relationship_missing', 'An inactive excluded relationship is not already present and unreviewed; the ordinary typed save cannot add an inactive catalog identity.');
            }
        }
    }

    private function assertExcludedRelationshipsRetained(AdmissionBenchmarkRevision $revision, array $sourceContent): void
    {
        $excludedKeys = [];
        foreach ($sourceContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            if (($proposal['pathway'] ?? null) === 'new'
                && ($proposal['source_namespace'] ?? null) === 'application-suggestions.json#shs'
                && in_array($proposal['source_key'] ?? null, ProductionDemoSuccessorPackage::EXCLUDED_ONLY_IDENTITIES, true)) {
                if (($proposal['status'] ?? null) !== 'unreviewed') {
                    throw new BenchmarkDraftConflict('onprem_excluded_relationship_rating', 'The 27 source exclusions must remain unreviewed and unrated.');
                }
                $excludedKeys[] = (string) $proposal['source_key'];
            }
        }
        $expected = $this->packageContract->expectedExclusions((string) $revision->draft->program->code);
        sort($excludedKeys, SORT_STRING);
        if ($excludedKeys !== $expected) {
            throw new BenchmarkDraftConflict('onprem_excluded_relationship_count', 'The exact program-specific excluded relationship identities are not present in the reviewed package.');
        }
        $draftContent = $revision->content ?? [];
        $previousRows = [];
        foreach ($draftContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            $key = ($proposal['pathway'] ?? '')."\0".($proposal['source_namespace'] ?? '')."\0".($proposal['source_key'] ?? '');
            $previousRows[$key] = $proposal;
        }
        foreach ($sourceContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            if (! in_array($proposal['source_key'] ?? null, $expected, true)
                || ($proposal['pathway'] ?? null) !== 'new'
                || ($proposal['source_namespace'] ?? null) !== 'application-suggestions.json#shs') {
                continue;
            }
            $key = $proposal['pathway']."\0".$proposal['source_namespace']."\0".$proposal['source_key'];
            if (! isset($previousRows[$key]) || ($previousRows[$key]['status'] ?? null) !== 'unreviewed') {
                throw new BenchmarkDraftConflict('onprem_excluded_relationship_missing', 'An excluded relationship is not already present and unreviewed; the ordinary typed save cannot add an inactive catalog identity.');
            }
        }
    }

    /** @param array<string,array<string,mixed>> $mappings */
    private function assertTargetIdentityPoolMatches(AdmissionBenchmarkRevision $revision, array $mappings): void
    {
        $identities = $revision->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [];
        $byEntryId = [];
        foreach ($identities as $identity) {
            $byEntryId[(int) $identity['source_entry_id']] = $identity;
        }
        $expected = array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included']);
        if (count($expected) !== 573 || count($byEntryId) !== 573) {
            throw new BenchmarkDraftConflict('onprem_target_identity_pool_incomplete', 'Each target draft must retain the exact 573 included target catalog identities.');
        }
        foreach ($expected as $mapping) {
            $entry = $mapping['entry'];
            $identity = $byEntryId[(int) $entry->id] ?? null;
            if (! is_array($identity) || (int) $identity['source_entry_version'] !== (int) $entry->version
                || $identity['pathway'] !== $entry->category
                || (int) ($identity['snapshot']['entry_id'] ?? 0) !== (int) $entry->id
                || (int) ($identity['snapshot']['version'] ?? 0) !== (int) $entry->version
                || ($identity['snapshot']['crosswalk']['source_namespace'] ?? null) !== $mapping['identity']['source_namespace']
                || ($identity['snapshot']['crosswalk']['source_key'] ?? null) !== $mapping['identity']['source_key']) {
                throw new BenchmarkDraftConflict('onprem_target_identity_pool_stale', 'A saved target identity snapshot no longer matches its exact mapped catalog entry and version.');
            }
        }
    }

    /** @param array<string,mixed> $package @param array<string,array<string,mixed>> $mappings @return array<string,array{program:Program,revision:AdmissionBenchmarkRevision,source_fingerprint_sha256:string}> */
    private function publishedRevisionMap(
        array $package,
        AdmissionBenchmarkSet $set,
        Institution $institution,
        AcademicCycle $cycle,
        array $mappings,
    ): array {
        $manifest = $set->publication_manifest_json;
        $pins = $manifest['programs'] ?? null;
        if (($manifest['protocol'] ?? null) !== 'successor-cmi-v1'
            || (int) ($manifest['institution_id'] ?? 0) !== (int) $institution->id
            || (int) ($manifest['academic_cycle_id'] ?? 0) !== (int) $cycle->id
            || (int) $set->predecessor_id !== (int) ($manifest['legacy_bridge']['set_id'] ?? 0)
            || ! is_array($pins) || count($pins) !== 13
            || ! hash_equals((string) $set->content_sha256, $set->computedContentDigest())) {
            throw new BenchmarkDraftConflict('onprem_published_manifest_invalid', 'The exact reviewed successor manifest is missing or has changed.');
        }
        $programIds = array_map('intval', array_keys($pins));
        $programs = Program::query()->where('institution_id', $institution->id)->whereIn('id', $programIds)->get()->keyBy('id');
        if ($programs->count() !== 13) {
            throw new BenchmarkDraftConflict('onprem_published_program_scope_invalid', 'The published successor no longer covers the exact 13 program identities.');
        }
        $targetRevisions = [];
        foreach ($pins as $programId => $pin) {
            $program = $programs->get((int) $programId);
            $code = $program?->code;
            if ($program === null || ! is_string($code) || ! isset($package['programs'][$code])
                || ! is_array($pin) || ! is_string($pin['revision_identity'] ?? null)
                || ! is_string($pin['content_sha256'] ?? null) || ! is_string($pin['source_sha256'] ?? null)) {
                throw new BenchmarkDraftConflict('onprem_published_pin_invalid', 'A published program pin has an unsupported source or target identity.');
            }
            $revision = AdmissionBenchmarkRevision::query()->with('draft')
                ->where('revision_identity', $pin['revision_identity'])->first();
            $draft = $revision?->draft;
            if ($revision === null || $draft === null
                || (int) $draft->institution_id !== (int) $institution->id
                || (int) $draft->academic_cycle_id !== (int) $cycle->id
                || (int) $draft->program_id !== (int) $program->id
                || (int) $draft->current_version !== (int) $revision->version
                || ! hash_equals((string) $revision->content_sha256, (string) $pin['content_sha256'])
                || ! hash_equals((string) $revision->content_sha256, $this->draftProtocol->contentDigest($revision->content ?? []))
                || ! hash_equals((string) $revision->feature_schema_digest, (string) $set->schema_sha256)) {
                throw new BenchmarkDraftConflict('onprem_published_revision_stale', "The {$code} published revision or current draft head changed before activation.");
            }
            $this->assertTargetRevision($revision, $package['programs'][$code], $mappings);
            $fingerprint = $this->sourceFingerprint->digest(
                (int) $institution->id,
                $revision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [],
                true,
            );
            if (! hash_equals((string) $pin['source_sha256'], $fingerprint)) {
                throw new BenchmarkDraftConflict('onprem_published_source_stale', "The {$code} exact target-source fingerprint changed before activation.");
            }
            $targetRevisions[$code] = [
                'program' => $program,
                'revision' => $revision,
                'source_fingerprint_sha256' => $fingerprint,
            ];
        }
        $targetCodes = array_keys($targetRevisions);
        sort($targetCodes, SORT_STRING);
        $expectedCodes = ProductionDemoSuccessorPackage::PROGRAM_CODES;
        sort($expectedCodes, SORT_STRING);
        if ($targetCodes !== $expectedCodes) {
            throw new BenchmarkDraftConflict('onprem_published_program_coverage', 'Published program pins do not cover the exact reviewed package.');
        }

        return $targetRevisions;
    }

    private function recordOrigins(
        array $package,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        AdmissionBenchmarkSet $set,
        ?AdmissionBenchmarkActivation $activation,
        array $targetRevisionMap,
        array $mappings,
        array $review,
        string $idempotencyKey,
        string $stage,
    ): int {
        if (! in_array($stage, ['published', 'activated'], true)
            || ($stage === 'published' && $activation !== null)
            || ($stage === 'activated' && $activation === null)) {
            throw new BenchmarkDraftConflict('onprem_origin_stage_invalid', 'The append-only origin stage must match separately authorized publication or activation.');
        }
        $mappingDigest = $this->packageContract->digest($this->mappingProjection($mappings));
        $targetDatabase = (string) DB::connection()->getDatabaseName();
        $targetDatabaseIdentity = $this->packageContract->currentDatabaseServerIdentityDigest();
        $rows = ProductionDemoBenchmarkOrigin::query()->where('target_institution_id', $institution->id)
            ->where('target_academic_cycle_id', $cycle->id)->where('source_package_sha256', $package['package_sha256'])
            ->where('stage', $stage)->orderBy('program_code')->lockForUpdate()->get();
        if ($rows->isNotEmpty()) {
            if ($rows->count() !== 13) {
                throw new BenchmarkDraftConflict('onprem_origin_partial', 'An immutable partial origin ledger blocks automatic reconstruction.');
            }
            foreach ($rows as $row) {
                $target = $targetRevisionMap[$row->program_code] ?? null;
                $source = $package['programs'][$row->program_code] ?? null;
                $activationMatches = $activation === null
                    ? $row->target_activation_id === null
                    : (int) $row->target_activation_id === (int) $activation->id;
                if ($target === null || $source === null || ! $activationMatches
                    || (int) $row->target_benchmark_set_id !== (int) $set->id
                    || (int) $row->target_program_id !== (int) $target['program']->id
                    || (int) $row->target_revision_id !== (int) $target['revision']->id
                    || $row->target_revision_identity !== $target['revision']->revision_identity
                    || ! hash_equals((string) $row->target_content_sha256, (string) $target['revision']->content_sha256)
                    || ! hash_equals((string) $row->target_source_fingerprint_sha256, (string) $target['source_fingerprint_sha256'])
                    || ! hash_equals((string) $row->target_database_identity_sha256, $targetDatabaseIdentity)
                    || ! hash_equals((string) $row->catalog_mapping_sha256, $mappingDigest)
                    || ! hash_equals((string) $row->source_content_sha256, (string) $source['source_content_sha256'])
                    || ! hash_equals((string) $row->source_fingerprint_sha256, (string) $source['source_fingerprint_sha256'])
                    || ! hash_equals((string) $row->source_set_content_sha256, (string) $package['source']['set_content_sha256'])
                    || $row->idempotency_key !== $idempotencyKey) {
                    throw new BenchmarkDraftConflict('onprem_origin_receipt_mismatch', 'Existing immutable package origins do not match this exact source-to-target replay.');
                }
            }

            return 13;
        }

        foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
            $source = $package['programs'][$code];
            $target = $targetRevisionMap[$code];
            ProductionDemoBenchmarkOrigin::query()->create([
                'stage' => $stage,
                'source_package_sha256' => $package['package_sha256'],
                'source_database' => $package['source']['database'],
                'source_database_identity_sha256' => $package['source']['database_identity_sha256'],
                'source_institution_id' => $package['source']['institution_id'],
                'source_institution_code' => $package['source']['institution_code'],
                'source_cycle_id' => $package['source']['cycle_id'],
                'source_cycle_code' => $package['source']['cycle_code'],
                'source_set_id' => $package['source']['set_id'],
                'source_set_version' => $package['source']['set_version'],
                'source_activation_id' => $package['source']['activation_id'],
                'source_program_id' => $source['source_program_id'],
                'program_code' => $code,
                'source_revision_identity' => $source['source_revision_identity'],
                'source_revision_id' => $source['source_revision_id'],
                'source_revision_version' => $source['source_revision_version'],
                'source_content_sha256' => $source['source_content_sha256'],
                'source_fingerprint_sha256' => $source['source_fingerprint_sha256'],
                'source_set_content_sha256' => $package['source']['set_content_sha256'],
                'source_schema_sha256' => $source['schema_sha256'],
                'target_institution_id' => $institution->id,
                'target_database' => $targetDatabase,
                'target_database_identity_sha256' => $targetDatabaseIdentity,
                'target_academic_cycle_id' => $cycle->id,
                'target_program_id' => $target['program']->id,
                'target_revision_id' => $target['revision']->id,
                'target_revision_identity' => $target['revision']->revision_identity,
                'target_content_sha256' => $target['revision']->content_sha256,
                'target_source_fingerprint_sha256' => $target['source_fingerprint_sha256'],
                'target_schema_sha256' => $set->schema_sha256,
                'target_benchmark_set_id' => $set->id,
                'target_activation_id' => $activation?->id,
                'source_export_actor_id' => $package['source']['export_actor_id'],
                'imported_by_user_id' => $actor->id,
                'catalog_mapping_sha256' => $mappingDigest,
                'excluded_relationships' => $source['excluded_relationships'],
                'idempotency_key' => $idempotencyKey,
                'created_at' => now(),
            ]);
        }
        $this->audit->handle('admission_benchmark.onprem_package.origin_recorded', [
            'stage' => $stage,
            'source_package_sha256' => $package['package_sha256'],
            'source_set_content_sha256' => $package['source']['set_content_sha256'],
            'target_institution_id' => $institution->id,
            'target_cycle_id' => $cycle->id,
            'target_set_id' => $set->id,
            'target_activation_id' => $activation?->id,
            'catalog_mapping_sha256' => $mappingDigest,
            'target_database_identity_sha256' => $targetDatabaseIdentity,
            'program_count' => 13,
        ], (string) $actor->id);

        return 13;
    }

    /** @return array{status:string,plan_sha256:string} */
    private function assertConfirmedPlan(array $preview, string $confirmedPlanDigest): array
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/D', $confirmedPlanDigest)
            || ! hash_equals((string) $preview['plan_sha256'], $confirmedPlanDigest)) {
            throw new BenchmarkDraftConflict('onprem_plan_stale', 'The exact reviewed source, current legacy activation, current draft heads, catalog mapping, actor, or target server changed. Preview again.');
        }

        return ['status' => (string) $preview['status'], 'plan_sha256' => $confirmedPlanDigest];
    }

    /** @param array<string,mixed> $review @return array<string,mixed> */
    private function legacyBridgeMetadata(array $review, string $planDigest): array
    {
        return [
            'activation_id' => (int) $review['legacy_activation']->id,
            'set_id' => (int) $review['legacy_set']->id,
            'set_content_sha256' => (string) $review['legacy_set']->content_sha256,
            'source_package_sha256' => (string) $review['package']['package_sha256'],
            'source_database_identity_sha256' => (string) $review['package']['source']['database_identity_sha256'],
            'target_database_identity_sha256' => (string) $review['target_identity']['target_database_identity_sha256'],
            'catalog_mapping_sha256' => (string) $review['mapping_sha256'],
            'reviewed_plan_sha256' => $planDigest,
            'target_connection' => (string) config('database.default'),
            'target_database' => (string) DB::connection()->getDatabaseName(),
        ];
    }

    private function validBridgeMetadata(mixed $bridge): bool
    {
        if (! is_array($bridge)) {
            return false;
        }
        $expectedKeys = [
            'activation_id', 'set_id', 'set_content_sha256', 'source_package_sha256',
            'source_database_identity_sha256', 'target_database_identity_sha256',
            'catalog_mapping_sha256', 'reviewed_plan_sha256', 'target_connection', 'target_database',
        ];
        $keys = array_keys($bridge);
        sort($keys, SORT_STRING);
        sort($expectedKeys, SORT_STRING);
        if ($keys !== $expectedKeys || ! is_int($bridge['activation_id']) || ! is_int($bridge['set_id'])) {
            return false;
        }
        foreach (['set_content_sha256', 'source_package_sha256', 'source_database_identity_sha256',
            'target_database_identity_sha256', 'catalog_mapping_sha256', 'reviewed_plan_sha256'] as $key) {
            if (! is_string($bridge[$key]) || ! preg_match('/\A[a-f0-9]{64}\z/D', $bridge[$key])) {
                return false;
            }
        }

        return is_string($bridge['target_connection']) && is_string($bridge['target_database']);
    }

    /** @param array<string,mixed> $package @param EloquentCollection<int,Program> $programs @param array<string,array<string,mixed>> $draftPins @param array<string,string> $targetFingerprints @return list<array<string,mixed>> */
    private function programSummary(array $package, EloquentCollection $programs, array $draftPins, array $targetFingerprints): array
    {
        $rows = [];
        foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
            $rows[] = [
                'code' => $code,
                'program_id' => (int) $programs->get($code)->id,
                'source_revision_identity' => $package['programs'][$code]['source_revision_identity'],
                'source_content_sha256' => $package['programs'][$code]['source_content_sha256'],
                'source_fingerprint_sha256' => $package['programs'][$code]['source_fingerprint_sha256'],
                'target_source_fingerprint_sha256' => $targetFingerprints[$code],
                'draft_id' => $draftPins[$code]['draft_id'],
                'draft_identity' => $draftPins[$code]['draft_identity'],
                'current_revision_identity' => $draftPins[$code]['baseline_revision_identity'],
                'current_revision_version' => $draftPins[$code]['baseline_version'],
                'current_revision_sha256' => $draftPins[$code]['baseline_content_sha256'],
                'included_relationships' => 564,
                'excluded_relationships' => count($package['programs'][$code]['excluded_relationships']),
            ];
        }

        return $rows;
    }

    private function unassignedRelationshipCount(array $package): int
    {
        $count = 0;
        foreach ($package['programs'] as $program) {
            foreach ($program['content'][BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] as $proposal) {
                if (($proposal['category'] ?? null) === null) {
                    $count++;
                }
            }
        }

        return $count;
    }

    private function profileNaturalKey(array $generation): string
    {
        return $this->packageContract->digest([
            'pattern' => $generation['pattern'] ?? null,
            'anchor' => $generation['anchor'] ?? null,
            'education_scenario' => $generation['education_scenario'] ?? null,
        ]);
    }

    private function profileIdentity(string $packageDigest, Program $program, AcademicCycle $cycle, int $index): string
    {
        $hex = substr(hash('sha256', implode(':', ['onprem-cmi-profile-v1', $packageDigest, $program->id, $cycle->id, $index])), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
    }

    private function draftKey(string $stage, string $importKey, string $packageDigest, string $programCode): string
    {
        return 'onprem-'.$stage.'-'.substr(hash('sha256', implode(':', [$importKey, $packageDigest, $programCode])), 0, 48);
    }

    private function actionKey(string $stage, string $importKey, string $packageDigest, int $institutionId, int $cycleId): string
    {
        return 'onprem-'.$stage.'-'.substr(hash('sha256', implode(':', [$importKey, $packageDigest, $institutionId, $cycleId])), 0, 48);
    }

    private function validateRequest(string $reason, string $idempotencyKey): string
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500 || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new InvalidArgumentException('The reviewed on-premise CMI import requires a reason and stable idempotency key.');
        }

        return $reason;
    }
}
