<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedAssetCapacityReservation extends Model
{
    protected $table = 'managed_asset_capacity_reservations';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = ['owner_key', 'office_key', 'object_path'];

    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'reserved_bytes' => 'integer',
            'observed_bytes' => 'integer',
            'expires_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
