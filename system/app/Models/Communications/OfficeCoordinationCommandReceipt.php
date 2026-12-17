<?php

namespace App\Models\Communications;

use App\Testing\HasPracticeProvenance;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OfficeCoordinationCommandReceipt extends Model
{
    use HasPracticeProvenance, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'academic_cycle_id',
        'practice_fixture_set_id',
        'conversation_id',
        'actor_user_id',
        'command',
        'aggregate_key',
        'idempotency_key',
        'request_hash',
        'result_message_id',
        'result_status',
        'result_version',
        'created_at',
    ];

    protected $hidden = [
        'idempotency_key',
        'request_hash',
        'practice_fixture_set_id',
    ];

    protected function casts(): array
    {
        return [
            'academic_cycle_id' => 'integer',
            'result_version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<OfficeCoordinationConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(OfficeCoordinationConversation::class, 'conversation_id');
    }

    /**
     * @return BelongsTo<OfficeCoordinationMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(OfficeCoordinationMessage::class, 'result_message_id');
    }
}
