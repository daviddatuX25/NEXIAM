<?php

namespace App\Admission\Support;

use App\Admission\Queries\EducationCatalogIntake;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Auth\Access\AuthorizationException;

final class EducationCatalogCorrectionIdentity
{
    /** @param array<string, mixed> $changes */
    public function lockInstitutionFence(AdmissionAttempt $attempt, array $changes, User $actor, bool $applicantOwned = false, bool $requireAcceptance = false): void
    {
        if (! app(EducationCatalogIntake::class)->enabled()
            || array_intersect(
                ['applicant_type', 'strand', 'education_catalog_entry_id', 'education_catalog_entry_version', 'education_catalog_choice'],
                array_keys($changes),
            ) === []) {
            return;
        }

        $resource = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        if ($applicantOwned) {
            Institution::query()->whereKey($resource->institution_id)->lockForUpdate()->firstOrFail();
            $this->authorizeContext($resource, $actor, true, $requireAcceptance);
        } else {
            $fenced = app(StaffAuthorityFence::class)->lock($actor);
            if ((int) $fenced['institution_id'] !== (int) $resource->institution_id) {
                throw new AuthorizationException('Current scoped Registrar correction authority is required.');
            }
            $actor = $fenced['actor'];
            $this->authorizeContext($resource, $actor, false, $requireAcceptance);
        }
    }

    /** @param array<string, mixed> $changes @return array<string, mixed> */
    public function resolve(AdmissionAttempt $attempt, array $changes): array
    {
        $identityKeys = ['education_catalog_entry_id', 'education_catalog_entry_version', 'education_catalog_choice'];
        $pathway = (string) ($changes['applicant_type'] ?? $attempt->applicant_type);
        $text = array_key_exists('strand', $changes) ? $changes['strand'] : $attempt->strand;
        $educationUnchanged = $pathway === $attempt->applicant_type && $text === $attempt->strand;
        $identityKeysPresent = array_intersect($identityKeys, array_keys($changes)) !== [];

        if ($educationUnchanged && ! $identityKeysPresent) {
            return [];
        }
        if ($educationUnchanged && $identityKeysPresent) {
            $attemptIdentity = $attempt->only([...$identityKeys, 'education_catalog_snapshot']);
            $identityUnchanged = (isset($changes['education_catalog_entry_id']) ? (int) $changes['education_catalog_entry_id'] : null)
                    === ($attempt->education_catalog_entry_id === null ? null : (int) $attempt->education_catalog_entry_id)
                && (isset($changes['education_catalog_entry_version']) ? (int) $changes['education_catalog_entry_version'] : null)
                    === ($attempt->education_catalog_entry_version === null ? null : (int) $attempt->education_catalog_entry_version)
                && (isset($changes['education_catalog_choice']) ? (string) $changes['education_catalog_choice'] : null)
                    === $attempt->education_catalog_choice;
            $identityEmpty = true;
            foreach ($identityKeys as $key) {
                if (isset($changes[$key]) && $changes[$key] !== '') {
                    $identityEmpty = false;
                    break;
                }
            }
            if ($identityUnchanged || $identityEmpty) {
                return $attemptIdentity;
            }
        }

        $educationCatalogIntake = app(EducationCatalogIntake::class);
        if (! $educationCatalogIntake->enabled()) {
            return EducationCatalogIdentity::clearWhenPathwayChanges($attempt, $changes);
        }

        return $educationCatalogIntake->resolve(
            (int) $attempt->institution_id,
            $pathway,
            isset($changes['education_catalog_entry_id']) ? (int) $changes['education_catalog_entry_id'] : null,
            isset($changes['education_catalog_entry_version']) ? (int) $changes['education_catalog_entry_version'] : null,
            isset($changes['education_catalog_choice']) ? (string) $changes['education_catalog_choice'] : null,
            is_string($text) ? $text : null,
        );
    }

    private function authorizeContext(AdmissionAttempt $attempt, User $actor, bool $applicantOwned, bool $requireAcceptance): void
    {
        $principal = User::query()->with('staffProfile')->find($actor->getKey());
        if ($principal === null) {
            throw new AuthorizationException('Current intake authority is required.');
        }
        if ($applicantOwned) {
            if (! ApplicantScope::attemptBelongsToUser($attempt, $principal)) {
                throw new AuthorizationException('This application does not belong to the current applicant.');
            }

            return;
        }
        if ($principal->staffProfile?->isActive() !== true || $principal->staffProfile->deactivated_at !== null
            || ! app(CapabilityAuthorizer::class)->decideFresh($principal, CapabilityCatalog::REGISTRAR_APPLICATIONS_CORRECT, [
                'institution_id' => (int) $attempt->institution_id,
                'office' => 'registrar',
            ])->allowed) {
            throw new AuthorizationException('Current scoped Registrar correction authority is required.');
        }
        if ($requireAcceptance && ! app(CapabilityAuthorizer::class)->decideFresh($principal, CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT, [
            'institution_id' => (int) $attempt->institution_id,
            'office' => 'registrar',
        ])->allowed) {
            throw new AuthorizationException('Current scoped Registrar acceptance authority is required.');
        }
    }
}
