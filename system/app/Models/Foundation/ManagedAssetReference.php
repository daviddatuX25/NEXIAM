<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedAssetReference extends Model
{
    protected $table = 'managed_asset_references';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = ['owner_key', 'reference_key'];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }
}
