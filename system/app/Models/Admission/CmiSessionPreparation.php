<?php

namespace App\Models\Admission;

use App\Models\Consultation\ConsultationSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmiSessionPreparation extends Model
{
    public const STATE_QUEUED = 'queued';

    public const STATE_PROCESSING = 'processing';

    public const STATE_COMPLETED = 'completed';

    public const STATE_FAILED = 'failed';

    protected $fillable = [
        'request_uuid',
        'consultation_session_id',
        'actor_id',
        'published_version',
        'assignment_ceiling_id',
        'state',
        'last_assignment_id',
        'assignments_processed',
        'eligible_pair_count',
        'queued_pair_count',
        'skipped_current_count',
        'held_pair_count',
        'failed_pair_count',
        'reason',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'published_version' => 'integer',
            'assignment_ceiling_id' => 'integer',
            'last_assignment_id' => 'integer',
            'assignments_processed' => 'integer',
            'eligible_pair_count' => 'integer',
            'queued_pair_count' => 'integer',
            'skipped_current_count' => 'integer',
            'held_pair_count' => 'integer',
            'failed_pair_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function consultationSession(): BelongsTo
    {
        return $this->belongsTo(ConsultationSession::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
