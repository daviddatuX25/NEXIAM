<?php

declare(strict_types=1);

namespace App\Staffing\Actions;

use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Auth\StaffActivationVoucher;
use App\Models\Auth\StaffAuthenticationAttempt;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Data\StaffIdentityData;
use App\Staffing\Support\StaffVoucherLifetime;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

final class BootstrapFirstHrAccount
{
    private const MANIFEST_MAX_BYTES = 32_768;

    private const CANONICAL_INSTITUTION_CODE = 'SYN-INST-001';

    private const PRIVATE_ARTIFACT_DIRECTORY = 'app/private/first-hr-bootstrap';

    private const COMPLETED_EVENT = 'staff.bootstrap.first_hr.completed';

    private const ACTIVATION_REISSUED_EVENT = 'staff.bootstrap.first_hr.activation_reissued';

    private const ARTIFACT_MODE = 0600;

    private const DIRECTORY_MODE = 0700;

    private const ADVISORY_LOCK_NAMESPACE = 1_344_146_498;

    private const ADVISORY_LOCK_KEY = 1;

    public function __construct(
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly StaffVoucherLifetime $voucherLifetime,
        private readonly PermissionRegistrar $permissionRegistrar,
    ) {}

    /**
     * Read-only review of the private manifest and exact target.
     *
     * @return array{plan_digest: string, migration_count: int}
     */
    public function preview(string $manifestPath): array
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('First-HR bootstrap review is available only through the trusted operator console.');
        }

        $input = $this->readManifest($manifestPath);
        $plan = $this->buildPlan($input, checkArtifactAvailable: true);

        return [
            'plan_digest' => $plan['plan_digest'],
            'migration_count' => $plan['migration_count'],
        ];
    }

    /**
     * Execute the exact reviewed plan. The owner-only activation artifact is
     * made durable before the PostgreSQL transaction can commit.
     *
     * @return array{operation_id: string, artifact_path: string, expires_at: string}
     */
    public function handle(string $manifestPath, string $confirmedDigest): array
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('First-HR bootstrap is available only through the trusted operator console.');
        }

        if (preg_match('/^[a-f0-9]{64}$/D', $confirmedDigest) !== 1) {
            throw new RuntimeException('Invalid bootstrap confirmation digest.');
        }
        $input = $this->readManifest($manifestPath);
        $plan = $this->buildPlan($input, checkArtifactAvailable: true);
        if (! hash_equals($plan['plan_digest'], $confirmedDigest)) {
            throw new RuntimeException('The confirmed bootstrap plan is stale.');
        }
        if ($plan['target']['environment'] !== 'production') {
            throw new RuntimeException('First-HR bootstrap execution is restricted to a production target.');
        }

        $artifact = $this->writeActivationArtifact($plan);
        $this->permissionRegistrar->forgetCachedPermissions();

        try {
            DB::transaction(function () use ($manifestPath, $confirmedDigest, $artifact): void {
                $connection = DB::connection();
                if (! $connection instanceof Connection || $connection->getDriverName() !== 'pgsql') {
                    throw new RuntimeException('First-HR bootstrap requires PostgreSQL.');
                }
                $this->assertReadCommittedTransaction($connection);
                $connection->select(
                    'SELECT pg_advisory_xact_lock(?, ?)',
                    [self::ADVISORY_LOCK_NAMESPACE, self::ADVISORY_LOCK_KEY],
                    false,
                );
                $this->lockBootstrapTables($connection);

                $lockedInput = $this->readManifest($manifestPath);
                $lockedPlan = $this->buildPlan($lockedInput, checkArtifactAvailable: false);
                if (! hash_equals($lockedPlan['plan_digest'], $confirmedDigest)
                    || ! hash_equals($artifact['operation_id'], $lockedPlan['plan_digest'])) {
                    throw new RuntimeException('The confirmed bootstrap plan changed before commit.');
                }
                if ($lockedPlan['target']['environment'] !== 'production') {
                    throw new RuntimeException('First-HR bootstrap execution is restricted to a production target.');
                }

                $this->createBootstrapRecords($lockedPlan, $artifact);
            }, attempts: 1);
        } finally {
            $this->permissionRegistrar->forgetCachedPermissions();
        }

        return [
            'operation_id' => $artifact['operation_id'],
            'artifact_path' => $artifact['absolute_path'],
            'expires_at' => $artifact['expires_at'],
        ];
    }

    /**
     * Preview a separately approved activation recovery for the original HR account.
     *
     * @return array{plan_digest: string, migration_count: int}
     */
    public function previewReissue(string $manifestPath, string $recoveryReference): array
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('First-HR activation recovery is available only through the trusted operator console.');
        }

        $input = $this->readManifest($manifestPath);
        $plan = $this->buildReissuePlan($input, $recoveryReference, checkArtifactAvailable: true);

        return [
            'plan_digest' => $plan['plan_digest'],
            'migration_count' => $plan['migration_count'],
        ];
    }

    /**
     * Issue a replacement activation voucher without changing the original HR identity or grants.
     *
     * @return array{operation_id: string, artifact_path: string, expires_at: string}
     */
    public function reissue(
        string $manifestPath,
        string $recoveryReference,
        string $confirmedDigest,
    ): array {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('First-HR activation recovery is available only through the trusted operator console.');
        }
        if (preg_match('/^[a-f0-9]{64}$/D', $confirmedDigest) !== 1) {
            throw new RuntimeException('Invalid recovery confirmation digest.');
        }

        $input = $this->readManifest($manifestPath);
        $plan = $this->buildReissuePlan($input, $recoveryReference, checkArtifactAvailable: true);
        if (! hash_equals($plan['plan_digest'], $confirmedDigest)) {
            throw new RuntimeException('The confirmed recovery plan is stale.');
        }
        if ($plan['target']['environment'] !== 'production') {
            throw new RuntimeException('First-HR activation recovery is restricted to a production target.');
        }

        $artifact = $this->writeActivationArtifact($plan);
        DB::transaction(function () use ($manifestPath, $recoveryReference, $confirmedDigest, $artifact): void {
            $connection = DB::connection();
            if (! $connection instanceof Connection || $connection->getDriverName() !== 'pgsql') {
                throw new RuntimeException('First-HR activation recovery requires PostgreSQL.');
            }
            $this->assertReadCommittedTransaction($connection);

            $connection->select(
                'SELECT pg_advisory_xact_lock(?, ?)',
                [self::ADVISORY_LOCK_NAMESPACE, self::ADVISORY_LOCK_KEY],
                false,
            );
            $provisionalInput = $this->readManifest($manifestPath);
            $provisionalPlan = $this->buildReissuePlan($provisionalInput, $recoveryReference, checkArtifactAvailable: false);
            if (! hash_equals($provisionalPlan['plan_digest'], $confirmedDigest)) {
                throw new RuntimeException('The confirmed recovery plan changed before target locks were acquired.');
            }
            $this->lockRecoveryTargetRows($provisionalPlan);
            $lockedInput = $this->readManifest($manifestPath);
            $lockedPlan = $this->buildReissuePlan($lockedInput, $recoveryReference, checkArtifactAvailable: false);
            if (! hash_equals($lockedPlan['plan_digest'], $confirmedDigest)
                || ! hash_equals($artifact['operation_id'], $lockedPlan['plan_digest'])) {
                throw new RuntimeException('The confirmed recovery plan changed before commit.');
            }
            if ($lockedPlan['target']['environment'] !== 'production') {
                throw new RuntimeException('First-HR activation recovery is restricted to a production target.');
            }

            $this->reissueActivationVoucher($lockedPlan, $artifact);
        }, attempts: 1);

        return [
            'operation_id' => $artifact['operation_id'],
            'artifact_path' => $artifact['absolute_path'],
            'expires_at' => $artifact['expires_at'],
        ];
    }

    /** @return array{manifest: array<string, mixed>, raw: string} */
    private function readManifest(string $path): array
    {
        $uid = $this->effectiveUserId();
        $this->assertSafeDirectoryAncestors(dirname($path));
        $stat = @lstat($path);
        if (! is_array($stat)
            || is_link($path)
            || ($stat['mode'] & 0170000) !== 0100000
            || (int) $stat['uid'] !== $uid
            || ! in_array($stat['mode'] & 0777, [0400, 0600], true)
            || (int) $stat['size'] < 1
            || (int) $stat['size'] > self::MANIFEST_MAX_BYTES) {
            throw new RuntimeException('The private bootstrap manifest is unavailable or not owner-protected.');
        }

        $stream = @fopen($path, 'rb');
        if (! is_resource($stream)) {
            throw new RuntimeException('The private bootstrap manifest is unavailable or not owner-protected.');
        }

        try {
            $opened = fstat($stream);
            $pathAfterOpen = @lstat($path);
            if (! is_array($opened)
                || ! is_array($pathAfterOpen)
                || is_link($path)
                || (int) $opened['uid'] !== $uid
                || ($opened['mode'] & 0170000) !== 0100000
                || ! in_array($opened['mode'] & 0777, [0400, 0600], true)
                || (int) $opened['dev'] !== (int) $stat['dev']
                || (int) $opened['ino'] !== (int) $stat['ino']
                || (int) $pathAfterOpen['dev'] !== (int) $opened['dev']
                || (int) $pathAfterOpen['ino'] !== (int) $opened['ino']) {
                throw new RuntimeException('The private bootstrap manifest changed while being opened.');
            }

            $raw = stream_get_contents($stream, self::MANIFEST_MAX_BYTES + 1);
            $afterRead = fstat($stream);
            if (! is_string($raw)
                || ! is_array($afterRead)
                || strlen($raw) < 1
                || strlen($raw) > self::MANIFEST_MAX_BYTES
                || (int) $afterRead['size'] !== (int) $opened['size']
                || (int) $afterRead['mtime'] !== (int) $opened['mtime']) {
                throw new RuntimeException('The private bootstrap manifest is unreadable or changed during review.');
            }
        } finally {
            fclose($stream);
        }

        try {
            $manifest = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new RuntimeException('The private bootstrap manifest is not valid JSON.');
        }

        if (! is_array($manifest) || array_is_list($manifest)) {
            throw new RuntimeException('The private bootstrap manifest has an invalid structure.');
        }

        $this->validateManifest($manifest);

        return ['manifest' => $manifest, 'raw' => $raw];
    }

    /** @param array<string, mixed> $manifest */
    private function validateManifest(array $manifest): void
    {
        $this->assertExactKeys($manifest, ['schema_version', 'target', 'institution', 'hr', 'review']);
        if (($manifest['schema_version'] ?? null) !== 1) {
            throw new RuntimeException('The private bootstrap manifest version is unsupported.');
        }

        $target = $manifest['target'] ?? null;
        if (! is_array($target) || array_is_list($target)) {
            throw new RuntimeException('The private bootstrap target is invalid.');
        }
        $this->assertExactKeys($target, ['environment', 'driver', 'host', 'port', 'database', 'username', 'server_address']);
        foreach (['environment', 'driver', 'host', 'database', 'username', 'server_address'] as $key) {
            $this->assertText($target[$key] ?? null, 255);
        }
        if ($target['driver'] !== 'pgsql'
            || ! is_int($target['port'] ?? null)
            || $target['port'] < 1
            || $target['port'] > 65_535
            || filter_var($target['server_address'], FILTER_VALIDATE_IP) === false) {
            throw new RuntimeException('The private bootstrap target is invalid.');
        }

        $institution = $manifest['institution'] ?? null;
        if (! is_array($institution) || array_is_list($institution)) {
            throw new RuntimeException('The private bootstrap institution is invalid.');
        }
        $this->assertExactKeys($institution, ['code', 'name']);
        $this->assertText($institution['code'] ?? null, 64);
        $this->assertText($institution['name'] ?? null, 255);
        if (preg_match('/^[A-Za-z0-9._-]+$/D', $institution['code']) !== 1
            || $institution['code'] !== self::CANONICAL_INSTITUTION_CODE) {
            throw new RuntimeException('The private bootstrap institution code is not the current canonical code.');
        }

        $hr = $manifest['hr'] ?? null;
        if (! is_array($hr) || array_is_list($hr)) {
            throw new RuntimeException('The private bootstrap HR identity is invalid.');
        }
        $this->assertExactKeys($hr, ['email', 'identity']);
        $email = $hr['email'] ?? null;
        if (! is_string($email)
            || $email !== trim($email)
            || mb_strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('The private bootstrap HR contact is invalid.');
        }

        $identity = $hr['identity'] ?? null;
        if (! is_array($identity) || array_is_list($identity)) {
            throw new RuntimeException('The private bootstrap structured HR identity is invalid.');
        }
        $this->assertAllowedKeys($identity, ['first_name', 'middle_name', 'last_name', 'suffix', 'credentials']);
        foreach (['first_name', 'last_name'] as $key) {
            $this->assertText($identity[$key] ?? null, 100);
        }
        foreach (['middle_name' => 100, 'suffix' => 32, 'credentials' => 100] as $key => $limit) {
            if (array_key_exists($key, $identity) && $identity[$key] !== null) {
                $this->assertText($identity[$key], $limit);
            }
        }
        $structuredIdentity = StaffIdentityData::fromArray($identity);
        if (mb_strlen($structuredIdentity->fullName()) > 255) {
            throw new RuntimeException('The structured HR identity exceeds the users table name limit.');
        }

        $review = $manifest['review'] ?? null;
        if (! is_array($review) || array_is_list($review)) {
            throw new RuntimeException('The private bootstrap review record is invalid.');
        }
        $this->assertExactKeys($review, ['approval_reference', 'approver_reference', 'source_reference', 'reviewed_at']);
        foreach (['approval_reference', 'approver_reference', 'source_reference'] as $key) {
            $this->assertText($review[$key] ?? null, 255);
        }
        $reviewedAt = $review['reviewed_at'] ?? null;
        if (! is_string($reviewedAt)) {
            throw new RuntimeException('The private bootstrap review timestamp is invalid.');
        }
        $reviewedDate = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $reviewedAt);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($reviewedDate === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $reviewedDate->format(DateTimeInterface::ATOM) !== $reviewedAt
            || $reviewedDate > new DateTimeImmutable('now')) {
            throw new RuntimeException('The private bootstrap review timestamp is invalid.');
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{
     *   manifest: array<string, mixed>,
     *   target: array{environment: string, driver: string, host: string, port: int, database: string, username: string, server_address: string},
     *   operator_reference: string,
     *   plan_digest: string,
     *   migration_count: int,
     *   manifest_digest: string,
     *   capability_digest: string,
     *   artifact_directory: string,
     *   artifact_relative_path: string,
     *   artifact_prefix: string,
     *   operation_type: string
     * }
     */
    private function buildPlan(array $input, bool $checkArtifactAvailable): array
    {
        $manifest = $input['manifest'];
        $target = $this->assertTarget($manifest['target']);
        $migrationState = $this->assertCurrentMigrations();
        $this->assertEmptyApplicationTables();
        $operatorReference = 'os_uid:'.$this->effectiveUserId();
        $artifactDirectory = $this->assertPrivateArtifactDirectory();

        $capabilityDigest = $this->capabilityCatalogDigest();

        $appKey = config('app.key');
        if (! is_string($appKey) || $appKey === '') {
            throw new RuntimeException('The application key is unavailable for bootstrap plan confirmation.');
        }
        $manifestDigest = hash_hmac('sha256', $input['raw'], $appKey);

        $artifactPrefix = 'first-hr-';
        $canonicalPlan = json_encode([
            'contract_version' => 2,
            'operation_type' => 'first_hr_bootstrap',
            'manifest_digest' => $manifestDigest,
            'target' => $target,
            'migration_digest' => $migrationState['digest'],
            'capability_digest' => $capabilityDigest,
            'operator_reference' => $operatorReference,
            'activation_mode' => 'standard_24h',
            'artifact_prefix' => $artifactPrefix,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $planDigest = hash_hmac('sha256', $canonicalPlan, $appKey);
        $artifactRelativePath = self::PRIVATE_ARTIFACT_DIRECTORY.'/'.$artifactPrefix.$planDigest.'.json';
        $artifactAbsolutePath = $artifactDirectory.DIRECTORY_SEPARATOR.$artifactPrefix.$planDigest.'.json';

        if ($checkArtifactAvailable && $this->pathExistsIncludingLinks($artifactAbsolutePath)) {
            throw new RuntimeException('A private artifact already exists for this bootstrap plan.');
        }

        return [
            'manifest' => $manifest,
            'target' => $target,
            'operator_reference' => $operatorReference,
            'plan_digest' => $planDigest,
            'migration_count' => $migrationState['count'],
            'manifest_digest' => $manifestDigest,
            'capability_digest' => $capabilityDigest,
            'artifact_directory' => $artifactDirectory,
            'artifact_relative_path' => $artifactRelativePath,
            'artifact_prefix' => $artifactPrefix,
            'operation_type' => 'first_hr_bootstrap',
        ];
    }

    private function capabilityCatalogDigest(): string
    {
        $capabilities = array_values(array_unique(CapabilityCatalog::all()));
        sort($capabilities, SORT_STRING);
        $roleHelperGrants = CapabilityCatalog::roleHelperGrants();
        if (! is_array($roleHelperGrants) || ! isset($roleHelperGrants['hr_administrator'])) {
            throw new RuntimeException('The code-defined role helper catalog is unavailable.');
        }
        ksort($roleHelperGrants, SORT_STRING);
        $roleNames = array_keys($roleHelperGrants);
        $personnelRoleHelpers = CapabilityCatalog::personnelRoleHelpers();
        sort($personnelRoleHelpers, SORT_STRING);
        if ($roleNames !== $personnelRoleHelpers) {
            throw new RuntimeException('The personnel role helper and grant catalogs do not match.');
        }
        foreach ($roleHelperGrants as $roleName => &$grants) {
            if (! is_string($roleName)
                || preg_match('/^[a-z][a-z0-9_]*$/D', $roleName) !== 1
                || ! is_array($grants)
                || $grants === []) {
                throw new RuntimeException('A code-defined role helper has invalid grants.');
            }
            $grants = array_values(array_unique($grants));
            foreach ($grants as $grant) {
                if (! is_string($grant) || ! in_array($grant, $capabilities, true)) {
                    throw new RuntimeException('A role helper refers to an unknown capability.');
                }
            }
            sort($grants, SORT_STRING);
        }
        unset($grants);

        return hash('sha256', json_encode([
            'definitions' => $capabilities,
            'role_helper_grants' => $roleHelperGrants,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array{manifest: array<string, mixed>, raw: string}  $input
     * @return array<string, mixed>
     */
    private function buildReissuePlan(array $input, string $recoveryReference, bool $checkArtifactAvailable): array
    {
        $recoveryReference = $this->assertRecoveryReference($recoveryReference);
        $manifest = $input['manifest'];
        $target = $this->assertTarget($manifest['target']);
        if ($target['environment'] !== 'production') {
            throw new RuntimeException('First-HR activation recovery is restricted to a production target.');
        }

        $migrationState = $this->assertCurrentMigrations();
        $capabilityDigest = $this->capabilityCatalogDigest();
        $appKey = config('app.key');
        if (! is_string($appKey) || $appKey === '') {
            throw new RuntimeException('The application key is unavailable for recovery plan confirmation.');
        }
        $manifestDigest = hash_hmac('sha256', $input['raw'], $appKey);
        $receipt = $this->findOriginalBootstrapReceipt($manifest, $manifestDigest, $capabilityDigest);
        $account = $this->recoverableBootstrapAccount($manifest, $receipt, $appKey);
        $reissueHistory = $this->reissueHistory($receipt['operation_id'], $receipt['audit_event_id']);
        foreach ($reissueHistory as $event) {
            if (($event['recovery_reference'] ?? null) === $recoveryReference) {
                throw new RuntimeException('This recovery reference has already been used.');
            }
        }
        foreach ($reissueHistory as $event) {
            if (! in_array($event['new_voucher_id'], $account['previous_voucher_ids'], true)) {
                throw new RuntimeException('The activation recovery audit history no longer matches voucher history.');
            }
        }

        $historyDigest = hash_hmac(
            'sha256',
            json_encode($reissueHistory, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            $appKey,
        );
        $operatorReference = 'os_uid:'.$this->effectiveUserId().';recovery:'.$recoveryReference;
        $artifactDirectory = $this->assertPrivateArtifactDirectory();
        $artifactPrefix = 'first-hr-reissue-';
        $canonicalPlan = json_encode([
            'contract_version' => 1,
            'operation_type' => 'first_hr_activation_reissue',
            'manifest_digest' => $manifestDigest,
            'target' => $target,
            'migration_digest' => $migrationState['digest'],
            'capability_digest' => $capabilityDigest,
            'operator_reference' => $operatorReference,
            'recovery_reference' => $recoveryReference,
            'original_operation_id' => $receipt['operation_id'],
            'original_audit_event_id' => $receipt['audit_event_id'],
            'user_id' => $account['user_id'],
            'institution_id' => $account['institution_id'],
            'original_voucher_id' => $receipt['voucher_id'],
            'account_digest' => $account['account_digest'],
            'voucher_state_digest' => $account['voucher_state_digest'],
            'attempt_state_digest' => $account['attempt_state_digest'],
            'history_digest' => $historyDigest,
            'activation_mode' => 'standard_24h',
            'artifact_prefix' => $artifactPrefix,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $planDigest = hash_hmac('sha256', $canonicalPlan, $appKey);
        $artifactRelativePath = self::PRIVATE_ARTIFACT_DIRECTORY.'/'.$artifactPrefix.$planDigest.'.json';
        $artifactAbsolutePath = $artifactDirectory.DIRECTORY_SEPARATOR.$artifactPrefix.$planDigest.'.json';

        if (AuditEvent::query()
            ->where('event_type', self::ACTIVATION_REISSUED_EVENT)
            ->where('payload->operation_id', $planDigest)
            ->exists()) {
            throw new RuntimeException('This recovery operation has already been committed.');
        }
        if ($checkArtifactAvailable && $this->pathExistsIncludingLinks($artifactAbsolutePath)) {
            throw new RuntimeException('A private artifact already exists for this recovery plan.');
        }

        return [
            'manifest' => $manifest,
            'target' => $target,
            'operator_reference' => $operatorReference,
            'recovery_reference' => $recoveryReference,
            'plan_digest' => $planDigest,
            'migration_count' => $migrationState['count'],
            'manifest_digest' => $manifestDigest,
            'capability_digest' => $capabilityDigest,
            'artifact_directory' => $artifactDirectory,
            'artifact_relative_path' => $artifactRelativePath,
            'artifact_prefix' => $artifactPrefix,
            'operation_type' => 'first_hr_activation_reissue',
            'original_operation_id' => $receipt['operation_id'],
            'original_audit_event_id' => $receipt['audit_event_id'],
            'original_voucher_id' => $receipt['voucher_id'],
            'user_id' => $account['user_id'],
            'institution_id' => $account['institution_id'],
            'previous_voucher_ids' => $account['previous_voucher_ids'],
            'revoke_voucher_ids' => $account['revoke_voucher_ids'],
            'activation_attempt_ids' => $account['activation_attempt_ids'],
            'revoke_attempt_ids' => $account['revoke_attempt_ids'],
            'pending_enrollment_attempt_id' => $account['pending_enrollment_attempt_id'],
        ];
    }

    private function assertRecoveryReference(string $recoveryReference): string
    {
        if ($recoveryReference !== trim($recoveryReference)
            || preg_match('/^[A-Z0-9][A-Z0-9._-]{2,63}$/D', $recoveryReference) !== 1) {
            throw new RuntimeException('A unique opaque recovery approval reference is required.');
        }

        return $recoveryReference;
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{audit_event_id: string, operation_id: string, user_id: int, institution_id: int, voucher_id: string, voucher_public_reference: string, actor: string}
     */
    private function findOriginalBootstrapReceipt(
        array $manifest,
        string $manifestDigest,
        string $capabilityDigest,
    ): array {
        $events = AuditEvent::query()
            ->where('event_type', self::COMPLETED_EVENT)
            ->where('payload->manifest_digest', $manifestDigest)
            ->get();
        if ($events->count() !== 1) {
            throw new RuntimeException('The original first-HR bootstrap receipt is missing or ambiguous.');
        }

        $event = $events->first();
        $payload = is_array($event?->payload) ? $event->payload : [];
        $userId = $payload['user_id'] ?? null;
        $institutionId = $payload['institution_id'] ?? null;
        $operationId = $payload['operation_id'] ?? null;
        $voucherId = $payload['voucher_id'] ?? null;
        $voucherReference = $payload['voucher_public_reference'] ?? null;
        $review = $manifest['review'];

        if ($event === null
            || ! is_numeric($userId)
            || (int) $userId < 1
            || ! is_numeric($institutionId)
            || (int) $institutionId < 1
            || ! is_string($operationId)
            || preg_match('/^[a-f0-9]{64}$/D', $operationId) !== 1
            || ! is_string($voucherId)
            || $voucherId === ''
            || ! is_string($voucherReference)
            || ($payload['role'] ?? null) !== 'hr_administrator'
            || ($payload['voucher_issuer_type'] ?? null) !== 'bootstrap_operator'
            || ($payload['capability_digest'] ?? null) !== $capabilityDigest
            || ($payload['institution_code'] ?? null) !== $manifest['institution']['code']
            || ($payload['approval_reference'] ?? null) !== $review['approval_reference']
            || ($payload['approver_reference'] ?? null) !== $review['approver_reference']
            || ($payload['source_reference'] ?? null) !== $review['source_reference']
            || ! is_string($event->actor)
            || ! str_starts_with($event->actor, 'bootstrap_operator:os_uid:')) {
            throw new RuntimeException('The original first-HR bootstrap receipt does not match the reviewed identity and target.');
        }

        return [
            'audit_event_id' => (string) $event->getKey(),
            'operation_id' => $operationId,
            'user_id' => (int) $userId,
            'institution_id' => (int) $institutionId,
            'voucher_id' => $voucherId,
            'voucher_public_reference' => $voucherReference,
            'actor' => $event->actor,
        ];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array{audit_event_id: string, operation_id: string, user_id: int, institution_id: int, voucher_id: string, voucher_public_reference: string, actor: string}  $receipt
     * @return array<string, mixed>
     */
    private function recoverableBootstrapAccount(array $manifest, array $receipt, string $appKey): array
    {
        $identity = StaffIdentityData::fromArray($manifest['hr']['identity']);
        $email = mb_strtolower($manifest['hr']['email']);
        $user = User::query()->find($receipt['user_id']);
        $institution = Institution::query()->find($receipt['institution_id']);
        $profile = $user?->staffProfile()->first();
        $state = $user?->authenticationState()->first();
        if ($user === null || $institution === null || $profile === null || $state === null
            || $user->email !== $email
            || $user->name !== $identity->fullName()
            || (int) $profile->institution_id !== $receipt['institution_id']
            || (int) $profile->institution_id !== (int) $institution->getKey()
            || $institution->code !== $manifest['institution']['code']
            || $institution->name !== $manifest['institution']['name']
            || $profile->office !== 'admin'
            || $profile->department_id !== null
            || $profile->program_codes !== []
            || $profile->active_cycle_code !== null
            || $profile->status !== StaffProfile::STATUS_ACTIVE
            || $profile->deactivated_at !== null
            || $state->activation_completed_at !== null
            || $state->must_change_password
            || ! $state->mfa_required
            || $state->mfa_exempt
            || $state->two_factor_generation === null
            || ($state->hasConfirmedTwoFactor() !== ($state->two_factor_secret !== null))
            || ($state->hasConfirmedTwoFactor() && $state->two_factor_generation === null)
            || ($state->pending_two_factor_secret === null
                && ($state->pending_two_factor_expires_at !== null || $state->pending_enrollment_attempt_id !== null))
            || ($state->pending_two_factor_secret !== null
                && ($state->pending_two_factor_expires_at === null || $state->pending_enrollment_attempt_id === null))
            || $user->applicantAccount()->exists()) {
            throw new RuntimeException('The original first-HR account is no longer in its recoverable unactivated state.');
        }

        foreach ($identity->profileAttributes() as $attribute => $expectedValue) {
            if ($profile->getAttribute($attribute) !== $expectedValue) {
                throw new RuntimeException('The original first-HR structured identity changed after bootstrap.');
            }
        }

        $roleNames = $user->roles()->orderBy('name')->pluck('name')->map(
            static fn (mixed $name): string => (string) $name,
        )->all();
        if ($roleNames !== ['hr_administrator']) {
            throw new RuntimeException('The original first-HR role assignment changed after bootstrap.');
        }
        $otherHrExists = User::query()
            ->where('id', '!=', $user->getKey())
            ->whereHas('roles', static fn ($query) => $query->where('name', 'hr_administrator')->where('guard_name', 'web'))
            ->whereHas('staffProfile', fn ($query) => $query->where('institution_id', $institution->getKey()))
            ->exists();
        if ($otherHrExists) {
            throw new RuntimeException('The original first-HR account is no longer the institution bootstrap principal.');
        }

        $originalVoucher = StaffActivationVoucher::query()
            ->whereKey($receipt['voucher_id'])
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->first();
        if ($originalVoucher === null
            || $originalVoucher->issuer_type !== 'bootstrap_operator'
            || $originalVoucher->issued_by_user_id !== null
            || $originalVoucher->public_reference !== $receipt['voucher_public_reference']
            || $originalVoucher->operator_reference === null
            || 'bootstrap_operator:'.$originalVoucher->operator_reference !== $receipt['actor']) {
            throw new RuntimeException('The original operator-issued activation receipt no longer matches its voucher.');
        }

        $vouchers = StaffActivationVoucher::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->orderBy('id')
            ->get();
        if ($vouchers->isEmpty()) {
            throw new RuntimeException('The original activation voucher history is unavailable.');
        }

        $voucherState = [];
        $previousVoucherIds = [];
        $revokeVoucherIds = [];
        foreach ($vouchers as $voucher) {
            if ($voucher->issuer_type !== 'bootstrap_operator'
                || $voucher->issued_by_user_id !== null
                || ! is_string($voucher->operator_reference)
                || trim($voucher->operator_reference) === '') {
                throw new RuntimeException('The original HR activation history contains an unexpected issuer.');
            }

            $voucherId = (string) $voucher->getKey();
            $previousVoucherIds[] = $voucherId;
            if ($voucher->revoked_at === null) {
                $revokeVoucherIds[] = $voucherId;
            }
            $voucherState[] = [
                'id' => $voucherId,
                'public_reference' => $voucher->public_reference,
                'operator_reference' => $voucher->operator_reference,
                'expires_at' => $voucher->expires_at?->toIso8601String(),
                'redeemed_at' => $voucher->redeemed_at?->toIso8601String(),
                'revoked_at' => $voucher->revoked_at?->toIso8601String(),
                'revoke_reason' => $voucher->revoke_reason,
            ];
        }
        if (! in_array($receipt['voucher_id'], $previousVoucherIds, true)) {
            throw new RuntimeException('The original activation voucher is missing from its user history.');
        }

        $attempts = StaffAuthenticationAttempt::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->orderBy('id')
            ->get();
        $activationAttemptIds = [];
        $revokeAttemptIds = [];
        $attemptState = [];
        foreach ($attempts as $attempt) {
            $attemptId = (string) $attempt->getKey();
            if ($attempt->voucher_id === null || ! in_array((string) $attempt->voucher_id, $previousVoucherIds, true)) {
                throw new RuntimeException('The original HR activation attempt history is inconsistent.');
            }
            if ($attempt->completed_at !== null) {
                throw new RuntimeException('An activation attempt is already completed; operator recovery is no longer allowed.');
            }
            $activationAttemptIds[] = $attemptId;
            if ($attempt->revoked_at === null) {
                $revokeAttemptIds[] = $attemptId;
            }
            $attemptState[] = [
                'id' => $attemptId,
                'voucher_id' => (string) $attempt->voucher_id,
                'phase' => $attempt->phase,
                'expires_at' => $attempt->expires_at?->toIso8601String(),
                'completed_at' => $attempt->completed_at?->toIso8601String(),
                'revoked_at' => $attempt->revoked_at?->toIso8601String(),
            ];
        }

        $pendingEnrollmentAttemptId = $state->pending_enrollment_attempt_id === null
            ? null
            : (string) $state->pending_enrollment_attempt_id;
        if ($pendingEnrollmentAttemptId !== null
            && ! in_array($pendingEnrollmentAttemptId, $activationAttemptIds, true)) {
            throw new RuntimeException('The original HR has an unrelated pending authenticator enrollment.');
        }

        $directPermissions = $user->getDirectPermissions()->pluck('name')->map(
            static fn (mixed $name): string => (string) $name,
        )->sort()->values()->all();
        $accountSnapshot = [
            'user_id' => (int) $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'institution_id' => (int) $institution->getKey(),
            'institution_code' => $institution->code,
            'institution_name' => $institution->name,
            'profile' => [
                'id' => (int) $profile->getKey(),
                'office' => $profile->office,
                'department_id' => $profile->department_id,
                'program_codes' => $profile->program_codes,
                'active_cycle_code' => $profile->active_cycle_code,
                'status' => $profile->status,
                'deactivated_at' => $profile->deactivated_at?->toIso8601String(),
                ...$identity->profileAttributes(),
            ],
            'state' => [
                'activation_completed_at' => $state->activation_completed_at?->toIso8601String(),
                'password_set_at' => $state->password_set_at?->toIso8601String(),
                'session_version' => (int) $state->session_version,
                'mfa_required' => (bool) $state->mfa_required,
                'mfa_exempt' => (bool) $state->mfa_exempt,
                'two_factor_confirmed_at' => $state->two_factor_confirmed_at?->toIso8601String(),
                'two_factor_generation' => $state->two_factor_generation,
                'recovery_generation' => $state->recovery_generation,
                'two_factor_last_accepted_step' => $state->two_factor_last_accepted_step,
                'factor_present' => $state->two_factor_secret !== null,
                'pending_factor_present' => $state->pending_two_factor_secret !== null,
                'pending_factor_expires_at' => $state->pending_two_factor_expires_at?->toIso8601String(),
                'pending_enrollment_attempt_id' => $pendingEnrollmentAttemptId,
            ],
            'role_names' => $roleNames,
            'direct_permissions' => $directPermissions,
        ];

        return [
            'user_id' => (int) $user->getKey(),
            'institution_id' => (int) $institution->getKey(),
            'previous_voucher_ids' => $previousVoucherIds,
            'revoke_voucher_ids' => $revokeVoucherIds,
            'activation_attempt_ids' => $activationAttemptIds,
            'revoke_attempt_ids' => $revokeAttemptIds,
            'pending_enrollment_attempt_id' => $pendingEnrollmentAttemptId,
            'account_digest' => hash_hmac(
                'sha256',
                json_encode($accountSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                $appKey,
            ),
            'voucher_state_digest' => hash_hmac(
                'sha256',
                json_encode($voucherState, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                $appKey,
            ),
            'attempt_state_digest' => hash_hmac(
                'sha256',
                json_encode($attemptState, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                $appKey,
            ),
        ];
    }

    /** @return list<array{audit_event_id: string, operation_id: string, recovery_reference: string, new_voucher_id: string, original_audit_event_id: string, created_at: ?string}> */
    private function reissueHistory(string $originalOperationId, string $originalAuditEventId): array
    {
        $events = AuditEvent::query()
            ->where('event_type', self::ACTIVATION_REISSUED_EVENT)
            ->where('payload->original_operation_id', $originalOperationId)
            ->where('payload->original_audit_event_id', $originalAuditEventId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $history = [];
        foreach ($events as $event) {
            $payload = is_array($event->payload) ? $event->payload : [];
            if (! is_string($payload['operation_id'] ?? null)
                || ! is_string($payload['recovery_reference'] ?? null)
                || ! is_string($payload['new_voucher_id'] ?? null)
                || ($payload['original_audit_event_id'] ?? null) !== $originalAuditEventId
                || ! is_string($event->actor)
                || ($payload['voucher_issuer_type'] ?? null) !== 'bootstrap_operator'
                || ! str_starts_with($event->actor, 'bootstrap_operator:os_uid:')) {
                throw new RuntimeException('The activation recovery audit history is invalid.');
            }
            $history[] = [
                'audit_event_id' => (string) $event->getKey(),
                'operation_id' => $payload['operation_id'],
                'recovery_reference' => $payload['recovery_reference'],
                'new_voucher_id' => $payload['new_voucher_id'],
                'original_audit_event_id' => $originalAuditEventId,
                'created_at' => $event->created_at?->toIso8601String(),
            ];
        }

        return $history;
    }

    /** @param array<string, mixed> $expected */
    private function assertTarget(array $expected): array
    {
        if (config('database.default') !== 'pgsql'
            || app()->environment() !== $expected['environment']
            || config('database.connections.pgsql.url') !== null && config('database.connections.pgsql.url') !== '') {
            throw new RuntimeException('The configured environment or database connection does not match the private target.');
        }

        $config = config('database.connections.pgsql');
        if (! is_array($config)
            || ($config['driver'] ?? null) !== 'pgsql'
            || ! empty($config['read'])
            || ! empty($config['write'])
            || ($config['prefix'] ?? '') !== ''
            || ($config['search_path'] ?? null) !== 'public') {
            throw new RuntimeException('The configured PostgreSQL connection is not an exact single-writer public-schema target.');
        }

        $connection = DB::connection();
        if (! $connection instanceof Connection || $connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('The resolved database connection is not PostgreSQL.');
        }
        $resolvedConfig = $connection->getConfig();
        if (! is_array($resolvedConfig)
            || ($resolvedConfig['url'] ?? null) !== null && ($resolvedConfig['url'] ?? '') !== '') {
            throw new RuntimeException('The resolved database connection is not explicitly pinned.');
        }

        foreach (['host', 'database', 'username'] as $key) {
            if (! is_string($config[$key] ?? null)
                || $config[$key] === ''
                || ! is_string($resolvedConfig[$key] ?? null)
                || $resolvedConfig[$key] === '') {
                throw new RuntimeException('The configured PostgreSQL host, database, or user is not an explicit scalar value.');
            }
        }
        if (! is_numeric($config['port'] ?? null)
            || ! is_numeric($resolvedConfig['port'] ?? null)
            || (int) $config['port'] < 1
            || (int) $config['port'] > 65_535) {
            throw new RuntimeException('The configured PostgreSQL port is invalid.');
        }

        $configured = [
            'environment' => (string) app()->environment(),
            'driver' => 'pgsql',
            'host' => strtolower((string) ($config['host'] ?? '')),
            'port' => (int) ($config['port'] ?? 0),
            'database' => (string) ($config['database'] ?? ''),
            'username' => (string) ($config['username'] ?? ''),
        ];
        foreach (['host', 'port', 'database', 'username'] as $key) {
            $resolvedValue = $resolvedConfig[$key] ?? null;
            $normalizedResolved = $key === 'host'
                ? strtolower((string) $resolvedValue)
                : ($key === 'port' ? (int) $resolvedValue : (string) $resolvedValue);
            if ($configured[$key] !== $normalizedResolved || $configured[$key] !== $expected[$key]) {
                throw new RuntimeException('The configured and resolved PostgreSQL target differs from the private manifest.');
            }
        }

        $connectionInfo = $connection->selectOne(
            'SELECT current_database() AS database, current_user AS username, host(inet_server_addr()) AS server_address, inet_server_port() AS server_port, current_schema() AS schema',
            [],
            false,
        );
        if (! is_object($connectionInfo)
            || (string) $connectionInfo->database !== $expected['database']
            || (string) $connectionInfo->username !== $expected['username']
            || (int) $connectionInfo->server_port !== $expected['port']
            || $connectionInfo->schema !== 'public'
            || ! is_string($connectionInfo->server_address)
            || $this->canonicalIp($connectionInfo->server_address) !== $this->canonicalIp($expected['server_address'])) {
            throw new RuntimeException('The resolved PostgreSQL server identity differs from the private manifest.');
        }

        return [
            'environment' => $configured['environment'],
            'driver' => 'pgsql',
            'host' => $configured['host'],
            'port' => $configured['port'],
            'database' => $configured['database'],
            'username' => $configured['username'],
            'server_address' => $this->canonicalIp($expected['server_address']),
        ];
    }

    private function assertCurrentMigrations(): array
    {
        if (! $this->tableExists('migrations')) {
            throw new RuntimeException('The target database is not fully migrated.');
        }

        $migrationFiles = glob(database_path('migrations').'/*_*.php', GLOB_NOSORT);
        if (! is_array($migrationFiles) || $migrationFiles === []) {
            throw new RuntimeException('The current migration set is unavailable.');
        }

        $expected = [];
        foreach ($migrationFiles as $migrationFile) {
            $migrationName = pathinfo($migrationFile, PATHINFO_FILENAME);
            $fileDigest = hash_file('sha256', $migrationFile);
            if (! is_string($fileDigest)) {
                throw new RuntimeException('The current migration set is unreadable.');
            }
            $expected[$migrationName] = $fileDigest;
        }
        ksort($expected, SORT_STRING);

        $applied = DB::table('migrations')->pluck('migration')->map(
            static fn (mixed $migration): string => (string) $migration,
        )->all();
        sort($applied, SORT_STRING);
        $expectedNames = array_keys($expected);
        if (count(array_unique($applied)) !== count($applied) || $applied !== $expectedNames) {
            throw new RuntimeException('The target database has pending or unexpected migrations.');
        }

        return [
            'count' => count($expected),
            'digest' => hash('sha256', json_encode($expected, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)),
        ];
    }

    private function assertReadCommittedTransaction(Connection $connection): void
    {
        if ($connection->transactionLevel() === 1) {
            $connection->statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');

            return;
        }

        $isolationLevel = $connection->scalar('SHOW transaction_isolation');
        if (! is_string($isolationLevel) || strtolower($isolationLevel) !== 'read committed') {
            throw new RuntimeException('First-HR bootstrap requires a read-committed PostgreSQL transaction.');
        }
    }

    /** @param array<string, mixed> $plan */
    private function lockRecoveryTargetRows(array $plan): void
    {
        Institution::query()->whereKey($plan['institution_id'])->lockForUpdate()->firstOrFail();
        $user = User::query()->whereKey($plan['user_id'])->lockForUpdate()->firstOrFail();
        StaffAuthenticationState::query()->where('user_id', $user->getKey())->lockForUpdate()->firstOrFail();
        if ($user->staffProfile()->lockForUpdate()->first() === null) {
            throw new RuntimeException('The original first-HR profile is unavailable.');
        }
        StaffActivationVoucher::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        StaffAuthenticationAttempt::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        AuditEvent::query()->whereKey($plan['original_audit_event_id'])->lockForUpdate()->firstOrFail();
    }

    private function lockBootstrapTables(Connection $connection): void
    {
        $quotedTables = array_map(
            static fn (string $table): string => '"public"."'.str_replace('"', '""', $table).'"',
            $this->applicationTableNames(),
        );

        $connection->statement('LOCK TABLE '.implode(', ', $quotedTables).' IN SHARE ROW EXCLUSIVE MODE');
    }

    /** @return list<string> */
    private function applicationTableNames(): array
    {
        $sql = <<<'SQL'
            SELECT public_tables.tablename
            FROM pg_catalog.pg_tables AS public_tables
            WHERE public_tables.schemaname = 'public'
              AND NOT EXISTS (
                  SELECT 1
                  FROM pg_catalog.pg_class AS c
                  JOIN pg_catalog.pg_namespace AS n ON n.oid = c.relnamespace
                  JOIN pg_catalog.pg_depend AS d
                    ON d.classid = 'pg_class'::regclass
                   AND d.objid = c.oid
                   AND d.deptype = 'e'
                  WHERE n.nspname = public_tables.schemaname
                    AND c.relname = public_tables.tablename
              )
            ORDER BY public_tables.tablename
            SQL;
        $rows = DB::select($sql, [], false);
        if ($rows === []) {
            throw new RuntimeException('The target PostgreSQL schema has no application tables.');
        }

        $names = [];
        foreach ($rows as $row) {
            $name = is_object($row) ? ($row->tablename ?? null) : null;
            if (! is_string($name) || preg_match('/^[A-Za-z0-9_]+$/D', $name) !== 1) {
                throw new RuntimeException('The target PostgreSQL schema could not be enumerated safely.');
            }
            $names[] = $name;
        }

        return $names;
    }

    private function assertEmptyApplicationTables(): void
    {
        $foundMigrations = false;
        foreach ($this->applicationTableNames() as $name) {
            if ($name === 'migrations') {
                $foundMigrations = true;

                continue;
            }
            if (in_array($name, ['managed_storage_capacity_measurements', 'managed_asset_allocation_sweeps'], true)) {
                continue;
            }

            if (DB::table($name)->exists()) {
                throw new RuntimeException('The target database is not empty; operator bootstrap is permitted only on the fresh migrated target.');
            }
        }

        foreach ([
            'users',
            'institutions',
            'roles',
            'permissions',
            'model_has_roles',
            'model_has_permissions',
            'role_has_permissions',
            'staff_profiles',
            'staff_authentication_states',
            'staff_activation_vouchers',
            'audit_events',
            'managed_storage_capacity_measurements',
            'managed_asset_allocation_sweeps',
        ] as $requiredTable) {
            if (! $this->tableExists($requiredTable)) {
                throw new RuntimeException('The required bootstrap schema is incomplete.');
            }
        }

        if (! $foundMigrations) {
            throw new RuntimeException('The target PostgreSQL schema has no migration repository.');
        }
        $this->assertExpectedMigrationOwnedRows();
    }

    private function assertExpectedMigrationOwnedRows(): void
    {
        $measurementRows = DB::table('managed_storage_capacity_measurements')->get();
        $sweepRows = DB::table('managed_asset_allocation_sweeps')->get();
        if ($measurementRows->count() !== 1 || $sweepRows->count() !== 1) {
            throw new RuntimeException('The target database contains unexpected migration-owned maintenance state.');
        }

        $measurement = $measurementRows->first();
        $sweep = $sweepRows->first();
        if ((int) $measurement->id !== 1
            || $measurement->measurement_state !== 'unknown'
            || $measurement->inventory_state !== 'unknown'
            || (int) $measurement->unknown_file_count !== 0
            || (int) $measurement->unknown_byte_size !== 0
            || $measurement->total_bytes !== null
            || $measurement->free_bytes !== null
            || $measurement->physical_safety_reserve_bytes !== null
            || $measurement->application_ceiling_bytes !== null
            || $measurement->registrar_office_ceiling_bytes !== null
            || $measurement->measurement_source !== null
            || $measurement->measured_at !== null
            || $measurement->inventory_measured_at !== null
            || (int) $measurement->allocation_sweep_ordinal !== 0
            || $measurement->created_at === null
            || $measurement->updated_at === null
            || (int) $sweep->id !== 1
            || $sweep->cursor_ordinal !== null
            || $sweep->highwater_ordinal !== null
            || $sweep->created_at === null
            || $sweep->updated_at === null) {
            throw new RuntimeException('The target database contains changed migration-owned maintenance state.');
        }
    }

    /**
     * @param array{
     *   manifest: array<string, mixed>,
     *   target: array{environment: string, driver: string, host: string, port: int, database: string, username: string, server_address: string},
     *   operator_reference: string,
     *   plan_digest: string,
     *   migration_count: int,
     *   manifest_digest: string,
     *   capability_digest: string,
     *   artifact_directory: string,
     *   artifact_relative_path: string,
     *   artifact_prefix: string,
     *   operation_type: string
     * } $plan
     * @return array{operation_id: string, absolute_path: string, relative_path: string, voucher_id: string, public_reference: string, token_digest: string, fallback_hash: string, expires_at: string}
     */
    private function writeActivationArtifact(array $plan): array
    {
        $directory = $this->assertPrivateArtifactDirectory();
        $basename = $plan['artifact_prefix'].$plan['plan_digest'].'.json';
        $path = $directory.DIRECTORY_SEPARATOR.$basename;
        if ($this->pathExistsIncludingLinks($path)) {
            throw new RuntimeException('A private artifact already exists for this bootstrap plan.');
        }

        $voucherId = (string) Str::uuid();
        $publicReference = strtoupper(substr(bin2hex(random_bytes(8)), 0, 10));
        $token = bin2hex(random_bytes(16));
        $fallback = $this->base32(random_bytes(5));
        $fallbackDisplay = substr($fallback, 0, 4).'-'.substr($fallback, 4, 4);
        $expiresAt = $this->voucherLifetime->expiry('activation', 'standard_24h');
        if ($expiresAt === null) {
            throw new RuntimeException('A finite activation voucher lifetime is required.');
        }

        $artifactBytes = json_encode([
            'schema_version' => 1,
            'operation_id' => $plan['plan_digest'],
            'operation_type' => $plan['operation_type'],
            'target' => $plan['target'],
            'setup_path' => '/staff/activate',
            'voucher' => [
                'id' => $voucherId,
                'purpose' => 'activation',
                'public_reference' => $publicReference,
                'token' => $token,
                'fallback_pin' => $fallbackDisplay,
                'mode' => 'standard_24h',
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";

        $oldMask = umask(0077);
        $stream = @fopen($path, 'x+b');
        umask($oldMask);
        if (! is_resource($stream)) {
            throw new RuntimeException('The owner-only activation artifact could not be created exclusively.');
        }

        try {
            $opened = fstat($stream);
            if (! is_array($opened)
                || (int) $opened['uid'] !== $this->effectiveUserId()
                || ($opened['mode'] & 0170000) !== 0100000
                || ($opened['mode'] & 0777) !== self::ARTIFACT_MODE) {
                throw new RuntimeException('The activation artifact is not owned by the invoking OS user.');
            }

            $offset = 0;
            $length = strlen($artifactBytes);
            while ($offset < $length) {
                $written = @fwrite($stream, substr($artifactBytes, $offset));
                if (! is_int($written) || $written < 1) {
                    throw new RuntimeException('The activation artifact could not be written completely.');
                }
                $offset += $written;
            }

            if (! fflush($stream)
                || ! function_exists('fsync')
                || ! @fsync($stream)) {
                throw new RuntimeException('The activation artifact could not be made durable and owner-only.');
            }

            $fileStat = fstat($stream);
            $pathWhileOpen = @lstat($path);
            if (! is_array($fileStat)
                || ! is_array($pathWhileOpen)
                || is_link($path)
                || (int) $fileStat['uid'] !== $this->effectiveUserId()
                || ($fileStat['mode'] & 0777) !== self::ARTIFACT_MODE
                || (int) $fileStat['size'] !== $length
                || (int) $pathWhileOpen['dev'] !== (int) $fileStat['dev']
                || (int) $pathWhileOpen['ino'] !== (int) $fileStat['ino']) {
                throw new RuntimeException('The activation artifact ownership or permissions are unsafe.');
            }
        } finally {
            fclose($stream);
        }

        $pathStat = @lstat($path);
        if (! is_array($pathStat)
            || is_link($path)
            || (int) $pathStat['uid'] !== $this->effectiveUserId()
            || ($pathStat['mode'] & 0170000) !== 0100000
            || ($pathStat['mode'] & 0777) !== self::ARTIFACT_MODE
            || (int) $pathStat['size'] !== strlen($artifactBytes)
            || (int) $pathStat['dev'] !== (int) $fileStat['dev']
            || (int) $pathStat['ino'] !== (int) $fileStat['ino']) {
            throw new RuntimeException('The activation artifact ownership or permissions are unsafe.');
        }

        $this->syncDirectory($directory);

        return [
            'operation_id' => $plan['plan_digest'],
            'absolute_path' => $path,
            'relative_path' => $plan['artifact_relative_path'],
            'voucher_id' => $voucherId,
            'public_reference' => $publicReference,
            'token_digest' => hash('sha256', $token),
            'fallback_hash' => Hash::make($fallback),
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * @param array{
     *   manifest: array<string, mixed>,
     *   target: array{environment: string, driver: string, host: string, port: int, database: string, username: string, server_address: string},
     *   operator_reference: string,
     *   plan_digest: string,
     *   migration_count: int,
     *   manifest_digest: string,
     *   capability_digest: string,
     *   artifact_directory: string,
     *   artifact_relative_path: string
     * } $plan
     * @param  array{operation_id: string, absolute_path: string, relative_path: string, voucher_id: string, public_reference: string, token_digest: string, fallback_hash: string, expires_at: string}  $artifact
     */
    private function createBootstrapRecords(array $plan, array $artifact): void
    {
        $manifest = $plan['manifest'];
        if (new DateTimeImmutable($artifact['expires_at']) <= new DateTimeImmutable('now')) {
            throw new RuntimeException('The activation artifact expired before the bootstrap could commit.');
        }
        $institution = Institution::query()->create([
            'code' => $manifest['institution']['code'],
            'name' => $manifest['institution']['name'],
        ]);

        foreach (CapabilityCatalog::all() as $capability) {
            Permission::query()->firstOrCreate([
                'name' => $capability,
                'guard_name' => 'web',
            ]);
        }

        $hrRole = null;
        foreach (CapabilityCatalog::roleHelperGrants() as $roleName => $grants) {
            $role = Role::query()->create([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($grants);
            if ($roleName === 'hr_administrator') {
                $hrRole = $role;
            }
        }
        if (! $hrRole instanceof Role) {
            throw new RuntimeException('The HR role helper is unavailable.');
        }

        $identity = StaffIdentityData::fromArray($manifest['hr']['identity']);
        $email = mb_strtolower($manifest['hr']['email']);
        $user = User::query()->create([
            'name' => $identity->fullName(),
            'email' => $email,
            'email_verified_at' => null,
            'password' => Hash::make(bin2hex(random_bytes(32))),
        ]);

        StaffProfile::query()->create([
            'user_id' => $user->getKey(),
            'institution_id' => $institution->getKey(),
            'department_id' => null,
            'office' => 'admin',
            'program_codes' => [],
            'active_cycle_code' => null,
            'status' => StaffProfile::STATUS_ACTIVE,
            'deactivated_at' => null,
            ...$identity->profileAttributes(),
        ]);

        StaffAuthenticationState::query()->create([
            'user_id' => $user->getKey(),
            'activation_completed_at' => null,
            'password_set_at' => null,
            'must_change_password' => false,
            'session_version' => 1,
            'mfa_required' => true,
            'mfa_exempt' => false,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_generation' => (string) Str::uuid(),
            'two_factor_last_accepted_step' => null,
            'recovery_generation' => null,
            'pending_two_factor_secret' => null,
            'pending_two_factor_expires_at' => null,
            'pending_enrollment_attempt_id' => null,
        ]);
        $user->assignRole($hrRole);

        $this->insertOperatorActivationVoucher(
            (int) $user->getKey(),
            $artifact,
            $plan['operator_reference'],
        );

        $review = $manifest['review'];
        $this->recordAuditEvent->handle('staff.bootstrap.first_hr.completed', [
            'operation_id' => $plan['plan_digest'],
            'manifest_digest' => $plan['manifest_digest'],
            'capability_digest' => $plan['capability_digest'],
            'institution_id' => $institution->getKey(),
            'institution_code' => $institution->code,
            'user_id' => $user->getKey(),
            'role' => 'hr_administrator',
            'voucher_id' => $artifact['voucher_id'],
            'voucher_public_reference' => $artifact['public_reference'],
            'voucher_issuer_type' => 'bootstrap_operator',
            'activation_artifact' => $artifact['relative_path'],
            'expires_at' => $artifact['expires_at'],
            'approval_reference' => $review['approval_reference'],
            'approver_reference' => $review['approver_reference'],
            'source_reference' => $review['source_reference'],
        ], 'bootstrap_operator:'.$plan['operator_reference']);
    }

    /**
     * @param  array{voucher_id: string, public_reference: string, token_digest: string, fallback_hash: string, expires_at: string}  $artifact
     */
    private function insertOperatorActivationVoucher(int $userId, array $artifact, string $operatorReference): void
    {
        DB::table((new StaffActivationVoucher)->getTable())->insert([
            'id' => $artifact['voucher_id'],
            'public_reference' => $artifact['public_reference'],
            'user_id' => $userId,
            'purpose' => 'activation',
            'mode' => 'standard_24h',
            'token_digest' => $artifact['token_digest'],
            'fallback_hash' => $artifact['fallback_hash'],
            'issuer_type' => 'bootstrap_operator',
            'issued_by_user_id' => null,
            'operator_reference' => $operatorReference,
            'expires_at' => $artifact['expires_at'],
            'failed_attempts' => 0,
            'lifetime_fallback_attempts' => 0,
            'fallback_disabled' => false,
            'redeemed_at' => null,
            'revoked_at' => null,
            'revoke_reason' => null,
            'attempt_window_started_at' => null,
            'blocked_until' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array{operation_id: string, absolute_path: string, relative_path: string, voucher_id: string, public_reference: string, token_digest: string, fallback_hash: string, expires_at: string}  $artifact
     */
    private function reissueActivationVoucher(array $plan, array $artifact): void
    {
        if (new DateTimeImmutable($artifact['expires_at']) <= new DateTimeImmutable('now')) {
            throw new RuntimeException('The recovery artifact expired before the reissue could commit.');
        }

        $user = User::query()->whereKey($plan['user_id'])->lockForUpdate()->firstOrFail();
        $state = StaffAuthenticationState::query()->where('user_id', $user->getKey())->lockForUpdate()->firstOrFail();
        $profile = $user->staffProfile()->lockForUpdate()->first();
        $vouchers = StaffActivationVoucher::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $attempts = StaffAuthenticationAttempt::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', 'activation')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($profile === null
            || ! $profile->isActive()
            || $state->activation_completed_at !== null
            || (int) $state->user_id !== (int) $plan['user_id']
            || $vouchers->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all() !== $plan['previous_voucher_ids']
            || $attempts->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all() !== $plan['activation_attempt_ids']) {
            throw new RuntimeException('The original HR account changed before activation recovery could commit.');
        }

        if ($plan['revoke_attempt_ids'] !== []) {
            $updatedAttempts = StaffAuthenticationAttempt::query()
                ->whereIn('id', $plan['revoke_attempt_ids'])
                ->where('user_id', $user->getKey())
                ->where('purpose', 'activation')
                ->whereIn('voucher_id', $plan['previous_voucher_ids'])
                ->whereNull('completed_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revoke_reason' => 'voucher_reissued',
                ]);
            if ($updatedAttempts !== count($plan['revoke_attempt_ids'])) {
                throw new RuntimeException('A pending original activation attempt changed before recovery.');
            }
        }

        if ($plan['revoke_voucher_ids'] !== []) {
            $updatedVouchers = StaffActivationVoucher::query()
                ->whereIn('id', $plan['revoke_voucher_ids'])
                ->where('user_id', $user->getKey())
                ->where('purpose', 'activation')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revoke_reason' => 'voucher_reissued',
                ]);
            if ($updatedVouchers !== count($plan['revoke_voucher_ids'])) {
                throw new RuntimeException('An original activation voucher changed before recovery.');
            }
        }

        if ($plan['pending_enrollment_attempt_id'] !== null) {
            $state->forceFill([
                'pending_two_factor_secret' => null,
                'pending_two_factor_expires_at' => null,
                'pending_enrollment_attempt_id' => null,
            ])->save();
        }

        $this->insertOperatorActivationVoucher(
            (int) $user->getKey(),
            $artifact,
            $plan['operator_reference'],
        );

        $review = $plan['manifest']['review'];
        $this->recordAuditEvent->handle(self::ACTIVATION_REISSUED_EVENT, [
            'operation_id' => $plan['plan_digest'],
            'original_operation_id' => $plan['original_operation_id'],
            'original_audit_event_id' => $plan['original_audit_event_id'],
            'manifest_digest' => $plan['manifest_digest'],
            'capability_digest' => $plan['capability_digest'],
            'institution_id' => $plan['institution_id'],
            'institution_code' => $plan['manifest']['institution']['code'],
            'purpose' => 'activation',
            'mode' => 'standard_24h',
            'user_id' => $user->getKey(),
            'recovery_reference' => $plan['recovery_reference'],
            'original_voucher_id' => $plan['original_voucher_id'],
            'revoked_voucher_ids' => $plan['revoke_voucher_ids'],
            'revoked_attempt_ids' => $plan['revoke_attempt_ids'],
            'new_voucher_id' => $artifact['voucher_id'],
            'new_voucher_public_reference' => $artifact['public_reference'],
            'voucher_issuer_type' => 'bootstrap_operator',
            'activation_artifact' => $artifact['relative_path'],
            'expires_at' => $artifact['expires_at'],
            'approval_reference' => $review['approval_reference'],
            'approver_reference' => $review['approver_reference'],
            'source_reference' => $review['source_reference'],
            'confirmed_factor_preserved' => $state->hasConfirmedTwoFactor(),
        ], 'bootstrap_operator:'.$plan['operator_reference']);
    }

    private function assertSafeDirectoryAncestors(string $directoryPath): void
    {
        if (! str_starts_with($directoryPath, DIRECTORY_SEPARATOR)) {
            $workingDirectory = getcwd();
            if (! is_string($workingDirectory)) {
                throw new RuntimeException('The artifact directory path cannot be resolved safely.');
            }
            $directoryPath = $workingDirectory.DIRECTORY_SEPARATOR.$directoryPath;
        }

        $effectiveUserId = $this->effectiveUserId();
        $currentPath = DIRECTORY_SEPARATOR;
        foreach (explode(DIRECTORY_SEPARATOR, $directoryPath) as $component) {
            if ($component === '') {
                continue;
            }
            if ($component === '.') {
                continue;
            }
            if ($component === '..') {
                throw new RuntimeException('The artifact directory path contains unsafe traversal.');
            }

            $currentPath = rtrim($currentPath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$component;
            $stat = @lstat($currentPath);
            if (! is_array($stat)
                || is_link($currentPath)
                || ($stat['mode'] & 0170000) !== 0040000
                || ! in_array((int) $stat['uid'], [0, $effectiveUserId], true)) {
                throw new RuntimeException('An artifact directory ancestor is unavailable or not owned by root or the operator.');
            }

            $permissions = $stat['mode'] & 07777;
            if (($permissions & 0022) !== 0 && ($permissions & 01000) === 0) {
                throw new RuntimeException('An artifact directory ancestor is group/world writable without safe sticky ownership.');
            }
        }
    }

    private function assertPrivateArtifactDirectory(): string
    {
        $uid = $this->effectiveUserId();
        $storageRoot = storage_path('app');
        $privateRoot = storage_path('app/private');
        $artifactDirectory = storage_path(self::PRIVATE_ARTIFACT_DIRECTORY);
        $this->assertSafeDirectoryAncestors($artifactDirectory);
        if (is_link(storage_path())
            || is_link($storageRoot)
            || is_link($privateRoot)
            || is_link($artifactDirectory)
            || ! is_dir($storageRoot)
            || ! is_dir($privateRoot)
            || ! is_dir($artifactDirectory)) {
            throw new RuntimeException('The owner-only activation artifact directory is unavailable or unsafe.');
        }

        $resolvedStorageRoot = realpath($storageRoot);
        $resolvedPrivateRoot = realpath($privateRoot);
        $resolvedArtifactDirectory = realpath($artifactDirectory);
        $storageStat = @lstat($storageRoot);
        $privateStat = @lstat($privateRoot);
        $artifactStat = @lstat($artifactDirectory);
        if (! is_string($resolvedStorageRoot)
            || ! is_string($resolvedPrivateRoot)
            || ! is_string($resolvedArtifactDirectory)
            || ! str_starts_with($resolvedPrivateRoot, rtrim($resolvedStorageRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
            || ! str_starts_with($resolvedArtifactDirectory, rtrim($resolvedPrivateRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
            || ! is_array($storageStat)
            || ! is_array($privateStat)
            || ! is_array($artifactStat)
            || (int) $storageStat['uid'] !== $uid
            || ($storageStat['mode'] & 0170000) !== 0040000
            || ($storageStat['mode'] & 0022) !== 0
            || (int) $privateStat['uid'] !== $uid
            || ($privateStat['mode'] & 0170000) !== 0040000
            || ($privateStat['mode'] & 0777) !== self::DIRECTORY_MODE
            || (int) $artifactStat['uid'] !== $uid
            || ($artifactStat['mode'] & 0170000) !== 0040000
            || ($artifactStat['mode'] & 0777) !== self::DIRECTORY_MODE) {
            throw new RuntimeException('The owner-only activation artifact directory is not owned or permissioned safely.');
        }

        $this->syncDirectory($resolvedArtifactDirectory);

        return $resolvedArtifactDirectory;
    }

    private function syncDirectory(string $directory): void
    {
        if (! function_exists('fsync')) {
            throw new RuntimeException('Filesystem durability checks are unavailable.');
        }

        $beforeOpen = @lstat($directory);
        $stream = @fopen($directory, 'r');
        if (! is_array($beforeOpen) || ! is_resource($stream)) {
            throw new RuntimeException('The owner-only activation directory cannot be synchronized.');
        }

        try {
            $opened = fstat($stream);
            $pathAfterOpen = @lstat($directory);
            if (! is_array($opened)
                || ! is_array($pathAfterOpen)
                || is_link($directory)
                || (int) $opened['uid'] !== $this->effectiveUserId()
                || ($opened['mode'] & 0170000) !== 0040000
                || ($opened['mode'] & 0777) !== self::DIRECTORY_MODE
                || (int) $opened['dev'] !== (int) $beforeOpen['dev']
                || (int) $opened['ino'] !== (int) $beforeOpen['ino']
                || (int) $pathAfterOpen['dev'] !== (int) $opened['dev']
                || (int) $pathAfterOpen['ino'] !== (int) $opened['ino']
                || ! @fsync($stream)) {
                throw new RuntimeException('The owner-only activation directory cannot be synchronized.');
            }
        } finally {
            fclose($stream);
        }
    }

    private function effectiveUserId(): int
    {
        if (! function_exists('posix_geteuid')) {
            throw new RuntimeException('The invoking operating-system identity cannot be verified.');
        }

        $uid = posix_geteuid();
        if (! is_int($uid) || $uid < 0) {
            throw new RuntimeException('The invoking operating-system identity cannot be verified.');
        }

        return $uid;
    }

    private function tableExists(string $table): bool
    {
        $result = DB::selectOne(
            'SELECT EXISTS (SELECT 1 FROM pg_catalog.pg_tables WHERE schemaname = ? AND tablename = ?) AS present',
            ['public', $table],
            false,
        );

        return in_array($result?->present, [true, 1, '1', 't'], true);
    }

    private function pathExistsIncludingLinks(string $path): bool
    {
        return file_exists($path) || is_link($path) || @lstat($path) !== false;
    }

    private function canonicalIp(string $address): string
    {
        $packed = @inet_pton($address);
        if (! is_string($packed)) {
            throw new RuntimeException('The PostgreSQL server address is invalid.');
        }

        $canonical = @inet_ntop($packed);
        if (! is_string($canonical)) {
            throw new RuntimeException('The PostgreSQL server address is invalid.');
        }

        return strtolower($canonical);
    }

    /** @param array<string, mixed> $value @param list<string> $expected */
    private function assertExactKeys(array $value, array $expected): void
    {
        $this->assertAllowedKeys($value, $expected);
        $actual = array_keys($value);
        sort($actual, SORT_STRING);
        sort($expected, SORT_STRING);
        if ($actual !== $expected) {
            throw new RuntimeException('The private bootstrap manifest is missing required fields.');
        }
    }

    /** @param array<string, mixed> $value @param list<string> $allowed */
    private function assertAllowedKeys(array $value, array $allowed): void
    {
        if (array_diff(array_keys($value), $allowed) !== []) {
            throw new RuntimeException('The private bootstrap manifest contains unsupported fields.');
        }
    }

    private function assertText(mixed $value, int $maximumLength): void
    {
        if (! is_string($value)
            || $value === ''
            || $value !== trim($value)
            || mb_strlen($value) > $maximumLength
            || preg_match('/[\x00-\x1F\x7F]/u', $value) === 1) {
            throw new RuntimeException('A private bootstrap manifest text field is invalid.');
        }
    }

    private function base32(string $bytes): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary = '';
        foreach (str_split($bytes) as $byte) {
            $binary .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($binary, 5) as $chunk) {
            if (strlen($chunk) === 5) {
                $encoded .= $alphabet[bindec($chunk)];
            }
        }

        return $encoded;
    }
}
