<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedAssetRevision extends Model
{
    protected $table = 'managed_asset_revisions';

    protected $primaryKey = 'revision_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected $hidden = [
        'id',
        'owner_key',
        'office_key',
        'object_path',
        'derivation_key',
        'payload_sha256',
    ];

    protected function casts(): array
    {
        return [
            'byte_size' => 'integer',
            'source_page' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
