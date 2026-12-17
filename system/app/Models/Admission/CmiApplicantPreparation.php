<?php

namespace App\Models\Admission;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmiApplicantPreparation extends Model
{
    public const STATE_QUEUED = 'queued';

    public const STATE_PROCESSING = 'processing';

    public const STATE_COMPLETED = 'completed';

    public const STATE_FAILED = 'failed';

    protected $fillable = [
        'request_uuid',
        'institution_id',
        'admission_attempt_id',
        'actor_id',
        'active_admission_attempt_id',
        'command_key',
        'program_ids',
        'next_program_index',
        'state',
        'eligible_pair_count',
        'queued_pair_count',
        'skipped_current_count',
        'held_pair_count',
        'reason',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'program_ids' => 'array',
            'next_program_index' => 'integer',
            'eligible_pair_count' => 'integer',
            'queued_pair_count' => 'integer',
            'skipped_current_count' => 'integer',
            'held_pair_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function admissionAttempt(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttempt::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
