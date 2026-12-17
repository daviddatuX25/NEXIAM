<?php

namespace App\Models\Communications;

use App\Testing\HasPracticeProvenance;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OfficeCoordinationRead extends Model
{
    use HasPracticeProvenance, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'academic_cycle_id',
        'practice_fixture_set_id',
        'user_id',
        'last_read_sequence',
        'last_read_at',
    ];

    protected function casts(): array
    {
        return [
            'academic_cycle_id' => 'integer',
            'last_read_sequence' => 'integer',
            'last_read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<OfficeCoordinationConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(OfficeCoordinationConversation::class, 'conversation_id');
    }
}
