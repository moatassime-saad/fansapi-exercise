<?php

namespace App\Services\OnlyFans;

use App\Enums\RefreshOutcome;
use App\Models\Profile;
use Illuminate\Http\Client\Response;

/**
 * The handler with the fix. It validates an answer before it changes any saved data.
 */
class FixedProfileHandler implements ProfileHandler
{
    public function handle(Profile $profile, Response $response): RefreshOutcome
    {
        // 1. The request failed (429, 500...): nothing is read from it.
        if ($response->failed()) {
            return $this->reject($profile, $this->failure($response->status()), "The upstream answered HTTP {$response->status()}.");
        }

        // 2. The body must be a JSON object.
        if (! is_array($response->json())) {
            return $this->reject($profile, RefreshOutcome::InvalidResponse, 'The answer is not a JSON object.');
        }

        // 3. Read the fields. The real OnlyFans calls the likes "favoritedCount".
        $likes = $this->field($response, 'likes') ?? $this->field($response, 'favoritedCount');
        $revision = $this->field($response, 'revision');
        $name = $this->field($response, 'name');

        // 4. The likes: missing, negative and non-numeric are invalid. Zero is valid.
        if (! is_numeric($likes) || $likes < 0) {
            return $this->reject($profile, RefreshOutcome::InvalidResponse, 'The answer has no valid likes.');
        }

        // 5. The name: it may be missing, but when it comes it must be text.
        if ($name !== null && ! is_string($name)) {
            return $this->reject($profile, RefreshOutcome::InvalidResponse, 'The answer has an invalid name.');
        }

        // 6. The request took time, and another job may have saved meanwhile: read the profile again.
        $profile->refresh();

        // 7. The revision: when the profile already has one, the answer must bring a number that is not older.
        if ($profile->revision !== null && (! is_int($revision) || $revision < $profile->revision)) {
            return $this->reject($profile, RefreshOutcome::Stale, 'The answer has revision '.json_encode($revision).', the saved one is '.$profile->revision.'.');
        }

        // 8. Everything is valid: save. A name or a revision that did not come keeps its saved value.
        $profile->update([
            'name' => $name ?? $profile->name,
            'likes' => (int) $likes,
            'revision' => is_int($revision) ? $revision : $profile->revision,
            'data' => $response->json(),
            'last_success_at' => now(),
        ]);

        return RefreshOutcome::Success;
    }

    /**
     * Read one field of the answer: at the top level (old format) or inside "profile" (new format).
     */
    private function field(Response $response, string $name): mixed
    {
        return $response->json($name) ?? $response->json("profile.{$name}");
    }

    /**
     * Record a failure. The last valid data stays as it is.
     */
    private function reject(Profile $profile, RefreshOutcome $outcome, string $error): RefreshOutcome
    {
        $profile->update(['last_failed_at' => now(), 'last_error' => $error]);

        return $outcome;
    }

    /**
     * Which kind of failure an HTTP status is.
     */
    private function failure(int $status): RefreshOutcome
    {
        return match (true) {
            $status === 429 => RefreshOutcome::RateLimited,
            $status >= 500 => RefreshOutcome::ServerError,
            default => RefreshOutcome::PermanentFailure,
        };
    }
}
