<?php

namespace App\Models\Admission;

use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AdmissionDocumentDraft extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $hidden = ['session_binding_hash', 'requirement_policy_snapshot'];
    protected $fillable = [
        'id',
        'institution_id',
        'academic_cycle_id',
        'session_binding_hash',
        'generation',
        'privacy_policy_id',
        'privacy_policy_revision_id',
        'privacy_policy_digest',
        'requirement_policy_snapshot',
        'status',
        'selected_file_count',
        'selected_byte_size',
        'expires_at',
        'idle_expires_at',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'requirement_policy_snapshot' => 'array',
            'generation' => 'integer',
            'selected_file_count' => 'integer',
            'selected_byte_size' => 'integer',
            'expires_at' => 'immutable_datetime',
            'idle_expires_at' => 'immutable_datetime',
            'finalized_at' => 'immutable_datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function academicCycle(): BelongsTo
    {
        return $this->belongsTo(AcademicCycle::class);
    }

    public function stageReceipts(): HasMany
    {
        return $this->hasMany(AdmissionDocumentStageReceipt::class, 'draft_id');
    }

    public function applicationReceipts(): HasMany
    {
        return $this->hasMany(AdmissionDocumentApplicationReceipt::class, 'draft_id');
    }
}
