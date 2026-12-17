<?php

namespace App\Admission\Queries;

use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Support\AttemptProgramFacts;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionDocumentCorrectionRequest;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\User;

/**
 * Registrar attempt detail — single-record authority for P-REG-02.
 */
final class ShowAdmissionAttemptQuery
{
    /**
     * @return array<string, mixed>
     */
    public function handle(AdmissionAttempt $attempt, ?User $staffActor = null): array
    {
        $attempt->loadMissing([
            'identity:id,first_name,middle_name,last_name,suffix,birthdate,sex,email,phone,lrn,place_of_birth,citizenship,religion,campus_preference_1,campus_preference_2',
            'academicCycle:id,code,name',
            'applicationWindow:id,academic_cycle_id,exam_scheduling_requires_acceptance',
            'gradeValues:id,admission_attempt_id,field_code,value',
            'privacyPolicy:id,title',
        ]);
        $consent = $this->consentProjection($attempt);

        $documentChecklist = app(AttemptRequirementChecklistQuery::class)->get($attempt, $staffActor);
        $requestHistory = AdmissionDocumentCorrectionRequest::applicantProjectionFor($attempt)['requests'];

        $identity = $attempt->identity;
        $name = trim(implode(' ', array_filter([
            $identity?->first_name,
            $identity?->middle_name,
            $identity?->last_name,
            $identity?->suffix,
        ])));
        $canViewDeclarations = false;
        if ($staffActor !== null) {
            $authorizer = app(CapabilityAuthorizer::class);
            $canViewDeclarations = $authorizer->decideFresh(
                $staffActor,
                CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW,
                [
                    'office' => 'registrar',
                    'institution_id' => (int) $attempt->institution_id,
                ],
            )->allowed;
        }
        $declarations = $canViewDeclarations ? [
            'indigenous_peoples_status' => $attempt->indigenous_peoples_status?->value ?? $attempt->indigenous_peoples_status,
            'cultural_minority_group' => $attempt->cultural_minority_group,
            'pwd_status' => $attempt->pwd_status?->value ?? $attempt->pwd_status,
            'solo_parent_status' => $attempt->solo_parent_status?->value ?? $attempt->solo_parent_status,
            'four_ps_status' => $attempt->four_ps_status?->value ?? $attempt->four_ps_status,
        ] : null;

        return [
            'id' => $attempt->id,
            'reference_code' => $attempt->reference_code,
            'status' => $attempt->status,
            'exam_scheduling_requires_acceptance' => $attempt->requiresAcceptanceForExamScheduling(),
            'version' => $attempt->version,
            'applicant_name' => $name !== '' ? $name : 'Unknown',
            'identity' => [
                'first_name' => $identity?->first_name,
                'middle_name' => $identity?->middle_name,
                'last_name' => $identity?->last_name,
                'suffix' => $identity?->suffix,
                'birthdate' => $identity?->birthdate?->toDateString(),
                'sex' => $identity?->sex,
                'email' => $identity?->email,
                'phone' => $identity?->phone,
                'lrn' => $identity?->lrn,
                'place_of_birth' => $identity?->place_of_birth,
                'citizenship' => $identity?->citizenship,
                'religion' => $identity?->religion,
                'campus_preference_1' => $identity?->campus_preference_1,
                'campus_preference_2' => $identity?->campus_preference_2,
            ],
            'lrn' => $attempt->lrn,
            'place_of_birth' => $attempt->place_of_birth,
            'citizenship' => $attempt->citizenship,
            'religion' => $attempt->religion,
            'campus_preference_1' => $attempt->campus_preference_1,
            'campus_preference_2' => $attempt->campus_preference_2,
            'contact_email' => $attempt->contact_email ?? $identity?->email,
            'contact_phone' => $attempt->contact_phone ?? $identity?->phone,
            'applicant_type' => $attempt->applicant_type,
            'last_school_enrolled' => $attempt->last_school_enrolled,
            'strand' => $attempt->strand,
            ...$attempt->only(AdmissionEducationFields::NEW_FIELDS),
            ...$attempt->only([
                'education_catalog_entry_id',
                'education_catalog_entry_version',
                'education_catalog_choice',
                'education_catalog_snapshot',
            ]),
            'program_preferences' => array_values(array_filter([
                $attempt->program_preference_1_code,
                $attempt->program_preference_2_code,
                $attempt->program_preference_3_code,
            ])),
            'preferred_program_code' => $attempt->program_preference_1_code
                ?? $attempt->preferred_program_code,
            'address' => [
                'line' => $attempt->address_line,
                'city' => $attempt->city,
                'province' => $attempt->province,
                'zip_code' => $attempt->zip_code,
            ],
            'indigenous_peoples_status' => $declarations['indigenous_peoples_status'] ?? null,
            'cultural_minority_group' => $declarations['cultural_minority_group'] ?? null,
            'pwd_status' => $declarations['pwd_status'] ?? null,
            'solo_parent_status' => $declarations['solo_parent_status'] ?? null,
            'four_ps_status' => $declarations['four_ps_status'] ?? null,
            'declarations' => $declarations,
            'dismissal_reason' => $attempt->dismissal_reason,
            'cycle' => [
                'code' => $attempt->academicCycle?->code,
                'name' => $attempt->academicCycle?->name,
            ],
            'consent' => $consent,
            'document_checklist' => [
                ...$documentChecklist,
                'flags' => [
                    'documents_view' => $documentChecklist['documents_view'] ?? false,
                    'documents_initialize' => $documentChecklist['documents_initialize'] ?? false,
                    'documents_verify' => $documentChecklist['documents_verify'] ?? false,
                    'documents_reconcile' => $documentChecklist['documents_reconcile'] ?? false,
                    'documents_request' => $documentChecklist['documents_request'] ?? false,
                ],
                'request_history' => $requestHistory,
                'expected_version' => (int) $attempt->version,
            ],
            'is_clearance_confirmed' => AttemptProgramFacts::isClearanceConfirmed($attempt),
            'has_active_legacy_stamp' => AttemptProgramFacts::activeStamp($attempt) !== null,
            'submitted_at' => $attempt->created_at?->toIso8601String(),
            'accepted_at' => $attempt->accepted_at?->toIso8601String(),
            'dismissed_at' => $attempt->dismissed_at?->toIso8601String(),
            'archived_at' => $attempt->archived_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{source: string, policy_id: ?int, legacy_policy_id: ?int, public_policy_id: ?int, revision_id: ?int, revision: ?int, digest: ?string, title: ?string, revision_known: bool}|null
     */
    private function consentProjection(AdmissionAttempt $attempt): ?array
    {
        $receipt = $attempt->payload['consent'] ?? null;
        if ($attempt->public_policy_id !== null
            && is_array($receipt)
            && ($receipt['source'] ?? null) === 'public_policy'
            && (int) ($receipt['policy_id'] ?? 0) === (int) $attempt->public_policy_id) {
            $revisionId = filter_var($receipt['revision_id'] ?? null, FILTER_VALIDATE_INT);
            $revisionNumber = filter_var($receipt['revision'] ?? null, FILTER_VALIDATE_INT);
            $digest = $receipt['digest'] ?? null;
            if ($revisionId === false || $revisionId < 1 || $revisionNumber === false || $revisionNumber < 1
                || ! is_string($digest) || preg_match('/\A[a-f0-9]{64}\z/', $digest) !== 1) {
                return $this->unknownRecordedConsent($attempt);
            }

            $revision = PublicPolicyRevision::query()
                ->whereKey($revisionId)
                ->where('public_policy_id', $attempt->public_policy_id)
                ->where('institution_id', $attempt->institution_id)
                ->where('state', 'published')
                ->first();
            if ($revision === null || (int) $revision->revision !== $revisionNumber
                || ! hash_equals($revision->contentDigest(), $digest)) {
                return $this->unknownRecordedConsent($attempt);
            }

            return [
                'source' => 'public_policy',
                'policy_id' => (int) $attempt->public_policy_id,
                'legacy_policy_id' => null,
                'public_policy_id' => (int) $attempt->public_policy_id,
                'revision_id' => (int) $revision->getKey(),
                'revision' => (int) $revision->revision,
                'digest' => $digest,
                'title' => $revision->title,
                'revision_known' => true,
            ];
        }

        return $this->unknownRecordedConsent($attempt);
    }

    /**
     * @return array{source: string, policy_id: ?int, legacy_policy_id: ?int, public_policy_id: ?int, revision_id: null, revision: null, digest: null, title: ?string, revision_known: false}|null
     */
    private function unknownRecordedConsent(AdmissionAttempt $attempt): ?array
    {
        if ($attempt->privacy_policy_id !== null && $attempt->public_policy_id !== null) {
            return [
                'source' => 'unverified',
                'policy_id' => null,
                'legacy_policy_id' => (int) $attempt->privacy_policy_id,
                'public_policy_id' => (int) $attempt->public_policy_id,
                'revision_id' => null,
                'revision' => null,
                'digest' => null,
                'title' => null,
                'revision_known' => false,
            ];
        }

        if ($attempt->privacy_policy_id !== null) {
            return [
                'source' => 'legacy_privacy_policy',
                'policy_id' => (int) $attempt->privacy_policy_id,
                'legacy_policy_id' => (int) $attempt->privacy_policy_id,
                'public_policy_id' => null,
                'revision_id' => null,
                'revision' => null,
                'digest' => null,
                'title' => $attempt->privacyPolicy?->title,
                'revision_known' => false,
            ];
        }

        if ($attempt->public_policy_id !== null) {
            return [
                'source' => 'public_policy',
                'policy_id' => (int) $attempt->public_policy_id,
                'legacy_policy_id' => null,
                'public_policy_id' => (int) $attempt->public_policy_id,
                'revision_id' => null,
                'revision' => null,
                'digest' => null,
                'title' => null,
                'revision_known' => false,
            ];
        }

        return null;
    }
}
