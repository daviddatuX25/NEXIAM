<?php

namespace App\Admission\Data;

/**
 * Validated public intake shape — mirrors legacy Apply fields with greenfield REWRITE notes.
 *
 * Disposition vs legacy:
 * - PRESERVE: identity, contact, school, track-aware academic history, address, two program preferences, privacy consent
- RETIRE: catalog-driven digital grades; hard-copy Form 138/TOR evidence remains separate
- REWRITE: program prefs use Program.code; access key hashed only (D-085)
- REJECT: accept_immediately on public path; hard-coded subject columns
 */
final class AdmissionIntakeData
{
    /**
     * @param  list<string>  $programPreferenceCodes  Exactly two distinct active, admission-offered program codes
     */
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $birthdate,
        public readonly string $sex,
        public readonly ?string $contactEmail,
        public readonly string $applicantType,
        public readonly array $programPreferenceCodes,
        public readonly ?string $middleName = null,
        public readonly ?string $suffix = null,
        public readonly ?string $contactPhone = null,
        public readonly ?string $lastSchoolEnrolled = null,
        public readonly ?string $strand = null,
        public readonly ?string $addressLine = null,
        public readonly ?string $city = null,
        public readonly ?string $province = null,
        public readonly ?string $zipCode = null,
        public readonly bool $termsAccepted = false,
        public readonly ?int $publicPolicyId = null,
        public readonly ?int $publicPolicyRevisionId = null,
        public readonly ?string $publicPolicyRevisionDigest = null,
        public readonly ?float $gwa = null,
        public readonly ?string $gwaScale = null,
        public readonly ?string $indigenousPeoplesStatus = null,
        public readonly ?string $culturalMinorityGroup = null,
        public readonly ?string $pwdStatus = null,
        public readonly ?string $soloParentStatus = null,
        public readonly ?string $fourPsStatus = null,
        public readonly ?string $lrn = null,
        public readonly ?string $placeOfBirth = null,
        public readonly ?string $citizenship = null,
        public readonly ?string $religion = null,
        public readonly ?string $campusPreference2 = null,
        public readonly ?string $shsCompletionStatus = null,
        public readonly ?string $shsSchoolAddress = null,
        public readonly ?int $shsCompletionMonth = null,
        public readonly ?int $shsCompletionYear = null,
        public readonly ?string $priorSchoolAddress = null,
        public readonly ?int $priorAttendedMonth = null,
        public readonly ?int $priorAttendedYear = null,
        public readonly ?string $alsProviderName = null,
        public readonly ?string $alsProviderAddress = null,
        public readonly ?int $alsCompletionMonth = null,
        public readonly ?int $alsCompletionYear = null,
        public readonly ?int $educationCatalogEntryId = null,
        public readonly ?int $educationCatalogEntryVersion = null,
        public readonly ?string $educationCatalogChoice = null,
) {}

    public function primaryProgramCode(): string
    {
        return $this->programPreferenceCodes[0];
    }
}
