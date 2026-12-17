<?php

namespace App\Models\Communications;

use App\Models\User;
use App\Testing\HasPracticeProvenance;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class OfficeCoordinationMessage extends Model
{
    use HasPracticeProvenance, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'academic_cycle_id',
        'practice_fixture_set_id',
        'command_receipt_id',
        'sender_user_id',
        'sender_name',
        'sender_office',
        'sequence',
        'body',
        'created_at',
    ];

    protected $hidden = [
        'body',
        'command_receipt_id',
        'practice_fixture_set_id',
    ];

    protected function casts(): array
    {
        return [
            'academic_cycle_id' => 'integer',
            'sequence' => 'integer',
            'body' => 'encrypted',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $message): never {
            throw new LogicException('Office coordination messages are immutable.');
        });

        static::deleting(function (self $message): never {
            throw new LogicException('Office coordination messages are retained and cannot be deleted.');
        });
    }

    /**
     * @return BelongsTo<OfficeCoordinationConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(OfficeCoordinationConversation::class, 'conversation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    /**
     * @return BelongsTo<OfficeCoordinationCommandReceipt, $this>
     */
    public function commandReceipt(): BelongsTo
    {
        return $this->belongsTo(OfficeCoordinationCommandReceipt::class, 'command_receipt_id');
    }
}
