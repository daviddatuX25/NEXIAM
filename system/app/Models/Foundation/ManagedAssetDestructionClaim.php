<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedAssetDestructionClaim extends Model
{
    protected $table = 'managed_asset_destruction_claims';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = ['operation_hash'];

    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'expected_bytes' => 'integer',
            'pre_unlink_bytes' => 'integer',
            'pre_unlink_present' => 'boolean',
            'unlink_started_at' => 'immutable_datetime',
            'reclaimed_bytes' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }
}
