<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

final class StoreOmrScannerCaptureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:25600'],
            'client_capture_id' => ['required', 'uuid'],
            'operation_id' => ['required', 'uuid'],
            'idempotency_key' => ['required', 'uuid'],
            'expected_revision' => ['required', 'integer', 'in:1'],
            'target_key' => ['required', 'string', 'max:256', 'regex:/^\[.*\]$/'],
            'page_no' => ['required', 'integer', 'in:1'],
            'target_revision' => ['required', 'integer', 'in:1'],
            'intake_token' => ['required', 'string', 'max:8192'],
            'staged_frame_id' => ['prohibited'],
            'frame_id' => ['prohibited'],
            'instance_id' => ['prohibited'],
            'sheet_id' => ['prohibited'],
            'grading_session_id' => ['prohibited'],
            'exam_session_id' => ['prohibited'],
            'mode' => ['prohibited'],
            'crop_policy' => ['required', 'in:keep_original'],
            'client_quad' => ['prohibited'],
            'workbench_id' => ['prohibited'],
            'execution_kind' => ['prohibited'],
            'session_id' => ['prohibited'],
            'set_id' => ['prohibited'],
            'pending_capture_id' => ['prohibited'],
            'pending_capture_revision' => ['prohibited'],
            'source_generation' => ['required', 'integer', 'min:1'],
            'config_revision' => ['required', 'integer', 'min:1'],
            'pairing_id' => ['prohibited'],
            'command_id' => ['prohibited'],
        ];
    }
}
