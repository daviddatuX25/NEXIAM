<?php

declare(strict_types=1);

namespace App\Http\Requests\Staff;

use App\Auth\Support\StaffSurface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateStaffProfileNameRequest extends FormRequest
{
    public function authorize(StaffSurface $staffSurface): bool
    {
        return $staffSurface->allows($this);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'suffix' => ['sometimes', 'nullable', 'string', 'max:30'],
            'credentials' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasFirst = $this->exists('first_name');
                $hasLast = $this->exists('last_name');
                $hasAnyNamePart = $hasFirst || $this->exists('middle_name') || $hasLast || $this->exists('suffix');

                if ($hasFirst !== $hasLast || ($hasAnyNamePart && (! $hasFirst || ! $hasLast))) {
                    $validator->errors()->add('last_name', 'First and last name must be updated together.');
                } elseif (! $hasFirst && ! $this->exists('credentials')) {
                    $validator->errors()->add('first_name', 'Enter your first and last name or update your credentials.');
                }
            },
        ];
    }
}
