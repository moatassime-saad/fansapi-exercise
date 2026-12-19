<?php

namespace Tests\Feature;

use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * When a profile is refreshed again, and which profiles the scheduler queues.
 */
class ProfileScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_a_profile_above_100000_likes_is_refreshed_every_24_hours(): void
    {
        $this->assertSame(24, $this->profile(['likes' => 100001])->refreshEveryHours());
        $this->assertSame(72, $this->profile(['likes' => 100000])->refreshEveryHours());
        $this->assertSame(72, $this->profile(['likes' => 99999])->refreshEveryHours());
    }

    public function test_a_refresh_plans_the_next_one_and_frees_the_profile(): void
    {
        $this->freezeSecond();
        Http::fake(['*' => Http::response(['likes' => 121000, 'revision' => 11])]);

        $profile = $this->profile(['locked_at' => now()]);

        RefreshProfileJob::dispatchSync($profile->id);

        $this->assertTrue($profile->refresh()->next_refresh_at->equalTo(now()->addHours(24)));
        $this->assertNull($profile->locked_at);
    }

    public function test_a_job_that_fails_for_good_frees_the_profile_too(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'User not found']], 404)]);

        $profile = $this->profile(['locked_at' => now()]);

        RefreshProfileJob::dispatchSync($profile->id);

        $this->assertNull($profile->refresh()->locked_at);
        $this->assertNotNull($profile->next_refresh_at);
    }

    public function test_the_scheduler_queues_only_the_profiles_that_are_due(): void
    {
        Queue::fake();

        $this->profile(['next_refresh_at' => now()->subMinute()]);
        $this->profile(['next_refresh_at' => null]);
        $this->profile(['next_refresh_at' => now()->addHour()]);

        $this->artisan('profiles:queue-due');

        Queue::assertPushed(RefreshProfileJob::class, 2);
    }

    public function test_the_scheduler_does_not_queue_work_that_is_already_pending(): void
    {
        Queue::fake();

        $this->profile(['next_refresh_at' => now()->subMinute()]);

        $this->artisan('profiles:queue-due');
        $this->artisan('profiles:queue-due');

        Queue::assertPushed(RefreshProfileJob::class, 1);
    }

    public function test_a_claim_that_is_too_old_is_considered_lost(): void
    {
        Queue::fake();

        $this->profile(['next_refresh_at' => now()->subDay(), 'locked_at' => now()->subMinutes(Profile::CLAIM_MINUTES + 1)]);

        $this->artisan('profiles:queue-due');

        Queue::assertPushed(RefreshProfileJob::class, 1);
    }

    /**
     * Create one profile. Each call gives a new username.
     */
    private function profile(array $values): Profile
    {
        static $number = 0;

        return Account::firstOrCreate(['name' => 'Test'])->profiles()->create(['username' => 'profile-'.++$number, ...$values]);
    }
}
