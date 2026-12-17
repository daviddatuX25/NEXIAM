<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionDocumentApplicationReceipt extends Model
{
    public $timestamps = false;

    protected $hidden = ['draft_id', 'request_hash', 'session_binding_hash', 'selected_handles_encrypted'];
    protected $fillable = [
        'draft_id',
        'app_operation_id',
        'request_hash',
        'session_binding_hash',
        'selected_handles_encrypted',
        'admission_attempt_id',
        'file_outcomes',
        'status',
        'created_at',
        'committed_at',
    ];

    protected function casts(): array
    {
        return [
            'file_outcomes' => 'array',
            'selected_handles_encrypted' => 'encrypted:array',
            'created_at' => 'immutable_datetime',
            'committed_at' => 'immutable_datetime',
        ];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(AdmissionDocumentDraft::class, 'draft_id');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttempt::class, 'admission_attempt_id');
    }
}
