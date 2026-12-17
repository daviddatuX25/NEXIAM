<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Foundation\Institution;
use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use Database\Factories\ResultSheetSignatoryAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property ResultSheetSignatoryPosition $role_key */
class ResultSheetSignatoryAssignment extends Model
{
    /** @use HasFactory<ResultSheetSignatoryAssignmentFactory> */
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'role_key',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['role_key' => ResultSheetSignatoryPosition::class];
    }

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
