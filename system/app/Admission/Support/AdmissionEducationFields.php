<?php

namespace App\Admission\Support;

use App\Admission\Data\AdmissionIntakeData;
use App\Models\Admission\AdmissionAttempt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class AdmissionEducationFields
{
    public const NEW_FIELDS = [
        'shs_completion_status', 'shs_school_address', 'shs_completion_month', 'shs_completion_year',
        'prior_school_address', 'prior_attended_month', 'prior_attended_year',
        'als_provider_name', 'als_provider_address', 'als_completion_month', 'als_completion_year',
    ];

    public const NEW_APPLICANT_SHS_OPTIONS = [
        ['value' => 'STEM', 'label' => 'STEM'],
        ['value' => 'ABM', 'label' => 'ABM'],
        ['value' => 'HUMSS', 'label' => 'HUMSS'],
        ['value' => 'GAS', 'label' => 'GAS'],
        ['value' => 'TVL-ICT', 'label' => 'TVL-ICT'],
        ['value' => 'TVL-HE', 'label' => 'TVL-HE'],
        ['value' => 'TVL-IA', 'label' => 'TVL-IA'],
        ['value' => 'TVL-AFA', 'label' => 'TVL-AFA'],
        ['value' => 'SPORTS', 'label' => 'SPORTS'],
        ['value' => 'ARTS', 'label' => 'ARTS'],
        ['value' => 'ACADEMIC', 'label' => 'Academic Track (Strengthened SHS)'],
        ['value' => 'TECHPRO', 'label' => 'Technical Professional Track (TechPro)'],
        ['value' => 'TVL', 'label' => 'Technical-Vocational-Livelihood (TVL)'],
        ['value' => 'MARITIME', 'label' => 'Pre-Baccalaureate Maritime'],
    ];

    /** @return list<string> */
    public static function newApplicantShsValues(): array
    {
        return array_column(self::NEW_APPLICANT_SHS_OPTIONS, 'value');
    }

    public const EDUCATION_FIELDS = ['applicant_type', 'last_school_enrolled', 'strand', ...self::NEW_FIELDS];

    /** @return array<string, array<mixed>> */
    public static function rules(string $type, bool $required = true): array
    {
        $shs = $required && $type === 'new' ? 'required' : 'nullable';
        $prior = $required && $type === 'transferee' ? 'required' : 'nullable';
        $als = $required && $type === 'als' ? 'required' : 'nullable';
        $school = $required && $type !== 'als' ? 'required' : 'nullable';
        $core = $required ? 'required' : 'nullable';

        return [
            'citizenship' => [$core, 'string', 'max:100'],
            'place_of_birth' => [$core, 'string', 'max:255'],
            'last_school_enrolled' => [$school, 'string', 'max:255'],
            'strand' => [$school, 'string', 'max:255'],
            'shs_completion_status' => [$shs, 'string', Rule::in(['currently_enrolled', 'graduated'])],
            'shs_school_address' => ['nullable', 'string', 'max:500'],
            'shs_completion_month' => [$shs, 'integer', 'between:1,12'],
            'shs_completion_year' => [$shs, 'integer', 'between:1000,9999'],
            'prior_school_address' => ['nullable', 'string', 'max:500'],
            'prior_attended_month' => [$prior, 'integer', 'between:1,12'],
            'prior_attended_year' => [$prior, 'integer', 'between:1000,9999'],
            'als_provider_name' => [$als, 'string', 'max:255'],
            'als_provider_address' => [$als, 'string', 'max:500'],
            'als_completion_month' => [$als, 'integer', 'between:1,12'],
            'als_completion_year' => [$als, 'integer', 'between:1000,9999'],
        ];
    }

    /** @param array<string, mixed> $data */
    public static function validateNew(array $data): void
    {
        Validator::make($data, [
            'applicant_type' => ['required', Rule::in(['new', 'transferee', 'als'])],
            ...self::rules((string) ($data['applicant_type'] ?? '')),
        ])->validate();
    }

    /** @param array<string, mixed> $changes */
    public static function validateChanges(AdmissionAttempt $attempt, array $changes): void
    {
        foreach (['citizenship' => 100, 'place_of_birth' => 255] as $field => $maximum) {
            if (array_key_exists($field, $changes) && self::value($changes[$field]) !== self::value($attempt->{$field})) {
                Validator::make($changes, [$field => ['required', 'string', 'max:'.$maximum]])->validate();
            }
        }
        $changed = false;
        foreach (self::EDUCATION_FIELDS as $field) {
            if (array_key_exists($field, $changes) && self::value($changes[$field]) !== self::value($attempt->{$field})) {
                $changed = true;
                break;
            }
        }
        if (! $changed) {
            return;
        }
        $effective = array_replace(
            $attempt->only(self::EDUCATION_FIELDS),
            array_intersect_key($changes, array_flip(self::EDUCATION_FIELDS)),
        );
        $rules = self::rules((string) ($effective['applicant_type'] ?? ''));
        unset($rules['citizenship'], $rules['place_of_birth']);
        Validator::make($effective, [
            'applicant_type' => ['required', Rule::in(['new', 'transferee', 'als'])],
            ...$rules,
        ])->validate();
    }

    /** @param array<string, mixed> $data @return array<string, string|int|null> */
    public static function snapshot(array $data): array
    {
        $result = [];
        foreach (self::NEW_FIELDS as $field) {
            $value = self::value($data[$field] ?? null);
            $result[$field] = $value === null ? null : (str_ends_with($field, '_month') || str_ends_with($field, '_year') ? (int) $value : $value);
        }

        return $result;
    }

    /** @return array<string, string|int|null> */
    public static function fromIntake(AdmissionIntakeData $intake): array
    {
        return [
            'applicant_type' => $intake->applicantType,
            'citizenship' => $intake->citizenship,
            'place_of_birth' => $intake->placeOfBirth,
            'last_school_enrolled' => $intake->lastSchoolEnrolled,
            'strand' => $intake->strand,
            'shs_completion_status' => $intake->shsCompletionStatus,
            'shs_school_address' => $intake->shsSchoolAddress,
            'shs_completion_month' => $intake->shsCompletionMonth,
            'shs_completion_year' => $intake->shsCompletionYear,
            'prior_school_address' => $intake->priorSchoolAddress,
            'prior_attended_month' => $intake->priorAttendedMonth,
            'prior_attended_year' => $intake->priorAttendedYear,
            'als_provider_name' => $intake->alsProviderName,
            'als_provider_address' => $intake->alsProviderAddress,
            'als_completion_month' => $intake->alsCompletionMonth,
            'als_completion_year' => $intake->alsCompletionYear,
        ];
    }

    private static function value(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);

            return $value === '' ? null : $value;
        }

        return is_int($value) ? (string) $value : $value;
    }
}
