<?php

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationWindow extends Model
{
    protected $fillable = [
        'academic_cycle_id',
        'code',
        'name',
        'opens_at',
        'closes_at',
        'status',
        'exam_scheduling_requires_acceptance',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'exam_scheduling_requires_acceptance' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function requiresAcceptanceForExamScheduling(): bool
    {
        return $this->exam_scheduling_requires_acceptance ?? true;
    }

    /**
     * @return BelongsTo<AcademicCycle, $this>
     */
    public function academicCycle(): BelongsTo
    {
        return $this->belongsTo(AcademicCycle::class);
    }
}
