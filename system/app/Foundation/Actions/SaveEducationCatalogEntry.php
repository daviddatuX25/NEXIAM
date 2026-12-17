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

final class SaveEducationCatalogEntry
{
    private const array CATEGORIES = ['schools', 'strands', 'previous_courses'];

    private const string IMPORT_CHILD_KEY_PREFIX = '__education_import_child__:';

    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly RecordAuditEvent $audit,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function handle(array $attributes, User $actor, Institution $institution): EducationCatalogEntry
    {
        return $this->save($attributes, $actor, $institution, false, false);
    }

    /** @param array<string, mixed> $attributes */
    public function handleImportChild(
        array $attributes,
        User $actor,
        Institution $institution,
        string $importIdempotencyKey,
        int $rowIndex,
    ): EducationCatalogEntry {
        $attributes['idempotency_key'] = self::IMPORT_CHILD_KEY_PREFIX.hash('sha256', $importIdempotencyKey."\0".$rowIndex);

        return $this->save($attributes, $actor, $institution, true, false);
    }

    /** @param array<string, mixed> $attributes */
    public function handleVerifiedSourceImportChild(
        array $attributes,
        User $actor,
        Institution $institution,
        string $importIdempotencyKey,
        int $rowIndex,
    ): EducationCatalogEntry {
        $attributes['idempotency_key'] = self::IMPORT_CHILD_KEY_PREFIX.hash('sha256', $importIdempotencyKey."\0".$rowIndex);

        return $this->save($attributes, $actor, $institution, true, true);
    }

