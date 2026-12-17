<?php

namespace App\Http\Requests\Setup;

use App\Models\Foundation\IntakeRequirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateIntakeRequirementRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => is_string($this->input('label')) ? trim($this->input('label')) : $this->input('label'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'details_plain_text' => ['nullable', 'string', 'max:2000'],
            'applicant_track' => ['required', Rule::in(IntakeRequirement::TRACKS)],
            'item_kind' => ['required', Rule::in(IntakeRequirement::KINDS)],
            'is_mandatory' => ['required', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'online_submission_enabled' => ['sometimes', 'boolean'],
            'show_optional_upload_on_apply' => ['sometimes', 'boolean'],
            'include_photo_on_official_form' => ['sometimes', 'boolean'],
            'condition_mode' => ['sometimes', 'string', Rule::in(['ALL', 'ANY', 'all', 'any'])],
            'conditions' => ['sometimes', 'array', 'max:4'],
            'conditions.*' => ['array:field_key,equals_value'],
            'conditions.*.field_key' => [
                'required_with:conditions',
                'string',
                'distinct',
                Rule::in(['indigenous_peoples_status', 'pwd_status', 'solo_parent_status', 'four_ps_status']),
            ],
            'conditions.*.equals_value' => [
                'required_with:conditions',
                'string',
                Rule::in(['yes', 'no']),
            ],
            'expected_version' => ['required', 'integer', 'min:1'],
            'expected_policy_revision' => ['present', 'nullable', 'integer', 'min:1'],
            'code' => ['prohibited'],
            'institution_id' => ['prohibited'],
            'current_policy_id' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $online = (bool) $this->input('online_submission_enabled', false);
            $showApply = (bool) $this->input('show_optional_upload_on_apply', false);
            if ($showApply && ! $online) {
                $validator->errors()->add(
                    'show_optional_upload_on_apply',
                    'Showing optional upload on Apply requires online submission to be enabled.'
                );
            }
            $requirement = $this->route('requirement');
            if ((bool) $this->input('include_photo_on_official_form', false)
                && (! $requirement instanceof IntakeRequirement || $requirement->code !== 'passport_photos')) {
                $validator->errors()->add(
                    'include_photo_on_official_form',
                    'Only the passport-photos requirement can authorize a photo on the official ICAT form.'
                );
            }
        });
    }
}
