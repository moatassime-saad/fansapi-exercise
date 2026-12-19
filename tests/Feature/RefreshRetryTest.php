<?php

namespace Tests\Feature;

use App\Enums\RefreshOutcome;
use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use App\Services\OnlyFans\OnlyFansClient;
use App\Services\OnlyFans\ProfileHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * What the job does after each kind of failure: wait, try again, or stop.
 */
class RefreshRetryTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->profile = Account::create(['name' => 'Test'])->profiles()->create([
            'username' => 'madison420ivy',
            'likes' => 120000,
            'revision' => 10,
        ]);
    }

    public function test_a_rate_limit_pauses_the_account_and_the_job_comes_back_later(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Too many requests'], 429)]);

        $job = $this->runJob();

        $job->assertReleased();
        $job->assertNotFailed();
        $this->assertGreaterThanOrEqual(10, $this->profile->account->secondsPaused());
        $this->assertLessThanOrEqual(20, $this->profile->account->secondsPaused());
    }

    public function test_a_job_of_a_paused_account_makes_no_request(): void
    {
        Http::fake();
        $this->profile->account->pause();

        $job = $this->runJob();

        $job->assertReleased();
        Http::assertNothingSent();
        $this->assertSame(0, $this->profile->refreshAttempts()->count());
    }

    public function test_a_server_error_is_tried_again_later(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->runJob()->assertReleased(delay: 10);
    }

    public function test_a_timeout_is_tried_again_soon_and_keeps_the_last_valid_profile(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->runJob()->assertReleased(delay: 5);

        $this->assertSame(120000, $this->profile->refresh()->likes);
        $this->assertSame(RefreshOutcome::Timeout, $this->profile->refreshAttempts()->first()->outcome);
    }

    public function test_a_profile_that_does_not_exist_fails_with_no_retry(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'User not found']], 404)]);

        $job = $this->runJob();

        $job->assertFailed();
        $job->assertNotReleased();
    }

    public function test_the_job_gives_up_after_its_last_attempt(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $job = $this->runJob(attempt: RefreshProfileJob::MAX_ATTEMPTS);

        $job->assertFailed();
        $job->assertNotReleased();
    }

    /**
     * Run the job as a worker would on its nth attempt, and give it back to check what it did.
     */
    private function runJob(int $attempt = 1): RefreshProfileJob
    {
        $job = (new RefreshProfileJob($this->profile->id))->withFakeQueueInteractions();
        $job->job->attempts = $attempt;

        $job->handle(app(OnlyFansClient::class), app(ProfileHandler::class));

        return $job;
    }
}