    /** @param array<string, mixed> $attributes */
    private function save(
        array $attributes,
        User $actor,
        Institution $institution,
        bool $importChild,
        bool $verifiedSource,
    ): EducationCatalogEntry {
        $institutionId = (int) $institution->getKey();
        if (isset($attributes['institution_id']) && (int) $attributes['institution_id'] !== $institutionId) {
            throw new AuthorizationException('Catalog institution scope does not match the authorized institution.');
        }
        $data = $this->canonicalize($attributes, $verifiedSource, $importChild && ! $verifiedSource);
        if (! $importChild && str_starts_with($data['idempotency_key'], self::IMPORT_CHILD_KEY_PREFIX)) {
            throw ValidationException::withMessages(['idempotency_key' => 'This command key is reserved for internal catalog import rows.']);
        }
        $freshActor = User::query()->find($actor->getKey());
        if ($freshActor === null || ! $this->authorized($freshActor, $institutionId)) {
            throw new AuthorizationException('Education catalog authority is required.');
        }
        $idempotencyKey = $data['idempotency_key'];
        $requestHash = hash('sha256', json_encode([
            'institution_id' => $institutionId,
            'entry_id' => $data['id'],
            'expected_version' => $data['expected_version'],
            'entry' => $data['entry'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($freshActor, $institutionId, $data, $idempotencyKey, $requestHash, $verifiedSource): EducationCatalogEntry {
            $lockedInstitution = Institution::query()->lockForUpdate()->findOrFail($institutionId);
            if (! $this->authorized($freshActor, $institutionId)) {
                throw new AuthorizationException('Education catalog authority is no longer active.');
            }
            $receipt = DB::table('education_catalog_command_receipts')
                ->where('institution_id', $institutionId)
                ->where('actor_user_id', $freshActor->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()->first();
            if ($receipt !== null) {
                if (! hash_equals($receipt->request_hash, $requestHash)) {
                    throw ValidationException::withMessages(['idempotency_key' => 'This key was already used for a different catalog command.']);
                }

                return (new EducationCatalogEntry)->newFromBuilder((array) json_decode($receipt->result_snapshot, true, 512, JSON_THROW_ON_ERROR));
            }

            $entry = $data['id'] === null
                ? null
                : EducationCatalogEntry::query()->where('institution_id', $institutionId)->lockForUpdate()->find($data['id']);
            if ($data['id'] !== null && ($entry === null || $entry->category !== $data['entry']['category'])) {
                throw ValidationException::withMessages(['id' => 'The catalog entry does not exist in this institution and category.']);
            }
            $currentVersion = (int) ($entry?->version ?? 0);
            if ($currentVersion !== $data['expected_version']) {
                throw ValidationException::withMessages(['expected_version' => 'This catalog entry changed after it was opened. Reload and review before saving.']);
            }
            if ($entry?->demo_label !== null
                && array_key_exists('acronym', $data['entry'])
                && $data['entry']['acronym'] !== null
                && ! array_key_exists('demo_label', $data['entry'])) {
                throw ValidationException::withMessages(['demo_label' => 'Explicitly clear the demo label when recording an official acronym.']);
            }

            $metadataFields = ['qualification_level', 'discipline_code', 'discipline_name', 'classification_provenance'];
            $before = $entry?->only(['category', 'name', 'acronym', 'demo_label', 'classification', 'aliases', 'address', ...$metadataFields, 'is_active', 'version']);
            $unchanged = $entry !== null && $this->contentMatches($entry, $data['entry']);
            if (! $unchanged) {
                $entry ??= new EducationCatalogEntry(['institution_id' => $lockedInstitution->getKey()]);
                $entryData = $data['entry'];
                if ($data['entry']['category'] === 'previous_courses') {
                    $currentProvenance = is_array($entry->classification_provenance) ? $entry->classification_provenance : [];
                    $localCorrections = $currentProvenance['local_corrections'] ?? [];
                    if ($verifiedSource) {
                        foreach ($localCorrections as $correction) {
                            foreach (($correction['values'] ?? []) as $field => $value) {
                                if (in_array($field, ['qualification_level', 'discipline_code', 'discipline_name'], true)) {
                                    $entryData[$field] = $value;
                                }
                            }
                        }
                        $entryData['classification_provenance'] = [
                            ...($entryData['classification_provenance'] ?? []),
                            'local_corrections' => $localCorrections,
                        ];
                    } else {
                        $changedFields = array_values(array_filter(
                            ['qualification_level', 'discipline_code', 'discipline_name'],
                            static fn (string $field): bool => array_key_exists($field, $entryData) && (
                                $entry->exists ? $entry->getAttribute($field) !== $entryData[$field] : $entryData[$field] !== null
                            ),
                        ));
                        $entryData['classification_provenance'] = [
                            ...$currentProvenance,
                            'local_corrections' => [
                                ...$localCorrections,
                                ...($changedFields === [] ? [] : [[
                                    'fields' => $changedFields,
                                    'values' => array_intersect_key($entryData, array_flip($changedFields)),
                                    'actor_user_id' => (int) $freshActor->getKey(),
                                    'recorded_at' => now()->toIso8601String(),
                                    'version' => $currentVersion + 1,
                                ]]),
                            ],
                        ];
                    }
                }
                $entry->fill($entryData + [
                    'institution_id' => $institutionId,
                    'version' => $currentVersion + 1,
                    'is_active' => $entry->exists ? (bool) $entry->is_active : false,
                    'updated_by_user_id' => $freshActor->getKey(),
                ])->save();
                $snapshot = $entry->fresh();
                $this->audit->handle('setup.education_catalog_entry_saved', [
                    'institution_id' => $institutionId,
                    'entry_id' => (int) $entry->getKey(),
                    'category' => $entry->category,
                    'version' => (int) $entry->version,
                    'before' => $before,
                    'after' => $snapshot->only(['category', 'name', 'acronym', 'demo_label', 'classification', 'aliases', 'address', ...$metadataFields, 'is_active', 'version']),
                    'payload_hash' => $requestHash,
                ], (string) $freshActor->getKey());
            } else {
                $snapshot = $entry;
            }
            DB::table('education_catalog_command_receipts')->insert([
                'institution_id' => $institutionId,
                'actor_user_id' => $freshActor->getKey(),
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'education_catalog_entry_id' => $entry->getKey(),
                'entry_version' => $entry->version,
                'result_snapshot' => json_encode($snapshot->getAttributes(), JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $entry;
        });
    }

    /** @param array<string, mixed> $content */
    private function contentMatches(EducationCatalogEntry $entry, array $content): bool
    {
        foreach ($content as $field => $value) {
            if ($entry->getAttribute($field) !== $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array{id: ?int, expected_version: int, idempotency_key: string, entry: array<string, mixed>}
     */
    private function canonicalize(array $attributes, bool $verifiedSource, bool $preserveOmittedMetadata): array
    {
        $category = $attributes['category'] ?? null;
        if (! is_string($category) || ! in_array($category, self::CATEGORIES, true)) {
            throw ValidationException::withMessages(['category' => 'Choose a supported education catalog category.']);
        }
        $allowed = match ($category) {
            'schools' => ['name', 'aliases', 'address'],
            'strands' => ['name', 'acronym', 'demo_label', 'classification', 'aliases'],
            'previous_courses' => ['name', 'acronym', 'aliases', 'qualification_level', 'discipline_code', 'discipline_name', 'classification_provenance'],
        };
        $commandFields = ['category', 'name', 'aliases', 'address', 'acronym', 'demo_label', 'classification', 'qualification_level', 'discipline_code', 'discipline_name', 'classification_provenance', 'id', 'expected_version', 'idempotency_key', 'institution_id'];
        if (array_diff(array_keys($attributes), $commandFields) !== []) {
            throw ValidationException::withMessages(['entry' => 'The catalog command contains unsupported fields.']);
        }
        foreach (['acronym', 'demo_label', 'classification', 'address', 'qualification_level', 'discipline_code', 'discipline_name', 'classification_provenance'] as $field) {
            if (array_key_exists($field, $attributes) && ! in_array($field, $allowed, true)) {
                throw ValidationException::withMessages([$field => 'This field is not valid for this catalog category.']);
            }
        }
        if (array_key_exists('classification_provenance', $attributes) && ! $verifiedSource) {
            throw ValidationException::withMessages(['classification_provenance' => 'Source provenance is maintained by the verified source import.']);
        }
        foreach (['name', 'aliases'] as $required) {
            if (! array_key_exists($required, $attributes)) {
                throw ValidationException::withMessages([$required => 'This field is required.']);
            }
        }
        foreach (['acronym', 'classification', 'address'] as $field) {
            if (array_key_exists($field, $attributes) && ! in_array($field, $allowed, true)) {
                throw ValidationException::withMessages([$field => 'This field is not valid for this catalog category.']);
            }
        }
        $name = is_string($attributes['name']) ? trim($attributes['name']) : '';
        $aliases = $attributes['aliases'];
        if ($name === '' || mb_strlen($name) > 255 || ! is_array($aliases) || count($aliases) > 50) {
            throw ValidationException::withMessages(['name' => 'Provide a valid name and no more than 50 aliases.']);
        }
        $cleanAliases = [];
        foreach ($aliases as $alias) {
            if (! is_string($alias) || trim($alias) === '' || mb_strlen(trim($alias)) > 255) {
                throw ValidationException::withMessages(['aliases' => 'Aliases must be non-empty text up to 255 characters.']);
            }
            $cleanAliases[] = trim($alias);
        }
        $entry = ['category' => $category, 'name' => $name, 'aliases' => array_values(array_unique($cleanAliases))];
        if ($category === 'schools' && array_key_exists('address', $attributes)) {
            if ($attributes['address'] !== null && (! is_string($attributes['address']) || mb_strlen($attributes['address']) > 500)) {
                throw ValidationException::withMessages(['address' => 'Address must be text up to 500 characters.']);
            }
            $entry['address'] = $attributes['address'] === null ? null : trim($attributes['address']);
        }
        if ($category === 'strands') {
            $acronym = $attributes['acronym'] ?? null;
            $demoLabel = $attributes['demo_label'] ?? null;
            if (! array_key_exists('classification', $attributes)) {
                throw ValidationException::withMessages(['classification' => 'Choose current, legacy, or unknown for this strand.']);
            }
            $classification = $attributes['classification'];
            if ($acronym !== null && ! is_string($acronym)) {
                throw ValidationException::withMessages(['acronym' => 'Acronym must be text up to 32 characters.']);
            }
            $acronym = is_string($acronym) && trim($acronym) === '' ? null : $acronym;
            if ($demoLabel !== null && (! is_string($demoLabel) || trim($demoLabel) === '' || mb_strlen(trim($demoLabel)) > 255)) {
                throw ValidationException::withMessages(['demo_label' => 'Demo label must be non-empty text up to 255 characters.']);
            }
            if ($demoLabel !== null && $acronym !== null) {
                throw ValidationException::withMessages(['demo_label' => 'A demo label and official acronym cannot both be set.']);
            }
            if ($demoLabel === null && (! is_string($acronym) || trim($acronym) === '' || mb_strlen(trim($acronym)) > 32)) {
                throw ValidationException::withMessages(['acronym' => 'Strands require an acronym unless explicitly identified by a demo label.']);
            }
            if ($classification !== null && ! in_array($classification, ['current', 'legacy'], true)) {
                throw ValidationException::withMessages(['classification' => 'Classification must be current, legacy, or unknown.']);
            }
            $entry['acronym'] = $demoLabel === null ? trim($acronym) : null;
            if (array_key_exists('demo_label', $attributes)) {
                $entry['demo_label'] = $demoLabel === null ? null : trim($demoLabel);
            }
            $entry['classification'] = $classification;
        }
        if ($category === 'previous_courses') {
            $acronym = $attributes['acronym'] ?? null;
            if ($acronym !== null && (! is_string($acronym) || mb_strlen(trim($acronym)) > 32)) {
                throw ValidationException::withMessages(['acronym' => 'Acronym must be optional text up to 32 characters.']);
            }
            $qualification = $attributes['qualification_level'] ?? null;
            if ($qualification !== null && (! is_string($qualification) || ! in_array($qualification, ['bachelor', 'associate', 'diploma', 'postgraduate', 'other'], true))) {
                throw ValidationException::withMessages(['qualification_level' => 'Choose a supported qualification level or leave it unknown.']);
            }
            $disciplineCode = $attributes['discipline_code'] ?? null;
            $disciplineName = $attributes['discipline_name'] ?? null;
            if ($preserveOmittedMetadata
                && array_key_exists('discipline_code', $attributes) !== array_key_exists('discipline_name', $attributes)) {
                throw ValidationException::withMessages(['discipline_code' => 'A classification correction must include both discipline code and name.']);
            }
            if (($disciplineCode === null) !== ($disciplineName === null)
                || ($disciplineCode !== null && (! is_string($disciplineCode) || trim($disciplineCode) === '' || mb_strlen(trim($disciplineCode)) > 64))
                || ($disciplineName !== null && (! is_string($disciplineName) || trim($disciplineName) === '' || mb_strlen(trim($disciplineName)) > 255))) {
                throw ValidationException::withMessages(['discipline_code' => 'Provide both a discipline code and name, or leave both unknown.']);
            }
            $entry['acronym'] = $acronym === null || trim($acronym) === '' ? null : trim($acronym);
            $entry['qualification_level'] = $qualification;
            $entry['discipline_code'] = $disciplineCode === null ? null : trim($disciplineCode);
            $entry['discipline_name'] = $disciplineName === null ? null : trim($disciplineName);
            if ($preserveOmittedMetadata) {
                foreach (['acronym', 'qualification_level', 'discipline_code', 'discipline_name'] as $field) {
                    if (! array_key_exists($field, $attributes)) {
                        unset($entry[$field]);
                    }
                }
            }
            if ($verifiedSource) {
                $provenance = $attributes['classification_provenance'] ?? [];
                if (! is_array($provenance) || ($provenance !== [] && array_is_list($provenance))) {
                    throw ValidationException::withMessages(['classification_provenance' => 'Source classification provenance must be an object.']);
                }
                $entry['classification_provenance'] = $provenance;
            }
        }
        $id = $attributes['id'] ?? null;
        $version = $attributes['expected_version'] ?? null;
        $key = $attributes['idempotency_key'] ?? null;
        if (($id !== null && ! $this->isIntegral($id, 1)) || ! $this->isIntegral($version, 0)
            || ! is_string($key) || trim($key) === '' || mb_strlen($key) > 128) {
            throw ValidationException::withMessages(['expected_version' => 'Entry identity, expected version, and idempotency key are invalid.']);
        }

        return ['id' => $id === null ? null : (int) $id, 'expected_version' => (int) $version, 'idempotency_key' => trim($key), 'entry' => $entry];
    }

    private function isIntegral(mixed $value, int $minimum): bool
    {
        if (is_int($value)) {
            return $value >= $minimum;
        }

        if (! is_string($value) || preg_match('/^(0|[1-9][0-9]*)$/D', $value) !== 1) {
            return false;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer >= $minimum;
    }

    private function authorized(User $actor, int $institutionId): bool
    {
        return $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => $institutionId,
        ])->allowed;
    }
}
