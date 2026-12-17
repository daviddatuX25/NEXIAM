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

final class ApplyEducationCatalogImport
{
    private const int MAX_PAYLOAD_BYTES = 1_048_576;

    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly SaveEducationCatalogEntry $saveEntry,
    ) {}

    /** @param array{idempotency_key:string,rows:list<array<string,mixed>>} $attributes
     * @return list<EducationCatalogEntry>
     */
    public function handle(array $attributes, User $actor, Institution $institution): array
    {
        return $this->apply($attributes, $actor, $institution, false);
    }

    /** Validated source-package callers only; never called with ordinary HTTP/CSV rows.
     * @param array{idempotency_key:string,rows:list<array<string,mixed>>} $attributes
     * @return list<EducationCatalogEntry>
     */
    public function handleVerifiedSourceRows(array $attributes, User $actor, Institution $institution): array
    {
        return $this->apply($attributes, $actor, $institution, true);
    }

    /**
     * @param  array{ idempotency_key: string, rows: list<array<string, mixed>> }  $attributes
     * @return list<EducationCatalogEntry>
     */
    private function apply(array $attributes, User $actor, Institution $institution, bool $verifiedSource): array
    {
        $institutionId = (int) $institution->getKey();
        $freshActor = User::query()->find($actor->getKey());
        if ($freshActor === null || ! $this->authorized($freshActor, $institutionId)) {
            throw new AuthorizationException('Education catalog authority is required.');
        }

        $rows = $attributes['rows'] ?? null;
        if (is_array($rows)) {
            $payload = json_encode([
                'institution_id' => $institutionId,
                'rows' => $rows,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (strlen($payload) > self::MAX_PAYLOAD_BYTES) {
                throw ValidationException::withMessages(['rows' => 'The catalog import payload may not exceed 1 MiB.']);
            }
        }
        $this->validateImport($attributes, $verifiedSource);
        $payload = json_encode([
            'institution_id' => $institutionId,
            'rows' => $attributes['rows'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $idempotencyKey = trim($attributes['idempotency_key']);
        $requestHash = hash('sha256', $payload);

        return DB::transaction(function () use ($attributes, $freshActor, $institutionId, $idempotencyKey, $requestHash, $verifiedSource): array {
            $lockedInstitution = Institution::query()->lockForUpdate()->findOrFail($institutionId);
            if (! $this->authorized($freshActor, $institutionId)) {
                throw new AuthorizationException('Education catalog authority is no longer active.');
            }

            $receipt = DB::table('education_catalog_import_receipts')
                ->where('institution_id', $institutionId)
                ->where('actor_user_id', $freshActor->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();
            if ($receipt !== null) {
                if (! hash_equals($receipt->request_hash, $requestHash)) {
                    throw ValidationException::withMessages(['idempotency_key' => 'This key was already used for a different catalog import.']);
                }

                return $this->hydrateSnapshot($receipt->result_snapshot);
            }

            $entries = [];
            foreach ($attributes['rows'] as $index => $row) {
                $entries[] = $verifiedSource
                    ? $this->saveEntry->handleVerifiedSourceImportChild($row, $freshActor, $lockedInstitution, $idempotencyKey, $index)
                    : $this->saveEntry->handleImportChild($row, $freshActor, $lockedInstitution, $idempotencyKey, $index);
            }

            DB::table('education_catalog_import_receipts')->insert([
                'institution_id' => $institutionId,
                'actor_user_id' => $freshActor->getKey(),
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'result_snapshot' => json_encode(array_map(
                    static fn (EducationCatalogEntry $entry): array => $entry->getAttributes(),
                    $entries,
                ), JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $entries;
        });
    }

    /** @param array<string, mixed> $attributes */
    private function validateImport(array $attributes, bool $verifiedSource): void
    {
        if (array_diff(array_keys($attributes), ['idempotency_key', 'rows']) !== []) {
            throw ValidationException::withMessages(['import' => 'The import contains unsupported fields.']);
        }
        $key = $attributes['idempotency_key'] ?? null;
        $rows = $attributes['rows'] ?? null;
        if (! is_string($key) || trim($key) === '' || mb_strlen(trim($key)) > 128) {
            throw ValidationException::withMessages(['idempotency_key' => 'Provide a valid import command key.']);
        }
        if (! is_array($rows) || ! array_is_list($rows) || $rows === []) {
            throw ValidationException::withMessages(['rows' => 'Select at least one valid catalog row.']);
        }
        if (count($rows) > 1000) {
            throw ValidationException::withMessages(['rows' => 'An import may contain no more than 1000 rows.']);
        }

        $ids = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages(["rows.$index" => 'Each selected row must be a catalog command.']);
            }
            if (! $verifiedSource && array_key_exists('classification_provenance', $row)) {
                throw ValidationException::withMessages(["rows.$index.classification_provenance" => 'Ordinary imports cannot install or replace verified source facts.']);
            }
            if ($verifiedSource && (
                ($row['category'] ?? null) !== 'previous_courses'
                || ($row['qualification_level'] ?? null) !== 'bachelor'
                || ! is_array($row['classification_provenance'] ?? null)
                || $row['classification_provenance'] === []
                || array_is_list($row['classification_provenance'])
            )) {
                throw ValidationException::withMessages(["rows.$index.classification_provenance" => 'Verified source rows require the validated bachelor source record and its provenance.']);
            }
            $id = $row['id'] ?? null;
            if ($id !== null) {
                if (! $this->isIntegralValue($id) || filter_var($id, FILTER_VALIDATE_INT) < 1) {
                    throw ValidationException::withMessages(["rows.$index.id" => 'The selected catalog ID is invalid.']);
                }
                if (isset($ids[(int) $id])) {
                    throw ValidationException::withMessages(["rows.$index.id" => 'A catalog entry may be selected only once.']);
                }
                $ids[(int) $id] = true;
            }
            $version = $row['expected_version'] ?? null;
            if (! $this->isIntegralValue($version) || filter_var($version, FILTER_VALIDATE_INT) < 0) {
                throw ValidationException::withMessages(["rows.$index.expected_version" => 'The selected row requires its expected version.']);
            }
            if (array_key_exists('idempotency_key', $row) || array_key_exists('institution_id', $row)) {
                throw ValidationException::withMessages(["rows.$index" => 'Row command identity and institution scope are assigned by the server.']);
            }
        }
    }

    private function isIntegralValue(mixed $value): bool
    {
        return (is_int($value) || is_string($value))
            && filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /** @return list<EducationCatalogEntry> */
    private function hydrateSnapshot(string $snapshot): array
    {
        $attributes = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);

        return array_map(static function (array $entry): EducationCatalogEntry {
            return (new EducationCatalogEntry)->newFromBuilder($entry);
        }, $attributes);
    }

    private function authorized(User $actor, int $institutionId): bool
    {
        return $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => $institutionId,
        ])->allowed;
    }
}
