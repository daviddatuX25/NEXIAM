<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionDocumentSubmissionHead extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'admission_attempt_id',
        'requirement_set_id',
        'requirement_item_id',
        'current_revision_id',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'current_revision_id' => 'integer',
            'version' => 'integer',
        ];
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(AdmissionDocumentSubmissionRevision::class, 'current_revision_id');
    }
}
