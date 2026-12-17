<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedStorageCapacityMeasurement extends Model
{
    protected $table = 'managed_storage_capacity_measurements';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'unknown_file_count' => 'integer',
            'unknown_byte_size' => 'integer',
            'total_bytes' => 'integer',
            'free_bytes' => 'integer',
            'physical_safety_reserve_bytes' => 'integer',
            'application_ceiling_bytes' => 'integer',
            'registrar_office_ceiling_bytes' => 'integer',
            'inventory_measured_at' => 'immutable_datetime',
            'measured_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
