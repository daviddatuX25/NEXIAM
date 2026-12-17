<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class ProductionDemoBenchmarkOrigin extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'excluded_relationships' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new LogicException('Production demo benchmark origin records are append-only.');
        });
        self::deleting(static function (): never {
            throw new LogicException('Production demo benchmark origin records are append-only.');
        });
    }
}
