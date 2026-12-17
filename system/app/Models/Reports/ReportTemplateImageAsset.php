<?php

declare(strict_types=1);

namespace App\Models\Reports;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class ReportTemplateImageAsset extends Model
{
    use HasUuids;

    protected $fillable = [
        'institution_id',
        'office',
        'sha256',
        'storage_path',
        'mime_type',
        'file_size_bytes',
        'width',
        'height',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'file_size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }
}
