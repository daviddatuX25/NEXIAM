<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;

final class ManagedStorageReconciliationRun extends Model
{
    protected $table = 'managed_storage_reconciliation_runs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'result_counts' => 'array',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }
}
