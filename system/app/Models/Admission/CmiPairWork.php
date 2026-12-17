<?php

namespace App\Models\Admission;

use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmiPairWork extends Model
{
    public const STATE_QUEUED = 'queued';

    public const STATE_PROCESSING = 'processing';

    public const STATE_SUCCEEDED = 'succeeded';

    public const STATE_FAILED = 'failed';

    public const STATE_UNCERTAIN = 'uncertain';

    protected $fillable = [
        'institution_id',
        'admission_attempt_id',
        'program_id',
        'context_identity',
        'actor_id',
        'consultation_session_id',
        'consultation_assignment_id',
        'pinned_context',
        'claim_token',
        'claim_expires_at',
        'command_key',
        'preview_identity',
        'attempt_number',
        'state',
        'execution_started_at',
        'finished_at',
        'reason',
        'attempt_history',
    ];

    protected function casts(): array
    {
        return [
            'pinned_context' => 'array',
            'attempt_history' => 'array',
            'claim_expires_at' => 'datetime',
            'execution_started_at' => 'datetime',
            'finished_at' => 'datetime',
            'attempt_number' => 'integer',
        ];
    }

    public function scopeForContext(Builder $query, int $institutionId, int $attemptId, int $programId, string $contextIdentity): Builder
    {
        return $query->where('institution_id', $institutionId)
            ->where('admission_attempt_id', $attemptId)
            ->where('program_id', $programId)
            ->where('context_identity', $contextIdentity);
    }

    public function admissionAttempt(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttempt::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function consultationSession(): BelongsTo
    {
        return $this->belongsTo(ConsultationSession::class);
    }

    public function consultationAssignment(): BelongsTo
    {
        return $this->belongsTo(ConsultationAssignment::class);
    }
}
