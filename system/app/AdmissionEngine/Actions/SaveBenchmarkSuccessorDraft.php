<?php

namespace App\AdmissionEngine\Actions;

use App\Admission\Support\CommandIdempotency;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorEducationIdentitySnapshot;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\AdmissionEngine\Support\SyntheticBenchmarkProfileGenerator;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class SaveBenchmarkSuccessorDraft
{
    public function __construct(
        private BenchmarkSuccessorDraftProtocol $protocol,
        private CommandIdempotency $idempotency,
        private RecordAuditEvent $audit,
        private SyntheticBenchmarkProfileGenerator $generator,
        private BenchmarkSuccessorEducationIdentitySnapshot $identitySnapshot,
        private UnreviewedCmiDefaults $educationDefaults,
    ) {}

    /**
     * @param  array<string,mixed>  $content
     * @param  array<int, array{pathway:string,source_entry_id:int,expected_entry_version:int}>  $pendingEducationIdentities
     * @param  list<array{source_revision_identity:string,settings:array<string,mixed>,selections:array<string,string>}>  $pendingProfileGenerations
     * @param  list<array{pathway:string,source_entry_id:int,expected_entry_version:int,source_namespace:string,source_key:string}>  $educationRelationshipSelections
     */
    public function handle(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        array $content,
        int $expectedVersion,
        string $reason,
        string $idempotencyKey,
        array $pendingEducationIdentities = [],
        array $pendingProfileGenerations = [],
        array $educationRelationshipSelections = [],
    ): AdmissionBenchmarkRevision {
        if ($pendingEducationIdentities !== [] || $pendingProfileGenerations !== []) {
            return $this->persistPendingEducationIdentities(
                $actor,
                $program,
                $cycle,
                $content,
                $expectedVersion,
                $reason,
                $idempotencyKey,
                $pendingEducationIdentities,
                $pendingProfileGenerations,
                $educationRelationshipSelections,
            );
        }

        return $this->persist(
            $actor, $program, $cycle, $content, $expectedVersion, $reason, $idempotencyKey, false, $educationRelationshipSelections,
        );
    }

    /** @param array<string,mixed> $content */
    public function handleResearchDefaults(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        array $content,
        int $expectedVersion,
        string $reason,
        string $idempotencyKey,
    ): AdmissionBenchmarkRevision {
        return $this->persist(
            $actor, $program, $cycle, $content, $expectedVersion, $reason, $idempotencyKey, false, [], true,
        );
    }

    /** @param array<string,mixed> $content */
    public function start(User $actor, Program $program, AcademicCycle $cycle, string $reason, string $idempotencyKey): AdmissionBenchmarkRevision
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500 || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new InvalidArgumentException('Starting a draft requires a reason and idempotency key.');
        }

        return $this->persist($actor, $program, $cycle, [], 0, $reason, 'start-'.hash('sha256', $idempotencyKey), true);
    }

    /** @param array<string,mixed> $content
     *  @param list<array<string,mixed>> $educationRelationshipSelections
     */
    private function persist(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        array $content,
        int $expectedVersion,
        string $reason,
        string $idempotencyKey,
        bool $start,
        array $educationRelationshipSelections = [],
        bool $researchDefaults = false,
    ): AdmissionBenchmarkRevision
    {
        $reason = trim($reason);
        if ($expectedVersion < 0 || mb_strlen($reason) > 500 || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new InvalidArgumentException('A draft save requires an expected version and idempotency key.');
        }
        $this->protocol->requireOutermostTransaction();

        try {
            return DB::transaction(function () use ($actor, $program, $cycle, $content, $expectedVersion, $reason, $idempotencyKey, $start, $educationRelationshipSelections, $researchDefaults): AdmissionBenchmarkRevision {
                $this->protocol->lockTimeout();
                [$freshActor, $lockedProgram, $lockedCycle] = $this->protocol->freshScope($actor, $program, $cycle);
                $authoringVersion = BenchmarkSuccessorDraftContent::version($content);
                BenchmarkSuccessorDraftContent::validate($content, $authoringVersion);
                $this->assertProposalProgram($content, $lockedProgram);
                $content = $this->protocol->persistedContent($content);
                $digest = $this->protocol->contentDigest($content);
                $draft = $start
                    ? $this->protocol->obtainDraft($lockedProgram, $lockedCycle)
                    : $this->protocol->existingDraft($lockedProgram, $lockedCycle);
                $payload = [
                    'content_sha256' => $digest,
                    'expected_version' => $expectedVersion,
                    'reason' => $reason,
                    'feature_schema_digest' => $draft->feature_schema_digest,
                    'target_definition_identity' => $draft->target_definition_identity,
                    'authoring_version' => $authoringVersion,
                    'digest_version' => 'canonical-json-sha256-v1',
                ];
                $normalizedRelationshipSelections = $this->normalizeRelationshipSelections($educationRelationshipSelections);
                if ($normalizedRelationshipSelections !== []) {
                    $payload['education_relationship_selections'] = $normalizedRelationshipSelections;
                }
                $operation = $this->idempotency->claim($freshActor, 'benchmark.successor.draft.save', (string) $draft->draft_identity, $payload, $idempotencyKey);
                $history = $this->protocol->verifiedCurrentChain($draft);
                $previous = $history['current'];
                if (isset($operation->payload['revision_identity'])) {
                    return AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
                        ->where('revision_identity', $operation->payload['revision_identity'])->firstOrFail();
                }
                if ((int) $draft->current_version !== $expectedVersion) {
                    throw new BenchmarkDraftConflict('draft_version_changed', 'A newer draft revision exists; review history before saving.');
                }
                if ($researchDefaults) {
                    $this->assertResearchDefaults($lockedProgram, $previous?->content ?? [], $content);
                } else {
                    $this->assertEducationRelationshipSelections(
                        $lockedProgram,
                        $previous?->content ?? [],
                        $content,
                        $normalizedRelationshipSelections,
                    );
                }
                $currentAuthoringVersion = $previous?->authoring_version ?? 'successor-json-v1';
                $isProfileUpgrade = $authoringVersion === 'successor-json-v3'
                    && in_array($currentAuthoringVersion, ['successor-json-v1', 'successor-json-v2'], true);
                $isSyntheticContextUpgrade = $authoringVersion === 'successor-json-v5'
                    && in_array($currentAuthoringVersion, ['successor-json-v1', 'successor-json-v2', 'successor-json-v3', 'successor-json-v4'], true);
                $isProposalUpgrade = $authoringVersion === 'successor-json-v6';
                if (! in_array($currentAuthoringVersion, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                    || ($currentAuthoringVersion !== $authoringVersion && ! $isProfileUpgrade && ! $isSyntheticContextUpgrade && ! $isProposalUpgrade)) {
                    throw new BenchmarkDraftConflict('draft_authoring_version_conflict', 'This save cannot change the draft authoring version.');
                }
                $this->guardSyntheticContextMutation($content, $previous, $currentAuthoringVersion);
                if ($isSyntheticContextUpgrade) {
                    $this->requireSyntheticContextEnabled();
                }
                $previousIdentities = in_array($currentAuthoringVersion, ['successor-json-v2', 'successor-json-v3', 'successor-json-v4', 'successor-json-v5', 'successor-json-v6'], true)
                    ? ($previous?->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [])
                    : [];
                $submittedIdentities = $content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [];
                if ($submittedIdentities !== $previousIdentities) {
                    throw new BenchmarkDraftConflict('source_identity_command_required', 'Unreviewed source identities can only be changed by the identity-capture command.');
                }
                $this->guardProfileHistory($content, $previous, $history['revisions'], false);

                $version = $expectedVersion + 1;
                $revision = AdmissionBenchmarkRevision::query()->create([
                    'revision_identity' => (string) Str::uuid(),
                    'draft_id' => $draft->id,
                    'version' => $version,
                    'actor_id' => $freshActor->id,
                    'old_content' => $previous?->content,
                    'content' => $content,
                    'feature_schema_json' => [],
                    'base_benchmark_set_id' => null,
                    'feature_schema_digest' => $draft->feature_schema_digest,
                    'target_definition_identity' => $draft->target_definition_identity,
                    'authoring_version' => $authoringVersion,
                    'digest_version' => 'canonical-json-sha256-v1',
                    'content_sha256' => $digest,
                    'predecessor_sha256' => $previous?->content_sha256,
                    'reason' => $reason,
                    'predecessor_revision_id' => $previous?->id,
                    'command_receipt' => (string) $operation->id,
                ]);
                $draft->forceFill(['current_version' => $version])->save();
                $operation->forceFill(['payload' => [...$operation->payload, 'revision_identity' => $revision->revision_identity]])->save();
                $this->audit->handle('admission_benchmark.successor.draft.saved', ['draft_identity' => $draft->draft_identity, 'revision_identity' => $revision->revision_identity, 'version' => $version, 'content_sha256' => $digest, 'reason' => $reason], (string) $freshActor->id);

                return $revision;
            });
        } catch (QueryException $exception) {
            $conflict = $this->protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                throw $conflict;
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string,mixed>  $content
     * @param  array<int, array{pathway:string,source_entry_id:int,expected_entry_version:int}>  $pendingEducationIdentities
     * @param  list<array<string,mixed>>  $pendingProfileGenerations
     * @param  list<array<string,mixed>>  $educationRelationshipSelections
     */
    private function persistPendingEducationIdentities(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        array $content,
        int $expectedVersion,
        string $reason,
        string $idempotencyKey,
        array $pendingEducationIdentities,
        array $pendingProfileGenerations,
        array $educationRelationshipSelections,
    ): AdmissionBenchmarkRevision
    {
        $reason = trim($reason);
        if ($expectedVersion < 0 || mb_strlen($reason) > 500 || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new InvalidArgumentException('A draft save requires an expected version and idempotency key.');
        }
        if ($pendingEducationIdentities !== []) {
            $pendingEducationIdentities = $this->normalizePendingEducationIdentities($pendingEducationIdentities);
        }
        $pendingProfileGenerations = $this->normalizePendingProfileGenerations($pendingProfileGenerations);
        if ($pendingProfileGenerations !== []) {
            if (isset($content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION])
                && $content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION] !== BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY) {
                throw new InvalidArgumentException('The synthetic generation marker is server-owned.');
            }
            $content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION] = BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY;
        }
        $this->protocol->requireOutermostTransaction();

        try {
            return DB::transaction(function () use ($actor, $program, $cycle, $content, $expectedVersion, $reason, $idempotencyKey, $pendingEducationIdentities, $pendingProfileGenerations, $educationRelationshipSelections): AdmissionBenchmarkRevision {
                $this->protocol->lockTimeout();
                [$freshActor, $lockedProgram, $lockedCycle] = $this->protocol->freshScope($actor, $program, $cycle);
                $draft = $this->protocol->existingDraft($lockedProgram, $lockedCycle);
                $normalizedRelationshipSelections = $this->normalizeRelationshipSelections($educationRelationshipSelections);
                $submittedAuthoringVersion = BenchmarkSuccessorDraftContent::version($content);
                BenchmarkSuccessorDraftContent::validate($content, $submittedAuthoringVersion);
                $this->assertProposalProgram($content, $lockedProgram);
                $submittedContent = $this->protocol->persistedContent($content);
                $normalContent = $submittedContent;
                unset($normalContent[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES]);
                $normalContent = $this->protocol->persistedContent($normalContent);
                $normalVersion = BenchmarkSuccessorDraftContent::version($normalContent);
                BenchmarkSuccessorDraftContent::validate($normalContent, $normalVersion);
                $payload = [
                    'command_version' => $pendingProfileGenerations === [] ? 'save-pending-education-identities-v1' : 'save-pending-profile-generations-v1',
                    'content_sha256' => $this->protocol->contentDigest($submittedContent),
                    'submitted_authoring_version' => $submittedAuthoringVersion,
                    'pending_education_identities' => $pendingEducationIdentities,
                    'expected_version' => $expectedVersion,
                    'reason' => $reason,
                    'feature_schema_digest' => $draft->feature_schema_digest,
                    'target_definition_identity' => $draft->target_definition_identity,
                    'authoring_version' => $normalVersion,
                ];
                if ($pendingProfileGenerations !== []) {
                    $payload['pending_profile_generations'] = $pendingProfileGenerations;
                }
                if ($normalizedRelationshipSelections !== []) {
                    $payload['education_relationship_selections'] = $normalizedRelationshipSelections;
                }
                $operation = $this->idempotency->claim(
                    $freshActor,
                    'benchmark.successor.draft.save',
                    (string) $draft->draft_identity,
                    $payload,
                    $idempotencyKey,
                );
                $history = $this->protocol->verifiedCurrentChain($draft);
                $previous = $history['current'];
                if (isset($operation->payload['revision_identity'])) {
                    return AdmissionBenchmarkRevision::query()
                        ->where('draft_id', $draft->id)
                        ->where('revision_identity', $operation->payload['revision_identity'])
                        ->where('command_receipt', (string) $operation->id)
                        ->firstOrFail();
                }
                if ((int) $draft->current_version !== $expectedVersion) {
                    throw new BenchmarkDraftConflict('draft_version_changed', 'A newer draft revision exists; review history before saving.');
                }
                $this->assertEducationRelationshipSelections(
                    $lockedProgram,
                    $previous?->content ?? [],
                    $normalContent,
                    $normalizedRelationshipSelections,
                );
                if ($pendingProfileGenerations !== []
                    && ! config('admission_engine.profile_generation_enabled', false)) {
                    throw new BenchmarkDraftConflict('synthetic_generation_disabled', 'Synthetic profile generation is not enabled for this environment.');
                }
                $currentAuthoringVersion = $previous?->authoring_version ?? 'successor-json-v1';
                $isProfileUpgrade = $submittedAuthoringVersion === 'successor-json-v3'
                    && in_array($currentAuthoringVersion, ['successor-json-v1', 'successor-json-v2'], true);
                $isGenerationUpgrade = $pendingProfileGenerations !== [] && $submittedAuthoringVersion === 'successor-json-v4'
                    && in_array($currentAuthoringVersion, ['successor-json-v1', 'successor-json-v2', 'successor-json-v3'], true);
                $isSyntheticContextUpgrade = $submittedAuthoringVersion === 'successor-json-v5'
                    && in_array($currentAuthoringVersion, ['successor-json-v1', 'successor-json-v2', 'successor-json-v3', 'successor-json-v4'], true);
                $isProposalUpgrade = $submittedAuthoringVersion === 'successor-json-v6';
                if (! in_array($currentAuthoringVersion, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                    || ($submittedAuthoringVersion !== $currentAuthoringVersion && ! $isProfileUpgrade && ! $isGenerationUpgrade && ! $isSyntheticContextUpgrade && ! $isProposalUpgrade)) {
                    throw new BenchmarkDraftConflict('draft_authoring_version_conflict', 'This save cannot change the draft authoring version.');
                }
                $this->guardSyntheticContextMutation($submittedContent, $previous, $currentAuthoringVersion);
                if ($isSyntheticContextUpgrade || (array_key_exists(BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, $submittedContent) && $this->syntheticContextAddsOrChanges(
                    $submittedContent[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT],
                    $previous?->content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT] ?? null,
                ))) {
                    $this->requireSyntheticContextEnabled();
                }
                $previousIdentities = in_array($currentAuthoringVersion, ['successor-json-v2', 'successor-json-v3', 'successor-json-v4', 'successor-json-v5', 'successor-json-v6'], true)
                    ? ($previous?->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [])
                    : [];
                $submittedIdentities = $submittedContent[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [];
                if ($submittedIdentities !== $previousIdentities) {
                    throw new BenchmarkDraftConflict('source_identity_command_required', 'Unreviewed source identities can only be changed by the identity-capture command.');
                }
                $selectedProfileIdentities = $pendingProfileGenerations === []
                    ? []
                    : $this->verifyPendingProfileGenerations($submittedContent, $previous, $history['revisions'], $pendingProfileGenerations);
                $this->guardProfileHistory($submittedContent, $previous, $history['revisions'], $pendingProfileGenerations !== [], $selectedProfileIdentities);
                $existingSourceIndexes = [];
                foreach ($previousIdentities as $index => $identity) {
                    $existingSourceIndexes[(int) $identity['source_entry_id']] = $index;
                }

                $sourceIds = array_column($pendingEducationIdentities, 'source_entry_id');
                $lockedEntries = EducationCatalogEntry::query()
                    ->where('institution_id', $lockedProgram->institution_id)
                    ->whereIn('id', $sourceIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                if ($lockedEntries->count() !== count($pendingEducationIdentities)) {
                    throw new BenchmarkDraftConflict('source_entry_unavailable', 'A selected education catalog entry is unavailable in this institution.');
                }

                foreach ($pendingEducationIdentities as $selection) {
                    $entry = $lockedEntries->get($selection['source_entry_id']);
                    if ($entry === null || ! $entry->is_active || $entry->category !== $selection['pathway']) {
                        throw new BenchmarkDraftConflict('source_entry_unavailable', 'A selected education catalog entry is unavailable in this institution.');
                    }
                    if ((int) $entry->version !== $selection['expected_entry_version']) {
                        throw new BenchmarkDraftConflict('source_entry_version_changed', 'A selected catalog entry changed. Refresh the unreviewed source pool before saving.');
                    }
                }
                foreach ($pendingEducationIdentities as $selection) {
                    $index = $existingSourceIndexes[$selection['source_entry_id']] ?? null;
                    if ($index !== null
                        && $previousIdentities[$index]['source_entry_version'] === $selection['expected_entry_version']) {
                        throw new BenchmarkDraftConflict('duplicate_source_identity', 'The selected source version is already in the unreviewed pool.');
                    }
                }

                $selectionsInLockOrder = $pendingEducationIdentities;
                usort(
                    $selectionsInLockOrder,
                    static fn (array $left, array $right): int => $left['source_entry_id'] <=> $right['source_entry_id'],
                );
                $capturedIdentities = [];
                foreach ($selectionsInLockOrder as $selection) {
                    $capturedIdentities[$selection['source_entry_id']] = $this->identitySnapshot->fromLockedEntry(
                        $lockedEntries->get($selection['source_entry_id']),
                    );
                }
                $identities = $previousIdentities;
                foreach ($pendingEducationIdentities as $selection) {
                    $index = $existingSourceIndexes[$selection['source_entry_id']] ?? null;
                    if ($index === null) {
                        $identities[] = $capturedIdentities[$selection['source_entry_id']];
                    } else {
                        $identities[$index] = $capturedIdentities[$selection['source_entry_id']];
                    }
                }

                $savedContent = $normalContent;
                if ($pendingEducationIdentities !== [] || array_key_exists(BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES, $submittedContent)) {
                    $savedContent[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] = $identities;
                }
                $savedContent = $this->protocol->persistedContent($savedContent);
                $savedAuthoringVersion = BenchmarkSuccessorDraftContent::version($savedContent);
                BenchmarkSuccessorDraftContent::validate($savedContent, $savedAuthoringVersion);
                $digest = $this->protocol->contentDigest($savedContent);
                $version = $expectedVersion + 1;
                $revision = AdmissionBenchmarkRevision::query()->create([
                    'revision_identity' => (string) Str::uuid(),
                    'draft_id' => $draft->id,
                    'version' => $version,
                    'actor_id' => $freshActor->id,
                    'old_content' => $previous?->content,
                    'content' => $savedContent,
                    'feature_schema_json' => [],
                    'base_benchmark_set_id' => null,
                    'feature_schema_digest' => $draft->feature_schema_digest,
                    'target_definition_identity' => $draft->target_definition_identity,
                    'authoring_version' => $savedAuthoringVersion,
                    'digest_version' => 'canonical-json-sha256-v1',
                    'content_sha256' => $digest,
                    'predecessor_sha256' => $previous?->content_sha256,
                    'reason' => $reason,
                    'predecessor_revision_id' => $previous?->id,
                    'command_receipt' => (string) $operation->id,
                ]);
                $draft->forceFill(['current_version' => $version])->save();
                $operation->forceFill(['payload' => [...$operation->payload, 'revision_identity' => $revision->revision_identity]])->save();
                $this->audit->handle('admission_benchmark.successor.draft.saved', [
                    'draft_identity' => $draft->draft_identity,
                    'revision_identity' => $revision->revision_identity,
                    'version' => $revision->version,
                    'content_sha256' => $digest,
                    'reason' => $reason,
                ], (string) $freshActor->id);

                return $revision;
            });
        } catch (QueryException $exception) {
            $conflict = $this->protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                throw $conflict;
            }

            throw $exception;
        }
    }

    /**
     * @param  list<array<string,mixed>>  $selections
     * @return list<array{pathway:string,source_entry_id:int,expected_entry_version:int,source_namespace:string,source_key:string}>
     */
    private function normalizeRelationshipSelections(array $selections): array
    {
        if (! array_is_list($selections)) {
            throw new InvalidArgumentException('Education relationship selections must be a list.');
        }

        $normalized = [];
        $seenIds = [];
        $seenTuples = [];
        foreach ($selections as $selection) {
            if (! is_array($selection)
                || array_diff(array_keys($selection), ['pathway', 'source_entry_id', 'expected_entry_version', 'source_namespace', 'source_key']) !== []
                || array_diff(['pathway', 'source_entry_id', 'expected_entry_version', 'source_namespace', 'source_key'], array_keys($selection)) !== []
                || ! in_array($selection['pathway'], ['new', 'transferee'], true)
                || ! is_string($selection['source_namespace']) || $selection['source_namespace'] === '' || mb_strlen($selection['source_namespace']) > 255
                || ! is_string($selection['source_key']) || $selection['source_key'] === '' || mb_strlen($selection['source_key']) > 255) {
                throw new InvalidArgumentException('Education relationship selections must identify an exact pathway, catalog entry and source tuple.');
            }
            $sourceEntryId = $this->positiveInteger($selection['source_entry_id']);
            $expectedEntryVersion = $this->positiveInteger($selection['expected_entry_version']);
            if ($sourceEntryId === null || $expectedEntryVersion === null) {
                throw new InvalidArgumentException('Education relationship selections require positive entry and version values.');
            }
            $tuple = implode("\0", [$selection['pathway'], $selection['source_namespace'], $selection['source_key']]);
            if (isset($seenIds[$sourceEntryId]) || isset($seenTuples[$tuple])) {
                throw new BenchmarkDraftConflict('duplicate_relationship_selection', 'An exact education source may be selected only once per save.');
            }
            $seenIds[$sourceEntryId] = true;
            $seenTuples[$tuple] = true;
            $normalized[] = [
                'pathway' => $selection['pathway'],
                'source_entry_id' => $sourceEntryId,
                'expected_entry_version' => $expectedEntryVersion,
                'source_namespace' => $selection['source_namespace'],
                'source_key' => $selection['source_key'],
            ];
        }

        usort($normalized, static fn (array $left, array $right): int =>
            [$left['pathway'], $left['source_namespace'], $left['source_key']] <=> [$right['pathway'], $right['source_namespace'], $right['source_key']]);

        return $normalized;
    }

    /**
     * @param  array<string,mixed>  $previous
     * @param  array<string,mixed>  $submitted
     * @param  list<array{pathway:string,source_entry_id:int,expected_entry_version:int,source_namespace:string,source_key:string}>  $selections
     */
    private function assertEducationRelationshipSelections(
        Program $program,
        array $previous,
        array $submitted,
        array $selections,
    ): void {
        $key = static fn (array $row): string => implode("\0", [
            $row['pathway'],
            $row['source_namespace'],
            $row['source_key'],
        ]);
        $previousRows = [];
        foreach ($previous[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $row) {
            $previousRows[$key($row)] = $row;
        }
        $proposedRows = [];
        foreach ($submitted[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $row) {
            $proposedRows[$key($row)] = $row;
        }
        $pinsByTuple = [];
        foreach ($selections as $selection) {
            $tuple = $selection['pathway']."\0".$selection['source_namespace']."\0".$selection['source_key'];
            if (! isset($proposedRows[$tuple])) {
                throw new BenchmarkDraftConflict('relationship_selection_unproposed', 'Every selected catalog source must match a proposed relationship in this save.');
            }
            $pinsByTuple[$tuple] = $selection;
        }
        foreach ($proposedRows as $tuple => $_row) {
            if (! isset($previousRows[$tuple]) && ! isset($pinsByTuple[$tuple])) {
                throw new BenchmarkDraftConflict('relationship_selection_required', 'A newly added education relationship requires a current catalog selection. Refresh and select the exact source before saving.');
            }
        }
        if ($selections === []) {
            return;
        }

        $sourceEntryIds = array_column($selections, 'source_entry_id');
        $entries = EducationCatalogEntry::query()
            ->where('institution_id', $program->institution_id)
            ->whereIn('id', $sourceEntryIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'category', 'version', 'is_active', 'qualification_level'])
            ->keyBy(static fn (EducationCatalogEntry $entry): int => (int) $entry->id);
        if ($entries->count() !== count($selections)) {
            throw new BenchmarkDraftConflict('relationship_source_unavailable', 'A selected education source is unavailable in this institution.');
        }
        $crosswalks = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $program->institution_id)
            ->whereIn('education_catalog_entry_id', $sourceEntryIds)
            ->orderBy('education_catalog_entry_id')
            ->lockForUpdate()
            ->get(['education_catalog_entry_id', 'source_namespace', 'source_key'])
            ->keyBy(static fn (object $source): int => (int) $source->education_catalog_entry_id);
        foreach ($selections as $selection) {

            $entry = $entries->get($selection['source_entry_id']);
            $crosswalk = $crosswalks->get($selection['source_entry_id']);
            $pathwayCategory = $selection['pathway'] === 'new' ? 'strands' : 'previous_courses';
            $namespace = $crosswalk?->source_namespace ?? 'education-catalog-entry';
            $sourceKey = $crosswalk?->source_key ?? (string) $entry->id;
            if (! $entry->is_active || $entry->category !== $pathwayCategory
                || $namespace !== $selection['source_namespace'] || $sourceKey !== $selection['source_key']
                || (int) $entry->version !== $selection['expected_entry_version']
                || ($selection['pathway'] === 'transferee' && $entry->qualification_level !== 'bachelor')) {
                throw new BenchmarkDraftConflict('relationship_source_changed', 'A selected education source changed or is no longer an active matching catalog choice. Refresh the picker and review the relationship before saving.');
            }
        }
    }


    /**
     * @param  array<string,mixed>  $previous
     * @param  array<string,mixed>  $submitted
     */
    private function assertResearchDefaults(Program $program, array $previous, array $submitted): void
    {
        $canonicalContent = $this->educationDefaults->forProgram((string) $program->code);
        if ($previous === []) {
            if ($this->protocol->contentDigest($submitted) !== $this->protocol->contentDigest($canonicalContent)) {
                throw new BenchmarkDraftConflict('research_default_not_canonical', 'Initial research defaults must match the complete maintained source.');
            }
        } else {
            $relationshipKey = [BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => true];
            if ($this->protocol->contentDigest(array_diff_key($previous, $relationshipKey))
                !== $this->protocol->contentDigest(array_diff_key($submitted, $relationshipKey))) {
                throw new BenchmarkDraftConflict('research_defaults_not_additive', 'Education completion cannot change unrelated authored content.');
            }
        }
        $key = static fn (array $row): string => implode("\0", [
            $row['pathway'],
            $row['source_namespace'],
            $row['source_key'],
        ]);
        $previousRows = [];
        foreach ($previous[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $row) {
            $previousRows[$key($row)] = $row;
        }
        $submittedRows = [];
        foreach ($submitted[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $row) {
            $submittedRows[$key($row)] = $row;
        }
        foreach ($previousRows as $identity => $row) {
            if (! isset($submittedRows[$identity])
                || $this->protocol->contentDigest($submittedRows[$identity]) !== $this->protocol->contentDigest($row)) {
                throw new BenchmarkDraftConflict('research_defaults_not_additive', 'Research defaults cannot remove or overwrite an existing education relationship judgment.');
            }
        }

        $canonicalRows = [];
        foreach ($canonicalContent['education_relationship_proposals'] as $row) {
            $canonicalRows[$key($row)] = $row;
        }
        foreach ($submittedRows as $identity => $row) {
            if (isset($previousRows[$identity])) {
                continue;
            }
            $canonical = $canonicalRows[$identity] ?? null;
            if ($canonical === null
                || $this->protocol->contentDigest($canonical) !== $this->protocol->contentDigest($row)) {
                throw new BenchmarkDraftConflict('research_default_not_canonical', 'Research defaults may append only exact unreviewed rows for this maintained program.');
            }
        }
    }
    /** @param array<string,mixed> $content */
    private function assertProposalProgram(array $content, Program $program): void
    {
        if (array_key_exists(BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL, $content)
            && ($content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL]['program_code'] ?? null) !== $program->code) {
            throw new BenchmarkDraftConflict('proposal_program_mismatch', 'The starting proposal belongs to a different maintained program.');
        }
    }

    /** @param array<string,mixed> $content */
    private function guardSyntheticContextMutation(array $content, ?AdmissionBenchmarkRevision $previous, string $currentVersion): void
    {
        if (! array_key_exists(BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, $content)) {
            return;
        }

        if (! in_array($currentVersion, ['successor-json-v5', 'successor-json-v6'], true)) {
            $this->requireSyntheticContextEnabled();

            return;
        }

        if ($this->syntheticContextAddsOrChanges(
            $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT],
            $previous?->content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT] ?? null,
        )) {
            $this->requireSyntheticContextEnabled();
        }
    }

    /** @param array<string,mixed>|null $previous */
    private function syntheticContextAddsOrChanges(array $submitted, ?array $previous): bool
    {
        $previousSelections = $previous['profiles'] ?? [];
        foreach ($submitted['profiles'] as $identity => $selection) {
            if (! array_key_exists($identity, $previousSelections) || $previousSelections[$identity] !== $selection) {
                return true;
            }
        }

        return false;
    }

    private function requireSyntheticContextEnabled(): void
    {
        if (! config('admission_engine.cmi_enabled', false)) {
            throw new BenchmarkDraftConflict('synthetic_cmi_disabled', 'Synthetic CMI context authoring is not enabled for this environment.');
        }
    }

    /**
     * @param  array<string,mixed>  $content
     * @param  Collection<int,AdmissionBenchmarkRevision>  $history
     * @param  list<array<string,mixed>>  $batches
     * @return list<string> selected profile UUIDs
     */
    private function verifyPendingProfileGenerations(array $content, ?AdmissionBenchmarkRevision $previous, Collection $history, array $batches): array
    {
        $profiles = $content[BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        if (! is_array($profiles) || ($content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION] ?? null) !== BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY) {
            throw new BenchmarkDraftConflict('synthetic_generation_provenance_invalid', 'Generated profiles require the server-owned v4 marker and profile map.');
        }
        $currentProfiles = $previous?->content[BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        $currentProfiles = is_array($currentProfiles) ? $currentProfiles : [];
        $knownCandidates = [];
        foreach ($currentProfiles as $profile) {
            $candidateId = $profile['generation']['candidate_id'] ?? null;
            if (is_string($candidateId)) {
                $knownCandidates[$candidateId] = true;
            }
        }
        $selectedIds = [];
        $selectedCandidates = [];
        foreach ($batches as $batch) {
            $source = $history->firstWhere('revision_identity', $batch['source_revision_identity']);
            if ($source === null || ! in_array($source->authoring_version, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                || $source->content_sha256 === null
                || ! hash_equals((string) $source->content_sha256, $this->protocol->contentDigest($source->content ?? []))) {
                throw new BenchmarkDraftConflict('synthetic_generation_source_invalid', 'The selected generator source is not an intact history revision.');
            }
            $preview = $this->generator->generate(
                $source->content ?? [],
                $batch['settings'],
                (string) $source->revision_identity,
                (string) $source->content_sha256,
            );
            $candidateMap = [];
            foreach ($preview['candidates'] as $candidate) {
                $candidateMap[$candidate['candidate_id']] = $candidate;
            }
            foreach ($batch['selections'] as $profileIdentity => $candidateId) {
                if (isset($selectedIds[$profileIdentity]) || isset($selectedCandidates[$candidateId]) || isset($knownCandidates[$candidateId])) {
                    throw new BenchmarkDraftConflict('duplicate_generated_candidate', 'A synthetic candidate may be added only once to this draft.');
                }
                if (array_key_exists($profileIdentity, $currentProfiles)) {
                    throw new BenchmarkDraftConflict('duplicate_profile_identity', 'A generated profile must use a new profile identity.');
                }
                $candidate = $candidateMap[$candidateId] ?? null;
                $profile = $profiles[$profileIdentity] ?? null;
                if ($candidate === null || ! $candidate['can_add'] || ! is_array($profile) || ! is_array($profile['generation'] ?? null)
                    || ! hash_equals(
                        $this->protocol->contentDigest($candidate['generation']),
                        $this->protocol->contentDigest($profile['generation']),
                    )) {
                    throw new BenchmarkDraftConflict('synthetic_generation_provenance_invalid', 'The submitted candidate provenance does not match its pinned server preview.');
                }
                $selectedIds[$profileIdentity] = true;
                $selectedCandidates[$candidateId] = true;
            }
        }

        return array_keys($selectedIds);
    }

    /**
     * @param  array<string,mixed>  $content
     * @param  Collection<int,AdmissionBenchmarkRevision>  $history
     * @param  list<string>  $selectedIds
     */
    private function guardProfileHistory(array $content, ?AdmissionBenchmarkRevision $previous, Collection $history, bool $generationCommand, array $selectedIds = []): void
    {
        $profiles = $content[BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        if (! is_array($profiles)) {
            return;
        }
        $currentProfiles = $previous?->content[BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        $currentProfiles = is_array($currentProfiles) ? $currentProfiles : [];
        $selected = array_fill_keys($selectedIds, true);
        $historicalIds = [];
        foreach ($history as $revision) {
            foreach (($revision->content[BenchmarkSuccessorDraftContent::PROFILES] ?? []) as $identity => $_profile) {
                $historicalIds[(string) $identity] = true;
            }
        }
        foreach ($profiles as $identity => $profile) {
            $identity = (string) $identity;
            if (isset($historicalIds[$identity]) && ! isset($currentProfiles[$identity])) {
                throw new BenchmarkDraftConflict('retired_profile_identity', 'A historical profile identity cannot be reused after removal.');
            }
            $oldGeneration = $currentProfiles[$identity]['generation'] ?? null;
            $newGeneration = $profile['generation'] ?? null;
            if ($oldGeneration !== null && (! is_array($newGeneration)
                || ! hash_equals($this->protocol->contentDigest($oldGeneration), $this->protocol->contentDigest($newGeneration)))) {
                throw new BenchmarkDraftConflict('generated_provenance_immutable', 'Generated profile provenance cannot be changed by an ordinary edit.');
            }
            if ($newGeneration !== null && $oldGeneration === null && (! $generationCommand || ! isset($selected[$identity]))) {
                throw new BenchmarkDraftConflict('synthetic_generation_command_required', 'New generated provenance requires a verified generation command.');
            }
            if (isset($selected[$identity]) && $oldGeneration !== null) {
                throw new BenchmarkDraftConflict('duplicate_generated_candidate', 'A generated profile identity already exists.');
            }
        }
    }

    /** @param list<array<string,mixed>> $batches @return list<array<string,mixed>> */
    private function normalizePendingProfileGenerations(array $batches): array
    {
        if (! array_is_list($batches)) {
            throw new InvalidArgumentException('Pending profile generations must be a list.');
        }
        $normalized = [];
        foreach ($batches as $batch) {
            if (! is_array($batch) || array_diff(array_keys($batch), ['source_revision_identity', 'settings', 'selections']) !== []
                || array_diff(['source_revision_identity', 'settings', 'selections'], array_keys($batch)) !== []
                || ! is_string($batch['source_revision_identity']) || ! preg_match('/\\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\\z/D', $batch['source_revision_identity'])
                || ! is_array($batch['settings']) || ! is_array($batch['selections']) || $batch['selections'] === []) {
                throw new InvalidArgumentException('A pending profile generation batch is malformed.');
            }
            $selections = [];
            foreach ($batch['selections'] as $profileIdentity => $candidateId) {
                if (! is_string($profileIdentity) || ! preg_match('/\\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\\z/D', $profileIdentity)
                    || ! is_string($candidateId) || ! preg_match('/\\A[0-9a-f]{64}\\z/D', $candidateId)) {
                    throw new InvalidArgumentException('Pending generation selections require new profile UUIDs and candidate IDs.');
                }
                $selections[$profileIdentity] = $candidateId;
            }
            $normalized[] = [
                'source_revision_identity' => $batch['source_revision_identity'],
                'settings' => $batch['settings'],
                'selections' => $selections,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array{pathway:string,source_entry_id:int,expected_entry_version:int}>  $selections
     * @return array<int, array{pathway:string,source_entry_id:int,expected_entry_version:int}>
     */
    private function normalizePendingEducationIdentities(array $selections): array
    {
        if (! array_is_list($selections)) {
            throw new InvalidArgumentException('Pending education identities must be a list.');
        }

        $normalized = [];
        $seenSourceIds = [];
        foreach ($selections as $selection) {
            if (! is_array($selection)
                || array_diff(array_keys($selection), ['pathway', 'source_entry_id', 'expected_entry_version']) !== []
                || ! in_array($selection['pathway'] ?? null, ['strands', 'previous_courses'], true)) {
                throw new InvalidArgumentException('Pending education identities must contain only a pathway, source entry ID, and expected entry version.');
            }
            $sourceEntryId = $this->positiveInteger($selection['source_entry_id'] ?? null);
            $expectedEntryVersion = $this->positiveInteger($selection['expected_entry_version'] ?? null);
            if ($sourceEntryId === null || $expectedEntryVersion === null) {
                throw new InvalidArgumentException('Pending education identities require positive integer source and version values.');
            }
            if (isset($seenSourceIds[$sourceEntryId])) {
                throw new BenchmarkDraftConflict('duplicate_source_identity', 'A source entry may be selected only once per save.');
            }
            $seenSourceIds[$sourceEntryId] = true;
            $normalized[] = [
                'pathway' => $selection['pathway'],
                'source_entry_id' => $sourceEntryId,
                'expected_entry_version' => $expectedEntryVersion,
            ];
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('At least one pending education identity is required.');
        }

        return $normalized;
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (! is_string($value) || $value === '' || ! ctype_digit($value)) {
            return null;
        }
        $integer = (int) $value;

        return $integer > 0 ? $integer : null;
    }
}
