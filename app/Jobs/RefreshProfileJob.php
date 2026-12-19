<?php

namespace App\Jobs;

use App\Models\Profile;
use App\Services\OnlyFans\BrokenProfileHandler;
use App\Services\OnlyFans\OnlyFansClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Queue;
use Throwable;

#[Queue('profile_refresh')]
class RefreshProfileJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $profileId) {}

    /**
     * Fetch one profile from OnlyFans and save it.
     */
    public function handle(OnlyFansClient $client, BrokenProfileHandler $handler): void
    {
        $profile = Profile::find($this->profileId);

        if (! $profile) {
            return;
        }

        $profile->update(['last_attempt_at' => now()]);

        try {
            $response = $client->fetchProfile($profile->username);
        } catch (Throwable $e) {
            // No answer at all: keep the last valid data, and the job fails.
            $profile->update(['last_failed_at' => now(), 'last_error' => $e->getMessage()]);

            throw $e;
        }

        $handler->handle($profile, $response);
    }
}
