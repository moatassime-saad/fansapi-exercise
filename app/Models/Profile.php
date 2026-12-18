<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'account_id',
    'username',
    'name',
    'likes',
    'revision',
    'data',
    'last_attempt_at',
    'last_success_at',
    'last_failed_at',
    'last_error',
    'next_refresh_at',
    'locked_at',
])]
class Profile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'likes' => 'integer',
            'revision' => 'integer',
            'data' => 'array',
            'last_attempt_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_failed_at' => 'datetime',
            'next_refresh_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function refreshAttempts(): HasMany
    {
        return $this->hasMany(RefreshAttempt::class);
    }
}
