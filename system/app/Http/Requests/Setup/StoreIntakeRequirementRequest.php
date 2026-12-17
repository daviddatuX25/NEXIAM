<?php

namespace App\Http\Requests\Setup;

use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreIntakeRequirementRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->input('code')) ? mb_strtolower(trim($this->input('code'))) : $this->input('code'),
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
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('intake_requirements', 'code')->where(
                    fn (Builder $query): Builder => $query->where('institution_id', Institution::current()->id),
                ),
            ],
            'label' => ['required', 'string', 'max:255'],
            'details_plain_text' => ['nullable', 'string', 'max:2000'],
            'applicant_track' => ['required', Rule::in(IntakeRequirement::TRACKS)],
            'item_kind' => ['required', Rule::in(IntakeRequirement::KINDS)],
            'is_mandatory' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'online_submission_enabled' => ['sometimes', 'boolean'],
            'show_optional_upload_on_apply' => ['sometimes', 'boolean'],
            'include_photo_on_official_form' => ['sometimes', 'boolean'],
            'condition_mode' => ['sometimes', 'string', Rule::in(['ALL', 'ANY', 'all', 'any'])],
            'conditions' => ['sometimes', 'array', 'max:4'],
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
            'institution_id' => ['prohibited'],
            'id' => ['prohibited'],
            'version' => ['prohibited'],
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
            if ((bool) $this->input('include_photo_on_official_form', false)
                && $this->input('code') !== 'passport_photos') {
                $validator->errors()->add(
                    'include_photo_on_official_form',
                    'Only the passport-photos requirement can authorize a photo on the official ICAT form.'
                );
            }
        });
    }
}
