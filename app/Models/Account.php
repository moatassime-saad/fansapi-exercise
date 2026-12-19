<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['name', 'paused_until'])]
class Account extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paused_until' => 'datetime',
        ];
    }

    /**
     * How many seconds this account must still wait after a rate limit. Zero when it is free.
     */
    public function secondsPaused(): int
    {
        return $this->paused_until?->isFuture() ? (int) ceil(now()->diffInSeconds($this->paused_until)) : 0;
    }

    /**
     * Pause the account for a random 10 to 20 seconds.
     * The 429 gives no Retry-After, so the time is random.
     */
    public function pause(): void
    {
        $this->update(['paused_until' => now()->addSeconds(random_int(10, 20))]);
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * Every refresh attempt of every profile of this account.
     */
    public function refreshAttempts(): HasManyThrough
    {
        return $this->hasManyThrough(RefreshAttempt::class, Profile::class);
    }
}
