<?php

namespace App\Http\Requests\Admission\OfficeInquiries;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class HandleApplicantOfficeInquiryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'expected_handler_id' => ['present', 'nullable', 'string', 'regex:/^[1-9][0-9]{0,18}$/D'],
            'expected_handler_version' => ['required', 'string', 'regex:/^(0|[1-9][0-9]{0,18})$/D'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), array_keys($this->rules())) !== []) {
                $validator->errors()->add('request', 'Unsupported request fields.');
            }
            foreach (['expected_handler_id', 'expected_handler_version'] as $field) {
                $value = $this->input($field);
                if (is_string($value) && strlen($value) === 19 && strcmp($value, '9223372036854775807') > 0) {
                    $validator->errors()->add($field, 'The handling state is outside the supported range.');
                }
            }
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'code' => 'validation_failed',
            'message' => 'Refresh the current handling state before trying again.',
        ], 422, ['Cache-Control' => 'private, no-store']));
    }
}
