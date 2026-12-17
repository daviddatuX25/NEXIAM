<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionDocumentSubmissionPreviewDerivative extends Model
{
    protected $hidden = ['managed_asset_id', 'managed_asset_revision_id', 'processor', 'processor_signature', 'checksum'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Submission preview derivatives are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Submission preview derivatives are retained permanently.');
        });
    }
    public $timestamps = false;

    protected $fillable = [
        'submission_revision_id',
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

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AdmissionDocumentSubmissionRevision::class, 'submission_revision_id');
    }
}
