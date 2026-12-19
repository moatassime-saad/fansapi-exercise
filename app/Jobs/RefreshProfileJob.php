<?php

namespace App\Jobs;

use App\Enums\RefreshOutcome;
use App\Models\Account;
use App\Models\Profile;
use App\Services\OnlyFans\OnlyFansClient;
use App\Services\OnlyFans\ProfileHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Throwable;

// A worker takes the same job 5 times at most, and kills it after 30 seconds.
// After a crash that the job did not expect, the next try comes 10 seconds later.
#[Queue('profile_refresh')]
#[Tries(self::MAX_ATTEMPTS)]
#[Timeout(30)]
#[Backoff(10)]
class RefreshProfileJob implements ShouldQueue
{
    use Queueable;

    public const MAX_ATTEMPTS = 5;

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

        $account = $profile->account;

        // The account was rate limited a moment ago: wait for it, and make no request.
        if ($account->secondsPaused() > 0) {
            $this->log('refresh waiting', $profile, ['error' => 'The account is paused after a rate limit.']);
            $this->retryIn($this->afterPause($account), 'The account is paused after a rate limit.');

            return;
        }

        $profile->update(['last_attempt_at' => now()]);

        try {
            $response = $client->fetchProfile($profile->username);
            $outcome = $handler->handle($profile, $response);
        } catch (ConnectionException $e) {
            // No answer in time: the last valid data stays.
            $response = null;
            $outcome = RefreshOutcome::Timeout;
            $profile->update(['last_failed_at' => now(), 'last_error' => $e->getMessage()]);
        }

        // A 429 pauses the whole account, so its other jobs stop calling the upstream.
        if ($outcome === RefreshOutcome::RateLimited) {
            $account->pause();
        }

        $this->record($profile, $outcome, $response?->status(), $waitedMs);

        match ($outcome) {
            // Saved, or an older answer that changes nothing: the refresh is over.
            RefreshOutcome::Success, RefreshOutcome::Stale => $profile->planNextRefresh(),

            // Rate limited: come back when the pause of the account is over.
            RefreshOutcome::RateLimited => $this->retryIn($this->afterPause($account), $profile->last_error),

            // Probably one slow request: try again soon.
            RefreshOutcome::Timeout => $this->retryIn(5 * $this->attempts(), $profile->last_error),

            // The upstream is in trouble: give it more time.
            RefreshOutcome::ServerError => $this->retryIn(10 * $this->attempts(), $profile->last_error),

            // Trying again cannot help: fail now, with no retry.
            RefreshOutcome::InvalidResponse, RefreshOutcome::PermanentFailure => $this->fail($profile->last_error),
        };
    }

    /**
     * Laravel calls this when the job fails for good.
     * The profile is freed, and it waits for its next normal refresh.
     */
    public function failed(?Throwable $exception): void
    {
        Profile::find($this->profileId)?->planNextRefresh();
    }

    /**
     * Put the job back on the queue for later. After the last attempt, it fails for good.
     */
    private function retryIn(int $seconds, string $reason): void
    {
        if ($this->attempts() >= self::MAX_ATTEMPTS) {
            $this->fail("Gave up after {$this->attempts()} attempts. {$reason}");

            return;
        }

        $this->release($seconds);
    }

    /**
     * The seconds until the account is free again, plus 1 to 5 random seconds,
     * so its jobs do not all come back at the same moment.
     */
    private function afterPause(Account $account): int
    {
        return $account->secondsPaused() + random_int(1, 5);
    }

    /**
     * Keep a trace of one request to the upstream: one row in refresh_attempts and one line in the log.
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

        $this->log("refresh {$outcome->value}", $profile, [
            'waited_ms' => $waitedMs,
            'http_status' => $status,
            'error' => $attempt->error,
            'memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 1),
        ]);
    }

    /**
     * Write one line in storage/logs/refresh.log: the account, the profile, the job and the attempt.
     * No header, token or body goes in it.
     */
    private function log(string $message, Profile $profile, array $more = []): void
    {
        Log::channel('refresh')->info($message, [
            'account_id' => $profile->account_id,
            'profile_id' => $profile->id,
            'username' => $profile->username,
            'job_id' => $this->job?->getJobId(),
            'attempt' => $this->attempts(),
            ...$more,
        ]);
    }
}
