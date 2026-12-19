<?php

namespace App\Models;

use App\Enums\RefreshOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'profile_id',
    'job_id',
    'attempt',
    'waited_ms',
    'outcome',
    'http_status',
    'revision',
    'error',
])]
class RefreshAttempt extends Model
{
    // An attempt is written once and never changed, so it has no updated_at.
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'outcome' => RefreshOutcome::class,
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
