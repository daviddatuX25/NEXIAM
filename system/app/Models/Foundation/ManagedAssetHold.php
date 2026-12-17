<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedAssetHold extends Model
{
    protected $table = 'managed_asset_holds';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = ['owner_key', 'hold_key'];

    protected function casts(): array
    {
        return [
            'blocks_read' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }
}
