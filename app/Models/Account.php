<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['name'])]
class Account extends Model
{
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
