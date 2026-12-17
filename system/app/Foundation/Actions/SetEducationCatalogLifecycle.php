<?php

namespace App\Foundation\Actions;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SetEducationCatalogLifecycle
{
    private const array CATEGORIES = ['schools', 'strands', 'previous_courses'];

    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly RecordAuditEvent $audit,
    ) {}

    /**
     * @param  list<int|string>  $selectedIds
     * @param  array<int|string, int|string>  $expectedVersions  Expected version keyed by entry ID.
     * @return list<EducationCatalogEntry>
     */
    public function handle(
        User $actor,
        Institution $institution,
        string $category,
        array $selectedIds,
        array $expectedVersions,
        bool $active,
        string $idempotencyKey,
    ): array {
        $institutionId = (int) $institution->getKey();
        $command = $this->canonicalize($category, $selectedIds, $expectedVersions, $idempotencyKey);
        $freshActor = User::query()->find($actor->getKey());

        if ($freshActor === null) {
            throw new AuthorizationException('Education catalog authority is required.');
        }

        $requestHash = hash('sha256', json_encode([
            'institution_id' => $institutionId,
            'category' => $category,
            'selected' => array_map(
                static fn (int $id): array => ['id' => $id, 'expected_version' => $command['expected_versions'][$id]],
                $command['selected_ids'],
            ),
            'active' => $active,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($freshActor, $institutionId, $category, $command, $active, $requestHash): array {
            Institution::query()->lockForUpdate()->findOrFail($institutionId);

            if (! $this->authorized($freshActor, $institutionId)) {
                throw new AuthorizationException('Education catalog authority is no longer active.');
            }

            $receipt = DB::table('education_catalog_lifecycle_receipts')
                ->where('institution_id', $institutionId)
                ->where('actor_user_id', $freshActor->getKey())
                ->where('idempotency_key', $command['idempotency_key'])
                ->lockForUpdate()
                ->first();

            if ($receipt !== null) {
                if (! hash_equals((string) $receipt->request_hash, $requestHash)) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'This key was already used for a different catalog lifecycle command.',
                    ]);
                }

                return $this->hydrateSnapshot((string) $receipt->result_snapshot);
            }

            $entries = EducationCatalogEntry::query()
                ->where('institution_id', $institutionId)
                ->where('category', $category)
                ->whereIn('id', $command['selected_ids'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($entries->count() !== count($command['selected_ids'])) {
                throw ValidationException::withMessages([
                    'selected_ids' => 'One or more selected catalog entries no longer exist in this institution and category.',
                ]);
            }

            foreach ($entries as $entry) {
                if ((int) $entry->version !== $command['expected_versions'][(int) $entry->getKey()]) {
                    throw ValidationException::withMessages([
                        'expected_versions' => 'A selected catalog entry changed after selection. Reload and review all selected entries.',
                    ]);
                }
            }
            if ($active && $category === 'strands' && $entries->contains(
                static fn (EducationCatalogEntry $entry): bool => (
                    (! is_string($entry->acronym) || trim($entry->acronym) === '')
                    && (! is_string($entry->demo_label) || trim($entry->demo_label) === '')
                ),
            )) {
                throw ValidationException::withMessages([
                    'selected_ids' => 'Every strand must have an explicit acronym or demo label before activation.',
                ]);
            }

            $fields = ['id', 'category', 'name', 'acronym', 'demo_label', 'classification', 'aliases', 'address', 'is_active', 'version'];
            $before = $entries->map(static fn (EducationCatalogEntry $entry): array => $entry->only($fields))->all();
            $after = [];
            $results = [];

            foreach ($entries as $entry) {
                $entry->fill([
                    'is_active' => $active,
                    'version' => (int) $entry->version + 1,
                    'updated_by_user_id' => $freshActor->getKey(),
                ])->save();
                $after[] = $entry->only($fields);
                $results[] = $entry->getAttributes();
            }

            $this->audit->handle('setup.education_catalog_lifecycle_set', [
                'institution_id' => $institutionId,
                'category' => $category,
                'active' => $active,
                'selected_ids' => $command['selected_ids'],
                'before' => $before,
                'after' => $after,
                'payload_hash' => $requestHash,
            ], (string) $freshActor->getKey());

            DB::table('education_catalog_lifecycle_receipts')->insert([
                'institution_id' => $institutionId,
                'actor_user_id' => $freshActor->getKey(),
                'idempotency_key' => $command['idempotency_key'],
                'request_hash' => $requestHash,
                'result_snapshot' => json_encode($results, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return array_map(static function (array $snapshot): EducationCatalogEntry {
                return (new EducationCatalogEntry)->newFromBuilder($snapshot);
            }, $results);
        });
    }

    /**
     * @param  list<int|string>  $selectedIds
     * @param  array<int|string, int|string>  $expectedVersions
     * @return array{selected_ids: list<int>, expected_versions: array<int, int>, idempotency_key: string}
     */
    private function canonicalize(
        string $category,
        array $selectedIds,
        array $expectedVersions,
        string $idempotencyKey,
    ): array {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw ValidationException::withMessages(['category' => 'Select a supported education catalog.']);
        }

        if (! array_is_list($selectedIds) || $selectedIds === []) {
            throw ValidationException::withMessages(['selected_ids' => 'Select one or more catalog entries explicitly.']);
        }

        $ids = [];
        foreach ($selectedIds as $index => $value) {
            $id = $this->positiveInteger($value);
            if ($id === null) {
                throw ValidationException::withMessages(["selected_ids.$index" => 'Each selected catalog ID must be a positive integer.']);
            }
            if (isset($ids[$id])) {
                throw ValidationException::withMessages(["selected_ids.$index" => 'A catalog entry may be selected only once.']);
            }
            $ids[$id] = true;
        }

        $versions = [];
        foreach ($expectedVersions as $key => $value) {
            $id = $this->positiveInteger($key);
            $version = $this->positiveInteger($value);
            if ($id === null || $version === null || ! isset($ids[$id])) {
                throw ValidationException::withMessages(['expected_versions' => 'Provide one positive expected version for every selected catalog entry and no others.']);
            }
            $versions[$id] = $version;
        }

        if (count($versions) !== count($ids)) {
            throw ValidationException::withMessages(['expected_versions' => 'Provide one positive expected version for every selected catalog entry.']);
        }

        $key = trim($idempotencyKey);
        if ($key === '' || mb_strlen($key) > 128) {
            throw ValidationException::withMessages(['idempotency_key' => 'Provide a valid catalog lifecycle command key.']);
        }

        $normalizedIds = array_keys($ids);
        sort($normalizedIds, SORT_NUMERIC);
        ksort($versions, SORT_NUMERIC);

        return [
            'selected_ids' => $normalizedIds,
            'expected_versions' => $versions,
            'idempotency_key' => $key,
        ];
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer > 0 ? $integer : null;
    }

    private function authorized(User $actor, int $institutionId): bool
    {
        return $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => $institutionId,
        ])->allowed;
    }

    /** @return list<EducationCatalogEntry> */
    private function hydrateSnapshot(string $snapshot): array
    {
        $entries = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($entries) || ! array_is_list($entries)) {
            throw new \UnexpectedValueException('The catalog lifecycle receipt snapshot is invalid.');
        }

        return array_map(static function (array $entry): EducationCatalogEntry {
            return (new EducationCatalogEntry)->newFromBuilder($entry);
        }, $entries);
    }
}
