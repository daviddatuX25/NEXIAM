<?php

namespace App\Admission\Actions;

use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\EducationCatalogCorrectionIdentity;
use App\Admission\Support\SyncApplicantIdentity;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\IntakeRequirementPolicyCondition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Applicant OWN quiet amendment while still pending (before accept/pipeline freeze).
 * Distinct from Request/Resubmit correction and from post-accept authority reconsider (HOLD).
 */
class AmendPendingAdmissionAttempt
{
    public function __construct(
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly SyncApplicantIdentity $syncIdentity,
    ) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function handle(AdmissionAttempt $attempt, User $actor, int $expectedVersion, array $changes): AdmissionAttempt
    {
        return DB::transaction(function () use ($attempt, $actor, $expectedVersion, $changes): AdmissionAttempt {
            app(EducationCatalogCorrectionIdentity::class)->lockInstitutionFence($attempt, $changes, $actor, applicantOwned: true);
            $attempt = AdmissionAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $beforeDocumentFacts = $attempt->only(['applicant_type', ...IntakeRequirementPolicyCondition::ALLOWED_FIELDS]);

            if ((int) $attempt->version !== $expectedVersion) {
                throw new RuntimeException('Stale admission attempt version.');
            }

            if ($attempt->status !== AdmissionAttempt::STATUS_PENDING) {
                throw new RuntimeException(
                    'Only pending applications can be quietly amended. After acceptance, changes need registrar authority.',
                );
            }

            if ($attempt->examAssignments()->exists()) {
                throw new RuntimeException(
                    'An examination session has already been assigned. Changes now require registrar authority.',
                );
            }
            AdmissionEducationFields::validateChanges($attempt, $changes);

            $identityResult = $this->syncIdentity->handle($attempt, $changes, allowBirthdate: false);

            $fillable = [
                'contact_email',
                'contact_phone',
                'applicant_type',
                'program_preference_1_code',
                'program_preference_2_code',
                'address_line',
                'city',
                'province',
                'zip_code',
                'campus_preference_2',
                'last_school_enrolled',
                'strand',
                'lrn',
                'place_of_birth',
                'citizenship',
                'religion',
                'indigenous_peoples_status',
                'cultural_minority_group',
                'pwd_status',
                'solo_parent_status',
                ...AdmissionEducationFields::NEW_FIELDS,
                'education_catalog_entry_id',
                'education_catalog_entry_version',
                'education_catalog_choice',
                'four_ps_status',
            ];

            $payload = ['version' => $attempt->version + 1];
            $changed = [];
            foreach ($fillable as $field) {
                if (array_key_exists($field, $changes)) {
                    $val = $changes[$field] === '' ? null : $changes[$field];
                    $payload[$field] = $val;
                    $changed[] = $field;
                }
            }
            $effectiveDeclaration = array_key_exists('indigenous_peoples_status', $payload)
                ? $payload['indigenous_peoples_status']
                : $attempt->indigenous_peoples_status;
            $requestedGroup = array_key_exists('cultural_minority_group', $payload)
                ? $payload['cultural_minority_group']
                : $attempt->cultural_minority_group;
            $normalizedGroup = ApplicantStatusDeclarationResponse::normalizeCulturalMinorityGroup($effectiveDeclaration, $requestedGroup);
            if (array_key_exists('cultural_minority_group', $payload) || $normalizedGroup !== $attempt->cultural_minority_group) {
                $payload['cultural_minority_group'] = $normalizedGroup;
                if (! in_array('cultural_minority_group', $changed, true)) {
                    $changed[] = 'cultural_minority_group';
                }
            }
            foreach (['lrn', 'place_of_birth', 'citizenship', 'religion'] as $snapshotField) {
                if (array_key_exists($snapshotField, $identityResult['changed'])) {
                    $payload[$snapshotField] = $identityResult['after'][$snapshotField];
                    $changed[] = $snapshotField;
                }
            }

            foreach ($identityResult['synced_attempt_contact'] as $contactField => $contactValue) {
                if (! array_key_exists($contactField, $payload) || (string) ($payload[$contactField] ?? '') === (string) ($attempt->{$contactField} ?? '')) {
                    $payload[$contactField] = $contactValue;
                    if (! in_array($contactField, $changed, true)) {
                        $changed[] = $contactField;
                    }
                }
            }

            if (isset($payload['program_preference_1_code'])) {
                $payload['preferred_program_code'] = $payload['program_preference_1_code'];
            }
            $catalogIdentityChanges = app(EducationCatalogCorrectionIdentity::class)->resolve($attempt, $payload);
            if ($catalogIdentityChanges !== []) {
                $payload = array_replace($payload, $catalogIdentityChanges);
                $changed = [...$changed, ...array_keys($catalogIdentityChanges)];
            }

            if ($identityResult['changed'] === [] && $changed === []) {
                throw new RuntimeException('No fields to update.');
            }

            $attempt->fill($payload);
            $attempt->save();
            if (\App\Support\Media\DocumentStorageMode::enabled()) {
                app(AdmissionDocumentWorkflow::class)->invalidateReferencedFacts(
                    $attempt,
                    $beforeDocumentFacts,
                    $attempt->only(['applicant_type', ...IntakeRequirementPolicyCondition::ALLOWED_FIELDS]),
                    $actor,
                );
            }

            // Audited, but not a loud queue flag — pending self-fix is quiet by product rule.
            $auditPayload = [
                'attempt_id' => $attempt->id,
                'reference_code' => $attempt->reference_code,
                'fields' => $changed,
                'identity_fields' => array_keys($identityResult['changed']),
                'visibility' => 'quiet_pending',
            ];

            if ($identityResult['changed'] !== []) {
                $auditPayload['before_identity'] = $identityResult['before'];
                $auditPayload['after_identity'] = $identityResult['after'];
            }

            $this->recordAuditEvent->handle('admission.applicant_amended_pending', $auditPayload, (string) $actor->id);

            return $attempt->fresh(['identity', 'gradeValues']);
        });
    }
}
