<?php

namespace App\Models\Foundation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class EducationCatalogEntry extends Model
{
    protected $fillable = [
        'institution_id',
        'category',
        'name',
        'acronym',
        'demo_label',
        'classification',
        'aliases',
        'address',
        'qualification_level',
        'discipline_code',
        'discipline_name',
        'classification_provenance',
        'is_active',
        'version',
        'updated_by_user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'classification_provenance' => 'array',
            'is_active' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
