<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Account extends Model
{
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }
}
