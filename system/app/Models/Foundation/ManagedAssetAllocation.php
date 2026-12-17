<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedAssetAllocation extends Model
{
    protected $table = 'managed_asset_allocations';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = ['owner_key', 'office_key', 'object_path'];

    protected function casts(): array
    {
        return [
            'charged_bytes' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
            'reclaimed_at' => 'immutable_datetime',
        ];
    }
}
