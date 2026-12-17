<?php

namespace App\Admission\Actions;

use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Models\Foundation\IntakeRequirementPolicyCondition;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Support\EducationCatalogCorrectionIdentity;
use App\Admission\Support\SyncApplicantIdentity;
use App\Foundation\Actions\RecordAuditEvent;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Models\Admission\AdmissionAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Applicant (or registrar) resubmits after RequestApplicationCorrection (GF-06).
 * needs_correction → pending; never deletes history.
 */
class ResubmitApplicationCorrection
{
    public function __construct(
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly SyncApplicantIdentity $syncIdentity,
    ) {}

    /**
     * @param  array{
     *   contact_email?: string|null,
     *   contact_phone?: string|null,
     *   applicant_type?: string|null,
     *   program_preference_1_code?: string|null,
     *   program_preference_2_code?: string|null,
     *   address_line?: string|null,
     *   city?: string|null,
     *   province?: string|null,
     *   zip_code?: string|null,
     *   last_school_enrolled?: string|null,
     *   strand?: string|null,
     *   resubmission_notes?: string|null,
     * }  $changes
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

            if ($attempt->status !== AdmissionAttempt::STATUS_NEEDS_CORRECTION) {
                throw new RuntimeException('Attempt is not awaiting correction.');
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
                'lrn',
                'place_of_birth',
                'citizenship',
                'religion',
                'strand',
                'indigenous_peoples_status',
                'cultural_minority_group',
                'pwd_status',
                'solo_parent_status',
                'four_ps_status',
                ...AdmissionEducationFields::NEW_FIELDS,
                'education_catalog_entry_id',
                'education_catalog_entry_version',
                'education_catalog_choice',
            ];

            $payload = [
                'status' => AdmissionAttempt::STATUS_PENDING,
                'version' => $attempt->version + 1,
            ];

            foreach ($fillable as $field) {
                if (array_key_exists($field, $changes)) {
                    $val = $changes[$field] === '' ? null : $changes[$field];
                    $payload[$field] = $val;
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
            }
            foreach (['lrn', 'place_of_birth', 'citizenship', 'religion'] as $snapshotField) {
                if (array_key_exists($snapshotField, $identityResult['changed'])) {
                    $payload[$snapshotField] = $identityResult['after'][$snapshotField];
                }
            }

            foreach ($identityResult['synced_attempt_contact'] as $contactField => $contactValue) {
                if (! array_key_exists($contactField, $payload) || (string) ($payload[$contactField] ?? '') === (string) ($attempt->{$contactField} ?? '')) {
                    $payload[$contactField] = $contactValue;
                }
            }

            if (isset($payload['program_preference_1_code'])) {
                $payload['preferred_program_code'] = $payload['program_preference_1_code'];
            }
            $payload = array_replace($payload, app(EducationCatalogCorrectionIdentity::class)->resolve($attempt, $payload));

            $notes = trim((string) ($changes['resubmission_notes'] ?? ''));
            if ($notes !== '') {
                $prior = trim((string) $attempt->correction_notes);
                $payload['correction_notes'] = ($prior !== '' ? $prior."\n" : '').'Resubmitted: '.$notes;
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

            $auditPayload = [
                'attempt_id' => $attempt->id,
                'reference_code' => $attempt->reference_code,
                'actor_user_id' => $actor->id,
                'identity_fields' => array_keys($identityResult['changed']),
            ];

            if ($identityResult['changed'] !== []) {
                $auditPayload['before_identity'] = $identityResult['before'];
                $auditPayload['after_identity'] = $identityResult['after'];
            }

            $this->recordAuditEvent->handle('admission.correction_resubmitted', $auditPayload, (string) $actor->id);

            return $attempt->fresh(['identity', 'gradeValues']);
        });
    }
}
