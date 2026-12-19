<?php

namespace App\Services;

use App\Enums\FakeScenario;
use App\Enums\HandlerMode;
use App\Enums\RefreshOutcome;
use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\RefreshAttempt;
use App\Services\OnlyFans\FakeOnlyFans;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/**
 * The repeatable workload of the brief: two accounts refreshed at the same time.
 * Account A is rate limited at first, account B is healthy.
 */
class Workload
{
    // Small numbers, so one run takes seconds on a laptop.
    public const ACCOUNT_A = 'Account A';

    public const ACCOUNT_A_PROFILES = 30;

    public const ACCOUNT_B = 'Account B';

    public const ACCOUNT_B_PROFILES = 6;

    // How long the fake rate limits the profiles of account A.
    public const RATE_LIMIT_SECONDS = 20;

    public function __construct(private FakeOnlyFans $fake) {}

    /**
     * Start again from zero, then queue one refresh job per profile. Account A goes first.
     */
    public function run(): void
    {
        // Never send this burst to the real site.
        abort_unless(str_contains(config('services.onlyfans.base_url'), 'fake-onlyfans'), 409, 'The workload only runs against the fake OnlyFans.');

        $this->queue(self::ACCOUNT_A, self::ACCOUNT_A_PROFILES, rateLimited: true);
        $this->queue(self::ACCOUNT_B, self::ACCOUNT_B_PROFILES, rateLimited: false);
    }

    /**
     * The numbers the brief asks for, for each account.
     */
    public function report(): array
    {
        return [
            'handler' => HandlerMode::current(),
            'jobs_not_finished' => Queue::size('profile_refresh'),
            self::ACCOUNT_A => $this->numbers(self::ACCOUNT_A),
            self::ACCOUNT_B => $this->numbers(self::ACCOUNT_B),
        ];
    }

    /**
     * Create the profiles of one account again, set what the fake answers, and queue their jobs.
     */
    private function queue(string $name, int $profiles, bool $rateLimited): void
    {
        $account = Account::firstOrCreate(['name' => $name]);

        // Start again from zero.
        RefreshAttempt::whereIn('profile_id', $account->profiles()->select('id'))->delete();
        $account->profiles()->delete();
        $account->update(['paused_until' => null]);

        for ($number = 1; $number <= $profiles; $number++) {
            // The last valid profile of the brief: 120,000 likes, revision 10.
            $profile = $account->profiles()->create([
                'username' => Str::slug($name).'-'.$number,
                'likes' => 120000,
                'revision' => 10,
                'data' => ['likes' => 120000, 'revision' => 10],
                'last_success_at' => now()->subDay(),
            ]);

            // The upstream now answers in the new format: 121,000 likes, revision 11.
            $this->fake->setScenario($profile->username, FakeScenario::NewFormat);

            if ($rateLimited) {
                $this->fake->rateLimit($profile->username, self::RATE_LIMIT_SECONDS);
            }

            RefreshProfileJob::dispatch($profile->id);
        }
    }

    /**
     * Count the attempts, the successes and the profiles that hold the new likes.
     */
    private function numbers(string $name): array
    {
        $account = Account::firstOrCreate(['name' => $name]);

        $attempts = $account->refreshAttempts()->count();
        $successes = $account->refreshAttempts()->where('outcome', RefreshOutcome::Success)->count();

        // The wait of a job: from the moment it was queued to its first request to the upstream.
        $firstRequests = RefreshAttempt::selectRaw('min(id)')->groupBy('profile_id');
        $longestWaitMs = $account->refreshAttempts()->whereIn('refresh_attempts.id', $firstRequests)->max('waited_ms');

        return [
            'paused_until' => $account->paused_until?->toTimeString(),
            'profiles' => $account->profiles()->count(),
            'attempts' => $attempts,
            'successful_refreshes' => $successes,
            'attempts_per_successful_refresh' => $successes ? round($attempts / $successes, 2) : null,
            'profiles_with_the_new_likes' => $account->profiles()->where('likes', 121000)->count(),
            'longest_wait_of_a_job_seconds' => round($longestWaitMs / 1000, 1),
        ];
    }
}
