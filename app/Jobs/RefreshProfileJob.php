<?php

namespace App\Jobs;

use App\Enums\RefreshOutcome;
use App\Models\Profile;
use App\Services\OnlyFans\OnlyFansClient;
use App\Services\OnlyFans\ProfileHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Support\Facades\Log;

#[Queue('profile_refresh')]
class RefreshProfileJob implements ShouldQueue
{
    use Queueable;

    // When the job was put on the queue, to know how long it waited.
    private float $queuedAt;

    public function __construct(private int $profileId)
    {
        $this->queuedAt = microtime(true);
    }

    /**
     * Fetch one profile from OnlyFans and save it.
     */
    public function handle(OnlyFansClient $client, ProfileHandler $handler): void
    {
        $waitedMs = (int) round((microtime(true) - $this->queuedAt) * 1000);

        $profile = Profile::find($this->profileId);

        if (! $profile) {
            return;
        }

        $profile->update(['last_attempt_at' => now()]);

        try {
            $response = $client->fetchProfile($profile->username);
        } catch (ConnectionException $e) {
            // No answer at all: keep the last valid data, and the job fails.
            $profile->update(['last_failed_at' => now(), 'last_error' => $e->getMessage()]);

            $this->record($profile, RefreshOutcome::Timeout, null, $waitedMs);

            throw $e;
        }

        $outcome = $handler->handle($profile, $response);

        $this->record($profile, $outcome, $response->status(), $waitedMs);
    }

    /**
     * Keep a trace of this run: one row in refresh_attempts and one line in the log.
     * No header, token or body goes in it.
     */
    private function record(Profile $profile, RefreshOutcome $outcome, ?int $status, int $waitedMs): void
    {
        $attempt = $profile->refreshAttempts()->create([
            'job_id' => $this->job?->getJobId(),
            'attempt' => $this->attempts(),
            'waited_ms' => $waitedMs,
            'outcome' => $outcome,
            'http_status' => $status,
            'revision' => $profile->revision,
            'error' => $outcome === RefreshOutcome::Success ? null : $profile->last_error,
        ]);

        Log::channel('refresh')->info("refresh {$outcome->value}", [
            'account_id' => $profile->account_id,
            'profile_id' => $profile->id,
            'username' => $profile->username,
            'job_id' => $attempt->job_id,
            'attempt' => $attempt->attempt,
            'waited_ms' => $waitedMs,
            'http_status' => $status,
            'error' => $attempt->error,
        ]);
    }
}
