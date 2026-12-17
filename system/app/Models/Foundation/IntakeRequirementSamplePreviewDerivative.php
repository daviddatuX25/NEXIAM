<?php

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IntakeRequirementSamplePreviewDerivative extends Model
{
    protected $hidden = ['managed_asset_id', 'managed_asset_revision_id', 'processor', 'processor_signature', 'checksum'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Reference sample derivatives are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Reference sample derivatives are retained permanently.');
        });
    }
    public $timestamps = false;

    protected $fillable = [
        'sample_revision_id',
        'page',
        'source_page',
        'managed_asset_id',
        'managed_asset_revision_id',
        'processor',
        'processor_signature',
        'mime',
        'byte_size',
        'checksum',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'source_page' => 'integer',
            'byte_size' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function sample(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementSampleRevision::class, 'sample_revision_id');
    }
}
