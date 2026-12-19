<?php

namespace App\Services\OnlyFans;

use App\Enums\RefreshOutcome;
use App\Models\Profile;
use Illuminate\Http\Client\Response;

/**
 * The handler behind the incident. It is kept to reproduce the bug.
 */
class BrokenProfileHandler implements ProfileHandler
{
    public function handle(Profile $profile, Response $response): RefreshOutcome
    {
        $profile->update([
            // Bug 1: it only looks at the top level, and a missing value becomes 0.
            'likes' => $response->json('likes') ?? 0,

            // Bug 2: it saves whatever came, even an error or an empty body.
            'data' => $response->json(),

            // Bug 3: every response counts as a success, even a 429 or a 500.
            'last_success_at' => now(),
        ]);

        return RefreshOutcome::Success;
    }
}
