<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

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
    use Searchable;

    /**
     * The fields Scout searches in.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return ['username' => $this->username, 'name' => $this->name];
    }

    // Above this many likes a profile is refreshed every 24 hours. All the others every 72 hours.
    public const POPULAR_LIKES = 100000;

    // A claim older than this is considered lost: the profile can be queued again.
    public const CLAIM_MINUTES = 60;

    /**
     * The hours between two refreshes. Exactly 100,000 likes is in the 72 hour group.
     */
    public function refreshEveryHours(): int
    {
        return $this->likes > self::POPULAR_LIKES ? 24 : 72;
    }

    /**
     * Take the profile for one refresh job. False when a job is already pending for it.
     * It is one query, so two callers at the same moment cannot both win.
     */
    public function claim(): bool
    {
        return (bool) static::whereKey($this->id)->unclaimed()->update(['locked_at' => now()]);
    }

    /**
     * The refresh is over, with or without success: free the profile and plan its next refresh.
     */
    public function planNextRefresh(): void
    {
        $this->update([
            'locked_at' => null,
            'next_refresh_at' => now()->addHours($this->refreshEveryHours()),
        ]);
    }

    /**
     * Profiles whose refresh time has come. A profile that was never refreshed is due.
     */
    #[Scope]
    protected function due(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('next_refresh_at')
            ->orWhere('next_refresh_at', '<=', now()));
    }

    /**
     * Profiles with no pending job: never claimed, or claimed too long ago.
     */
    #[Scope]
    protected function unclaimed(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('locked_at')
            ->orWhere('locked_at', '<', now()->subMinutes(self::CLAIM_MINUTES)));
    }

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
