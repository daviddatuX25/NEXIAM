<?php

namespace App\Http\Requests\Examination;

use App\Notifications\Policies\ExamNotificationPolicy;
use App\Models\Examination\ExamSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateExamSessionBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_cycle_id' => ['required', 'integer', 'min:1', Rule::exists('academic_cycles', 'id')->where('institution_id', $this->user()->actorScope()->institutionId)],
            'test_kit_version_id' => ['nullable', 'integer', 'min:1', 'exists:test_kit_versions,id'],
            'auto_assign_enabled' => ['sometimes', 'boolean'],
            'seating_mode' => ['required', 'string', Rule::in(ExamSession::SEATING_MODES)],
            'notification_policy' => ['nullable', 'array'],
            'notification_policy.publication_email_enabled' => ['nullable', 'boolean'],
            'notification_policy.reminder_offsets_minutes' => ['nullable', 'array', 'max:4'],
            'notification_policy.reminder_offsets_minutes.*' => ['integer', Rule::in(ExamNotificationPolicy::ALLOWED_REMINDER_OFFSETS_MINUTES), 'distinct'],
            'notification_policy.reminder_email_enabled' => ['nullable', 'boolean'],
            'sessions' => ['required', 'array', 'min:1', 'max:50'],
            'sessions.*.code' => ['required', 'string', 'max:64', 'distinct:strict'],
            'sessions.*.room_id' => ['required', 'integer', 'min:1', Rule::exists('rooms', 'id')->where('institution_id', $this->user()->actorScope()->institutionId)],
            'sessions.*.starts_at' => ['required', 'date'],
            'sessions.*.effective_end_at' => ['required', 'date', 'after:sessions.*.starts_at'],
            'sessions.*.seating_arrangement_id' => ['nullable', 'integer', 'min:1', Rule::exists('seating_arrangements', 'id')],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function notificationPolicy(): ?array
    {
        $policy = $this->input('notification_policy');
        if (! is_array($policy)) {
            return null;
        }

        return [
            'publication_email_enabled' => (bool) ($policy['publication_email_enabled'] ?? true),
            'reminder_offsets_minutes' => array_values(array_map('intval', (array) ($policy['reminder_offsets_minutes'] ?? [1440]))),
            'reminder_email_enabled' => (bool) ($policy['reminder_email_enabled'] ?? true),
        ];
    }
}
