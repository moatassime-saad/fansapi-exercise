<?php

namespace App\Services\OnlyFans;

use App\Enums\RefreshOutcome;
use App\Models\Profile;
use Illuminate\Http\Client\Response;

/**
 * Reads one answer of the upstream, decides what to save, and tells how it ended.
 */
interface ProfileHandler
{
    public function handle(Profile $profile, Response $response): RefreshOutcome;
}
